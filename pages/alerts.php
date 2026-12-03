<?php /* Renders low-stock alerts and restocking links. */ ?><div class="page-heading"><div><span class="eyebrow">ATTENTION REQUIRED</span><h1>Low Stock Alerts</h1><p>Items that may need restocking before the next café shift.</p></div><a class="btn btn-outline" href="index.php?page=ingredients">View all ingredients</a></div>
<section class="panel table-panel alerts-panel">
  <div class="table-toolbar">
    <div><h2>Stock level check</h2><p class="muted">Active alerts are calculated from each ingredient's configured minimum stock level.</p></div>
    <span class="status status-low"><?= $lowCount ?> active alerts</span>
  </div>
  <div class="table-scroll">
    <table>
      <thead><tr><th>Item</th><th>Current Stock</th><th>Minimum Stock Level</th><th>Shortage</th><th>Status</th><th>Recommended Action</th></tr></thead>
      <tbody>
      <?php foreach ($lowItems as $p):
          $isOutOfStock = (float)$p['current_stock'] <= 0;
          $unitLabel = beanstack_display_unit((string)$p['unit']);
          $recommendedAction = $isOutOfStock
              ? 'Restock immediately.'
              : 'Restock to at least ' . beanstack_format_quantity($p['minimum_stock']) . ' ' . $unitLabel . '.';
          ?>
        <tr>
          <td><strong><?= e($p['name']) ?></strong></td>
          <td><?= e(beanstack_format_quantity($p['current_stock'])) ?> <?= e($unitLabel) ?></td>
          <td><?= e(beanstack_format_quantity($p['minimum_stock'])) ?> <?= e($unitLabel) ?></td>
          <td><?= e(beanstack_format_quantity(max(0, (float)$p['minimum_stock'] - (float)$p['current_stock']))) ?> <?= e($unitLabel) ?></td>
          <td><span class="status <?= $isOutOfStock ? 'status-low' : 'status-warning' ?>"><?= $isOutOfStock ? 'Out of stock' : 'Low stock' ?></span></td>
          <td><div class="alert-recommended-action"><span><?= e($recommendedAction) ?></span><a class="btn btn-small" href="index.php?page=ingredients">Manage Ingredients</a></div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$lowItems): ?><tr><td colspan="6" class="empty-cell">No low-stock or out-of-stock items. All ingredients are above their minimum levels.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
