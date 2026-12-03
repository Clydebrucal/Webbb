<?php

/* Creates the per-user notification table and its constraints. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $usersCheck = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $usersCheck->execute(['users']);
    if ($usersCheck->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException('Expected users to exist and use InnoDB.');
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT NOT NULL AUTO_INCREMENT,
            recipient_user_id INT NOT NULL,
            event_key VARCHAR(190) NOT NULL,
            category VARCHAR(32) NOT NULL,
            severity ENUM('info','success','warning','critical') NOT NULL DEFAULT 'info',
            title VARCHAR(180) NOT NULL,
            body TEXT NOT NULL,
            target_page VARCHAR(32) NOT NULL DEFAULT 'dashboard',
            target_id INT DEFAULT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_notification_recipient_event (recipient_user_id,event_key),
            KEY idx_notification_inbox (recipient_user_id,is_active,is_read,created_at),
            CONSTRAINT fk_notification_recipient
                FOREIGN KEY (recipient_user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    fwrite(STDOUT, "Migration complete: notifications are ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
