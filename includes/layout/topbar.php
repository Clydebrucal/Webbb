<?php
/* Renders the shared application header and account controls. */
$topbarName = (string)($_SESSION['full_name'] ?? 'User');
$topbarDisplayName = strcasecmp(trim($topbarName), 'BeanStack Administrator') === 0
    ? 'BeanStack Admin'
    : $topbarName;
$topbarRole = is_admin() ? 'Administrator' : (is_staff() ? 'Staff member' : 'Account');
?>
<main class="main-area">
<header class="topbar">
  <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open navigation" title="Open navigation" aria-expanded="false" aria-controls="sidebar"><i data-lucide="panel-left" aria-hidden="true"></i></button>
  <div class="breadcrumbs">Café Marieta <span>/</span> <?= e($titles[$page]) ?> <span class="topbar-greeting">· Good <?= e(ucfirst($beanStackGreeting)) ?>, <?= e($topbarDisplayName) ?>.</span></div>
  <div class="topbar-user-group">
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode"><i data-lucide="moon" aria-hidden="true"></i></button>
    <button type="button" class="topbar-alert-button notifications-button" data-notifications-open title="Notifications" aria-label="Open notifications<?= $notificationUnreadCount > 0 ? ', ' . $notificationUnreadCount . ' unread' : '' ?>" aria-haspopup="dialog" aria-controls="notificationsModal" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
      <?php if ($notificationUnreadCount > 0): ?><span class="topbar-alert-badge"><?= $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount ?></span><?php endif; ?>
    </button>
    <div class="top-user-menu" id="topUserMenu">
      <button type="button" class="top-user-trigger" id="topUserMenuToggle" aria-expanded="false" aria-controls="topUserDropdown" aria-haspopup="true" aria-label="Account menu for <?= e($topbarDisplayName) ?>">
        <span class="top-user-avatar" aria-hidden="true"><i data-lucide="user-round"></i></span>
        <span class="top-user-copy"><strong><?= e($topbarDisplayName) ?></strong><small><?= e($topbarRole) ?></small></span>
        <i class="top-user-chevron" data-lucide="chevron-down" aria-hidden="true"></i>
      </button>
      <nav class="top-user-dropdown" id="topUserDropdown" aria-label="Account menu">
        <div class="top-user-dropdown-profile">
          <span class="top-user-avatar top-user-avatar-large" aria-hidden="true"><i data-lucide="user-round"></i></span>
          <div class="top-user-dropdown-identity"><small>Signed in as</small><strong><?= e($topbarDisplayName) ?></strong></div>
          <span class="top-user-role"><?= e($topbarRole) ?></span>
        </div>
        <div class="dropdown-divider" role="separator"></div>
        <?php if (is_admin()): ?><button type="button" class="account-modal-link" data-account-page="users"><i data-lucide="users" aria-hidden="true"></i><span>User management</span></button><?php endif; ?>
        <button type="button" class="account-modal-link" data-account-page="settings"><i data-lucide="settings-2" aria-hidden="true"></i><span>Account settings</span></button>
        <div class="dropdown-divider" role="separator"></div>
        <button type="button" class="dropdown-logout" data-logout-confirm><i data-lucide="log-out" aria-hidden="true"></i><span>Logout</span></button>
      </nav>
    </div>
  </div>
</header>
<div class="page-content <?= $page === 'dashboard' && is_admin() ? 'admin-dashboard-content' : '' ?>">
