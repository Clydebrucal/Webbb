<?php

/* Preserves ingredient details on inventory transactions when ingredients are removed. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this migration from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

try {
    $engineCheck = $pdo->prepare(
        'SELECT TABLE_NAME,ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?,?,?)'
    );
    $engineCheck->execute(['ingredients', 'inventory_transactions', 'stock_batches', 'product_recipes']);
    $engines = [];
    foreach ($engineCheck->fetchAll(PDO::FETCH_ASSOC) as $table) {
        $engines[(string)$table['TABLE_NAME']] = (string)$table['ENGINE'];
    }
    foreach (['ingredients', 'inventory_transactions', 'stock_batches', 'product_recipes'] as $table) {
        if (($engines[$table] ?? null) !== 'InnoDB') {
            throw new RuntimeException("Expected {$table} to exist and use InnoDB.");
        }
    }

    $columnCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    foreach ([
        'ingredient_name_snapshot' => 'varchar(120)',
        'ingredient_unit_snapshot' => 'varchar(30)',
    ] as $column => $expectedType) {
        $columnCheck->execute(['inventory_transactions', $column]);
        $existingColumn = $columnCheck->fetch(PDO::FETCH_NUM);
        if ($existingColumn === false) {
            $pdo->exec(
                'ALTER TABLE inventory_transactions ADD COLUMN `' . $column . '` '
                . strtoupper($expectedType) . ' DEFAULT NULL'
            );
        } elseif ($existingColumn[0] !== $expectedType || $existingColumn[1] !== 'YES') {
            throw new RuntimeException(
                "inventory_transactions.{$column} exists with an unexpected definition; inspect the schema."
            );
        }
    }

    $ingredientIdCheck = $pdo->prepare(
        'SELECT LOWER(COLUMN_TYPE),IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $ingredientIdCheck->execute(['inventory_transactions', 'ingredient_id']);
    $ingredientIdDefinition = $ingredientIdCheck->fetch(PDO::FETCH_NUM);
    if ($ingredientIdDefinition === false || !in_array($ingredientIdDefinition[0], ['int', 'int(11)'], true)) {
        throw new RuntimeException('inventory_transactions.ingredient_id has an unexpected definition.');
    }

    $foreignKeyCheck = $pdo->prepare(
        'SELECT k.CONSTRAINT_NAME,rc.DELETE_RULE
         FROM information_schema.KEY_COLUMN_USAGE k
         JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
           ON rc.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA
          AND rc.CONSTRAINT_NAME=k.CONSTRAINT_NAME
          AND rc.TABLE_NAME=k.TABLE_NAME
         WHERE k.CONSTRAINT_SCHEMA=DATABASE()
           AND k.TABLE_NAME=?
           AND k.COLUMN_NAME=?
           AND k.REFERENCED_TABLE_NAME=?
           AND k.REFERENCED_COLUMN_NAME=?'
    );
    $foreignKeyCheck->execute(['inventory_transactions', 'ingredient_id', 'ingredients', 'id']);
    $foreignKeys = $foreignKeyCheck->fetchAll(PDO::FETCH_ASSOC);
    $hasSetNullForeignKey = count($foreignKeys) === 1
        && strtoupper((string)$foreignKeys[0]['DELETE_RULE']) === 'SET NULL';

    if (!$hasSetNullForeignKey) {
        foreach ($foreignKeys as $foreignKey) {
            $constraintName = str_replace('`', '``', (string)$foreignKey['CONSTRAINT_NAME']);
            $pdo->exec('ALTER TABLE inventory_transactions DROP FOREIGN KEY `' . $constraintName . '`');
        }
        if ($ingredientIdDefinition[1] !== 'YES') {
            $pdo->exec('ALTER TABLE inventory_transactions MODIFY ingredient_id INT(11) NULL');
        }
        $pdo->exec(
            'ALTER TABLE inventory_transactions
             ADD CONSTRAINT fk_inventory_transaction_ingredient_snapshot
             FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE SET NULL'
        );
    } elseif ($ingredientIdDefinition[1] !== 'YES') {
        $pdo->exec('ALTER TABLE inventory_transactions MODIFY ingredient_id INT(11) NULL');
    }

    $pdo->exec(
        'UPDATE inventory_transactions t
         JOIN ingredients i ON i.id=t.ingredient_id
         SET t.ingredient_name_snapshot=COALESCE(t.ingredient_name_snapshot,i.name),
             t.ingredient_unit_snapshot=COALESCE(t.ingredient_unit_snapshot,i.unit)'
    );

    fwrite(STDOUT, "Migration complete: inventory transactions can retain ingredient snapshots after deletion.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration failed: " . $exception->getMessage() . "\n");
    exit(1);
}
