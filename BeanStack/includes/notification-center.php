<?php

/** Upserts a notification and reopens it when its content changes or it is reactivated. */
function beanstack_add_notification(
    PDO $pdo,
    int $userId,
    string $eventKey,
    string $category,
    string $severity,
    string $title,
    string $body,
    string $targetPage,
    ?int $targetId = null
): void {
    $validPages = ['dashboard','ingredients','alerts','reports','recipes','orders','sales','users','settings','audit_logs'];
    if ($userId <= 0
        || $eventKey === ''
        || !in_array($severity, ['info','success','warning','critical'], true)
        || !in_array($targetPage, $validPages, true)
        || ($targetId !== null && $targetId <= 0)) {
        throw new InvalidArgumentException('Invalid notification data.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO notifications
            (recipient_user_id,event_key,category,severity,title,body,target_page,target_id,is_read,is_active)
         VALUES (?,?,?,?,?,?,?, ?,0,1)
         ON DUPLICATE KEY UPDATE
            is_read=IF(is_active=0 OR severity<>VALUES(severity) OR title<>VALUES(title) OR body<>VALUES(body),0,is_read),
            created_at=IF(is_active=0 OR severity<>VALUES(severity) OR title<>VALUES(title) OR body<>VALUES(body),CURRENT_TIMESTAMP,created_at),
            category=VALUES(category),
            severity=VALUES(severity),
            title=VALUES(title),
            body=VALUES(body),
            target_page=VALUES(target_page),
            target_id=VALUES(target_id),
            is_active=1,
            updated_at=CURRENT_TIMESTAMP'
    );
    $stmt->execute([$userId,$eventKey,$category,$severity,$title,$body,$targetPage,$targetId]);
}

/** Delivers a notification only to users whose roles are explicitly allowed. */
function beanstack_notify_roles(
    PDO $pdo,
    array $roles,
    string $eventKey,
    string $category,
    string $severity,
    string $title,
    string $body,
    string $targetPage,
    ?int $targetId = null
): void {
    $roles = array_values(array_intersect($roles, ['admin','staff']));
    if (!$roles) return;

    $placeholders = implode(',', array_fill(0, count($roles), '?'));
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ({$placeholders}) ORDER BY id");
    $stmt->execute($roles);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $recipientId) {
        beanstack_add_notification(
            $pdo,
            (int)$recipientId,
            $eventKey,
            $category,
            $severity,
            $title,
            $body,
            $targetPage,
            $targetId
        );
    }
}

/** Deactivates stale notifications after reconciling one event-key family. */
function beanstack_deactivate_missing_notifications(PDO $pdo, int $userId, string $eventPrefix, array $activeKeys): void {
    $stmt = $pdo->prepare(
        'SELECT event_key FROM notifications
         WHERE recipient_user_id=? AND is_active=1 AND event_key LIKE ?'
    );
    $stmt->execute([$userId, $eventPrefix . '%']);
    $desired = array_fill_keys($activeKeys, true);
    $deactivate = $pdo->prepare(
        'UPDATE notifications SET is_active=0,updated_at=CURRENT_TIMESTAMP
         WHERE recipient_user_id=? AND event_key=? AND is_active=1'
    );
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $eventKey) {
        if (!isset($desired[$eventKey])) {
            $deactivate->execute([$userId,$eventKey]);
        }
    }
}

/** Reconciles active stock warnings against each recipient's current ingredient levels. */
function beanstack_sync_inventory_notifications(PDO $pdo, array $recipients, ?int $changedIngredientId = null): void {
    if (!$recipients) return;

    $ingredients = $pdo->query(
        'SELECT id,name,current_stock,minimum_stock,unit
         FROM ingredients WHERE archived_at IS NULL ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $states = [];
    foreach ($ingredients as $ingredient) {
        $stock = (float)$ingredient['current_stock'];
        $minimum = (float)$ingredient['minimum_stock'];
        if ($stock <= 0) {
            $severity = 'critical';
            $title = 'Ingredient out of stock';
            $body = $ingredient['name'] . ' is out of stock.';
        } elseif ($stock <= 1) {
            $severity = 'critical';
            $title = 'Critical ingredient stock';
            $body = $ingredient['name'] . ' has only '
                . beanstack_format_quantity($stock) . ' ' . $ingredient['unit'] . ' remaining.';
        } elseif ($stock <= $minimum) {
            $severity = 'warning';
            $title = 'Low ingredient stock';
            $body = $ingredient['name'] . ' is at '
                . beanstack_format_quantity($stock) . ' ' . $ingredient['unit']
                . ' (minimum ' . beanstack_format_quantity($minimum) . ' ' . $ingredient['unit'] . ').';
        } else {
            continue;
        }
        $eventKey = 'stock-state:' . (int)$ingredient['id'];
        $states[$eventKey] = [
            'severity' => $severity,
            'title' => $title,
            'body' => $body,
        ];
    }

    foreach ($recipients as $recipientId) {
        $recipientId = (int)$recipientId;
        beanstack_deactivate_missing_notifications($pdo, $recipientId, 'stock-state:', array_keys($states));
        foreach ($states as $eventKey => $state) {
            beanstack_add_notification(
                $pdo,
                $recipientId,
                $eventKey,
                'inventory',
                $state['severity'],
                $state['title'],
                $state['body'],
                'alerts'
            );
            if ($changedIngredientId !== null && $eventKey === 'stock-state:' . $changedIngredientId) {
                $pdo->prepare(
                    'UPDATE notifications SET is_read=0,created_at=CURRENT_TIMESTAMP
                     WHERE recipient_user_id=? AND event_key=? AND is_active=1'
                )->execute([$recipientId, $eventKey]);
            }
        }
    }
}

/** Keeps draft-order notifications aligned with the set of pending orders. */
function beanstack_sync_pending_order_notifications(PDO $pdo, array $recipients): void {
    $orders = $pdo->query(
        "SELECT o.id,GROUP_CONCAT(oi.product_name_snapshot ORDER BY oi.id SEPARATOR ', ') AS products
         FROM orders o
         LEFT JOIN order_items oi ON oi.order_id=o.id
         WHERE o.status='draft'
         GROUP BY o.id
         ORDER BY o.created_at,o.id"
    )->fetchAll(PDO::FETCH_ASSOC);
    $activeKeys = [];
    foreach ($orders as $order) {
        $orderId = (int)$order['id'];
        $eventKey = 'pending-order:' . $orderId;
        $activeKeys[] = $eventKey;
        foreach ($recipients as $recipientId) {
            beanstack_add_notification(
                $pdo,
                (int)$recipientId,
                $eventKey,
                'orders',
                'warning',
                'Order needs confirmation',
                'Order #' . $orderId . ' is waiting for confirmation.'
                    . (!empty($order['products']) ? ' Items: ' . $order['products'] . '.' : ''),
                'orders',
                $orderId
            );
        }
    }

    foreach ($recipients as $recipientId) {
        beanstack_deactivate_missing_notifications($pdo, (int)$recipientId, 'pending-order:', $activeKeys);
    }
}

/** Summarizes confirmed orders for the half-open date interval [$start, $end). */
function beanstack_sales_product_rows(PDO $pdo, string $start, string $end): array {
    $stmt = $pdo->prepare(
        "SELECT oi.product_id,oi.product_name_snapshot AS product_name,
                COUNT(DISTINCT o.id) AS order_count,COALESCE(SUM(oi.quantity),0) AS units_sold
         FROM orders o
         JOIN order_items oi ON oi.order_id=o.id
         WHERE o.status='confirmed'
           AND COALESCE(o.confirmed_at,o.created_at)>=?
           AND COALESCE(o.confirmed_at,o.created_at)<?
         GROUP BY oi.product_id,oi.product_name_snapshot
         HAVING COUNT(DISTINCT o.id)>0
         ORDER BY order_count DESC,units_sold DESC,product_name"
    );
    $stmt->execute([$start,$end]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Reconciles sales highlights, demand changes, and recipe-stock forecasts. */
function beanstack_sync_sales_notifications(PDO $pdo, array $recipients, DateTimeImmutable $now): void {
    if (!$recipients) return;

    $weekStart = $now->modify('monday this week')->setTime(0,0,0);
    $weekRows = beanstack_sales_product_rows(
        $pdo,
        $weekStart->format('Y-m-d H:i:s'),
        $now->format('Y-m-d H:i:s')
    );
    $weeklyTop = $weekRows[0] ?? null;
    $rollingStart = $now->modify('-30 days');
    $rollingRows = beanstack_sales_product_rows(
        $pdo,
        $rollingStart->format('Y-m-d H:i:s'),
        $now->format('Y-m-d H:i:s')
    );
    $topRecipesEventKey = 'top-recipes-30d:' . $now->format('Y-m');
    $activeTopRecipesKeys = $rollingRows ? [$topRecipesEventKey] : [];
    foreach ($recipients as $recipientId) {
        beanstack_deactivate_missing_notifications(
            $pdo,
            (int)$recipientId,
            'top-recipes-30d:',
            $activeTopRecipesKeys
        );
    }

    if ($rollingRows) {
        $topRecipes = array_map(
            static function (array $product): string {
                $orders = (int)$product['order_count'];
                return $product['product_name'] . ' (' . $orders . ' '
                    . ($orders === 1 ? 'order' : 'orders') . ')';
            },
            array_slice($rollingRows, 0, 3)
        );
        beanstack_notify_roles(
            $pdo,
            ['admin','staff'],
            $topRecipesEventKey,
            'sales',
            'success',
            'Top recipes in the last 30 days',
            implode('; ', $topRecipes) . '.',
            'sales'
        );
    }

    $weeklyTopEventKey = 'weekly-top-seller:' . $weekStart->format('Y-m-d');
    $activeWeeklyTopKeys = $weeklyTop ? [$weeklyTopEventKey] : [];
    foreach ($recipients as $recipientId) {
        beanstack_deactivate_missing_notifications(
            $pdo,
            (int)$recipientId,
            'weekly-top-seller:',
            $activeWeeklyTopKeys
        );
    }

    if ($weeklyTop) {
        $name = (string)$weeklyTop['product_name'];
        $orders = (int)$weeklyTop['order_count'];
        beanstack_notify_roles(
            $pdo,
            ['admin','staff'],
            $weeklyTopEventKey,
            'sales',
            'success',
            'Weekly top seller',
            $name . ' is the top-selling recipe this week (' . $orders . ' '
                . ($orders === 1 ? 'order' : 'orders') . ').',
            'sales'
        );
    }

    $monthStart = $now->modify('first day of this month')->setTime(0,0,0);
    $monthRows = beanstack_sales_product_rows(
        $pdo,
        $monthStart->format('Y-m-d H:i:s'),
        $now->format('Y-m-d H:i:s')
    );
    foreach ($monthRows as $product) {
        $orderCount = (int)$product['order_count'];
        if ($orderCount < 100) continue;
        beanstack_notify_roles(
            $pdo,
            ['admin','staff'],
            'sales-milestone:' . (int)$product['product_id'] . ':' . $monthStart->format('Y-m'),
            'sales',
            'success',
            'Recipe sales milestone',
            $product['product_name'] . ' passed 100 orders this month (' . $orderCount . ' orders).',
            'sales'
        );
    }

    $currentWeekStart = $now->modify('-7 days');
    $previousWeekStart = $now->modify('-14 days');
    $demandStmt = $pdo->prepare(
        "SELECT oi.product_id,oi.product_name_snapshot AS product_name,
                COUNT(DISTINCT CASE WHEN COALESCE(o.confirmed_at,o.created_at)>=? THEN o.id END) AS recent_orders,
                COUNT(DISTINCT CASE WHEN COALESCE(o.confirmed_at,o.created_at)<? THEN o.id END) AS previous_orders
         FROM orders o
         JOIN order_items oi ON oi.order_id=o.id
         WHERE o.status='confirmed'
           AND COALESCE(o.confirmed_at,o.created_at)>=?
           AND COALESCE(o.confirmed_at,o.created_at)<?
         GROUP BY oi.product_id,oi.product_name_snapshot"
    );
    $demandStmt->execute([
        $currentWeekStart->format('Y-m-d H:i:s'),
        $currentWeekStart->format('Y-m-d H:i:s'),
        $previousWeekStart->format('Y-m-d H:i:s'),
        $now->format('Y-m-d H:i:s'),
    ]);
    $demandRows = $demandStmt->fetchAll(PDO::FETCH_ASSOC);
    $weekEventKey = $weekStart->format('Y-m-d');
    foreach ($demandRows as $product) {
        $recent = (int)$product['recent_orders'];
        $previous = (int)$product['previous_orders'];
        if ($previous < 1 || $recent < 5 || $recent < ($previous * 1.35)) continue;
        $increase = (int)round((($recent - $previous) / $previous) * 100);
        beanstack_notify_roles(
            $pdo,
            ['admin','staff'],
            'sales-demand:' . (int)$product['product_id'] . ':' . $weekEventKey,
            'sales',
            'info',
            'Recipe demand is rising',
            $product['product_name'] . ' orders are up ' . $increase
                . '% compared with the previous 7 days (' . $recent . ' vs ' . $previous . ' orders).',
            'sales'
        );
    }

    $stockCandidate = $weeklyTop ?? ($rollingRows[0] ?? null);
    $forecastDays = $weeklyTop ? 7 : 30;
    $forecastUnits = 0.0;
    $weeklyDemandEstimate = 0.0;
    if ($stockCandidate) {
        $unitsStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(oi.quantity),0)
             FROM orders o JOIN order_items oi ON oi.order_id=o.id
             WHERE o.status='confirmed' AND oi.product_id=?
               AND COALESCE(o.confirmed_at,o.created_at)>=?
               AND COALESCE(o.confirmed_at,o.created_at)<?"
        );
        $forecastStart = $forecastDays === 7 ? $now->modify('-7 days') : $rollingStart;
        $unitsStmt->execute([
            (int)$stockCandidate['product_id'],
            $forecastStart->format('Y-m-d H:i:s'),
            $now->format('Y-m-d H:i:s'),
        ]);
        $forecastUnits = (float)$unitsStmt->fetchColumn();
        $weeklyDemandEstimate = $forecastDays === 7 ? $forecastUnits : $forecastUnits * 7 / 30;
    }

    $stockHeadUps = [];
    if ($stockCandidate && $forecastUnits > 0) {
        $recipeStmt = $pdo->prepare(
            'SELECT r.ingredient_id,r.quantity_per_serving,r.unit AS recipe_unit,
                    i.name AS ingredient_name,i.unit AS inventory_unit,i.current_stock
             FROM product_recipes r
             JOIN ingredients i ON i.id=r.ingredient_id
             JOIN products p ON p.id=r.product_id
             WHERE r.product_id=? AND p.is_active=1
               AND NOT EXISTS (
                   SELECT 1 FROM product_recipes archived_recipe
                   JOIN ingredients archived_ingredient ON archived_ingredient.id=archived_recipe.ingredient_id
                   WHERE archived_recipe.product_id=p.id AND archived_ingredient.archived_at IS NOT NULL
               )
             ORDER BY i.name'
        );
        $recipeStmt->execute([(int)$stockCandidate['product_id']]);
        foreach ($recipeStmt->fetchAll(PDO::FETCH_ASSOC) as $recipeLine) {
            $required = beanstack_convert_quantity(
                (float)$recipeLine['quantity_per_serving'],
                (string)$recipeLine['recipe_unit'],
                (string)$recipeLine['inventory_unit']
            );
            if ($required === null || $required <= 0) {
                error_log('BeanStack notification skipped an incompatible recipe unit for product ' . (int)$stockCandidate['product_id']);
                continue;
            }
            $stock = (float)$recipeLine['current_stock'];
            if ($stock <= 0) continue;
            $availableServings = (int)floor($stock / $required);
            if ($availableServings > $weeklyDemandEstimate) continue;
            $ingredientId = (int)$recipeLine['ingredient_id'];
            $eventKey = 'recipe-stock:' . (int)$stockCandidate['product_id'] . ':' . $ingredientId;
            $stockHeadUps[$eventKey] = [
                'ingredient' => (string)$recipeLine['ingredient_name'],
                'product' => (string)$stockCandidate['product_name'],
                'servings' => $availableServings,
                'period_sales' => beanstack_format_quantity($forecastUnits),
                'period_label' => $forecastDays === 7 ? 'in the last 7 days' : 'in the last 30 days',
                'weekly_estimate' => beanstack_format_quantity($weeklyDemandEstimate),
            ];
        }
    }

    foreach ($recipients as $recipientId) {
        $recipientId = (int)$recipientId;
        beanstack_deactivate_missing_notifications($pdo, $recipientId, 'recipe-stock:', array_keys($stockHeadUps));
        foreach ($stockHeadUps as $eventKey => $stockHeadUp) {
            beanstack_add_notification(
                $pdo,
                $recipientId,
                $eventKey,
                'inventory',
                'warning',
                'Top recipe may run low',
                $stockHeadUp['product'] . ' sold ' . $stockHeadUp['period_sales'] . ' servings '
                    . $stockHeadUp['period_label'] . ' (about ' . $stockHeadUp['weekly_estimate']
                    . ' per week); current ' . $stockHeadUp['ingredient']
                    . ' stock supports about ' . $stockHeadUp['servings'] . ' servings.',
                'ingredients'
            );
        }
    }
}

/** Refreshes inventory, pending-order, and sales notifications for all eligible users. */
function beanstack_sync_notifications(PDO $pdo, DateTimeImmutable $now): void {
    $recipientRows = $pdo->query("SELECT id FROM users WHERE role IN ('admin','staff') ORDER BY id")
        ->fetchAll(PDO::FETCH_COLUMN);
    $recipients = array_map('intval', $recipientRows);
    beanstack_sync_inventory_notifications($pdo, $recipients);
    beanstack_sync_pending_order_notifications($pdo, $recipients);
    beanstack_sync_sales_notifications($pdo, $recipients, $now);
}

/** Returns the unread count and up to 40 active notifications for one user. */
function beanstack_load_notifications(PDO $pdo, int $userId): array {
    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE recipient_user_id=? AND is_active=1 AND is_read=0'
    );
    $countStmt->execute([$userId]);
    $unreadCount = (int)$countStmt->fetchColumn();

    $listStmt = $pdo->prepare(
        'SELECT id,category,severity,title,body,target_page,target_id,is_read,created_at
         FROM notifications
         WHERE recipient_user_id=? AND is_active=1
         ORDER BY is_read,created_at DESC,id DESC
         LIMIT 40'
    );
    $listStmt->execute([$userId]);
    return [
        'unread_count' => $unreadCount,
        'items' => $listStmt->fetchAll(PDO::FETCH_ASSOC),
    ];
}
