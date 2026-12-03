<?php

/* Adds the pricing, payment, and checkout fields required by point-of-sale orders. */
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
    foreach (['products', 'orders', 'order_items'] as $table) {
        $tableCheck->execute([$table]);
        if ($tableCheck->fetchColumn() !== 'InnoDB') {
            throw new RuntimeException("Expected {$table} to exist and use InnoDB.");
        }
    }

    $columnCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $columns = [
        'products' => [
            'unit_price' => ['decimal(12,2)', 'YES', 'DECIMAL(12,2) NULL DEFAULT NULL AFTER name'],
        ],
        'order_items' => [
            'unit_price' => ['decimal(12,2)', 'YES', 'DECIMAL(12,2) NULL DEFAULT NULL AFTER quantity'],
            'line_total' => ['decimal(12,2)', 'YES', 'DECIMAL(12,2) NULL DEFAULT NULL AFTER unit_price'],
        ],
        'orders' => [
            'subtotal' => ['decimal(12,2)', 'NO', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER status'],
            'total' => ['decimal(12,2)', 'NO', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER subtotal'],
            'payment_method' => ["enum('cash')", 'YES', "ENUM('cash') DEFAULT NULL AFTER total"],
            'amount_received' => ['decimal(12,2)', 'YES', 'DECIMAL(12,2) NULL DEFAULT NULL AFTER payment_method'],
            'change_amount' => ['decimal(12,2)', 'YES', 'DECIMAL(12,2) NULL DEFAULT NULL AFTER amount_received'],
        ],
    ];

    foreach ($columns as $table => $tableColumns) {
        foreach ($tableColumns as $column => [$expectedType, $expectedNullable, $definition]) {
            $columnCheck->execute([$table, $column]);
            $existing = $columnCheck->fetch(PDO::FETCH_NUM);
            if ($existing === false) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
                continue;
            }
            if ($existing[0] !== $expectedType || $existing[1] !== $expectedNullable) {
                throw new RuntimeException("Unexpected existing definition for {$table}.{$column}; inspect the schema.");
            }
        }
    }

    fwrite(STDOUT, "Migration complete: POS catalog pricing and cash payment fields are ready. Existing order prices remain unrecorded.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
