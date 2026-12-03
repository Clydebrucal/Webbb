<?php /* Renders the stock movement history. */ ?>
<div class="page-heading">
  <div>
    <span class="eyebrow">STOCK MOVEMENT LOG</span>
    <h1>Stock Movement History</h1>
    <p>
      Review recorded stock movements.
      <?php if (is_admin()): ?>
        Record incoming deliveries from the ingredients page.
      <?php else: ?>
        Record stock usage and waste from the ingredients page.
      <?php endif; ?>
    </p>
  </div>
  <a class="btn" href="index.php?page=ingredients">Go to ingredients</a>
</div>
<div class="quick-stats">
  <div class="quick-stat">
    <span>Stock In · 7 days</span>
    <strong><?= e(beanstack_format_quantity($stockIn)) ?></strong>
  </div>
  <div class="quick-stat">
    <span>Stock Out / Waste · 7 days</span>
    <strong><?= e(beanstack_format_quantity($stockOut)) ?></strong>
  </div>
  <div class="quick-stat">
    <span>Total logged transactions</span>
    <strong><?= count($transactions) ?></strong>
  </div>
</div>
<section class="panel table-panel">
  <div class="table-toolbar">
    <div class="search-box">
      ⌕ <input id="tableSearch" placeholder="Search item, type, staff, remarks...">
    </div>
    <span class="muted">Latest 100 records</span>
  </div>
  <div class="table-scroll">
    <table id="dataTable">
      <thead>
        <tr>
          <th>Date &amp; Time</th>
          <th>Type</th>
          <th>Item</th>
          <th>Quantity</th>
          <th>Remarks</th>
          <th>Recorded by</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($transactions as $t): ?>
          <tr>
            <td><?= e(date('M d, Y · h:i A', strtotime($t['created_at']))) ?></td>
            <td>
              <span class="status <?= $t['transaction_type'] === 'Stock In' ? 'status-ok' : 'status-low' ?>">
                <?= e($t['transaction_type']) ?>
              </span>
            </td>
            <td><strong><?= e($t['product_name']) ?></strong></td>
            <td><?= e($t['quantity']) ?> <?= e(ucfirst((string)$t['unit'])) ?></td>
            <td><?= e($t['remarks'] ?: '—') ?></td>
            <td><?= e($t['full_name'] ?? 'Unknown') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
