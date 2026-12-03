<?php /* Renders the application shell and primary navigation sidebar. */ ?><body class="<?= trim(((($_GET['popup'] ?? '') === '1' && in_array($page, ['users','settings'], true)) ? 'popup-mode ' : '') . (($page === 'dashboard' && is_admin()) ? 'admin-dashboard' : '')) ?>">
<div class="app-shell">
<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php" aria-label="BeanStack dashboard">
    <img class="brand-mark" src="assets/brand/marieta-cafe-logo.png" alt="" aria-hidden="true">
    <strong>BeanStack</strong><small>Inventory Management System</small>
  </a>
  <div class="side-label">WORKSPACE</div>
  <nav class="nav-links">
    <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="index.php" aria-label="Dashboard" title="Dashboard" <?= $page === 'dashboard' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="layout-dashboard"></i></span><span class="nav-label">Dashboard</span></a>
    <a class="<?= $page === 'ingredients' ? 'active' : '' ?>" href="index.php?page=ingredients" aria-label="Ingredients" title="Ingredients" <?= $page === 'ingredients' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="package"></i></span><span class="nav-label">Ingredients</span></a>
    <a class="<?= $page === 'recipes' ? 'active' : '' ?>" href="index.php?page=recipes" aria-label="Recipes" title="Recipes" <?= $page === 'recipes' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="book-open"></i></span><span class="nav-label">Recipes</span></a>
    <?php if (is_staff()): ?><a class="<?= $page === 'orders' ? 'active' : '' ?>" href="index.php?page=orders" aria-label="Orders" title="Orders" <?= $page === 'orders' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="clipboard-list"></i></span><span class="nav-label">Orders</span></a><?php endif; ?>
    <?php if (is_staff() || is_admin()): ?><a class="<?= $page === 'sales' ? 'active' : '' ?>" href="index.php?page=sales" aria-label="Sales" title="Sales" <?= $page === 'sales' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="shopping-bag"></i></span><span class="nav-label">Sales</span></a><?php endif; ?>
    <a class="<?= $page === 'reports' ? 'active' : '' ?>" href="index.php?page=reports" aria-label="Reports" title="Reports" <?= $page === 'reports' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="chart-column"></i></span><span class="nav-label">Reports</span></a>
    <?php if (is_admin()): ?><a class="<?= $page === 'audit_logs' ? 'active' : '' ?>" href="index.php?page=audit_logs" aria-label="Audit Logs" title="Audit Logs" <?= $page === 'audit_logs' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><i data-lucide="scroll-text"></i></span><span class="nav-label">Audit&nbsp;Logs</span></a><?php endif; ?>
  </nav>
  <div class="sidebar-bottom"><div class="leaf-decoration" aria-hidden="true"><i data-lucide="coffee"></i></div></div>
</aside>
