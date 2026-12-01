<?php
require_once __DIR__ . '/../recipe-categories.php';

/** Parses a plain decimal payment amount into integer cents without float arithmetic. */
function beanstack_order_parse_money_cents($rawAmount): int
{
    if (!is_string($rawAmount)) {
        throw new RuntimeException('Enter a valid payment amount.');
    }
    $rawAmount = trim($rawAmount);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $rawAmount)) {
        throw new RuntimeException('Enter a valid amount with no more than two decimal places.');
    }
    [$whole, $fraction] = array_pad(explode('.', $rawAmount, 2), 2, '');
    $cents = ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    if ($cents > 999999999999) {
        throw new RuntimeException('The payment amount is outside the supported range.');
    }
    return $cents;
}

/** Formats integer cents as a fixed two-decimal database value. */
function beanstack_order_money_string(int $cents): string
{
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

/** Calculates a line total and rounds that individual order line half-up to cents. */
function beanstack_order_line_total_cents(int $unitPriceCents, float $quantity): int
{
    $lineTotal = ($unitPriceCents / 100) * $quantity;
    if (!is_finite($lineTotal) || $lineTotal <= 0 || $lineTotal > 9999999999.99) {
        throw new RuntimeException('An order line total is outside the supported range.');
    }
    $lineTotalCents = (int)round($lineTotal * 100, 0, PHP_ROUND_HALF_UP);
    if ($lineTotalCents <= 0) {
        throw new RuntimeException('Each product quantity must produce a sale amount of at least one cent.');
    }
    return $lineTotalCents;
}

/** Aggregates recipe requirements, locks ingredients in ID order, then records stock deductions. */
function beanstack_deduct_order_inventory(PDO $pdo, int $orderId, array $orderItems, int $userId): void
{
    if (!$orderItems) throw new RuntimeException('This order has no products.');

    $requirements = [];
    $recipeStmt = $pdo->prepare(
        'SELECT r.ingredient_id,r.quantity_per_serving,r.unit,i.name AS ingredient_name,i.unit AS inventory_unit,
                i.archived_at
         FROM product_recipes r JOIN ingredients i ON i.id=r.ingredient_id
         WHERE r.product_id=? ORDER BY r.ingredient_id FOR UPDATE'
    );
    foreach ($orderItems as $item) {
        if ((int)$item['is_active'] !== 1) {
            throw new RuntimeException($item['product_name_snapshot'] . ' is no longer ready for orders.');
        }
        $recipeStmt->execute([(int)$item['product_id']]);
        $recipe = $recipeStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$recipe) {
            throw new RuntimeException($item['product_name_snapshot'] . ' has no complete recipe; no stock was changed.');
        }
        foreach ($recipe as $line) {
            if ($line['archived_at'] !== null) {
                throw new RuntimeException($line['ingredient_name'] . ' is archived; restore it before confirming this order.');
            }
            $converted = beanstack_convert_quantity(
                (float)$line['quantity_per_serving'] * (float)$item['quantity'],
                (string)$line['unit'],
                (string)$line['inventory_unit']
            );
            if ($converted === null || $converted <= 0) {
                throw new RuntimeException('A recipe contains incompatible or invalid ingredient units; no stock was changed.');
            }
            $ingredientId = (int)$line['ingredient_id'];
            if (!isset($requirements[$ingredientId])) {
                $requirements[$ingredientId] = [
                    'name' => (string)$line['ingredient_name'],
                    'unit' => (string)$line['inventory_unit'],
                    'quantity' => 0.0,
                ];
            }
            $requirements[$ingredientId]['quantity'] += $converted;
        }
    }
    ksort($requirements, SORT_NUMERIC);

    $ingredientLock = $pdo->prepare('SELECT current_stock,unit,archived_at FROM ingredients WHERE id=? FOR UPDATE');
    $availabilityCheck = $pdo->prepare(
        'SELECT current_stock >= CAST(? AS DECIMAL(18,6))
         FROM ingredients WHERE id=? AND archived_at IS NULL'
    );
    $updateStock = $pdo->prepare(
        'UPDATE ingredients SET current_stock=current_stock-CAST(? AS DECIMAL(18,6))
         WHERE id=? AND current_stock>=CAST(? AS DECIMAL(18,6)) AND archived_at IS NULL'
    );
    $insertTransaction = $pdo->prepare(
        "INSERT INTO inventory_transactions
         (ingredient_id,user_id,order_id,transaction_type,quantity,remarks)
         VALUES (?,?,?,'Stock Out',?,?)"
    );

    foreach ($requirements as $ingredientId => $requirement) {
        $requiredQuantity = round($requirement['quantity'], 6, PHP_ROUND_HALF_UP);
        $ingredientLock->execute([$ingredientId]);
        $ingredient = $ingredientLock->fetch(PDO::FETCH_ASSOC);
        if (!$ingredient) throw new RuntimeException('A recipe ingredient no longer exists.');
        if ($ingredient['archived_at'] !== null) {
            throw new RuntimeException($requirement['name'] . ' is archived; restore it before confirming this order.');
        }
        if (beanstack_unit_spec((string)$ingredient['unit']) === null) {
            throw new RuntimeException($requirement['name'] . ' has an unsupported inventory unit.');
        }

        $requiredStorage = beanstack_quantity_for_storage($requiredQuantity);
        $availabilityCheck->execute([$requiredStorage, $ingredientId]);
        if (!(bool)$availabilityCheck->fetchColumn()) {
            throw new RuntimeException(
                'Insufficient ' . $requirement['name'] . ': need '
                . beanstack_format_quantity($requiredQuantity) . ' '
                . $requirement['unit'] . ', available '
                . beanstack_format_quantity($ingredient['current_stock']) . ' '
                . $requirement['unit'] . '.'
            );
        }

        $updateStock->execute([$requiredStorage, $ingredientId, $requiredStorage]);
        if ($updateStock->rowCount() !== 1) {
            throw new RuntimeException('Insufficient ' . $requirement['name'] . '; no stock was changed.');
        }
        $insertTransaction->execute([
            $ingredientId,
            $userId,
            $orderId,
            $requiredStorage,
            'Order #' . $orderId . ' confirmed.',
        ]);
    }
}

if ($action === 'save_product_price') {
    require_admin();
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $rawPrice = $_POST['unit_price'] ?? null;
    if (!$productId || $productId <= 0 || !is_string($rawPrice)) {
        throw new RuntimeException('Choose a valid product and selling price.');
    }

    $rawPrice = trim($rawPrice);
    $price = null;
    if ($rawPrice !== '') {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $rawPrice)
            || !is_finite((float)$rawPrice)
            || (float)$rawPrice <= 0
            || (float)$rawPrice > 9999999999.99) {
            throw new RuntimeException('Enter a selling price greater than zero with no more than two decimal places, or leave it blank to mark the product unavailable.');
        }
        $price = $rawPrice;
    }

    $pdo->beginTransaction();
    $productStmt = $pdo->prepare('SELECT name,deleted_at,unit_price FROM products WHERE id=? FOR UPDATE');
    $productStmt->execute([$productId]);
    $product = $productStmt->fetch(PDO::FETCH_ASSOC);
    if (!$product || $product['deleted_at'] !== null) throw new RuntimeException('Product not found.');
    $pdo->prepare('UPDATE products SET unit_price=? WHERE id=?')->execute([$price, $productId]);
    $pdo->commit();

    write_audit_log(
        $pdo,
        'Product Price Updated',
        'Selling price ' . ($price === null ? 'cleared for' : 'updated for') . ' product ID ' . $productId . '.',
        [[
            'label' => 'Selling price',
            'before' => $product['unit_price'] === null ? 'Not set' : '₱' . number_format((float)$product['unit_price'], 2, '.', ''),
            'after' => $price === null ? 'Not set' : '₱' . number_format((float)$price, 2, '.', ''),
        ]]
    );
    flash($price === null
        ? $productName . ' has no selling price and is unavailable for checkout.'
        : 'Selling price updated for ' . $productName . '.');
    redirect('index.php?page=recipes');
}

if ($action === 'manage_recipe_category') {
    require_admin();
    $operation = $_POST['category_operation'] ?? '';
    if (!in_array($operation, ['add', 'rename', 'delete'], true)) {
        throw new RuntimeException('Choose a valid category action.');
    }

    $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
    if ($operation !== 'add' && (!$categoryId || $categoryId <= 0)) {
        throw new RuntimeException('Choose a valid recipe category.');
    }

    $categoryName = $_POST['category_name'] ?? '';
    if ($operation !== 'delete') {
        if (!is_string($categoryName)) {
            throw new RuntimeException('Enter a category name.');
        }
        $categoryName = trim($categoryName);
        if ($categoryName === '' || mb_strlen($categoryName) > 30) {
            throw new RuntimeException('Enter a category name up to 30 characters.');
        }
    }

    $pdo->beginTransaction();
    $auditAction = '';
    $auditDetails = '';
    $responseCategory = null;
    if ($operation === 'add') {
        try {
            $pdo->prepare('INSERT INTO recipe_categories (name) VALUES (?)')->execute([$categoryName]);
        } catch (PDOException $exception) {
            if ((string)$exception->getCode() === '23000') {
                throw new RuntimeException('A category with this name already exists.');
            }
            throw $exception;
        }
        $auditAction = 'Recipe Category Added';
        $auditDetails = 'Added recipe category "' . $categoryName . '".';
        $responseCategory = $categoryName;
        $message = 'Category added.';
    } elseif ($operation === 'rename') {
        $categoryStmt = $pdo->prepare('SELECT name FROM recipe_categories WHERE id=? FOR UPDATE');
        $categoryStmt->execute([$categoryId]);
        $previousName = $categoryStmt->fetchColumn();
        if ($previousName === false) {
            throw new RuntimeException('This recipe category no longer exists.');
        }
        $duplicateCheck = $pdo->prepare('SELECT id FROM recipe_categories WHERE name=? AND id<>? LIMIT 1');
        $duplicateCheck->execute([$categoryName, $categoryId]);
        if ($duplicateCheck->fetchColumn() !== false) {
            throw new RuntimeException('A category with this name already exists.');
        }
        $pdo->prepare('UPDATE products SET category=? WHERE category=?')
            ->execute([$categoryName, $previousName]);
        try {
            $pdo->prepare('UPDATE recipe_categories SET name=? WHERE id=?')
                ->execute([$categoryName, $categoryId]);
        } catch (PDOException $exception) {
            if ((string)$exception->getCode() === '23000') {
                throw new RuntimeException('A category with this name already exists.');
            }
            throw $exception;
        }
        $auditAction = 'Recipe Category Renamed';
        $auditDetails = 'Renamed recipe category "' . $previousName . '" to "' . $categoryName . '".';
        $responseCategory = $categoryName;
        $renamedFrom = (string)$previousName;
        $message = 'Category renamed.';
    } else {
        $categoryStmt = $pdo->prepare('SELECT name FROM recipe_categories WHERE id=? FOR UPDATE');
        $categoryStmt->execute([$categoryId]);
        $previousName = $categoryStmt->fetchColumn();
        if ($previousName === false) {
            throw new RuntimeException('This recipe category no longer exists.');
        }
        $usageStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category=?');
        $usageStmt->execute([$previousName]);
        $productCount = (int)$usageStmt->fetchColumn();
        if ($productCount > 0) {
            throw new RuntimeException('This category is used by ' . $productCount . ' catalog product(s). Rename it instead of deleting it.');
        }
        $pdo->prepare('DELETE FROM recipe_categories WHERE id=?')->execute([$categoryId]);
        $auditAction = 'Recipe Category Deleted';
        $auditDetails = 'Deleted unused recipe category "' . $previousName . '".';
        $responseCategory = (string)$previousName;
        $message = 'Category deleted.';
    }
    $pdo->commit();

    write_audit_log(
        $pdo,
        $auditAction,
        $auditDetails,
        $operation === 'rename'
            ? [['label' => 'Category name', 'before' => (string)$previousName, 'after' => $categoryName]]
            : []
    );
    if ($beanStackRecipeJsonRequest) {
        if (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'category' => $responseCategory,
            'renamed_from' => $renamedFrom ?? null,
            'categories' => beanstack_recipe_categories(),
            'records' => beanstack_recipe_category_records($pdo),
        ]);
        exit;
    }
    flash($message);
    redirect('index.php?page=recipes');
}

if ($action === 'save_recipe') {
    require_admin();
    $recipeMode = $_POST['recipe_mode'] ?? '';
    if (!in_array($recipeMode, ['create', 'edit', 'duplicate'], true)) {
        throw new RuntimeException('Choose Create Recipe or Edit Recipe before saving.');
    }
    $rawProductId = $_POST['product_id'] ?? '';
    $productId = $rawProductId === '' ? null : filter_var($rawProductId, FILTER_VALIDATE_INT);
    if ($rawProductId !== '' && (!$productId || $productId <= 0)) {
        throw new RuntimeException('Choose a valid catalog product.');
    }
    if ($recipeMode !== 'create' && !$productId) {
        throw new RuntimeException('Choose an existing catalog product to edit or duplicate.');
    }
    $recipeName = $_POST['recipe_name'] ?? null;
    if (!is_string($recipeName)) throw new RuntimeException('Enter a recipe name.');
    $recipeName = trim($recipeName);
    if ($recipeName === '' || mb_strlen($recipeName) > 120) {
        throw new RuntimeException('Enter a recipe name up to 120 characters.');
    }
    $rawPrice = $_POST['unit_price'] ?? null;
    if (!is_string($rawPrice)) {
        throw new RuntimeException('Enter a selling price for this recipe.');
    }
    $rawPrice = trim($rawPrice);
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $rawPrice)
        || !is_finite((float)$rawPrice)
        || (float)$rawPrice <= 0
        || (float)$rawPrice > 9999999999.99) {
        throw new RuntimeException('Enter a selling price greater than zero with no more than two decimal places.');
    }
    $intent = $_POST['recipe_intent'] ?? '';
    if (!in_array($intent, ['draft', 'publish'], true)) {
        throw new RuntimeException('Choose whether to save this recipe as a draft or activate it.');
    }
    $recipeCategoryColumnCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'
    );
    $recipeCategoryColumnCheck->execute(['products', 'category']);
    $recipeCategoryAvailable = (int)$recipeCategoryColumnCheck->fetchColumn() === 1;
    $recipeCategory = $_POST['recipe_category'] ?? null;
    if ($recipeCategoryAvailable
        && (!is_string($recipeCategory) || !in_array($recipeCategory, beanstack_recipe_categories(), true))) {
        throw new RuntimeException('Choose a valid recipe category.');
    }
    $imageAction = $_POST['recipe_image_action'] ?? 'keep';
    if (!is_string($imageAction) || !in_array($imageAction, ['keep', 'remove'], true)) {
        throw new RuntimeException('Choose whether to keep or remove the current recipe image.');
    }
    $imageUpload = $_FILES['recipe_image'] ?? null;
    $hasRecipeImageUpload = is_array($imageUpload)
        && ($imageUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $recipeImageExtension = null;
    if ($hasRecipeImageUpload) {
        if (($imageUpload['error'] ?? null) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The recipe image could not be uploaded. Choose the file again and retry.');
        }
        if (!isset($imageUpload['tmp_name'], $imageUpload['size'])
            || !is_string($imageUpload['tmp_name'])
            || !is_uploaded_file($imageUpload['tmp_name'])) {
            throw new RuntimeException('The selected recipe image upload is invalid.');
        }
        if ((int)$imageUpload['size'] < 1 || (int)$imageUpload['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Recipe images must be smaller than 5 MB.');
        }
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo === false) {
            throw new RuntimeException('Image validation is unavailable on this server. Contact an administrator.');
        }
        $imageMime = finfo_file($fileInfo, $imageUpload['tmp_name']);
        finfo_close($fileInfo);
        $imageInfo = getimagesize($imageUpload['tmp_name']);
        $imageTypes = [
            'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
            'image/png' => ['png', IMAGETYPE_PNG],
            'image/webp' => ['webp', IMAGETYPE_WEBP],
        ];
        if (!is_string($imageMime) || !isset($imageTypes[$imageMime])
            || $imageInfo === false || ($imageInfo['mime'] ?? null) !== $imageMime
            || ($imageInfo[2] ?? null) !== $imageTypes[$imageMime][1]) {
            throw new RuntimeException('Use a valid JPG, PNG, or WEBP image.');
        }
        $imageWidth = (int)($imageInfo[0] ?? 0);
        $imageHeight = (int)($imageInfo[1] ?? 0);
        if ($imageWidth < 1 || $imageHeight < 1 || $imageWidth > 8000 || $imageHeight > 8000
            || $imageWidth * $imageHeight > 40000000) {
            throw new RuntimeException('Recipe images must be no larger than 8000 × 8000 pixels.');
        }
        $recipeImageExtension = $imageTypes[$imageMime][0];
    }
    $recipeYield = beanstack_parse_quantity($_POST['recipe_yield'] ?? '', false);

    $ingredientIds = $_POST['ingredient_id'] ?? [];
    $quantities = $_POST['recipe_quantity'] ?? [];
    $units = $_POST['recipe_unit'] ?? [];
    if (!is_array($ingredientIds) || !is_array($quantities) || !is_array($units)
        || count($ingredientIds) !== count($quantities) || count($ingredientIds) !== count($units)) {
        throw new RuntimeException('The recipe form is invalid. Reload the page and try again.');
    }

    $recipeRows = [];
    $seenIngredients = [];
    $createdCatalogProduct = false;
    $pdo->beginTransaction();
    if ($recipeCategoryAvailable) {
        $categoryLock = $pdo->prepare('SELECT name FROM recipe_categories WHERE name=? FOR UPDATE');
        $categoryLock->execute([$recipeCategory]);
        if ($categoryLock->fetchColumn() === false) {
            throw new RuntimeException('This recipe category changed. Reload the page and choose a current category.');
        }
    }
    if ($productId === null) {
        $existingProduct = $pdo->prepare('SELECT id FROM products WHERE name=? LIMIT 1 FOR UPDATE');
        $existingProduct->execute([$recipeName]);
        $existingProductId = $existingProduct->fetchColumn();
        if ($existingProductId !== false) {
            $productId = (int)$existingProductId;
        } else {
            try {
                if ($recipeCategoryAvailable) {
                    $pdo->prepare('INSERT INTO products (name,category,is_active,unit_price) VALUES (?,?,0,?)')
                        ->execute([$recipeName, $recipeCategory, $rawPrice]);
                } else {
                    $pdo->prepare('INSERT INTO products (name,is_active,unit_price) VALUES (?,0,?)')
                        ->execute([$recipeName, $rawPrice]);
                }
                $productId = (int)$pdo->lastInsertId();
                $createdCatalogProduct = true;
            } catch (PDOException $exception) {
                if ((string)$exception->getCode() === '23000') {
                    throw new RuntimeException('A catalog product with this name was just added. Reload the page and edit its recipe.');
                }
                throw $exception;
            }
        }
    }
    $productLockSql = 'SELECT id,name,image_path,deleted_at,is_active,unit_price'
        . ($recipeCategoryAvailable ? ',category' : '')
        . ' FROM products WHERE id=? FOR UPDATE';
    $productLock = $pdo->prepare($productLockSql);
    $productLock->execute([$productId]);
    $lockedProduct = $productLock->fetch(PDO::FETCH_ASSOC);
    if (!$lockedProduct || $lockedProduct['deleted_at'] !== null) {
        throw new RuntimeException('This product was deleted. Reload the page and choose an active product.');
    }
    $previousProductName = (string)$lockedProduct['name'];
    if ($recipeName !== $previousProductName) {
        if ($recipeMode !== 'edit') {
            throw new RuntimeException('Only an existing recipe can be renamed.');
        }
        $duplicateName = $pdo->prepare('SELECT id FROM products WHERE name=? AND id<>? LIMIT 1');
        $duplicateName->execute([$recipeName, $productId]);
        if ($duplicateName->fetchColumn() !== false) {
            throw new RuntimeException('A catalog product already uses this recipe name.');
        }
        try {
            $pdo->prepare('UPDATE products SET name=? WHERE id=?')->execute([$recipeName, $productId]);
        } catch (PDOException $exception) {
            if ((string)$exception->getCode() === '23000') {
                throw new RuntimeException('A catalog product already uses this recipe name.');
            }
            throw $exception;
        }
    }
    $existingRecipeStmt = $pdo->prepare('SELECT COUNT(*) FROM product_recipes WHERE product_id=?');
    $existingRecipeStmt->execute([$productId]);
    $hasExistingRecipe = (int)$existingRecipeStmt->fetchColumn() > 0;
    $previousRecipeRows = [];
    if ($hasExistingRecipe) {
        $previousRecipeStmt = $pdo->prepare(
            "SELECT COALESCE(i.name,CONCAT('Ingredient #',r.ingredient_id)) AS name,
                    r.quantity_per_serving,r.unit
             FROM product_recipes r LEFT JOIN ingredients i ON i.id=r.ingredient_id
             WHERE r.product_id=? ORDER BY i.name,r.ingredient_id"
        );
        $previousRecipeStmt->execute([$productId]);
        $previousRecipeRows = $previousRecipeStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    if ($recipeMode === 'create' && $hasExistingRecipe) {
        throw new RuntimeException('This product already has a recipe. Choose Edit Recipe to change it.');
    }
    if ($recipeMode === 'edit' && !$hasExistingRecipe) {
        throw new RuntimeException('This product no longer has a saved recipe. Reload and create a new recipe instead.');
    }

    foreach ($ingredientIds as $index => $rawIngredientId) {
        $rawQuantity = $quantities[$index] ?? '';
        $rawUnit = $units[$index] ?? '';
        if (!is_scalar($rawIngredientId) || !is_scalar($rawQuantity) || !is_scalar($rawUnit)) {
            throw new RuntimeException('Complete every recipe ingredient row.');
        }
        if ((string)$rawIngredientId === '' && trim((string)$rawQuantity) === '' && trim((string)$rawUnit) === '') continue;
        $ingredientId = filter_var($rawIngredientId, FILTER_VALIDATE_INT);
        if (!$ingredientId || $ingredientId <= 0 || !is_string($rawUnit)) {
            throw new RuntimeException('Complete every recipe ingredient row.');
        }
        if (isset($seenIngredients[$ingredientId])) {
            throw new RuntimeException('Each ingredient may appear only once in a recipe.');
        }
        $quantity = beanstack_parse_quantity($rawQuantity);
        $recipeUnit = beanstack_unit_spec($rawUnit);
        if (!$recipeUnit) throw new RuntimeException('Choose a supported recipe unit.');
        $perServingQuantity = round($quantity / $recipeYield, 6, PHP_ROUND_HALF_UP);
        if (!is_finite($perServingQuantity) || $perServingQuantity <= 0) {
            throw new RuntimeException('Each recipe ingredient must remain greater than zero per serving.');
        }

        $ingredientStmt = $pdo->prepare('SELECT name,unit FROM ingredients WHERE id=? AND archived_at IS NULL FOR UPDATE');
        $ingredientStmt->execute([$ingredientId]);
        $ingredient = $ingredientStmt->fetch(PDO::FETCH_ASSOC);
        if (!$ingredient || beanstack_convert_quantity(1, $recipeUnit['unit'], (string)$ingredient['unit']) === null) {
            throw new RuntimeException('Recipe units must match the ingredient unit or use a compatible mass or volume conversion.');
        }

        $seenIngredients[$ingredientId] = true;
        $recipeRows[] = [
            'ingredient_id' => $ingredientId,
            'name' => (string)$ingredient['name'],
            'quantity' => beanstack_quantity_for_storage($perServingQuantity),
            'unit' => $recipeUnit['unit'],
        ];
    }

    $recipeComplete = $intent === 'publish';
    if (!$recipeRows) throw new RuntimeException('Add at least one ingredient before saving this recipe.');

    $previousImagePath = is_string($lockedProduct['image_path'] ?? null)
        ? $lockedProduct['image_path']
        : null;
    $recipeImagePath = $imageAction === 'remove' ? null : $previousImagePath;
    $newImageAbsolutePath = null;
    if ($hasRecipeImageUpload) {
        $imageDirectory = dirname(__DIR__, 2) . '/assets/uploads/recipes';
        if (!is_dir($imageDirectory) && !mkdir($imageDirectory, 0755, true) && !is_dir($imageDirectory)) {
            throw new RuntimeException('The recipe image folder could not be created. Contact an administrator.');
        }
        if (!is_writable($imageDirectory)) {
            throw new RuntimeException('The recipe image folder is not writable. Contact an administrator.');
        }
        $imageFilename = bin2hex(random_bytes(16)) . '.' . $recipeImageExtension;
        $newImageAbsolutePath = $imageDirectory . '/' . $imageFilename;
        if (!move_uploaded_file($imageUpload['tmp_name'], $newImageAbsolutePath)) {
            throw new RuntimeException('The recipe image could not be saved. Check the upload folder permissions.');
        }
        $recipeImagePath = 'assets/uploads/recipes/' . $imageFilename;
    }

    try {
        $pdo->prepare('DELETE FROM product_recipes WHERE product_id=?')->execute([$productId]);
        $insert = $pdo->prepare(
            'INSERT INTO product_recipes (product_id,ingredient_id,quantity_per_serving,unit)
             VALUES (?,?,?,?)'
        );
        foreach ($recipeRows as $row) {
            $insert->execute([$productId, $row['ingredient_id'], $row['quantity'], $row['unit']]);
        }
        if ($recipeCategoryAvailable) {
            $pdo->prepare('UPDATE products SET category=?,is_active=?,image_path=?,unit_price=? WHERE id=?')
                ->execute([$recipeCategory, $recipeComplete ? 1 : 0, $recipeImagePath, $rawPrice, $productId]);
        } else {
            $pdo->prepare('UPDATE products SET is_active=?,image_path=?,unit_price=? WHERE id=?')
                ->execute([$recipeComplete ? 1 : 0, $recipeImagePath, $rawPrice, $productId]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newImageAbsolutePath !== null && is_file($newImageAbsolutePath)
            && !unlink($newImageAbsolutePath)) {
            error_log('BeanStack could not remove an unreferenced uploaded recipe image after a failed save.');
        }
        throw $exception;
    }

    if ($previousImagePath !== null && $previousImagePath !== $recipeImagePath
        && preg_match('~\Aassets/uploads/recipes/([a-f0-9]{32}\.(?:jpg|png|webp))\z~iD', $previousImagePath, $matches)) {
        $referenceCheck = $pdo->prepare('SELECT COUNT(*) FROM products WHERE image_path=?');
        $referenceCheck->execute([$previousImagePath]);
        if ((int)$referenceCheck->fetchColumn() === 0) {
            $oldImageAbsolutePath = dirname(__DIR__, 2) . '/assets/uploads/recipes/' . $matches[1];
            if (is_file($oldImageAbsolutePath) && !unlink($oldImageAbsolutePath)) {
                error_log('BeanStack could not delete a replaced recipe image with no remaining product references.');
            }
        }
    }

    $recipeAuditChanges = [];
    if (!$createdCatalogProduct) {
        $formatRecipeRows = static function (array $rows): string {
            if (!$rows) return 'No recipe';
            return implode(', ', array_map(
                static function (array $row): string {
                    $quantity = beanstack_quantity_for_storage(
                        (float)($row['quantity_per_serving'] ?? $row['quantity'] ?? 0)
                    );
                    $quantity = rtrim(rtrim($quantity, '0'), '.') ?: '0';
                    return (string)$row['name'] . ' · '
                        . $quantity . ' ' . (string)$row['unit'];
                },
                $rows
            ));
        };
        $recipeAuditChanges = [
            ['label' => 'Product name', 'before' => $previousProductName, 'after' => $recipeName],
            [
                'label' => 'Status',
                'before' => (int)$lockedProduct['is_active'] === 1 ? 'Active' : 'Unavailable',
                'after' => $recipeComplete ? 'Active' : 'Unavailable',
            ],
            [
                'label' => 'Selling price',
                'before' => $lockedProduct['unit_price'] === null || $lockedProduct['unit_price'] === ''
                    ? 'Not set'
                    : '₱' . number_format((float)$lockedProduct['unit_price'], 2, '.', ''),
                'after' => $rawPrice === ''
                    ? 'Not set'
                    : '₱' . number_format((float)$rawPrice, 2, '.', ''),
            ],
            [
                'label' => 'Recipe image',
                'before' => $previousImagePath === null ? 'Not set' : 'Set',
                'after' => $recipeImagePath === null ? 'Not set' : 'Set',
            ],
            [
                'label' => 'Recipe ingredients',
                'before' => $formatRecipeRows($previousRecipeRows),
                'after' => $formatRecipeRows($recipeRows),
            ],
        ];
        if ($recipeCategoryAvailable) {
            array_splice($recipeAuditChanges, 1, 0, [[
                'label' => 'Category',
                'before' => (string)($lockedProduct['category'] ?? 'Uncategorized'),
                'after' => $recipeCategory,
            ]]);
        }
    }
    write_audit_log(
        $pdo,
        'Product Recipe Updated',
        'Recipe updated for product ID ' . $productId . ' with ' . count($recipeRows)
        . ($recipeCategoryAvailable ? ' ingredients in category ' . $recipeCategory . '; ' : ' ingredients; ')
        . ($recipeComplete ? 'marked ready for orders.' : 'left unavailable for orders.')
        . ($createdCatalogProduct ? ' New catalog product created from the Recipe Library.' : '')
        . ($previousProductName !== $recipeName ? ' Product renamed from "' . $previousProductName . '" to "' . $recipeName . '".' : '')
        . ($previousImagePath !== $recipeImagePath ? ' Recipe image updated.' : '')
        . ' Selling price set to ₱' . $rawPrice . '.',
        $recipeAuditChanges
    );
    $recipeSavedMessage = $recipeComplete
        ? 'Recipe activated and ready for orders.'
        : 'Recipe saved as a draft; it is unavailable for orders.';
    if (!$recipeCategoryAvailable) {
        $recipeSavedMessage .= ' Category was not saved because the category migration is not applied.';
    }
    if ($beanStackRecipeJsonRequest) {
        if (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'success' => true,
            'message' => $recipeSavedMessage,
            'redirect_url' => 'index.php?page=recipes&product_id=' . $productId,
        ]);
        exit;
    }
    flash($recipeSavedMessage);
    redirect('index.php?page=recipes&product_id=' . $productId);
}

if ($action === 'delete_recipe') {
    require_admin();
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$productId || $productId <= 0) throw new RuntimeException('Choose a valid product recipe.');

    $pdo->beginTransaction();
    $productLock = $pdo->prepare('SELECT name,deleted_at FROM products WHERE id=? FOR UPDATE');
    $productLock->execute([$productId]);
    $product = $productLock->fetch(PDO::FETCH_ASSOC);
    if (!$product || $product['deleted_at'] !== null) throw new RuntimeException('Product not found.');
    $recipeCountStmt = $pdo->prepare('SELECT COUNT(*) FROM product_recipes WHERE product_id=?');
    $recipeCountStmt->execute([$productId]);
    $recipeCount = (int)$recipeCountStmt->fetchColumn();
    if ($recipeCount === 0) {
        throw new RuntimeException('This product does not have any saved recipe details to delete.');
    }
    $orderCountStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id=?');
    $orderCountStmt->execute([$productId]);
    $orderCount = (int)$orderCountStmt->fetchColumn();

    $pdo->prepare('DELETE FROM product_recipes WHERE product_id=?')->execute([$productId]);
    $pdo->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([$productId]);
    $pdo->commit();

    write_audit_log(
        $pdo,
        'Product Recipe Deleted',
        'Recipe details removed for product "' . (string)$product['name'] . '" (ID: ' . $productId . '). '
            . $recipeCount . ' ingredient detail' . ($recipeCount === 1 ? '' : 's') . ' deleted; '
            . 'product retained and deactivated; ' . $orderCount . ' historical order record'
            . ($orderCount === 1 ? '' : 's') . ' preserved.'
    );
    flash('Recipe deleted. The product remains in the catalog, and its historical order records are preserved.');
    redirect('index.php?page=recipes');
}

if ($action === 'set_recipe_publication') {
    require_admin();
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['recipe_status'] ?? '';
    if (!$productId || $productId <= 0) throw new RuntimeException('Choose a valid product recipe.');
    if (!in_array($status, ['draft', 'published'], true)) {
        throw new RuntimeException('Choose a valid recipe status.');
    }

    $pdo->beginTransaction();
    $productStmt = $pdo->prepare('SELECT name,deleted_at,unit_price FROM products WHERE id=? FOR UPDATE');
    $productStmt->execute([$productId]);
    $product = $productStmt->fetch(PDO::FETCH_ASSOC);
    if (!$product || $product['deleted_at'] !== null) throw new RuntimeException('Product not found.');
    $productName = (string)$product['name'];
    if ($status === 'published' && ($product['unit_price'] === null || (float)$product['unit_price'] <= 0)) {
        throw new RuntimeException('Set a positive selling price before activating this recipe.');
    }

    $recipeStmt = $pdo->prepare(
        'SELECT r.quantity_per_serving,r.unit,i.unit AS inventory_unit
         FROM product_recipes r LEFT JOIN ingredients i ON i.id=r.ingredient_id AND i.archived_at IS NULL
         WHERE r.product_id=? ORDER BY r.ingredient_id FOR UPDATE'
    );
    $recipeStmt->execute([$productId]);
    $recipeRows = $recipeStmt->fetchAll(PDO::FETCH_ASSOC);
    if ($status === 'published') {
        if (!$recipeRows) throw new RuntimeException('Add at least one ingredient before publishing this recipe.');
        foreach ($recipeRows as $row) {
            beanstack_parse_quantity((string)$row['quantity_per_serving']);
            $recipeUnit = beanstack_unit_spec((string)$row['unit']);
            if (!$recipeUnit
                || beanstack_convert_quantity(1, $recipeUnit['unit'], (string)$row['inventory_unit']) === null) {
                throw new RuntimeException('This recipe contains an incompatible or unsupported unit and cannot be activated.');
            }
        }
    }

    $pdo->prepare('UPDATE products SET is_active=? WHERE id=?')
        ->execute([$status === 'published' ? 1 : 0, $productId]);
    $pdo->commit();

    write_audit_log(
        $pdo,
        $status === 'published' ? 'Product Recipe Published' : 'Product Recipe Unpublished',
        'Recipe ' . $status . ' for product ID ' . $productId . '.'
    );
    flash($status === 'published' ? 'Recipe activated and available for ordering.' : 'Recipe deactivated and unavailable for new orders.');
    redirect('index.php?page=recipes');
}

if ($action === 'create_order') {
    $idempotencyKey = $_POST['idempotency_key'] ?? '';
    if (!is_string($idempotencyKey) || !preg_match('/^[a-f0-9-]{36}$/iD', $idempotencyKey)) {
        throw new RuntimeException('This order form has expired. Reload and try again.');
    }
    $amountReceivedCents = beanstack_order_parse_money_cents($_POST['amount_received'] ?? null);
    $productIds = $_POST['order_product_id'] ?? [];
    $quantities = $_POST['order_quantity'] ?? [];
    if (!is_array($productIds) || !is_array($quantities) || count($productIds) !== count($quantities)) {
        throw new RuntimeException('The order form is invalid. Reload the page and try again.');
    }

    $orderRows = [];
    $seenProducts = [];
    foreach ($productIds as $index => $rawProductId) {
        $rawQuantity = $quantities[$index] ?? '';
        if (!is_scalar($rawProductId) || !is_scalar($rawQuantity)) {
            throw new RuntimeException('Complete every order row.');
        }
        if ((string)$rawProductId === '' && trim((string)$rawQuantity) === '') continue;
        $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
        if (!$productId || $productId <= 0) throw new RuntimeException('Choose a valid product for every order row.');
        if (isset($seenProducts[$productId])) throw new RuntimeException('Each product may appear only once in an order.');
        $seenProducts[$productId] = true;
        $quantity = beanstack_parse_quantity((string)$rawQuantity);
        $orderRows[] = [
            'product_id' => $productId,
            'quantity' => beanstack_quantity_for_storage($quantity),
        ];
    }
    if (!$orderRows) throw new RuntimeException('Add at least one product to the order.');

    $pdo->beginTransaction();
    $existingOrder = $pdo->prepare('SELECT id,status,payment_method FROM orders WHERE idempotency_key=? FOR UPDATE');
    $existingOrder->execute([$idempotencyKey]);
    $existingOrderRow = $existingOrder->fetch(PDO::FETCH_ASSOC);
    if ($existingOrderRow) {
        $pdo->commit();
        $existingOrderUrl = 'index.php?page=orders&order_id=' . (int)$existingOrderRow['id'];
        if ($existingOrderRow['status'] === 'confirmed' && $existingOrderRow['payment_method'] === 'cash') {
            $existingOrderUrl .= '&order_confirmed=1';
        }
        redirect($existingOrderUrl);
    }

    $insertOrder = $pdo->prepare(
        'INSERT INTO orders (idempotency_key,status,created_by) VALUES (?,\'draft\',?)'
    );
    $insertOrder->execute([$idempotencyKey, (int)$_SESSION['user_id']]);
    $orderId = (int)$pdo->lastInsertId();
    $productStmt = $pdo->prepare('SELECT name,is_active,unit_price FROM products WHERE id=? FOR UPDATE');
    $recipeCountStmt = $pdo->prepare('SELECT COUNT(*) FROM product_recipes WHERE product_id=?');
    $insertItem = $pdo->prepare(
        'INSERT INTO order_items (order_id,product_id,product_name_snapshot,quantity,unit_price,line_total)
         VALUES (?,?,?,?,?,?)'
    );
    $orderItems = [];
    $subtotalCents = 0;
    foreach ($orderRows as $row) {
        $productStmt->execute([$row['product_id']]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);
        if (!$product || (int)$product['is_active'] !== 1) {
            throw new RuntimeException('One selected product is not ready for orders.');
        }
        $recipeCountStmt->execute([$row['product_id']]);
        if ((int)$recipeCountStmt->fetchColumn() === 0) {
            throw new RuntimeException($product['name'] . ' has no complete recipe and cannot be ordered.');
        }
        if ($product['unit_price'] === null) {
            throw new RuntimeException($product['name'] . ' has no selling price configured. Ask an administrator to set its price.');
        }
        $unitPriceCents = beanstack_order_parse_money_cents((string)$product['unit_price']);
        if ($unitPriceCents <= 0) {
            throw new RuntimeException($product['name'] . ' has an invalid selling price. Ask an administrator to update it.');
        }
        $lineTotalCents = beanstack_order_line_total_cents($unitPriceCents, (float)$row['quantity']);
        $subtotalCents += $lineTotalCents;
        if ($subtotalCents > 999999999999) {
            throw new RuntimeException('The order total is outside the supported range.');
        }
        $insertItem->execute([
            $orderId,
            $row['product_id'],
            $product['name'],
            $row['quantity'],
            beanstack_order_money_string($unitPriceCents),
            beanstack_order_money_string($lineTotalCents),
        ]);
        $orderItems[] = [
            'product_id' => (int)$row['product_id'],
            'product_name_snapshot' => (string)$product['name'],
            'quantity' => $row['quantity'],
            'is_active' => (int)$product['is_active'],
        ];
    }
    if ($amountReceivedCents < $subtotalCents) {
        throw new RuntimeException('Cash received is less than the order total.');
    }
    beanstack_deduct_order_inventory($pdo, $orderId, $orderItems, (int)$_SESSION['user_id']);
    $confirmOrder = $pdo->prepare(
        "UPDATE orders
         SET status='confirmed',subtotal=?,total=?,payment_method='cash',amount_received=?,change_amount=?,confirmed_at=NOW()
         WHERE id=? AND status='draft'"
    );
    $confirmOrder->execute([
        beanstack_order_money_string($subtotalCents),
        beanstack_order_money_string($subtotalCents),
        beanstack_order_money_string($amountReceivedCents),
        beanstack_order_money_string($amountReceivedCents - $subtotalCents),
        $orderId,
    ]);
    if ($confirmOrder->rowCount() !== 1) {
        throw new RuntimeException('Order status changed before checkout; no stock was committed.');
    }
    $pdo->commit();
    write_audit_log($pdo, 'POS Checkout Completed', 'Order #' . $orderId . ' paid in cash and confirmed with ingredient deductions.');
    flash('Checkout complete. The order and ingredient stock deduction were recorded.');
    redirect('index.php?page=orders&order_id=' . $orderId . '&order_confirmed=1');
}

if ($action === 'confirm_order') {
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId <= 0) throw new RuntimeException('Choose a valid order.');
    $pdo->beginTransaction();
    $orderStmt = $pdo->prepare('SELECT id,status,payment_method FROM orders WHERE id=? FOR UPDATE');
    $orderStmt->execute([$orderId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new RuntimeException('Order not found.');
    if ($order['status'] === 'confirmed') {
        $pdo->commit();
        flash('This order is already confirmed; stock was not deducted again.', 'info');
        $confirmedUrl = 'index.php?page=orders&order_id=' . $orderId;
        if ($order['payment_method'] === 'cash') $confirmedUrl .= '&order_confirmed=1';
        redirect($confirmedUrl);
    }
    if ($order['status'] !== 'draft') throw new RuntimeException('Only draft orders can be confirmed.');

    $itemStmt = $pdo->prepare(
        'SELECT oi.id,oi.product_id,oi.product_name_snapshot,oi.quantity,oi.unit_price,oi.line_total,
                p.is_active,p.unit_price AS catalog_unit_price
         FROM order_items oi JOIN products p ON p.id=oi.product_id
         WHERE oi.order_id=? ORDER BY oi.product_id FOR UPDATE'
    );
    $itemStmt->execute([$orderId]);
    $orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$orderItems) throw new RuntimeException('This order has no products.');

    $amountReceivedCents = beanstack_order_parse_money_cents($_POST['amount_received'] ?? null);
    $updateItemPrice = $pdo->prepare(
        'UPDATE order_items SET unit_price=?,line_total=? WHERE id=?'
    );
    $subtotalCents = 0;
    foreach ($orderItems as $item) {
        if ((int)$item['is_active'] !== 1) {
            throw new RuntimeException($item['product_name_snapshot'] . ' is no longer ready for orders.');
        }
        $unitPrice = $item['unit_price'] ?? $item['catalog_unit_price'];
        if ($unitPrice === null) {
            throw new RuntimeException($item['product_name_snapshot'] . ' has no selling price configured. Ask an administrator to set its price.');
        }
        $unitPriceCents = beanstack_order_parse_money_cents((string)$unitPrice);
        if ($unitPriceCents <= 0) {
            throw new RuntimeException($item['product_name_snapshot'] . ' has an invalid selling price. Ask an administrator to update it.');
        }
        $lineTotalCents = $item['line_total'] === null
            ? beanstack_order_line_total_cents($unitPriceCents, (float)$item['quantity'])
            : beanstack_order_parse_money_cents((string)$item['line_total']);
        if ($lineTotalCents <= 0) {
            throw new RuntimeException('Each product quantity must produce a sale amount of at least one cent.');
        }
        $subtotalCents += $lineTotalCents;
        if ($subtotalCents > 999999999999) {
            throw new RuntimeException('The order total is outside the supported range.');
        }
        $updateItemPrice->execute([
            beanstack_order_money_string($unitPriceCents),
            beanstack_order_money_string($lineTotalCents),
            (int)$item['id'],
        ]);
    }
    if ($amountReceivedCents < $subtotalCents) {
        throw new RuntimeException('Cash received is less than the order total.');
    }
    beanstack_deduct_order_inventory($pdo, $orderId, $orderItems, (int)$_SESSION['user_id']);

    $confirm = $pdo->prepare(
        "UPDATE orders
         SET status='confirmed',subtotal=?,total=?,payment_method='cash',amount_received=?,change_amount=?,confirmed_at=NOW()
         WHERE id=? AND status='draft'"
    );
    $confirm->execute([
        beanstack_order_money_string($subtotalCents),
        beanstack_order_money_string($subtotalCents),
        beanstack_order_money_string($amountReceivedCents),
        beanstack_order_money_string($amountReceivedCents - $subtotalCents),
        $orderId,
    ]);
    if ($confirm->rowCount() !== 1) throw new RuntimeException('Order status changed before confirmation; no stock was committed.');
    $pdo->commit();
    write_audit_log($pdo, 'Order Confirmed', 'Order #' . $orderId . ' confirmed with ingredient deductions.');
    flash('Order confirmed and ingredient stock deducted.');
    redirect('index.php?page=orders&order_id=' . $orderId . '&order_confirmed=1');
}

if ($action === 'cancel_order') {
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$orderId || $orderId <= 0) throw new RuntimeException('Choose a valid order.');
    $pdo->beginTransaction();
    $orderStmt = $pdo->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');
    $orderStmt->execute([$orderId]);
    $status = $orderStmt->fetchColumn();
    if ($status === false) throw new RuntimeException('Order not found.');
    if (!in_array($status, ['draft', 'confirmed'], true)) {
        throw new RuntimeException('This order has already been cancelled.');
    }

    if ($status === 'confirmed') {
        $deductionStmt = $pdo->prepare(
            "SELECT id,ingredient_id,created_at,remarks,quantity
             FROM inventory_transactions
             WHERE order_id=? AND transaction_type='Stock Out'
             ORDER BY ingredient_id,id FOR UPDATE"
        );
        $deductionStmt->execute([$orderId]);
        $deductions = beanstack_apply_transaction_unit_history($pdo, $deductionStmt->fetchAll(PDO::FETCH_ASSOC));
        if (!$deductions) {
            throw new RuntimeException('This confirmed order has no recorded stock deductions to reverse. Review its transaction history.');
        }

        $ingredientStmt = $pdo->prepare('SELECT current_stock,unit FROM ingredients WHERE id=? FOR UPDATE');
        $restoreStock = $pdo->prepare(
            'UPDATE ingredients SET current_stock=current_stock+CAST(? AS DECIMAL(18,6)) WHERE id=?'
        );
        $insertReversal = $pdo->prepare(
            "INSERT INTO inventory_transactions
             (ingredient_id,user_id,transaction_type,quantity,remarks)
             VALUES (?,?,'Stock In',?,?)"
        );
        foreach ($deductions as $deduction) {
            $ingredientId = (int)$deduction['ingredient_id'];
            $ingredientStmt->execute([$ingredientId]);
            $ingredient = $ingredientStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ingredient) throw new RuntimeException('An ingredient from this order no longer exists; no reversal was applied.');
            $reversalQuantity = beanstack_convert_quantity(
                (float)$deduction['quantity'],
                (string)($deduction['unit'] ?? $ingredient['unit']),
                (string)$ingredient['unit']
            );
            if ($reversalQuantity === null || $reversalQuantity <= 0) {
                throw new RuntimeException('A recorded deduction uses an incompatible unit; no reversal was applied.');
            }
            $reversalStorage = beanstack_quantity_for_storage(round($reversalQuantity, 6, PHP_ROUND_HALF_UP));
            $restoreStock->execute([$reversalStorage, $ingredientId]);
            if ($restoreStock->rowCount() !== 1) {
                throw new RuntimeException('An ingredient balance could not be restored; no reversal was committed.');
            }
            $insertReversal->execute([
                $ingredientId,
                (int)$_SESSION['user_id'],
                $reversalStorage,
                'Cancellation reversal for Order #' . $orderId . '. Original deduction transaction #' . (int)$deduction['id'] . '.',
            ]);
        }
    }

    $cancel = $pdo->prepare(
        "UPDATE orders SET status='cancelled',cancelled_at=NOW() WHERE id=? AND status=?"
    );
    $cancel->execute([$orderId, $status]);
    if ($cancel->rowCount() !== 1) throw new RuntimeException('Order status changed before cancellation; no stock was committed.');
    $pdo->commit();
    write_audit_log(
        $pdo,
        'Order Cancelled',
        $status === 'confirmed'
            ? 'Confirmed order #' . $orderId . ' cancelled; recorded ingredient deductions were reversed.'
            : 'Draft order #' . $orderId . ' cancelled before confirmation.'
    );
    beanstack_notify_roles(
        $pdo,
        ['staff'],
        'order-cancelled:' . $orderId,
        'orders',
        'warning',
        'Order cancelled',
        'Order #' . $orderId . ' was cancelled.',
        'orders',
        $orderId
    );
    flash($status === 'confirmed'
        ? 'Order cancelled; recorded stock deductions were reversed and logged.'
        : 'Draft order cancelled. No stock was changed.');
    redirect('index.php?page=orders&order_id=' . $orderId);
}
