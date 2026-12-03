<?php
/* Processes sign-in requests and renders the login page. */
require_once __DIR__ . '/config/config.php';
if (logged_in()) {
    redirect('index.php');
}
$error = '';
$success = (string)($_SESSION['flash']['message'] ?? '');
if (isset($_SESSION['flash'])) {
    unset($_SESSION['flash']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'Invalid or missing security token. Reload the page and try again.';
    } else {
        $emailValue = $_POST['email'] ?? '';
        $email = is_string($emailValue) ? strtolower(trim($emailValue)) : '';
        $passwordValue = $_POST['password'] ?? '';
        $password = is_string($passwordValue) ? $passwordValue : '';
        if (!is_valid_gmail_address($email)) {
            $error = 'Enter a valid Gmail address ending in @gmail.com.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                redirect('index.php');
            }
            $error = 'Incorrect Gmail address or password.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | BeanStack</title>
    <link rel="icon" type="image/png" href="assets/brand/marieta-cafe-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/login.css?v=<?= (int)filemtime(__DIR__ . '/assets/css/login.css') ?>">
    <script defer src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
    <script defer src="assets/js/login.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/login.js') ?>"></script>
</head>
<body class="login-page">
<div class="login-art">
    <div class="login-art-content">
        <a class="login-brand-link" href="login.php" aria-label="BeanStack sign in">
            <img class="login-logo brand-mark" src="assets/brand/marieta-cafe-logo.png" alt="" aria-hidden="true">
            <span>BeanStack</span>
        </a>
        <div class="login-welcome">
            <span class="login-art-eyebrow"><span aria-hidden="true"></span> CAFÉ MARIETA · INVENTORY</span>
            <h1>A smoother way<br>to run your <em>café.</em></h1>
            <p>Keep every ingredient, stock movement, and recipe in one thoughtful workspace.</p>
        </div>
        <div class="login-highlights" aria-label="BeanStack features">
            <div class="login-highlight">
                <span class="login-highlight-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M5 7.5h14M5 12h14M5 16.5h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="18" cy="16.5" r="2" stroke="currentColor" stroke-width="1.7"/></svg>
                </span>
                <span><strong>Know what’s in stock</strong><small>Ingredients and supplies, clearly organized</small></span>
            </div>
            <div class="login-highlight">
                <span class="login-highlight-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M4.5 18V12m5 6V7m5 11v-4m5 4V5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M3 20.5h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </span>
                <span><strong>Follow every movement</strong><small>A reliable history of your stock</small></span>
            </div>
            <div class="login-highlight">
                <span class="login-highlight-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M7 4.75h10a2 2 0 0 1 2 2v13l-2.7-1.6-2.3 1.6-2.3-1.6-2.3 1.6-2.4-1.6L5 19.75v-13a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M8.5 9h7m-7 3.5h7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </span>
                <span><strong>Bring recipes together</strong><small>Connect your menu to your inventory</small></span>
            </div>
        </div>
        <div class="login-art-footer"><span class="login-live-dot" aria-hidden="true"></span> Made for the people behind the counter</div>
    </div>
</div>
<main class="login-panel">
    <section class="login-box" aria-labelledby="loginTitle">
        <div class="login-mobile-brand">
            <img src="assets/brand/marieta-cafe-logo.png" alt="" aria-hidden="true">
            <span>BeanStack</span>
        </div>
        <div class="login-form-kicker"><span aria-hidden="true"></span> YOUR WORKSPACE</div>
        <h2 id="loginTitle">Welcome back</h2>
        <p class="login-intro">Sign in to pick up where your café left off.</p>
        <form method="post" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="login-field">
                <label for="loginEmail">Username</label>
                <div class="login-input-wrap">
                    <svg class="login-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.25" stroke="currentColor" stroke-width="1.6"/><path d="M5.5 19c.6-3.1 2.8-4.75 6.5-4.75s5.9 1.65 6.5 4.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    <input id="loginEmail" type="email" name="email" autocomplete="email" placeholder="name@gmail.com" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
                </div>
            </div>
            <div class="login-field">
                <label for="loginPassword">Password</label>
                <div class="login-input-wrap">
                    <svg class="login-input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5.25" y="10" width="13.5" height="10" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7.25a4 4 0 1 1 8 0V10m-4 4v2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    <input id="loginPassword" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                    <button class="login-input-action login-password-toggle" type="button" id="toggleLoginPassword" aria-label="Show password" aria-pressed="false" aria-controls="loginPassword">
                        <svg class="login-eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.75 12s3.2-5.25 9.25-5.25S21.25 12 21.25 12s-3.2 5.25-9.25 5.25S2.75 12 2.75 12Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6"/></svg>
                        <svg class="login-eye-closed" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 3l18 18M10.6 6.95A9.9 9.9 0 0 1 12 6.85c6.05 0 9.25 5.15 9.25 5.15a15 15 0 0 1-2.55 2.9M6.2 7.45C3.9 9.05 2.75 12 2.75 12s3.2 5.15 9.25 5.15c1.05 0 2-.15 2.85-.45" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        <span class="login-password-toggle-label">Show</span>
                    </button>
                </div>
                <small class="login-caps-warning" id="loginCapsWarning" role="status" hidden><span aria-hidden="true">⇧</span> Caps Lock is on</small>
            </div>
            <button class="btn btn-full login-submit" type="submit" id="loginSubmit"><span class="login-submit-label">Sign in</span><span class="login-submit-arrow" aria-hidden="true">→</span></button>
        </form>
        <div class="login-form-divider"><span>New to BeanStack?</span></div>
        <a class="login-register-link" href="register.php">Create an account <span aria-hidden="true">↗</span></a>
        <p class="login-foot">A calmer way to keep your café stocked.</p>
    </section>
</main>
<?php if ($error || $success): $notificationType = $error ? 'danger' : 'success';
    $notificationMessage = $error ?: $success; ?>
<div class="transaction-success-backdrop auth-feedback-backdrop open" id="authFeedback" data-notification-type="<?= e($notificationType) ?>" role="<?= $error ? 'alertdialog' : 'status' ?>" aria-modal="<?= $error ? 'true' : 'false' ?>" aria-labelledby="authFeedbackTitle">
    <section class="transaction-success-card" role="document">
        <div class="transaction-success-icon" aria-hidden="true"><?= $error ? '×' : '✓' ?></div>
        <h2 id="authFeedbackTitle"><?= e($notificationMessage) ?></h2>
        <button type="button" class="btn" id="closeAuthFeedback">Okay</button>
    </section>
</div>
<script>
(function() {
    var feedback = document.getElementById('authFeedback');
    var closeButton = document.getElementById('closeAuthFeedback');
    function dismiss() {
        if (feedback) window.beanStackDialog.close(feedback);
    }
    if (closeButton) {
        closeButton.addEventListener('click', dismiss);
    }
    if (feedback) feedback.addEventListener('click', function(event) {
        if (event.target === feedback) dismiss();
    });
    document.addEventListener('DOMContentLoaded', function() {
        window.beanStackDialog.syncScrollLock();
        if (closeButton) closeButton.focus();
    });
})();
</script>
<?php endif; ?>
</body>
</html>