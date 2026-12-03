<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $requiredTables = ['ingredients', 'stock_batches', 'inventory_transactions', 'users'];
    $tableCheck = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    foreach ($requiredTables as $table) {
        $tableCheck->execute([$table]);
        if ($tableCheck->fetchColumn() !== 'InnoDB') {
            throw new RuntimeException("Expected {$table} to exist and use InnoDB.");
        }
    }

    $newTables = ['products', 'product_recipes', 'orders', 'order_items'];
    $newTableCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    foreach ($newTables as $table) {
        $newTableCheck->execute([$table]);
        if ((int)$newTableCheck->fetchColumn() !== 0) {
            throw new RuntimeException("{$table} already exists; inspect the schema before retrying.");
        }
    }

    $expectedColumns = [
        'ingredients' => [
            'current_stock' => 'decimal(12,2)',
            'minimum_stock' => 'decimal(12,2)',
        ],
        'stock_batches' => [
            'received_quantity' => 'decimal(12,2)',
            'remaining_quantity' => 'decimal(12,2)',
        ],
        'inventory_transactions' => [
            'quantity' => 'decimal(12,2)',
        ],
    ];
    $columnCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    foreach ($expectedColumns as $table => $columns) {
        foreach ($columns as $column => $expectedType) {
            $columnCheck->execute([$table, $column]);
            if ($columnCheck->fetchColumn() !== $expectedType) {
                throw new RuntimeException("Unexpected type for {$table}.{$column}; no migration was applied.");
            }
        }
    }

    $pdo->exec(
        "CREATE TABLE products (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            category VARCHAR(30) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            deleted_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_products_deleted_at (deleted_at),
            UNIQUE KEY uq_products_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $productInsert = $pdo->prepare('INSERT INTO products (name) VALUES (?)');
    foreach ([
        'Hot Coffee',
        'Iced Coffee',
        'Hot Latte',
        'Iced Latte',
        'Hot Cappuccino',
        'Iced Cappuccino',
        'Hot Americano',
        'Iced Americano',
        'Hot Chocolate',
        'Iced Chocolate',
    ] as $productName) {
        $productInsert->execute([$productName]);
    }

    $pdo->exec(
        "CREATE TABLE product_recipes (
            id INT(11) NOT NULL AUTO_INCREMENT,
            product_id INT(11) NOT NULL,
            ingredient_id INT(11) NOT NULL,
            quantity_per_serving DECIMAL(18,6) NOT NULL,
            unit VARCHAR(30) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_recipe_product_ingredient (product_id, ingredient_id),
            KEY idx_recipe_ingredient (ingredient_id),
            CONSTRAINT fk_recipe_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT,
            CONSTRAINT fk_recipe_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE orders (
            id INT(11) NOT NULL AUTO_INCREMENT,
            idempotency_key CHAR(36) NOT NULL,
            status ENUM('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
            created_by INT(11) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            confirmed_at DATETIME DEFAULT NULL,
            cancelled_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_orders_idempotency (idempotency_key),
            KEY idx_orders_status_created (status, created_at),
            CONSTRAINT fk_orders_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE order_items (
            id INT(11) NOT NULL AUTO_INCREMENT,
            order_id INT(11) NOT NULL,
            product_id INT(11) NOT NULL,
            product_name_snapshot VARCHAR(120) NOT NULL,
            quantity DECIMAL(18,6) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_order_item_product (order_id, product_id),
            KEY idx_order_item_product (product_id),
            CONSTRAINT fk_order_item_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT,
            CONSTRAINT fk_order_item_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        'ALTER TABLE ingredients
         MODIFY current_stock DECIMAL(18,6) NOT NULL DEFAULT 0.000000,
         MODIFY minimum_stock DECIMAL(18,6) NOT NULL DEFAULT 0.000000'
    );
    $pdo->exec(
        'ALTER TABLE stock_batches
         MODIFY received_quantity DECIMAL(18,6) NOT NULL DEFAULT 0.000000,
         MODIFY remaining_quantity DECIMAL(18,6) NOT NULL DEFAULT 0.000000'
    );
    $pdo->exec(
        'ALTER TABLE inventory_transactions
         MODIFY quantity DECIMAL(18,6) NOT NULL,
         ADD COLUMN order_id INT(11) DEFAULT NULL AFTER user_id,
         ADD UNIQUE KEY uq_inventory_order_ingredient (order_id, ingredient_id),
         ADD CONSTRAINT fk_inventory_transaction_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT'
    );

    fwrite(STDOUT, "Migration complete: products, recipes, and order tables are ready.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
