<?php
if ($_SERVER['REQUEST_METHOD'] === 'GET'
    && $page === 'ingredients'
    && array_key_exists('ingredient_history', $_GET)) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $ingredientId = filter_var($_GET['ingredient_history'], FILTER_VALIDATE_INT);
    if (!$ingredientId || $ingredientId < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Choose a valid ingredient.']);
        exit;
    }
    try {
        $ingredientStmt = $pdo->prepare('SELECT id,name,unit,current_stock FROM ingredients WHERE id=?');
        $ingredientStmt->execute([$ingredientId]);
        $ingredient = $ingredientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$ingredient) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'This ingredient no longer exists.']);
            exit;
        }
        $historyStmt = $pdo->prepare(
            'SELECT t.transaction_type,t.quantity,t.remarks,t.created_at,u.full_name
             FROM inventory_transactions t
             LEFT JOIN users u ON u.id=t.user_id
             WHERE t.ingredient_id=?
             ORDER BY t.created_at DESC,t.id DESC
             LIMIT 100'
        );
        $historyStmt->execute([$ingredientId]);
        $transactions = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'success' => true,
            'ingredient' => $ingredient,
            'transactions' => $transactions,
            'limited' => count($transactions) === 100,
        ]);
    } catch (Throwable $exception) {
        error_log('BeanStack ingredient history request failed for ingredient ID ' . $ingredientId . ': ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Stock history could not be loaded. Please try again.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET'
    && $page === 'audit_logs'
    && array_key_exists('audit_order_details', $_GET)) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $auditEventId = filter_var($_GET['audit_order_details'], FILTER_VALIDATE_INT);
    if (!$auditEventId || $auditEventId < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Choose a valid audit event.']);
        exit;
    }
    try {
        $auditEventStmt = $pdo->prepare(
            'SELECT a.id,a.user_id,a.action,a.details,a.created_at,u.full_name
             FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
             WHERE a.id=?'
        );
        $auditEventStmt->execute([$auditEventId]);
        $auditEvent = $auditEventStmt->fetch(PDO::FETCH_ASSOC);
        $orderActions = ['POS Checkout Completed', 'Order Confirmed', 'Order Cancelled'];
        if (!$auditEvent || !in_array((string)$auditEvent['action'], $orderActions, true)
            || !preg_match('/\border #([1-9][0-9]*)\b/i', (string)$auditEvent['details'], $orderMatch)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'This audit event is not linked to a saved order.']);
            exit;
        }
        $auditOrderId = (int)$orderMatch[1];
        $auditOrderStmt = $pdo->prepare(
            'SELECT o.id,o.status,o.created_at,o.confirmed_at,o.cancelled_at,
                    creator.full_name AS created_by_name
             FROM orders o LEFT JOIN users creator ON creator.id=o.created_by
             WHERE o.id=?'
        );
        $auditOrderStmt->execute([$auditOrderId]);
        $auditOrder = $auditOrderStmt->fetch(PDO::FETCH_ASSOC);
        if (!$auditOrder) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'The linked order was not found.']);
            exit;
        }
        $auditOrderItemsStmt = $pdo->prepare(
            'SELECT product_name_snapshot,quantity FROM order_items WHERE order_id=? ORDER BY id'
        );
        $auditOrderItemsStmt->execute([$auditOrderId]);
        $auditOrderItems = array_map(
            static fn(array $item): array => [
                'product' => (string)$item['product_name_snapshot'],
                'quantity' => beanstack_format_quantity($item['quantity']),
            ],
            $auditOrderItemsStmt->fetchAll(PDO::FETCH_ASSOC)
        );
        $auditOrderDeductionsStmt = $pdo->prepare(
            "SELECT t.id AS transaction_id,t.ingredient_id,t.quantity,t.created_at,t.remarks,
                    COALESCE(i.name,CONCAT('Ingredient #',t.ingredient_id)) AS ingredient_name,
                    COALESCE(i.unit,'') AS unit,u.full_name AS recorded_by
             FROM inventory_transactions t
             LEFT JOIN ingredients i ON i.id=t.ingredient_id
             LEFT JOIN users u ON u.id=t.user_id
             WHERE t.order_id=? AND t.transaction_type='Stock Out'
             ORDER BY t.id"
        );
        $auditOrderDeductionsStmt->execute([$auditOrderId]);
        $auditOrderDeductions = beanstack_apply_transaction_unit_history($pdo, $auditOrderDeductionsStmt->fetchAll(PDO::FETCH_ASSOC));
        $auditOrderDeductions = array_map(
            static fn(array $deduction): array => [
                'transaction_id' => (int)$deduction['transaction_id'],
                'ingredient' => (string)$deduction['ingredient_name'],
                'quantity' => beanstack_format_quantity($deduction['quantity']),
                'unit' => beanstack_display_unit((string)$deduction['unit']),
                'date' => (string)$deduction['created_at'],
                'recorded_by' => (string)($deduction['recorded_by'] ?? 'Unknown user'),
            ],
            $auditOrderDeductions
        );
        $auditOrderReversalsStmt = $pdo->prepare(
            "SELECT t.id AS transaction_id,t.ingredient_id,t.quantity,t.created_at,t.remarks,
                    COALESCE(i.name,CONCAT('Ingredient #',t.ingredient_id)) AS ingredient_name,
                    COALESCE(i.unit,'') AS unit
             FROM inventory_transactions t
             LEFT JOIN ingredients i ON i.id=t.ingredient_id
             WHERE t.transaction_type='Stock In'
               AND t.remarks LIKE ?
             ORDER BY t.id"
        );
        $auditOrderReversalsStmt->execute(['%Cancellation reversal for Order #' . $auditOrderId . '.%']);
        $auditOrderReversals = beanstack_apply_transaction_unit_history($pdo, $auditOrderReversalsStmt->fetchAll(PDO::FETCH_ASSOC));
        $auditOrderReversals = array_map(
            static fn(array $reversal): array => [
                'transaction_id' => (int)$reversal['transaction_id'],
                'ingredient' => (string)$reversal['ingredient_name'],
                'quantity' => beanstack_format_quantity($reversal['quantity']),
                'unit' => beanstack_display_unit((string)$reversal['unit']),
                'date' => (string)$reversal['created_at'],
            ],
            $auditOrderReversals
        );
        echo json_encode([
            'success' => true,
            'event' => [
                'id' => (int)$auditEvent['id'],
                'action' => (string)$auditEvent['action'],
                'details' => (string)($auditEvent['details'] ?? ''),
                'created_at' => (string)$auditEvent['created_at'],
                'processed_by' => (string)($auditEvent['full_name'] ?? 'Former or unknown user'),
            ],
            'order' => [
                'id' => (int)$auditOrder['id'],
                'status' => (string)$auditOrder['status'],
                'created_at' => (string)$auditOrder['created_at'],
                'confirmed_at' => $auditOrder['confirmed_at'] === null ? null : (string)$auditOrder['confirmed_at'],
                'cancelled_at' => $auditOrder['cancelled_at'] === null ? null : (string)$auditOrder['cancelled_at'],
                'created_by' => (string)($auditOrder['created_by_name'] ?? 'Not recorded'),
            ],
            'items' => $auditOrderItems,
            'deductions' => $auditOrderDeductions,
            'reversals' => $auditOrderReversals,
        ]);
    } catch (Throwable $exception) {
        error_log('BeanStack audit order details request failed for audit event ID ' . $auditEventId . ': ' . $exception->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Order details could not be loaded. Please try again.']);
    }
    exit;
}
