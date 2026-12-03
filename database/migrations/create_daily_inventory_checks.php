<?php

/* Creates storage for daily inventory checks. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS daily_inventory_checks (
            id INT NOT NULL AUTO_INCREMENT,
            check_date DATE NOT NULL,
            check_stage ENUM('opening','mid_shift','closing') NOT NULL,
            status ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress',
            started_by INT NOT NULL,
            started_by_name VARCHAR(120) NOT NULL,
            started_at DATETIME NOT NULL,
            completed_by INT DEFAULT NULL,
            completed_by_name VARCHAR(120) DEFAULT NULL,
            completed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY unique_daily_check_stage (check_date, check_stage),
            KEY daily_check_started_by (started_by),
            KEY daily_check_completed_by (completed_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    fwrite(STDOUT, "Migration complete: daily_inventory_checks is ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
