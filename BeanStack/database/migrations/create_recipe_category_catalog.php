<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/recipe-categories.php';

try {
    $products = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $products->execute(['products']);
    if ($products->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException('Expected products to exist and use InnoDB.');
    }

    $categoryColumn = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $categoryColumn->execute(['products', 'category']);
    if ($categoryColumn->fetchColumn() !== 'varchar(30)') {
        throw new RuntimeException('Run add_recipe_categories.php first; products.category must be VARCHAR(30).');
    }

    $table = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $table->execute(['recipe_categories']);
    $engine = $table->fetchColumn();
    if ($engine === false) {
        $pdo->exec(
            'CREATE TABLE recipe_categories (
                id INT NOT NULL AUTO_INCREMENT,
                name VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_recipe_categories_name (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    } elseif ($engine !== 'InnoDB') {
        throw new RuntimeException('recipe_categories already exists with an unexpected storage engine.');
    }

    $nameColumn = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE,COLLATION_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $nameColumn->execute(['recipe_categories', 'name']);
    $nameDefinition = $nameColumn->fetch(PDO::FETCH_NUM);
    if ($nameDefinition === false
        || $nameDefinition[0] !== 'varchar(30)'
        || $nameDefinition[1] !== 'NO'
        || strtolower((string)$nameDefinition[2]) !== 'utf8mb4_unicode_ci') {
        throw new RuntimeException('recipe_categories.name has an unexpected definition; inspect the schema.');
    }

    $uniqueIndex = $pdo->prepare(
        'SELECT COUNT(*),COUNT(DISTINCT COLUMN_NAME),
                MAX(CASE WHEN COLUMN_NAME=? AND SEQ_IN_INDEX=1 THEN 1 ELSE 0 END)
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? AND NON_UNIQUE=0'
    );
    $uniqueIndex->execute(['name', 'recipe_categories', 'uq_recipe_categories_name']);
    $uniqueIndexDefinition = $uniqueIndex->fetch(PDO::FETCH_NUM);
    if ($uniqueIndexDefinition === false
        || (int)$uniqueIndexDefinition[0] !== 1
        || (int)$uniqueIndexDefinition[1] !== 1
        || (int)$uniqueIndexDefinition[2] !== 1) {
        throw new RuntimeException('recipe_categories is missing its unique category-name index.');
    }

    $seedCategories = beanstack_default_recipe_categories();
    $existingProductCategories = $pdo->query(
        "SELECT DISTINCT category FROM products
         WHERE category IS NOT NULL AND TRIM(category)<>''"
    )->fetchAll(PDO::FETCH_COLUMN);
    $insert = $pdo->prepare('INSERT IGNORE INTO recipe_categories (name) VALUES (?)');
    foreach (array_merge($seedCategories, array_map('strval', $existingProductCategories)) as $name) {
        if (trim($name) === '') continue;
        $insert->execute([$name]);
    }

    fwrite(STDOUT, "Migration complete: recipe category management is ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
