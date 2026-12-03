<?php

/* Normalizes stored ingredient unit costs and records affected changes. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/inventory-units.php';

try {
    $database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($database !== 'beanstack') {
        throw new RuntimeException("Connected to unexpected database '{$database}'. Expected 'beanstack'.");
    }

    $engineStmt = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $engineStmt->execute(['ingredients']);
    if ($engineStmt->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException('Expected ingredients to exist and use InnoDB.');
    }

    $columnStmt = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $columnStmt->execute(['ingredients', 'unit_cost']);
    $column = $columnStmt->fetch(PDO::FETCH_NUM);
    if ($column === false) {
        throw new RuntimeException('ingredients.unit_cost does not exist.');
    }
    if ($column[0] === 'decimal(12,2)' && $column[1] === 'NO') {
        $pdo->exec(
            "ALTER TABLE ingredients MODIFY unit_cost DECIMAL(14,4) NOT NULL DEFAULT '0.0000'"
        );
    } elseif ($column[0] !== 'decimal(14,4)' || $column[1] !== 'NO') {
        throw new RuntimeException('ingredients.unit_cost has an unexpected definition; inspect the schema.');
    }

    $targets = [
        [
            'aliases' => ['coffee beans (arabica)', 'arabica coffee beans'],
            'source_unit' => 'kg',
            'source_cost' => 200.00,
        ],
        [
            'aliases' => ['caramel sauce'],
            'source_unit' => 'L',
            'source_cost' => 180.00,
        ],
        [
            'aliases' => ['non dairy creamer'],
            'source_unit' => 'L',
            'source_cost' => 125.00,
        ],
        [
            'aliases' => ['white sugar', 'sugar'],
            'source_unit' => 'kg',
            'source_cost' => 125.00,
        ],
    ];

    $pdo->beginTransaction();
    $findIngredient = $pdo->prepare(
        'SELECT id,name,unit,current_stock,unit_cost
         FROM ingredients
         WHERE archived_at IS NULL AND LOWER(name)=?
         ORDER BY id FOR UPDATE'
    );
    $updateCost = $pdo->prepare('UPDATE ingredients SET unit_cost=? WHERE id=?');
    $updates = [];
    $skipped = [];

    foreach ($targets as $target) {
        $matchesById = [];
        foreach ($target['aliases'] as $alias) {
            $findIngredient->execute([mb_strtolower($alias, 'UTF-8')]);
            foreach ($findIngredient->fetchAll(PDO::FETCH_ASSOC) as $ingredient) {
                $matchesById[(int)$ingredient['id']] = $ingredient;
            }
        }
        $matches = array_values($matchesById);
        if (!$matches) {
            $skipped[] = $target['aliases'][0];
            continue;
        }
        if (count($matches) !== 1) {
            throw new RuntimeException(
                'Multiple active ingredients match a cost correction: ' . implode(', ', $target['aliases']) . '.'
            );
        }

        $ingredient = $matches[0];
        $inventoryUnit = beanstack_display_unit((string)$ingredient['unit']);
        $sourceAmountPerInventoryUnit = beanstack_convert_quantity(
            1.0,
            $inventoryUnit,
            $target['source_unit']
        );
        if ($sourceAmountPerInventoryUnit === null) {
            throw new RuntimeException(
                "Cannot convert the supplied {$target['source_unit']} price to inventory unit '{$inventoryUnit}' for {$ingredient['name']}."
            );
        }
        $normalizedCost = number_format(
            $target['source_cost'] * $sourceAmountPerInventoryUnit,
            4,
            '.',
            ''
        );
        if (number_format((float)$ingredient['unit_cost'], 4, '.', '') === $normalizedCost) {
            continue;
        }

        $updateCost->execute([$normalizedCost, (int)$ingredient['id']]);
        $updates[] = [
            'name' => (string)$ingredient['name'],
            'unit' => $inventoryUnit,
            'stock' => (string)$ingredient['current_stock'],
            'from' => beanstack_format_unit_cost($ingredient['unit_cost']),
            'to' => beanstack_format_unit_cost($normalizedCost),
        ];
    }

    if ($updates) {
        $summary = implode('; ', array_map(
            static fn (array $update): string => $update['name'] . ' (' . $update['unit'] . '): PHP '
                . $update['from'] . ' to PHP ' . $update['to'],
            $updates
        ));
        $auditStmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id,action,details) VALUES (NULL,?,?)'
        );
        $auditStmt->execute([
            'Inventory Cost Normalized',
            'Unit costs converted from confirmed purchase units to inventory units. Current stock was unchanged. ' . $summary,
        ]);
    }

    foreach ($updates as $update) {
        $findIngredient->execute([mb_strtolower($update['name'], 'UTF-8')]);
        $ingredient = $findIngredient->fetch(PDO::FETCH_ASSOC);
        if (!$ingredient
            || (string)$ingredient['current_stock'] !== $update['stock']
            || beanstack_format_unit_cost($ingredient['unit_cost']) !== $update['to']) {
            throw new RuntimeException("Cost normalization failed verification for {$update['name']}.");
        }
    }

    $verifyTotalStmt = $pdo->query(
        'SELECT COALESCE(SUM(current_stock * unit_cost),0)
         FROM ingredients WHERE archived_at IS NULL'
    );
    $totalStockValue = (float)$verifyTotalStmt->fetchColumn();
    $pdo->commit();

    fwrite(STDOUT, json_encode([
        'database' => $database,
        'updated_ingredients' => $updates,
        'skipped_missing_ingredients' => $skipped,
        'total_stock_value' => round($totalStockValue, 2),
        'current_stock_changed' => false,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
