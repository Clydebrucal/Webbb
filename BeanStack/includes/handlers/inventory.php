<?php
/** Adds stock to an active ingredient and records the matching inbound transaction. */
function beanstack_record_stock_in(
    PDO $pdo,
    int $ingredientId,
    float $quantity,
    int $userId,
    string $remarks
): void {
    $quantityForStorage = beanstack_quantity_for_storage($quantity);
    $updateStock = $pdo->prepare(
        'UPDATE ingredients SET current_stock=current_stock+? WHERE id=? AND current_stock>=0 AND archived_at IS NULL'
    );
    $updateStock->execute([$quantityForStorage, $ingredientId]);
    if ($updateStock->rowCount() !== 1) {
        throw new RuntimeException('This ingredient is archived or has negative stock; restore it or enter a verified count with Stock Adjustment.');
    }

    $pdo->prepare(
        "INSERT INTO inventory_transactions
         (ingredient_id,user_id,transaction_type,quantity,remarks)
         VALUES (?,?,'Stock In',?,?)"
    )->execute([$ingredientId, $userId, $quantityForStorage, $remarks]);
}

        if ($action === 'add_ingredient_category') {
            require_admin();
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 80) {
                throw new RuntimeException('Enter an ingredient category name up to 80 characters.');
            }
            $duplicate = $pdo->prepare(
                'SELECT id FROM categories WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) LIMIT 1'
            );
            $duplicate->execute([$name]);
            if ($duplicate->fetchColumn() !== false) {
                throw new RuntimeException('A category with this name already exists.');
            }
            try {
                $insertCategory = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                $insertCategory->execute([$name]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new RuntimeException('A category with this name already exists.');
                }
                throw $exception;
            }
            $category = ['id' => (int)$pdo->lastInsertId(), 'name' => $name];
            write_audit_log($pdo, 'Ingredient Category Created', 'Ingredient category: ' . $name . ' (ID: ' . $category['id'] . ').');
            if ($beanStackIngredientCategoryJsonRequest) {
                if (ob_get_level() > 0) ob_end_clean();
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode(['success' => true, 'category' => $category]);
                exit;
            }
            flash('Ingredient category added.');
            redirect('index.php?page=ingredients');
        }
        if ($action === 'rename_ingredient_category') {
            require_admin();
            $rawCategoryId = $_POST['category_id'] ?? null;
            $categoryId = is_string($rawCategoryId)
                ? filter_var($rawCategoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            $name = trim((string)($_POST['name'] ?? ''));
            if ($categoryId === false) {
                throw new RuntimeException('Choose a valid ingredient category.');
            }
            if ($name === '' || mb_strlen($name) > 80) {
                throw new RuntimeException('Enter an ingredient category name up to 80 characters.');
            }

            $pdo->beginTransaction();
            $findCategory = $pdo->prepare('SELECT id,name FROM categories WHERE id=? FOR UPDATE');
            $findCategory->execute([$categoryId]);
            $category = $findCategory->fetch(PDO::FETCH_ASSOC);
            if (!$category) {
                throw new RuntimeException('This ingredient category no longer exists.');
            }
            $oldName = (string)$category['name'];
            $duplicate = $pdo->prepare(
                'SELECT id FROM categories WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) AND id<>? LIMIT 1'
            );
            $duplicate->execute([$name, $categoryId]);
            if ($duplicate->fetchColumn() !== false) {
                throw new RuntimeException('A category with this name already exists.');
            }

            try {
                $updateCategory = $pdo->prepare('UPDATE categories SET name=? WHERE id=?');
                $updateCategory->execute([$name, $categoryId]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new RuntimeException('A category with this name already exists.');
                }
                throw $exception;
            }
            $category = ['id' => (int)$category['id'], 'name' => $name];
            write_audit_log(
                $pdo,
                'Ingredient Category Renamed',
                'Ingredient category renamed from "' . $oldName . '" to "' . $name . '" (ID: ' . $categoryId . ').',
                [['label' => 'Category name', 'before' => $oldName, 'after' => $name]]
            );
            $pdo->commit();

            if ($beanStackIngredientCategoryJsonRequest) {
                if (ob_get_level() > 0) ob_end_clean();
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode(['success' => true, 'category' => $category]);
                exit;
            }
            flash('Ingredient category renamed.');
            redirect('index.php?page=ingredients');
        }
        if ($action === 'delete_ingredient_category') {
            require_admin();
            $rawCategoryId = $_POST['category_id'] ?? null;
            $categoryId = is_string($rawCategoryId)
                ? filter_var($rawCategoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                : false;
            if ($categoryId === false) {
                throw new RuntimeException('Choose a valid ingredient category.');
            }

            $pdo->beginTransaction();
            $findCategory = $pdo->prepare('SELECT id,name FROM categories WHERE id=? FOR UPDATE');
            $findCategory->execute([$categoryId]);
            $category = $findCategory->fetch();
            if (!$category) {
                throw new RuntimeException('This ingredient category no longer exists.');
            }

            $findIngredients = $pdo->prepare(
                'SELECT id FROM ingredients WHERE category_id=? ORDER BY id FOR UPDATE'
            );
            $findIngredients->execute([$categoryId]);
            $ingredientCount = count($findIngredients->fetchAll(PDO::FETCH_COLUMN));

            try {
                $deleteCategory = $pdo->prepare(
                    'DELETE FROM categories
                     WHERE id=?'
                );
                $deleteCategory->execute([$categoryId]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new RuntimeException('This category could not be deleted because related records still use it.');
                }
                throw $exception;
            }
            if ($deleteCategory->rowCount() !== 1) {
                throw new RuntimeException('This category could not be deleted.');
            }

            write_audit_log(
                $pdo,
                'Ingredient Category Deleted',
                'Ingredient category: ' . $category['name'] . ' (ID: ' . (int)$category['id'] . '). '
                    . $ingredientCount . ' ingredient' . ($ingredientCount === 1 ? ' was' : 's were') . ' left uncategorized.'
            );
            $pdo->commit();

            if ($beanStackIngredientCategoryJsonRequest) {
                if (ob_get_level() > 0) ob_end_clean();
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode([
                    'success' => true,
                    'category' => ['id' => (int)$category['id'], 'name' => (string)$category['name']],
                    'ingredients_uncategorized' => $ingredientCount,
                ]);
                exit;
            }
            flash('Ingredient category deleted.');
            redirect('index.php?page=ingredients');
        }
        if ($action === 'save_product') {
            require_admin();
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $category = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
            $unit = trim((string)($_POST['unit'] ?? ''));
            $unitSpec = beanstack_unit_spec($unit);
            if (!$unitSpec && !$id && !beanstack_is_valid_custom_unit($unit)) {
                throw new RuntimeException('Choose a supported unit or enter a valid custom unit up to 30 characters.');
            }
            if ($unitSpec && $unitSpec['standard'] !== true && !$id) {
                throw new RuntimeException('Choose one of the standard inventory units.');
            }
            if ($unitSpec) $unit = $unitSpec['unit'];
            $minimum = beanstack_parse_quantity($_POST['minimum_stock'] ?? '', true);
            $initialStock = $id ? 0.0 : beanstack_parse_quantity($_POST['initial_stock'] ?? '', true);
            $costInput = $_POST['unit_cost'] ?? null;
            if (!is_string($costInput)
                || !preg_match('/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/D', trim($costInput))) {
                throw new RuntimeException('Enter a non-negative unit cost with no more than two decimal places.');
            }
            $cost = (float)$costInput;
            if (!is_finite($cost) || $cost > 9999999999.99) {
                throw new RuntimeException('Enter a unit cost within the supported range.');
            }
            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Enter an ingredient name up to 120 characters.');
            }
            if ($category === null) {
                throw new RuntimeException('Choose an ingredient category.');
            }
            if (!$id) {
                $pdo->beginTransaction();
            }
            $duplicateNameStmt = $pdo->prepare(
                'SELECT id FROM ingredients WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) AND id<>? LIMIT 1'
                    . (!$id ? ' FOR UPDATE' : '')
            );
            $duplicateNameStmt->execute([$name, $id]);
            if ($duplicateNameStmt->fetchColumn() !== false) {
                throw new RuntimeException('An ingredient with this name already exists.');
            }
            if ($category !== null) {
                $categoryStmt = $pdo->prepare('SELECT name FROM categories WHERE id=?');
                $categoryStmt->execute([$category]);
                $categoryName = $categoryStmt->fetchColumn();
                if ($categoryName === false) throw new RuntimeException('Choose a valid ingredient category.');
                if (strcasecmp(trim((string)$categoryName), 'Packaging') === 0 && !$id) {
                    throw new RuntimeException('The Packaging category is no longer available for new ingredients.');
                }
            }
            $conversionAuditDetails = '';
            if ($id) {
                $pdo->beginTransaction();
                $lock = $pdo->prepare("SELECT name,current_stock,minimum_stock,unit,category_id,unit_cost FROM ingredients WHERE id=? AND archived_at IS NULL FOR UPDATE");
                $lock->execute([$id]);
                $existingIngredient = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$existingIngredient) throw new RuntimeException('Ingredient not found.');
                $oldCategoryStmt = $pdo->prepare('SELECT name FROM categories WHERE id=?');
                $oldCategoryStmt->execute([(int)$existingIngredient['category_id']]);
                $oldCategoryName = $oldCategoryStmt->fetchColumn();
                $existingUnitLabel = (string)$existingIngredient['unit'];
                $existingUnit = beanstack_unit_spec($existingUnitLabel);
                $unitChanged = $unitSpec
                    ? (!$existingUnit || $existingUnit['unit'] !== $unitSpec['unit'])
                    : strcasecmp(trim($existingUnitLabel), $unit) !== 0;
                if (!$unitSpec && $unitChanged && !beanstack_is_valid_custom_unit($unit)) {
                    throw new RuntimeException('Enter a valid custom unit up to 30 characters.');
                }
                if (!$unitChanged) {
                    $unit = $existingUnitLabel;
                }
                if ($unitSpec && $unitSpec['standard'] !== true) {
                    if (!$existingUnit || $existingUnit['standard'] === true || $existingUnit['unit'] !== $unitSpec['unit']) {
                        throw new RuntimeException('Legacy packaging units can only be retained for their existing ingredient; choose a standard unit for new ingredients.');
                    }
                    $unit = (string)$existingIngredient['unit'];
                }
                if ($category !== null && strcasecmp(trim((string)($categoryName ?? '')), 'Packaging') === 0
                    && ($existingIngredient['category_id'] === null
                        || (int)$category !== (int)$existingIngredient['category_id'])) {
                    throw new RuntimeException('The Packaging category cannot be assigned to another ingredient.');
                }
                $newStock = (float)$existingIngredient['current_stock'];
                $oldMinimum = (float)$existingIngredient['minimum_stock'];
                $newMinimum = $oldMinimum;
                $conversionFactor = null;
                $conversionSize = null;
                $conversionSizeUnit = null;
                $conversionAuditDetails = '';
                if ($unitChanged) {
                    if ((string)($_POST['original_unit'] ?? '') !== (string)$existingIngredient['unit']) {
                        throw new RuntimeException('The ingredient unit changed while this form was open. Reload and review it again.');
                    }
                    if (($_POST['conversion_confirmed'] ?? '') !== '1') {
                        throw new RuntimeException('Confirm the displayed unit conversion before saving.');
                    }
                    $recipeCheck = $pdo->prepare('SELECT COUNT(*) FROM product_recipes WHERE ingredient_id=?');
                    $recipeCheck->execute([$id]);
                    if ((int)$recipeCheck->fetchColumn() > 0) {
                        throw new RuntimeException(
                            'This ingredient is used by a recipe. Edit every affected recipe line to an equivalent quantity in the new unit, save those recipes, then retry the conversion. Recipe quantities are not converted automatically.'
                        );
                    }
                    if ($existingUnit && $existingUnit['standard'] === true && $unitSpec && $unitSpec['standard'] === true) {
                        $conversionFactor = beanstack_convert_quantity(1, $existingUnit['unit'], $unitSpec['unit']);
                    } elseif ($existingUnit
                        && in_array($existingUnit['unit'], ['bottle', 'can'], true)
                        && $unitSpec
                        && $unitSpec['standard'] === true) {
                        $conversionSize = beanstack_parse_quantity($_POST['conversion_size'] ?? '');
                        $conversionSizeUnit = trim((string)($_POST['conversion_size_unit'] ?? ''));
                        $sizeUnitSpec = beanstack_unit_spec($conversionSizeUnit);
                        if (!$sizeUnitSpec || $sizeUnitSpec['standard'] !== true) {
                            throw new RuntimeException('Enter the measured bottle/can size in a standard unit.');
                        }
                        $conversionFactor = beanstack_convert_quantity(
                            $conversionSize,
                            $sizeUnitSpec['unit'],
                            $unitSpec['unit']
                        );
                    }
                    if ($conversionFactor === null || !is_finite($conversionFactor) || $conversionFactor <= 0) {
                        throw new RuntimeException('These units cannot be converted safely. Enter a measured bottle/can size using a compatible standard unit.');
                    }
                    $newStock = (float)$existingIngredient['current_stock'] * $conversionFactor;
                    $minimumWasEdited = ($_POST['minimum_stock_dirty'] ?? '') === '1';
                    $newMinimum = $minimumWasEdited ? $minimum : $oldMinimum * $conversionFactor;
                    if (!is_finite($newStock) || !is_finite($newMinimum)
                        || $newStock > 9999999999.999999 || $newMinimum > 9999999999.999999) {
                        throw new RuntimeException('The converted quantities exceed the supported inventory range.');
                    }
                    $newStock = (float)beanstack_quantity_for_storage($newStock);
                    $newMinimum = (float)beanstack_quantity_for_storage($newMinimum);
                    $sizeLabel = $conversionSize === null
                        ? 'standard conversion'
                        : beanstack_quantity_for_storage($conversionSize) . ' ' . $conversionSizeUnit . ' per ' . $existingIngredient['unit'];
                    $conversionRemarks = 'Unit Conversion v1; old=' . $existingUnit['unit']
                        . '; new=' . $unitSpec['unit']
                        . '; old_stock=' . beanstack_quantity_for_storage((float)$existingIngredient['current_stock'])
                        . '; size=' . $sizeLabel
                        . '; factor=' . beanstack_quantity_for_storage($conversionFactor) . ' ' . $unitSpec['unit'] . '/' . $existingUnit['unit']
                        . '; new_stock=' . beanstack_quantity_for_storage($newStock)
                        . '; by=' . (int)$_SESSION['user_id'];
                    if (strlen($conversionRemarks) > 255) {
                        throw new RuntimeException('Conversion details exceed the transaction log limit; no changes were saved.');
                    }
                    $batchCheck = $pdo->prepare('SELECT COUNT(*) FROM stock_batches WHERE ingredient_id=?');
                    $batchCheck->execute([$id]);
                    $batchCount = (int)$batchCheck->fetchColumn();
                    $conversionAuditDetails = 'Ingredient ' . $name . ' (ID ' . $id . ') converted from '
                        . beanstack_quantity_for_storage((float)$existingIngredient['current_stock']) . ' '
                        . $existingUnit['unit'] . ' to ' . beanstack_quantity_for_storage($newStock) . ' '
                        . $unitSpec['unit'] . '; factor: ' . $sizeLabel . ' = '
                        . beanstack_quantity_for_storage($conversionFactor) . ' ' . $unitSpec['unit'] . ' per '
                        . $existingUnit['unit'] . '; minimum stock: '
                        . beanstack_quantity_for_storage($oldMinimum) . ' ' . $existingUnit['unit'] . ' to '
                        . beanstack_quantity_for_storage($newMinimum) . ' ' . $unitSpec['unit']
                        . '; user ID: ' . (int)$_SESSION['user_id']
                        . '; batch records preserved unchanged (' . $batchCount . ' batches).';
                    $conversionTransactionRemarks = $conversionRemarks;
                } else {
                    $minimumWasEdited = ($_POST['minimum_stock_dirty'] ?? '') === '1';
                    $newMinimum = $minimumWasEdited ? $minimum : $oldMinimum;
                }
                $stmt = $pdo->prepare("UPDATE ingredients SET name=?,category_id=?,unit=?,current_stock=?,minimum_stock=?,unit_cost=? WHERE id=?");
                $stmt->execute([$name,$category,$unit,$newStock,$newMinimum,$cost,$id]);
                if ($unitChanged) {
                    $conversionTransaction = $pdo->prepare(
                        "INSERT INTO inventory_transactions
                         (ingredient_id,user_id,transaction_type,quantity,remarks)
                         VALUES (?,?,'Adjustment',0,?)"
                    );
                    $conversionTransaction->execute([$id, (int)$_SESSION['user_id'], $conversionTransactionRemarks]);
                }
                $pdo->commit();
            } else {
                $stmt = $pdo->prepare("INSERT INTO ingredients (name,category_id,unit,current_stock,minimum_stock,unit_cost) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$name,$category,$unit,0,$minimum,$cost]);
                $newIngredientId = (int)$pdo->lastInsertId();
                if ($initialStock > 0) {
                    $initialStockRemarks = 'Initial stock recorded during ingredient creation.';
                    beanstack_record_stock_in(
                        $pdo,
                        $newIngredientId,
                        $initialStock,
                        (int)$_SESSION['user_id'],
                        $initialStockRemarks,
                    );
                }
                $pdo->commit();
            }
            $createdIngredientId = $id ?: $newIngredientId;
            $auditDetails = 'Product: ' . $name . ' (ID: ' . $createdIngredientId . ').';
            $auditChanges = [];
            if ($id) {
                $beforeValues = [
                    'Name' => (string)$existingIngredient['name'],
                    'Category' => $oldCategoryName === false ? 'Unknown category' : (string)$oldCategoryName,
                    'Unit' => $existingUnitLabel,
                    'Current stock' => beanstack_quantity_for_storage((float)$existingIngredient['current_stock']) . ' ' . $existingUnitLabel,
                    'Minimum stock' => beanstack_quantity_for_storage($oldMinimum) . ' ' . $existingUnitLabel,
                    'Unit cost' => '₱' . number_format((float)$existingIngredient['unit_cost'], 2, '.', ''),
                ];
                $afterValues = [
                    'Name' => $name,
                    'Category' => (string)$categoryName,
                    'Unit' => $unit,
                    'Current stock' => beanstack_quantity_for_storage($newStock) . ' ' . $unit,
                    'Minimum stock' => beanstack_quantity_for_storage($newMinimum) . ' ' . $unit,
                    'Unit cost' => '₱' . number_format($cost, 2, '.', ''),
                ];
                foreach ($beforeValues as $label => $beforeValue) {
                    $auditChanges[] = [
                        'label' => $label,
                        'before' => $beforeValue,
                        'after' => $afterValues[$label],
                    ];
                }
            }
            if (!$id) {
                $auditDetails .= ' Initial stock: ' . beanstack_quantity_for_storage($initialStock) . ' ' . $unit
                    . '; minimum stock: ' . beanstack_quantity_for_storage($minimum) . ' ' . $unit
                    . '; unit cost: ' . number_format($cost, 2, '.', '') . '.';
            }
            write_audit_log($pdo, $id ? 'Product Updated' : 'Product Created', $auditDetails, $auditChanges);
            if (!$id && $initialStock > 0) {
                write_audit_log(
                    $pdo,
                    'Inventory Transaction',
                    'Stock In · Product: ' . $name . ' (ID: ' . $createdIngredientId . ') · Quantity: '
                        . beanstack_quantity_for_storage($initialStock) . ' ' . $unit
                        . ' · Remarks: Initial stock recorded during ingredient creation.',
                    [[
                        'label' => 'Current stock',
                        'before' => '0 ' . $unit,
                        'after' => beanstack_quantity_for_storage($initialStock) . ' ' . $unit,
                    ]]
                );
            }
            if ($id && $conversionAuditDetails !== '') {
                write_audit_log($pdo, 'Ingredient Unit Converted', $conversionAuditDetails);
            }
            flash($id ? 'Ingredient updated.' : 'Ingredient added.');
            redirect('index.php?page=ingredients');
        }
        if ($action === 'archive_ingredient') {
            require_admin();
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new RuntimeException('Choose a valid ingredient to archive.');
            $pdo->beginTransaction();
            $ingredientStmt = $pdo->prepare('SELECT id,name,archived_at FROM ingredients WHERE id=? FOR UPDATE');
            $ingredientStmt->execute([$id]);
            $ingredient = $ingredientStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ingredient) throw new RuntimeException('Ingredient not found.');
            if ($ingredient['archived_at'] !== null) throw new RuntimeException('This ingredient is already archived.');
            $pdo->prepare('UPDATE ingredients SET archived_at=CURRENT_TIMESTAMP WHERE id=? AND archived_at IS NULL')
                ->execute([$id]);
            $pdo->commit();
            write_audit_log(
                $pdo,
                'Ingredient Archived',
                'Ingredient: ' . $ingredient['name'] . ' (ID: ' . $id . ') archived; stock and historical records retained.'
            );
            flash('Ingredient archived. Stock and history are retained.');
            redirect('index.php?page=ingredients');
        }
        if ($action === 'restore_archived_ingredients' || $action === 'delete_archived_ingredients') {
            require_admin();
            $rawIds = $_POST['ingredient_ids'] ?? null;
            if (!is_array($rawIds) || !$rawIds) {
                throw new RuntimeException('Select at least one archived ingredient.');
            }
            $ingredientIds = [];
            foreach ($rawIds as $rawId) {
                $ingredientId = is_scalar($rawId)
                    ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    : false;
                if ($ingredientId === false) throw new RuntimeException('The selected archive contains an invalid ingredient.');
                $ingredientIds[(int)$ingredientId] = (int)$ingredientId;
            }
            $ingredientIds = array_values($ingredientIds);
            $placeholders = implode(',', array_fill(0, count($ingredientIds), '?'));

            $pdo->beginTransaction();
            if ($action === 'restore_archived_ingredients') {
                $ingredientStmt = $pdo->prepare(
                    "SELECT id,name FROM ingredients
                     WHERE id IN ({$placeholders}) AND archived_at IS NOT NULL
                     ORDER BY id FOR UPDATE"
                );
                $ingredientStmt->execute($ingredientIds);
                $selectedIngredients = $ingredientStmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($selectedIngredients) !== count($ingredientIds)) {
                    throw new RuntimeException('One or more selected ingredients are no longer archived. Refresh the archive list and try again.');
                }
                $pdo->prepare(
                    "UPDATE ingredients SET archived_at=NULL
                     WHERE id IN ({$placeholders}) AND archived_at IS NOT NULL"
                )->execute($ingredientIds);
                $pdo->commit();
                foreach ($selectedIngredients as $selectedIngredient) {
                    write_audit_log(
                        $pdo,
                        'Ingredient Restored',
                        'Ingredient: ' . $selectedIngredient['name'] . ' (ID: ' . (int)$selectedIngredient['id'] . ') restored from archive.'
                    );
                }
                $restoredCount = count($selectedIngredients);
                flash($restoredCount . ' archived ingredient' . ($restoredCount === 1 ? ' restored.' : 's restored.'));
                redirect('index.php?page=ingredients');
            }

            $ingredientStmt = $pdo->prepare(
                "SELECT i.id,i.name,i.current_stock,i.unit,
                        (SELECT COUNT(*) FROM product_recipes r WHERE r.ingredient_id=i.id) AS recipe_count,
                        (SELECT COUNT(*) FROM inventory_transactions t WHERE t.ingredient_id=i.id) AS transaction_count,
                        (SELECT COUNT(*) FROM stock_batches b WHERE b.ingredient_id=i.id) AS batch_count
                 FROM ingredients i
                 WHERE i.id IN ({$placeholders}) AND i.archived_at IS NOT NULL
                 ORDER BY i.id FOR UPDATE"
            );
            $ingredientStmt->execute($ingredientIds);
            $selectedIngredients = $ingredientStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($selectedIngredients) !== count($ingredientIds)) {
                throw new RuntimeException('One or more selected ingredients are no longer archived. Refresh the archive list and try again.');
            }
            $blockedIngredients = [];
            foreach ($selectedIngredients as $selectedIngredient) {
                $reasons = [];
                if ((int)$selectedIngredient['recipe_count'] > 0) {
                    $reasons[] = (int)$selectedIngredient['recipe_count'] . ' recipe reference(s)';
                }
                if ((int)$selectedIngredient['transaction_count'] > 0) {
                    $reasons[] = (int)$selectedIngredient['transaction_count'] . ' transaction(s)';
                }
                if ((int)$selectedIngredient['batch_count'] > 0) {
                    $reasons[] = (int)$selectedIngredient['batch_count'] . ' stock batch(es)';
                }
                if ($reasons) {
                    $blockedIngredients[] = $selectedIngredient['name'] . ' (' . implode(', ', $reasons) . ')';
                }
            }
            if ($blockedIngredients) {
                throw new RuntimeException(
                    'Permanent deletion requires no recipe, transaction, or batch references. '
                        . 'Blocked ingredients: ' . implode('; ', $blockedIngredients) . '.'
                );
            }
            $pdo->prepare(
                "DELETE FROM ingredients
                 WHERE id IN ({$placeholders}) AND archived_at IS NOT NULL"
            )->execute($ingredientIds);
            $pdo->commit();
            foreach ($selectedIngredients as $selectedIngredient) {
                $stockAtDeletion = beanstack_format_inventory_display(
                    $selectedIngredient['current_stock'],
                    (string)$selectedIngredient['unit']
                );
                write_audit_log(
                    $pdo,
                    'Ingredient Deleted',
                    'Archived ingredient: ' . $selectedIngredient['name'] . ' (ID: ' . (int)$selectedIngredient['id']
                        . ') permanently deleted; stock at deletion: ' . $stockAtDeletion['quantity'] . ' '
                        . $stockAtDeletion['unit'] . '; no recipe, transaction, or batch references.'
                );
            }
            $deletedCount = count($selectedIngredients);
            flash($deletedCount . ' archived ingredient' . ($deletedCount === 1 ? ' permanently deleted.' : 's permanently deleted.'));
            redirect('index.php?page=ingredients');
        }
        if ($action === 'transaction') {
            $productId = (int)($_POST['product_id'] ?? 0);
            $returnPage = $_POST['return_page'] ?? 'transactions';
            if (!in_array($returnPage, ['ingredients','transactions','alerts'], true)) $returnPage = 'transactions';
            if ($returnPage === 'ingredients' && ($_POST['transaction_confirmed'] ?? '') !== '1') {
                throw new RuntimeException('Submit this stock transaction before saving.');
            }
            $type = $_POST['transaction_type'] ?? '';
            if ($type === 'Stock Out' && ($_POST['remove_stock_reason'] ?? '') === 'waste') { $type = 'Waste'; }
            $quantity = beanstack_parse_quantity($_POST['quantity'] ?? '', $type === 'Stock Adjustment');
            $quantityUnit = $_POST['quantity_unit'] ?? '';
            $remarks = trim($_POST['remarks'] ?? '');
            $validTypes = ['Stock In','Stock Out','Waste','Stock Adjustment'];
            if (!in_array($type, $validTypes, true)) {
                throw new RuntimeException('Enter a valid quantity. Add Stock, Remove Stock, and Waste must be greater than zero.');
            }
            if (!is_string($quantityUnit) || $quantityUnit === '') {
                throw new RuntimeException('Choose the unit for the entered quantity.');
            }
            if ($type === 'Stock Adjustment') {
                require_admin();
            }
            if ($type === 'Waste' && $remarks === '') {
                throw new RuntimeException('Enter the reason for this waste.');
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM ingredients WHERE id=? AND archived_at IS NULL FOR UPDATE");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) throw new RuntimeException('Ingredient not found or archived. Restore it before recording stock transactions.');
            $quantityInStockUnit = beanstack_convert_quantity($quantity, $quantityUnit, (string)$product['unit']);
            if ($quantityInStockUnit === null) {
                throw new RuntimeException('The entered unit is incompatible with this ingredient. Choose a compatible unit.');
            }
            $oldStock = (float)$product['current_stock'];
            $transactionRecorded = false;
            if ($type === 'Stock Adjustment') {
                $newStock = beanstack_quantity_for_storage($quantityInStockUnit);
                $adjustment = $pdo->prepare(
                    'SELECT CAST(ABS(CAST(? AS DECIMAL(18,6)) - current_stock) AS DECIMAL(18,6)) AS difference,
                            CASE WHEN CAST(? AS DECIMAL(18,6)) > current_stock THEN \'increase\' ELSE \'decrease\' END AS direction
                     FROM ingredients WHERE id=?'
                );
                $adjustment->execute([$newStock, $newStock, $productId]);
                $adjustmentDetails = $adjustment->fetch(PDO::FETCH_ASSOC);
                $loggedQuantity = (string)$adjustmentDetails['difference'];
                if ((float)$loggedQuantity <= 0) throw new RuntimeException('The counted stock matches the current stock; no adjustment is needed.');
                $direction = (string)$adjustmentDetails['direction'];
                $remarks = 'Stock Adjustment (' . $direction . '; actual count: ' . $newStock . ').' . ($remarks !== '' ? ' ' . $remarks : '');
                $pdo->prepare("UPDATE ingredients SET current_stock=? WHERE id=? AND archived_at IS NULL")
                    ->execute([$newStock, $productId]);
            } elseif ($type === 'Stock In') {
                $loggedQuantity = $quantityInStockUnit;
                beanstack_record_stock_in(
                    $pdo,
                    $productId,
                    $quantityInStockUnit,
                    (int)$_SESSION['user_id'],
                    $remarks
                );
                $transactionRecorded = true;
            } else {
                $loggedQuantity = $quantityInStockUnit;
                $updateStock = $pdo->prepare(
                    'UPDATE ingredients
                     SET current_stock=current_stock-?
                     WHERE id=? AND current_stock>=? AND archived_at IS NULL'
                );
                $quantityForStorage = beanstack_quantity_for_storage($quantityInStockUnit);
                $updateStock->execute([$quantityForStorage, $productId, $quantityForStorage]);
                if ($updateStock->rowCount() !== 1) {
                    throw new RuntimeException('Not enough stock available for this transaction.');
                }
            }
            $dbType = $type === 'Stock Adjustment' ? 'Adjustment' : $type;
            $transactionQuantity = $type === 'Stock Adjustment'
                ? (string)$loggedQuantity
                : beanstack_quantity_for_storage((float)$loggedQuantity);
            $exceptionTransactionId = null;
            if (!$transactionRecorded) {
                $pdo->prepare("INSERT INTO inventory_transactions (ingredient_id,user_id,transaction_type,quantity,remarks) VALUES (?,?,?,?,?)")
                    ->execute([$productId,$_SESSION['user_id'],$dbType,$transactionQuantity,$remarks]);
                if (in_array($type, ['Waste','Stock Adjustment'], true)) {
                    $exceptionTransactionId = (int)$pdo->lastInsertId();
                }
            }
            $stockAfterStmt = $pdo->prepare('SELECT current_stock FROM ingredients WHERE id=?');
            $stockAfterStmt->execute([$productId]);
            $newStockValue = $stockAfterStmt->fetchColumn();
            if ($newStockValue === false) {
                throw new RuntimeException('The updated ingredient stock could not be verified.');
            }
            $newStock = (float)$newStockValue;
            $pdo->commit();
            write_audit_log(
                $pdo,
                'Inventory Transaction',
                $type . ' · Product: ' . $product['name'] . ' (ID: ' . $productId . ') · Quantity: '
                    . $loggedQuantity . ($remarks !== '' ? ' · Remarks: ' . $remarks : ''),
                [[
                    'label' => 'Current stock',
                    'before' => beanstack_quantity_for_storage($oldStock) . ' ' . $product['unit'],
                    'after' => beanstack_quantity_for_storage($newStock) . ' ' . $product['unit'],
                ]]
            );
            $notificationRecipientIds = $pdo->query("SELECT id FROM users WHERE role IN ('admin','staff') ORDER BY id")
                ->fetchAll(PDO::FETCH_COLUMN);
            beanstack_sync_inventory_notifications($pdo, array_map('intval', $notificationRecipientIds), $productId);
            if ($exceptionTransactionId !== null && $exceptionTransactionId > 0) {
                $exceptionLabel = $type === 'Waste' ? 'Waste recorded' : 'Stock adjustment recorded';
                beanstack_notify_roles(
                    $pdo,
                    ['admin','staff'],
                    'stock-exception:' . $exceptionTransactionId,
                    'stock',
                    'warning',
                    $exceptionLabel,
                    $product['name'] . ': ' . beanstack_format_quantity((float)$loggedQuantity) . ' '
                        . $product['unit'] . ' · ' . trim($remarks),
                    'reports'
                );
            }
            $transactionMessage = $type === 'Stock In' ? 'Stock added.' : ($type === 'Waste' ? 'Waste recorded.' : ($type === 'Stock Adjustment' ? 'Stock adjustment saved successfully.' : 'Stock removed.'));
            flash($transactionMessage);
            if ($beanStackInventoryJsonRequest) {
                if (ob_get_level() > 0) ob_end_clean();
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode(['success' => true, 'message' => $transactionMessage]);
                exit;
            }
            redirect('index.php?page=' . $returnPage);
        }
