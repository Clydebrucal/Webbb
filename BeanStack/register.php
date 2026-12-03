<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/notification-center.php';
if (logged_in()) redirect('index.php');

$error = '';
$success = (string)($_SESSION['flash']['message'] ?? '');
if (isset($_SESSION['flash'])) unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $error = 'Your security token expired. Reload the page and try again.';
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $username = $email;
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) > 120) {
            $error = 'Enter a name between 1 and 120 characters.';
        } elseif (!is_valid_gmail_address($email)) {
            $error = 'Enter a valid Gmail address ending in @gmail.com.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (!hash_equals($password, $confirmPassword)) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $exists = $pdo->prepare('SELECT 1 FROM users WHERE username=? OR email=? LIMIT 1');
                $exists->execute([$username, $email]);
                if ($exists->fetchColumn()) {
                    $error = 'That Gmail address is already in use.';
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
                    );
                    $insert->execute([$fullName, $username, $email, password_hash($password, PASSWORD_DEFAULT), 'staff']);
                    $newUserId = (int)$pdo->lastInsertId();
                    try {
                        $audit = $pdo->prepare(
                            'INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (NULL, ?, ?, NOW())'
                        );
                        $audit->execute(['User Registered', 'Self-registration created a Staff account for ' . $fullName . '.']);
                    } catch (Throwable $auditException) {
                        error_log('BeanStack registration audit log write failed: ' . $auditException->getMessage());
                    }
                    beanstack_notify_roles(
                        $pdo,
                        ['admin'],
                        'account-created:' . $newUserId,
                        'account',
                        'info',
                        'New staff account',
                        $fullName . ' created a staff account.',
                        'users'
                    );
                    $_SESSION['flash'] = ['message' => 'Account created successfully. You can now sign in.', 'type' => 'success'];
                    redirect('login.php');
                }
            } catch (PDOException $exception) {
                if ((string)$exception->getCode() === '23000') {
                    $error = 'That Gmail address is already in use.';
                } else {
                    error_log('BeanStack account registration failed: ' . $exception->getMessage());
                    $error = 'Registration could not be completed. Please try again.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account | BeanStack</title>
    <link rel="icon" type="image/png" href="assets/brand/marieta-cafe-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script defer src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</head>
<body class="login-page">
<div class="login-art">
    <a class="login-brand-link" href="login.php" aria-label="BeanStack sign in">
        <img class="login-logo brand-mark" src="assets/brand/marieta-cafe-logo.png" alt="" aria-hidden="true">
    </a>
    <h1>BeanStack</h1>
    <p>Inventory Management System For Coffee Shops</p>
    <img class="coffee-art coffee-art-mark" src="assets/brand/marieta-cafe-logo.png" alt="" aria-hidden="true">
    <small>Every ingredient, accounted for.</small>
</div>
<main class="login-panel">
    <div class="login-box">
        <span class="eyebrow">CAFÉ MARIETA · INVENTORY</span>
        <h2>Create an Account</h2>
        <p class="muted">Join the inventory workspace. New registrations receive Staff access.</p>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label for="registerFullName">Full Name</label>
            <input id="registerFullName" name="full_name" maxlength="120" autocomplete="name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            <label for="registerEmail">Username</label>
            <input id="registerEmail" type="email" name="email" maxlength="254" autocomplete="username" placeholder="name@gmail.com" required value="<?= e($_POST['email'] ?? '') ?>">
            <label for="registerPassword">Password</label>
            <input id="registerPassword" type="password" name="password" minlength="8" autocomplete="new-password" required>
            <label for="registerConfirmPassword">Confirm Password</label>
            <input id="registerConfirmPassword" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
            <button class="btn btn-full" type="submit">Create Account <span>→</span></button>
        </form>
        <p class="login-foot"><a href="login.php">Already registered? Sign in</a></p>
    </div>
</main>
<?php if($error || $success): $notificationType = $error ? 'danger' : 'success'; $notificationMessage = $error ?: $success; ?>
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
