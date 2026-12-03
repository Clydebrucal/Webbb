<?php

/* Removes the daily inventory checks table. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $tableCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $tableCheck->execute(['daily_inventory_checks']);
    if ((int)$tableCheck->fetchColumn() > 0) {
        $pdo->exec('DROP TABLE daily_inventory_checks');
        fwrite(STDOUT, "Migration complete: daily_inventory_checks and its history were removed.\n");
    } else {
        fwrite(STDOUT, "No migration needed: daily_inventory_checks does not exist.\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
