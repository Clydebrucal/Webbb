<?php /* Renders flash messages and transaction-success notifications. */ $flashMessage = $flashMessage ?? ($_SESSION['flash'] ?? null);
unset($_SESSION['flash']); ?>
<?php if ($flashMessage): ?>
<?php $notificationType = in_array(($flashMessage['type'] ?? ''), ['success','danger','warning','info'], true) ? $flashMessage['type'] : 'info'; ?>
<div class="transaction-success-backdrop open" id="transactionSuccessPopup" data-notification-type="<?= e($notificationType) ?>" role="alertdialog" aria-modal="true" aria-labelledby="transactionSuccessTitle" aria-describedby="transactionSuccessDescription"><section class="transaction-success-card"><div class="transaction-success-icon" aria-hidden="true"><?= $notificationType === 'success' ? '✓' : ($notificationType === 'warning' ? '!' : ($notificationType === 'danger' ? '×' : 'i')) ?></div><h2 id="transactionSuccessTitle"><?= e($flashMessage['message'] ?? 'Your request could not be completed.') ?></h2><p id="transactionSuccessDescription"><?= $notificationType === 'success' ? 'The server confirmed that your changes were saved.' : 'Please review the message and try again if needed.' ?></p><button type="button" class="btn" id="closeTransactionSuccess" aria-label="Close notification">Okay</button></section></div>
<script>(function(){var popup=document.getElementById('transactionSuccessPopup');var close=document.getElementById('closeTransactionSuccess');function dismiss(){if(popup)window.beanStackDialog.close(popup)}if(close){close.focus();close.addEventListener('click',dismiss)}if(popup)popup.addEventListener('click',function(e){if(e.target===popup)dismiss()});})();</script>
<?php endif; ?>

<div class="modal-backdrop notification-modal-backdrop" id="notificationsModal" role="dialog" aria-modal="true" aria-labelledby="notificationsModalTitle" aria-hidden="true" style="display:none">
  <section class="notification-modal-card">
    <header class="notification-modal-header">
      <div><span class="eyebrow">BEANSTACK UPDATES</span><h2 id="notificationsModalTitle">Notifications</h2><p><?= $notificationUnreadCount ? number_format($notificationUnreadCount) . ' unread' : 'You’re all caught up.' ?></p></div>
      <?php if ($notificationUnreadCount > 0): ?><form method="post" action="index.php?page=<?= e($page) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="mark_all_notifications_read"><button type="submit" class="notification-mark-all">Mark all read</button></form><?php endif; ?>
      <button type="button" class="icon-button" data-notifications-close aria-label="Close notifications">×</button>
    </header>
    <div class="notification-list" aria-live="polite">
      <?php if (!$notificationItems): ?><div class="empty-state compact-empty">No notifications yet.</div><?php else: ?>
      <?php foreach ($notificationItems as $notification): $notificationSeverity = in_array($notification['severity'], ['info','success','warning','critical'], true) ? $notification['severity'] : 'info'; ?>
      <article class="notification-item <?= (int)$notification['is_read'] === 1 ? 'is-read' : 'is-unread' ?>">
        <div class="notification-item-meta"><span class="notification-category"><?= e(ucfirst((string)$notification['category'])) ?></span><span class="notification-severity notification-severity-<?= e($notificationSeverity) ?>"><?= e(ucfirst($notificationSeverity)) ?></span><time><?= e((new DateTimeImmutable($notification['created_at'], new DateTimeZone('Asia/Manila')))->format('M d · h:i A')) ?></time></div>
        <h3><?= e($notification['title']) ?></h3>
        <p><?= e($notification['body']) ?></p>
        <form method="post" action="index.php?page=<?= e($page) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="mark_notification_read"><input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>"><button type="submit" class="notification-open-link">Open</button></form>
      </article>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <footer class="notification-modal-footer"><a class="btn btn-outline btn-small" href="index.php?page=ingredients">Go to Ingredients</a><button type="button" class="btn btn-outline btn-small" data-notifications-close>Close</button></footer>
  </section>
</div>
