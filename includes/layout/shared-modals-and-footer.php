<?php /* Renders shared account and logout dialogs and the application footer. */ ?>
<div
  class="account-page-modal"
  id="accountPageModal"
  role="dialog"
  aria-modal="true"
  aria-labelledby="accountPageModalTitle"
  aria-hidden="true"
>
  <section class="account-page-modal-card">
    <header class="account-page-modal-header">
      <strong id="accountPageModalTitle">Account</strong>
      <button
        type="button"
        class="account-page-modal-close"
        id="accountPageModalClose"
        aria-label="Close account window"
      >
        ×
      </button>
    </header>
    <iframe id="accountPageModalFrame" title="Account settings" src="about:blank"></iframe>
  </section>
</div>
<div
  class="logout-confirm-backdrop"
  id="logoutConfirmModal"
  role="dialog"
  aria-modal="true"
  aria-labelledby="logoutConfirmTitle"
  aria-describedby="logoutConfirmDescription"
>
  <div class="logout-confirm-card">
    <div class="logout-confirm-icon" aria-hidden="true">↪</div>
    <h2 id="logoutConfirmTitle">Log out of BeanStack?</h2>
    <p id="logoutConfirmDescription">
      Are you sure you want to log out? Make sure you have finished your current work.
    </p>
    <div class="logout-confirm-actions">
      <button type="button" class="btn btn-outline" id="cancelLogout">Stay logged in</button>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button
          class="btn"
          id="confirmLogout"
          type="submit"
          style="background:#b42318;border-color:#b42318;color:#fff;text-decoration:none;display:inline-flex;align-items:center;justify-content:center"
        >
          Yes, log out
        </button>
      </form>
    </div>
  </div>
</div>
<footer class="footer">
  <span>© <?= date('Y') ?> BeanStack · Café Marieta</span>
  <span>Inventory made clearer, one cup at a time.</span>
</footer>
</div>
</main>
</div>