<?php /* Renders the inventory overview dashboard. */ ?>  <section class="hero-banner" id="dashboardHero"><div><span class="eyebrow light">CAFÉ MARIETA · INVENTORY</span><h1>Good <?= e(ucfirst($beanStackGreeting)) ?>, <?= e($topbarDisplayName) ?>!</h1><p>Here's your inventory overview.</p><div class="dashboard-header-meta"><span><?= e($beanStackManilaNow->format('l, F j, Y')) ?></span><span class="dashboard-last-updated">Inventory updated <?= $lastInventoryUpdate ? e(date('M d, Y · h:i A', strtotime($lastInventoryUpdate))) : 'No stock movements yet' ?></span></div></div><div class="dashboard-hero-actions"><img class="hero-brand-mark" src="assets/brand/marieta-cafe-logo.png" alt="Marieta Café" width="72" height="72"></div></section>
  <section class="dashboard-summary-section" id="dashboardSummarySection" aria-label="Inventory summary">
   <div class="admin-dashboard-section-heading"><div><span class="eyebrow">LIVE INVENTORY</span><h2>Inventory snapshot</h2></div><div class="dashboard-summary-tools"><small>Today <strong data-dashboard-metric="todayTransactions"><?= $todayCount ?></strong> transactions</small><button type="button" class="dashboard-refresh-button" data-dashboard-refresh><span aria-hidden="true">↻</span> Refresh</button></div></div>
   <div class="stat-grid dashboard-summary-grid" data-dashboard-endpoint="dashboard_data.php" aria-busy="false">
    <a class="stat-card dashboard-metric-card" href="index.php?page=reports" aria-label="View inventory valuation reports">
   <span class="stat-icon dashboard-metric-icon dashboard-metric-icon-value"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 8V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v10a2 2 0 0 1-2 2H5a3 3 0 0 1-3-3V6"/><path d="M20 12h-4a2 2 0 0 0 0 4h4"/><path d="M16 14h.01"/></svg></span>
   <span class="dashboard-metric-copy"><span>Total Stock Value</span><strong data-dashboard-metric="totalStockValue">₱<?= number_format($totalValue, 2) ?></strong><small>At recorded unit cost</small></span>
  </a>
    <a class="stat-card dashboard-metric-card" href="index.php?page=ingredients" aria-label="View all ingredients">
   <span class="stat-icon dashboard-metric-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z"/><path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v9"/></svg></span>
   <span class="dashboard-metric-copy"><span>Total Products</span><strong data-dashboard-metric="totalProducts"><?= $totalingredients ?></strong><small>View inventory <span aria-hidden="true">→</span></small></span>
  </a>
    <a class="stat-card dashboard-metric-card" href="index.php?page=ingredients&amp;stock_filter=in" aria-label="View ingredients in stock">
   <span class="stat-icon dashboard-metric-icon dashboard-metric-icon-in-stock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5 5.5-5.5"/></svg></span>
   <span class="dashboard-metric-copy"><span>In Stock</span><strong data-dashboard-metric="inStock"><?= $inStockCount ?></strong><small>Above minimum level <span aria-hidden="true">→</span></small></span>
  </a>
  <a class="stat-card dashboard-metric-card" href="index.php?page=ingredients&amp;stock_filter=low" aria-label="View low-stock ingredients">
   <span class="stat-icon dashboard-metric-icon dashboard-metric-icon-warning"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg></span>
   <span class="dashboard-metric-copy"><span>Low Stock</span><strong data-dashboard-metric="lowStock"><?= $dashboardLowCount ?></strong><small>Positive stock at/below minimum <span aria-hidden="true">→</span></small></span>
  </a>
  <a class="stat-card dashboard-metric-card" href="index.php?page=ingredients&amp;stock_filter=out" aria-label="View ingredients that are out of stock">
   <span class="stat-icon dashboard-metric-icon dashboard-metric-icon-danger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z"/><path d="M9 9l6 6m0-6-6 6"/></svg></span>
   <span class="dashboard-metric-copy"><span>Out of Stock</span><strong data-dashboard-metric="outOfStock"><?= $outOfStockCount ?></strong><small>Zero or negative quantity <span aria-hidden="true">→</span></small></span>
  </a>
 </div>
 <p class="dashboard-refresh-status" data-dashboard-status role="status" aria-live="polite">Showing the latest server-loaded inventory totals.</p>
</section>
<div class="dashboard-grid dashboard-chart-layout">
<section class="panel chart-panel" id="dashboardStockOverview"><div class="panel-heading"><div><h2>Stock Overview</h2><p>Stock In and Stock Out · last 7 days</p></div><div class="panel-heading-actions"><span class="legend"><i class="legend-in"></i> Stock In <i class="legend-out"></i></span><div class="stock-chart-type" role="group" aria-label="Stock Overview chart type"><button type="button" class="active" data-stock-chart-type="bar" aria-pressed="true">Bar</button><button type="button" data-stock-chart-type="line" aria-pressed="false">Line</button></div></div></div><div class="chart-wrap"><canvas id="stockChart"></canvas><div class="chart-fallback" data-chart-fallback="stock"><div style="font-weight:600;margin-bottom:12px">Stock In / Stock Out · last 7 days</div><?php $maxChartValue = max(array_merge($chartIn, $chartOut, [1]));
foreach ($chartLabels as $chartIndex => $chartLabel): ?><div class="chart-fallback-row"><span><?= e($chartLabel) ?></span><div class="chart-fallback-track"><span class="chart-fallback-bar chart-fallback-in" style="width:<?= max(1, round(($chartIn[$chartIndex] ?? 0) / $maxChartValue * 100)) ?>%" title="Stock In"></span><span class="chart-fallback-bar chart-fallback-out" style="width:<?= max(1, round(($chartOut[$chartIndex] ?? 0) / $maxChartValue * 100)) ?>%" title="Stock Out / Waste"></span></div><span class="chart-fallback-values"><?= number_format((float)($chartIn[$chartIndex] ?? 0), 1) ?> / <?= number_format((float)($chartOut[$chartIndex] ?? 0), 1) ?></span></div><?php endforeach; ?><div class="chart-fallback-values">Mocha: Stock In · Caramel: Stock Out / Waste</div></div></div></section>
<section class="panel dashboard-top-sellers-panel" aria-labelledby="dashboardTopSellersTitle">
 <div class="panel-heading"><div><h2 id="dashboardTopSellersTitle">Top 3 Best Sellers</h2><p>All-time confirmed sales · ranked by units sold</p></div><a class="text-link" href="index.php?page=sales">Sales details →</a></div>
 <?php if ($dashboardTopSellers): ?>
 <ol class="dashboard-top-sellers-list">
  <?php foreach ($dashboardTopSellers as $index => $seller): ?>
  <li class="dashboard-top-seller">
   <span class="dashboard-top-seller-rank" aria-label="Rank <?= $index + 1 ?>"><?= $index + 1 ?></span>
   <img src="<?= e($seller['image_url']) ?>" alt="<?= e($seller['product_name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/recipe-placeholder.svg'">
   <div class="dashboard-top-seller-copy"><strong><?= e($seller['product_name']) ?></strong><span><?= e(beanstack_format_quantity($seller['units_sold'])) ?> units sold</span></div>
   <strong class="dashboard-top-seller-sales">₱<?= number_format((float)$seller['total_sales'], 2) ?></strong>
  </li>
  <?php endforeach; ?>
 </ol>
 <?php else: ?>
 <p class="dashboard-top-sellers-empty">No confirmed sales have been recorded yet.</p>
 <?php endif; ?>
</section>
</div>
<section class="panel dashboard-movement-panel" aria-labelledby="dashboardMovementTitle">
 <div class="panel-heading"><div><h2 id="dashboardMovementTitle">Stock Movement Summary</h2><p>Last 7 days · <?= e($dashboardMovementRangeLabel) ?></p></div><a class="text-link" href="index.php?page=reports">View details →</a></div>
 <div class="dashboard-movement-metrics">
  <article class="dashboard-movement-metric"><span class="movement-metric-icon movement-added" aria-hidden="true">+</span><div><small>Total Stock Added</small><strong><?php if (!$dashboardStockAddedByUnit): ?>0<?php else: ?><?php $unitIndex = 0;
      foreach ($dashboardStockAddedByUnit as $unit => $quantity): ?><?= $unitIndex++ > 0 ? ' · ' : '' ?><?= e(beanstack_format_quantity($quantity)) ?> <?= e($unit) ?><?php endforeach; ?><?php endif; ?></strong></div></article>
  <article class="dashboard-movement-metric"><span class="movement-metric-icon movement-removed" aria-hidden="true">−</span><div><small>Total Stock Removed</small><strong><?php if (!$dashboardStockRemovedByUnit): ?>0<?php else: ?><?php $unitIndex = 0;
      foreach ($dashboardStockRemovedByUnit as $unit => $quantity): ?><?= $unitIndex++ > 0 ? ' · ' : '' ?><?= e(beanstack_format_quantity($quantity)) ?> <?= e($unit) ?><?php endforeach; ?><?php endif; ?></strong></div></article>
  <article class="dashboard-movement-metric"><span class="movement-metric-icon movement-adjustments" aria-hidden="true">↔</span><div><small>Inventory Adjustments</small><strong><?= $dashboardAdjustmentCount ?></strong></div></article>
 </div>
</section>
<div class="dashboard-bottom-grid">
<section class="panel dashboard-attention-panel dashboard-restock-panel" aria-labelledby="dashboardAttentionTitle">
 <div class="panel-heading"><div><h2 id="dashboardAttentionTitle">Restock Priority</h2><p>Top <?= count($dashboardAttentionItems) ?> of <?= $dashboardLowCount + $outOfStockCount ?> products needing restock.</p></div><a class="text-link" href="index.php?page=alerts">View All →</a></div>
 <?php if (!$dashboardAttentionItems): ?>
  <div class="empty-state compact-empty">No products need restocking. All ingredients are above their minimum levels.</div>
 <?php else: ?>
  <div class="dashboard-attention-list">
   <?php foreach ($dashboardAttentionItems as $attentionItem):
       $attentionIsOut = (float)$attentionItem['current_stock'] <= 0;
       $attentionFilter = $attentionIsOut ? 'out' : 'low';
       $attentionUnit = beanstack_display_unit((string)$attentionItem['unit']);
       ?>
    <a class="dashboard-attention-row" href="index.php?page=ingredients&amp;stock_filter=<?= $attentionFilter ?>">
     <span class="dashboard-attention-name"><strong><?= e($attentionItem['name']) ?></strong></span>
     <span class="dashboard-stock-detail"><strong><?= e(beanstack_format_quantity($attentionItem['current_stock'])) ?> <?= e($attentionUnit) ?></strong><small>Current</small></span>
     <span class="dashboard-stock-detail"><strong><?= e(beanstack_format_quantity($attentionItem['minimum_stock'])) ?> <?= e($attentionUnit) ?></strong><small>Minimum</small></span>
     <span class="status <?= $attentionIsOut ? 'status-low' : 'status-warning' ?>"><?= $attentionIsOut ? 'Out of Stock' : 'Low Stock' ?></span>
    </a>
   <?php endforeach; ?>
  </div>
 <?php endif; ?>
</section>
<section class="panel activity-panel" id="dashboardRecentActivity" aria-labelledby="dashboardActivityTitle">
 <div class="panel-heading"><div><h2 id="dashboardActivityTitle">Recent Activity</h2><p>Latest recorded inventory movements</p></div><a class="text-link" href="index.php?page=reports">View All →</a></div>
 <?php if (!$recent): ?>
  <div class="empty-state">No transactions recorded yet.</div>
 <?php else: ?>
  <div class="dashboard-activity-filters" role="group" aria-label="Filter recent inventory activity">
   <button type="button" class="active" data-activity-filter="all" aria-pressed="true">All Activity</button>
   <button type="button" data-activity-filter="added" aria-pressed="false">Stock Added</button>
   <button type="button" data-activity-filter="removed" aria-pressed="false">Stock Removed</button>
   <?php if ($dashboardHasActivityRoles): ?>
    <button type="button" data-activity-filter="admin" aria-pressed="false">Admin Activity</button>
    <button type="button" data-activity-filter="staff" aria-pressed="false">Staff Activity</button>
   <?php endif; ?>
  </div>
  <div class="activity-list dashboard-activity-list" data-dashboard-activity-list>
   <?php foreach ($recent as $t):
       $activityDirection = (string)($t['dashboard_movement'] ?? '');
       $activityRole = strtolower((string)($t['role'] ?? ''));
       $activityIconClass = $activityDirection === 'added' ? 'activity-in' : ($activityDirection === 'removed' ? 'activity-out' : 'activity-adjustment');
       $activitySign = $activityDirection === 'added' ? '+' : ($activityDirection === 'removed' ? '−' : '±');
       $activityLabel = match ($t['transaction_type']) {
           'Stock In' => 'Add Stock',
           'Stock Out' => 'Remove Stock',
           'Waste' => 'Waste',
           'Adjustment' => 'Adjustment',
           default => (string)$t['transaction_type'],
       };
       $activityDeleted = $t['current_stock'] === null;
       $activityStock = (float)$t['current_stock'];
       $activityMinimum = (float)$t['minimum_stock'];
       $activityOut = !$activityDeleted && $activityStock <= 0;
       $activityLow = !$activityDeleted && !$activityOut && $activityStock <= $activityMinimum;
       $activityStockLabel = $activityDeleted
           ? 'Ingredient deleted'
           : ($activityOut ? 'Out of Stock' : ($activityLow ? 'Low Stock' : 'In Stock'));
       $activityStockClass = $activityDeleted
           ? 'status-admin'
           : ($activityOut ? 'status-low' : ($activityLow ? 'status-warning' : 'status-ok'));
       ?>
    <article class="activity-item dashboard-activity-row" data-activity-direction="<?= e($activityDirection) ?>" data-activity-role="<?= e($activityRole) ?>">
     <span class="activity-icon <?= e($activityIconClass) ?>" aria-hidden="true"><?= e($activitySign) ?></span>
     <div class="activity-item-copy">
      <strong><?= e($t['product_name']) ?></strong>
      <span class="dashboard-activity-action <?= e($activityIconClass) ?>"><?= e($activityLabel) ?> · <?= e($activitySign) ?><?= e($t['quantity']) ?> <?= e((string)$t['unit']) ?></span>
      <span class="status dashboard-activity-status <?= $activityStockClass ?>">Current: <?= e($activityStockLabel) ?></span>
      <small>Performed by: <strong><?= e((string)($t['full_name'] ?? 'User not recorded')) ?></strong><?= in_array($activityRole, ['admin', 'staff'], true) ? ' (' . e(ucfirst($activityRole)) . ')' : '' ?></small>
      <small><?= e(date('M d, Y · g:i A', strtotime($t['created_at']))) ?></small>
     </div>
    </article>
   <?php endforeach; ?>
  </div>
  <div class="empty-state dashboard-activity-empty" data-dashboard-activity-empty hidden>No recent activity matches this filter.</div>
 <?php endif; ?>
</section>
</div>
