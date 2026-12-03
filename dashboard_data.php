<?php

/* Builds the dashboard summary returned by its JSON endpoint. */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

if (!logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

try {
    $metrics = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL) AS total_products,
            (SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock > 0 AND current_stock > minimum_stock) AS in_stock,
            (SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock <= minimum_stock AND current_stock > 0) AS low_stock,
            (SELECT COUNT(*) FROM ingredients WHERE archived_at IS NULL AND current_stock <= 0) AS out_of_stock,
            (SELECT COUNT(*) FROM inventory_transactions WHERE created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY) AS today_transactions,
            (SELECT COALESCE(SUM(current_stock * unit_cost), 0) FROM ingredients WHERE archived_at IS NULL) AS total_stock_value
    ")->fetch(PDO::FETCH_ASSOC);

    if (!$metrics) {
        throw new RuntimeException('Dashboard metrics query returned no result.');
    }

    echo json_encode([
        'totalProducts' => (int)$metrics['total_products'],
        'inStock' => (int)$metrics['in_stock'],
        'lowStock' => (int)$metrics['low_stock'],
        'outOfStock' => (int)$metrics['out_of_stock'],
        'todayTransactions' => (int)$metrics['today_transactions'],
        'totalStockValue' => (float)$metrics['total_stock_value'],
        'refreshedAt' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format(DATE_ATOM),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('BeanStack dashboard metrics request failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Dashboard metrics are temporarily unavailable.']);
}
