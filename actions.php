<?php

/* Routes submitted actions and gathers data for the main application pages. */
date_default_timezone_set('Asia/Manila');
$beanStackManilaNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$beanStackGreetingHour = (int)$beanStackManilaNow->format('G');
$beanStackGreeting = $beanStackGreetingHour < 12 ? 'morning' : ($beanStackGreetingHour < 18 ? 'afternoon' : 'evening');
$beanStackRecipeJsonRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && in_array(($_POST['action'] ?? ''), ['save_recipe', 'manage_recipe_category'], true)
    && str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$beanStackInventoryJsonRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'transaction'
    && ($_POST['return_page'] ?? '') === 'ingredients'
    && str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$beanStackIngredientCategoryJsonRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && in_array(($_POST['action'] ?? ''), ['add_ingredient_category', 'rename_ingredient_category', 'delete_ingredient_category'], true)
    && str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$beanStackJsonRequest = $beanStackRecipeJsonRequest || $beanStackInventoryJsonRequest || $beanStackIngredientCategoryJsonRequest;
if ($beanStackJsonRequest) {
    ob_start();
}
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/inventory-units.php';
require_once __DIR__ . '/includes/notification-center.php';
if (!function_exists('beanstack_is_valid_date')) {
    /** Accepts only real calendar dates in the application's YYYY-MM-DD format. */
    function beanstack_is_valid_date(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Asia/Manila'));
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && $date->format('Y-m-d') === $value
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }
}
require_once __DIR__ . '/includes/audit-log-filters.php';
if ($beanStackJsonRequest && !logged_in()) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Your session has expired. Sign in again and retry.']);
    exit;
}
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    if ($beanStackJsonRequest) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Your security token has expired. Reload the page and retry.']);
        exit;
    }
    http_response_code(403);
    exit('Invalid or missing security token. Reload the page and try again.');
}
if ($beanStackInventoryJsonRequest
    && ($_POST['transaction_type'] ?? '') === 'Stock Adjustment'
    && !is_admin()) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Only administrators can adjust stock.']);
    exit;
}
if ($beanStackRecipeJsonRequest && !is_admin()) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    $message = ($_POST['action'] ?? '') === 'manage_recipe_category'
        ? 'Only administrators can manage recipe categories.'
        : 'Only administrators can save recipes.';
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}
if ($beanStackIngredientCategoryJsonRequest && !is_admin()) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Only administrators can manage ingredient categories.']);
    exit;
}

// Fallback audit logger: config.php may not define this helper in some installations.
// Keep audit logging failures from interrupting a successful stock transaction.
if (!function_exists('write_audit_log')) {
    /** Writes an audit entry without allowing logging failures to interrupt the request. */
    function write_audit_log(PDO $pdo, string $action, string $details, array $changes = []): void
    {
        try {
            if ($changes !== []) {
                $structuredDetails = json_encode(
                    ['summary' => $details, 'changes' => array_values($changes)],
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                );
                if (!is_string($structuredDetails)) {
                    throw new RuntimeException('Audit change details could not be encoded.');
                }
                $details = $structuredDetails;
            }
            $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
            $stmt->execute([$_SESSION['user_id'] ?? null, $action, $details]);
        } catch (Throwable $exception) {
            error_log('BeanStack audit log write failed for action "' . $action . '": ' . $exception->getMessage());
        }
    }
}

$page = $_GET['page'] ?? 'dashboard';
// Stock movement history is now part of Reports; keep old links working.
if ($page === 'transactions') {
    $page = 'reports';
}
$allowed = ['dashboard','ingredients','transactions','alerts','reports','recipes','orders','sales','users','settings','audit_logs'];
if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
}
if (in_array($page, ['users','audit_logs'], true)) {
    require_admin();
}
if ($page === 'orders') {
    require_staff();
}
if ($page === 'sales' && !is_staff() && !is_admin()) {
    require_login();
    http_response_code(403);
    exit('Access denied. This page is for administrators and staff members.');
}

require __DIR__ . '/includes/handlers/read-endpoints.php';

$reportToday = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
$reportPeriodValue = $_GET['report_period'] ?? 'today';
$reportPeriod = is_string($reportPeriodValue) && in_array($reportPeriodValue, ['today', 'last7', 'last30', 'month', 'custom'], true)
    ? $reportPeriodValue
    : 'today';
$reportStartInputValue = $_GET['report_start_date'] ?? '';
$reportEndInputValue = $_GET['report_end_date'] ?? '';
$reportStartInput = is_string($reportStartInputValue) ? trim($reportStartInputValue) : '';
$reportEndInput = is_string($reportEndInputValue) ? trim($reportEndInputValue) : '';
$reportRangeError = '';
$reportStart = $reportPeriod === 'today'
    ? $reportToday
    : ($reportPeriod === 'month'
        ? $reportToday->modify('first day of this month')
        : $reportToday->modify($reportPeriod === 'last30' ? '-29 days' : '-6 days'));
$reportEnd = $reportToday;
if ($reportPeriod === 'custom') {
    $customStart = $reportStartInput;
    $customEnd = $reportEndInput;
    if (!beanstack_is_valid_date($customStart)
        || !beanstack_is_valid_date($customEnd)) {
        $reportRangeError = 'Choose a valid start and end date for the custom report range.';
    } elseif ($customStart > $customEnd) {
        $reportRangeError = 'The custom range end date must be on or after the start date.';
    } else {
        $reportStart = new DateTimeImmutable($customStart, new DateTimeZone('Asia/Manila'));
        $reportEnd = new DateTimeImmutable($customEnd, new DateTimeZone('Asia/Manila'));
    }
}
if ($reportRangeError !== '') {
    $reportPeriod = 'today';
    $reportStart = $reportToday;
    $reportEnd = $reportToday;
}
$reportStartDate = $reportStart->format('Y-m-d');
$reportEndDate = $reportEnd->format('Y-m-d');
$reportRangeLabel = $reportStart->format('M j, Y') . ($reportStartDate === $reportEndDate ? '' : ' – ' . $reportEnd->format('M j, Y'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if (in_array($action, ['create_order','confirm_order','cancel_order'], true)) {
            require_staff();
        }
        if (in_array($action, ['save_recipe','manage_recipe_category','save_product_price','delete_recipe','set_recipe_publication','create_order','confirm_order','cancel_order'], true)) {
            require_once __DIR__ . '/includes/handlers/recipes-and-orders.php';
        }
        $handlerFiles = [
            'save_product' => 'inventory.php',
            'archive_ingredient' => 'inventory.php',
            'restore_archived_ingredients' => 'inventory.php',
            'delete_archived_ingredients' => 'inventory.php',
            'transaction' => 'inventory.php',
            'add_ingredient_category' => 'inventory.php',
            'rename_ingredient_category' => 'inventory.php',
            'delete_ingredient_category' => 'inventory.php',
            'delete_user' => 'users.php',
            'delete_audit_logs' => 'audit-logs.php',
            'change_password' => 'users.php',
            'mark_notification_read' => 'notifications.php',
            'mark_all_notifications_read' => 'notifications.php',
        ];
        if (isset($handlerFiles[$action])) {
            require_once __DIR__ . '/includes/handlers/' . $handlerFiles[$action];
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof RuntimeException) {
            $message = $ex->getMessage();
        } else {
            error_log('BeanStack action failed for "' . (string)$action . '": ' . $ex->getMessage());
            $message = $ex instanceof PDOException
                ? 'Unable to save because of a database error. Please try again.'
                : 'Unable to complete this request. Please try again or contact an administrator.';
        }
        if ($beanStackJsonRequest) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            http_response_code($ex instanceof RuntimeException ? 422 : 500);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }
        flash($message, 'danger');
        redirect('index.php?page=' . $page . (!empty($_POST['popup_mode']) && in_array($page, ['users','settings'], true) ? '&popup=1' : ''));
    }
}
beanstack_sync_notifications($pdo, $beanStackManilaNow);
$notificationState = beanstack_load_notifications($pdo, (int)$_SESSION['user_id']);
$notificationUnreadCount = $notificationState['unread_count'];
$notificationItems = $notificationState['items'];
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$totalingredients = (int)$pdo->query("SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL")->fetchColumn();
$totalValue = (float)$pdo->query("SELECT COALESCE(SUM(current_stock * unit_cost),0) FROM ingredients WHERE archived_at IS NULL")->fetchColumn();
$lowCount = (int)$pdo->query("SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock <= minimum_stock")->fetchColumn();
$dashboardLowCount = (int)$pdo->query("SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock <= minimum_stock AND current_stock > 0")->fetchColumn();
$inStockCount = (int)$pdo->query("SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock > 0 AND current_stock > minimum_stock")->fetchColumn();
$outOfStockCount = (int)$pdo->query("SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock <= 0")->fetchColumn();
$todayCountStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM inventory_transactions WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)'
);
$todayCountStmt->execute([$reportToday->format('Y-m-d'), $reportToday->format('Y-m-d')]);
$todayCount = (int)$todayCountStmt->fetchColumn();
$ingredients = $pdo->query(
    "SELECT p.*,c.name AS category,
            (SELECT COUNT(*) FROM product_recipes r WHERE r.ingredient_id=p.id) AS recipe_count,
            (SELECT COUNT(*) FROM stock_batches b WHERE b.ingredient_id=p.id) AS batch_count
     FROM ingredients p LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.archived_at IS NULL
     ORDER BY p.name"
)->fetchAll();
$archivedIngredients = $page === 'ingredients' && is_admin()
    ? $pdo->query(
        "SELECT p.*,c.name AS category,
                (SELECT COUNT(*) FROM product_recipes r WHERE r.ingredient_id=p.id) AS recipe_count,
                (SELECT COUNT(*) FROM inventory_transactions t WHERE t.ingredient_id=p.id) AS transaction_count,
                (SELECT COUNT(*) FROM stock_batches b WHERE b.ingredient_id=p.id) AS batch_count
         FROM ingredients p LEFT JOIN categories c ON c.id=p.category_id
         WHERE p.archived_at IS NOT NULL
         ORDER BY p.archived_at DESC,p.name"
    )->fetchAll(PDO::FETCH_ASSOC)
    : [];
$lowItems = $pdo->query("SELECT * FROM ingredients WHERE archived_at IS NULL AND current_stock <= minimum_stock ORDER BY current_stock ASC LIMIT 8")->fetchAll();
$dashboardAttentionItems = $page === 'dashboard'
    ? $pdo->query("SELECT * FROM ingredients WHERE archived_at IS NULL AND (current_stock <= 0 OR (current_stock <= minimum_stock AND current_stock > 0)) ORDER BY CASE WHEN current_stock <= 0 THEN 0 ELSE 1 END, current_stock ASC, name ASC LIMIT 5")->fetchAll()
    : [];
$recent = $page === 'dashboard'
    ? $pdo->query(
        "SELECT t.*,
                COALESCE(t.ingredient_name_snapshot,p.name,'Deleted ingredient') AS product_name,
                COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit,
                p.current_stock,p.minimum_stock,u.full_name,u.role
         FROM inventory_transactions t
         LEFT JOIN ingredients p ON p.id=t.ingredient_id
         LEFT JOIN users u ON u.id=t.user_id
         ORDER BY t.created_at DESC,t.id DESC LIMIT 30"
    )->fetchAll()
    : [];
$lastInventoryUpdate = $pdo->query("SELECT MAX(created_at) FROM inventory_transactions")->fetchColumn();
if ($page === 'reports') {
    $transactionStmt = $pdo->prepare(
        "SELECT t.*,
                COALESCE(t.ingredient_name_snapshot,p.name,'Deleted ingredient') AS product_name,
                COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit,u.full_name
         FROM inventory_transactions t
         LEFT JOIN ingredients p ON p.id=t.ingredient_id
         LEFT JOIN users u ON u.id=t.user_id
         WHERE t.created_at >= ? AND t.created_at < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY t.created_at DESC, t.id DESC"
    );
    $transactionStmt->execute([$reportStartDate, $reportEndDate]);
    $transactions = $transactionStmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $transactions = $pdo->query(
        "SELECT t.*,
                COALESCE(t.ingredient_name_snapshot,p.name,'Deleted ingredient') AS product_name,
                COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit,u.full_name
         FROM inventory_transactions t
         LEFT JOIN ingredients p ON p.id=t.ingredient_id
         LEFT JOIN users u ON u.id=t.user_id
         ORDER BY t.created_at DESC LIMIT 100"
    )->fetchAll();
}
$periodTransactionsStmt = $pdo->prepare(
    "SELECT t.*,
            COALESCE(t.ingredient_name_snapshot,p.name,'Deleted ingredient') AS product_name,
            COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit,u.full_name,o.status AS order_status
     FROM inventory_transactions t
     LEFT JOIN ingredients p ON p.id=t.ingredient_id
     LEFT JOIN users u ON u.id=t.user_id
     LEFT JOIN orders o ON o.id=t.order_id
     WHERE t.created_at >= ? AND t.created_at < DATE_ADD(?, INTERVAL 1 DAY)
     ORDER BY t.created_at DESC,t.id DESC"
);
$periodTransactionsStmt->execute([$reportStartDate, $reportEndDate]);
$todayTransactions = $periodTransactionsStmt->fetchAll(PDO::FETCH_ASSOC);
/** Applies historical units and display formatting to transaction rows. */
$formatTransactionRows = static function (array $rows) use ($pdo): array {
    $rows = beanstack_apply_transaction_unit_history($pdo, $rows);
    foreach ($rows as &$row) {
        $row['quantity'] = beanstack_format_quantity($row['quantity']);
        $row['unit'] = beanstack_display_unit((string)$row['unit']);
    }
    unset($row);
    return $rows;
};
$transactions = $formatTransactionRows($transactions);
$todayTransactions = $formatTransactionRows($todayTransactions);
$recent = $formatTransactionRows($recent);
/** Infers whether a stock adjustment increased or decreased inventory. */
$dashboardAdjustmentDirection = static function (array $transaction): ?string {
    $remarks = (string)($transaction['remarks'] ?? '');
    if (preg_match('/^Stock Adjustment \((increase|decrease);/i', $remarks, $match)) {
        return strtolower($match[1]);
    }

    $number = '([0-9]+(?:\.[0-9]+)?|\.[0-9]+)';
    $previousCount = [];
    $actualCount = [];
    if (preg_match_all('/previous stock:\s*' . $number . '/i', $remarks, $previousCount) === 1
        && preg_match_all('/actual count:\s*' . $number . '/i', $remarks, $actualCount) === 1) {
        $difference = (float)$actualCount[1][0] - (float)$previousCount[1][0];
        if (abs($difference) > 0.00001
            && abs(abs($difference) - (float)($transaction['quantity'] ?? 0)) <= 0.00001) {
            return $difference > 0 ? 'increase' : 'decrease';
        }
    }

    return null;
};
foreach ($recent as &$activity) {
    $adjustmentDirection = $activity['transaction_type'] === 'Adjustment'
        ? $dashboardAdjustmentDirection($activity)
        : null;
    $activity['dashboard_movement'] = match ($activity['transaction_type']) {
        'Stock In' => 'added',
        'Stock Out', 'Waste' => 'removed',
        'Adjustment' => $adjustmentDirection === 'increase'
            ? 'added'
            : ($adjustmentDirection === 'decrease' ? 'removed' : ''),
        default => '',
    };
}
unset($activity);
$dashboardHasActivityRoles = count(array_filter(
    $recent,
    static fn (array $activity): bool => in_array(($activity['role'] ?? ''), ['admin', 'staff'], true)
)) > 0;
$todayOrderIds = array_values(array_unique(array_filter(array_map(
    static fn (array $row): int => (int)($row['order_id'] ?? 0),
    $todayTransactions
))));
$todayOrderItems = [];
if ($todayOrderIds) {
    $orderItemPlaceholders = implode(',', array_fill(0, count($todayOrderIds), '?'));
    $todayOrderItemStmt = $pdo->prepare(
        "SELECT order_id,product_name_snapshot,quantity
         FROM order_items WHERE order_id IN ({$orderItemPlaceholders}) ORDER BY order_id,id"
    );
    $todayOrderItemStmt->execute($todayOrderIds);
    foreach ($todayOrderItemStmt->fetchAll(PDO::FETCH_ASSOC) as $orderItem) {
        $todayOrderItems[(int)$orderItem['order_id']][] = [
            'name' => (string)$orderItem['product_name_snapshot'],
            'quantity' => beanstack_format_quantity($orderItem['quantity']),
        ];
    }
}
$todayTransactionGroups = [];
foreach ($todayTransactions as $transaction) {
    $orderId = (int)($transaction['order_id'] ?? 0);
    $detail = [
        'transaction_id' => (int)$transaction['id'],
        'date' => (string)$transaction['created_at'],
        'type' => (string)$transaction['transaction_type'],
        'ingredient' => (string)$transaction['product_name'],
        'quantity' => (string)$transaction['quantity'],
        'unit' => (string)$transaction['unit'],
        'remarks' => (string)($transaction['remarks'] ?? ''),
        'staff' => (string)($transaction['full_name'] ?? 'Unknown'),
    ];
    if ($orderId > 0 && !empty($transaction['order_status'])) {
        if (!isset($todayTransactionGroups['order-' . $orderId])) {
            $todayTransactionGroups['order-' . $orderId] = [
                'id' => (int)$transaction['id'],
                'order_id' => $orderId,
                'order_status' => (string)$transaction['order_status'],
                'transaction_type' => 'Order',
                'created_at' => (string)$transaction['created_at'],
                'product_name' => 'Order #' . $orderId,
                'order_items' => $todayOrderItems[$orderId] ?? [],
                'remarks' => '',
                'full_name' => (string)($transaction['full_name'] ?? 'Unknown'),
                'transaction_details' => [],
            ];
        }
        $key = 'order-' . $orderId;
        $todayTransactionGroups[$key]['transaction_details'][] = $detail;
        $todayTransactionGroups[$key]['remarks'] = count($todayTransactionGroups[$key]['transaction_details'])
            . ' ingredient movement(s) recorded';
    } else {
        $transaction['transaction_details'] = [$detail];
        $transaction['order_items'] = [];
        $todayTransactionGroups['transaction-' . (int)$transaction['id']] = $transaction;
    }
}
$todayTransactions = array_values($todayTransactionGroups);
$categories = $pdo->query(
    'SELECT c.id,c.name,COUNT(i.id) AS ingredient_count
     FROM categories c
     LEFT JOIN ingredients i ON i.category_id=c.id
     GROUP BY c.id,c.name
     ORDER BY c.name'
)->fetchAll();
$users = is_admin() ? $pdo->query("SELECT id,full_name,username,email,role,created_at FROM users ORDER BY created_at DESC")->fetchAll() : [];
$chartStartDate = $page === 'reports' ? $reportStartDate : $reportToday->modify('-6 days')->format('Y-m-d');
$chartEndDate = $page === 'reports' ? $reportEndDate : $reportToday->format('Y-m-d');
$stockInStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(quantity),0) FROM inventory_transactions
     WHERE transaction_type='Stock In' AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)"
);
$stockInStmt->execute([$chartStartDate, $chartEndDate]);
$stockIn = (float)$stockInStmt->fetchColumn();
$stockOutStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(quantity),0) FROM inventory_transactions
     WHERE transaction_type IN ('Stock Out','Waste') AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)"
);
$stockOutStmt->execute([$chartStartDate, $chartEndDate]);
$stockOut = (float)$stockOutStmt->fetchColumn();
$chartStmt = $pdo->prepare(
    "SELECT DATE(created_at) AS day,
            SUM(CASE WHEN transaction_type='Stock In' THEN quantity ELSE 0 END) AS stock_in,
            SUM(CASE WHEN transaction_type IN ('Stock Out','Waste') THEN quantity ELSE 0 END) AS stock_out
     FROM inventory_transactions
     WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY DATE(created_at) ORDER BY day"
);
$chartStmt->execute([$chartStartDate, $chartEndDate]);
$chartRows = $chartStmt->fetchAll(PDO::FETCH_ASSOC);
$adjustmentStmt = $pdo->prepare(
    "SELECT DATE(created_at) AS day, quantity, remarks FROM inventory_transactions
     WHERE transaction_type='Adjustment' AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)"
);
$adjustmentStmt->execute([$chartStartDate, $chartEndDate]);
$adjustmentRows = $adjustmentStmt->fetchAll(PDO::FETCH_ASSOC);
$chart = [];
$chartStart = new DateTimeImmutable($chartStartDate, new DateTimeZone('Asia/Manila'));
$chartEndExclusive = (new DateTimeImmutable($chartEndDate, new DateTimeZone('Asia/Manila')))->modify('+1 day');
$chartDays = new DatePeriod($chartStart, new DateInterval('P1D'), $chartEndExclusive);
foreach ($chartDays as $chartDay) {
    $day = $chartDay->format('Y-m-d');
    $chart[$day] = ['in' => 0, 'out' => 0];
}
foreach ($chartRows as $r) {
    if (isset($chart[$r['day']])) {
        $chart[$r['day']]['in'] = (float)$r['stock_in'];
        $chart[$r['day']]['out'] = (float)$r['stock_out'];
    }
}
foreach ($adjustmentRows as $adjustment) {
    $remarks = (string)($adjustment['remarks'] ?? '');
    $direction = null;
    if (preg_match('/^Stock Adjustment \((increase|decrease);/i', $remarks, $match)) {
        $direction = strtolower($match[1]);
    } else {
        $number = '([0-9]+(?:\.[0-9]+)?|\.[0-9]+)';
        $previousCount = [];
        $actualCount = [];
        if (preg_match_all('/previous stock:\s*' . $number . '/i', $remarks, $previousCount) === 1
            && preg_match_all('/actual count:\s*' . $number . '/i', $remarks, $actualCount) === 1) {
            $previous = (float)$previousCount[1][0];
            $actual = (float)$actualCount[1][0];
            $difference = $actual - $previous;
            if (abs($difference) > 0.00001
                && abs(abs($difference) - (float)$adjustment['quantity']) <= 0.00001) {
                $direction = $difference > 0 ? 'increase' : 'decrease';
            }
        }
    }
    if ($direction === 'increase') {
        $stockIn += (float)$adjustment['quantity'];
        if (isset($chart[$adjustment['day']])) {
            $chart[$adjustment['day']]['in'] += (float)$adjustment['quantity'];
        }
    } elseif ($direction === 'decrease') {
        $stockOut += (float)$adjustment['quantity'];
        if (isset($chart[$adjustment['day']])) {
            $chart[$adjustment['day']]['out'] += (float)$adjustment['quantity'];
        }
    }
}
$chartLabels = array_map(
    fn ($d) => $page === 'reports' ? date('M j', strtotime($d)) : date('D', strtotime($d)),
    array_keys($chart)
);
$chartIn = array_column(array_values($chart), 'in');
$chartOut = array_column(array_values($chart), 'out');
$reportChartUnits = [];
$reportChartDataByUnit = [];
$reportStockChartData = [];
$reportCategoryDataByUnit = [];
$reportCategoryUnits = [];
$reportMovementRecordCount = 0;
$reportChartUnit = '';
$reportCategoryUnit = '';
/** Converts stored adjustment and conversion remarks into concise report text. */
$reportTransactionRemark = static function (?string $remarks): string {
    $remarks = trim((string)$remarks);
    if ($remarks === '') {
        return '—';
    }
    if (str_starts_with($remarks, 'Unit Conversion v1;')) {
        $conversion = beanstack_unit_conversion_from_remarks($remarks);
        if ($conversion !== null) {
            return 'Unit converted from ' . beanstack_display_unit($conversion['old_unit'])
                . ' to ' . beanstack_display_unit($conversion['new_unit']) . '.';
        }
        return 'Unit conversion recorded.';
    }
    if (preg_match('/^Stock Adjustment \((increase|decrease);/i', $remarks, $match)) {
        return 'Stock count adjusted (' . strtolower($match[1]) . ').';
    }
    $number = '([0-9]+(?:\.[0-9]+)?|\.[0-9]+)';
    $previous = [];
    $actual = [];
    if (preg_match('/previous stock:\s*' . $number . '/i', $remarks, $previous)
        && preg_match('/actual count:\s*' . $number . '/i', $remarks, $actual)) {
        return 'Stock count adjusted from ' . beanstack_format_quantity($previous[1])
            . ' to ' . beanstack_format_quantity($actual[1]) . '.';
    }
    if (preg_match('/\AStock Adjustment;/i', $remarks)) {
        return 'Stock adjustment recorded.';
    }
    return $remarks;
};
require __DIR__ . '/includes/page-data/reports.php';
if ($page === 'sales') {
    require __DIR__ . '/includes/page-data/sales.php';
}

$dashboardStockAddedByUnit = [];
$dashboardStockRemovedByUnit = [];
$dashboardAdjustmentCount = 0;
$dashboardTopSellers = [];
$dashboardMovementRangeLabel = $chartStart->format('M j') . ' – ' . $reportToday->format('M j, Y');
if ($page === 'dashboard') {
    $dashboardTopSellersStmt = $pdo->query(
        "SELECT oi.product_id,oi.product_name_snapshot AS product_name,
                MAX(p.image_path) AS image_path,
                COALESCE(SUM(oi.quantity),0) AS units_sold,
                COALESCE(SUM(oi.line_total),0) AS total_sales
         FROM orders o
         JOIN order_items oi ON oi.order_id=o.id
         LEFT JOIN products p ON p.id=oi.product_id
         WHERE o.status='confirmed'
         GROUP BY oi.product_id,oi.product_name_snapshot
         HAVING SUM(oi.quantity)>0
         ORDER BY units_sold DESC,total_sales DESC,product_name
         LIMIT 3"
    );
    $dashboardTopSellers = $dashboardTopSellersStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($dashboardTopSellers as &$dashboardTopSeller) {
        $imagePath = $dashboardTopSeller['image_path'] ?? null;
        $dashboardTopSeller['image_url'] = is_string($imagePath)
            && preg_match('~\Aassets/uploads/recipes/[a-f0-9]{32}\.(?:jpg|png|webp)\z~iD', $imagePath)
            ? $imagePath
            : 'assets/recipe-placeholder.svg';
    }
    unset($dashboardTopSeller);

    $dashboardMovementStmt = $pdo->prepare(
        "SELECT t.id,t.ingredient_id,t.transaction_type,t.quantity,t.remarks,t.created_at,
                COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit
         FROM inventory_transactions t
         LEFT JOIN ingredients p ON p.id=t.ingredient_id
         WHERE t.created_at >= ? AND t.created_at < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY t.created_at,t.id"
    );
    $dashboardMovementStmt->execute([$chartStartDate, $chartEndDate]);
    $dashboardMovementRows = beanstack_apply_transaction_unit_history($pdo, $dashboardMovementStmt->fetchAll(PDO::FETCH_ASSOC));
    foreach ($dashboardMovementRows as $movement) {
        $type = (string)$movement['transaction_type'];
        $direction = match ($type) {
            'Stock In' => 'increase',
            'Stock Out', 'Waste' => 'decrease',
            'Adjustment' => $dashboardAdjustmentDirection($movement),
            default => null,
        };
        if ($type === 'Adjustment' && !str_starts_with((string)($movement['remarks'] ?? ''), 'Unit Conversion v1;')) {
            $dashboardAdjustmentCount++;
        }
        if ($direction === null) {
            continue;
        }

        $unit = beanstack_display_unit((string)$movement['unit']);
        $quantity = (float)$movement['quantity'];
        if ($direction === 'increase') {
            $dashboardStockAddedByUnit[$unit] = ($dashboardStockAddedByUnit[$unit] ?? 0) + $quantity;
        } else {
            $dashboardStockRemovedByUnit[$unit] = ($dashboardStockRemovedByUnit[$unit] ?? 0) + $quantity;
        }
    }
}
$titles = ['dashboard' => 'Dashboard','ingredients' => 'Ingredients','transactions' => 'Stock In / Stock Out','alerts' => 'Low Stock Alerts','reports' => 'Inventory Reports','recipes' => 'Recipe Library','orders' => 'Orders','sales' => 'Sales','users' => 'User Management','settings' => 'Settings','audit_logs' => 'Audit Logs'];
