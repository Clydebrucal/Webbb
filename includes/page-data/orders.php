<?php

/* Loads order-page data, filters, and status summaries. */
require_once __DIR__ . '/../recipe-categories.php';

$categoryColumnCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
);
$categoryColumnCheck->execute(['products', 'category']);
$recipeCategoryAvailable = (int)$categoryColumnCheck->fetchColumn() === 1;
$categorySelect = $recipeCategoryAvailable ? 'p.category' : 'NULL AS category';
$orderableProducts = $pdo->query(
    "SELECT p.id,p.name,p.unit_price,p.image_path,{$categorySelect}
     FROM products p
     WHERE p.is_active=1
       AND EXISTS (SELECT 1 FROM product_recipes r WHERE r.product_id=p.id)
       AND NOT EXISTS (
           SELECT 1
           FROM product_recipes r
           JOIN ingredients i ON i.id=r.ingredient_id
           WHERE r.product_id=p.id AND i.archived_at IS NOT NULL
       )
     ORDER BY p.name"
)->fetchAll(PDO::FETCH_ASSOC);

$orderRecipeData = [];
$orderCategoryValues = [];
foreach ($orderableProducts as $product) {
    $category = trim((string)($product['category'] ?? ''));
    if ($category !== '' && in_array($category, beanstack_recipe_categories(), true)) {
        $orderCategoryValues[$category] = true;
    }
}
$orderCategories = array_values(array_filter(
    beanstack_recipe_categories(),
    static fn (string $category): bool => isset($orderCategoryValues[$category])
));
if ($recipeCategoryAvailable && array_filter(
    $orderableProducts,
    static fn (array $product): bool => trim((string)($product['category'] ?? '')) === ''
)) {
    $orderCategories[] = 'Uncategorized';
}

if ($orderableProducts) {
    $orderProductIds = array_map(static fn (array $product): int => (int)$product['id'], $orderableProducts);
    $orderProductPlaceholders = implode(',', array_fill(0, count($orderProductIds), '?'));
    $orderRecipeStmt = $pdo->prepare(
        "SELECT r.product_id,r.ingredient_id,r.quantity_per_serving,r.unit,
                i.id AS inventory_ingredient_id,i.name AS ingredient_name,i.unit AS inventory_unit,
                i.current_stock,i.minimum_stock
         FROM product_recipes r
         LEFT JOIN ingredients i ON i.id=r.ingredient_id AND i.archived_at IS NULL
         WHERE r.product_id IN ({$orderProductPlaceholders})
         ORDER BY r.product_id,i.name"
    );
    $orderRecipeStmt->execute($orderProductIds);
    foreach ($orderRecipeStmt->fetchAll(PDO::FETCH_ASSOC) as $recipeLine) {
        $inventoryUnit = (string)($recipeLine['inventory_unit'] ?? '');
        $requiredPerServing = $recipeLine['inventory_ingredient_id'] === null
            ? null
            : beanstack_convert_quantity(
                (float)$recipeLine['quantity_per_serving'],
                (string)$recipeLine['unit'],
                $inventoryUnit
            );
        $productId = (int)$recipeLine['product_id'];
        $orderRecipeData[$productId][] = [
            'ingredient_id' => (int)$recipeLine['ingredient_id'],
            'name' => (string)($recipeLine['ingredient_name'] ?? 'Unavailable ingredient'),
            'quantity_per_serving' => $requiredPerServing ?? 0,
            'unit' => $inventoryUnit,
            'stock' => (float)($recipeLine['current_stock'] ?? 0),
            'minimum' => (float)($recipeLine['minimum_stock'] ?? 0),
            'valid' => $requiredPerServing !== null
                && $requiredPerServing > 0,
        ];
    }
}

$orderPickerData = [];
foreach ($orderableProducts as $product) {
    $productId = (int)$product['id'];
    $lines = $orderRecipeData[$productId] ?? [];
    $recipeIsComplete = count($lines) > 0;
    foreach ($lines as $line) {
        if (!$line['valid']) {
            $recipeIsComplete = false;
        }
    }
    $possibleServings = $recipeIsComplete ? PHP_INT_MAX : 0;
    foreach ($lines as $line) {
        if ($line['valid']) {
            $possibleServings = min(
                $possibleServings,
                (int)floor(max(0, $line['stock']) / $line['quantity_per_serving'])
            );
        }
    }
    $availabilityStatus = !$recipeIsComplete
        ? 'Recipe needs review'
        : ($possibleServings === 0 ? 'Out of Stock' : 'Available');
    if ($recipeIsComplete && $possibleServings > 0) {
        foreach ($lines as $line) {
            if ($line['stock'] <= $line['minimum']) {
                $availabilityStatus = 'Low Stock';
                break;
            }
        }
    }
    $unitPrice = $product['unit_price'] === null ? null : (float)$product['unit_price'];
    $checkoutAvailable = $recipeIsComplete
        && $possibleServings > 0
        && $unitPrice !== null
        && $unitPrice > 0;
    $orderPickerData[$productId] = [
        'id' => $productId,
        'name' => (string)$product['name'],
        'image_url' => is_string($product['image_path'] ?? null)
            && preg_match('~\Aassets/uploads/recipes/[a-f0-9]{32}\.(?:jpg|png|webp)\z~iD', $product['image_path'])
                ? $product['image_path']
                : null,
        'category' => trim((string)($product['category'] ?? '')),
        'category_label' => trim((string)($product['category'] ?? ''))
            ?: ($recipeCategoryAvailable ? 'Uncategorized' : 'Category unavailable'),
        'possible_servings' => $recipeIsComplete ? $possibleServings : 0,
        'availability_status' => $availabilityStatus,
        'recipe_complete' => $recipeIsComplete,
        'unit_price' => $unitPrice,
        'checkout_available' => $checkoutAvailable,
        'lines' => $lines,
    ];
}

$selectedOrderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
$selectedOrder = null;
$selectedOrderItems = [];
$estimatedDeductions = [];
$orderCalculationValid = true;
if ($selectedOrderId && $selectedOrderId > 0) {
    $orderStmt = $pdo->prepare(
        'SELECT o.*,u.full_name AS created_by_name
         FROM orders o LEFT JOIN users u ON u.id=o.created_by WHERE o.id=?'
    );
    $orderStmt->execute([$selectedOrderId]);
    $selectedOrder = $orderStmt->fetch(PDO::FETCH_ASSOC);
    if ($selectedOrder) {
        $orderItemsStmt = $pdo->prepare(
            'SELECT oi.id,oi.product_id,oi.product_name_snapshot,oi.quantity,oi.unit_price,oi.line_total,
                    p.unit_price AS catalog_unit_price
             FROM order_items oi JOIN products p ON p.id=oi.product_id
             WHERE oi.order_id=? ORDER BY oi.id'
        );
        $orderItemsStmt->execute([$selectedOrderId]);
        $selectedOrderItems = $orderItemsStmt->fetchAll(PDO::FETCH_ASSOC);
        if ($selectedOrder['status'] === 'confirmed') {
            $deductionStmt = $pdo->prepare(
                "SELECT i.id,
                        COALESCE(t.ingredient_name_snapshot,i.name,'Deleted ingredient') AS ingredient_name,
                        COALESCE(t.ingredient_unit_snapshot,i.unit,'') AS inventory_unit,
                        i.current_stock AS available_stock,i.minimum_stock,t.quantity
                 FROM inventory_transactions t LEFT JOIN ingredients i ON i.id=t.ingredient_id
                 WHERE t.order_id=? AND t.transaction_type='Stock Out'
                 ORDER BY ingredient_name"
            );
            $deductionStmt->execute([$selectedOrderId]);
            foreach ($deductionStmt->fetchAll(PDO::FETCH_ASSOC) as $deduction) {
                $deductionKey = $deduction['id'] === null
                    ? 'deleted-' . count($estimatedDeductions)
                    : (int)$deduction['id'];
                $estimatedDeductions[$deductionKey] = [
                    'name' => (string)$deduction['ingredient_name'],
                    'quantity' => (float)$deduction['quantity'],
                    'unit' => (string)$deduction['inventory_unit'],
                    'available' => $deduction['available_stock'] === null ? 0.0 : (float)$deduction['available_stock'],
                    'is_deleted' => $deduction['id'] === null,
                ];
            }
        } else {
            $orderRecipeStmt = $pdo->prepare(
                'SELECT r.quantity_per_serving,r.unit,i.id,i.name AS ingredient_name,i.unit AS inventory_unit,
                        i.current_stock AS available_stock,i.minimum_stock
                 FROM product_recipes r LEFT JOIN ingredients i ON i.id=r.ingredient_id AND i.archived_at IS NULL WHERE r.product_id=?'
            );
            foreach ($selectedOrderItems as $orderItem) {
                $orderRecipeStmt->execute([(int)$orderItem['product_id']]);
                $recipeLines = $orderRecipeStmt->fetchAll(PDO::FETCH_ASSOC);
                if (!$recipeLines) {
                    $orderCalculationValid = false;
                }
                foreach ($recipeLines as $recipeLine) {
                    if ($recipeLine['id'] === null) {
                        $orderCalculationValid = false;
                        continue;
                    }
                    $needed = beanstack_convert_quantity(
                        (float)$recipeLine['quantity_per_serving'] * (float)$orderItem['quantity'],
                        (string)$recipeLine['unit'],
                        (string)$recipeLine['inventory_unit']
                    );
                    if ($needed === null || $needed <= 0) {
                        $orderCalculationValid = false;
                        continue;
                    }
                    $ingredientId = (int)$recipeLine['id'];
                    if (!isset($estimatedDeductions[$ingredientId])) {
                        $estimatedDeductions[$ingredientId] = [
                            'name' => (string)$recipeLine['ingredient_name'],
                            'quantity' => 0.0,
                            'available' => (float)$recipeLine['available_stock'],
                            'minimum' => (float)$recipeLine['minimum_stock'],
                            'unit' => (string)$recipeLine['inventory_unit'],
                        ];
                    }
                    $estimatedDeductions[$ingredientId]['quantity'] += $needed;
                }
            }
        }
    }
}
$selectedOrderTotalForDisplay = null;
if ($selectedOrder) {
    $selectedOrderCalculatedTotal = 0.0;
    $selectedOrderPricesAvailable = true;
    foreach ($selectedOrderItems as &$selectedOrderItem) {
        $unitPrice = $selectedOrderItem['unit_price'];
        if ($unitPrice === null && $selectedOrder['status'] === 'draft') {
            $unitPrice = $selectedOrderItem['catalog_unit_price'];
        }
        $selectedOrderItem['display_unit_price'] = $unitPrice === null
            ? null
            : number_format((float)$unitPrice, 2, '.', '');
        $lineTotal = $selectedOrderItem['line_total'];
        if ($lineTotal === null && $selectedOrder['status'] === 'draft' && $unitPrice !== null) {
            $lineTotal = number_format(round((float)$unitPrice * (float)$selectedOrderItem['quantity'], 2, PHP_ROUND_HALF_UP), 2, '.', '');
        }
        $selectedOrderItem['display_line_total'] = $lineTotal === null
            ? null
            : number_format((float)$lineTotal, 2, '.', '');
        if ($selectedOrderItem['display_line_total'] === null) {
            $selectedOrderPricesAvailable = false;
        } else {
            $selectedOrderCalculatedTotal += (float)$selectedOrderItem['display_line_total'];
        }
    }
    unset($selectedOrderItem);
    if ($selectedOrder['payment_method'] === 'cash') {
        $selectedOrderTotalForDisplay = number_format((float)$selectedOrder['total'], 2, '.', '');
    } elseif ($selectedOrder['status'] === 'draft' && $selectedOrderPricesAvailable) {
        $selectedOrderTotalForDisplay = number_format($selectedOrderCalculatedTotal, 2, '.', '');
    }
}
$insufficientOrderStock = $selectedOrder
    && $selectedOrder['status'] === 'draft'
    && (!$orderCalculationValid || (bool)array_filter(
        $estimatedDeductions,
        static fn (array $deduction): bool => $deduction['quantity'] > $deduction['available'] + 0.0000005
    ));
$orderHistory = $pdo->query(
    'SELECT o.id,o.status,o.created_at,o.confirmed_at,o.subtotal,o.total,o.payment_method,
            o.amount_received,o.change_amount,u.full_name AS created_by_name,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id=o.id) AS item_count
     FROM orders o LEFT JOIN users u ON u.id=o.created_by
     ORDER BY o.id DESC LIMIT 50'
)->fetchAll(PDO::FETCH_ASSOC);
$orderHistoryItems = [];
$orderHistoryTransactions = [];
$orderHistoryIds = array_map(static fn (array $order): int => (int)$order['id'], $orderHistory);
if ($orderHistoryIds) {
    $historyPlaceholders = implode(',', array_fill(0, count($orderHistoryIds), '?'));
    $historyItemsStmt = $pdo->prepare(
        "SELECT order_id,product_id,product_name_snapshot,quantity,unit_price,line_total
         FROM order_items WHERE order_id IN ({$historyPlaceholders}) ORDER BY order_id,id"
    );
    $historyItemsStmt->execute($orderHistoryIds);
    foreach ($historyItemsStmt->fetchAll(PDO::FETCH_ASSOC) as $historyItem) {
        $orderHistoryItems[(int)$historyItem['order_id']][] = $historyItem;
    }
    $historyTransactionsStmt = $pdo->prepare(
        "SELECT t.order_id,
                COALESCE(t.ingredient_name_snapshot,i.name,'Deleted ingredient') AS ingredient_name,
                t.quantity,COALESCE(t.ingredient_unit_snapshot,i.unit,'') AS unit,t.created_at
         FROM inventory_transactions t LEFT JOIN ingredients i ON i.id=t.ingredient_id
         WHERE t.order_id IN ({$historyPlaceholders}) AND t.transaction_type='Stock Out'
         ORDER BY t.order_id,t.id"
    );
    $historyTransactionsStmt->execute($orderHistoryIds);
    foreach ($historyTransactionsStmt->fetchAll(PDO::FETCH_ASSOC) as $historyTransaction) {
        $orderHistoryTransactions[(int)$historyTransaction['order_id']][] = $historyTransaction;
    }
}
$orderTokenBytes = bin2hex(random_bytes(16));
$newOrderToken = substr($orderTokenBytes, 0, 8) . '-' . substr($orderTokenBytes, 8, 4) . '-4'
    . substr($orderTokenBytes, 13, 3) . '-a' . substr($orderTokenBytes, 17, 3) . '-' . substr($orderTokenBytes, 20, 12);
$showOrderSuccess = ($_GET['order_confirmed'] ?? '') === '1'
    && $selectedOrder
    && $selectedOrder['status'] === 'confirmed'
    && $selectedOrder['payment_method'] === 'cash';
