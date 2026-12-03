<?php /* Renders account preferences and password settings. */ ?>
<div class="page-heading">
  <div>
    <span class="eyebrow">ACCOUNT PREFERENCES</span>
    <h1>Settings</h1>
    <p>Manage your sign-in credentials and account details.</p>
  </div>
</div>
<div class="settings-grid">
  <section class="panel settings-profile">
    <div class="large-avatar"><?= e(strtoupper(substr($_SESSION['full_name'], 0, 1))) ?></div>
    <h2><?= e($_SESSION['full_name']) ?></h2>
    <p><?= e($_SESSION['username']) ?></p>
    <span class="status <?= is_admin() ? 'status-admin' : 'status-ok' ?>"><?= e(ucfirst($_SESSION['role'])) ?></span>
    <hr>
    <p class="muted">BeanStack · Café Marieta Inventory System</p>
  </section>
  <section class="panel">
    <div class="panel-heading">
      <div>
        <h2>Change password</h2>
        <p>Use at least 8 characters.</p>
      </div>
    </div>
    <form method="post" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="popup_mode" value="<?= (($_GET['popup'] ?? '') === '1') ? '1' : '0' ?>">
      <input type="hidden" name="action" value="change_password">
      <label>Current password</label>
      <input type="password" name="current_password" required>
      <label>New password</label>
      <input type="password" name="new_password" minlength="8" required>
      <button class="btn">Update password</button>
    </form>
  </section>
</div>
