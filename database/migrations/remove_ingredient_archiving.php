<?php

/* Restores archived ingredients and removes their archive metadata. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $tableCheck = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $tableCheck->execute(['ingredients']);
    if ($tableCheck->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException('Expected ingredients to exist and use InnoDB.');
    }

    $columnCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $columnCheck->execute(['ingredients', 'archived_at']);
    $existingColumn = $columnCheck->fetch(PDO::FETCH_NUM);
    if ($existingColumn === false) {
        fwrite(STDOUT, "No migration needed: ingredients.archived_at does not exist.\n");
        exit(0);
    }
    if ($existingColumn[0] !== 'datetime' || $existingColumn[1] !== 'YES') {
        throw new RuntimeException('ingredients.archived_at has an unexpected definition; inspect the schema.');
    }

    $pdo->exec('UPDATE ingredients SET archived_at=NULL WHERE archived_at IS NOT NULL');

    $indexCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?'
    );
    $indexCheck->execute(['ingredients', 'idx_ingredients_archived_at']);
    if ((int)$indexCheck->fetchColumn() > 0) {
        $pdo->exec('ALTER TABLE ingredients DROP INDEX idx_ingredients_archived_at');
    }

    $pdo->exec('ALTER TABLE ingredients DROP COLUMN archived_at');
    fwrite(STDOUT, "Migration complete: archived ingredients were restored and archive tracking was removed.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
