<?php

/* Loads recipe catalog data and recipe-management state. */
require_once __DIR__ . '/../recipe-categories.php';

$recipeCategoryColumnCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
);
$recipeCategoryColumnCheck->execute(['products', 'category']);
$recipeCategoryAvailable = (int)$recipeCategoryColumnCheck->fetchColumn() === 1;
$recipeCategoryManagementData = $recipeCategoryAvailable && is_admin()
    ? beanstack_recipe_category_records($pdo)
    : [];
$recipeCategorySelect = $recipeCategoryAvailable ? 'p.category' : 'NULL AS category';
/** Accepts only recipe image paths in the application's managed upload directory. */
$recipeImageUrl = static function ($path): ?string {
    return is_string($path)
        && preg_match('~\Aassets/uploads/recipes/[a-f0-9]{32}\.(?:jpg|png|webp)\z~iD', $path)
        ? $path
        : null;
};
$recipeProducts = $pdo->query(
    "SELECT p.id,p.name,p.unit_price,p.image_path,{$recipeCategorySelect},p.is_active,
            (SELECT COUNT(*) FROM product_recipes r WHERE r.product_id=p.id) AS ingredient_count,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.product_id=p.id) AS order_count,
            (SELECT MAX(a.created_at) FROM audit_logs a
             WHERE a.action IN ('Product Recipe Updated','Product Recipe Deleted','Product Recipe Published','Product Recipe Unpublished')
               AND (a.details LIKE CONCAT('%Product ID ',p.id,' with%')
                    OR a.details LIKE CONCAT('%Product ID ',p.id,'.%'))) AS recipe_updated_at
     FROM products p WHERE p.deleted_at IS NULL ORDER BY p.name"
)->fetchAll(PDO::FETCH_ASSOC);
$recipeIngredients = $pdo->query(
    'SELECT id,name,unit,current_stock,minimum_stock,unit_cost FROM ingredients WHERE archived_at IS NULL ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

$recipeUnitOptions = [];
$ingredientClientData = [];
$clientUnitSpecs = [];
foreach ($recipeIngredients as $recipeIngredient) {
    $ingredientId = (int)$recipeIngredient['id'];
    $spec = beanstack_unit_spec((string)$recipeIngredient['unit']);
    $recipeUnitOptions[$ingredientId] = [];
    if ($spec) {
        $clientUnitSpecs[strtolower($spec['unit'])] = $spec;
        if ($spec['dimension'] === 'mass') {
            $recipeUnitOptions[$ingredientId] = ['kg', 'g', 'mg'];
        } elseif ($spec['dimension'] === 'volume') {
            $recipeUnitOptions[$ingredientId] = ['L', 'mL'];
        } else {
            $recipeUnitOptions[$ingredientId] = [$spec['unit']];
        }
        foreach ($recipeUnitOptions[$ingredientId] as $recipeUnit) {
            $recipeUnitSpec = beanstack_unit_spec($recipeUnit);
            if ($recipeUnitSpec) {
                $clientUnitSpecs[strtolower($recipeUnitSpec['unit'])] = $recipeUnitSpec;
            }
        }
    }
    $ingredientClientData[$ingredientId] = [
        'id' => $ingredientId,
        'name' => (string)$recipeIngredient['name'],
        'unit' => (string)$recipeIngredient['unit'],
        'stock' => (float)$recipeIngredient['current_stock'],
        'minimum' => (float)$recipeIngredient['minimum_stock'],
        'unit_cost' => (float)$recipeIngredient['unit_cost'],
        'recipeUnits' => $recipeUnitOptions[$ingredientId],
    ];
}

$recipeLinesByProduct = [];
$savedLines = $pdo->query(
    'SELECT r.product_id,r.ingredient_id,r.quantity_per_serving,r.unit,
            i.name AS inventory_name,i.unit AS inventory_unit,
            i.current_stock AS inventory_stock,i.minimum_stock AS inventory_minimum,
            i.unit_cost AS ingredient_unit_cost,i.archived_at AS inventory_archived_at
     FROM product_recipes r LEFT JOIN ingredients i ON i.id=r.ingredient_id
     ORDER BY r.product_id,r.id'
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($savedLines as $savedLine) {
    $productId = (int)$savedLine['product_id'];
    $ingredientId = (int)$savedLine['ingredient_id'];
    $ingredient = $ingredientClientData[$ingredientId] ?? null;
    $recipeUnit = beanstack_unit_spec((string)$savedLine['unit']);
    $inventoryUnit = $ingredient['unit'] ?? (string)($savedLine['inventory_unit'] ?? '');
    $valid = $ingredient !== null
        && $recipeUnit !== null
        && beanstack_convert_quantity(1, (string)$savedLine['unit'], $inventoryUnit) !== null;
    try {
        beanstack_parse_quantity((string)$savedLine['quantity_per_serving']);
    } catch (Throwable $exception) {
        $valid = false;
    }
    $recipeLinesByProduct[$productId][] = [
        'ingredient_id' => $ingredientId,
        'name' => $ingredient['name'] ?? ($savedLine['inventory_name'] ?? 'Unavailable ingredient'),
        'quantity' => (float)$savedLine['quantity_per_serving'],
        'unit' => (string)$savedLine['unit'],
        'inventory_unit' => $inventoryUnit,
        'stock' => (float)($ingredient['stock'] ?? $savedLine['inventory_stock'] ?? 0),
        'minimum' => (float)($ingredient['minimum'] ?? $savedLine['inventory_minimum'] ?? 0),
        'unit_cost' => (float)($ingredient['unit_cost'] ?? $savedLine['ingredient_unit_cost'] ?? 0),
        'archived' => $savedLine['inventory_archived_at'] !== null,
        'unavailable' => $ingredient === null,
        'valid' => $valid,
    ];
}

$productState = [];
$counts = ['catalog' => 0, 'published' => 0, 'no_recipe' => 0, 'attention' => 0, 'draft' => 0];
foreach ($recipeProducts as $recipeProduct) {
    $productId = (int)$recipeProduct['id'];
    $lineCount = (int)$recipeProduct['ingredient_count'];
    $lines = $recipeLinesByProduct[$productId] ?? [];
    $valid = $lineCount > 0 && count($lines) === $lineCount;
    foreach ($lines as $line) {
        if (!$line['valid']) {
            $valid = false;
        }
    }
    $status = $lineCount === 0
        ? 'no_recipe'
        : (!$valid ? 'incomplete' : ((int)$recipeProduct['is_active'] === 1 ? 'published' : 'draft'));
    $recipeProduct['status'] = $status;
    $recipeProduct['lines'] = $lines;
    $recipeProduct['valid'] = $valid;
    $recipeProduct['image_url'] = $recipeImageUrl($recipeProduct['image_path'] ?? null);
    $recipeProduct['updated_label'] = $recipeProduct['recipe_updated_at']
        ? date('M j, Y', strtotime((string)$recipeProduct['recipe_updated_at']))
        : 'No edit history';
    $productState[$productId] = $recipeProduct;
    $counts['catalog']++;
    if ($status === 'published') {
        $counts['published']++;
    }
    if ($status === 'no_recipe') {
        $counts['no_recipe']++;
    }
    if ($status === 'incomplete') {
        $counts['attention']++;
    }
    if ($status === 'draft') {
        $counts['draft']++;
    }
}
foreach ($productState as &$product) {
    $availability = 'available';
    $availabilityIssues = [];
    foreach ($product['lines'] as &$line) {
        $required = $line['inventory_unit'] !== ''
            ? beanstack_convert_quantity((float)$line['quantity'], (string)$line['unit'], (string)$line['inventory_unit'])
            : null;
        $line['required_stock_quantity'] = $required;
        if ($line['unavailable']) {
            $line['availability'] = 'unavailable';
            $line['availability_label'] = $line['archived'] ? 'Archived ingredient' : 'Unavailable ingredient';
        } elseif (!$line['valid'] || $required === null || !is_finite($required)) {
            $line['availability'] = 'unavailable';
            $line['availability_label'] = 'Unavailable ingredient';
        } elseif ((float)$line['stock'] < $required) {
            $line['availability'] = 'unavailable';
            $line['availability_label'] = (float)$line['stock'] <= 0 ? 'Out of stock' : 'Insufficient stock';
        } elseif ((float)$line['stock'] <= (float)$line['minimum']) {
            $line['availability'] = 'low';
            $line['availability_label'] = 'Low stock';
        } else {
            $line['availability'] = 'available';
            $line['availability_label'] = 'Available';
        }
        if ($line['availability'] !== 'available') {
            if ($line['availability'] === 'unavailable') {
                $availability = 'unavailable';
            } elseif ($availability === 'available') {
                $availability = 'low';
            }
            $requirementText = $required === null
                ? 'required quantity could not be verified'
                : 'available ' . beanstack_format_quantity($line['stock']) . ' ' . beanstack_display_unit((string)$line['inventory_unit'])
                    . ', requires ' . beanstack_format_quantity($required) . ' ' . beanstack_display_unit((string)$line['inventory_unit']);
            $availabilityIssues[] = $line['name'] . ': ' . $line['availability_label'] . ' (' . $requirementText . ')';
        }
    }
    unset($line);
    $recipeCost = 0.0;
    $recipeCostComplete = $product['valid'] && count($product['lines']) > 0;
    foreach ($product['lines'] as $line) {
        $required = $line['required_stock_quantity'] ?? null;
        $unitCost = (float)($line['unit_cost'] ?? 0);
        if (!$line['valid'] || $required === null || !is_finite((float)$required)
            || !is_finite($unitCost) || $unitCost <= 0) {
            $recipeCostComplete = false;
            continue;
        }
        $recipeCost += (float)$required * $unitCost;
    }
    $product['recipe_cost'] = $recipeCostComplete && is_finite($recipeCost) ? $recipeCost : null;
    $product['recipe_cost_complete'] = $recipeCostComplete && is_finite($recipeCost);
    $product['availability'] = $product['lines'] ? $availability : 'none';
    $product['availability_issues'] = $availabilityIssues;
    $product['availability_summary'] = implode('; ', $availabilityIssues);
}
unset($product);
$availableRecipeCategories = $recipeCategoryAvailable
    ? array_values(array_unique(array_filter(
        array_map(static fn (array $product): string => trim((string)($product['category'] ?? '')), $recipeProducts),
        static fn (string $category): bool => $category !== ''
    )))
    : [];
sort($availableRecipeCategories, SORT_NATURAL | SORT_FLAG_CASE);
/** Summarizes recipe completeness, pricing, and stock as a display status. */
$recipeDisplayStatus = static function (array $product): string {
    if ($product['status'] === 'no_recipe') {
        return 'No Recipe';
    }
    if ($product['status'] === 'incomplete') {
        return 'Incomplete';
    }
    if ($product['status'] === 'draft') {
        return 'Draft';
    }
    if ($product['unit_price'] === null || (float)$product['unit_price'] <= 0) {
        return 'Price not set';
    }
    foreach ($product['lines'] as $line) {
        $required = $line['valid']
            ? beanstack_convert_quantity((float)$line['quantity'], (string)$line['unit'], (string)$line['inventory_unit'])
            : null;
        if ($required === null || !is_finite($required) || (float)$line['stock'] < $required) {
            return 'Insufficient Ingredients';
        }
    }
    return 'Available';
};
$counts['available'] = count(array_filter(
    $productState,
    static fn (array $product): bool => $recipeDisplayStatus($product) === 'Available'
));

$recipeEditorData = [];
foreach ($productState as $productId => $recipeProduct) {
    $recipeEditorData[$productId] = [
        'name' => $recipeProduct['name'],
        'category' => $recipeProduct['category'],
        'image_url' => $recipeProduct['image_url'],
        'unit_price' => $recipeProduct['unit_price'] === null ? null : (string)$recipeProduct['unit_price'],
        'status' => $recipeProduct['status'],
        'display_status' => $recipeDisplayStatus($recipeProduct),
        'updated' => $recipeProduct['updated_label'],
        'valid' => $recipeProduct['valid'],
        'availability' => $recipeProduct['availability'],
        'ingredient_count' => (int)$recipeProduct['ingredient_count'],
        'order_count' => (int)$recipeProduct['order_count'],
        'availability_summary' => $recipeProduct['availability_summary'],
        'lines' => $recipeProduct['lines'],
    ];
}
if (is_staff()) {
    $staffRecipeCategories = [];
    foreach ($productState as $productId => &$staffProduct) {
        $staffProduct['availability_label'] = [
            'available' => 'Available',
            'low' => 'Low stock',
            'unavailable' => 'Unavailable',
            'none' => 'No recipe',
        ][$staffProduct['availability']];
        $category = trim((string)($staffProduct['category'] ?? ''));
        $staffProduct['category_label'] = $category !== '' ? $category : 'Uncategorized';
        if ($category !== '') {
            $staffRecipeCategories[$category] = true;
        }
    }
    unset($staffProduct);
    $staffRecipeCategories = array_keys($staffRecipeCategories);
    sort($staffRecipeCategories, SORT_NATURAL | SORT_FLAG_CASE);
    $staffRecipeDetails = [];
    foreach ($productState as $productId => $staffProduct) {
        $staffRecipeDetails[$productId] = [
            'name' => $staffProduct['name'],
            'category' => $staffProduct['category_label'],
            'image_url' => $staffProduct['image_url'],
            'availability' => $staffProduct['availability_label'],
            'availabilityStatus' => $staffProduct['availability'],
            'availability_summary' => $staffProduct['availability_summary'],
            'unit_price' => $staffProduct['unit_price'] === null ? null : (string)$staffProduct['unit_price'],
            'display_status' => $recipeDisplayStatus($staffProduct),
            'lines' => array_map(static function (array $line): array {
                return [
                    'name' => $line['name'],
                    'quantity' => beanstack_format_quantity($line['quantity']),
                    'unit' => $line['unit'],
                    'required' => $line['required_stock_quantity'] === null
                        ? null
                        : beanstack_format_quantity($line['required_stock_quantity']),
                    'inventoryUnit' => $line['inventory_unit'],
                    'available' => beanstack_format_quantity($line['stock']),
                    'availability' => $line['availability_label'] ?? 'Unavailable',
                    'status' => $line['availability'] ?? 'unavailable',
                ];
            }, $staffProduct['lines']),
        ];
    }
}
