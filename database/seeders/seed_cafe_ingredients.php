<?php

/* Safely seeds the cafe ingredient catalog and opening stock. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this seeder from the command line.\n");
}

require_once __DIR__ . '/../../config/config.php';

$expectedDatabase = 'beanstack';
$execute = in_array('--execute', $argv, true);
$ingredients = [
    ['Arabica Coffee Beans', 'Coffee', 'g', '1000', '300', '0.20'],
    ['Fresh Milk', 'Dairy', 'mL', '5000', '1000', '0.09'],
    ['Condensed Milk', 'Dairy', 'g', '1000', '250', '0.13'],
    ['Caramel Sauce', 'Syrup/Sauce', 'g', '1000', '250', '0.57'],
    ['Vanilla Syrup', 'Syrup', 'mL', '750', '200', '0.70'],
    ['Chocolate Sauce', 'Syrup/Sauce', 'g', '1000', '250', '0.61'],
    ['Matcha Powder', 'Powder', 'g', '500', '100', '5.40'],
    ['Chocolate Powder', 'Powder', 'g', '1000', '250', '0.86'],
    ['Strawberry Syrup', 'Syrup', 'mL', '750', '200', '0.99'],
    ['White Sugar', 'Dry Goods', 'g', '1000', '300', '0.125'],
    ['Ice', 'Beverage Supply', 'g', '5000', '1000', '0.01'],
    ['Sandwich Bread', 'Bakery', 'pc', '40', '10', '5.00'],
    ['Chicken Breast', 'Meat', 'g', '1000', '300', '0.25'],
    ['Tuna', 'Canned Goods', 'g', '500', '150', '0.30'],
    ['Mayonnaise', 'Sauce', 'g', '500', '150', '0.25'],
    ['Ham', 'Meat', 'g', '500', '150', '0.35'],
    ['Cheddar Cheese', 'Dairy', 'g', '500', '150', '0.45'],
    ['Butter', 'Dairy', 'g', '250', '100', '0.40'],
    ['Potatoes', 'Vegetables', 'g', '2000', '500', '0.08'],
    ['Chicken Tenders', 'Frozen Food', 'g', '1000', '300', '0.30'],
    ['Spaghetti Pasta', 'Dry Goods', 'g', '1000', '300', '0.10'],
    ['Ground Beef', 'Meat', 'g', '500', '150', '0.45'],
    ['Tomato Sauce', 'Sauce', 'g', '500', '150', '0.15'],
    ['Cooking Oil', 'Cooking', 'mL', '1000', '300', '0.12'],
    ['Salt', 'Seasoning', 'g', '500', '150', '0.03'],
    ['Black Pepper', 'Seasoning', 'g', '100', '30', '0.50'],
    ['Cola Syrup / Cola Concentrate', 'Soda', 'mL', '1000', '250', '0.30'],
    ['Orange Soda Syrup', 'Soda', 'mL', '1000', '250', '0.30'],
    ['Lemon-Lime Soda Syrup', 'Soda', 'mL', '1000', '250', '0.30'],
    ['Carbonated Water', 'Beverage', 'mL', '5000', '1000', '0.02'],
    ['Lemon', 'Fruit', 'g', '500', '150', '0.15'],
    ['Orange', 'Fruit', 'g', '500', '150', '0.12'],
];

$categoryAliases = [
    'coffee' => 'Coffee Beans',
    'syrup/sauce' => 'Syrup',
];
$ingredientAliases = [
    'arabica coffee beans' => ['coffee beans (arabica)'],
];
/** Normalizes names for case-insensitive comparison while preserving Unicode letters. */
$normalize = static function (string $value): string {
    $trimmed = preg_replace('/\s+/u', ' ', trim($value));
    if ($trimmed === null) {
        throw new RuntimeException('Unable to normalize a name.');
    }
    return mb_strtolower($trimmed, 'UTF-8');
};
/** Confirms that a required table exists and uses transactional InnoDB storage. */
$assertTable = static function (PDO $pdo, string $table): void {
    $stmt = $pdo->prepare(
        'SELECT ENGINE FROM information_schema.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?'
    );
    $stmt->execute([$table]);
    if ($stmt->fetchColumn() !== 'InnoDB') {
        throw new RuntimeException("Expected {$table} to exist and use InnoDB.");
    }
};
/** Reads table rows in ID order, optionally locking them for the current transaction. */
$readRows = static function (PDO $pdo, string $table, bool $lock = false): array {
    return $pdo->query("SELECT * FROM `{$table}` ORDER BY id" . ($lock ? ' FOR UPDATE' : ''))->fetchAll();
};
/** Rejects seeding if any previously stored row was changed or removed. */
$assertUnchanged = static function (array $before, array $after, string $table): void {
    $afterById = [];
    foreach ($after as $row) {
        $afterById[(string)$row['id']] = $row;
    }
    foreach ($before as $row) {
        $id = (string)$row['id'];
        if (!isset($afterById[$id]) || $row !== $afterById[$id]) {
            throw new RuntimeException("Existing {$table} row {$id} changed during seeding.");
        }
    }
};

try {
    $database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($database !== $expectedDatabase) {
        throw new RuntimeException("Connected to unexpected database '{$database}'. Expected '{$expectedDatabase}'.");
    }

    foreach (['ingredients', 'categories', 'inventory_transactions', 'audit_logs', 'stock_batches'] as $table) {
        $assertTable($pdo, $table);
    }

    $requiredColumns = [
        'ingredients' => ['name', 'category_id', 'unit', 'current_stock', 'minimum_stock', 'unit_cost'],
        'categories' => ['id', 'name'],
        'inventory_transactions' => ['ingredient_id', 'user_id', 'transaction_type', 'quantity', 'remarks'],
        'audit_logs' => ['user_id', 'action', 'details'],
    ];
    $columnCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    foreach ($requiredColumns as $table => $columns) {
        foreach ($columns as $column) {
            $columnCheck->execute([$table, $column]);
            if ((int)$columnCheck->fetchColumn() !== 1) {
                throw new RuntimeException("Required column {$table}.{$column} is missing.");
            }
        }
    }

    $existingIngredientRows = $pdo->query(
        'SELECT id,name FROM ingredients ORDER BY id'
    )->fetchAll();
    $existingNames = [];
    foreach ($existingIngredientRows as $row) {
        $existingNames[$normalize((string)$row['name'])][] = $row;
    }
    $existingCategoryRows = $pdo->query('SELECT id,name FROM categories ORDER BY id')->fetchAll();
    $existingCategories = [];
    foreach ($existingCategoryRows as $row) {
        $existingCategories[$normalize((string)$row['name'])] = $row;
    }

    $pending = [];
    $skipped = [];
    $requestedNames = [];
    foreach ($ingredients as [$name, $category, $unit, $stock, $minimum, $cost]) {
        $normalizedName = $normalize($name);
        if (isset($requestedNames[$normalizedName])) {
            throw new RuntimeException("The seed list contains a duplicate name: {$name}.");
        }
        $requestedNames[$normalizedName] = true;

        $matches = $existingNames[$normalizedName] ?? [];
        if (!$matches) {
            foreach ($ingredientAliases[$normalizedName] ?? [] as $alias) {
                $matches = $existingNames[$normalize($alias)] ?? [];
                if ($matches) {
                    break;
                }
            }
        }
        if ($matches) {
            $skipped[] = [
                'requested_name' => $name,
                'existing_name' => (string)$matches[0]['name'],
                'existing_id' => (int)$matches[0]['id'],
            ];
            continue;
        }

        $category = $categoryAliases[$normalize($category)] ?? $category;
        $normalizedCategory = $normalize($category);
        if (!isset($existingCategories[$normalizedCategory])) {
            $existingCategories[$normalizedCategory] = ['id' => null, 'name' => $category];
        }
        $pending[] = compact('name', 'category', 'normalizedCategory', 'unit', 'stock', 'minimum', 'cost');
    }

    if (!$execute) {
        echo json_encode([
            'mode' => 'dry-run',
            'database' => $database,
            'requested' => count($ingredients),
            'would_add' => count($pending),
            'would_skip' => count($skipped),
            'skipped' => $skipped,
            'categories_to_reuse_or_create' => array_values(array_unique(array_column($pending, 'category'))),
            'next_step' => 'Run with --execute to apply this idempotent seed.',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
        exit(0);
    }

    $pdo->beginTransaction();
    $beforeIngredients = $readRows($pdo, 'ingredients', true);
    $beforeTransactions = $readRows($pdo, 'inventory_transactions', true);
    $beforeAudits = $readRows($pdo, 'audit_logs', true);
    $beforeBatches = $readRows($pdo, 'stock_batches', true);
    $lockedCategories = $pdo->query('SELECT id,name FROM categories ORDER BY id FOR UPDATE')->fetchAll();
    $categoryIds = [];
    foreach ($lockedCategories as $row) {
        $categoryIds[$normalize((string)$row['name'])] = (int)$row['id'];
    }

    $insertCategory = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
    foreach ($pending as $item) {
        $key = $item['normalizedCategory'];
        if (!isset($categoryIds[$key])) {
            $insertCategory->execute([$item['category']]);
            $categoryIds[$key] = (int)$pdo->lastInsertId();
        }
    }

    $insertIngredient = $pdo->prepare(
        'INSERT INTO ingredients (name,category_id,unit,current_stock,minimum_stock,unit_cost)
         VALUES (?,?,?,0,?,?)'
    );
    $setInitialStock = $pdo->prepare(
        'UPDATE ingredients SET current_stock=current_stock+? WHERE id=?'
    );
    $insertTransaction = $pdo->prepare(
        "INSERT INTO inventory_transactions
         (ingredient_id,user_id,transaction_type,quantity,remarks)
         VALUES (?,NULL,'Stock In',?,?)"
    );
    $insertAudit = $pdo->prepare(
        'INSERT INTO audit_logs (user_id,action,details) VALUES (NULL,?,?)'
    );
    $added = [];
    foreach ($pending as $item) {
        $insertIngredient->execute([
            $item['name'],
            $categoryIds[$item['normalizedCategory']],
            $item['unit'],
            $item['minimum'],
            $item['cost'],
        ]);
        $id = (int)$pdo->lastInsertId();
        $stock = (string)$item['stock'];
        if ((float)$stock > 0) {
            $setInitialStock->execute([$stock, $id]);
            if ($setInitialStock->rowCount() !== 1) {
                throw new RuntimeException("Unable to apply initial stock for {$item['name']}.");
            }
            $remarks = 'Initial stock recorded during ingredient creation (CLI data seeder).';
            $insertTransaction->execute([$id, $stock, $remarks]);
            $insertAudit->execute([
                'Inventory Transaction',
                'Stock In · Product: ' . $item['name'] . ' (ID: ' . $id . ') · Quantity: '
                    . $stock . ' ' . $item['unit'] . ' · Remarks: ' . $remarks,
            ]);
        }
        $insertAudit->execute([
            'Product Created',
            'Product: ' . $item['name'] . ' (ID: ' . $id . '). Initial stock: '
                . $stock . ' ' . $item['unit'] . '; minimum stock: ' . $item['minimum'] . ' '
                . $item['unit'] . '; unit cost: ' . $item['cost'] . '. Added by CLI data seeder.',
        ]);
        $added[] = ['id' => $id] + $item;
    }

    $afterIngredients = $readRows($pdo, 'ingredients');
    $afterTransactions = $readRows($pdo, 'inventory_transactions');
    $afterAudits = $readRows($pdo, 'audit_logs');
    $afterBatches = $readRows($pdo, 'stock_batches');
    $assertUnchanged($beforeIngredients, $afterIngredients, 'ingredients');
    $assertUnchanged($beforeTransactions, $afterTransactions, 'inventory_transactions');
    $assertUnchanged($beforeAudits, $afterAudits, 'audit_logs');
    $assertUnchanged($beforeBatches, $afterBatches, 'stock_batches');

    $verifyIngredient = $pdo->prepare(
        'SELECT i.name,i.category_id,c.name AS category,i.unit,i.current_stock,i.minimum_stock,i.unit_cost
         FROM ingredients i LEFT JOIN categories c ON c.id=i.category_id WHERE i.id=?'
    );
    $verifyTransaction = $pdo->prepare(
        "SELECT COUNT(*) FROM inventory_transactions
         WHERE ingredient_id=? AND transaction_type='Stock In' AND quantity=?"
    );
    foreach ($added as $item) {
        $verifyIngredient->execute([$item['id']]);
        $stored = $verifyIngredient->fetch();
        $expectedStock = number_format((float)$item['stock'], 6, '.', '');
        $expectedMinimum = number_format((float)$item['minimum'], 6, '.', '');
        $expectedCost = number_format((float)$item['cost'], 4, '.', '');
        if (!$stored
            || $stored['name'] !== $item['name']
            || $stored['category'] !== $item['category']
            || $stored['unit'] !== $item['unit']
            || $stored['current_stock'] !== $expectedStock
            || $stored['minimum_stock'] !== $expectedMinimum
            || $stored['unit_cost'] !== $expectedCost) {
            throw new RuntimeException("Stored values did not verify for {$item['name']}.");
        }
        $verifyTransaction->execute([$item['id'], $item['stock']]);
        if ((int)$verifyTransaction->fetchColumn() !== 1) {
            throw new RuntimeException("Initial Stock In transaction did not verify for {$item['name']}.");
        }
    }

    $normalizedCounts = [];
    foreach ($afterIngredients as $row) {
        $key = $normalize((string)$row['name']);
        $normalizedCounts[$key] = ($normalizedCounts[$key] ?? 0) + 1;
    }
    foreach ($ingredients as [$name]) {
        $matches = $normalizedCounts[$normalize($name)] ?? 0;
        if ($matches > 1) {
            throw new RuntimeException("Duplicate normalized ingredient name detected for {$name}.");
        }
    }

    if (count($afterIngredients) !== count($beforeIngredients) + count($added)
        || count($afterTransactions) !== count($beforeTransactions) + count($added)
        || count($afterAudits) !== count($beforeAudits) + (2 * count($added))
        || count($afterBatches) !== count($beforeBatches)) {
        throw new RuntimeException('Post-seed record counts did not match the expected additions.');
    }

    $pdo->commit();
    echo json_encode([
        'mode' => 'executed',
        'database' => $database,
        'requested' => count($ingredients),
        'added' => count($added),
        'skipped' => count($skipped),
        'skipped_records' => $skipped,
        'added_records' => $added,
        'categories_created_or_reused' => array_values(array_unique(array_column($pending, 'category'))),
        'record_counts' => [
            'ingredients' => ['before' => count($beforeIngredients), 'after' => count($afterIngredients)],
            'inventory_transactions' => ['before' => count($beforeTransactions), 'after' => count($afterTransactions)],
            'audit_logs' => ['before' => count($beforeAudits), 'after' => count($afterAudits)],
            'stock_batches' => ['before' => count($beforeBatches), 'after' => count($afterBatches)],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Ingredient seeding failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
