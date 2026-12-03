<?php require __DIR__ . '/../includes/page-data/orders.php'; ?>
<?php $showOrderHistoryInitially = (int)$selectedOrderId > 0 && !$showOrderSuccess; ?>
<script>window.beanStackOrderData = <?= json_encode($orderPickerData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>

<div class="page-heading order-page-heading" data-order-success="<?= $showOrderSuccess ? '1' : '0' ?>">
  <div><span class="eyebrow">POINT OF SALE</span><h1>Orders</h1><p>Select priced products, review ingredient availability, take cash payment, and complete checkout.</p></div>
</div>

<div class="orders-view-tabs" role="tablist" aria-label="Orders views">
  <button type="button" class="<?= $showOrderHistoryInitially ? '' : 'active' ?>" id="newOrderTab" role="tab" aria-selected="<?= $showOrderHistoryInitially ? 'false' : 'true' ?>" aria-controls="createOrderForm" tabindex="<?= $showOrderHistoryInitially ? '-1' : '0' ?>">New Order</button>
  <button type="button" class="<?= $showOrderHistoryInitially ? 'active' : '' ?>" id="orderHistoryTab" role="tab" aria-selected="<?= $showOrderHistoryInitially ? 'true' : 'false' ?>" aria-controls="orderHistoryView" tabindex="<?= $showOrderHistoryInitially ? '0' : '-1' ?>">Order History</button>
</div>

<?php if (!$recipeCategoryAvailable): ?>
<div class="order-category-notice" role="status">
  <strong>Recipe categories are not available in this database yet.</strong>
  <span>Orders will show all recipes until the category column is added and recipes are assigned categories. No category values are being invented.</span>
  <code>ALTER TABLE products ADD COLUMN category VARCHAR(30) DEFAULT NULL AFTER name;</code>
  <span>Request approval before running this migration. Existing products will remain uncategorized.</span>
</div>
<?php endif; ?>

<form method="post" class="pos-layout orders-tab-panel" id="createOrderForm" data-user-id="<?= (int)$_SESSION['user_id'] ?>" role="tabpanel" aria-labelledby="newOrderTab" aria-hidden="<?= $showOrderHistoryInitially ? 'true' : 'false' ?>" <?= $showOrderHistoryInitially ? 'hidden' : '' ?>>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="create_order">
  <input type="hidden" name="idempotency_key" id="orderIdempotencyKey" value="<?= e($newOrderToken) ?>">
  <section class="pos-menu panel" aria-labelledby="posMenuTitle">
    <div class="pos-section-heading">
      <div><span class="eyebrow">MENU</span><h2 id="posMenuTitle">Choose recipes</h2><p><?= count($orderableProducts) ?> active recipe<?= count($orderableProducts) === 1 ? '' : 's' ?></p></div>
    </div>
    <label class="pos-search" for="orderRecipeSearch"><span aria-hidden="true">⌕</span><input type="search" id="orderRecipeSearch" placeholder="Search recipes..." autocomplete="off" aria-keyshortcuts="/"></label>
    <p class="pos-keyboard-hint">Keyboard: press <kbd>/</kbd> to search, use arrow keys to move through products, then press <kbd>Enter</kbd> to add.</p>
    <div class="pos-category-tabs" id="orderCategoryTabs" role="group" aria-label="Filter recipes by category">
      <button type="button" class="active" data-category-filter="" aria-pressed="true">All</button>
      <?php foreach ($orderCategories as $category): ?>
        <button type="button" data-category-filter="<?= e($category) ?>" aria-pressed="false"><?= e($category) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="pos-recipe-grid" id="orderRecipeCards" role="list" aria-label="Recipes">
      <?php foreach ($orderPickerData as $product): ?>
        <article class="pos-recipe-card" role="listitem" tabindex="0" aria-label="<?= e($product['name']) ?>, <?= e($product['checkout_available'] ? 'available to order' : 'unavailable to order') ?>" data-recipe-card data-recipe-id="<?= (int)$product['id'] ?>" data-category="<?= e($product['category']) ?>" data-name="<?= e(mb_strtolower($product['name'])) ?>">
          <span class="pos-recipe-image-wrap"><img class="pos-recipe-image" src="<?= e($product['image_url'] ?? 'assets/recipe-placeholder.svg') ?>" alt="<?= $product['image_url'] ? e($product['name']) : 'No recipe image available' ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/recipe-placeholder.svg'"></span>
          <div class="pos-recipe-card-content">
            <div class="pos-recipe-copy">
              <strong><?= e($product['name']) ?></strong>
              <span class="pos-recipe-category"><?= e($product['category_label']) ?></span>
              <span class="pos-recipe-price"><?= $product['unit_price'] === null || $product['unit_price'] <= 0 ? 'Price not set' : '₱' . number_format($product['unit_price'], 2) ?></span>
              <span class="pos-recipe-availability <?= !$product['checkout_available'] ? 'is-out' : ($product['availability_status'] === 'Low Stock' ? 'is-low' : 'is-available') ?>">
                <?php if ($product['unit_price'] === null || $product['unit_price'] <= 0): ?>Unavailable · Admin price required
                <?php elseif (!$product['recipe_complete']): ?>Unavailable · recipe needs review
                <?php elseif ($product['possible_servings'] === 0): ?>Unavailable · out of stock
                <?php else: ?><?= e($product['availability_status']) ?> · up to <?= e(beanstack_format_quantity($product['possible_servings'])) ?> servings<?php endif; ?>
              </span>
            </div>
            <button type="button" class="btn btn-outline btn-small pos-add-recipe" data-add-recipe="<?= (int)$product['id'] ?>" <?= !$product['checkout_available'] ? 'disabled' : '' ?>>Add</button>
          </div>
        </article>
      <?php endforeach; ?>
      <p class="pos-empty-state" id="orderRecipeEmpty" <?= $orderPickerData ? 'hidden' : '' ?>>
        <?php if (!$orderPickerData): ?>No recipes are available yet. Activate a complete recipe to start an order.<?php else: ?>No recipes found for this search or category.<?php endif; ?>
      </p>
    </div>
    <p class="form-note" id="orderPickerMessage" role="status" aria-live="polite"></p>
  </section>

  <aside class="pos-cart panel" aria-labelledby="orderCartTitle">
    <div class="pos-section-heading pos-cart-heading">
      <div><span class="eyebrow">CURRENT ORDER</span><h2 id="orderCartTitle">Order cart <span class="pos-cart-count" id="orderCartCount">0</span></h2></div>
      <button type="button" class="btn btn-outline btn-small" id="clearOrderCart" disabled>Clear</button>
    </div>
    <div class="pos-cart-items" id="orderCartItems"></div>
    <p class="pos-cart-empty" id="orderCartEmpty">Your cart is empty. Add a recipe to begin.</p>
    <div class="pos-cart-total"><span>Total quantity</span><strong id="orderCartTotalItems">0</strong></div>
    <div class="pos-cart-money-row"><span>Subtotal</span><strong id="orderCartSubtotal">₱0.00</strong></div>
    <div class="pos-cart-grand-total"><span>Total</span><strong id="orderCartTotal">₱0.00</strong></div>
    <section class="pos-payment-panel" aria-labelledby="posPaymentTitle">
      <div><h3 id="posPaymentTitle">Payment</h3><span class="pos-payment-method">Cash</span></div>
      <label for="orderAmountReceived">Amount received (₱)
        <input type="number" id="orderAmountReceived" name="amount_received" min="0" max="9999999999.99" step="0.01" inputmode="decimal" autocomplete="off" required>
      </label>
      <p class="pos-change-display">Change <strong id="orderChangeAmount">₱0.00</strong></p>
      <p class="pos-payment-error" id="orderPaymentError" role="alert" hidden></p>
    </section>
    <section class="pos-stock-summary" aria-labelledby="stockSummaryTitle">
      <h3 id="stockSummaryTitle">Ingredient availability</h3>
      <p class="form-note" id="orderSummaryEmpty">Add recipes to see combined ingredient requirements.</p>
      <div class="table-scroll" id="orderIngredientSummary"></div>
      <p class="order-summary-warning" id="orderInsufficientMessage" hidden></p>
    </section>
    <p class="pos-cart-error" id="orderCartError" role="alert" hidden></p>
    <button type="submit" class="btn pos-review-order" id="reviewOrderButton" disabled>Review Checkout</button>
    <p class="pos-cart-note">Your unsubmitted cart is saved for this browser tab. Prices come from the Admin catalog. Stock is a preview; current availability is validated again and deducted atomically at checkout.</p>
  </aside>
</form>

<div class="order-modal-backdrop" id="checkoutConfirmModal" role="dialog" aria-modal="true" aria-labelledby="checkoutConfirmTitle" aria-hidden="true">
  <section class="order-modal-card">
    <div class="order-modal-heading"><div><span class="eyebrow">FINAL CHECKOUT</span><h2 id="checkoutConfirmTitle">Confirm this sale?</h2><p>Verify the order and cash before recording the sale and deducting ingredients.</p></div><button type="button" class="icon-button" data-close-checkout aria-label="Close checkout confirmation">×</button></div>
    <div class="order-modal-content">
      <div id="checkoutSummaryLines"></div>
      <div class="checkout-confirm-total"><span>Total</span><strong id="checkoutSummaryTotal">₱0.00</strong></div>
      <dl class="checkout-payment-summary"><div><dt>Payment method</dt><dd>Cash</dd></div><div><dt>Amount received</dt><dd id="checkoutSummaryReceived">₱0.00</dd></div><div><dt>Change</dt><dd id="checkoutSummaryChange">₱0.00</dd></div></dl>
      <p class="order-summary-warning" id="checkoutStockWarning" hidden></p>
    </div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-checkout>Go Back</button><button type="button" class="btn" id="confirmCheckoutButton">Confirm Checkout</button></div>
  </section>
</div>

<?php if ($selectedOrder): ?>
<div class="order-modal-backdrop" id="selectedOrderDetailsModal" role="dialog" aria-modal="true" aria-labelledby="selectedOrderDetailsTitle" aria-hidden="true">
<section class="panel table-panel order-detail-panel order-modal-card order-selected-detail-card">
  <div class="panel-heading">
    <div><span class="eyebrow">ORDER DETAILS</span><h2 id="selectedOrderDetailsTitle">Order #<?= (int)$selectedOrder['id'] ?></h2><p>Created by <?= e($selectedOrder['created_by_name'] ?? 'Unknown') ?> · <?= e(date('M d, Y · h:i A', strtotime($selectedOrder['created_at']))) ?></p></div>
    <span class="status <?= $selectedOrder['status'] === 'confirmed' ? 'status-ok' : ($selectedOrder['status'] === 'cancelled' ? 'status-low' : 'status-warning') ?>"><?= e(ucfirst((string)$selectedOrder['status'])) ?></span>
    <button type="button" class="icon-button" data-close-selected-order-details aria-label="Close order details">×</button>
  </div>
  <div class="order-selected-detail-content">
  <div class="table-scroll"><table><thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr></thead><tbody>
    <?php foreach ($selectedOrderItems as $orderItem): ?><tr><td><?= e($orderItem['product_name_snapshot']) ?></td><td><?= e(beanstack_format_quantity($orderItem['quantity'])) ?></td><td><?= $orderItem['display_unit_price'] === null ? 'Not recorded' : '₱' . e(number_format((float)$orderItem['display_unit_price'], 2)) ?></td><td><?= $orderItem['display_line_total'] === null ? 'Not recorded' : '₱' . e(number_format((float)$orderItem['display_line_total'], 2)) ?></td></tr><?php endforeach; ?>
    <?php if (!$selectedOrderItems): ?><tr><td colspan="4" class="empty-cell">This order has no items.</td></tr><?php endif; ?>
  </tbody></table></div>
  <div class="order-payment-summary">
    <strong>Total: <?= $selectedOrderTotalForDisplay === null ? 'Not recorded' : '₱' . e(number_format((float)$selectedOrderTotalForDisplay, 2)) ?></strong>
    <?php if ($selectedOrder['payment_method'] === 'cash'): ?>
      <span>Paid in cash · Received ₱<?= e(number_format((float)$selectedOrder['amount_received'], 2)) ?> · Change ₱<?= e(number_format((float)$selectedOrder['change_amount'], 2)) ?></span>
    <?php elseif ($selectedOrder['status'] === 'draft'): ?>
      <span>Payment is collected when this order is confirmed.</span>
    <?php else: ?>
      <span>Payment information was not recorded for this historical order.</span>
    <?php endif; ?>
  </div>
  <?php if ($selectedOrderItems): ?>
  <div class="panel-heading order-detail-subheading"><div><h3><?= $selectedOrder['status'] === 'confirmed' ? 'Recorded ingredient deductions' : 'Estimated ingredient use' ?></h3><p><?= $selectedOrder['status'] === 'confirmed' ? 'Read from this order’s stock transaction records.' : 'Converted to each ingredient’s current inventory unit.' ?></p></div></div>
  <div class="table-scroll"><table><thead><tr><th>Ingredient</th><th>Required / recorded</th><th>Available now</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($estimatedDeductions as $deduction): $short=$selectedOrder['status']==='draft' && $deduction['quantity']>$deduction['available']+0.0000005; ?>
      <?php
        $stockStatus = $selectedOrder['status'] === 'confirmed' ? 'Recorded' : ($short ? 'Insufficient Stock' : ($deduction['available'] <= 0 ? 'Out of Stock' : ($deduction['available'] <= $deduction['minimum'] ? 'Low Stock' : 'Available')));
        $stockStatusClass = $selectedOrder['status'] === 'confirmed' || $stockStatus === 'Available'
            ? 'status-ok'
            : (in_array($stockStatus, ['Low Stock'], true) ? 'status-warning' : 'status-low');
      ?>
      <tr><td><?= e($deduction['name']) ?></td><td><?= e(beanstack_format_quantity($deduction['quantity'])) ?> <?= e(beanstack_display_unit($deduction['unit'])) ?></td><td><?= e(beanstack_format_quantity($deduction['available'])) ?> <?= e(beanstack_display_unit($deduction['unit'])) ?></td><td><span class="status <?= $stockStatusClass ?>"><?= e($stockStatus) ?></span></td></tr>
    <?php endforeach; ?>
    <?php if (!$estimatedDeductions): ?><tr><td colspan="4" class="empty-cell"><?= $selectedOrder['status'] === 'confirmed' ? 'No ingredient deduction transactions are recorded for this order.' : 'No valid recipe lines; confirmation is blocked.' ?></td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if ($selectedOrder['status'] === 'draft' && !$orderCalculationValid): ?><p class="order-summary-warning" role="alert">A recipe contains unavailable ingredients or incompatible units. Confirmation is blocked; review the recipe before retrying.</p><?php endif; ?>
  <?php if ($selectedOrder['status'] === 'draft' && $insufficientOrderStock): ?><p class="order-summary-warning" role="alert">This order exceeds available ingredient stock. It cannot be confirmed until the order quantity or inventory is reviewed.</p><?php endif; ?>
  <?php endif; ?>
  <?php if ($selectedOrder['status'] === 'draft'): ?>
    <div class="modal-actions order-detail-actions">
      <form method="post" data-confirm-order-form><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="confirm_order"><input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>"><input type="hidden" name="amount_received" id="confirmOrderAmountReceived"><button class="btn" type="submit" <?= $insufficientOrderStock || !$estimatedDeductions || $selectedOrderTotalForDisplay === null ? 'disabled' : '' ?>>Confirm Order</button></form>
      <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>"><button class="btn btn-outline" type="submit">Cancel draft</button></form>
    </div>
    <p class="form-note order-detail-note">Stock is validated again immediately before confirmation. Repeated confirmation will not deduct stock twice.</p>
  <?php elseif ($selectedOrder['status'] === 'confirmed'): ?>
    <div class="modal-actions order-detail-actions"><button type="button" class="btn btn-outline" id="openOrderReversal">Cancel confirmed order</button></div>
    <p class="form-note order-detail-note">Cancelling a confirmed order restores its recorded ingredient deductions and adds reversal transactions to inventory history.</p>
  <?php endif; ?>
  </div>
</section>
</div>

<?php if ($selectedOrder['status'] === 'draft'): ?>
<div class="order-modal-backdrop" id="orderConfirmModal" role="dialog" aria-modal="true" aria-labelledby="orderConfirmTitle" aria-hidden="true">
  <section class="order-modal-card">
    <div class="order-modal-heading"><div><span class="eyebrow">FINAL REVIEW</span><h2 id="orderConfirmTitle">Confirm order #<?= (int)$selectedOrder['id'] ?>?</h2><p>Ingredient stock is deducted only after you confirm.</p></div><button type="button" class="icon-button" data-close-order-confirm aria-label="Close confirmation">×</button></div>
    <div class="order-modal-content">
        <h3>Order items</h3><ul><?php foreach ($selectedOrderItems as $orderItem): ?><li><?= e($orderItem['product_name_snapshot']) ?> × <?= e(beanstack_format_quantity($orderItem['quantity'])) ?> · <?= $orderItem['display_line_total'] === null ? 'Price unavailable' : '₱' . e(number_format((float)$orderItem['display_line_total'], 2)) ?></li><?php endforeach; ?></ul>
        <p class="checkout-confirm-total"><span>Total</span><strong data-order-total="<?= $selectedOrderTotalForDisplay === null ? '' : e((string)$selectedOrderTotalForDisplay) ?>"><?= $selectedOrderTotalForDisplay === null ? 'Price unavailable' : '₱' . e(number_format((float)$selectedOrderTotalForDisplay, 2)) ?></strong></p>
        <label class="order-cash-input" for="draftOrderAmountReceived">Payment method · Cash
          <span>Amount received (₱)</span><input type="number" id="draftOrderAmountReceived" min="0" max="9999999999.99" step="0.01" inputmode="decimal" required>
        </label>
        <p class="pos-payment-error" id="draftOrderPaymentError" role="alert" hidden></p>
        <p class="form-note">The server verifies the payment and ingredient availability before committing checkout.</p>
        <h3>Required ingredients</h3><ul><?php foreach ($estimatedDeductions as $deduction): ?><li><?= e($deduction['name']) ?>: <?= e(beanstack_format_quantity($deduction['quantity'])) ?> <?= e(beanstack_display_unit($deduction['unit'])) ?> required · <?= e(beanstack_format_quantity($deduction['available'])) ?> available</li><?php endforeach; ?></ul>
      </div>
      <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-order-confirm>Go Back</button><button type="button" class="btn" id="confirmOrderNow" <?= $insufficientOrderStock || !$estimatedDeductions || $selectedOrderTotalForDisplay === null ? 'disabled' : '' ?>>Confirm Order</button></div>
  </section>
</div>
<?php endif; ?>

<?php if ($selectedOrder['status'] === 'confirmed'): ?>
<div class="order-modal-backdrop" id="orderReversalModal" role="dialog" aria-modal="true" aria-labelledby="orderReversalTitle" aria-hidden="true">
  <section class="order-modal-card">
    <div class="order-modal-heading"><div><span class="eyebrow">CONTROLLED REVERSAL</span><h2 id="orderReversalTitle">Cancel order #<?= (int)$selectedOrder['id'] ?>?</h2><p>Recorded deductions will be restored and logged as Stock In reversals. This cannot be undone.</p></div><button type="button" class="icon-button" data-close-order-reversal aria-label="Close cancellation confirmation">×</button></div>
    <div class="order-modal-content"><ul><?php foreach ($estimatedDeductions as $deduction): ?><li><?= e($deduction['name']) ?>: restore <?= e(beanstack_format_quantity($deduction['quantity'])) ?> <?= e(beanstack_display_unit($deduction['unit'])) ?></li><?php endforeach; ?></ul></div>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel_order"><input type="hidden" name="order_id" value="<?= (int)$selectedOrder['id'] ?>"><div class="modal-actions"><button type="button" class="btn btn-outline" data-close-order-reversal>Keep Order</button><button type="submit" class="btn">Cancel and Reverse Stock</button></div></form>
  </section>
</div>
<?php endif; ?>
<?php elseif ($selectedOrderId): ?>
<section class="panel"><p class="empty-cell">Order not found.</p></section>
<?php endif; ?>

<section class="panel table-panel order-history-panel orders-tab-panel" id="orderHistoryView" role="tabpanel" aria-labelledby="orderHistoryTab" aria-hidden="<?= $showOrderHistoryInitially ? 'false' : 'true' ?>" <?= $showOrderHistoryInitially ? '' : 'hidden' ?>>
  <div class="panel-heading"><div><span class="eyebrow">RECENT ACTIVITY</span><h2>Order history</h2><p>Recent orders · up to <?= count($orderHistory) ?> shown</p></div></div>
  <div class="order-history-filters" role="search" aria-label="Filter order history">
    <label class="order-history-search" for="orderHistorySearch"><span>Search</span><input type="search" id="orderHistorySearch" placeholder="Order number or recipe..." autocomplete="off"></label>
    <label><span>Status</span><select id="orderHistoryStatus"><option value="">All statuses</option><option value="confirmed">Confirmed</option><option value="draft">Draft</option><option value="cancelled">Cancelled</option></select></label>
    <label><span>Date</span><input type="date" id="orderHistoryDate" aria-label="Filter orders by date"></label>
    <label><span>Sort</span><select id="orderHistorySort"><option value="newest">Newest first</option><option value="oldest">Oldest first</option></select></label>
  </div>
  <p class="order-history-result-count" id="orderHistoryResultCount" role="status" aria-live="polite"></p>
  <div class="table-scroll order-history-scroll"><table><thead><tr><th>Order</th><th>Status</th><th>Items</th><th>Total</th><th>Created</th><th>Staff</th><th></th></tr></thead><tbody id="orderHistoryRows">
    <?php foreach ($orderHistory as $historyItem):
      $historyOrderId=(int)$historyItem['id'];
      $historyLines=$orderHistoryItems[$historyOrderId] ?? [];
      $historySearchProducts=array_map(static fn(array $line): string => (string)$line['product_name_snapshot'], $historyLines);
      $historySummary=array_slice(array_map(
          static fn(array $line): string => (string)$line['product_name_snapshot'] . ' × ' . beanstack_format_quantity($line['quantity']),
          $historyLines
      ), 0, 2);
      $historyRepeatItems = array_map(
          static fn(array $line): array => ['id' => (int)$line['product_id'], 'quantity' => (string)$line['quantity']],
          $historyLines
      );
    ?><tr data-order-history-row data-order-id="<?= $historyOrderId ?>" data-order-status="<?= e((string)$historyItem['status']) ?>" data-order-date="<?= e(date('Y-m-d', strtotime($historyItem['created_at']))) ?>" data-order-timestamp="<?= (int)strtotime($historyItem['created_at']) ?>" data-order-products="<?= e(mb_strtolower(implode(' ', $historySearchProducts))) ?>">
      <td><strong>#<?= $historyOrderId ?></strong></td>
      <td><span class="status <?= $historyItem['status'] === 'confirmed' ? 'status-ok' : ($historyItem['status'] === 'cancelled' ? 'status-low' : 'status-warning') ?>"><?= e(ucfirst((string)$historyItem['status'])) ?></span></td>
      <td><span class="order-history-item-summary"><?= $historySummary ? e(implode(', ', $historySummary)) : 'No items recorded' ?><?= count($historyLines) > 2 ? ' +' . (count($historyLines) - 2) . ' more' : '' ?></span><small><?= (int)$historyItem['item_count'] ?> item<?= (int)$historyItem['item_count'] === 1 ? '' : 's' ?></small></td>
      <td><?= $historyItem['payment_method'] === 'cash' ? '₱' . e(number_format((float)$historyItem['total'], 2)) : 'Not recorded' ?></td>
      <td><?= e(date('M d, Y · h:i A', strtotime($historyItem['created_at']))) ?></td>
      <td><?= e($historyItem['created_by_name'] ?? 'Unknown') ?></td>
      <td><div class="order-history-actions"><a class="btn btn-small" href="index.php?page=orders&amp;order_id=<?= $historyOrderId ?>" data-order-details="<?= $historyOrderId ?>"><?= $historyItem['status'] === 'draft' ? 'Review Draft' : 'View Details' ?></a><?php if (in_array($historyItem['status'], ['confirmed', 'cancelled'], true) && $historyRepeatItems): ?><button type="button" class="btn btn-small btn-outline" data-repeat-order="<?= e(json_encode($historyRepeatItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>" aria-label="Order again using items from order #<?= $historyOrderId ?>">Order again</button><?php endif; ?></div></td>
    </tr><?php endforeach; ?>
    <?php if (!$orderHistory): ?><tr><td colspan="7" class="empty-cell">No orders have been created.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="empty-state order-history-empty" id="orderHistoryEmpty" hidden>No orders match these filters.</p>
</section>

<?php foreach ($orderHistory as $historyItem): $historyOrderId=(int)$historyItem['id']; ?>
<div class="order-modal-backdrop" id="orderDetailsModal-<?= $historyOrderId ?>" role="dialog" aria-modal="true" aria-labelledby="orderDetailsTitle-<?= $historyOrderId ?>" aria-hidden="true">
  <section class="order-modal-card">
    <div class="order-modal-heading"><div><span class="eyebrow">ORDER DETAILS</span><h2 id="orderDetailsTitle-<?= $historyOrderId ?>">Order #<?= $historyOrderId ?></h2><p><?= e(ucfirst((string)$historyItem['status'])) ?> · Created <?= e(date('M d, Y · h:i A', strtotime($historyItem['created_at']))) ?> by <?= e($historyItem['created_by_name'] ?? 'Unknown') ?></p></div><button type="button" class="icon-button" data-close-order-details aria-label="Close order details">×</button></div>
    <div class="order-modal-content">
      <h3>Items</h3>
      <?php if (!empty($orderHistoryItems[$historyOrderId])): ?>
      <div class="table-scroll"><table><thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Line total</th></tr></thead><tbody>
        <?php foreach ($orderHistoryItems[$historyOrderId] as $historyLine): ?><tr><td><?= e($historyLine['product_name_snapshot']) ?></td><td><?= e(beanstack_format_quantity($historyLine['quantity'])) ?></td><td><?= $historyLine['unit_price'] === null ? 'Not recorded' : '₱' . e(number_format((float)$historyLine['unit_price'], 2)) ?></td><td><?= $historyLine['line_total'] === null ? 'Not recorded' : '₱' . e(number_format((float)$historyLine['line_total'], 2)) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><p>No line items are recorded.</p><?php endif; ?>
      <div class="order-payment-summary">
        <strong><?= $historyItem['payment_method'] === 'cash' ? 'Total: ₱' . e(number_format((float)$historyItem['total'], 2)) : 'Total: Not recorded' ?></strong>
        <?php if ($historyItem['payment_method'] === 'cash'): ?><span>Cash received ₱<?= e(number_format((float)$historyItem['amount_received'], 2)) ?> · Change ₱<?= e(number_format((float)$historyItem['change_amount'], 2)) ?></span>
        <?php else: ?><span>Payment details were not recorded for this order.</span><?php endif; ?>
      </div>
      <h3>Inventory transactions</h3>
      <?php if (!empty($orderHistoryTransactions[$historyOrderId])): ?><ul class="order-history-transactions"><?php foreach ($orderHistoryTransactions[$historyOrderId] as $historyTransaction): ?><li><?= e($historyTransaction['ingredient_name']) ?> · −<?= e(beanstack_format_quantity($historyTransaction['quantity'])) ?> <?= e(beanstack_display_unit((string)$historyTransaction['unit'])) ?> · <?= e(date('M d, Y · h:i A', strtotime($historyTransaction['created_at']))) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p>No linked stock deduction transactions are recorded.</p><?php endif; ?>
    </div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-order-details>Close</button></div>
  </section>
</div>
<?php endforeach; ?>

<div class="order-modal-backdrop" id="clearCartModal" role="dialog" aria-modal="true" aria-labelledby="clearCartTitle" aria-hidden="true">
  <section class="order-modal-card order-small-modal">
    <div class="order-modal-heading"><div><span class="eyebrow">CLEAR ORDER</span><h2 id="clearCartTitle">Clear this cart?</h2><p>All selected recipes and quantities will be removed.</p></div><button type="button" class="icon-button" data-close-clear-cart aria-label="Close clear cart confirmation">×</button></div>
    <div class="modal-actions"><button type="button" class="btn btn-outline" data-close-clear-cart>Keep Items</button><button type="button" class="btn" id="confirmClearCart">Clear Cart</button></div>
  </section>
</div>

<?php if ($showOrderSuccess): ?>
<div class="order-modal-backdrop" id="orderReceiptModal" role="dialog" aria-modal="true" aria-labelledby="orderReceiptTitle" aria-hidden="false">
  <section class="order-modal-card order-receipt-card">
    <article class="receipt-paper" aria-label="Receipt for order #<?= (int)$selectedOrder['id'] ?>">
      <header class="receipt-brand">
        <img src="assets/brand/marieta-cafe-logo.png" alt="" width="40" height="40">
        <span class="eyebrow">CAFÉ MARIETA</span>
        <h2 id="orderReceiptTitle">Payment receipt</h2>
        <p>Order #<?= (int)$selectedOrder['id'] ?></p>
      </header>
      <div class="receipt-order-meta">
        <div><span>Date</span><strong><?= e(date('M d, Y · h:i A', strtotime((string)$selectedOrder['confirmed_at']))) ?></strong></div>
        <div><span>Served by</span><strong><?= e($selectedOrder['created_by_name'] ?? 'Unknown') ?></strong></div>
      </div>
      <table class="receipt-items"><thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Amount</th></tr></thead><tbody>
      <?php foreach ($selectedOrderItems as $orderItem): ?><tr><td><?= e($orderItem['product_name_snapshot']) ?></td><td><?= e(beanstack_format_quantity($orderItem['quantity'])) ?></td><td><?= $orderItem['display_unit_price'] === null ? '—' : '₱' . e(number_format((float)$orderItem['display_unit_price'], 2)) ?></td><td><?= $orderItem['display_line_total'] === null ? '—' : '₱' . e(number_format((float)$orderItem['display_line_total'], 2)) ?></td></tr><?php endforeach; ?>
      </tbody></table>
      <div class="receipt-total-lines"><div><span>Subtotal</span><strong>₱<?= e(number_format((float)$selectedOrder['subtotal'], 2)) ?></strong></div><div class="receipt-grand-total"><span>Total</span><strong>₱<?= e(number_format((float)$selectedOrder['total'], 2)) ?></strong></div></div>
      <dl class="receipt-payment">
        <div><dt>Payment method</dt><dd><?= $selectedOrder['payment_method'] === 'cash' ? 'Cash' : 'Not recorded' ?></dd></div>
        <div><dt>Cash received</dt><dd><?= $selectedOrder['amount_received'] === null ? 'Not recorded' : '₱' . e(number_format((float)$selectedOrder['amount_received'], 2)) ?></dd></div>
        <div><dt>Change</dt><dd><?= $selectedOrder['change_amount'] === null ? 'Not recorded' : '₱' . e(number_format((float)$selectedOrder['change_amount'], 2)) ?></dd></div>
      </dl>
      <p class="receipt-thanks">Thank you for visiting Café Marieta.<br>We hope to see you again!</p>
    </article>
    <div class="modal-actions receipt-actions"><button type="button" class="btn btn-outline" data-close-order-success>Done</button><button type="button" class="btn" id="printOrderReceipt">Print Receipt</button></div>
  </section>
</div>
<?php endif; ?>





<script src="assets/js/orders.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/orders.js') ?>"></script>
