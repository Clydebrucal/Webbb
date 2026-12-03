<?php

/* Seeds representative historical sales orders and their inventory deductions. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this seeder from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/inventory-units.php';

$expectedDatabase = 'beanstack';
$execute = in_array('--execute', $argv, true);
$salesOrders = [
    ['key' => 'a2000000-0000-4000-8000-000000000001', 'sold_at' => '2024-03-05 09:15:00', 'items' => [['Hot Americano', 2]]],
    ['key' => 'a2000000-0000-4000-8000-000000000002', 'sold_at' => '2024-03-12 11:40:00', 'items' => [['Hot Cappuccino', 1], ['Strawberry Milk', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000003', 'sold_at' => '2024-03-24 15:20:00', 'items' => [['Iced Matcha Latte', 2]]],
    ['key' => 'a2000000-0000-4000-8000-000000000004', 'sold_at' => '2024-04-04 10:10:00', 'items' => [['Hot Coffee', 2]]],
    ['key' => 'a2000000-0000-4000-8000-000000000005', 'sold_at' => '2024-04-16 13:35:00', 'items' => [['Tuna Mayo Sandwich', 1], ['Hot Americano', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000006', 'sold_at' => '2024-04-25 16:05:00', 'items' => [['Hot Chocolate', 2], ['Strawberry Milk', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000007', 'sold_at' => '2025-03-03 09:25:00', 'items' => [['Hot Cappuccino', 2]]],
    ['key' => 'a2000000-0000-4000-8000-000000000008', 'sold_at' => '2025-03-14 12:15:00', 'items' => [['Iced Matcha Latte', 1], ['Hot Americano', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000009', 'sold_at' => '2025-03-26 14:50:00', 'items' => [['Ham Sandwich', 1], ['Strawberry Milk', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000010', 'sold_at' => '2025-04-05 10:45:00', 'items' => [['Hot Coffee', 2], ['Iced Matcha Latte', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000011', 'sold_at' => '2025-04-17 13:10:00', 'items' => [['Tuna Mayo Sandwich', 1], ['Hot Cappuccino', 1]]],
    ['key' => 'a2000000-0000-4000-8000-000000000012', 'sold_at' => '2025-04-28 17:30:00', 'items' => [['Hot Chocolate', 1], ['Hot Americano', 1], ['Strawberry Milk', 1]]],
];

/** Normalizes product names for matching existing catalog entries. */
$normalize = static function (string $value): string {
    $trimmed = preg_replace('/\s+/u', ' ', trim($value));
    if ($trimmed === null) {
        throw new RuntimeException('Unable to normalize a product name.');
    }
    return mb_strtolower($trimmed, 'UTF-8');
};
/** Converts a plain decimal price into integer cents without floating-point rounding. */
$moneyCents = static function ($amount): int {
    $amount = trim((string)$amount);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
        throw new RuntimeException("Invalid product price '{$amount}'.");
    }
    [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
    return ((int)$whole * 100) + (int)str_pad($fraction, 2, '0', STR_PAD_RIGHT);
};
/** Formats integer cents as a fixed two-decimal amount. */
$moneyString = static function (int $cents): string {
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
};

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

    $productRows = $pdo->query(
        'SELECT id,name,unit_price,is_active FROM products WHERE deleted_at IS NULL ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $productsByName = [];
    foreach ($productRows as $product) {
        $productsByName[$normalize((string)$product['name'])][] = $product;
    }

    $recipeStmt = $pdo->prepare(
        'SELECT r.ingredient_id,r.quantity_per_serving,r.unit,i.name AS ingredient_name,
                i.unit AS inventory_unit,i.archived_at
         FROM product_recipes r
         JOIN ingredients i ON i.id=r.ingredient_id
         WHERE r.product_id=? ORDER BY r.ingredient_id'
    );
    $preparedOrders = [];
    foreach ($salesOrders as $salesOrder) {
        $items = [];
        $requirements = [];
        $subtotalCents = 0;
        foreach ($salesOrder['items'] as [$productName, $quantity]) {
            $matchingProducts = $productsByName[$normalize($productName)] ?? [];
            if (count($matchingProducts) !== 1) {
                throw new RuntimeException("Expected exactly one available product named '{$productName}'.");
            }
            $product = $matchingProducts[0];
            if ((int)$product['is_active'] !== 1 || $product['unit_price'] === null) {
                throw new RuntimeException("Product '{$productName}' must be active and have a price.");
            }

            $priceCents = $moneyCents($product['unit_price']);
            $lineTotalCents = $priceCents * (int)$quantity;
            if ($lineTotalCents <= 0) {
                throw new RuntimeException("Product '{$productName}' produces an invalid sample order line.");
            }
            $items[] = [
                'product_id' => (int)$product['id'],
                'product_name' => (string)$product['name'],
                'quantity' => number_format((float)$quantity, 6, '.', ''),
                'unit_price' => $moneyString($priceCents),
                'line_total' => $moneyString($lineTotalCents),
            ];
            $subtotalCents += $lineTotalCents;

            $recipeStmt->execute([(int)$product['id']]);
            $recipeRows = $recipeStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$recipeRows) {
                throw new RuntimeException("Product '{$productName}' has no recipe for sales history.");
            }
            foreach ($recipeRows as $recipe) {
                if ($recipe['archived_at'] !== null) {
                    throw new RuntimeException("Recipe ingredient '{$recipe['ingredient_name']}' is archived.");
                }
                $required = beanstack_convert_quantity(
                    (float)$recipe['quantity_per_serving'] * (int)$quantity,
                    (string)$recipe['unit'],
                    (string)$recipe['inventory_unit']
                );
                if ($required === null || $required <= 0) {
                    throw new RuntimeException("Cannot convert the recipe quantity for '{$productName}'.");
                }
                $ingredientId = (int)$recipe['ingredient_id'];
                if (!isset($requirements[$ingredientId])) {
                    $requirements[$ingredientId] = [
                        'ingredient_id' => $ingredientId,
                        'ingredient_name' => (string)$recipe['ingredient_name'],
                        'unit' => (string)$recipe['inventory_unit'],
                        'quantity' => 0.0,
                    ];
                }
                $requirements[$ingredientId]['quantity'] += $required;
            }
        }
        if ($subtotalCents <= 0 || $subtotalCents > 999999999999) {
            throw new RuntimeException('A sample order total is outside the supported range.');
        }
        ksort($requirements, SORT_NUMERIC);
        foreach ($requirements as &$requirement) {
            $requirement['quantity'] = beanstack_quantity_for_storage($requirement['quantity']);
        }
        unset($requirement);

        $preparedOrders[] = [
            'key' => $salesOrder['key'],
            'sold_at' => $salesOrder['sold_at'],
            'subtotal' => $moneyString($subtotalCents),
            'items' => $items,
            'requirements' => array_values($requirements),
        ];
    }

    $orderCheck = $pdo->prepare(
        'SELECT id,status,subtotal,total,payment_method,amount_received,change_amount,created_by,created_at,confirmed_at
         FROM orders WHERE idempotency_key=?'
    );
    $itemsCheck = $pdo->prepare(
        'SELECT product_id,product_name_snapshot,quantity,unit_price,line_total
         FROM order_items WHERE order_id=? ORDER BY id'
    );
    $transactionsCheck = $pdo->prepare(
        "SELECT ingredient_id,user_id,transaction_type,quantity,remarks,created_at
         FROM inventory_transactions WHERE order_id=? ORDER BY ingredient_id,id"
    );
    /** Verifies that an existing seeded order still matches its expected sale data. */
    $verifyOrder = static function (array $planned, array $storedOrder, int $clydeId) use (
        $itemsCheck,
        $transactionsCheck
    ): void {
        $orderId = (int)$storedOrder['id'];
        if ($storedOrder['status'] !== 'confirmed'
            || (int)$storedOrder['created_by'] !== $clydeId
            || $storedOrder['payment_method'] !== 'cash'
            || number_format((float)$storedOrder['subtotal'], 2, '.', '') !== $planned['subtotal']
            || number_format((float)$storedOrder['total'], 2, '.', '') !== $planned['subtotal']
            || number_format((float)$storedOrder['amount_received'], 2, '.', '') !== $planned['subtotal']
            || number_format((float)$storedOrder['change_amount'], 2, '.', '') !== '0.00'
            || $storedOrder['created_at'] !== $planned['sold_at']
            || $storedOrder['confirmed_at'] !== $planned['sold_at']) {
            throw new RuntimeException("Existing sample order {$orderId} does not match the expected sale.");
        }

        $itemsCheck->execute([$orderId]);
        $storedItems = $itemsCheck->fetchAll(PDO::FETCH_ASSOC);
        if (count($storedItems) !== count($planned['items'])) {
            throw new RuntimeException("Existing sample order {$orderId} has an unexpected number of items.");
        }
        foreach ($planned['items'] as $index => $item) {
            $storedItem = $storedItems[$index];
            if ((int)$storedItem['product_id'] !== $item['product_id']
                || $storedItem['product_name_snapshot'] !== $item['product_name']
                || number_format((float)$storedItem['quantity'], 6, '.', '') !== $item['quantity']
                || number_format((float)$storedItem['unit_price'], 2, '.', '') !== $item['unit_price']
                || number_format((float)$storedItem['line_total'], 2, '.', '') !== $item['line_total']) {
                throw new RuntimeException("Existing sample order {$orderId} contains an unexpected item.");
            }
        }

        $transactionsCheck->execute([$orderId]);
        $storedTransactions = $transactionsCheck->fetchAll(PDO::FETCH_ASSOC);
        if (count($storedTransactions) !== count($planned['requirements'])) {
            throw new RuntimeException("Existing sample order {$orderId} has unexpected inventory transactions.");
        }
        foreach ($planned['requirements'] as $index => $requirement) {
            $storedTransaction = $storedTransactions[$index];
            if ((int)$storedTransaction['ingredient_id'] !== $requirement['ingredient_id']
                || (int)$storedTransaction['user_id'] !== $clydeId
                || $storedTransaction['transaction_type'] !== 'Stock Out'
                || number_format((float)$storedTransaction['quantity'], 6, '.', '') !== $requirement['quantity']
                || $storedTransaction['remarks'] !== 'Sale order #' . $orderId
                || $storedTransaction['created_at'] !== $planned['sold_at']) {
                throw new RuntimeException("Existing sample order {$orderId} has an invalid stock-out record.");
            }
        }
    };

    $ordersToCreate = [];
    foreach ($preparedOrders as $planned) {
        $orderCheck->execute([$planned['key']]);
        $existingOrder = $orderCheck->fetch(PDO::FETCH_ASSOC);
        if (!$existingOrder) {
            $ordersToCreate[] = $planned;
            continue;
        }
        $verifyOrder($planned, $existingOrder, $clydeId);
    }

    $transactionsToCreate = array_sum(array_map(
        static fn (array $order): int => count($order['requirements']),
        $ordersToCreate
    ));
    if (!$execute) {
        echo json_encode([
            'mode' => 'dry-run',
            'database' => $database,
            'staff_member' => 'Clyde',
            'sales_orders_to_add' => count($ordersToCreate),
            'sales_orders_already_seeded' => count($preparedOrders) - count($ordersToCreate),
            'order_items_to_add' => array_sum(array_map(
                static fn (array $order): int => count($order['items']),
                $ordersToCreate
            )),
            'report_stock_out_records_to_add' => $transactionsToCreate,
            'periods' => ['March-April 2024', 'March-April 2025'],
            'current_stock_changed' => false,
            'next_step' => 'Run with --execute to add the sales and linked stock-out records.',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
        exit(0);
    }

    $pdo->beginTransaction();
    $clydeLock = $pdo->prepare(
        'SELECT id FROM users WHERE id=? AND LOWER(TRIM(full_name))=? AND role=? FOR UPDATE'
    );
    $clydeLock->execute([$clydeId, 'clyde', 'staff']);
    if ((int)$clydeLock->fetchColumn() !== $clydeId) {
        throw new RuntimeException("Clyde's staff account changed before the seed could be applied.");
    }

    $productIds = [];
    foreach ($preparedOrders as $order) {
        foreach ($order['items'] as $item) {
            $productIds[$item['product_id']] = true;
        }
    }
    $productIds = array_keys($productIds);
    $productPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
    $lockProducts = $pdo->prepare(
        "SELECT id FROM products
         WHERE id IN ({$productPlaceholders}) AND is_active=1 AND deleted_at IS NULL
         ORDER BY id FOR UPDATE"
    );
    $lockProducts->execute($productIds);
    if (count($lockProducts->fetchAll(PDO::FETCH_COLUMN)) !== count($productIds)) {
        throw new RuntimeException('A sample sale product changed before the seed could be applied.');
    }

    $insertOrder = $pdo->prepare(
        "INSERT INTO orders
         (idempotency_key,status,subtotal,total,payment_method,amount_received,change_amount,created_by,created_at,confirmed_at)
         VALUES (?,'confirmed',?,?, 'cash',?,?,?, ?,?)"
    );
    $insertItem = $pdo->prepare(
        'INSERT INTO order_items
         (order_id,product_id,product_name_snapshot,quantity,unit_price,line_total)
         VALUES (?,?,?,?,?,?)'
    );
    $insertTransaction = $pdo->prepare(
        "INSERT INTO inventory_transactions
         (ingredient_id,user_id,order_id,transaction_type,quantity,remarks,ingredient_name_snapshot,ingredient_unit_snapshot,created_at)
         VALUES (?,?,?,'Stock Out',?,?,?,?,?)"
    );

    foreach ($ordersToCreate as $order) {
        $insertOrder->execute([
            $order['key'],
            $order['subtotal'],
            $order['subtotal'],
            $order['subtotal'],
            '0.00',
            $clydeId,
            $order['sold_at'],
            $order['sold_at'],
        ]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($order['items'] as $item) {
            $insertItem->execute([
                $orderId,
                $item['product_id'],
                $item['product_name'],
                $item['quantity'],
                $item['unit_price'],
                $item['line_total'],
            ]);
        }
        foreach ($order['requirements'] as $requirement) {
            $insertTransaction->execute([
                $requirement['ingredient_id'],
                $clydeId,
                $orderId,
                $requirement['quantity'],
                'Sale order #' . $orderId,
                $requirement['ingredient_name'],
                $requirement['unit'],
                $order['sold_at'],
            ]);
        }
    }

    foreach ($preparedOrders as $order) {
        $orderCheck->execute([$order['key']]);
        $storedOrder = $orderCheck->fetch(PDO::FETCH_ASSOC);
        if (!$storedOrder) {
            throw new RuntimeException('A historical sales order did not persist.');
        }
        $verifyOrder($order, $storedOrder, $clydeId);
    }

    $pdo->commit();
    echo json_encode([
        'mode' => 'executed',
        'database' => $database,
        'staff_member' => 'Clyde',
        'sales_orders_added' => count($ordersToCreate),
        'order_items_added' => array_sum(array_map(
            static fn (array $order): int => count($order['items']),
            $ordersToCreate
        )),
        'report_stock_out_records_added' => $transactionsToCreate,
        'periods' => ['March-April 2024', 'March-April 2025'],
        'current_stock_changed' => false,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Historical sales seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
