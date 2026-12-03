<?php
/* Front controller that renders the selected BeanStack application page. */
require_once __DIR__ . '/actions.php';
$pageTitle = $titles[$page] ?? 'Dashboard';
$titles[$page] = $pageTitle;
$_SESSION['full_name'] = (string)($_SESSION['full_name'] ?? 'User');
$_SESSION['username'] = (string)($_SESSION['username'] ?? '');
$_SESSION['role'] = (string)($_SESSION['role'] ?? 'staff');

require __DIR__ . '/includes/layout/head.php';
require __DIR__ . '/includes/layout/sidebar.php';
require __DIR__ . '/includes/layout/topbar.php';
require __DIR__ . '/includes/layout/notifications-and-messages.php';

$pageComponent = __DIR__ . '/pages/' . $page . '.php';
if (is_file($pageComponent)) {
    require $pageComponent;
}

require __DIR__ . '/includes/layout/shared-modals-and-footer.php';
require __DIR__ . '/includes/layout/scripts.php';
?>
</body></html>
