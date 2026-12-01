<?php
$salesTimezone = new DateTimeZone('Asia/Manila');
$salesToday = new DateTimeImmutable('today', $salesTimezone);
$salesDefaultStart = $salesToday;
$salesFilterError = '';
$salesRangePreset = $_GET['sales_range'] ?? '';
if (!is_string($salesRangePreset) || !in_array($salesRangePreset, ['today', 'last7', 'month', 'lastmonth'], true)) {
    $salesRangePreset = '';
}
$salesPresetStart = match ($salesRangePreset) {
    'today' => $salesToday,
    'last7' => $salesToday->modify('-6 days'),
    'month' => $salesToday->modify('first day of this month'),
    'lastmonth' => $salesToday->modify('first day of last month'),
    default => null,
};
$salesPresetEnd = $salesRangePreset === 'lastmonth'
    ? $salesToday->modify('first day of this month')->modify('-1 day')
    : $salesToday;
$salesDateFromRaw = $salesPresetStart?->format('Y-m-d') ?? ($_GET['date_from'] ?? $salesDefaultStart->format('Y-m-d'));
$salesDateToRaw = $salesPresetStart !== null
    ? $salesPresetEnd->format('Y-m-d')
    : ($_GET['date_to'] ?? $salesToday->format('Y-m-d'));
$salesParseDate = static function ($value, DateTimeImmutable $fallback) use ($salesTimezone): DateTimeImmutable {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return $fallback;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $salesTimezone);
    $errors = DateTimeImmutable::getLastErrors();
    if ($date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value) {
        return $fallback;
    }
    return $date;
};
$salesDateFrom = $salesParseDate($salesDateFromRaw, $salesDefaultStart);
$salesDateTo = $salesParseDate($salesDateToRaw, $salesToday);
if ($salesDateFromRaw !== $salesDateFrom->format('Y-m-d')
    || $salesDateToRaw !== $salesDateTo->format('Y-m-d')) {
    $salesFilterError = 'An invalid date was supplied; the affected filter was reset to the default range.';
}
if ($salesDateFrom > $salesDateTo) {
    $salesDateFrom = $salesDefaultStart;
    $salesDateTo = $salesToday;
    $salesFilterError = 'The start date must not be after the end date. The default range is shown.';
}
$salesPeriod = $_GET['period'] ?? 'daily';
if (!is_string($salesPeriod) || !in_array($salesPeriod, ['daily', 'weekly', 'monthly'], true)) {
    $salesPeriod = 'daily';
}
$salesFrom = $salesDateFrom->format('Y-m-d');
$salesTo = $salesDateTo->format('Y-m-d');
$salesRangeParams = [$salesFrom, $salesTo];

$salesSummaryStmt = $pdo->prepare(
    "SELECT COUNT(*) AS completed_orders,
            COALESCE(SUM(o.total),0) AS total_sales,
            COALESCE(AVG(o.total),0) AS average_order_value,
            SUM(CASE
                WHEN o.total<=0 AND NOT EXISTS (
                    SELECT 1 FROM order_items oi
                    WHERE oi.order_id=o.id AND oi.line_total IS NOT NULL
                ) THEN 1 ELSE 0
            END) AS missing_total_orders,
            SUM(CASE WHEN o.payment_method IS NULL OR o.payment_method='' THEN 1 ELSE 0 END) AS missing_payment_method_orders,
            SUM(CASE
                WHEN o.total>0 OR EXISTS (
                    SELECT 1 FROM order_items oi
                    WHERE oi.order_id=o.id AND oi.line_total IS NOT NULL
                ) THEN 1 ELSE 0
            END) AS recorded_total_orders
     FROM orders o
     WHERE o.status='confirmed'
       AND COALESCE(o.confirmed_at,o.created_at)>=?
       AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)"
);
$salesSummaryStmt->execute($salesRangeParams);
$salesSummary = $salesSummaryStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'completed_orders' => 0,
    'total_sales' => '0.00',
    'average_order_value' => '0.00',
    'missing_total_orders' => 0,
    'missing_payment_method_orders' => 0,
    'recorded_total_orders' => 0,
];

$salesDailyStmt = $pdo->prepare(
    "SELECT DATE(COALESCE(o.confirmed_at,o.created_at)) AS sales_date,
            COUNT(*) AS order_count,
            COALESCE(SUM(o.total),0) AS total_sales
     FROM orders o
     WHERE o.status='confirmed'
       AND COALESCE(o.confirmed_at,o.created_at)>=?
       AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)
     GROUP BY DATE(COALESCE(o.confirmed_at,o.created_at))
     ORDER BY sales_date"
);
$salesDailyStmt->execute($salesRangeParams);
$salesDailyTrend = $salesDailyStmt->fetchAll(PDO::FETCH_ASSOC);
$salesHourlyTrend = [];
if ($salesFrom === $salesTo) {
    $salesHourlyStmt = $pdo->prepare(
        "SELECT HOUR(COALESCE(o.confirmed_at,o.created_at)) AS sales_hour,
                COUNT(*) AS order_count,
                COALESCE(SUM(o.total),0) AS total_sales
         FROM orders o
         WHERE o.status='confirmed'
           AND COALESCE(o.confirmed_at,o.created_at)>=?
           AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)
         GROUP BY HOUR(COALESCE(o.confirmed_at,o.created_at))
         ORDER BY sales_hour"
    );
    $salesHourlyStmt->execute($salesRangeParams);
    $salesHourlyTrend = $salesHourlyStmt->fetchAll(PDO::FETCH_ASSOC);
}
$salesTrendHasRevenue = (bool)array_filter(
    $salesDailyTrend,
    static fn(array $row): bool => (float)$row['total_sales'] > 0
);
$salesTrendUsesOrderCount = !$salesTrendHasRevenue && (bool)$salesDailyTrend;

$salesProductStmt = $pdo->prepare(
    "SELECT oi.product_id,oi.product_name_snapshot AS product_name,
            MAX(p.image_path) AS image_path,
            COALESCE(NULLIF(TRIM(p.category),''),'Uncategorized') AS category,
            COALESCE(SUM(oi.quantity),0) AS units_sold,
            COALESCE(SUM(oi.line_total),0) AS total_sales,
            COUNT(DISTINCT o.id) AS completed_orders,
            SUM(CASE WHEN oi.line_total IS NULL OR oi.unit_price IS NULL THEN 1 ELSE 0 END) AS unpriced_lines
     FROM orders o
     JOIN order_items oi ON oi.order_id=o.id
     LEFT JOIN products p ON p.id=oi.product_id
     WHERE o.status='confirmed'
       AND COALESCE(o.confirmed_at,o.created_at)>=?
       AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)
     GROUP BY oi.product_id,oi.product_name_snapshot,COALESCE(NULLIF(TRIM(p.category),''),'Uncategorized')
     HAVING SUM(oi.quantity)>0
     ORDER BY units_sold DESC,total_sales DESC,product_name"
);
$salesProductStmt->execute($salesRangeParams);
$salesProductPerformance = $salesProductStmt->fetchAll(PDO::FETCH_ASSOC);
$salesProductImageUrl = static function ($path): string {
    return is_string($path)
        && preg_match('~\Aassets/uploads/recipes/[a-f0-9]{32}\.(?:jpg|png|webp)\z~iD', $path)
        ? $path
        : 'assets/recipe-placeholder.svg';
};
foreach ($salesProductPerformance as &$salesProduct) {
    $salesProduct['image_url'] = $salesProductImageUrl($salesProduct['image_path'] ?? null);
}
unset($salesProduct);
$salesTotalUnits = array_sum(array_map(
    static fn(array $product): float => (float)$product['units_sold'],
    $salesProductPerformance
));
$salesHasSalesRecords = (int)$salesSummary['completed_orders'] > 0;

$salesCategoryStmt = $pdo->prepare(
    "SELECT COALESCE(NULLIF(TRIM(p.category),''),'Uncategorized') AS category,
            COALESCE(SUM(oi.line_total),0) AS total_sales,
            COUNT(DISTINCT o.id) AS completed_orders
     FROM orders o
     JOIN order_items oi ON oi.order_id=o.id
     LEFT JOIN products p ON p.id=oi.product_id
     WHERE o.status='confirmed'
       AND COALESCE(o.confirmed_at,o.created_at)>=?
       AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)
     GROUP BY COALESCE(NULLIF(TRIM(p.category),''),'Uncategorized')
     ORDER BY completed_orders DESC,total_sales DESC,category"
);
$salesCategoryStmt->execute($salesRangeParams);
$salesCategoryPerformance = $salesCategoryStmt->fetchAll(PDO::FETCH_ASSOC);

$salesRecentStmt = $pdo->prepare(
    "SELECT o.id,COALESCE(o.confirmed_at,o.created_at) AS sold_at,o.status,
            o.total,o.payment_method,
            COUNT(oi.id) AS item_count,
            GROUP_CONCAT(
                CONCAT(
                    oi.product_name_snapshot,
                    ' × ',
                    TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(oi.quantity AS CHAR)))
                )
                ORDER BY oi.id SEPARATOR ', '
            ) AS items
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id=o.id
     WHERE o.status='confirmed'
       AND COALESCE(o.confirmed_at,o.created_at)>=?
       AND COALESCE(o.confirmed_at,o.created_at)<DATE_ADD(?,INTERVAL 1 DAY)
     GROUP BY o.id,o.confirmed_at,o.created_at,o.status,o.total,o.payment_method
     ORDER BY sold_at DESC,o.id DESC
     LIMIT 100"
);
$salesRecentStmt->execute($salesRangeParams);
$salesRecentTransactions = $salesRecentStmt->fetchAll(PDO::FETCH_ASSOC);

$salesMissingTotalCount = (int)$salesSummary['missing_total_orders'];
$salesMissingPaymentCount = (int)$salesSummary['missing_payment_method_orders'];
$salesSummary['completed_orders'] = (int)$salesSummary['completed_orders'];
$salesSummary['recorded_total_orders'] = (int)$salesSummary['recorded_total_orders'];
$salesRevenueUnavailable = $salesSummary['completed_orders'] > 0
    && $salesSummary['recorded_total_orders'] === 0;
$salesDashboardPayload = [
    'dailyTrend' => array_map(static fn(array $row): array => [
        'date' => (string)$row['sales_date'],
        'orders' => (int)$row['order_count'],
        'sales' => (float)$row['total_sales'],
    ], $salesDailyTrend),
    'hourlyTrend' => array_map(static fn(array $row): array => [
        'hour' => (int)$row['sales_hour'],
        'orders' => (int)$row['order_count'],
        'sales' => (float)$row['total_sales'],
    ], $salesHourlyTrend),
    'categories' => array_map(static fn(array $row): array => [
        'name' => (string)$row['category'],
        'sales' => (float)$row['total_sales'],
        'orders' => (int)$row['completed_orders'],
    ], $salesCategoryPerformance),
    'dateFrom' => $salesFrom,
    'dateTo' => $salesTo,
];
