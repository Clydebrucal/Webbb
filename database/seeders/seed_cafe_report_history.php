<?php

/* Seeds historical inventory movements for report history. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this seeder from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/inventory-units.php';

$expectedDatabase = 'beanstack';
$execute = in_array('--execute', $argv, true);
/** Normalizes ingredient names for matching existing inventory records. */
$normalize = static function (string $value): string {
    $trimmed = preg_replace('/\s+/u', ' ', trim($value));
    if ($trimmed === null) {
        throw new RuntimeException('Unable to normalize an ingredient name.');
    }
    return mb_strtolower($trimmed, 'UTF-8');
};

$ingredientSpecs = [
    'coffee' => [
        'aliases' => ['coffee beans (arabica)', 'arabica coffee beans'],
        'source_unit' => 'kg',
        'monthly_quantities' => [
            '2024-03' => 4.0,
            '2024-04' => 4.5,
            '2025-03' => 5.0,
            '2025-04' => 5.5,
        ],
    ],
    'milk' => [
        'aliases' => ['fresh milk'],
        'source_unit' => 'L',
        'monthly_quantities' => [
            '2024-03' => 30.0,
            '2024-04' => 32.0,
            '2025-03' => 35.0,
            '2025-04' => 38.0,
        ],
    ],
    'sugar' => [
        'aliases' => ['white sugar', 'sugar'],
        'source_unit' => 'kg',
        'monthly_quantities' => [
            '2024-03' => 6.0,
            '2024-04' => 7.0,
            '2025-03' => 8.0,
            '2025-04' => 9.0,
        ],
    ],
];

$periodDates = [
    '2024-03' => ['2024-03-02 09:00:00', '2024-03-28 16:00:00'],
    '2024-04' => ['2024-04-02 09:00:00', '2024-04-29 16:00:00'],
    '2025-03' => ['2025-03-03 09:00:00', '2025-03-28 16:00:00'],
    '2025-04' => ['2025-04-02 09:00:00', '2025-04-29 16:00:00'],
];

try {
    $database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($database !== $expectedDatabase) {
        throw new RuntimeException("Connected to unexpected database '{$database}'. Expected '{$expectedDatabase}'.");
    }

    $clydeStmt = $pdo->prepare(
        'SELECT id FROM users WHERE LOWER(TRIM(full_name))=? AND role=? ORDER BY id'
    );
    $clydeStmt->execute(['clyde', 'staff']);
    $clydeRows = $clydeStmt->fetchAll(PDO::FETCH_COLUMN);
    if (count($clydeRows) !== 1) {
        throw new RuntimeException('Expected exactly one staff account with the full name Clyde.');
    }
    $clydeId = (int)$clydeRows[0];

    $ingredientRows = $pdo->query(
        'SELECT id,name,unit,current_stock,unit_cost FROM ingredients WHERE archived_at IS NULL ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $ingredientsByKey = [];
    foreach ($ingredientSpecs as $key => $spec) {
        $aliases = array_fill_keys(array_map($normalize, $spec['aliases']), true);
        $matches = array_values(array_filter(
            $ingredientRows,
            static fn (array $row): bool => isset($aliases[$normalize((string)$row['name'])])
        ));
        if (count($matches) !== 1) {
            throw new RuntimeException(
                count($matches) === 0
                    ? "Missing active ingredient for the '{$key}' sample records. Add it before seeding."
                    : "More than one active ingredient matches the '{$key}' sample records."
            );
        }
        $ingredientsByKey[$key] = $matches[0];
    }

    $currentStockValue = (float)$pdo->query(
        'SELECT COALESCE(SUM(current_stock * unit_cost),0) FROM ingredients WHERE archived_at IS NULL'
    )->fetchColumn();
    $stockValueBreakdown = $pdo->query(
        'SELECT name,unit,current_stock,unit_cost,current_stock * unit_cost AS stock_value
         FROM ingredients WHERE archived_at IS NULL ORDER BY stock_value DESC LIMIT 5'
    )->fetchAll(PDO::FETCH_ASSOC);

    $records = [];
    foreach ($periodDates as $period => [$stockInDate, $stockOutDate]) {
        foreach ($ingredientSpecs as $key => $spec) {
            $ingredient = $ingredientsByKey[$key];
            $quantity = beanstack_convert_quantity(
                (float)$spec['monthly_quantities'][$period],
                $spec['source_unit'],
                (string)$ingredient['unit']
            );
            if ($quantity === null || $quantity <= 0) {
                throw new RuntimeException(
                    "The '{$key}' sample quantity cannot be converted from {$spec['source_unit']} to {$ingredient['unit']}."
                );
            }

            foreach ([
                ['type' => 'Stock In', 'created_at' => $stockInDate, 'remarks' => 'Monthly restock'],
                ['type' => 'Stock Out', 'created_at' => $stockOutDate, 'remarks' => 'Monthly usage'],
            ] as $movement) {
                $records[] = [
                    'ingredient_id' => (int)$ingredient['id'],
                    'user_id' => $clydeId,
                    'ingredient_name' => (string)$ingredient['name'],
                    'transaction_type' => $movement['type'],
                    'quantity' => beanstack_quantity_for_storage($quantity),
                    'created_at' => $movement['created_at'],
                    'remarks' => $movement['remarks'],
                ];
            }
        }
    }

    $existingStmt = $pdo->prepare(
        'SELECT id,ingredient_id,user_id,transaction_type,quantity,remarks,created_at
         FROM inventory_transactions
         WHERE ingredient_id=? AND transaction_type=? AND created_at=?
           AND order_id IS NULL
         ORDER BY id'
    );
    $toInsert = [];
    $toUpdateRemarks = [];
    $toUpdateStaff = [];
    foreach ($records as $record) {
        $existingStmt->execute([
            $record['ingredient_id'],
            $record['transaction_type'],
            $record['created_at'],
        ]);
        $existing = $existingStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$existing) {
            $toInsert[] = $record;
            continue;
        }
        if (count($existing) !== 1) {
            throw new RuntimeException(
                "Multiple historical records match {$record['ingredient_name']} at {$record['created_at']}."
            );
        }
        $stored = $existing[0];
        if (number_format((float)$stored['quantity'], 6, '.', '') !== $record['quantity']) {
            throw new RuntimeException(
                "Historical record quantity differs for {$record['ingredient_name']} at {$record['created_at']}."
            );
        }
        if ($stored['remarks'] !== $record['remarks']) {
            if (strpos((string)$stored['remarks'], 'DEMO ONLY: BeanStack report history ') !== 0) {
                throw new RuntimeException(
                    "Historical record remarks differ for {$record['ingredient_name']} at {$record['created_at']}."
                );
            }
            $toUpdateRemarks[] = [
                'id' => (int)$stored['id'],
                'old_remarks' => (string)$stored['remarks'],
                'remarks' => $record['remarks'],
            ];
        }
        if ($stored['user_id'] === null) {
            $toUpdateStaff[] = (int)$stored['id'];
        } elseif ((int)$stored['user_id'] !== $clydeId) {
            throw new RuntimeException(
                "Historical record is assigned to another user for {$record['ingredient_name']} at {$record['created_at']}."
            );
        }
    }

    if (!$execute) {
        echo json_encode([
            'mode' => 'dry-run',
            'database' => $database,
            'staff_member' => 'Clyde',
            'total_stock_value' => round($currentStockValue, 2),
            'largest_stock_value_items' => $stockValueBreakdown,
            'historical_records_to_add' => count($toInsert),
            'historical_records_already_seeded' => count($records) - count($toInsert),
            'historical_record_remarks_to_update' => count($toUpdateRemarks),
            'historical_record_staff_to_update' => count($toUpdateStaff),
            'periods' => ['March-April 2024', 'March-April 2025'],
            'next_step' => 'Run with --execute to add missing records and clean up the existing sample remarks.',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
        exit(0);
    }

    $pdo->beginTransaction();
    $ingredientIds = array_values(array_unique(array_map(
        static fn (array $ingredient): int => (int)$ingredient['id'],
        array_values($ingredientsByKey)
    )));
    $ingredientPlaceholders = implode(',', array_fill(0, count($ingredientIds), '?'));
    $lockIngredients = $pdo->prepare(
        "SELECT id,current_stock FROM ingredients
         WHERE archived_at IS NULL AND id IN ({$ingredientPlaceholders})
         ORDER BY id FOR UPDATE"
    );
    $lockIngredients->execute($ingredientIds);
    $lockedStocks = [];
    foreach ($lockIngredients->fetchAll(PDO::FETCH_ASSOC) as $ingredient) {
        $lockedStocks[(int)$ingredient['id']] = (string)$ingredient['current_stock'];
    }
    if (count($lockedStocks) !== count($ingredientIds)) {
        throw new RuntimeException('A sample ingredient changed before the seed could be applied.');
    }
    $lockClyde = $pdo->prepare(
        'SELECT id FROM users WHERE id=? AND LOWER(TRIM(full_name))=? AND role=? FOR UPDATE'
    );
    $lockClyde->execute([$clydeId, 'clyde', 'staff']);
    if ((int)$lockClyde->fetchColumn() !== $clydeId) {
        throw new RuntimeException("Clyde's staff account changed before the seed could be applied.");
    }

    $insertTransaction = $pdo->prepare(
        'INSERT INTO inventory_transactions
         (ingredient_id,user_id,order_id,transaction_type,quantity,remarks,created_at)
         VALUES (?,?,NULL,?,?,?,?)'
    );
    foreach ($toInsert as $record) {
        $insertTransaction->execute([
            $record['ingredient_id'],
            $record['user_id'],
            $record['transaction_type'],
            $record['quantity'],
            $record['remarks'],
            $record['created_at'],
        ]);
    }

    $updateStaff = $pdo->prepare(
        'UPDATE inventory_transactions SET user_id=? WHERE id=? AND user_id IS NULL'
    );
    foreach ($toUpdateStaff as $transactionId) {
        $updateStaff->execute([$clydeId, $transactionId]);
        if ($updateStaff->rowCount() !== 1) {
            throw new RuntimeException("Unable to assign historical transaction {$transactionId} to Clyde.");
        }
    }

    $updateRemarks = $pdo->prepare(
        'UPDATE inventory_transactions SET remarks=? WHERE id=? AND remarks=?'
    );
    foreach ($toUpdateRemarks as $record) {
        $updateRemarks->execute([$record['remarks'], $record['id'], $record['old_remarks']]);
        if ($updateRemarks->rowCount() !== 1) {
            throw new RuntimeException("Unable to update historical record remarks for record {$record['id']}.");
        }
    }

    $verifyIngredientStock = $pdo->prepare(
        'SELECT current_stock FROM ingredients WHERE id=? AND archived_at IS NULL'
    );
    foreach ($lockedStocks as $ingredientId => $stockBefore) {
        $verifyIngredientStock->execute([$ingredientId]);
        if ((string)$verifyIngredientStock->fetchColumn() !== $stockBefore) {
            throw new RuntimeException("Historical sample data changed the stock balance for ingredient {$ingredientId}.");
        }
    }

    $verifyRecordStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM inventory_transactions
         WHERE ingredient_id=? AND transaction_type=? AND quantity=? AND remarks=? AND created_at=?
           AND user_id=? AND order_id IS NULL'
    );
    foreach ($records as $record) {
        $verifyRecordStmt->execute([
            $record['ingredient_id'],
            $record['transaction_type'],
            $record['quantity'],
            $record['remarks'],
            $record['created_at'],
            $record['user_id'],
        ]);
        if ((int)$verifyRecordStmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                "Historical record did not verify for {$record['ingredient_name']} at {$record['created_at']}."
            );
        }
    }
    $totalStockValueAfter = (float)$pdo->query(
        'SELECT COALESCE(SUM(current_stock * unit_cost),0) FROM ingredients WHERE archived_at IS NULL'
    )->fetchColumn();

    $pdo->commit();
    echo json_encode([
        'mode' => 'executed',
        'database' => $database,
        'total_stock_value' => round($totalStockValueAfter, 2),
        'historical_records_added' => count($toInsert),
        'historical_records_already_seeded' => count($records) - count($toInsert),
        'historical_record_remarks_updated' => count($toUpdateRemarks),
        'historical_record_staff_updated' => count($toUpdateStaff),
        'staff_member' => 'Clyde',
        'current_stock_changed' => false,
        'periods' => ['March-April 2024', 'March-April 2025'],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Historical report seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
