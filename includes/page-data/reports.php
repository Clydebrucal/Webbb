<?php

/* Loads report filters, inventory totals, and chart data. */
if ($page === 'reports') {
    $reportMovementCountStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM inventory_transactions WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)'
    );
    $reportMovementCountStmt->execute([$reportStartDate, $reportEndDate]);
    $reportMovementRecordCount = (int)$reportMovementCountStmt->fetchColumn();

    foreach ($ingredients as $ingredient) {
        $unit = beanstack_display_unit((string)$ingredient['unit']);
        $reportChartUnits[$unit] = true;
    }
    $reportMovementStmt = $pdo->prepare(
        "SELECT t.id,t.ingredient_id,t.transaction_type,t.quantity,t.remarks,t.created_at,
                COALESCE(t.ingredient_unit_snapshot,p.unit,'') AS unit
         FROM inventory_transactions t
         LEFT JOIN ingredients p ON p.id=t.ingredient_id
         WHERE t.created_at >= ? AND t.created_at < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY t.created_at,t.id"
    );
    $reportMovementStmt->execute([$reportStartDate, $reportEndDate]);
    $reportMovementRows = beanstack_apply_transaction_unit_history($pdo, $reportMovementStmt->fetchAll(PDO::FETCH_ASSOC));
    foreach ($reportMovementRows as $movement) {
        $unit = beanstack_display_unit((string)$movement['unit']);
        $reportChartUnits[$unit] = true;
        if (!isset($reportChartDataByUnit[$unit])) {
            $reportChartDataByUnit[$unit] = [];
        }
        $day = substr((string)$movement['created_at'], 0, 10);
        if (!isset($reportChartDataByUnit[$unit][$day])) {
            $reportChartDataByUnit[$unit][$day] = ['in' => 0.0, 'out' => 0.0, 'waste' => 0.0];
        }
        if ($movement['transaction_type'] === 'Stock In') {
            $reportChartDataByUnit[$unit][$day]['in'] += (float)$movement['quantity'];
        } elseif ($movement['transaction_type'] === 'Stock Out') {
            $reportChartDataByUnit[$unit][$day]['out'] += (float)$movement['quantity'];
        } elseif ($movement['transaction_type'] === 'Waste') {
            $reportChartDataByUnit[$unit][$day]['waste'] += (float)$movement['quantity'];
        }
    }
    $reportChartUnits = array_keys($reportChartUnits);
    sort($reportChartUnits, SORT_NATURAL | SORT_FLAG_CASE);

    $reportCategoryStmt = $pdo->query(
        "SELECT COALESCE(c.name,'Uncategorized') AS category,p.unit,SUM(p.current_stock) AS total
         FROM ingredients p LEFT JOIN categories c ON c.id=p.category_id
         WHERE p.archived_at IS NULL
         GROUP BY category,p.unit ORDER BY p.unit,category"
    );
    foreach ($reportCategoryStmt->fetchAll(PDO::FETCH_ASSOC) as $categoryRow) {
        $unit = beanstack_display_unit((string)$categoryRow['unit']);
        $reportCategoryUnits[$unit] = true;
        $reportCategoryDataByUnit[$unit][] = [
            'category' => (string)$categoryRow['category'],
            'quantity' => (float)$categoryRow['total'],
        ];
    }
    $reportCategoryUnits = array_keys($reportCategoryUnits);
    sort($reportCategoryUnits, SORT_NATURAL | SORT_FLAG_CASE);

    $reportCategoryValueByName = [];
    $reportCategoryIngredientCounts = [];
    foreach ($ingredients as $ingredient) {
        $category = trim((string)($ingredient['category'] ?? ''));
        if ($category === '') {
            $category = 'Uncategorized';
        }
        if (!isset($reportCategoryValueByName[$category])) {
            $reportCategoryValueByName[$category] = 0.0;
        }
        $reportCategoryValueByName[$category] += (float)$ingredient['current_stock'] * (float)$ingredient['unit_cost'];
        $reportCategoryIngredientCounts[$category] = ($reportCategoryIngredientCounts[$category] ?? 0) + 1;
    }
    arsort($reportCategoryValueByName, SORT_NUMERIC);
    $reportCategoryValueData = [];
    foreach ($reportCategoryValueByName as $category => $value) {
        $reportCategoryValueData[] = [
            'category' => $category,
            'value' => $value,
            'ingredient_count' => $reportCategoryIngredientCounts[$category] ?? 0,
        ];
    }
    $reportCategoryTotalValue = array_sum(array_column($reportCategoryValueData, 'value'));
    $reportCategoryPalette = [
        '#6f4e37', '#287a68', '#c46b35', '#526ba8',
        '#9a5a82', '#788b37', '#b64d4d', '#3f8291',
        '#a27a2c', '#6c62a8', '#55875b', '#c05d86',
        '#65717f', '#a35a36',
    ];
    $reportCategoryColors = [];
    foreach ($reportCategoryValueData as $index => &$categoryValue) {
        $categoryValue['share_percentage'] = $reportCategoryTotalValue > 0
            ? (float)$categoryValue['value'] / $reportCategoryTotalValue * 100
            : 0.0;
        $reportCategoryColors[] = $reportCategoryPalette[$index]
            ?? sprintf('hsl(%.1f 48%% 42%%)', fmod($index * 137.508, 360));
    }
    unset($categoryValue);
    $reportInventoryCategories = array_values(array_unique(array_map(
        static fn (array $ingredient): string => (string)($ingredient['category'] ?: 'Uncategorized'),
        $ingredients
    )));
    sort($reportInventoryCategories, SORT_NATURAL | SORT_FLAG_CASE);

    $requestedChartUnit = $_GET['report_stock_unit'] ?? '';
    $reportChartUnit = is_string($requestedChartUnit) && in_array($requestedChartUnit, array_merge(['all'], $reportChartUnits), true)
        ? $requestedChartUnit
        : (string)($reportChartUnits[0] ?? 'all');
    $requestedCategoryUnit = $_GET['report_category_unit'] ?? '';
    $reportCategoryUnit = is_string($requestedCategoryUnit) && in_array($requestedCategoryUnit, $reportCategoryUnits, true)
        ? $requestedCategoryUnit
        : (string)($reportCategoryUnits[0] ?? '');

    $reportChartDayKeys = array_keys($chart);
    $chartLabels = array_map(static fn (string $day): string => (new DateTimeImmutable($day, new DateTimeZone('Asia/Manila')))->format('M j'), $reportChartDayKeys);
    $selectedMovementByDay = $reportChartUnit === 'all' ? [] : ($reportChartDataByUnit[$reportChartUnit] ?? []);
    $chartIn = array_map(static fn (string $day): float => (float)($selectedMovementByDay[$day]['in'] ?? 0), $reportChartDayKeys);
    $chartOut = array_map(static fn (string $day): float => (float)($selectedMovementByDay[$day]['out'] ?? 0), $reportChartDayKeys);
    $chartWaste = array_map(static fn (string $day): float => (float)($selectedMovementByDay[$day]['waste'] ?? 0), $reportChartDayKeys);
    foreach ($reportChartUnits as $unit) {
        $unitRows = $reportChartDataByUnit[$unit] ?? [];
        $reportStockChartData[$unit] = [
            'labels' => $chartLabels,
            'stockIn' => array_map(static fn (string $day): float => (float)($unitRows[$day]['in'] ?? 0), $reportChartDayKeys),
            'stockOut' => array_map(static fn (string $day): float => (float)($unitRows[$day]['out'] ?? 0), $reportChartDayKeys),
            'waste' => array_map(static fn (string $day): float => (float)($unitRows[$day]['waste'] ?? 0), $reportChartDayKeys),
        ];
    }
    $reportStockChartData['all'] = ['labels' => $chartLabels, 'stockIn' => [], 'stockOut' => [], 'waste' => []];
}
