<?php

/* Adds the ingredient archive timestamp and its lookup index. */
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
        $pdo->exec('ALTER TABLE ingredients ADD COLUMN archived_at DATETIME DEFAULT NULL AFTER created_at');
    } elseif ($existingColumn[0] !== 'datetime' || $existingColumn[1] !== 'YES') {
        throw new RuntimeException('ingredients.archived_at exists with an unexpected definition; inspect the schema.');
    }

    $indexCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?'
    );
    $indexCheck->execute(['ingredients', 'idx_ingredients_archived_at']);
    if ((int)$indexCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE ingredients ADD INDEX idx_ingredients_archived_at (archived_at)');
    }

    fwrite(STDOUT, "Migration complete: ingredient archiving is ready; existing ingredients remain active.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
