<?php require __DIR__ . '/../includes/page-data/recipes.php'; ?>
<?php if (is_staff()): ?>
<div class="page-heading recipe-page-heading">
  <div><span class="eyebrow">ORDER PREPARATION</span><h1>Recipe Library</h1><p>Browse recipes, check ingredient availability, and view preparation details.</p></div>
</div>
<section class="recipe-overview" aria-label="Recipe overview">
  <button type="button" class="recipe-overview-card active" data-staff-summary-filter="all" aria-pressed="true">
    <span class="recipe-overview-icon">▤</span><span class="recipe-overview-copy"><small>Catalog Products</small><strong><?= $counts['catalog'] ?></strong><span>Total products in the recipe library.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-staff-summary-filter="published" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-published">✓</span><span class="recipe-overview-copy"><small>Available</small><strong><?= $counts['available'] ?></strong><span>Recipes ready for ordering.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-staff-summary-filter="no_recipe" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-draft">＋</span><span class="recipe-overview-copy"><small>Needs Recipe</small><strong><?= $counts['no_recipe'] ?></strong><span>Products without a configured recipe.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-staff-summary-filter="incomplete" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-incomplete">!</span><span class="recipe-overview-copy"><small>Needs Attention</small><strong><?= $counts['attention'] ?></strong><span>Recipes requiring correction.</span></span>
  </button>
</section>

<section class="recipe-library recipe-staff-library" aria-labelledby="recipeLibraryTitle">
  <div class="recipe-library-heading"><div><span class="eyebrow">CATALOG</span><h2 id="recipeLibraryTitle">Recipe library</h2><p>View recipe details and ingredient availability for each product.</p></div><span class="recipe-library-count" id="staffRecipeCount"><?= $counts['catalog'] ?> products</span></div>
  <div class="recipe-library-toolbar">
    <label class="recipe-library-search-wrap"><span aria-hidden="true">⌕</span><input type="search" id="staffRecipeSearch" placeholder="Search products or ingredients..." aria-label="Search products or ingredients"></label>
    <label class="recipe-category-filter" for="staffRecipeCategoryFilter"><span>Category</span>
      <select class="recipe-control recipe-category-select" id="staffRecipeCategoryFilter">
        <option value="">All Categories</option>
        <?php foreach ($staffRecipeCategories as $category): ?>
          <option value="<?= e(mb_strtolower($category)) ?>"><?= e($category) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="button" class="btn btn-small btn-outline recipe-clear-filters" id="clearStaffRecipeFilters">Clear Filters</button>
  </div>
  <?php if (!$productState): ?>
    <div class="recipe-library-empty"><h3>No recipes available</h3><p>There are no catalog products to display.</p></div>
  <?php else: ?>
    <div class="recipe-card-grid" id="staffRecipeCardGrid">
      <?php foreach ($productState as $productId => $product):
          $searchText = mb_strtolower($product['name'] . ' ' . $product['category_label'] . ' ' . implode(' ', array_column($product['lines'], 'name')));
          $statusLabel = $recipeDisplayStatus($product);
          $cardStatusLabel = ['published' => 'Published', 'draft' => 'Draft', 'incomplete' => 'Incomplete', 'no_recipe' => 'No Recipe'][$product['status']] ?? 'Draft';
      ?>
        <article class="recipe-card recipe-visual-card" data-staff-recipe-card data-name="<?= e(mb_strtolower($product['name'])) ?>" data-status="<?= e($product['status']) ?>" data-display-status="<?= e(strtolower($statusLabel)) ?>" data-category="<?= e(mb_strtolower($product['category_label'])) ?>" data-search="<?= e($searchText) ?>" tabindex="0" role="group" aria-label="Recipe card for <?= e($product['name']) ?>">
          <button type="button" class="recipe-card-open" data-staff-view-recipe="<?= (int)$productId ?>" aria-label="View recipe details for <?= e($product['name']) ?>">
            <span class="recipe-card-image-wrap"><img class="recipe-card-image" src="<?= e($product['image_url'] ?? 'assets/recipe-placeholder.svg') ?>" alt="<?= $product['image_url'] ? e($product['name']) : 'No recipe image available' ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/recipe-placeholder.svg'"></span>
            <span class="recipe-card-visual-copy"><strong><?= e($product['name']) ?></strong><span class="recipe-card-category"><?= e($product['category_label']) ?></span><span class="recipe-card-description"><?= (int)$product['ingredient_count'] ?> ingredient<?= (int)$product['ingredient_count'] === 1 ? '' : 's' ?></span></span>
            <span class="recipe-status status-<?= e($product['status']) ?>"><?= e($cardStatusLabel) ?></span>
          </button>
          <div class="recipe-card-price-row">
            <p class="recipe-card-price <?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'is-unpriced' : '' ?>" aria-label="Selling price: <?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'not set' : '₱' . number_format((float)$product['unit_price'], 2) ?>"><?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'Price not set' : '₱' . number_format((float)$product['unit_price'], 2) ?></p>
            <?php if ($product['availability_issues']): ?><span class="recipe-stock-warning-icon <?= $product['availability']==='unavailable'?'is-unavailable':'is-low' ?>" role="img" aria-label="Stock warning: <?= e($product['availability_summary']) ?>" title="Stock warning: <?= e($product['availability_summary']) ?>">⚠</span><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="recipe-library-empty" id="staffRecipeNoResults" hidden><h3>No matching recipes</h3><p>Try a different search or category.</p></div>
  <?php endif; ?>
</section>
<div class="staff-recipe-modal-backdrop" id="staffRecipeViewModal" role="dialog" aria-modal="true" aria-labelledby="staffRecipeViewTitle" aria-hidden="true">
  <section class="staff-recipe-modal">
    <header><div><span class="eyebrow">RECIPE DETAILS</span><h2 id="staffRecipeViewTitle">Recipe</h2><p id="staffRecipeViewSubtitle"></p></div><button type="button" class="icon-button" data-staff-close-modal aria-label="Close recipe details">×</button></header>
    <div class="staff-recipe-view-price"><span>Selling price</span><strong id="staffRecipeViewPrice">Price not set</strong></div>
    <p class="staff-recipe-stock-warning" id="staffRecipeViewStockWarning" role="status" hidden></p>
    <img class="staff-recipe-modal-image" id="staffRecipeViewImage" src="assets/recipe-placeholder.svg" alt="No recipe image available">
    <div class="staff-recipe-modal-body"><div id="staffRecipeIngredients"></div></div>
    <footer><button type="button" class="btn btn-outline" data-staff-close-modal>Close</button></footer>
  </section>
</div>

<script>
const recipeDetails = <?= json_encode($staffRecipeDetails, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="assets/js/recipes-staff.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/recipes-staff.js') ?>"></script>
<?php return; endif; ?>
<?php require_admin(); ?>
<div class="page-heading recipe-page-heading">
  <div><span class="eyebrow">PRODUCT SETUP</span><h1>Product Recipes</h1><p>Manage recipes and confirm which products are ready for ordering.</p></div>
  <button type="button" class="btn recipe-create-button" id="createRecipeButton"><span aria-hidden="true">＋</span> Create Recipe</button>
</div>

<section class="recipe-overview" aria-label="Recipe overview">
  <button type="button" class="recipe-overview-card active" data-summary-filter="all" aria-pressed="true">
    <span class="recipe-overview-icon">▤</span><span class="recipe-overview-copy"><small>Catalog Products</small><strong><?= $counts['catalog'] ?></strong><span>Total products in the recipe library.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-summary-filter="published" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-published">✓</span><span class="recipe-overview-copy"><small>Available</small><strong><?= $counts['available'] ?></strong><span>Recipes ready for ordering.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-summary-filter="no_recipe" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-draft">＋</span><span class="recipe-overview-copy"><small>Needs Recipe</small><strong><?= $counts['no_recipe'] ?></strong><span>Products without a configured recipe.</span></span>
  </button>
  <button type="button" class="recipe-overview-card" data-summary-filter="incomplete" aria-pressed="false">
    <span class="recipe-overview-icon recipe-icon-incomplete">!</span><span class="recipe-overview-copy"><small>Needs Attention</small><strong><?= $counts['attention'] ?></strong><span>Recipes requiring correction.</span></span>
  </button>
</section>

<section class="recipe-library" aria-labelledby="recipeLibraryTitle">
  <div class="recipe-library-heading"><div><span class="eyebrow">CATALOG</span><h2 id="recipeLibraryTitle">Recipe library</h2><p>View and manage recipe details for each product.</p></div><span class="recipe-library-count" id="recipeLibraryCount"><?= $counts['catalog'] ?> products</span></div>
  <div class="recipe-library-toolbar">
    <label class="recipe-library-search-wrap"><span aria-hidden="true">⌕</span><input type="search" id="recipeLibrarySearch" placeholder="Search products or ingredients…" aria-label="Search products or ingredients"></label>
    <div class="recipe-filter-tabs" role="group" aria-label="Filter recipes">
      <button type="button" class="active" data-recipe-filter="all" aria-pressed="true">All Recipes</button>
      <button type="button" data-recipe-filter="published" aria-pressed="false">Available</button>
      <button type="button" data-recipe-filter="draft" aria-pressed="false">Draft</button>
      <button type="button" data-recipe-filter="no_recipe" aria-pressed="false">No Recipe</button>
    </div>
    <?php if ($recipeCategoryAvailable): ?>
    <label class="recipe-category-filter" for="recipeCategoryFilter"><span>Category</span>
      <select class="recipe-control recipe-category-select" id="recipeCategoryFilter">
        <option value="">All Categories</option>
        <?php foreach ($availableRecipeCategories as $category): ?><option value="<?= e(mb_strtolower($category)) ?>"><?= e($category) ?></option><?php endforeach; ?>
      </select>
    </label>
    <?php endif; ?>
    <button type="button" class="btn btn-small btn-outline recipe-clear-filters" id="clearRecipeFilters">Clear Filters</button>
  </div>
  <?php if (!$recipeProducts): ?>
    <div class="recipe-library-empty"><span>▤</span><h3>Your recipe library is empty</h3><p>Products will appear here once they are added to the catalog.</p></div>
  <?php else: ?>
    <div class="recipe-card-grid" id="recipeCardGrid">
      <?php foreach ($productState as $productId => $product):
          $priceMissing = $product['unit_price'] === null || (float)$product['unit_price'] <= 0;
          $statusLabel = $priceMissing && $product['valid'] ? 'Price missing' : $recipeDisplayStatus($product);
          $cardStatusLabel = $priceMissing && $product['valid']
              ? 'Price missing'
              : (['published' => 'Published', 'draft' => 'Draft', 'incomplete' => 'Incomplete', 'no_recipe' => 'No Recipe'][$product['status']] ?? 'Draft');
          $cardStatusClass = $priceMissing && $product['valid'] ? 'incomplete' : $product['status'];
          $lineCount = (int)$product['ingredient_count'];
          $categoryLabel = !$recipeCategoryAvailable
              ? 'Category setup required'
              : ($product['category'] ?: 'Uncategorized');
          $searchText = mb_strtolower($product['name'] . ' ' . $categoryLabel . ' ' . implode(' ', array_column($product['lines'], 'name')));
      ?>
        <article class="recipe-card recipe-visual-card" data-recipe-card data-card-product-id="<?= (int)$productId ?>" data-name="<?= e(mb_strtolower($product['name'])) ?>" data-category="<?= e(mb_strtolower((string)($product['category'] ?? ''))) ?>" data-status="<?= e($product['status']) ?>" data-display-status="<?= e(strtolower($statusLabel)) ?>" data-search="<?= e($searchText) ?>" tabindex="0" role="group" aria-label="Recipe card for <?= e($product['name']) ?>">
          <button type="button" class="recipe-card-open" data-view-recipe="<?= $productId ?>" aria-label="View recipe details for <?= e($product['name']) ?>">
            <span class="recipe-card-image-wrap"><img class="recipe-card-image" src="<?= e($product['image_url'] ?? 'assets/recipe-placeholder.svg') ?>" alt="<?= $product['image_url'] ? e($product['name']) : 'No recipe image available' ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/recipe-placeholder.svg'"></span>
            <span class="recipe-card-visual-copy"><strong><?= e($product['name']) ?></strong><span class="recipe-card-category"><?= e($categoryLabel) ?></span><span class="recipe-card-description"><?= $lineCount ? e($lineCount . ' ingredient' . ($lineCount === 1 ? '' : 's')) : 'No ingredients added yet' ?></span></span>
            <span class="recipe-status status-<?= e($cardStatusClass) ?>"><?= e($cardStatusLabel) ?></span>
          </button>
          <div class="recipe-card-price-row">
            <p class="recipe-card-price <?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'is-unpriced' : '' ?>" aria-label="Selling price: <?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'not set' : '₱' . number_format((float)$product['unit_price'], 2) ?>"><?= $product['unit_price'] === null || (float)$product['unit_price'] <= 0 ? 'Price not set' : '₱' . number_format((float)$product['unit_price'], 2) ?></p>
            <?php if ($product['availability_issues']): ?><span class="recipe-stock-warning-icon <?= $product['availability']==='unavailable'?'is-unavailable':'is-low' ?>" role="img" aria-label="Stock warning: <?= e($product['availability_summary']) ?>" title="Stock warning: <?= e($product['availability_summary']) ?>">⚠</span><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="recipe-library-empty" id="recipeLibraryNoResults" hidden><span>⌕</span><h3>No matching products</h3><p>Try a different search or filter.</p><button class="btn btn-small btn-outline" type="button" id="resetRecipeFilters">Show all products</button></div>
  <?php endif; ?>
</section>

<div class="recipe-modal-backdrop" id="recipeEditorModal" role="dialog" aria-modal="true" aria-labelledby="recipeEditorTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-editor-modal">
    <form method="post" id="recipeForm" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_recipe">
      <input type="hidden" name="product_id" id="recipeProductId">
      <input type="hidden" name="recipe_mode" id="recipeMode" value="create">
      <input type="hidden" name="recipe_intent" id="recipeIntent">
      <div class="recipe-modal-heading"><div><span class="eyebrow">PRODUCT SETUP</span><h2 id="recipeEditorTitle">Create Recipe</h2><p id="recipeEditorSubtitle">Enter recipe details, ingredients, and selling price, then review before saving.</p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close recipe editor">×</button></div>
      <div class="recipe-editor-body">
        <div class="recipe-inline-message" id="recipeMessage" role="status" aria-live="polite" hidden></div>
        <section class="recipe-modal-section">
          <div class="recipe-modal-section-heading"><span>01</span><div><h3>Recipe information</h3><p>Create a recipe for a catalog product or add a new product by name.</p></div></div>
          <label class="recipe-field-label" for="recipeProductSearch">Recipe Name
            <input type="text" class="recipe-control" id="recipeProductSearch" name="recipe_name" list="recipeProductOptions" placeholder="Enter a recipe name..." autocomplete="off" maxlength="120" required aria-required="true" aria-describedby="recipeProductError">
            <datalist id="recipeProductOptions"><?php foreach ($recipeProducts as $product): ?><option value="<?= e($product['name']) ?>" data-product-id="<?= (int)$product['id'] ?>"></option><?php endforeach; ?></datalist>
            <small class="recipe-name-help" id="recipeNameHelp">Existing products stay linked to POS. Enter a selling price before saving the recipe.</small>
            <small class="recipe-field-error" id="recipeProductError" role="alert" hidden>Enter a recipe name up to 120 characters.</small>
          </label>
          <div class="recipe-field-label" id="recipeCategoryField">Category
            <?php if ($recipeCategoryAvailable): ?>
              <div class="recipe-category-editor-row">
                <select class="recipe-control recipe-category-select recipe-editor-category-select" id="recipeCategory" name="recipe_category" aria-label="Recipe category" aria-describedby="recipeCategoryError" required>
                  <option value="">Choose a category</option>
                  <?php foreach (beanstack_recipe_categories() as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?>
                </select>
                <?php if (is_admin()): ?><button type="button" class="btn btn-outline recipe-manage-categories" id="openRecipeCategoryManager">Manage Categories</button><?php endif; ?>
              </div>
              <small id="recipeCategoryHelp">Choose one category for this recipe.</small>
            <?php else: ?>
              <input type="hidden" id="recipeCategory" name="recipe_category" disabled>
              <p class="recipe-help" id="recipeCategoryHelp">Categories are unavailable until the approved products.category migration is applied.</p>
            <?php endif; ?>
            <small class="recipe-field-error" id="recipeCategoryError" role="alert" hidden>Choose a recipe category.</small>
          </div>
          <div class="recipe-modal-fields recipe-yield-price-fields">
            <label class="recipe-field-label recipe-yield-field" for="recipeYield"><span>Servings produced</span>
              <span class="recipe-yield-control"><input class="recipe-control" type="number" id="recipeYield" name="recipe_yield" min="0.000001" step="any" value="1" inputmode="decimal" required><span>serving(s)</span></span>
              <small>Ingredient amounts are divided by this yield and stored per serving.</small>
              <small class="recipe-field-error" id="recipeYieldError" hidden>Enter a valid yield greater than zero.</small>
            </label>
            <label class="recipe-field-label recipe-selling-price-field" for="recipeSellingPrice"><span>Selling price (₱) <b>*</b></span>
              <input class="recipe-control" type="text" id="recipeSellingPrice" name="unit_price" maxlength="13" inputmode="decimal" autocomplete="off" required aria-required="true" aria-describedby="recipeSellingPriceHelp recipeSellingPriceError">
              <small id="recipeSellingPriceHelp">Enter the actual customer price. Existing product prices are prefilled.</small>
              <small class="recipe-field-error" id="recipeSellingPriceError" role="alert" hidden>Enter a selling price greater than zero with no more than two decimal places.</small>
            </label>
          </div>
          <section class="recipe-image-editor" aria-labelledby="recipeImageEditorTitle">
            <div class="recipe-modal-section-heading"><span>IMG</span><div><h3 id="recipeImageEditorTitle">Recipe image</h3><p>Use a real product photo uploaded by an administrator. No image is required.</p></div></div>
            <div class="recipe-image-editor-row">
              <div class="recipe-image-preview-wrap">
                <img class="recipe-image-preview" id="recipeImagePreview" src="assets/recipe-placeholder.svg" alt="No recipe image selected">
                <button type="button" class="recipe-image-remove" id="removeRecipeImage" title="Remove image" aria-label="Remove image" disabled>×</button>
              </div>
              <div class="recipe-image-editor-actions">
                <input type="hidden" name="recipe_image_action" id="recipeImageAction" value="keep">
                <label class="btn btn-outline recipe-image-upload-button" for="recipeImageInput">Upload Image<input type="file" id="recipeImageInput" name="recipe_image" accept="image/jpeg,image/png,image/webp" hidden></label>
                <button type="button" class="btn btn-outline" id="cropRecipeImage" disabled>Crop</button>
                <button type="button" class="btn btn-outline" id="keepRecipeImage" hidden>Keep Existing Image</button>
                <small id="recipeImageHelp">JPG, PNG, or WEBP · maximum 5 MB. Image preview is shown before saving.</small>
                <small class="recipe-field-error" id="recipeImageError" role="alert" hidden></small>
              </div>
            </div>
          </section>
          <div class="recipe-existing-warning" id="existingRecipeWarning" hidden><strong>This product already has a recipe.</strong><span id="existingRecipeWarningText">Choose Edit Recipe to change its saved ingredients.</span></div>
        </section>
        <section class="recipe-modal-section">
          <div class="recipe-modal-section-heading"><span>02</span><div><h3>Ingredients</h3><p>Inventory stock is informational; order confirmation verifies availability from current ingredient stock.</p></div><span class="recipe-line-counter" id="recipeLineCounter">0 ingredients</span></div>
          <div class="recipe-ingredient-picker">
            <label class="recipe-field-label" for="ingredientSearch">Add Ingredient</label>
            <div class="recipe-picker-row"><input type="search" class="recipe-control" id="ingredientSearch" placeholder="Search ingredients by name or unit..." autocomplete="off" aria-controls="ingredientPickerResults" aria-describedby="ingredientPickerMessage"><button type="button" class="btn btn-outline" id="clearIngredientSearch">Clear</button></div>
            <div class="recipe-picker-results" id="ingredientPickerResults" role="list" aria-label="Available ingredients"></div>
            <p class="recipe-picker-message" id="ingredientPickerMessage" role="status" aria-live="polite"></p>
            <p class="recipe-help">Only compatible units convert (g/kg and ml/L). Bottle, can, pack, and box quantities are not converted to other units.</p>
          </div>
          <label class="recipe-field-label recipe-added-search" id="recipeAddedSearchWrap" for="recipeAddedSearch" hidden>
            <span class="visually-hidden">Search added ingredients</span>
            <input type="search" class="recipe-control" id="recipeAddedSearch" placeholder="Filter added ingredients..." autocomplete="off">
          </label>
          <div class="recipe-ingredient-rows" id="recipeRows" role="list" aria-label="Recipe ingredients"></div>
          <div class="recipe-empty-state" id="recipeRowsEmpty"><span>＋</span><strong>No ingredients added</strong><p>Search your inventory above and add the ingredients for this recipe.</p></div>
        </section>
      </div>
      <div class="recipe-sticky-footer">
        <button type="button" class="btn btn-outline" data-close-recipe-modal>Cancel</button>
        <div class="recipe-footer-right"><button type="button" class="btn btn-outline recipe-save-draft" id="saveRecipeDraftFromEditor">Save as Draft</button><button type="button" class="btn" id="reviewRecipeStep">Review Recipe</button></div>
      </div>
    </form>
  </section>
</div>

<?php if (is_admin() && $recipeCategoryAvailable): ?>
<div class="recipe-modal-backdrop" id="recipeCategoryManagerModal" role="dialog" aria-modal="true" aria-labelledby="recipeCategoryManagerTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-category-manager-modal">
    <div class="recipe-modal-heading">
      <div><span class="eyebrow">ADMIN CATALOG</span><h2 id="recipeCategoryManagerTitle">Manage recipe categories</h2><p>Add, rename, or remove categories that are not assigned to a catalog product.</p></div>
      <button type="button" class="icon-button" data-close-recipe-modal aria-label="Close category manager">×</button>
    </div>
    <div class="recipe-category-manager-content">
      <div class="recipe-inline-message" id="recipeCategoryManagerMessage" role="status" aria-live="polite" hidden></div>
      <div class="recipe-category-delete-confirm" id="recipeCategoryDeleteConfirm" hidden>
        <span id="recipeCategoryDeleteMessage">Delete this unused category?</span>
        <div><button type="button" class="btn btn-outline" id="cancelRecipeCategoryDelete">Cancel</button><button type="button" class="btn recipe-danger-button" id="confirmRecipeCategoryDelete">Delete</button></div>
      </div>
      <div class="recipe-category-manager-list" id="recipeCategoryManagerList"></div>
      <form id="recipeCategoryManagerForm" novalidate>
        <input type="hidden" name="action" value="manage_recipe_category">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="category_operation" id="recipeCategoryOperation" value="add">
        <input type="hidden" name="category_id" id="recipeCategoryId">
        <label class="recipe-field-label" for="recipeCategoryName">Category name
          <input class="recipe-control" type="text" name="category_name" id="recipeCategoryName" maxlength="30" autocomplete="off" placeholder="Enter a category name" required>
          <small class="recipe-field-error" id="recipeCategoryManagerError" role="alert" hidden>Enter a category name up to 30 characters.</small>
        </label>
        <div class="recipe-category-manager-actions">
          <button type="button" class="btn btn-outline" data-close-recipe-modal>Close</button>
          <span></span>
          <button type="button" class="btn btn-outline" id="cancelRecipeCategoryEdit" hidden>Cancel Edit</button>
          <button type="submit" class="btn" id="saveRecipeCategory">Add Category</button>
        </div>
      </form>
    </div>
  </section>
</div>
<?php endif; ?>

<div class="recipe-modal-backdrop" id="recipeSummaryModal" role="dialog" aria-modal="true" aria-labelledby="recipeSummaryTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-summary-modal">
    <div class="recipe-modal-heading"><div><span class="eyebrow">FINAL REVIEW</span><h2 id="recipeSummaryTitle">Review recipe</h2><p id="recipeSummaryNote">Confirm the recipe details before saving.</p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close recipe summary">×</button></div>
    <div class="recipe-summary-body">
      <div class="recipe-inline-message" id="recipeSummaryMessage" role="status" aria-live="polite" hidden></div>
      <div class="recipe-summary-product"><img id="recipeSummaryImage" src="assets/recipe-placeholder.svg" alt="No recipe image available"><div><h3 id="recipeSummaryName">Recipe name</h3><p id="recipeSummaryCategory"></p><strong id="recipeSummaryPrice"></strong></div></div>
      <div class="recipe-modal-section-heading"><span>02</span><div><h3>Ingredients</h3><p>Per-serving quantities from this recipe.</p></div></div>
      <div class="recipe-review-summary" id="recipeReviewSummary"></div>
    </div>
    <div class="recipe-modal-actions recipe-summary-actions"><button type="button" class="btn btn-outline" id="backToRecipeEditor">Back</button><span></span><button type="button" class="btn btn-outline recipe-save-draft" id="saveRecipeDraft">Save as Draft</button><button type="button" class="btn recipe-publish-button" id="publishRecipe">Confirm</button></div>
  </section>
</div>

<div class="recipe-modal-backdrop" id="recipeImageCropModal" role="dialog" aria-modal="true" aria-labelledby="recipeImageCropTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-crop-modal">
    <div class="recipe-modal-heading">
      <div><span class="eyebrow">IMAGE POSITION</span><h2 id="recipeImageCropTitle">Crop recipe image</h2><p>Drag the image to position it, then adjust the zoom and crop ratio.</p></div>
      <button type="button" class="icon-button" data-close-recipe-modal aria-label="Close image crop editor">×</button>
    </div>
    <div class="recipe-crop-content">
      <div class="recipe-crop-workspace"><canvas id="recipeCropCanvas" aria-label="Drag to reposition the recipe image"></canvas></div>
      <div class="recipe-crop-controls">
        <label class="recipe-crop-control" for="recipeCropRatio">Crop ratio
          <select class="recipe-control" id="recipeCropRatio"><option value="4:3">4:3 · Recipe cards</option><option value="1:1">1:1 · Square</option></select>
        </label>
        <label class="recipe-crop-control" for="recipeCropZoom">Zoom
          <input class="recipe-control" type="range" id="recipeCropZoom" min="1" max="3" step="0.01" value="1">
        </label>
        <div class="recipe-crop-preview-wrap"><span>Final crop preview</span><canvas id="recipeCropPreview" aria-label="Preview of the final crop"></canvas></div>
      </div>
      <p class="recipe-crop-message" id="recipeCropMessage" role="status" aria-live="polite" hidden></p>
    </div>
    <div class="recipe-modal-actions recipe-crop-actions">
      <button type="button" class="btn btn-outline" id="resetRecipeCrop">Reset</button>
      <span></span>
      <button type="button" class="btn btn-outline" data-close-recipe-modal>Cancel</button>
      <button type="button" class="btn" id="applyRecipeCrop">Apply Crop</button>
    </div>
  </section>
</div>

<div class="recipe-modal-backdrop" id="recipeViewModal" role="dialog" aria-modal="true" aria-labelledby="recipeViewTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-view-modal">
    <div class="recipe-modal-heading"><div><span class="eyebrow">RECIPE DETAILS</span><h2 id="recipeViewTitle">Recipe</h2><p id="recipeViewSubtitle"></p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close recipe details">×</button></div>
    <div class="recipe-view-price"><span>Selling price</span><strong id="recipeViewPrice">Price not set</strong></div>
    <img class="recipe-view-image" id="recipeViewImage" src="assets/recipe-placeholder.svg" alt="No recipe image available">
    <div class="recipe-view-meta" id="recipeViewMeta"></div>
    <div class="recipe-view-stock-warning" id="recipeViewStockWarning" role="status" hidden></div>
    <div class="recipe-view-ingredients" id="recipeViewIngredients"></div>
    <div class="recipe-view-empty" id="recipeViewEmpty" hidden>No recipe has been created for this product yet.</div>
    <div class="recipe-modal-actions recipe-view-actions">
      <button type="button" class="btn btn-outline" data-close-recipe-modal>Close</button>
      <div class="recipe-view-action-group" role="group" aria-label="Recipe actions">
        <button type="button" class="btn" id="editFromRecipeView">Edit Recipe</button>
        <button type="button" class="btn btn-outline" id="duplicateFromRecipeView" data-duplicate-recipe>Duplicate</button>
        <button type="button" class="btn btn-outline" id="publicationFromRecipeView" data-publication-action>Activate</button>
        <button type="button" class="btn recipe-danger-button" id="deleteFromRecipeView" data-delete-recipe>Delete recipe</button>
      </div>
    </div>
  </section>
</div>

<div class="recipe-modal-backdrop" id="deleteRecipeModal" role="dialog" aria-modal="true" aria-labelledby="deleteRecipeTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-confirm-card">
    <div class="recipe-modal-heading"><div><span class="eyebrow">CONFIRM ACTION</span><h2 id="deleteRecipeTitle">Delete this recipe?</h2><p id="deleteRecipeDescription"></p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close delete confirmation">×</button></div>
    <p class="recipe-delete-name" id="deleteRecipeProductName"></p>
    <form method="post" id="deleteRecipeForm"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_recipe"><input type="hidden" name="product_id" id="deleteRecipeProductId"><div class="recipe-modal-actions"><button type="button" class="btn btn-outline" data-close-recipe-modal>Cancel</button><button type="submit" class="btn recipe-danger-button">Delete Recipe</button></div></form>
  </section>
</div>

<div class="recipe-modal-backdrop" id="publicationModal" role="dialog" aria-modal="true" aria-labelledby="publicationTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-confirm-card">
    <div class="recipe-modal-heading"><div><span class="eyebrow">RECIPE AVAILABILITY</span><h2 id="publicationTitle">Update recipe status?</h2><p id="publicationDescription"></p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close confirmation">×</button></div>
    <form method="post" id="publicationForm"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="set_recipe_publication"><input type="hidden" name="product_id" id="publicationProductId"><input type="hidden" name="recipe_status" id="publicationStatus"><div class="recipe-modal-actions"><button type="button" class="btn btn-outline" data-close-recipe-modal>Cancel</button><button type="submit" class="btn" id="publicationConfirmButton">Confirm</button></div></form>
  </section>
</div>

<div class="recipe-modal-backdrop" id="duplicateRecipeModal" role="dialog" aria-modal="true" aria-labelledby="duplicateRecipeTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-confirm-card">
    <div class="recipe-modal-heading"><div><span class="eyebrow">DUPLICATE RECIPE</span><h2 id="duplicateRecipeTitle">Choose a product</h2><p id="duplicateRecipeDescription"></p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close duplicate recipe">×</button></div>
    <label class="recipe-field-label" for="duplicateTargetProduct">Target product
      <select class="recipe-control" id="duplicateTargetProduct"><option value="">Choose a different product</option><?php foreach ($recipeProducts as $product): ?><option value="<?= (int)$product['id'] ?>"><?= e($product['name']) ?></option><?php endforeach; ?></select>
    </label>
    <p class="recipe-existing-warning" id="duplicateTargetWarning" hidden>Target already has a recipe; saving replaces it.</p>
    <div class="recipe-modal-actions"><button type="button" class="btn btn-outline" data-close-recipe-modal>Cancel</button><button type="button" class="btn" id="duplicateRecipeContinue" disabled>Continue</button></div>
  </section>
</div>

<div class="recipe-modal-backdrop" id="overwriteRecipeModal" role="dialog" aria-modal="true" aria-labelledby="overwriteRecipeTitle" aria-hidden="true">
  <section class="recipe-modal-card recipe-confirm-card">
    <div class="recipe-modal-heading"><div><span class="eyebrow">REPLACE EXISTING RECIPE</span><h2 id="overwriteRecipeTitle">This product already has a recipe</h2><p>Saving will replace its current ingredient list. Previously confirmed orders and their recorded deductions are not changed.</p></div><button type="button" class="icon-button" data-close-recipe-modal aria-label="Close replacement confirmation">×</button></div>
    <div class="recipe-modal-actions"><button type="button" class="btn btn-outline" data-close-recipe-modal>Go Back</button><button type="button" class="btn" id="confirmRecipeOverwrite">Replace Recipe</button></div>
  </section>
</div>

<script>
window.beanStackRecipeData = <?= json_encode(
    [
        'products' => $recipeEditorData,
        'ingredients' => $ingredientClientData,
        'units' => $clientUnitSpecs,
        'recipeCategories' => beanstack_recipe_categories(),
        'recipeCategoryRecords' => $recipeCategoryManagementData,
        'recipeCategoryAvailable' => $recipeCategoryAvailable,
    ],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;
</script>


<script src="assets/js/recipes-admin.js?v=<?= (int)filemtime(__DIR__ . '/../assets/js/recipes-admin.js') ?>"></script>
