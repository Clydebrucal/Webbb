<?php

/* Adds category storage to product recipes. */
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
        'SELECT LOWER(COLUMN_TYPE) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $columnCheck->execute(['products', 'category']);
    $categoryType = $columnCheck->fetchColumn();
    if ($categoryType === false) {
        $pdo->exec('ALTER TABLE products ADD COLUMN category VARCHAR(30) DEFAULT NULL AFTER name');
    } elseif ($categoryType !== 'varchar(30)') {
        throw new RuntimeException('products.category already exists with an unexpected type; inspect the schema.');
    }

    fwrite(STDOUT, "Migration complete: recipe categories are ready. Existing products remain uncategorized.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
