<?php /* Renders the shared document head and page-level metadata. */ ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | BeanStack</title>
<script>(function(){var theme='light';try{var saved=localStorage.getItem('beanstack-theme');if(saved==='dark'||saved==='light')theme=saved;}catch(error){console.warn('Theme preference could not be loaded.',error);}document.documentElement.dataset.theme=theme;}());</script>
<link rel="icon" type="image/png" href="assets/brand/marieta-cafe-logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200..800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<script defer src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js" onerror="var fallback=document.createElement('script');fallback.src='https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';document.head.appendChild(fallback);"></script>
<script defer src="assets/js/filter-motion.js?v=<?= (int)filemtime(__DIR__ . '/../../assets/js/filter-motion.js') ?>"></script>
<script defer src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
<script defer src="assets/js/dropdowns.js?v=<?= (int)filemtime(__DIR__ . '/../../assets/js/dropdowns.js') ?>"></script>
<?php if (in_array($page, ['reports', 'sales', 'audit_logs'], true)): ?>
<script defer src="assets/js/date-range.js?v=<?= (int)filemtime(__DIR__ . '/../../assets/js/date-range.js') ?>"></script>
<?php endif; ?>
<link rel="stylesheet" href="assets/css/app-shell.css?v=<?= (int)filemtime(__DIR__ . '/../../assets/css/app-shell.css') ?>">
<?php
$pageStyles = [
    'ingredients' => 'ingredients.css',
    'orders' => 'orders.css',
    'sales' => 'sales.css',
    'recipes' => is_admin() ? 'recipes-admin.css' : 'recipes-staff.css',
    'reports' => 'reports.css',
    'audit_logs' => 'audit-logs.css',
];
if (isset($pageStyles[$page])):
    $pageStylePath = __DIR__ . '/../../assets/css/' . $pageStyles[$page];
    ?>
<link rel="stylesheet" href="assets/css/<?= e($pageStyles[$page]) ?>?v=<?= (int)filemtime($pageStylePath) ?>">
<?php endif; ?>
<link rel="stylesheet" href="assets/css/dropdowns.css?v=<?= (int)filemtime(__DIR__ . '/../../assets/css/dropdowns.css') ?>">
<?php if (in_array($page, ['reports', 'sales', 'audit_logs'], true)):
    $dateRangeStylePath = __DIR__ . '/../../assets/css/date-range.css';
    ?>
<link rel="stylesheet" href="assets/css/date-range.css?v=<?= (int)filemtime($dateRangeStylePath) ?>">
<?php endif; ?>
<link rel="stylesheet" href="assets/css/theme.css?v=<?= (int)filemtime(__DIR__ . '/../../assets/css/theme.css') ?>">
</head>
