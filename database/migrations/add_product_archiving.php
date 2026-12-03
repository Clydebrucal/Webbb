<?php

/* Adds soft-delete metadata and an index for archived products. */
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
    $tableCheck->execute(['products']);
    if ($tableCheck->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException('Expected products to exist and use InnoDB.');
    }

    $columnCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $columnCheck->execute(['products', 'deleted_at']);
    $existingColumn = $columnCheck->fetch(PDO::FETCH_NUM);
    if ($existingColumn === false) {
        $pdo->exec('ALTER TABLE products ADD COLUMN deleted_at DATETIME DEFAULT NULL AFTER created_at');
    } elseif ($existingColumn[0] !== 'datetime' || $existingColumn[1] !== 'YES') {
        throw new RuntimeException('products.deleted_at exists with an unexpected definition; inspect the schema.');
    }

    $indexCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?'
    );
    $indexCheck->execute(['products', 'idx_products_deleted_at']);
    if ((int)$indexCheck->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE products ADD INDEX idx_products_deleted_at (deleted_at)');
    }

    fwrite(STDOUT, "Migration complete: products can be removed from the recipe library while preserving order history.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
