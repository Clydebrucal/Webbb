<?php
require_login();
if (!is_staff() && !is_admin()) {
    http_response_code(403);
    exit('Access denied. This page is for administrators and staff members.');
}
$salesMoney = static fn($value): string => '₱' . number_format((float)$value, 2);
$salesQuantity = static function ($value): string {
    $formatted = number_format((float)$value, 3, '.', '');
    return rtrim(rtrim($formatted, '0'), '.') ?: '0';
};
$salesBestSellers = array_slice(array_values(array_filter(
    $salesProductPerformance,
    static fn(array $product): bool => (float)$product['units_sold'] > 0
)), 0, 5);
$salesHasTrendRecords = (bool)$salesDailyTrend || (bool)$salesHourlyTrend;
$salesTrendInitialSummary = 'No confirmed sales were recorded in this date range.';
$salesLast7Start = $salesToday->modify('-6 days');
$salesPreset = $salesRangePreset !== ''
    ? $salesRangePreset
    : ($salesFrom === $salesTo && $salesTo === $salesToday->format('Y-m-d')
        ? 'today'
        : ($salesFrom === $salesLast7Start->format('Y-m-d') && $salesTo === $salesToday->format('Y-m-d')
            ? 'last7'
            : ($salesFrom === $salesToday->modify('first day of this month')->format('Y-m-d')
                && $salesTo === $salesToday->format('Y-m-d')
                ? 'month'
                : 'custom')));
$salesPresetLabels = [
    'today' => 'Today',
    'last7' => 'Last 7 days',
    'month' => 'This month',
    'lastmonth' => 'Last month',
    'custom' => 'Custom range',
];
if ($salesDailyTrend) {
    $salesDailyRevenueTotal = array_sum(array_map(static fn(array $point): float => (float)$point['total_sales'], $salesDailyTrend));
    $salesDailyOrderCount = array_sum(array_map(static fn(array $point): int => (int)$point['order_count'], $salesDailyTrend));
    $salesRevenueDays = array_values(array_filter(
        $salesDailyTrend,
        static fn(array $point): bool => (float)$point['total_sales'] > 0
    ));
    if ($salesDailyRevenueTotal > 0) {
        $salesPeakDay = $salesRevenueDays[0];
        foreach ($salesRevenueDays as $salesTrendPoint) {
            if ((float)$salesTrendPoint['total_sales'] > (float)$salesPeakDay['total_sales']) $salesPeakDay = $salesTrendPoint;
        }
        $salesTrendInitialSummary = count($salesRevenueDays) . ' dates with recorded sales; total '
            . $salesMoney($salesDailyRevenueTotal)
            . '. Highest daily sales: ' . $salesMoney($salesPeakDay['total_sales']) . ' on '
            . (new DateTimeImmutable((string)$salesPeakDay['sales_date'], $salesTimezone))->format('M j, Y') . '.';
    } else {
        $salesTrendInitialSummary = count($salesDailyTrend) . ' dates with confirmed orders; '
            . number_format($salesDailyOrderCount) . ' confirmed order' . ($salesDailyOrderCount === 1 ? '' : 's')
            . '. No sales totals were recorded for these orders.';
    }
}
?>
<div class="page-heading sales-page-heading">
  <div><span class="eyebrow">SALES PERFORMANCE</span><h1>Sales Analytics</h1><p>Completed orders and recorded sales performance.</p></div>
  <button class="section-print-button" type="button" data-print-all aria-label="Print Sales Report" title="Print Sales Report"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6zM18 12h.01"/></svg></button>
</div>
<form class="sales-filter-bar" method="get" action="index.php" data-date-range-form="sales">
  <input type="hidden" name="page" value="sales">
  <input type="hidden" name="period" id="salesPeriodFilterValue" value="<?= e($salesPeriod) ?>">
  <div class="beanstack-date-range-shell sales-date-range-shell">
    <div class="beanstack-date-range-presets" role="group" aria-label="Quick date ranges">
      <button type="button" data-range-preset="today" aria-pressed="<?= $salesPreset === 'today' ? 'true' : 'false' ?>">Today</button>
      <button type="button" data-range-preset="last7" aria-pressed="<?= $salesPreset === 'last7' ? 'true' : 'false' ?>">Last 7 days</button>
      <button type="button" data-range-preset="lastmonth" aria-pressed="<?= $salesPreset === 'lastmonth' ? 'true' : 'false' ?>">Last month</button>
      <button type="button" data-range-preset="custom" aria-pressed="<?= $salesPreset === 'custom' ? 'true' : 'false' ?>">Custom</button>
    </div>
    <div class="beanstack-date-range-controls" data-range-custom-only hidden>
      <label for="salesDateFrom">From<input id="salesDateFrom" name="date_from" type="date" data-range-start value="<?= e($salesFrom) ?>"></label>
      <span class="beanstack-date-range-divider" aria-hidden="true"></span>
      <label for="salesDateTo">To<input id="salesDateTo" name="date_to" type="date" data-range-end value="<?= e($salesTo) ?>"></label>
    </div>
  </div>
  <button class="btn" type="submit" data-range-custom-only hidden>Apply dates</button>
  <span class="sales-filter-range">Showing <?= e($salesPresetLabels[$salesPreset]) ?> (<?= e($salesDateFrom->format('M j, Y')) ?> – <?= e($salesDateTo->format('M j, Y')) ?>)</span>
</form>
<?php if ($salesFilterError !== ''): ?>
<p class="sales-data-notice sales-data-notice-warning" role="status"><?= e($salesFilterError) ?></p>
<?php endif; ?>
<?php if ($salesMissingTotalCount > 0): ?>
<p class="sales-data-notice" role="status"><?= $salesMissingTotalCount ?> confirmed order<?= $salesMissingTotalCount === 1 ? '' : 's' ?> in this range have no saved order total or item prices. Those amounts are not included in Total Sales.</p>
<?php endif; ?>
<?php if ($salesMissingPaymentCount > 0): ?>
<p class="sales-data-notice" role="status"><?= $salesMissingPaymentCount ?> confirmed order<?= $salesMissingPaymentCount === 1 ? '' : 's' ?> in this range have no payment method recorded.</p>
<?php endif; ?>
<div class="sales-kpi-grid" aria-label="Sales summary">
  <article class="panel sales-kpi-card"><span>Total Sales</span><strong><?= $salesRevenueUnavailable ? 'Not recorded' : e($salesMoney($salesSummary['total_sales'])) ?></strong><small><?= $salesRevenueUnavailable ? 'Confirmed orders have no saved prices' : 'Confirmed order totals in range' ?></small></article>
  <article class="panel sales-kpi-card"><span>Total Completed Orders</span><strong><?= number_format($salesSummary['completed_orders']) ?></strong><small>Confirmed orders only</small></article>
  <article class="panel sales-kpi-card"><span>Average Order Value</span><strong><?= $salesRevenueUnavailable ? 'Not recorded' : e($salesMoney($salesSummary['average_order_value'])) ?></strong><small><?= $salesRevenueUnavailable ? 'No confirmed order totals are available' : 'Average stored total per confirmed order' ?></small></article>
  <article class="panel sales-kpi-card"><span>Total Items Sold</span><strong><?= e($salesQuantity($salesTotalUnits)) ?></strong><small>Units in confirmed orders</small></article>
</div>

<?php if (!$salesHasSalesRecords): ?>
<section class="panel sales-empty-dashboard" aria-live="polite">
  <div class="sales-empty-icon" aria-hidden="true">▤</div>
  <h2>No completed sales in this date range</h2>
  <p>Sales analytics will appear here after completed orders are recorded. Draft and cancelled orders are not included.</p>
</section>
<?php endif; ?>

<div class="sales-analytics-grid">
  <section class="panel sales-panel sales-trend-panel" aria-labelledby="salesTrendTitle">
    <div class="sales-panel-heading">
      <div><span class="eyebrow"><?= $salesTrendUsesOrderCount ? 'ORDERS OVER TIME' : 'REVENUE OVER TIME' ?></span><h2 id="salesTrendTitle">Sales Trend</h2><p><?= $salesTrendUsesOrderCount ? 'No order totals were recorded; chart shows confirmed order counts.' : 'Confirmed order totals; dates without orders are omitted.' ?></p></div>
      <label class="sales-compact-control" for="salesTrendPeriod">View
        <select id="salesTrendPeriod">
          <option value="daily" <?= $salesPeriod === 'daily' ? 'selected' : '' ?>>Daily</option>
          <option value="weekly" <?= $salesPeriod === 'weekly' ? 'selected' : '' ?>>Weekly</option>
          <option value="monthly" <?= $salesPeriod === 'monthly' ? 'selected' : '' ?>>Monthly</option>
        </select>
      </label>
    </div>
    <div class="sales-trend-chart-wrap">
      <?php if ($salesHasTrendRecords): ?><canvas id="salesTrendChart" aria-labelledby="salesTrendTitle" aria-describedby="salesTrendSummary" role="img"></canvas><?php else: ?><p class="sales-chart-empty">No confirmed sales for this date range.</p><?php endif; ?>
    </div>
    <p class="chart-accessible-summary" id="salesTrendSummary" role="status" aria-live="polite"><?= e($salesTrendInitialSummary) ?></p>
    <?php if ($salesHasTrendRecords): ?>
    <details class="chart-data-details"><summary>View chart data</summary><ul id="salesTrendDataPoints">
      <?php foreach ($salesDailyTrend as $salesPoint): ?>
      <li><?= e((new DateTimeImmutable((string)$salesPoint['sales_date'], $salesTimezone))->format('M j, Y')) ?>: <?= $salesTrendUsesOrderCount ? number_format((int)$salesPoint['order_count']) . ' confirmed order' . ((int)$salesPoint['order_count'] === 1 ? '' : 's') : e($salesMoney($salesPoint['total_sales'])) . ' across ' . number_format((int)$salesPoint['order_count']) . ' confirmed order' . ((int)$salesPoint['order_count'] === 1 ? '' : 's') ?>.</li>
      <?php endforeach; ?>
    </ul></details>
    <?php endif; ?>
  </section>
  <section class="panel sales-panel sales-category-panel" aria-labelledby="salesCategoryTitle">
    <div class="sales-panel-heading"><div><span class="eyebrow">ORDERS BY CATEGORY</span><h2 id="salesCategoryTitle">Sales by Category</h2><p>Distinct confirmed orders containing each category; orders with multiple categories are counted in each.</p></div></div>
    <div class="sales-category-content">
      <?php if ($salesCategoryPerformance): ?>
      <div class="sales-category-chart-wrap"><canvas id="salesCategoryChart" aria-labelledby="salesCategoryTitle" aria-describedby="salesCategoryLegend" role="img"></canvas></div>
      <ul class="sales-category-legend" id="salesCategoryLegend">
        <?php foreach ($salesCategoryPerformance as $category): ?>
        <li><span class="sales-category-name"><?= e($category['category']) ?></span><span class="sales-category-metrics"><strong class="sales-category-order-count"><?= number_format((int)$category['completed_orders']) ?> order<?= (int)$category['completed_orders'] === 1 ? '' : 's' ?></strong><?php if ((float)$category['total_sales'] > 0): ?><small><?= e($salesMoney($category['total_sales'])) ?> sales</small><?php endif; ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="sales-chart-empty">No confirmed orders with category items are recorded for this range.</p>
      <?php endif; ?>
    </div>
  </section>
</div>

<section class="panel sales-panel sales-performance-panel" aria-labelledby="salesPerformanceTitle">
  <div class="sales-panel-heading">
    <div><span class="eyebrow">PRODUCT RANKING</span><h2 id="salesPerformanceTitle">Product Performance</h2><p>Top three by units sold, with recorded product revenue.</p></div>
    <label class="sales-compact-control" for="salesProductSort">Rank by
      <select id="salesProductSort">
        <option value="units">Units sold</option>
        <option value="revenue">Revenue</option>
      </select>
    </label>
  </div>
  <?php if ($salesBestSellers): ?>
  <section class="sales-top-sellers" aria-labelledby="salesTopSellersTitle">
    <div class="sales-top-sellers-heading"><h3 id="salesTopSellersTitle">Top 5 best sellers</h3><span>Products with confirmed sales · ranked by units sold</span></div>
    <div class="sales-top-sellers-grid">
      <?php foreach ($salesBestSellers as $topIndex => $topProduct): ?>
      <a class="sales-top-seller sales-top-seller-<?= $topIndex + 1 ?>" href="#salesProductRow-<?= (int)$topIndex ?>" aria-label="View performance details for <?= e($topProduct['product_name']) ?>">
        <div class="sales-top-seller-image-wrap">
          <img src="<?= e($topProduct['image_url']) ?>" alt="<?= e($topProduct['product_name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/recipe-placeholder.svg'">
          <span class="sales-top-seller-rank">#<?= $topIndex + 1 ?></span>
        </div>
        <div class="sales-top-seller-copy"><span><?= e($topProduct['category']) ?></span><strong><?= e($topProduct['product_name']) ?></strong></div>
        <div class="sales-top-seller-metrics">
          <span><small>Total sales</small><strong><?= e($salesMoney($topProduct['total_sales'])) ?></strong></span>
          <span><small>Units sold</small><strong><?= e($salesQuantity($topProduct['units_sold'])) ?></strong></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
  <div class="sales-table-scroll" role="region" aria-label="Product performance table; scroll horizontally to view all columns" tabindex="0">
    <table class="sales-data-table" id="salesProductTable">
      <thead><tr><th scope="col">Rank</th><th scope="col">Product</th><th scope="col">Category</th><th scope="col" class="numeric">Units Sold</th><th scope="col" class="numeric">Total Sales</th><th scope="col">Signal</th></tr></thead>
      <tbody>
      <?php foreach ($salesProductPerformance as $index => $product): ?>
        <tr id="salesProductRow-<?= (int)$index ?>" data-sales-performance-row data-units="<?= e((string)$product['units_sold']) ?>" data-revenue="<?= e((string)$product['total_sales']) ?>">
          <td><span class="sales-rank"><?= $index + 1 ?></span></td>
          <td><strong><?= e($product['product_name']) ?></strong><?php if ((int)$product['unpriced_lines'] > 0): ?><small class="sales-inline-note">Some recorded order lines have no saved price.</small><?php endif; ?></td>
          <td><?= e($product['category']) ?></td>
          <td class="numeric"><?= e($salesQuantity($product['units_sold'])) ?></td>
          <td class="numeric"><?= e($salesMoney($product['total_sales'])) ?></td>
          <td><span class="sales-performance-signal" data-sales-signal></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p class="sales-chart-empty">No product performance can be determined without confirmed order lines.</p>
  <?php endif; ?>
</section>

<section class="panel sales-panel sales-transactions-panel" aria-labelledby="salesTransactionsTitle">
  <div class="sales-panel-heading">
    <div><span class="eyebrow">ORDER HISTORY</span><h2 id="salesTransactionsTitle">Recent Sales Transactions</h2><p>Latest 100 confirmed orders in the selected date range.</p></div>
    <label class="sales-compact-control sales-search-control" for="salesTransactionSearch">Search
      <input id="salesTransactionSearch" type="search" placeholder="Order, item, or payment" autocomplete="off">
    </label>
  </div>
  <?php if ($salesRecentTransactions): ?>
  <div class="sales-table-scroll" role="region" aria-label="Recent sales transactions table; scroll horizontally to view all columns" tabindex="0">
    <table class="sales-data-table" id="salesTransactionTable">
      <thead><tr>
        <th scope="col"><button type="button" class="sales-sort-button" data-transaction-sort="id">Order ID</button></th>
        <th scope="col"><button type="button" class="sales-sort-button" data-transaction-sort="date">Date</button></th>
        <th scope="col">Items</th>
        <th scope="col" class="numeric"><button type="button" class="sales-sort-button" data-transaction-sort="total">Total</button></th>
        <th scope="col">Payment Method</th>
        <th scope="col">Status</th>
      </tr></thead>
      <tbody id="salesTransactionRows">
      <?php foreach ($salesRecentTransactions as $transaction):
          $soldAt = new DateTimeImmutable((string)$transaction['sold_at'], $salesTimezone);
          $paymentLabel = trim((string)($transaction['payment_method'] ?? ''));
          $paymentLabel = $paymentLabel !== '' ? ucfirst(str_replace('_', ' ', $paymentLabel)) : 'Not recorded';
          $itemsLabel = trim((string)($transaction['items'] ?? ''));
      ?>
        <tr data-sales-transaction-row data-id="<?= (int)$transaction['id'] ?>" data-date="<?= e($soldAt->format('Y-m-d H:i:s')) ?>" data-total="<?= e((string)$transaction['total']) ?>" data-search="<?= e(mb_strtolower('Order ' . $transaction['id'] . ' ' . $itemsLabel . ' ' . $paymentLabel)) ?>">
          <td><strong>#<?= (int)$transaction['id'] ?></strong></td>
          <td><time datetime="<?= e($soldAt->format(DateTimeInterface::ATOM)) ?>"><?= e($soldAt->format('M j, Y · g:i A')) ?></time></td>
          <td><?= $itemsLabel !== '' ? e($itemsLabel) : 'No item details recorded' ?></td>
          <td class="numeric"><?= e($salesMoney($transaction['total'])) ?></td>
          <td><?= e($paymentLabel) ?></td>
          <td><span class="sales-status-completed">Completed</span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="sales-no-transactions" id="salesNoTransactions" hidden>No transactions match this search.</p>
  </div>
  <?php else: ?>
  <p class="sales-chart-empty">No confirmed sales transactions in this date range.</p>
  <?php endif; ?>
</section>

<script type="application/json" id="salesDashboardData"><?= json_encode($salesDashboardPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script src="assets/js/sales.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/sales.js') ?>"></script>
