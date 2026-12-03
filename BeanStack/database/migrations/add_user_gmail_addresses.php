<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $emailMapJson = getenv('BEANSTACK_EMAIL_MAP');
    $emailMap = is_string($emailMapJson) ? json_decode($emailMapJson, true) : null;
    if (!is_array($emailMap)) {
        throw new RuntimeException('Set BEANSTACK_EMAIL_MAP to a JSON object mapping usernames to Gmail addresses.');
    }

    $columnCheck = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email'"
    );
    if ((int)$columnCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email VARCHAR(254) NULL AFTER username');
    }

    $pdo->beginTransaction();
    $findUser = $pdo->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
    $updateEmail = $pdo->prepare('UPDATE users SET email=? WHERE id=?');
    foreach ($emailMap as $username => $email) {
        if (!is_string($username) || trim($username) === '' || !is_string($email)) {
            throw new RuntimeException('Each email-map entry must contain a username and Gmail address.');
        }
        $email = strtolower(trim($email));
        if (!is_valid_gmail_address($email)) {
            throw new RuntimeException('Every mapped account must have a valid @gmail.com address.');
        }
        $findUser->execute([trim($username)]);
        $userId = $findUser->fetchColumn();
        if ($userId === false) {
            throw new RuntimeException('No account was found for username: ' . trim($username));
        }
        $updateEmail->execute([$email, (int)$userId]);
    }

    $missingEmails = [];
    foreach ($pdo->query('SELECT username,email FROM users ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $user) {
        if (!is_string($user['email']) || !is_valid_gmail_address($user['email'])) {
            $missingEmails[] = (string)$user['username'];
        }
    }
    if ($missingEmails) {
        throw new RuntimeException(
            'Provide a Gmail address for every account before continuing. Missing: ' . implode(', ', $missingEmails)
        );
    }

    $duplicateEmail = $pdo->query(
        'SELECT email FROM users GROUP BY email HAVING COUNT(*) > 1 LIMIT 1'
    )->fetchColumn();
    if ($duplicateEmail !== false) {
        throw new RuntimeException('Each account must have a different Gmail address.');
    }
    $pdo->commit();

    $uniqueIndex = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'
           AND INDEX_NAME='uq_users_email'"
    );
    if ((int)$uniqueIndex->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_email (email)');
    }
    $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(254) NOT NULL');

    fwrite(STDOUT, "Migration complete: every account now has a unique Gmail login address.\n");
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
