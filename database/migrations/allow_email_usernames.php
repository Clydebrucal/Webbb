<?php

/* Widens usernames so user accounts can use email addresses. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $column = $pdo->query(
        "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='username'"
    )->fetchColumn();

    if ($column === false) {
        throw new RuntimeException('Expected users.username to exist.');
    }

    if ((int)$column < 254) {
        $pdo->exec('ALTER TABLE users MODIFY username VARCHAR(254) NOT NULL');
    }

    fwrite(STDOUT, "Migration complete: usernames can hold full Gmail addresses.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
