<?php

/* Removes the shift handover notes table. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $tableExists = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='shift_handover_notes'"
    )->fetchColumn();
    if ((int)$tableExists === 0) {
        fwrite(STDOUT, "No migration needed: shift_handover_notes is already absent.\n");
        exit(0);
    }

    $noteCount = (int)$pdo->query('SELECT COUNT(*) FROM shift_handover_notes')->fetchColumn();
    $pdo->exec('DROP TABLE shift_handover_notes');
    fwrite(STDOUT, "Removed shift_handover_notes and permanently deleted {$noteCount} stored note(s).\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
