<?php

/* Adds an optional image path to products. */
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
    $columnCheck->execute(['products', 'image_path']);
    $existing = $columnCheck->fetch(PDO::FETCH_NUM);
    if ($existing === false) {
        $pdo->exec('ALTER TABLE products ADD COLUMN image_path VARCHAR(255) DEFAULT NULL AFTER unit_price');
    } elseif ($existing[0] !== 'varchar(255)' || $existing[1] !== 'YES') {
        throw new RuntimeException('products.image_path already exists with an unexpected definition; inspect the schema.');
    }

    fwrite(STDOUT, "Migration complete: Admin-managed recipe image paths are ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
