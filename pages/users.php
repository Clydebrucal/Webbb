<?php /* Renders user account management and role information. */ ?><div class="page-heading"><div><span class="eyebrow">ACCESS CONTROL</span><h1>User Management</h1><p>Review registered accounts and their assigned roles.</p></div></div>
<div class="permission-note"><strong>Role permissions</strong><span><b>Administrator:</b> manage ingredients, users, reports, and all inventory activity.</span><span><b>Staff:</b> view ingredients, record Stock Out and Waste, and view stock history and low-stock alerts.</span></div>
<section class="panel table-panel"><div class="table-scroll"><table><thead><tr><th>Name</th><th>Login email</th><th>Role</th><th>Created</th><th>Action</th></tr></thead><tbody><?php foreach ($users as $u): ?><tr><td><strong><?= e($u['full_name']) ?></strong></td><td><?= e($u['email']) ?></td><td><span class="status <?= $u['role'] === 'admin' ? 'status-admin' : 'status-ok' ?>"><?= e(ucfirst($u['role'])) ?></span></td><td><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td><td><?php if ((int)$u['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?><form method="post" class="delete-user-form" data-user-name="<?= e($u['full_name']) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="popup_mode" value="<?= (($_GET['popup'] ?? '') === '1') ? '1' : '0' ?>"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button type="submit" class="icon-button delete-icon-button" title="Delete user" aria-label="Delete <?= e($u['full_name']) ?>"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button></form><?php else: ?><span class="muted" title="You cannot delete the account you are currently using">Current user</span><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$users): ?><tr><td colspan="5" class="empty-cell">No user accounts found.</td></tr><?php endif; ?></tbody></table></div></section>
<div class="modal-backdrop" id="deleteUserConfirmModal" data-modal-managed role="dialog" aria-modal="true" aria-labelledby="deleteUserConfirmTitle" style="display:none;align-items:center;justify-content:center;position:fixed;inset:0;z-index:9999;background:rgba(20,20,20,.55);padding:20px;"><div class="modal-card" style="width:min(100%,440px);margin:auto;"><div class="modal-heading"><div><span class="eyebrow">CONFIRM DELETE</span><h2 id="deleteUserConfirmTitle">Delete user?</h2></div><button type="button" class="icon-button" id="deleteUserClose" aria-label="Close confirmation">×</button></div><p style="margin:12px 0 22px;color:var(--muted,#6b7280);">Are you sure you want to delete <strong id="deleteUserConfirmName">this user</strong>? This action cannot be undone.</p><div class="modal-actions" style="display:flex;justify-content:flex-end;gap:10px;"><button type="button" class="btn btn-outline" id="cancelUserDelete">Cancel</button><button type="button" class="btn" id="confirmUserDelete" style="background:#dc2626;border-color:#dc2626;">Delete user</button></div></div></div>
<script>
(function() {
  var modal = document.getElementById('deleteUserConfirmModal');
  if (!modal) return;
  var pendingForm = null;
  var nameLabel = document.getElementById('deleteUserConfirmName');
  var confirmButton = document.getElementById('confirmUserDelete');
  var cancelButton = document.getElementById('cancelUserDelete');
  var closeButton = document.getElementById('deleteUserClose');
  if (!confirmButton || !cancelButton || !closeButton || !nameLabel) return;

  function closeModal() {
    window.beanStackDialog.close(modal);
    pendingForm = null;
  }

  document.querySelectorAll('.delete-user-form').forEach(function(form) {
    form.addEventListener('submit', function(event) {
      event.preventDefault();
      pendingForm = form;
      nameLabel.textContent = form.dataset.userName || 'this user';
      window.beanStackDialog.open(modal);
      cancelButton.focus();
    });
  });
  confirmButton.addEventListener('click', function() {
    if (!pendingForm) return;
    var formToSubmit = pendingForm;
    pendingForm = null;
    confirmButton.disabled = true;
    confirmButton.textContent = 'Deleting…';
    HTMLFormElement.prototype.submit.call(formToSubmit);
  });
  cancelButton.addEventListener('click', closeModal);
  closeButton.addEventListener('click', closeModal);
  modal.addEventListener('click', function(event) {
    if (event.target === modal) closeModal();
  });
  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });
})();
</script>
