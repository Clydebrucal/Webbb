<?php /* Renders ingredient inventory, stock controls, and category management. */ ?>
<div class="page-heading ingredients-page-heading">
  <div>
    <span class="eyebrow">INVENTORY CATALOG</span>
    <h1>Ingredients</h1>
    <p>Manage the ingredients and supplies used by Café Marieta.</p>
  </div>
  <?php if (is_admin()): ?>
    <div class="ingredients-heading-actions">
      <button type="button" class="btn btn-outline ingredient-archive-trigger" data-open-ingredient-archive aria-haspopup="dialog" aria-controls="ingredientArchiveDialog" aria-label="Archive, <?= count($archivedIngredients) ?> archived ingredients">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M5 6l1 14h12l1-14M9 6V4h6v2m-5 4v6m4-6v6" /></svg>
        <span>Archive</span><strong><?= count($archivedIngredients) ?></strong>
      </button>
      <button type="button" class="btn btn-outline ingredient-unit-cost-trigger" data-open-ingredient-costs aria-haspopup="dialog" aria-controls="ingredientUnitCostDialog" aria-label="View ingredient unit costs" title="View ingredient unit costs"><i data-lucide="list" aria-hidden="true"></i></button>
      <button type="button" class="btn btn-outline" data-open-ingredient-category-manager>Manage Categories</button>
      <button type="button" class="btn add-product-heading" data-modal-open="productModal">＋ Add Ingredient</button>
    </div>
  <?php endif; ?>
</div>
<section class="ingredient-summary-grid" role="group" aria-label="Filter ingredients by stock status">
<button type="button" class="ingredient-summary-card summary-total active" data-stock-filter="all" aria-pressed="true"><span class="ingredient-summary-dot" aria-hidden="true"></span><span class="ingredient-summary-label">All Ingredients</span><strong><?= $totalingredients ?></strong></button>
<button type="button" class="ingredient-summary-card summary-in" data-stock-filter="in" aria-pressed="false"><span class="ingredient-summary-dot" aria-hidden="true"></span><span class="ingredient-summary-label">In Stock</span><strong><?= $inStockCount ?></strong></button>
<button type="button" class="ingredient-summary-card summary-low" data-stock-filter="low" aria-pressed="false"><span class="ingredient-summary-dot" aria-hidden="true"></span><span class="ingredient-summary-label">Low Stock</span><strong><?= $dashboardLowCount ?></strong></button>
<button type="button" class="ingredient-summary-card summary-out" data-stock-filter="out" aria-pressed="false"><span class="ingredient-summary-dot" aria-hidden="true"></span><span class="ingredient-summary-label">Out of Stock</span><strong><?= $outOfStockCount ?></strong></button>
</section>
<section class="panel table-panel ingredients-table-panel">
<div class="table-toolbar product-table-toolbar">
  <div class="product-search-actions">
    <div class="ingredient-search-sort-row">
      <div class="search-box">⌕ <input id="ingredientsearch" type="search" placeholder="Search name, category, or unit..." autocomplete="off"><button type="button" id="clearingredientsearch" class="icon-button" aria-label="Clear search" title="Clear search" hidden>×</button></div>
      <label class="ingredient-sort-control" for="ingredientSort">Sort<select id="ingredientSort"><option value="name-asc">A–Z</option><option value="category-asc">Category</option><option value="stock-desc">Stock Level: High to Low</option><option value="stock-asc">Stock Level: Low to High</option></select></label>
      <div class="ingredient-category-picker" id="ingredientCategoryPicker">
        <button type="button" class="ingredient-category-trigger" id="ingredientCategoryTrigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="ingredientCategoryFilters">
          <span class="ingredient-category-trigger-label">Category</span><strong id="ingredientCategorySelection">All categories</strong>
          <svg viewBox="0 0 12 8" aria-hidden="true"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <div class="ingredient-category-popover" id="ingredientCategoryPopover" hidden>
          <label class="ingredient-category-search" for="ingredientCategorySearch"><span aria-hidden="true">⌕</span><input id="ingredientCategorySearch" type="search" placeholder="Search categories..." autocomplete="off"></label>
          <div class="ingredient-category-filter" id="ingredientCategoryFilters" role="listbox" aria-label="Filter ingredients by category">
            <button type="button" class="ingredient-category-chip active" role="option" aria-selected="true" data-category-filter="all" aria-pressed="true">All categories</button>
            <?php foreach ($categories as $categoryOption): ?><button type="button" class="ingredient-category-chip" role="option" aria-selected="false" data-category-filter="<?= e(mb_strtolower((string)$categoryOption['name'])) ?>" aria-pressed="false"><?= e($categoryOption['name']) ?></button><?php endforeach; ?>
          </div>
          <span class="ingredient-category-no-matches" id="ingredientCategoryNoMatches" role="status" hidden>No categories match your search.</span>
        </div>
      </div>
    </div>
  </div>
  <span class="muted" id="productResultCount" aria-live="polite"><?= count($ingredients) ?> ingredients found</span>
</div>
<div class="table-scroll" role="region" aria-label="Ingredients table; scroll horizontally to view all columns" tabindex="0">
<table id="ingredientsDataTable">
<thead><tr><th>Ingredients</th><th>Category</th><th>Unit</th><th>Current Stock</th><th>Minimum Stock Level</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($ingredients as $p):
    $low = (float)$p['current_stock'] <= (float)$p['minimum_stock'];
    $out = (float)$p['current_stock'] <= 0;
    $stockValue = (float)$p['current_stock'];
    $minimumValue = (float)$p['minimum_stock'];
    $stockDisplay = beanstack_format_inventory_display($p['current_stock'], (string)$p['unit']);
    $minimumDisplay = beanstack_format_inventory_display($p['minimum_stock'], (string)$p['unit']);
    $stockStatus = $out ? 'out' : ($low ? 'low' : 'in');
    // Critical is a visual-only cue at half the existing minimum; the stock status remains Out/Low/In.
    $stockIndicator = $stockStatus === 'low' && $minimumValue > 0 && $stockValue <= $minimumValue * 0.5 ? 'critical' : $stockStatus;
    $stockProgress = $minimumValue > 0 ? min(100, ($stockValue / $minimumValue) * 100) : 0;
    ?>
<tr data-stock-status="<?= $stockStatus ?>" data-category="<?= e(mb_strtolower((string)($p['category'] ?? 'uncategorized'))) ?>" data-sort-name="<?= e(mb_strtolower((string)$p['name'])) ?>" data-stock-value="<?= e((string)$p['current_stock']) ?>" data-search="<?= e(mb_strtolower($p['name'].' '.($p['category'] ?? 'Uncategorized').' '.beanstack_display_unit((string)$p['unit']))) ?>" data-ingredient-id="<?= (int)$p['id'] ?>">
<td><strong class="ingredient-history-trigger" tabindex="0" role="button" data-ingredient-history="<?= (int)$p['id'] ?>" aria-label="View stock history for <?= e($p['name']) ?>"><?= e($p['name']) ?></strong></td><td><?= e($p['category'] ?? 'Uncategorized') ?></td><td><?= e(beanstack_display_unit((string)$p['unit'])) ?></td><td><div class="ingredient-stock-cell"><strong><?= e($stockDisplay['quantity']) ?> <?= e($stockDisplay['unit']) ?></strong><?php if ($minimumValue > 0): ?><span class="ingredient-stock-track" role="img" aria-label="<?= e($stockDisplay['quantity']) ?> <?= e($stockDisplay['unit']) ?> current, minimum <?= e($minimumDisplay['quantity']) ?> <?= e($minimumDisplay['unit']) ?>"><span class="ingredient-stock-fill stock-fill-<?= $stockIndicator ?>" style="width:<?= e(number_format($stockProgress, 2, '.', '')) ?>%"></span></span><?php else: ?><small class="ingredient-stock-no-minimum">No minimum set</small><?php endif; ?></div></td><td><?= e($minimumDisplay['quantity']) ?> <?= e($minimumDisplay['unit']) ?></td>
<td><span class="status <?= $stockIndicator === 'critical' ? 'ingredient-status-critical' : ($stockStatus === 'out' ? 'ingredient-status-out' : ($stockStatus === 'low' ? 'ingredient-status-low' : 'ingredient-status-in')) ?>"><?= $stockStatus === 'out' ? 'Out of stock' : ($stockIndicator === 'critical' ? 'Critically low' : ($stockStatus === 'low' ? 'Low stock' : 'In stock')) ?></span></td>
<td><div class="action-group ingredient-action-group">
<button type="button" class="btn btn-small product-stock-action" data-product-id="<?= (int)$p['id'] ?>" data-product-name="<?= e($p['name']) ?>" data-product-stock="<?= e(beanstack_quantity_for_storage((float)$p['current_stock'])) ?>" data-product-unit="<?= e(beanstack_display_unit((string)$p['unit'])) ?>" data-product-unit-storage="<?= e((string)$p['unit']) ?>" data-compatible-units="<?= e(json_encode(beanstack_compatible_units((string)$p['unit']))) ?>" data-stock-type="Stock In">Add Stock</button>
<button type="button" class="btn btn-small btn-outline ingredient-more-actions" aria-haspopup="menu" aria-expanded="false" aria-controls="ingredientActionsMenu" aria-label="More actions for <?= e($p['name']) ?>" data-ingredient-more="<?= (int)$p['id'] ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg></button>
<button type="button" class="product-stock-action ingredient-remove-action" data-product-id="<?= (int)$p['id'] ?>" data-product-name="<?= e($p['name']) ?>" data-product-stock="<?= e(beanstack_quantity_for_storage((float)$p['current_stock'])) ?>" data-product-unit="<?= e(beanstack_display_unit((string)$p['unit'])) ?>" data-product-unit-storage="<?= e((string)$p['unit']) ?>" data-compatible-units="<?= e(json_encode(beanstack_compatible_units((string)$p['unit']))) ?>" data-stock-type="Stock Out" hidden></button>
<?php if (is_admin()): ?><button type="button" class="product-stock-action ingredient-adjust-action" data-product-id="<?= (int)$p['id'] ?>" data-product-name="<?= e($p['name']) ?>" data-product-stock="<?= e(beanstack_quantity_for_storage((float)$p['current_stock'])) ?>" data-product-unit="<?= e(beanstack_display_unit((string)$p['unit'])) ?>" data-product-unit-storage="<?= e((string)$p['unit']) ?>" data-compatible-units="<?= e(json_encode(beanstack_compatible_units((string)$p['unit']))) ?>" data-stock-type="Stock Adjustment" hidden></button><button type="button" class="edit-product ingredient-edit-action" title="Edit ingredient" data-product="<?= e(json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" hidden></button><form method="post" class="archive-ingredient-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="archive_ingredient"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"></form><?php endif; ?>
</div></td></tr>
<?php endforeach; ?>
<tr id="productNoResults" hidden><td colspan="7" class="empty-cell">No matching ingredients. Try another search or category.</td></tr>
</tbody></table></div></section>
<div class="ingredient-action-menu" id="ingredientActionsMenu" role="menu" aria-label="Ingredient actions" hidden>
<button type="button" role="menuitem" data-ingredient-menu-action="remove"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"></path><path d="m6 13 6 6 6-6"></path><path d="M5 5h14"></path></svg>Remove Stock</button>
<?php if (is_admin()): ?><button type="button" role="menuitem" data-ingredient-menu-action="adjust"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18"></path><path d="M3 12h18"></path><circle cx="12" cy="12" r="9"></circle></svg>Adjust Stock</button><button type="button" role="menuitem" data-ingredient-menu-action="edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5 4 4"></path><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z"></path></svg>Edit Ingredient</button><button type="button" role="menuitem" data-ingredient-menu-action="archive"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M5 6l1 14h12l1-14M9 6V4h6v2m-5 4v6m4-6v6"></path></svg>Archive Ingredient</button><?php endif; ?>
<button type="button" role="menuitem" data-ingredient-menu-action="history"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"></path><path d="M3 3v5h5"></path><path d="M12 7v5l3 2"></path></svg>View History</button>
</div>
<div class="modal-backdrop ingredient-history-backdrop" id="ingredientHistoryModal" data-modal-managed role="dialog" aria-modal="true" aria-labelledby="ingredientHistoryTitle" style="display:none">
<section class="modal-card ingredient-history-modal"><div class="modal-heading"><div><span class="eyebrow">INVENTORY HISTORY</span><h2 id="ingredientHistoryTitle">Stock history</h2><p id="ingredientHistorySubtitle"></p></div><button type="button" class="icon-button" id="closeIngredientHistory" aria-label="Close stock history">×</button></div><p class="form-note ingredient-history-note">Transaction quantity, type, time, user, and notes are stored. Historical unit and before/after balances are not stored separately.</p><div id="ingredientHistoryContent" class="ingredient-history-content" aria-live="polite"></div><div class="modal-actions"><button type="button" class="btn btn-outline" id="closeIngredientHistoryFooter">Close</button></div></section>
</div>
<?php if (is_admin()): ?>
<dialog id="ingredientArchiveDialog" class="ingredient-archive-dialog" aria-labelledby="ingredientArchiveTitle" aria-describedby="ingredientArchiveDescription">
  <section class="modal-card ingredient-archive-card">
    <div class="modal-heading">
      <div><span class="eyebrow">INGREDIENT ARCHIVE</span><h2 id="ingredientArchiveTitle">Archived ingredients</h2><p id="ingredientArchiveDescription">Archived ingredients stay linked to historical transactions and recipes. Restore them to return them to active inventory.</p></div>
      <button type="button" class="icon-button" data-close-ingredient-archive aria-label="Close archived ingredients" autofocus>×</button>
    </div>
    <?php if ($archivedIngredients): ?>
    <form method="post" id="archivedIngredientsForm" class="ingredient-archive-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" id="archivedIngredientsAction" value="restore_archived_ingredients">
      <div class="ingredient-archive-toolbar">
        <label class="ingredient-archive-select-all"><input type="checkbox" id="selectAllArchivedIngredients"><span>Select all <?= count($archivedIngredients) ?> archived ingredients</span></label>
        <span id="archivedIngredientSelectionCount" class="muted" aria-live="polite">0 selected</span>
      </div>
      <div class="table-scroll ingredient-archive-table-scroll" role="region" aria-label="Archived ingredients list" tabindex="0">
        <table class="ingredient-archive-table">
          <caption>Archived ingredients</caption>
          <thead><tr><th scope="col" class="ingredient-archive-checkbox-cell">Select</th><th scope="col">Ingredient</th><th scope="col">Category</th><th scope="col">Stock</th><th scope="col">Linked records</th><th scope="col">Archived on</th></tr></thead>
          <tbody>
          <?php foreach ($archivedIngredients as $archivedIngredient):
              $archiveStock = beanstack_format_inventory_display($archivedIngredient['current_stock'], (string)$archivedIngredient['unit']);
              $archiveReferences = [];
              if ((int)$archivedIngredient['recipe_count'] > 0) {
                  $archiveReferences[] = (int)$archivedIngredient['recipe_count'] . ' recipes';
              }
              if ((int)$archivedIngredient['batch_count'] > 0) {
                  $archiveReferences[] = (int)$archivedIngredient['batch_count'] . ' batches';
              }
              if ((int)$archivedIngredient['transaction_count'] > 0) {
                  $archiveReferences[] = (int)$archivedIngredient['transaction_count'] . ' transactions';
              }
              $archiveLinkedRecords = $archiveReferences ? implode(', ', $archiveReferences) : 'None';
              ?>
            <tr>
              <td class="ingredient-archive-checkbox-cell"><input type="checkbox" name="ingredient_ids[]" value="<?= (int)$archivedIngredient['id'] ?>" aria-label="Select <?= e($archivedIngredient['name']) ?>"></td>
              <th scope="row"><?= e($archivedIngredient['name']) ?></th>
              <td><?= e($archivedIngredient['category'] ?? 'Uncategorized') ?></td>
              <td><?= e($archiveStock['quantity']) ?> <?= e($archiveStock['unit']) ?></td>
              <td><span class="ingredient-archive-retention" title="<?= e($archiveLinkedRecords) ?> linked records"><?= e($archiveLinkedRecords) ?></span></td>
              <td><?= e(date('M j, Y g:i A', strtotime((string)$archivedIngredient['archived_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="ingredient-archive-delete-note">Permanent deletion keeps transaction history with ingredient snapshots, but removes stock batches and recipe links. Any remaining stock is removed. Restore an ingredient to keep its batches and recipe links.</p>
      <div class="modal-actions ingredient-archive-actions">
        <button type="button" class="btn btn-outline" data-close-ingredient-archive>Close</button>
        <button type="submit" class="btn btn-outline" id="restoreArchivedIngredients" disabled>Restore selected</button>
        <button type="button" class="btn ingredient-archive-delete-button" id="showArchiveDeleteConfirmation" disabled>Delete selected</button>
      </div>
    </form>
    <?php else: ?>
      <div class="ingredient-archive-empty"><span class="ingredient-archive-empty-icon" aria-hidden="true">✓</span><strong>No archived ingredients</strong><p>Ingredients you archive will appear here. Their stock and history remain saved.</p></div>
      <div class="modal-actions ingredient-archive-actions"><button type="button" class="btn btn-outline" data-close-ingredient-archive>Close</button></div>
    <?php endif; ?>
  </section>
</dialog>
<?php endif; ?>
<?php if (is_admin()): ?>
<dialog id="ingredientUnitCostDialog" class="ingredient-unit-cost-dialog" aria-labelledby="ingredientUnitCostTitle" aria-describedby="ingredientUnitCostDescription">
  <section class="modal-card ingredient-unit-cost-card">
    <div class="modal-heading">
      <div>
        <span class="eyebrow">INGREDIENT COSTS</span>
        <h2 id="ingredientUnitCostTitle">Unit costs</h2>
        <p id="ingredientUnitCostDescription">Current cost for one displayed unit of each active ingredient.</p>
      </div>
      <button type="button" class="icon-button" data-close-ingredient-costs aria-label="Close unit costs" autofocus>×</button>
    </div>
    <?php if ($ingredients): ?>
      <div class="table-scroll ingredient-unit-cost-table-scroll" role="region" aria-label="Active ingredient unit costs" tabindex="0">
        <table class="ingredient-unit-cost-table">
          <thead>
            <tr><th scope="col">Ingredient</th><th scope="col">Unit cost</th></tr>
          </thead>
          <tbody>
            <?php foreach ($ingredients as $ingredientCost): ?>
              <tr>
                <th scope="row"><?= e($ingredientCost['name']) ?></th>
                <td class="ingredient-unit-cost-value">
                  ₱<?= e(beanstack_format_unit_cost($ingredientCost['unit_cost'])) ?>
                  <span class="ingredient-unit-cost-per-unit">per <?= e(beanstack_display_unit((string)$ingredientCost['unit'])) ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="ingredient-unit-cost-empty">No active ingredients to display.</p>
    <?php endif; ?>
    <div class="modal-actions ingredient-unit-cost-actions">
      <button type="button" class="btn btn-outline" data-close-ingredient-costs>Close</button>
    </div>
  </section>
</dialog>
<?php endif; ?>
<?php if (is_admin() && $archivedIngredients): ?>
<dialog id="archiveDeleteDialog" class="ingredient-archive-confirm-dialog" aria-labelledby="archiveDeleteTitle" aria-describedby="archiveDeleteDescription archiveDeleteConfirmationText">
  <section class="modal-card ingredient-archive-confirm-card">
    <div class="modal-heading"><div><span class="eyebrow">CONFIRM PERMANENT DELETION</span><h2 id="archiveDeleteTitle">Delete selected ingredients?</h2></div></div>
    <p id="archiveDeleteDescription">This action cannot be undone. Transaction history will be retained with ingredient snapshots, but stock batches and recipe links will be removed. Any remaining stock will be removed.</p>
    <p id="archiveDeleteConfirmationText" aria-live="polite"></p>
    <div class="modal-actions ingredient-archive-confirm-actions">
      <form method="dialog"><button type="submit" class="btn btn-outline" id="cancelArchiveDelete" autofocus>Keep archived</button></form>
      <button type="submit" class="btn ingredient-archive-delete-button" id="confirmArchiveDelete" form="archivedIngredientsForm">Delete permanently</button>
    </div>
  </section>
</dialog>
<?php endif; ?>
<?php if (is_admin()): ?>
<?php
    $ingredientUnitOptions = beanstack_standard_units();
    foreach ($ingredients as $ingredientOption) {
        $existingUnit = trim((string)($ingredientOption['unit'] ?? ''));
        if ($existingUnit !== '' && !in_array($existingUnit, $ingredientUnitOptions, true)) {
            $ingredientUnitOptions[] = $existingUnit;
        }
    }
    ?>
<div class="modal-backdrop" id="productModal">
<div class="modal-card">
<div class="modal-heading"><div><span class="eyebrow">INGREDIENT INFORMATION</span><h2 id="productModalTitle">Add ingredient</h2><p class="form-note" id="productModalDescription">Enter starting inventory and thresholds when you create the ingredient.</p></div><button class="icon-button" data-modal-close aria-label="Close ingredient form">×</button></div>
<form method="post" class="form-grid" id="productForm" data-existing-names="<?= e(json_encode(array_map(static fn (array $ingredient): array => ['id' => (int)$ingredient['id'], 'name' => (string)$ingredient['name']], array_merge($ingredients, $archivedIngredients)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_product"><input type="hidden" name="id" id="productId"><input type="hidden" name="original_unit" id="productOriginalUnit"><input type="hidden" name="conversion_confirmed" id="productConversionConfirmed" value="0"><input type="hidden" name="minimum_stock_dirty" id="productMinimumDirty" value="0">
<div class="full-field ingredient-name-field"><label for="productName">Ingredient name</label><input name="name" id="productName" maxlength="120" required placeholder="Ingredient name"><small class="ingredient-field-error" id="productNameError" role="alert" hidden></small></div>
<div class="full-field ingredient-category-unit-layout">
  <div class="ingredient-category-form-field">
    <span class="ingredient-category-label">Category</span>
    <input type="hidden" name="category_id" id="productCategory">
    <div class="ingredient-form-category-picker" id="productCategoryPicker">
      <button type="button" class="ingredient-form-category-trigger" id="productCategoryTrigger" aria-label="Choose an ingredient category" aria-haspopup="listbox" aria-expanded="false" aria-controls="productCategoryOptions"><strong id="productCategorySelection">Choose a category</strong><svg viewBox="0 0 12 8" aria-hidden="true"><path d="m1 1 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
      <div class="ingredient-form-category-popover" id="productCategoryPopover" hidden>
        <label class="ingredient-category-search" for="productCategorySearch"><span aria-hidden="true">⌕</span><input id="productCategorySearch" type="search" placeholder="Search categories..." autocomplete="off"></label>
        <div class="ingredient-category-options" id="productCategoryOptions" role="listbox" aria-label="Choose an ingredient category"><?php foreach ($categories as $c): ?><button type="button" class="ingredient-category-chip" role="option" aria-selected="false" data-category-id="<?= (int)$c['id'] ?>" data-category-name="<?= e($c['name']) ?>"<?= strcasecmp(trim((string)$c['name']), 'Packaging') === 0 ? ' data-legacy-category="true" disabled' : '' ?>><?= e($c['name']) ?></button><?php endforeach; ?></div>
        <span class="ingredient-category-no-matches" id="productCategoryNoMatches" role="status" hidden>No categories match your search.</span>
      </div>
    </div>
  </div>
  <button type="button" class="btn btn-small btn-outline ingredient-manage-categories" id="openIngredientCategoryManager" data-open-ingredient-category-manager>Manage Categories</button>
  <div class="ingredient-unit-form-field">
    <label id="productUnitLabel" for="productUnit">Unit of measurement</label>
    <select name="unit" id="productUnit" required>
      <option value="" selected disabled>Choose a unit</option>
      <?php foreach ($ingredientUnitOptions as $u): ?><option value="<?= e($u) ?>"><?= e(beanstack_display_unit($u)) ?></option><?php endforeach; ?>
      <option value="" data-custom-unit-choice>Other (custom unit)</option>
    </select>
    <label for="productCustomUnit" id="productCustomUnitLabel" hidden>Custom unit</label>
    <input type="text" id="productCustomUnit" maxlength="30" autocomplete="off" placeholder="Enter a custom unit" aria-label="Custom unit of measurement" hidden disabled>
  </div>
  <small class="ingredient-field-error ingredient-category-field-error" id="productCategoryError" role="alert" hidden></small>
  <small class="form-note ingredient-unit-help">Choose a standard unit or select Other to add a custom unit.</small>
</div>
<div id="productInitialStockField"><label for="productInitialStock">Initial stock quantity</label><input type="text" inputmode="decimal" name="initial_stock" id="productInitialStock" value="0" required><small class="form-note">Starting quantity in the selected ingredient unit.</small><small class="ingredient-field-error" id="productInitialStockError" role="alert" hidden></small></div>
<div><label id="productMinimumLabel" for="productMinimum">Minimum Stock Level</label><input type="text" inputmode="decimal" name="minimum_stock" id="productMinimum" value="0" required></div>
<small class="ingredient-field-error full-field" id="productMinimumError" role="alert" hidden></small>
<div class="full-field" id="unitConversionFields" hidden><label for="conversionSize">Measured size of one existing bottle/can</label><div class="quantity-unit-entry"><input type="text" inputmode="decimal" name="conversion_size" id="conversionSize" placeholder="Enter measured amount"><select name="conversion_size_unit" id="conversionSizeUnit" aria-label="Measured size unit"><?php foreach (beanstack_standard_units() as $u): ?><option value="<?= e($u) ?>"><?= e(beanstack_display_unit($u)) ?></option><?php endforeach; ?></select></div><p class="form-note">Enter a verified size; no package size or density is assumed.</p></div>
<div class="full-field conversion-preview" id="unitConversionPreview" hidden aria-live="polite"></div>
<div class="full-field"><label for="productCost">Unit cost (₱ <span id="productCostUnit">per unit</span>)</label><input class="ingredient-unit-cost" type="number" min="0" max="9999999999.9999" step="0.0001" name="unit_cost" id="productCost" value="0" required><small class="form-note">Enter cost per selected unit. For stock in g or mL, convert prices per kg or L by dividing by 1,000.</small><small class="ingredient-field-error" id="productCostError" role="alert" hidden></small></div>
<div class="modal-actions full-field"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn">Save</button></div>
</form></div></div>
<div class="modal-backdrop" id="ingredientCategoryModal" data-modal-managed role="dialog" aria-modal="true" aria-labelledby="ingredientCategoryTitle" style="display:none">
<section class="modal-card ingredient-category-modal">
  <div class="modal-heading"><div><span class="eyebrow">INGREDIENT CATEGORIES</span><h2 id="ingredientCategoryTitle">Manage categories</h2><p class="form-note">Rename categories or remove ones you no longer need.</p></div><button type="button" class="icon-button" id="closeIngredientCategoryModal" aria-label="Close category manager">×</button></div>
  <div class="ingredient-category-list" id="ingredientCategoryList" role="list" aria-label="Existing ingredient categories">
    <?php foreach ($categories as $categoryOption): $categoryIngredientCount = (int)$categoryOption['ingredient_count']; ?>
    <div class="ingredient-category-item" role="listitem" data-managed-category-id="<?= (int)$categoryOption['id'] ?>" data-category-name="<?= e($categoryOption['name']) ?>" data-ingredient-count="<?= $categoryIngredientCount ?>">
      <div class="ingredient-category-item-info"><strong><?= e($categoryOption['name']) ?></strong><small><?= $categoryIngredientCount ?> ingredient<?= $categoryIngredientCount === 1 ? '' : 's' ?></small></div>
      <div class="ingredient-category-item-actions">
        <button type="button" class="ingredient-category-icon-action" data-edit-category="<?= (int)$categoryOption['id'] ?>" aria-label="Rename <?= e($categoryOption['name']) ?>" title="Rename category"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z"/></svg></button>
        <button type="button" class="ingredient-category-icon-action ingredient-category-delete" data-delete-category="<?= (int)$categoryOption['id'] ?>" aria-label="Delete <?= e($categoryOption['name']) ?>" title="Delete category"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg></button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <form id="ingredientCategoryForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" id="ingredientCategoryAction" value="add_ingredient_category"><input type="hidden" name="category_id" id="ingredientCategoryId">
    <div><label for="ingredientCategoryName" id="ingredientCategoryNameLabel">Add a category</label><input type="text" id="ingredientCategoryName" name="name" maxlength="80" aria-required="true" autocomplete="off" placeholder="Enter category name"></div>
    <div class="ingredient-category-feedback" id="ingredientCategoryFeedback" role="status" aria-live="polite" hidden></div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" id="cancelIngredientCategory">Close</button><button type="submit" class="btn" id="saveIngredientCategory">Add Category</button></div>
  </form>
</section>
</div>
<div class="modal-backdrop ingredient-category-confirm-backdrop" id="ingredientCategoryConfirmModal" data-modal-managed role="dialog" aria-modal="true" aria-labelledby="ingredientCategoryConfirmTitle" aria-describedby="ingredientCategoryConfirmMessage" aria-hidden="true" style="display:none"><section class="modal-card ingredient-category-confirm-modal"><div class="modal-heading"><div><span class="eyebrow">CONFIRM DELETION</span><h2 id="ingredientCategoryConfirmTitle">Delete category?</h2></div><button type="button" class="icon-button" id="closeIngredientCategoryConfirm" aria-label="Close confirmation">×</button></div><p id="ingredientCategoryConfirmMessage">This empty category will be permanently deleted.</p><div class="modal-actions"><button type="button" class="btn btn-outline" id="cancelIngredientCategoryDelete">Cancel</button><button type="button" class="btn ingredient-category-confirm-delete" id="confirmIngredientCategoryDelete">Delete category</button></div></section></div>
<div class="transaction-success-backdrop ingredient-category-notification" id="ingredientCategoryNotification" data-notification-type="success" role="alertdialog" aria-modal="true" aria-labelledby="ingredientCategoryNotificationTitle" aria-describedby="ingredientCategoryNotificationMessage" aria-hidden="true" style="display:none"><section class="transaction-success-card"><div class="transaction-success-icon" id="ingredientCategoryNotificationIcon" aria-hidden="true">✓</div><h2 id="ingredientCategoryNotificationTitle">Category added</h2><p id="ingredientCategoryNotificationMessage">The category was saved.</p><button type="button" class="btn" id="closeIngredientCategoryNotification">Okay</button></section></div>
<?php endif; ?>
<div class="modal-backdrop" id="productTransactionModal"><div class="modal-card ingredient-transaction-modal"><div class="modal-heading"><div><span class="eyebrow">UPDATE INVENTORY</span><h2 id="productTransactionTitle">Stock transaction</h2></div><button type="button" class="icon-button" data-modal-close aria-label="Close stock transaction">×</button></div><form method="post" class="form-grid" id="productTransactionForm" data-submit-once><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="transaction"><input type="hidden" name="return_page" value="ingredients"><input type="hidden" name="transaction_confirmed" id="transactionConfirmed" value="0"><input type="hidden" name="product_id" id="productTransactionProductId" required><div class="full-field"><label for="productTransactionProductName">Ingredient</label><input type="text" id="productTransactionProductName" readonly required><small class="muted" id="productTransactionAvailable"></small></div><div class="ingredient-transaction-error full-field" id="ingredientTransactionError" role="alert" hidden></div><input type="hidden" name="transaction_type" id="productTransactionType" value="Stock In"><div class="full-field"><label id="productTransactionQuantityLabel" for="productTransactionQuantity">Quantity</label><div class="quantity-unit-entry"><input name="quantity" id="productTransactionQuantity" type="text" inputmode="decimal" autocomplete="off" required><select name="quantity_unit" id="transactionQuantityUnit" required></select></div><div class="ingredient-transaction-preview" id="transactionQuantityPreview" aria-live="polite"><span>Resulting stock</span><strong id="transactionResultStock">—</strong></div></div><div class="full-field" id="removeStockReasonField" hidden><label for="removeStockReason">Type</label><select name="remove_stock_reason" id="removeStockReason"><option value="usage">Used</option><option value="waste">Discarded</option></select></div><div class="full-field"><label for="transactionRemarks" id="transactionRemarksLabel">Remarks</label><textarea id="transactionRemarks" name="remarks" maxlength="255" rows="4" placeholder="Add details about this stock movement..."></textarea></div><div class="modal-actions full-field"><button type="button" class="btn btn-outline" data-modal-close>Cancel</button><button type="submit" class="btn">Save Transaction</button></div></form></div></div>
<?php if (is_admin()): ?><div class="modal-backdrop" id="productSaveConfirmModal" data-modal-managed role="dialog" aria-modal="true" aria-labelledby="productSaveConfirmTitle" style="display:none"><div class="modal-card"><div class="modal-heading"><div><span class="eyebrow">CONFIRM UNIT CONVERSION</span><h2 id="productSaveConfirmTitle">Review ingredient conversion</h2></div><button type="button" class="icon-button" id="productSaveConfirmClose" aria-label="Cancel conversion">×</button></div><p id="productSaveConfirmSummary" class="conversion-preview"></p><div class="modal-actions"><button type="button" class="btn btn-outline" id="productSaveConfirmCancel">Go back</button><button type="button" class="btn" id="productSaveConfirmButton">Confirm and save</button></div></div></div><?php endif; ?>

<script src="assets/js/ingredients.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/ingredients.js') ?>"></script>
