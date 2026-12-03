<?php
/* Renders inventory and transaction reports. */
$reportTransactionTypes = array_values(array_unique(array_map(static fn (array $row): string => (string)$row['transaction_type'], $transactions)));
$reportTransactionIngredients = array_values(array_unique(array_map(static fn (array $row): string => (string)$row['product_name'], $transactions)));
$reportTransactionStaff = array_values(array_unique(array_map(static fn (array $row): string => (string)($row['full_name'] ?? 'Unknown'), $transactions)));
sort($reportTransactionIngredients, SORT_NATURAL | SORT_FLAG_CASE);
sort($reportTransactionStaff, SORT_NATURAL | SORT_FLAG_CASE);
$reportLowStockItems = array_values(array_filter($ingredients, static fn (array $row): bool => (float)$row['current_stock'] <= (float)$row['minimum_stock']));
$reportSelectedMovement = $reportStockChartData[$reportChartUnit] ?? [];
$reportMovementSummary = 'Select one unit to review movement totals; different units are not combined.';
if ($reportChartUnit !== 'all') {
    $reportMovementTotals = [];
    foreach (['stockIn', 'stockOut', 'waste'] as $movementKey) {
        $reportMovementTotals[$movementKey] = array_sum(array_map('floatval', $reportSelectedMovement[$movementKey] ?? []));
    }
    $reportMovementSummary = 'For ' . $reportChartUnit . ', across ' . count($reportSelectedMovement['labels'] ?? []) . ' dates: '
        . beanstack_format_quantity($reportMovementTotals['stockIn']) . ' stock in, '
        . beanstack_format_quantity($reportMovementTotals['stockOut']) . ' stock out, and '
        . beanstack_format_quantity($reportMovementTotals['waste']) . ' waste.';
}
?>
<div class="report-page-content">
<div class="page-heading report-page-heading">
  <div><span class="eyebrow">INVENTORY INSIGHTS</span><h1>Inventory Reports</h1><p>Current inventory analytics and recorded movements.</p></div>
  <button class="btn btn-outline section-print-button print-all-button" type="button" data-print-all aria-label="Print Inventory Report" title="Print Inventory Report"><svg class="report-inline-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6zM18 12h.01"/></svg></button>
</div>
<form method="get" action="index.php" class="report-period-toolbar" data-date-range-form="reports">
  <input type="hidden" name="page" value="reports">
  <label for="reportPeriod">Reporting period</label>
  <select id="reportPeriod" name="report_period"><option value="today" <?= $reportPeriod === 'today' ? 'selected' : '' ?>>Today</option><option value="last7" <?= $reportPeriod === 'last7' ? 'selected' : '' ?>>Last 7 Days</option><option value="last30" <?= $reportPeriod === 'last30' ? 'selected' : '' ?>>Last 30 Days</option><option value="month" <?= $reportPeriod === 'month' ? 'selected' : '' ?>>This Month</option><option value="custom" <?= $reportPeriod === 'custom' ? 'selected' : '' ?>>Custom Date Range</option></select>
  <span class="report-period-label">Showing <?= e($reportRangeLabel) ?></span>
  <div class="audit-custom-range-modal report-custom-range-modal" id="reportCustomRangeModal" data-custom-range-modal aria-hidden="true">
    <section class="audit-custom-range-card report-custom-range-card" role="dialog" aria-modal="true" aria-labelledby="reportCustomRangeTitle">
      <header class="audit-custom-range-heading">
        <div><span class="eyebrow">CUSTOM FILTER</span><h2 id="reportCustomRangeTitle">Choose a date range</h2><p>Select the start and end dates for this inventory report.</p></div>
        <button type="button" class="icon-button" data-range-close aria-label="Close date range">×</button>
      </header>
      <div class="audit-custom-range-fields audit-date-inputs report-custom-range-fields">
        <div><label for="reportStartDate">From</label><input id="reportStartDate" type="date" name="report_start_date" data-range-start min="2000-01-01" max="<?= e($reportToday->format('Y-m-d')) ?>" value="<?= e($reportPeriod === 'custom' && beanstack_is_valid_date($reportStartInput) ? $reportStartInput : $reportStartDate) ?>"></div>
        <span class="audit-date-separator beanstack-date-range-divider" aria-hidden="true"></span>
        <div><label for="reportEndDate">To</label><input id="reportEndDate" type="date" name="report_end_date" data-range-end min="2000-01-01" max="<?= e($reportToday->format('Y-m-d')) ?>" value="<?= e($reportPeriod === 'custom' && beanstack_is_valid_date($reportEndInput) ? $reportEndInput : $reportEndDate) ?>"></div>
      </div>
      <p class="audit-custom-range-error" data-range-error role="alert" hidden></p>
      <footer class="audit-custom-range-actions">
        <button type="button" class="btn btn-outline" data-range-close>Cancel</button>
        <button type="submit" class="btn">Apply date range</button>
      </footer>
    </section>
  </div>
</form>
<?php if ($reportRangeError !== ''): ?><p class="form-note report-period-error" role="alert"><?= e($reportRangeError) ?></p><?php endif; ?>

<nav class="report-section-tabs" role="tablist" aria-label="Report sections">
  <button type="button" role="tab" id="reportTabOverview" aria-controls="reportOverview" aria-selected="true" data-report-tab="reportOverview">Overview</button>
  <button type="button" role="tab" id="reportTabValuation" aria-controls="inventoryValuation" aria-selected="false" data-report-tab="inventoryValuation">Inventory Valuation</button>
  <button type="button" role="tab" id="reportTabTransactions" aria-controls="todayTransactions" aria-selected="false" data-report-tab="todayTransactions">Transactions</button>
  <button type="button" role="tab" id="reportTabMovement" aria-controls="stockMovementHistory" aria-selected="false" data-report-tab="stockMovementHistory">Movement History</button>
  <button type="button" role="tab" id="reportTabLowStock" aria-controls="lowStockReport" aria-selected="false" data-report-tab="lowStockReport">Low Stock</button>
</nav>

<section class="report-tab-panel report-chart-tab" id="reportOverview" role="tabpanel" aria-labelledby="reportTabOverview">
  <div class="report-overview-heading"><div><h2>Inventory Overview</h2><p>Current stock health and recorded movements for <?= e($reportRangeLabel) ?></p></div><span class="report-overview-range"><?= e($reportRangeLabel) ?></span></div>
  <div class="stat-grid report-stats">
    <article class="stat-card"><div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5c-.6-.7-1.6-1-2.7-1-1.5 0-2.6.7-2.6 1.8 0 2.8 5.5 1.2 5.5 4 0 1.2-1.2 2-2.9 2-1.2 0-2.3-.4-3-1.2M12 5.5v13"/></svg></div><div><span>Total Stock Value</span><strong>₱<?= number_format($totalValue, 2) ?></strong><small class="muted">At recorded unit cost</small></div></article>
    <article class="stat-card"><div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></svg></div><div><span>Ingredients Tracked</span><strong><?= $totalingredients ?></strong><small class="muted">Across all categories</small></div></article>
    <article class="stat-card"><div class="stat-icon danger-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/></svg></div><div><span>Needs Attention</span><strong><?= $lowCount ?></strong><small class="muted">Low or out of stock</small></div></article>
    <article class="stat-card"><div class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h13l-4-4M17 17H4l4 4"/><path d="M20 7v4a4 4 0 0 1-4 4H4m0 2v-4a4 4 0 0 1 4-4h12"/></svg></div><div><span>Stock Movements</span><strong><?= $reportMovementRecordCount ?></strong><small class="muted"><?= e($reportRangeLabel) ?></small></div></article>
  </div>
  <div class="dashboard-grid report-grid">
    <section class="panel chart-panel">
      <div class="panel-heading"><div><h2 id="reportStockTitle">Stock Movement</h2><p>Recorded movement by date · <?= e($reportRangeLabel) ?></p></div>
        <label class="report-chart-unit" for="reportStockUnit">Unit<select id="reportStockUnit" aria-label="Filter stock movement chart by unit"><option value="all" <?= $reportChartUnit === 'all' ? 'selected' : '' ?>>All Units</option><?php foreach ($reportChartUnits as $unitOption): ?><option value="<?= e($unitOption) ?>" <?= $reportChartUnit === $unitOption ? 'selected' : '' ?>><?= e($unitOption) ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="chart-wrap report-stock-chart-wrap"><canvas id="stockChart" role="img" aria-labelledby="reportStockTitle" aria-describedby="stockChartSummary"></canvas><p class="report-chart-unit-notice" id="stockChartUnitNotice" <?= $reportChartUnit === 'all' ? '' : 'hidden' ?>>Select one unit to view comparable quantities; units are never combined.</p></div>
      <p class="chart-accessible-summary" id="stockChartSummary" role="status" aria-live="polite"><?= e($reportMovementSummary) ?></p>
      <details class="chart-data-details"><summary>View chart data</summary><ul id="stockChartDataPoints">
        <?php if ($reportChartUnit === 'all'): ?><li>Select a unit to view individual movement values.</li><?php else: ?>
          <?php foreach ($chartLabels as $index => $dayLabel): ?>
          <li><?= e($dayLabel) ?>: <?= e(beanstack_format_quantity($reportSelectedMovement['stockIn'][$index] ?? 0)) ?> <?= e($reportChartUnit) ?> in, <?= e(beanstack_format_quantity($reportSelectedMovement['stockOut'][$index] ?? 0)) ?> <?= e($reportChartUnit) ?> out, <?= e(beanstack_format_quantity($reportSelectedMovement['waste'][$index] ?? 0)) ?> <?= e($reportChartUnit) ?> waste.</li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul></details>
      <p class="report-chart-note">Movement excludes adjustments, which remain in the transaction tables. Quantities are shown only for the selected unit.</p>
    </section>
    <section class="panel">
      <div class="panel-heading"><div><h2 id="reportCategoryTitle">Stock Value by Category</h2><p>Current stock × recorded unit cost · PHP · highest value first. Small slices are enlarged for visibility; legend values are exact. Hover a slice for details.</p></div></div>
      <div class="chart-wrap report-category-chart-wrap">
        <div class="report-category-canvas-wrap"><canvas id="categoryChart" role="img" aria-labelledby="reportCategoryTitle" aria-describedby="categoryChartLegend"></canvas></div>
        <ul class="report-category-value-legend" id="categoryChartLegend" aria-label="Stock value by category">
          <?php foreach ($reportCategoryValueData as $index => $categoryValue):
              $categoryCount = (int)$categoryValue['ingredient_count'];
              ?>
          <li><span class="report-category-swatch" style="--category-color:<?= e($reportCategoryColors[$index] ?? '#6f4e37') ?>" aria-hidden="true"></span><span class="report-category-name"><?= e($categoryValue['category']) ?></span><strong>₱<?= number_format((float)$categoryValue['value'], 2) ?><small><?= number_format((float)$categoryValue['share_percentage'], 2) ?>% of value · <?= $categoryCount ?> ingredient<?= $categoryCount === 1 ? '' : 's' ?></small></strong></li>
          <?php endforeach; ?>
        </ul>
        <p class="report-chart-unit-notice" id="categoryChartEmptyNotice" <?= $reportCategoryValueData ? 'hidden' : '' ?>>No current stock value is available by category.</p>
      </div>
    </section>
  </div>
</section>

<section class="report-tab-panel" id="inventoryValuation" role="tabpanel" aria-labelledby="reportTabValuation" hidden>
  <div class="report-section-heading"><div><span class="eyebrow">INVENTORY VALUE</span><h2>Inventory Valuation</h2><p>Current quantity × recorded unit cost · Total ₱<?= number_format($totalValue, 2) ?></p></div><button type="button" class="btn btn-outline report-export-button" data-export-table="valuationTable">Export CSV</button></div>
  <section class="panel table-panel report-data-panel">
    <div class="panel-heading"><div><h2>Ingredient Valuation</h2><p>All values use stored inventory quantities and unit costs.</p></div><button type="button" class="btn btn-outline section-print-button" data-print-section-target="valuationPrintArea" aria-label="Print inventory valuation" title="Print inventory valuation"><svg class="report-inline-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6zM18 12h.01"/></svg></button></div>
    <div class="table-toolbar report-data-toolbar">
      <label class="report-filter-field report-filter-search">Search<input type="search" id="valuationSearch" placeholder="Search ingredients or categories" aria-label="Search inventory valuation"></label>
      <label class="report-filter-field">Category<select id="valuationCategoryFilter"><option value="all">All Categories</option><?php foreach ($reportInventoryCategories as $categoryOption): ?><option value="<?= e(mb_strtolower($categoryOption)) ?>"><?= e($categoryOption) ?></option><?php endforeach; ?></select></label>
      <label class="report-filter-field">Sort<select id="valuationSort"><option value="name-asc">Ingredient name</option><option value="value-desc">Value: high to low</option><option value="value-asc">Value: low to high</option><option value="category-asc">Category</option></select></label>
    </div>
    <div class="table-scroll" id="valuationPrintArea" role="region" aria-label="Ingredient valuation table; scroll horizontally to view all columns" tabindex="0"><table id="valuationTable"><thead><tr><th>Ingredient</th><th>Category</th><th>Current Quantity</th><th>Unit</th><th class="report-numeric">Unit Cost</th><th class="report-numeric">Total Value</th></tr></thead><tbody>
      <?php foreach ($ingredients as $p): $categoryName = (string)($p['category'] ?: 'Uncategorized');
          $stockValue = (float)$p['current_stock'] * (float)$p['unit_cost']; ?>
      <tr data-report-name="<?= e(mb_strtolower((string)$p['name'])) ?>" data-report-category="<?= e(mb_strtolower($categoryName)) ?>" data-report-value="<?= e((string)$stockValue) ?>"><td><strong><?= e($p['name']) ?></strong></td><td><?= e($categoryName) ?></td><td class="report-numeric"><?= e(beanstack_format_quantity($p['current_stock'])) ?></td><td><?= e(beanstack_display_unit((string)$p['unit'])) ?></td><td class="report-numeric">₱<?= e(beanstack_format_unit_cost($p['unit_cost'])) ?></td><td class="report-numeric"><strong>₱<?= number_format($stockValue, 2) ?></strong></td></tr>
      <?php endforeach; ?><tr id="valuationNoResults" hidden><td colspan="6" class="empty-cell">No ingredients match these filters.</td></tr>
    </tbody></table></div>
  </section>
</section>

<section class="report-tab-panel" id="todayTransactions" role="tabpanel" aria-labelledby="reportTabTransactions" hidden>
  <div class="report-section-heading"><div><span class="eyebrow">RECORDED ACTIVITY</span><h2>Transactions</h2><p>Stock movements recorded <?= e($reportRangeLabel) ?> · <?= count($transactions) ?> records</p></div><button type="button" class="btn btn-outline report-export-button" data-export-table="transactionsTable">Export CSV</button></div>
  <section class="panel table-panel report-data-panel">
    <div class="table-toolbar report-data-toolbar">
      <label class="report-filter-field report-filter-search">Search<input type="search" id="transactionSearch" placeholder="Search item, staff, notes..." aria-label="Search transactions"></label>
      <label class="report-filter-field">Movement type<select id="transactionTypeFilter"><option value="all">All movement types</option><?php foreach (['Stock In','Stock Out','Waste','Adjustment'] as $typeOption): ?><option value="<?= e($typeOption) ?>"><?= e($typeOption) ?></option><?php endforeach; ?></select></label>
      <label class="report-filter-field">Ingredient<select id="transactionIngredientFilter"><option value="all">All ingredients</option><?php foreach ($reportTransactionIngredients as $ingredientOption): ?><option value="<?= e(mb_strtolower($ingredientOption)) ?>"><?= e($ingredientOption) ?></option><?php endforeach; ?></select></label>
      <label class="report-filter-field">Staff<select id="transactionStaffFilter"><option value="all">All staff</option><?php foreach ($reportTransactionStaff as $staffOption): ?><option value="<?= e(mb_strtolower($staffOption)) ?>"><?= e($staffOption) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="report-table-meta"><span id="transactionResultCount" aria-live="polite"></span><span class="report-range-hint">Date range: <?= e($reportRangeLabel) ?></span></div>
    <div class="table-scroll" role="region" aria-label="Inventory transactions table; scroll horizontally to view all columns" tabindex="0"><table id="transactionsTable"><thead><tr><th>Date &amp; Time</th><th>Movement</th><th>Ingredient</th><th>Quantity</th><th>Staff</th><th>Notes / Reason</th></tr></thead><tbody>
      <?php foreach ($transactions as $t): $staffName = (string)($t['full_name'] ?? 'Unknown'); ?>
      <tr data-transaction-type="<?= e((string)$t['transaction_type']) ?>" data-transaction-ingredient="<?= e(mb_strtolower((string)$t['product_name'])) ?>" data-transaction-staff="<?= e(mb_strtolower($staffName)) ?>" data-transaction-search="<?= e(mb_strtolower($t['product_name'].' '.$staffName.' '.($t['remarks'] ?? '').' '.$t['transaction_type'])) ?>"><td><?= e((new DateTimeImmutable($t['created_at'], new DateTimeZone('Asia/Manila')))->format('M d, Y · h:i A')) ?></td><td><span class="status <?= $t['transaction_type'] === 'Stock In' ? 'status-ok' : (in_array($t['transaction_type'], ['Stock Out','Waste'], true) ? 'status-low' : 'status-admin') ?>"><?= e($t['transaction_type']) ?></span></td><td><strong><?= e($t['product_name']) ?></strong></td><td><?= e($t['quantity']) ?> <?= e(beanstack_display_unit((string)$t['unit'])) ?></td><td><?= e($staffName) ?></td><td><?= e($reportTransactionRemark($t['remarks'] ?? '')) ?></td></tr>
      <?php endforeach; ?><tr id="transactionNoResults" hidden><td colspan="6" class="empty-cell">No recorded transactions match these filters.</td></tr>
    </tbody></table></div><button type="button" class="btn btn-outline report-load-more" id="transactionMore" hidden>Load more transactions</button>
  </section>
</section>

<section class="report-tab-panel" id="stockMovementHistory" role="tabpanel" aria-labelledby="reportTabMovement" hidden>
  <div class="report-section-heading"><div><span class="eyebrow">INVENTORY HISTORY</span><h2>Movement History</h2><p>Recorded stock-in, stock-out, waste, and adjustment details · <?= e($reportRangeLabel) ?></p></div></div>
  <section class="panel table-panel report-data-panel"><div class="panel-heading"><div><h2>Recorded movements</h2><p>Historical quantities, timestamps, notes, and users remain available for ingredients that cannot be deleted while referenced.</p></div><span class="status status-admin"><?= count($transactions) ?> records</span></div>
    <div class="table-toolbar report-data-toolbar"><label class="report-filter-field report-filter-search">Search<input id="movementSearch" type="search" placeholder="Search item, staff, notes..." aria-label="Search stock movement history"></label><label class="report-filter-field">Movement type<select id="movementTypeFilter"><option value="all">All types</option><?php foreach (['Stock In','Stock Out','Waste','Adjustment'] as $typeOption): ?><option value="<?= e($typeOption) ?>"><?= e($typeOption) ?></option><?php endforeach; ?></select></label></div>
    <div class="report-table-meta"><span id="movementResultCount" aria-live="polite"></span><span class="report-range-hint"><?= e($reportRangeLabel) ?></span></div>
    <div class="table-scroll" role="region" aria-label="Stock movement history table; scroll horizontally to view all columns" tabindex="0"><table id="movementTable"><thead><tr><th>Date &amp; Time</th><th>Type</th><th>Ingredient</th><th>Quantity</th><th>Staff</th><th>Notes / Reason</th></tr></thead><tbody>
      <?php foreach ($transactions as $t): $staffName = (string)($t['full_name'] ?? 'Unknown'); ?>
      <tr data-transaction-type="<?= e((string)$t['transaction_type']) ?>" data-transaction-search="<?= e(mb_strtolower($t['product_name'].' '.$staffName.' '.($t['remarks'] ?? '').' '.$t['transaction_type'])) ?>"><td><?= e((new DateTimeImmutable($t['created_at'], new DateTimeZone('Asia/Manila')))->format('M d, Y · h:i A')) ?></td><td><span class="status <?= $t['transaction_type'] === 'Stock In' ? 'status-ok' : (in_array($t['transaction_type'], ['Stock Out','Waste'], true) ? 'status-low' : 'status-admin') ?>"><?= e($t['transaction_type']) ?></span></td><td><strong><?= e($t['product_name']) ?></strong></td><td><?= e($t['quantity']) ?> <?= e(beanstack_display_unit((string)$t['unit'])) ?></td><td><?= e($staffName) ?></td><td><?= e($reportTransactionRemark($t['remarks'] ?? '')) ?></td></tr>
      <?php endforeach; ?><tr id="movementNoResults" hidden><td colspan="6" class="empty-cell">No movement matches these filters.</td></tr>
    </tbody></table></div><button type="button" class="btn btn-outline report-load-more" id="movementMore" hidden>Load more movements</button>
  </section>
</section>

<section class="report-tab-panel" id="lowStockReport" role="tabpanel" aria-labelledby="reportTabLowStock" hidden>
  <div class="report-section-heading"><div><span class="eyebrow">REPLENISHMENT</span><h2>Low Stock</h2><p><?= count($reportLowStockItems) ?> ingredients at or below their minimum level, including out-of-stock items.</p></div></div>
  <section class="panel table-panel report-data-panel">
    <div class="table-toolbar report-data-toolbar">
      <label class="report-filter-field report-filter-search">Search<input id="lowStockSearch" type="search" placeholder="Search ingredients or categories" aria-label="Search low stock items"></label>
      <label class="report-filter-field">Category<select id="lowStockCategory"><option value="all">All Categories</option><?php foreach ($reportInventoryCategories as $categoryOption): ?><option value="<?= e(mb_strtolower($categoryOption)) ?>"><?= e($categoryOption) ?></option><?php endforeach; ?></select></label>
      <label class="report-filter-field">Status<select id="lowStockStatus"><option value="all">Low and out of stock</option><option value="low">Low stock</option><option value="out">Out of stock</option></select></label>
      <label class="report-filter-field">Sort<select id="lowStockSort"><option value="stock-asc">Lowest stock first</option><option value="name-asc">Ingredient name</option><option value="category-asc">Category</option></select></label>
    </div>
    <div class="report-table-meta"><span id="lowStockResultCount" aria-live="polite"></span></div>
    <div class="table-scroll" role="region" aria-label="Low stock ingredients table; scroll horizontally to view all columns" tabindex="0"><table id="lowStockTable"><thead><tr><th>Ingredient</th><th>Category</th><th>Current Stock</th><th>Minimum Stock</th><th>Unit</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($reportLowStockItems as $p): $categoryName = (string)($p['category'] ?: 'Uncategorized');
          $isOut = (float)$p['current_stock'] <= 0; ?>
      <tr data-low-name="<?= e(mb_strtolower((string)$p['name'])) ?>" data-low-category="<?= e(mb_strtolower($categoryName)) ?>" data-low-current="<?= e((string)$p['current_stock']) ?>" data-low-status="<?= $isOut ? 'out' : 'low' ?>"><td><strong><?= e($p['name']) ?></strong></td><td><?= e($categoryName) ?></td><td><?= e(beanstack_format_quantity($p['current_stock'])) ?></td><td><?= e(beanstack_format_quantity($p['minimum_stock'])) ?></td><td><?= e(beanstack_display_unit((string)$p['unit'])) ?></td><td><span class="status <?= $isOut ? 'ingredient-status-out status-low' : 'status-warning' ?>"><?= $isOut ? 'Out of stock' : 'Low stock' ?></span></td></tr>
      <?php endforeach; ?><tr id="lowStockNoResults" hidden><td colspan="6" class="empty-cell">No low-stock ingredients match these filters.</td></tr>
    </tbody></table></div>
  </section>
</section>
</div>

<div class="report-detail-backdrop" id="reportTransactionModal" role="dialog" aria-modal="true" aria-labelledby="reportTransactionTitle" aria-hidden="true"><section class="report-detail-card"><div class="panel-heading"><div><span class="eyebrow">TRANSACTION DETAILS</span><h2 id="reportTransactionTitle">Transaction details</h2></div><button type="button" class="icon-button" data-close-report-detail aria-label="Close transaction details">×</button></div><div class="report-detail-body" id="reportTransactionContent"></div><div class="modal-actions"><button type="button" class="btn btn-outline" data-close-report-detail>Close</button></div></section></div>

<script src="assets/js/reports-tabs.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/reports-tabs.js') ?>"></script>
<script src="assets/js/reports-tables.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/reports-tables.js') ?>"></script>
