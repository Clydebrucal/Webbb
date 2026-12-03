<?php

/* Adds read-state tracking to shift handover notes. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $table = $pdo->query("SHOW TABLES LIKE 'shift_handover_notes'")->fetchColumn();
    if ($table === false) {
        throw new RuntimeException('The shift_handover_notes table does not exist.');
    }

    $column = $pdo->query("SHOW COLUMNS FROM shift_handover_notes LIKE 'is_read'")->fetch(PDO::FETCH_ASSOC);
    if ($column) {
        fwrite(STDOUT, "No migration needed: shift_handover_notes.is_read already exists.\n");
        exit(0);
    }

    $pdo->exec('ALTER TABLE shift_handover_notes ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0');
    fwrite(STDOUT, "Migration complete: added shift_handover_notes.is_read.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
