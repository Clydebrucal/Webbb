<?php

/* Adds per-user read and deletion state to handover messages. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $columns = [];
    foreach (['sender_deleted', 'recipient_deleted'] as $column) {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
        );
        $check->execute(['shift_handover_notes', $column]);
        $columns[$column] = (int)$check->fetchColumn() > 0;
    }

    if (!$columns['sender_deleted']) {
        $pdo->exec(
            'ALTER TABLE shift_handover_notes
             ADD COLUMN sender_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read'
        );
    }
    if (!$columns['recipient_deleted']) {
        $pdo->exec(
            'ALTER TABLE shift_handover_notes
             ADD COLUMN recipient_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER sender_deleted'
        );
    }

    fwrite(STDOUT, "Migration complete: per-user message deletion is ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
