<?php

/* Validates logout requests and ends the current session. */
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Logout must be submitted using the security form.');
}
if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid or missing security token. Reload the page and try again.');
}
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
