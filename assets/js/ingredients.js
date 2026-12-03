/** Implements inventory filtering, category management, stock actions, and archives. */
(function () {
  var search = document.getElementById('ingredientsearch');
  var clear = document.getElementById('clearingredientsearch');
  var categoryFilters = document.getElementById('ingredientCategoryFilters');
  var categorySearch = document.getElementById('ingredientCategorySearch');
  var categoryPicker = document.getElementById('ingredientCategoryPicker');
  var categoryTrigger = document.getElementById('ingredientCategoryTrigger');
  var categoryPopover = document.getElementById('ingredientCategoryPopover');
  var categorySelection = document.getElementById('ingredientCategorySelection');
  var categoryNoMatches = document.getElementById('ingredientCategoryNoMatches');
  var count = document.getElementById('productResultCount');
  var sortControl = document.getElementById('ingredientSort');
  var summaryCards = Array.prototype.slice.call(
    document.querySelectorAll('.ingredient-summary-card[data-stock-filter]'),
  );
  var table = document.getElementById('ingredientsDataTable');
  if (search && clear && categoryFilters && count && table) {
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-stock-status]'));
    var categoryChips = Array.prototype.slice.call(
      categoryFilters.querySelectorAll('[data-category-filter]'),
    );
    var noResults = document.getElementById('productNoResults');
    var activeStatus = 'all';
    var activeCategory = 'all';
    rows.forEach(function (row, index) {
      row.ingredientOriginalIndex = index;
    });
    var initialParams = new URLSearchParams(window.location.search);
    var initialSearch = initialParams.get('search');
    var initialStockFilter = initialParams.get('stock_filter');
    if (initialSearch !== null) search.value = initialSearch;
    if (
      summaryCards.some(function (card) {
        return card.dataset.stockFilter === initialStockFilter;
      })
    ) {
      activeStatus = initialStockFilter;
    }
    if (
      categoryChips.some(function (chip) {
        return chip.dataset.categoryFilter === initialParams.get('category');
      })
    ) {
      activeCategory = initialParams.get('category');
    }
    /** Filters category chips and refreshes the selected-category label. */
    function updateCategoryOptions() {
      var chips = Array.prototype.slice.call(
        categoryFilters.querySelectorAll('[data-category-filter]'),
      );
      var categories = chips.filter(function (chip) {
        return chip.dataset.categoryFilter !== 'all';
      });
      var query = categorySearch ? categorySearch.value.trim().toLocaleLowerCase() : '';
      var matches = categories.filter(function (chip) {
        return chip.textContent.trim().toLocaleLowerCase().indexOf(query) !== -1;
      });
      chips.forEach(function (chip) {
        var isAll = chip.dataset.categoryFilter === 'all';
        chip.hidden = !isAll && !matches.includes(chip);
      });
      var selectedChip = chips.find(function (chip) {
        return chip.dataset.categoryFilter === activeCategory;
      });
      if (categorySelection)
        categorySelection.textContent = selectedChip
          ? selectedChip.textContent.trim()
          : 'All categories';
      if (categoryNoMatches) categoryNoMatches.hidden = !query || matches.length > 0;
    }
    /** Sorts and filters inventory rows, then updates filter counts and states. */
    function applyProductFilters(animate) {
      var query = search.value.trim().toLocaleLowerCase();
      var sortValue = sortControl ? sortControl.value : 'name-asc';
      var sortKey =
        sortValue.indexOf('category-') === 0
          ? 'category'
          : sortValue.indexOf('stock-') === 0
            ? 'stock'
            : 'name';
      var sortDirection = sortValue.slice(-3) === 'asc' ? 1 : -1;
      var apply = function () {
        var visible = 0;
        rows.sort(function (left, right) {
          var comparison;
          if (sortKey === 'stock') {
            comparison =
              Number(left.dataset.stockValue || 0) - Number(right.dataset.stockValue || 0);
          } else {
            comparison = (
              left.dataset[sortKey === 'name' ? 'sortName' : 'category'] || ''
            ).localeCompare(
              right.dataset[sortKey === 'name' ? 'sortName' : 'category'] || '',
              undefined,
              { sensitivity: 'base' },
            );
          }
          return comparison === 0
            ? left.ingredientOriginalIndex - right.ingredientOriginalIndex
            : comparison * sortDirection;
        });
        rows.forEach(function (row) {
          table.tBodies[0].appendChild(row);
        });
        rows.forEach(function (row) {
          var matchesText = (row.dataset.search || '').indexOf(query) !== -1;
          var matchesCategory = activeCategory === 'all' || row.dataset.category === activeCategory;
          var matchesStatus = activeStatus === 'all' || row.dataset.stockStatus === activeStatus;
          var show = matchesText && matchesStatus && matchesCategory;
          row.hidden = !show;
          if (show) visible++;
        });
        Array.prototype.slice
          .call(categoryFilters.querySelectorAll('[data-category-filter]'))
          .forEach(function (chip) {
            var selected = chip.dataset.categoryFilter === activeCategory;
            chip.classList.toggle('active', selected);
            chip.setAttribute('aria-pressed', selected ? 'true' : 'false');
            chip.setAttribute('aria-selected', selected ? 'true' : 'false');
          });
        updateCategoryOptions();
        summaryCards.forEach(function (card) {
          var selected = card.dataset.stockFilter === activeStatus;
          card.classList.toggle('active', selected);
          card.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
        if (noResults) noResults.hidden = visible !== 0;
        count.textContent = visible + (visible === 1 ? ' ingredient found' : ' ingredients found');
        clear.hidden = search.value.length === 0;
      };
      if (window.beanStackFilterMotion) {
        window.beanStackFilterMotion.run(
          table.closest('.ingredients-table-panel'),
          rows,
          apply,
          !!animate,
        );
      } else apply();
    }
    window.beanStackSetIngredientCategoryFilter = function (category) {
      activeCategory = category;
      applyProductFilters(true);
    };
    window.beanStackRenameIngredientCategoryFilter = function (oldName, newName) {
      var oldValue = oldName.toLocaleLowerCase();
      var newValue = newName.toLocaleLowerCase();
      if (activeCategory === oldValue) activeCategory = newValue;
      categoryFilters.querySelectorAll('[data-category-filter]').forEach(function (chip) {
        if (chip.dataset.categoryFilter !== oldValue) return;
        chip.dataset.categoryFilter = newValue;
        chip.textContent = newName;
      });
      rows.forEach(function (row) {
        if (row.dataset.category !== oldValue) return;
        row.dataset.category = newValue;
        row.cells[1].textContent = newName;
        row.dataset.search = (
          row.cells[0].textContent +
          ' ' +
          newName +
          ' ' +
          row.cells[2].textContent
        ).toLocaleLowerCase();
      });
      applyProductFilters(true);
    };
    window.beanStackRemoveIngredientCategoryFilter = function (categoryName) {
      var value = categoryName.toLocaleLowerCase();
      if (activeCategory === value) activeCategory = 'all';
      rows.forEach(function (row) {
        if (row.dataset.category !== value) return;
        row.dataset.category = 'uncategorized';
        row.cells[1].textContent = 'Uncategorized';
        row.dataset.search = (
          row.cells[0].textContent +
          ' Uncategorized ' +
          row.cells[2].textContent
        ).toLocaleLowerCase();
      });
      applyProductFilters(true);
    };
    window.beanStackRefreshIngredientCategoryOptions = updateCategoryOptions;
    search.addEventListener('input', applyProductFilters);
    if (categorySearch) categorySearch.addEventListener('input', updateCategoryOptions);
    if (categoryTrigger && categoryPopover)
      categoryTrigger.addEventListener('click', function () {
        var open = categoryPopover.hidden;
        categoryPopover.hidden = !open;
        categoryTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && categorySearch) {
          categorySearch.value = '';
          updateCategoryOptions();
          categorySearch.focus();
        }
      });
    if (categorySearch)
      categorySearch.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        categoryPopover.hidden = true;
        categoryTrigger.setAttribute('aria-expanded', 'false');
        categoryTrigger.focus();
      });
    if (categoryPicker)
      document.addEventListener('click', function (event) {
        if (categoryPicker.contains(event.target) || categoryPopover.hidden) return;
        categoryPopover.hidden = true;
        categoryTrigger.setAttribute('aria-expanded', 'false');
      });
    if (categoryPopover)
      categoryPopover.addEventListener('click', function (event) {
        if (!event.target.closest('[data-category-filter]')) return;
        categorySearch.value = '';
        updateCategoryOptions();
        categoryPopover.hidden = true;
        categoryTrigger.setAttribute('aria-expanded', 'false');
      });
    if (sortControl) sortControl.addEventListener('change', applyProductFilters);
    categoryChips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        activeCategory = chip.dataset.categoryFilter;
        applyProductFilters(true);
      });
    });
    summaryCards.forEach(function (card) {
      card.addEventListener('click', function () {
        var selectedStatus = card.dataset.stockFilter;
        activeStatus =
          selectedStatus !== 'all' && selectedStatus === activeStatus ? 'all' : selectedStatus;
        applyProductFilters(true);
      });
    });
    clear.addEventListener('click', function () {
      search.value = '';
      applyProductFilters();
      search.focus();
    });
    updateCategoryOptions();
    applyProductFilters();
  }
})();
// Keep the row menu outside page and table stacking contexts while positioning it by its trigger.
/** Handles the floating per-ingredient action menu and stock-history dialog. */
(function () {
  var menu = document.getElementById('ingredientActionsMenu');
  if (!menu) return;
  document.documentElement.appendChild(menu);
  var activeTrigger = null;
  var activeRow = null;
  var positionFrame = 0;
  /** Hides the action menu and clears its active row and trigger. */
  function closeMenu() {
    if (activeTrigger) activeTrigger.setAttribute('aria-expanded', 'false');
    menu.hidden = true;
    activeTrigger = null;
    activeRow = null;
  }
  /** Positions the menu near its trigger while keeping it within the viewport. */
  function positionMenu() {
    if (!activeTrigger || menu.hidden || !activeTrigger.isConnected) return;
    var bounds = activeTrigger.getBoundingClientRect();
    var viewportWidth = document.documentElement.clientWidth || window.innerWidth;
    var viewportHeight = window.innerHeight;
    if (bounds.bottom <= 0 || bounds.top >= viewportHeight) {
      closeMenu();
      return;
    }

    menu.style.maxHeight = Math.max(96, Math.min(280, viewportHeight - 16)) + 'px';
    var menuBounds = menu.getBoundingClientRect();
    var left = Math.max(
      8,
      Math.min(bounds.right - menuBounds.width, viewportWidth - menuBounds.width - 8),
    );
    var spaceBelow = viewportHeight - bounds.bottom - 8;
    var spaceAbove = bounds.top - 8;
    var placeBelow = spaceBelow >= menuBounds.height || spaceBelow >= spaceAbove;
    var availableHeight = Math.max(96, placeBelow ? spaceBelow : spaceAbove);
    menu.style.maxHeight = Math.min(280, viewportHeight - 16, availableHeight) + 'px';
    menu.style.left = left + 'px';
    menu.style.top =
      (placeBelow ? bounds.bottom + 5 : Math.max(8, bounds.top - menu.offsetHeight - 5)) + 'px';
    menu.dataset.placement = placeBelow ? 'below' : 'above';
  }
  function schedulePositionMenu() {
    if (positionFrame) return;
    positionFrame = window.requestAnimationFrame(function () {
      positionFrame = 0;
      positionMenu();
    });
  }
  /** Opens the row action menu for the selected ingredient. */
  function openMenu(trigger) {
    if (activeTrigger === trigger && !menu.hidden) {
      closeMenu();
      return;
    }
    if (activeTrigger) activeTrigger.setAttribute('aria-expanded', 'false');
    activeTrigger = trigger;
    activeRow = trigger.closest('tr');
    menu.hidden = false;
    trigger.setAttribute('aria-expanded', 'true');
    positionMenu();
    var firstItem = menu.querySelector('[role="menuitem"]');
    if (firstItem) firstItem.focus({ preventScroll: true });
  }
  document.querySelectorAll('[data-ingredient-more]').forEach(function (trigger) {
    trigger.addEventListener('click', function (event) {
      event.stopPropagation();
      openMenu(trigger);
    });
  });
  menu.addEventListener('click', function (event) {
    var item = event.target.closest('[data-ingredient-menu-action]');
    if (!item || !activeRow) return;
    var action = item.dataset.ingredientMenuAction;
    var row = activeRow;
    var trigger = activeTrigger;
    closeMenu();
    if (trigger && trigger.isConnected) trigger.focus();
    if (action === 'remove' || action === 'adjust') {
      var stockAction = row.querySelector(
        action === 'remove' ? '.ingredient-remove-action' : '.ingredient-adjust-action',
      );
      if (stockAction) openProductTransaction(stockAction);
    } else if (action === 'history') {
      var historyTrigger = row.querySelector('[data-ingredient-history]');
      if (historyTrigger)
        openIngredientHistory(historyTrigger.dataset.ingredientHistory, historyTrigger.textContent);
    } else if (action === 'edit') {
      var editButton = row.querySelector('.ingredient-edit-action');
      if (editButton) editButton.click();
    } else if (action === 'archive') {
      var archiveForm = row.querySelector('.archive-ingredient-form');
      if (archiveForm) archiveForm.requestSubmit();
    }
  });
  menu.addEventListener('keydown', function (event) {
    var items = Array.prototype.slice.call(
      menu.querySelectorAll('[role="menuitem"]:not([disabled])'),
    );
    var currentIndex = items.indexOf(document.activeElement);
    var nextIndex = currentIndex;
    if (event.key === 'ArrowDown') nextIndex = (currentIndex + 1) % items.length;
    else if (event.key === 'ArrowUp') nextIndex = (currentIndex - 1 + items.length) % items.length;
    else if (event.key === 'Home') nextIndex = 0;
    else if (event.key === 'End') nextIndex = items.length - 1;
    else return;
    event.preventDefault();
    if (items[nextIndex]) items[nextIndex].focus();
  });
  document.addEventListener('click', function (event) {
    if (
      !menu.hidden &&
      !menu.contains(event.target) &&
      !event.target.closest('[data-ingredient-more]')
    )
      closeMenu();
  });
  document.addEventListener('keydown', function (event) {
    if (menu.hidden) return;
    if (event.key === 'Escape') {
      var trigger = activeTrigger;
      closeMenu();
      if (trigger) trigger.focus();
    } else if (event.key === 'Tab') {
      var trigger = activeTrigger;
      closeMenu();
      if (trigger) trigger.focus();
    }
  });
  window.addEventListener('resize', schedulePositionMenu);
  window.addEventListener('scroll', schedulePositionMenu, true);

  var historyModal = document.getElementById('ingredientHistoryModal');
  var historyContent = document.getElementById('ingredientHistoryContent');
  var historySubtitle = document.getElementById('ingredientHistorySubtitle');
  function closeHistory() {
    window.beanStackDialog.close(historyModal);
  }
  document.querySelectorAll('[data-ingredient-history]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      openIngredientHistory(trigger.dataset.ingredientHistory, trigger.textContent);
    });
    trigger.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        openIngredientHistory(trigger.dataset.ingredientHistory, trigger.textContent);
      }
    });
  });
  document.getElementById('closeIngredientHistory').addEventListener('click', closeHistory);
  document.getElementById('closeIngredientHistoryFooter').addEventListener('click', closeHistory);
  historyModal.addEventListener('click', function (event) {
    if (event.target === historyModal) closeHistory();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && historyModal.classList.contains('open')) closeHistory();
  });
  /** Loads and displays the selected ingredient's recent stock transactions. */
  async function openIngredientHistory(ingredientId, fallbackName) {
    historyModal.dataset.ingredientId = String(ingredientId || '');
    historySubtitle.textContent = fallbackName || 'Ingredient';
    historyContent.textContent = 'Loading stock history…';
    historyContent.className = 'ingredient-history-content';
    window.beanStackDialog.open(historyModal);
    try {
      var url = new URL(window.location.href);
      url.searchParams.set('page', 'ingredients');
      url.searchParams.set('ingredient_history', String(ingredientId));
      var response = await fetch(url.toString(), {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      var result = await response.json();
      if (!response.ok || !result || result.success !== true) {
        throw new Error(
          result && typeof result.message === 'string'
            ? result.message
            : 'Stock history could not be loaded.',
        );
      }
      if (historyModal.dataset.ingredientId !== String(ingredientId)) return;
      var ingredient = result.ingredient;
      historySubtitle.textContent =
        ingredient.name +
        ' · Current stock: ' +
        formatInventoryInput(ingredient.current_stock) +
        ' ' +
        ingredient.unit;
      historyContent.replaceChildren();
      if (!result.transactions.length) {
        var empty = document.createElement('p');
        empty.className = 'ingredient-history-empty';
        empty.textContent = 'No stock transactions are recorded for this ingredient.';
        historyContent.appendChild(empty);
        return;
      }
      var table = document.createElement('table');
      var head = document.createElement('thead');
      var headingRow = document.createElement('tr');
      ['Date and time', 'Type', 'Quantity', 'Recorded by', 'Notes'].forEach(function (label) {
        var th = document.createElement('th');
        th.textContent = label;
        headingRow.appendChild(th);
      });
      head.appendChild(headingRow);
      var body = document.createElement('tbody');
      result.transactions.forEach(function (transaction) {
        var row = document.createElement('tr');
        [
          transaction.created_at || 'Date unavailable',
          transaction.transaction_type || 'Transaction',
          formatInventoryInput(transaction.quantity),
          transaction.full_name || 'User unavailable',
          transaction.remarks || '—',
        ].forEach(function (value) {
          var cell = document.createElement('td');
          cell.textContent = String(value);
          row.appendChild(cell);
        });
        body.appendChild(row);
      });
      table.append(head, body);
      historyContent.appendChild(table);
      if (result.limited) {
        var limited = document.createElement('p');
        limited.className = 'ingredient-history-empty';
        limited.textContent = 'Showing the 100 most recent transactions.';
        historyContent.appendChild(limited);
      }
    } catch (error) {
      if (historyModal.dataset.ingredientId !== String(ingredientId)) return;
      historyContent.replaceChildren();
      historyContent.classList.add('ingredient-history-error');
      historyContent.textContent =
        error instanceof Error ? error.message : 'Stock history could not be loaded.';
    }
  }
  window.openIngredientHistory = openIngredientHistory;
})();
// Populate the shared product form when Edit is clicked.
/** Normalizes inventory-unit aliases and provides quantity conversion helpers. */
function canonicalInventoryUnit(unit) {
  var normalized = String(unit || '')
    .trim()
    .toLowerCase();
  var aliases = {
    liter: 'L',
    litre: 'L',
    liters: 'L',
    litres: 'L',
    l: 'L',
    ml: 'mL',
    milliliter: 'mL',
    milliliters: 'mL',
    millilitre: 'mL',
    millilitres: 'mL',
    pcs: 'pc',
    piece: 'pc',
    pieces: 'pc',
    pc: 'pc',
  };
  return aliases[normalized] || normalized;
}

function unitDimension(unit) {
  var normalized = canonicalInventoryUnit(unit);
  if (['kg', 'g', 'mg'].indexOf(normalized) !== -1) return 'mass';
  if (['L', 'mL'].indexOf(normalized) !== -1) return 'volume';
  if (normalized === 'pc') return 'count';
  return '';
}

function isKnownInventoryUnit(unit) {
  var normalized = canonicalInventoryUnit(unit);
  return (
    Boolean(unitDimension(normalized)) ||
    ['bottle', 'can', 'pack', 'box'].indexOf(normalized) !== -1
  );
}

/** Converts between supported units of the same physical dimension. */
function convertInventoryQuantity(quantity, fromUnit, toUnit) {
  var factors = { kg: 1000000, g: 1000, mg: 1, L: 1000, mL: 1, pc: 1 };
  var from = canonicalInventoryUnit(fromUnit);
  var to = canonicalInventoryUnit(toUnit);
  if (from && from === to && Number.isFinite(Number(quantity))) return Number(quantity);
  if (!factors[from] || !factors[to] || unitDimension(from) !== unitDimension(to)) return null;
  var converted = (Number(quantity) * factors[from]) / factors[to];
  return Number.isFinite(converted) ? converted : null;
}

function formatInventoryInput(quantity) {
  var number = Number(quantity);
  if (!Number.isFinite(number)) return '';
  var rounded = Math.round((number + Number.EPSILON) * 100) / 100;
  if (rounded === 0) return '0';
  var formatted = rounded.toFixed(2);
  return formatted.endsWith('.00') ? formatted.slice(0, -3) : formatted;
}

function formatPreciseInventoryQuantity(quantity) {
  var number = Number(quantity);
  if (!Number.isFinite(number)) return '';
  var formatted = number.toFixed(6).replace(/0+$/, '').replace(/\.$/, '');
  return formatted || '0';
}

/** Formats stock for display, promoting large mL and g values when appropriate. */
function formatInventoryDisplay(quantity, unit) {
  var amount = Number(quantity);
  var displayUnit = canonicalInventoryUnit(unit);
  if (!Number.isFinite(amount)) return '';
  if (Math.abs(amount) >= 1000 && displayUnit === 'mL') {
    amount /= 1000;
    displayUnit = 'L';
  } else if (Math.abs(amount) >= 1000 && displayUnit === 'g') {
    amount /= 1000;
    displayUnit = 'kg';
  }
  return formatPreciseInventoryQuantity(amount) + ' ' + displayUnit;
}

document.querySelectorAll('[data-modal-open="productModal"]').forEach(function (button) {
  button.addEventListener('click', function () {
    currentEditedIngredient = null;
    var form = document.getElementById('productForm');
    if (form) form.reset();
    resetProductCustomUnit();
    productNameInput.setCustomValidity('');
    productNameError.hidden = true;
    productNameInput.setAttribute('aria-invalid', 'false');
    document.getElementById('productModalTitle').textContent = 'Add ingredient';
    document.getElementById('productId').value = '';
    document.getElementById('productOriginalUnit').value = '';
    document.getElementById('productConversionConfirmed').value = '0';
    document.getElementById('productMinimumDirty').value = '0';
    document.getElementById('productModalDescription').textContent =
      'Enter starting inventory and thresholds when you create the ingredient.';
    document.getElementById('productInitialStockField').hidden = false;
    document.getElementById('productInitialStock').disabled = false;
    document.getElementById('productInitialStock').value = '0';
    document.getElementById('productInitialStockError').hidden = true;
    document.getElementById('productMinimumError').hidden = true;
    document.getElementById('productCostError').hidden = true;
    productForm.dataset.createSubmitted = 'false';
    var saveButton = productForm.querySelector('button[type="submit"]');
    if (saveButton) {
      saveButton.disabled = false;
      saveButton.textContent = 'Save';
    }
    document.getElementById('unitConversionFields').hidden = true;
    document.getElementById('unitConversionPreview').hidden = true;
    var firstAvailableCategory = document.querySelector(
      '#productCategoryOptions .ingredient-category-chip:not(:disabled)',
    );
    setIngredientCategory(firstAvailableCategory ? firstAvailableCategory.dataset.categoryId : '');
    if (productCategoryPopover) productCategoryPopover.hidden = true;
    if (productCategoryTrigger) productCategoryTrigger.setAttribute('aria-expanded', 'false');
    if (productCategorySearch) productCategorySearch.value = '';
    updateProductCostUnit();
  });
});

var currentEditedIngredient = null;
var productForm = document.getElementById('productForm');
var productNameInput = document.getElementById('productName');
var productNameError = document.getElementById('productNameError');
var productMinimum = document.getElementById('productMinimum');
var productUnit = document.getElementById('productUnit');
var productCustomUnitInput = document.getElementById('productCustomUnit');
var productCustomUnitLabel = document.getElementById('productCustomUnitLabel');
var productInitialStock = document.getElementById('productInitialStock');
var productCategoryInput = document.getElementById('productCategory');
var productCategoryOptions = document.getElementById('productCategoryOptions');
var productCategoryTrigger = document.getElementById('productCategoryTrigger');
var productCategoryPopover = document.getElementById('productCategoryPopover');
var productCategorySearch = document.getElementById('productCategorySearch');
var productCategorySelection = document.getElementById('productCategorySelection');
var productCategoryNoMatches = document.getElementById('productCategoryNoMatches');
var productCostUnit = document.getElementById('productCostUnit');
var unitConversionFields = document.getElementById('unitConversionFields');
var unitConversionPreview = document.getElementById('unitConversionPreview');
var conversionSizeInput = document.getElementById('conversionSize');
var conversionSizeUnit = document.getElementById('conversionSizeUnit');
function resetProductCustomUnit() {
  if (!productCustomUnitInput) return;
  productCustomUnitInput.hidden = true;
  productCustomUnitInput.disabled = true;
  productCustomUnitInput.required = false;
  productCustomUnitInput.value = '';
  if (productCustomUnitLabel) productCustomUnitLabel.hidden = true;
}
function openProductCustomUnit() {
  if (!productCustomUnitInput) return;
  productCustomUnitInput.hidden = false;
  productCustomUnitInput.disabled = false;
  productCustomUnitInput.required = true;
  productCustomUnitInput.value = '';
  if (productCustomUnitLabel) productCustomUnitLabel.hidden = false;
  productUnit.value = '';
  productCustomUnitInput.focus();
}
/** Updates the selected category and availability of legacy category options. */
function setIngredientCategory(categoryId) {
  var categoryError = document.getElementById('productCategoryError');
  var selected = '';
  document
    .querySelectorAll('#productCategoryOptions .ingredient-category-chip')
    .forEach(function (button) {
      var preserveLegacy =
        button.dataset.legacyCategory === 'true' &&
        currentEditedIngredient &&
        String(currentEditedIngredient.category_id || '') === button.dataset.categoryId;
      button.disabled = button.dataset.legacyCategory === 'true' && !preserveLegacy;
      var isSelected = String(categoryId || '') === button.dataset.categoryId && !button.disabled;
      button.classList.toggle('active', isSelected);
      button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
      button.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      if (isSelected) selected = button.dataset.categoryId;
    });
  if (productCategoryInput) productCategoryInput.value = selected;
  var selectedButton = document.querySelector(
    '#productCategoryOptions [data-category-id="' + selected + '"]',
  );
  if (productCategorySelection)
    productCategorySelection.textContent = selectedButton
      ? selectedButton.textContent.trim()
      : 'Choose a category';
  if (categoryError) {
    categoryError.hidden = true;
    categoryError.textContent = '';
  }
}
/** Filters category choices in the product editor popover. */
function filterProductCategoryOptions() {
  if (!productCategoryOptions) return;
  var query = productCategorySearch ? productCategorySearch.value.trim().toLocaleLowerCase() : '';
  var visible = 0;
  productCategoryOptions.querySelectorAll('[data-category-id]').forEach(function (option) {
    var matches = option.textContent.trim().toLocaleLowerCase().indexOf(query) !== -1;
    option.hidden = !matches;
    if (matches) visible++;
  });
  if (productCategoryNoMatches) productCategoryNoMatches.hidden = !query || visible > 0;
}
if (productCategoryTrigger && productCategoryPopover) {
  productCategoryTrigger.addEventListener('click', function () {
    var open = productCategoryPopover.hidden;
    productCategoryPopover.hidden = !open;
    productCategoryTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && productCategorySearch) {
      productCategorySearch.value = '';
      filterProductCategoryOptions();
      productCategorySearch.focus();
    }
  });
}
if (productCategorySearch) {
  productCategorySearch.addEventListener('input', filterProductCategoryOptions);
  productCategorySearch.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    productCategoryPopover.hidden = true;
    productCategoryTrigger.setAttribute('aria-expanded', 'false');
    productCategoryTrigger.focus();
  });
}
if (productCategoryOptions)
  productCategoryOptions.addEventListener('click', function (event) {
    var option = event.target.closest('[data-category-id]');
    if (!option || option.disabled) return;
    setIngredientCategory(option.dataset.categoryId);
    productCategoryPopover.hidden = true;
    productCategoryTrigger.setAttribute('aria-expanded', 'false');
  });
if (productCategoryTrigger && productCategoryPopover)
  document.addEventListener('click', function (event) {
    if (
      document.getElementById('productCategoryPicker').contains(event.target) ||
      productCategoryPopover.hidden
    )
      return;
    productCategoryPopover.hidden = true;
    productCategoryTrigger.setAttribute('aria-expanded', 'false');
  });
function updateProductCostUnit() {
  if (!productCostUnit || !productUnit) return;
  var unit =
    productCustomUnitInput && !productCustomUnitInput.hidden && productCustomUnitInput.value.trim()
      ? productCustomUnitInput.value.trim()
      : productUnit.value.trim();
  productCostUnit.textContent = unit ? 'per ' + unit : 'per unit';
}
updateProductCostUnit();
if (productUnit) {
  productUnit.addEventListener('input', updateProductCostUnit);
  productUnit.addEventListener('change', function () {
    var selectedOption = productUnit.options[productUnit.selectedIndex];
    if (selectedOption && selectedOption.hasAttribute('data-custom-unit-choice')) {
      openProductCustomUnit();
    } else if (document.activeElement !== productCustomUnitInput) {
      resetProductCustomUnit();
    }
    updateProductCostUnit();
  });
}
if (productCustomUnitInput && productUnit) {
  productCustomUnitInput.addEventListener('input', function () {
    var unit = productCustomUnitInput.value.trim();
    if (!unit) {
      productUnit.value = '';
      updateProductCostUnit();
      productUnit.dispatchEvent(new Event('change', { bubbles: true }));
      return;
    }
    var unitOption = Array.prototype.slice.call(productUnit.options).find(function (option) {
      return option.value === unit && !option.hasAttribute('data-custom-unit-choice');
    });
    if (!unitOption) {
      unitOption = document.createElement('option');
      unitOption.value = unit;
      unitOption.textContent = unit;
      productUnit.appendChild(unitOption);
    }
    productUnit.value = unit;
    productUnit.dispatchEvent(new Event('change', { bubbles: true }));
  });
}
/** Manages ingredient categories and synchronizes successful changes in the UI. */
(function () {
  var modal = document.getElementById('ingredientCategoryModal');
  var form = document.getElementById('ingredientCategoryForm');
  if (!modal || !form) return;
  var input = document.getElementById('ingredientCategoryName');
  var categoryIdInput = document.getElementById('ingredientCategoryId');
  var categoryActionInput = document.getElementById('ingredientCategoryAction');
  var categoryNameLabel = document.getElementById('ingredientCategoryNameLabel');
  var feedback = document.getElementById('ingredientCategoryFeedback');
  var submitButton = document.getElementById('saveIngredientCategory');
  var categoryButtons = document.getElementById('productCategoryOptions');
  var filterButtons = document.getElementById('ingredientCategoryFilters');
  var categoryList = document.getElementById('ingredientCategoryList');
  var confirmModal = document.getElementById('ingredientCategoryConfirmModal');
  var confirmMessage = document.getElementById('ingredientCategoryConfirmMessage');
  var confirmButton = document.getElementById('confirmIngredientCategoryDelete');
  var notification = document.getElementById('ingredientCategoryNotification');
  var notificationTitle = document.getElementById('ingredientCategoryNotificationTitle');
  var notificationMessage = document.getElementById('ingredientCategoryNotificationMessage');
  var notificationIcon = document.getElementById('ingredientCategoryNotificationIcon');
  var notificationClose = document.getElementById('closeIngredientCategoryNotification');
  var pendingCategory = null;
  var editingCategory = null;

  /** Opens an accessible result dialog for category actions. */
  function showNotification(title, message, isError) {
    notificationTitle.textContent = title;
    notificationMessage.textContent = message;
    notificationIcon.textContent = isError ? '×' : '✓';
    notification.dataset.notificationType = isError ? 'danger' : 'success';
    notification.setAttribute('role', isError ? 'alertdialog' : 'status');
    notification.setAttribute('aria-modal', isError ? 'true' : 'false');
    window.beanStackDialog.open(notification);
    window.requestAnimationFrame(function () {
      notificationClose.focus();
    });
  }
  function closeNotification() {
    window.beanStackDialog.close(notification);
  }

  function showFeedback(message, isError) {
    feedback.textContent = message;
    feedback.classList.toggle('error', Boolean(isError));
    feedback.hidden = false;
  }
  function closeModal() {
    resetCategoryForm();
    window.beanStackDialog.close(modal);
  }
  function resetCategoryForm() {
    editingCategory = null;
    input.value = '';
    categoryIdInput.value = '';
    categoryActionInput.value = 'add_ingredient_category';
    categoryNameLabel.textContent = 'Add a category';
    submitButton.textContent = 'Add Category';
    feedback.hidden = true;
    feedback.textContent = '';
    feedback.classList.remove('error');
  }
  function editCategory(category) {
    editingCategory = category;
    input.value = category.name;
    categoryIdInput.value = String(category.id);
    categoryActionInput.value = 'rename_ingredient_category';
    categoryNameLabel.textContent = 'Rename category';
    submitButton.textContent = 'Save Name';
    feedback.hidden = true;
    window.beanStackDialog.open(modal);
    input.focus();
    input.select();
  }
  function addManagedCategory(category) {
    var categoryId = String(category.id);
    if (categoryList.querySelector('[data-managed-category-id="' + categoryId + '"]')) return;
    var row = document.createElement('div');
    row.className = 'ingredient-category-item';
    row.setAttribute('role', 'listitem');
    row.dataset.managedCategoryId = categoryId;
    row.dataset.categoryName = String(category.name);
    row.dataset.ingredientCount = String(category.ingredient_count || 0);
    var info = document.createElement('div');
    info.className = 'ingredient-category-item-info';
    var name = document.createElement('strong');
    name.textContent = String(category.name);
    var note = document.createElement('small');
    note.textContent =
      Number(category.ingredient_count || 0) +
      ' ingredient' +
      (Number(category.ingredient_count || 0) === 1 ? '' : 's');
    var actions = document.createElement('div');
    actions.className = 'ingredient-category-item-actions';
    var rename = document.createElement('button');
    rename.type = 'button';
    rename.className = 'ingredient-category-icon-action';
    rename.dataset.editCategory = categoryId;
    rename.setAttribute('aria-label', 'Rename ' + String(category.name));
    rename.title = 'Rename category';
    rename.innerHTML =
      '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5 4 4M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z"/></svg>';
    var remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'ingredient-category-icon-action ingredient-category-delete';
    remove.dataset.deleteCategory = categoryId;
    remove.setAttribute('aria-label', 'Delete ' + String(category.name));
    remove.title = 'Delete category';
    remove.innerHTML =
      '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-.9 14H5.9L5 6m4 4v6m6-6v6"/></svg>';
    actions.appendChild(rename);
    actions.appendChild(remove);
    info.appendChild(name);
    info.appendChild(note);
    row.appendChild(info);
    row.appendChild(actions);
    categoryList.appendChild(row);
  }
  /** Adds a saved category to editor, filter, and manager lists. */
  function addCategory(category) {
    var categoryId = String(category.id);
    var categoryName = String(category.name);
    if (
      !Array.prototype.some.call(
        categoryButtons.querySelectorAll('[data-category-id]'),
        function (button) {
          return button.dataset.categoryId === categoryId;
        },
      )
    ) {
      var option = document.createElement('button');
      option.type = 'button';
      option.className = 'ingredient-category-chip';
      option.dataset.categoryId = categoryId;
      option.dataset.categoryName = categoryName;
      option.textContent = categoryName;
      option.setAttribute('aria-pressed', 'false');
      option.setAttribute('role', 'option');
      option.setAttribute('aria-selected', 'false');
      categoryButtons.appendChild(option);
    }
    if (
      !Array.prototype.some.call(
        filterButtons.querySelectorAll('[data-category-filter]'),
        function (button) {
          return button.dataset.categoryFilter === categoryName.toLocaleLowerCase();
        },
      )
    ) {
      var filter = document.createElement('button');
      filter.type = 'button';
      filter.className = 'ingredient-category-chip';
      filter.setAttribute('role', 'option');
      filter.setAttribute('aria-selected', 'false');
      filter.dataset.categoryFilter = categoryName.toLocaleLowerCase();
      filter.textContent = categoryName;
      filter.setAttribute('aria-pressed', 'false');
      filter.addEventListener('click', function () {
        if (typeof window.beanStackSetIngredientCategoryFilter === 'function') {
          window.beanStackSetIngredientCategoryFilter(filter.dataset.categoryFilter);
        }
      });
      filterButtons.appendChild(filter);
    }
    filterProductCategoryOptions();
    if (typeof window.beanStackRefreshIngredientCategoryOptions === 'function') {
      window.beanStackRefreshIngredientCategoryOptions();
    }
    addManagedCategory(category);
  }
  /** Removes a deleted category and clears or updates related selections. */
  function removeCategory(categoryId) {
    var categoryButton = categoryButtons.querySelector('[data-category-id="' + categoryId + '"]');
    var categoryName = categoryButton ? categoryButton.dataset.categoryName : '';
    if (categoryButton) categoryButton.remove();

    var filter = Array.prototype.slice
      .call(filterButtons.querySelectorAll('[data-category-filter]'))
      .find(function (button) {
        return button.dataset.categoryFilter === String(categoryName).toLocaleLowerCase();
      });
    if (filter) {
      var wasActive = filter.classList.contains('active');
      filter.remove();
      if (wasActive && typeof window.beanStackSetIngredientCategoryFilter === 'function') {
        window.beanStackSetIngredientCategoryFilter('all');
      }
    }
    if (typeof window.beanStackRefreshIngredientCategoryOptions === 'function') {
      window.beanStackRefreshIngredientCategoryOptions();
    }

    var listItem = categoryList.querySelector('[data-managed-category-id="' + categoryId + '"]');
    if (listItem) listItem.remove();

    var selectedCategory = document.getElementById('productCategory');
    if (selectedCategory && selectedCategory.value === String(categoryId)) {
      var firstAvailable = categoryButtons.querySelector(
        '.ingredient-category-chip:not(:disabled)',
      );
      setIngredientCategory(firstAvailable ? firstAvailable.dataset.categoryId : '');
    }
    if (typeof window.beanStackRemoveIngredientCategoryFilter === 'function') {
      window.beanStackRemoveIngredientCategoryFilter(categoryName);
    }
  }
  /** Updates visible category labels and active filters after a rename. */
  function renameCategoryInUI(category, oldName) {
    var option = categoryButtons.querySelector('[data-category-id="' + category.id + '"]');
    if (option) {
      option.dataset.categoryName = category.name;
      option.textContent = category.name;
    }
    if (typeof window.beanStackRenameIngredientCategoryFilter === 'function') {
      window.beanStackRenameIngredientCategoryFilter(oldName, category.name);
    }
    var row = categoryList.querySelector('[data-managed-category-id="' + category.id + '"]');
    if (row) {
      row.dataset.categoryName = category.name;
      var name = row.querySelector('.ingredient-category-item-info strong');
      if (name) name.textContent = category.name;
      var edit = row.querySelector('[data-edit-category]');
      var remove = row.querySelector('[data-delete-category]');
      if (edit) edit.setAttribute('aria-label', 'Rename ' + category.name);
      if (remove) remove.setAttribute('aria-label', 'Delete ' + category.name);
    }
    if (productCategorySelection && productCategoryInput.value === String(category.id)) {
      productCategorySelection.textContent = category.name;
    }
    if (typeof window.beanStackRefreshIngredientCategoryOptions === 'function') {
      window.beanStackRefreshIngredientCategoryOptions();
    }
  }
  function closeConfirmModal() {
    pendingCategory = null;
    confirmButton.disabled = false;
    confirmButton.textContent = 'Delete category';
    window.beanStackDialog.close(confirmModal);
  }
  function requestCategoryDeletion(category) {
    pendingCategory = category;
    var ingredientCount = Number(category.ingredientCount || 0);
    confirmMessage.textContent = ingredientCount
      ? 'Delete "' +
        category.name +
        '"? ' +
        ingredientCount +
        ' ingredient' +
        (ingredientCount === 1 ? ' will' : 's will') +
        ' become uncategorized.'
      : 'Delete "' + category.name + '"? This category has no ingredients assigned.';
    window.beanStackDialog.open(confirmModal);
    document.getElementById('cancelIngredientCategoryDelete').focus();
  }
  /** Sends the confirmed category deletion request and reports its outcome. */
  function deletePendingCategory() {
    if (!pendingCategory || confirmButton.disabled) return;
    var category = pendingCategory;
    var requestData = new FormData(form);
    requestData.set('action', 'delete_ingredient_category');
    requestData.set('category_id', String(category.id));
    confirmButton.disabled = true;
    confirmButton.textContent = 'Deleting…';

    fetch(window.location.href, {
      method: 'POST',
      body: requestData,
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
      .then(async function (response) {
        var result;
        try {
          result = await response.json();
        } catch (parseError) {
          throw new Error('The category deletion could not be verified. Please try again.');
        }
        if (!response.ok || !result || result.success !== true || !result.category) {
          throw new Error(
            result && typeof result.message === 'string'
              ? result.message
              : 'Category could not be deleted. Please try again.',
          );
        }
        removeCategory(String(result.category.id));
        pendingCategory = null;
        confirmButton.disabled = false;
        confirmButton.textContent = 'Delete category';
        window.beanStackDialog.close(confirmModal, function () {
          var affected = Number(result.ingredients_uncategorized || 0);
          showNotification(
            'Category deleted',
            affected
              ? 'The category was deleted. ' +
                  affected +
                  ' ingredient' +
                  (affected === 1 ? ' is' : 's are') +
                  ' now uncategorized.'
              : 'The empty category was deleted.',
            false,
          );
        });
      })
      .catch(function (error) {
        var errorMessage =
          error instanceof Error
            ? error.message
            : 'Category could not be deleted. Please try again.';
        closeConfirmModal();
        showNotification('Unable to delete category', errorMessage, true);
      });
  }

  document.querySelectorAll('[data-open-ingredient-category-manager]').forEach(function (button) {
    button.addEventListener('click', function () {
      resetCategoryForm();
      window.beanStackDialog.open(modal);
      document.getElementById('closeIngredientCategoryModal').focus();
    });
  });
  document.getElementById('closeIngredientCategoryModal').addEventListener('click', closeModal);
  document.getElementById('cancelIngredientCategory').addEventListener('click', closeModal);
  document
    .getElementById('closeIngredientCategoryNotification')
    .addEventListener('click', closeNotification);
  document
    .getElementById('closeIngredientCategoryConfirm')
    .addEventListener('click', closeConfirmModal);
  document
    .getElementById('cancelIngredientCategoryDelete')
    .addEventListener('click', closeConfirmModal);
  confirmButton.addEventListener('click', deletePendingCategory);
  categoryList.addEventListener('click', function (event) {
    var editTarget = event.target.closest('[data-edit-category]');
    if (editTarget) {
      var editRow = editTarget.closest('[data-managed-category-id]');
      if (editRow)
        editCategory({ id: editRow.dataset.managedCategoryId, name: editRow.dataset.categoryName });
      return;
    }
    var target = event.target.closest('[data-delete-category]');
    if (!target) return;
    var row = target.closest('[data-managed-category-id]');
    if (row)
      requestCategoryDeletion({
        id: row.dataset.managedCategoryId,
        name: row.dataset.categoryName,
        ingredientCount: row.dataset.ingredientCount,
      });
  });
  notification.addEventListener('click', function (event) {
    if (event.target === notification) closeNotification();
  });
  modal.addEventListener('click', function (event) {
    if (event.target === modal) closeModal();
  });
  confirmModal.addEventListener('click', function (event) {
    if (event.target === confirmModal) closeConfirmModal();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    if (confirmModal.classList.contains('open')) {
      closeConfirmModal();
    } else if (modal.classList.contains('open')) {
      closeModal();
    }
  });
  input.addEventListener('input', function () {
    feedback.hidden = true;
  });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (submitButton.disabled || form.dataset.submitting === 'true') return;
    var name = input.value.trim();
    if (!name) {
      showFeedback('Enter a category name.', true);
      showNotification('Category name required', 'Enter a category name before saving.', true);
      return;
    }
    if (name.length > 80) {
      showFeedback('Category names must be 80 characters or fewer.', true);
      showNotification(
        'Category name too long',
        'Category names must be 80 characters or fewer.',
        true,
      );
      return;
    }
    var duplicate = Array.prototype.some.call(
      categoryButtons.querySelectorAll('[data-category-id]'),
      function (button) {
        return (
          button.dataset.categoryId !== String(editingCategory ? editingCategory.id : '') &&
          button.dataset.categoryName.trim().toLocaleLowerCase() === name.toLocaleLowerCase()
        );
      },
    );
    if (duplicate) {
      showFeedback('A category with this name already exists.', true);
      showNotification(
        'Category already exists',
        'A category with this name already exists.',
        true,
      );
      return;
    }
    var wasEditing = Boolean(editingCategory);
    categoryActionInput.value = wasEditing
      ? 'rename_ingredient_category'
      : 'add_ingredient_category';
    if (wasEditing) categoryIdInput.value = String(editingCategory.id);
    form.dataset.submitting = 'true';
    submitButton.disabled = true;
    submitButton.textContent = wasEditing ? 'Saving…' : 'Adding…';
    fetch(window.location.href, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
      .then(async function (response) {
        var result;
        try {
          result = await response.json();
        } catch (parseError) {
          throw new Error('The category could not be verified. Please try again.');
        }
        if (!response.ok || !result || result.success !== true || !result.category) {
          throw new Error(
            result && typeof result.message === 'string'
              ? result.message
              : 'Category could not be saved. Please try again.',
          );
        }
        if (wasEditing) {
          renameCategoryInUI(result.category, editingCategory.name);
          showFeedback('Category renamed.', false);
        } else {
          addCategory(result.category);
          setIngredientCategory(result.category.id);
          filterProductCategoryOptions();
        }
        input.value = '';
        window.beanStackDialog.close(modal, function () {
          showNotification(
            wasEditing ? 'Category renamed' : 'Category added',
            wasEditing
              ? 'The category name was updated without changing its assigned ingredients.'
              : 'The new category was saved and selected.',
            false,
          );
          resetCategoryForm();
        });
      })
      .catch(function (error) {
        var errorMessage =
          error instanceof Error ? error.message : 'Category could not be saved. Please try again.';
        showFeedback(errorMessage, true);
        showNotification('Unable to add category', errorMessage, true);
      })
      .finally(function () {
        delete form.dataset.submitting;
        submitButton.disabled = false;
        submitButton.textContent = editingCategory ? 'Save Name' : 'Add Category';
      });
  });
})();
var productSaveConfirmModal = document.getElementById('productSaveConfirmModal');
var productSaveConfirmSummary = document.getElementById('productSaveConfirmSummary');
var pendingProductConversion = false;
var existingIngredientNames = productForm
  ? JSON.parse(productForm.dataset.existingNames || '[]')
  : [];
/** Validates the ingredient name and prevents duplicates in the current catalog. */
function validateProductName() {
  if (!productNameInput || !productNameError) return true;
  var name = productNameInput.value.trim();
  var currentId = Number(document.getElementById('productId').value) || 0;
  var duplicate =
    name !== '' &&
    existingIngredientNames.some(function (ingredient) {
      return (
        Number(ingredient.id) !== currentId &&
        String(ingredient.name).trim().toLocaleLowerCase() === name.toLocaleLowerCase()
      );
    });
  var message =
    name === ''
      ? 'Enter an ingredient name.'
      : duplicate
        ? 'An ingredient with this name already exists.'
        : '';
  productNameInput.setCustomValidity(duplicate ? message : '');
  productNameError.textContent = message;
  productNameError.hidden = !message;
  productNameInput.setAttribute('aria-invalid', message ? 'true' : 'false');
  return message === '';
}

/** Validates a stock quantity against the accepted precision and range. */
function validateProductQuantity(input, errorId, label) {
  if (!input || input.disabled) return true;
  var raw = input.value.trim();
  var message = '';
  var isQuantity = /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw);
  if (!isQuantity) {
    message = 'Enter a valid ' + label + ' using numbers only.';
  } else {
    var fraction = (raw.split('.')[1] || '').replace(/0+$/, '');
    var value = Number(raw);
    if (fraction.length > 6) {
      message =
        label.charAt(0).toUpperCase() +
        label.slice(1) +
        ' can have no more than six decimal places.';
    } else if (!Number.isFinite(value) || value < 0 || value > 9999999999.999999) {
      message = 'Enter a ' + label + ' within the supported range.';
    }
  }
  var error = document.getElementById(errorId);
  input.setCustomValidity(message);
  if (error) {
    error.textContent = message;
    error.hidden = !message;
  }
  input.setAttribute('aria-invalid', message ? 'true' : 'false');
  return message === '';
}

/** Validates the non-negative unit cost and its supported precision. */
function validateProductCost() {
  var input = document.getElementById('productCost');
  var error = document.getElementById('productCostError');
  if (!input) return true;
  var raw = input.value.trim();
  var value = Number(raw);
  var message = !/^(?:\d+(?:\.\d{1,4})?|\.\d{1,4})$/.test(raw)
    ? 'Enter a non-negative unit cost with no more than four decimal places.'
    : !Number.isFinite(value) || value < 0 || value > 9999999999.9999
      ? 'Enter a unit cost within the supported range.'
      : '';
  input.setCustomValidity(message);
  if (error) {
    error.textContent = message;
    error.hidden = !message;
  }
  input.setAttribute('aria-invalid', message ? 'true' : 'false');
  return message === '';
}

if (productForm && productNameInput) {
  productForm.addEventListener('submit', function (event) {
    var categoryInput = document.getElementById('productCategory');
    var categoryError = document.getElementById('productCategoryError');
    if (!categoryInput.value) {
      event.preventDefault();
      categoryError.textContent = 'Choose an ingredient category.';
      categoryError.hidden = false;
      if (productCategoryTrigger) productCategoryTrigger.focus();
      return;
    }
    if (!validateProductName()) {
      event.preventDefault();
      productNameInput.focus();
      return;
    }
    var initialValid =
      currentEditedIngredient ||
      validateProductQuantity(
        productInitialStock,
        'productInitialStockError',
        'initial stock quantity',
      );
    var minimumValid = validateProductQuantity(
      productMinimum,
      'productMinimumError',
      'minimum stock',
    );
    var costValid = validateProductCost();
    if (!initialValid || !minimumValid || !costValid) {
      event.preventDefault();
      var firstInvalid = !initialValid
        ? productInitialStock
        : !minimumValid
          ? productMinimum
          : document.getElementById('productCost');
      firstInvalid.focus();
      return;
    }
    if (!currentEditedIngredient) {
      if (productForm.dataset.createSubmitted === 'true') {
        event.preventDefault();
        return;
      }
      productForm.dataset.createSubmitted = 'true';
      var saveButton = productForm.querySelector('button[type="submit"]');
      if (saveButton) {
        saveButton.disabled = true;
        saveButton.textContent = 'Saving…';
      }
    }
  });
  productNameInput.addEventListener('input', function () {
    if (!productNameError.hidden) validateProductName();
  });
  productNameInput.addEventListener('invalid', function () {
    validateProductName();
  });
  [productInitialStock, productMinimum].forEach(function (input) {
    if (!input) return;
    input.addEventListener('invalid', function () {
      validateProductQuantity(
        input,
        input === productInitialStock ? 'productInitialStockError' : 'productMinimumError',
        input === productInitialStock ? 'initial stock quantity' : 'minimum stock',
      );
    });
    input.addEventListener('input', function () {
      if (input.getAttribute('aria-invalid') === 'true') {
        validateProductQuantity(
          input,
          input === productInitialStock ? 'productInitialStockError' : 'productMinimumError',
          input === productInitialStock ? 'initial stock quantity' : 'minimum stock',
        );
      }
    });
  });
  var productCostInput = document.getElementById('productCost');
  if (productCostInput) {
    productCostInput.addEventListener('invalid', validateProductCost);
    productCostInput.addEventListener('input', function () {
      if (productCostInput.getAttribute('aria-invalid') === 'true') validateProductCost();
    });
  }
}

/** Calculates the proposed stock and minimum-level conversion for an edit. */
function conversionDetails() {
  if (!currentEditedIngredient) return null;
  var oldUnit = canonicalInventoryUnit(currentEditedIngredient.unit);
  var newUnit = canonicalInventoryUnit(productUnit.value);
  if (oldUnit === newUnit) return { changed: false, oldUnit: oldUnit, newUnit: newUnit };
  var factor;
  var size = null;
  var sizeUnit = '';
  if (['bottle', 'can'].indexOf(oldUnit) !== -1 && unitDimension(newUnit)) {
    size = Number(conversionSizeInput.value);
    sizeUnit = canonicalInventoryUnit(conversionSizeUnit.value);
    var sizeRaw = conversionSizeInput.value.trim();
    var sizeFraction = sizeRaw.split('.')[1] || '';
    if (
      !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(sizeRaw) ||
      sizeFraction.replace(/0+$/, '').length > 6 ||
      !Number.isFinite(size) ||
      size <= 0
    )
      return null;
    factor = convertInventoryQuantity(size, sizeUnit, newUnit);
  } else {
    factor = convertInventoryQuantity(1, oldUnit, newUnit);
  }
  if (!Number.isFinite(factor) || factor <= 0) return null;
  var newStock = Number(currentEditedIngredient.current_stock) * factor;
  var minimumWasEdited = document.getElementById('productMinimumDirty').value === '1';
  var newMinimum = minimumWasEdited
    ? Number(productMinimum.value)
    : Number(currentEditedIngredient.minimum_stock) * factor;
  if (!Number.isFinite(newStock) || !Number.isFinite(newMinimum) || newMinimum < 0) return null;
  return {
    changed: true,
    oldUnit: oldUnit,
    newUnit: newUnit,
    factor: factor,
    size: size,
    sizeUnit: sizeUnit,
    oldStock: Number(currentEditedIngredient.current_stock),
    newStock: newStock,
    oldMinimum: Number(currentEditedIngredient.minimum_stock),
    newMinimum: newMinimum,
    batchCount: Number(currentEditedIngredient.batch_count || 0),
    recipeCount: Number(currentEditedIngredient.recipe_count || 0),
  };
}

/** Updates the conversion preview and flags recipe-linked unit changes. */
function refreshUnitConversionPreview() {
  if (!currentEditedIngredient) return;
  var oldUnit = canonicalInventoryUnit(currentEditedIngredient.unit);
  var newUnit = canonicalInventoryUnit(productUnit.value);
  var unitChanged = oldUnit !== newUnit;
  var needsMeasuredSize =
    ['bottle', 'can'].indexOf(oldUnit) !== -1 && unitDimension(newUnit) !== '';
  unitConversionFields.hidden = !needsMeasuredSize;
  var details = conversionDetails();
  var hasRecipes = Number(currentEditedIngredient.recipe_count || 0) > 0;
  var recipeWarning = hasRecipes
    ? 'BLOCKED: This ingredient is used by ' +
      currentEditedIngredient.recipe_count +
      ' recipe(s). Edit every affected recipe and set this ingredient line to an equivalent quantity in ' +
      newUnit +
      ', save those recipes, then retry. Recipe quantities are not converted automatically.'
    : '';
  productMinimum.labels[0].textContent =
    'Minimum Stock Level (' + (unitChanged ? newUnit : oldUnit) + ')';
  unitConversionPreview.classList.toggle('is-blocked', unitChanged && hasRecipes);
  if (!unitChanged) {
    if (document.getElementById('productMinimumDirty').value !== '1') {
      productMinimum.value = formatInventoryInput(currentEditedIngredient.minimum_stock);
    }
    unitConversionPreview.hidden = true;
    return;
  }
  if (!details) {
    var conversionMessage = needsMeasuredSize
      ? 'Enter a measured size and compatible unit. No package size or density will be assumed.'
      : 'This unit conversion is incompatible and cannot be saved.';
    unitConversionPreview.textContent = [conversionMessage, recipeWarning]
      .filter(Boolean)
      .join('\n\n');
    unitConversionPreview.hidden = false;
    return;
  }
  if (document.getElementById('productMinimumDirty').value !== '1') {
    productMinimum.value = formatInventoryInput(details.newMinimum);
  }
  var factorDescription =
    details.size === null
      ? 'Conversion factor: ' +
        formatPreciseInventoryQuantity(details.factor) +
        ' ' +
        newUnit +
        ' per ' +
        oldUnit +
        '.'
      : 'Measured factor: 1 ' +
        oldUnit +
        ' = ' +
        formatPreciseInventoryQuantity(details.size) +
        ' ' +
        details.sizeUnit +
        ' = ' +
        formatPreciseInventoryQuantity(details.factor) +
        ' ' +
        newUnit +
        '.';
  var batchNote = details.batchCount
    ? '\nStock batch records remain unchanged in their existing units.'
    : '';
  var previewLines = [
    'Current stock: ' + formatPreciseInventoryQuantity(details.oldStock) + ' ' + oldUnit,
    factorDescription,
    'Converted stock: ' + formatPreciseInventoryQuantity(details.newStock) + ' ' + newUnit,
    'Current minimum stock: ' + formatPreciseInventoryQuantity(details.oldMinimum) + ' ' + oldUnit,
    'Converted minimum stock: ' +
      formatPreciseInventoryQuantity(details.newMinimum) +
      ' ' +
      newUnit,
    'Historical transactions remain unchanged and retain their original units and quantities.' +
      batchNote,
    recipeWarning,
  ];
  unitConversionPreview.textContent = previewLines.filter(Boolean).join('\n');
  unitConversionPreview.hidden = false;
}

document.querySelectorAll('.edit-product').forEach(function (button) {
  button.addEventListener('click', function () {
    var p;
    try {
      p = JSON.parse(button.dataset.product);
    } catch (e) {
      return;
    }
    currentEditedIngredient = p;
    resetProductCustomUnit();
    productNameInput.setCustomValidity('');
    productNameError.hidden = true;
    productNameInput.setAttribute('aria-invalid', 'false');
    document.getElementById('productModalTitle').textContent = 'Edit ingredient';
    document.getElementById('productModalDescription').textContent =
      'Edit ingredient details. Use stock transactions to change its current quantity.';
    document.getElementById('productInitialStockField').hidden = true;
    productInitialStock.disabled = true;
    document.getElementById('productInitialStockError').hidden = true;
    document.getElementById('productMinimumError').hidden = true;
    document.getElementById('productCostError').hidden = true;
    document.getElementById('productId').value = p.id || '';
    document.getElementById('productName').value = p.name || '';
    var categoryValue = String(p.category_id || '');
    var defaultCategory = document.querySelector(
      '#productCategoryOptions .ingredient-category-chip:not(:disabled)',
    );
    setIngredientCategory(
      categoryValue || (defaultCategory ? defaultCategory.dataset.categoryId : ''),
    );
    var unitValue = isKnownInventoryUnit(p.unit)
      ? canonicalInventoryUnit(p.unit)
      : String(p.unit || '');
    productUnit.value = unitValue;
    updateProductCostUnit();
    if (productCategoryPopover) productCategoryPopover.hidden = true;
    if (productCategoryTrigger) productCategoryTrigger.setAttribute('aria-expanded', 'false');
    if (productCategorySearch) productCategorySearch.value = '';
    document.getElementById('productOriginalUnit').value = String(p.unit || '');
    document.getElementById('productConversionConfirmed').value = '0';
    document.getElementById('productMinimumDirty').value = '0';
    productMinimum.value = formatInventoryInput(p.minimum_stock);
    document.getElementById('productCost').value = String(p.unit_cost || 0);
    ['productCost'].forEach(function (id) {
      var field = document.getElementById(id);
      if (field) field.setAttribute('value', field.value || '0');
    });
    conversionSizeInput.value = '';
    unitConversionPreview.hidden = true;
    refreshUnitConversionPreview();
    var modal = document.getElementById('productModal');
    window.beanStackDialog.open(modal);
  });
});
if (productForm && productMinimum && productUnit && productSaveConfirmModal) {
  productMinimum.addEventListener('input', function () {
    if (currentEditedIngredient) document.getElementById('productMinimumDirty').value = '1';
    refreshUnitConversionPreview();
  });
  productUnit.addEventListener('change', function () {
    updateProductCostUnit();
    document.getElementById('productMinimumDirty').value = '0';
    document.getElementById('productConversionConfirmed').value = '0';
    refreshUnitConversionPreview();
  });
  conversionSizeInput.addEventListener('input', refreshUnitConversionPreview);
  conversionSizeUnit.addEventListener('change', refreshUnitConversionPreview);

  productForm.addEventListener('submit', function (event) {
    if (productForm.dataset.allowSubmit === 'true') return;
    if (event.defaultPrevented) return;
    document.getElementById('productConversionConfirmed').value = '0';
    if (!currentEditedIngredient) return;
    var oldUnit = canonicalInventoryUnit(currentEditedIngredient.unit);
    var newUnit = canonicalInventoryUnit(productUnit.value);
    if (oldUnit === newUnit) return;
    event.preventDefault();
    var details = conversionDetails();
    if (!details) {
      refreshUnitConversionPreview();
      return;
    }
    if (details.recipeCount > 0) {
      refreshUnitConversionPreview();
      return;
    }
    productSaveConfirmSummary.textContent = unitConversionPreview.textContent;
    pendingProductConversion = true;
    window.beanStackDialog.open(productSaveConfirmModal);
  });

  function cancelProductConversion() {
    pendingProductConversion = false;
    document.getElementById('productConversionConfirmed').value = '0';
    window.beanStackDialog.close(productSaveConfirmModal);
  }
  document
    .getElementById('productSaveConfirmCancel')
    .addEventListener('click', cancelProductConversion);
  document
    .getElementById('productSaveConfirmClose')
    .addEventListener('click', cancelProductConversion);
  productSaveConfirmModal.addEventListener('click', function (event) {
    if (event.target === productSaveConfirmModal) cancelProductConversion();
  });
  document.getElementById('productSaveConfirmButton').addEventListener('click', function () {
    if (!pendingProductConversion) return;
    var details = conversionDetails();
    if (!details || details.recipeCount > 0) {
      cancelProductConversion();
      refreshUnitConversionPreview();
      return;
    }
    refreshUnitConversionPreview();
    if (productSaveConfirmSummary.textContent !== unitConversionPreview.textContent) {
      productSaveConfirmSummary.textContent = unitConversionPreview.textContent;
      return;
    }
    document.getElementById('productConversionConfirmed').value = '1';
    productForm.dataset.allowSubmit = 'true';
    pendingProductConversion = false;
    this.disabled = true;
    HTMLFormElement.prototype.submit.call(productForm);
  });
}

// Stock transactions validate units and quantities before sending the change.
var transactionForm = document.getElementById('productTransactionForm');
var currentTransactionContext = null;
var transactionInProgress = false;

/** Calculates the validated stock result for the current transaction form. */
function transactionDetails() {
  if (!currentTransactionContext) return null;
  var input = document.getElementById('productTransactionQuantity');
  var raw = input.value.trim();
  if (!/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw)) return null;
  var fraction = (raw.split('.')[1] || '').replace(/0+$/, '');
  if (fraction.length > 6) return null;
  var entered = Number(raw);
  var type = document.getElementById('productTransactionType').value;
  if (!Number.isFinite(entered) || entered < 0 || (type !== 'Stock Adjustment' && entered <= 0))
    return null;
  var inputUnit = document.getElementById('transactionQuantityUnit').value;
  var converted = convertInventoryQuantity(entered, inputUnit, currentTransactionContext.unit);
  if (converted === null) return null;
  var stock = currentTransactionContext.stock;
  var result =
    type === 'Stock Adjustment'
      ? converted
      : stock + (type === 'Stock In' ? converted : -converted);
  if (!Number.isFinite(result) || result < -0.0000005) return null;
  return {
    entered: entered,
    inputUnit: inputUnit,
    converted: converted,
    current: stock,
    result: Math.max(0, result),
    type:
      type === 'Stock Out' && document.getElementById('removeStockReason').value === 'waste'
        ? 'Waste'
        : type,
    unit: currentTransactionContext.unit,
  };
}

/** Returns the first actionable error for an invalid stock transaction. */
function transactionValidationMessage() {
  if (!currentTransactionContext) return 'Choose an ingredient and retry.';
  var input = document.getElementById('productTransactionQuantity');
  var raw = input.value.trim();
  if (!/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw)) return 'Enter a valid quantity using numbers only.';
  var fraction = (raw.split('.')[1] || '').replace(/0+$/, '');
  if (fraction.length > 6) return 'Enter no more than six decimal places.';
  var entered = Number(raw);
  var type = document.getElementById('productTransactionType').value;
  if (!Number.isFinite(entered) || entered < 0 || (type !== 'Stock Adjustment' && entered <= 0)) {
    return type === 'Stock Adjustment'
      ? 'Enter a stock count of zero or greater.'
      : 'Enter a quantity greater than zero.';
  }
  var inputUnit = document.getElementById('transactionQuantityUnit').value;
  var converted = convertInventoryQuantity(entered, inputUnit, currentTransactionContext.unit);
  if (converted === null) return 'Choose a compatible unit for this ingredient.';
  if (type === 'Stock Out' && converted > currentTransactionContext.stock) {
    return (
      'You cannot remove more than the available ' +
      formatInventoryInput(currentTransactionContext.stock) +
      ' ' +
      currentTransactionContext.unit +
      '.'
    );
  }
  if (
    type === 'Stock Out' &&
    document.getElementById('removeStockReason').value === 'waste' &&
    !document.getElementById('transactionRemarks').value.trim()
  ) {
    return 'Enter the reason for this waste.';
  }
  return 'The quantity is invalid. Review it and try again.';
}

/** Shows the projected stock total for the selected transaction. */
function refreshTransactionPreview() {
  var resultElement = document.getElementById('transactionResultStock');
  if (!resultElement) return;
  var details = transactionDetails();
  resultElement.textContent = details ? formatInventoryDisplay(details.result, details.unit) : '—';
}

document
  .getElementById('productTransactionQuantity')
  .addEventListener('input', refreshTransactionPreview);
document
  .getElementById('transactionQuantityUnit')
  .addEventListener('change', refreshTransactionPreview);
document.getElementById('removeStockReason').addEventListener('change', refreshTransactionPreview);
document.getElementById('transactionRemarks').addEventListener('input', refreshTransactionPreview);
transactionForm.addEventListener('submit', function (event) {
  event.preventDefault();
  if (transactionInProgress) return;
  var details = transactionDetails();
  if (!details) {
    var error = document.getElementById('ingredientTransactionError');
    error.textContent = transactionValidationMessage();
    error.hidden = false;
    refreshTransactionPreview();
    document.getElementById('productTransactionQuantity').focus();
    return;
  }
  document.getElementById('ingredientTransactionError').hidden = true;
  document.getElementById('transactionConfirmed').value = '1';
  transactionInProgress = true;
  var saveButton = transactionForm.querySelector('button[type="submit"]');
  saveButton.disabled = true;
  saveButton.textContent = 'Saving…';
  fetch(window.location.href, {
    method: 'POST',
    body: new FormData(transactionForm),
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  })
    .then(async function (response) {
      var result;
      try {
        result = await response.json();
      } catch (parseError) {
        throw new Error(
          'The stock change could not be verified. Your entered values have been kept.',
        );
      }
      if (!response.ok || !result || result.success !== true) {
        throw new Error(
          result && typeof result.message === 'string'
            ? result.message
            : 'Stock could not be saved. Your entered values have been kept.',
        );
      }
      window.location.reload();
    })
    .catch(function (error) {
      var message = document.getElementById('ingredientTransactionError');
      message.textContent =
        error instanceof Error
          ? error.message
          : 'Stock could not be saved. Your entered values have been kept.';
      message.hidden = false;
    })
    .finally(function () {
      transactionInProgress = false;
      document.getElementById('transactionConfirmed').value = '0';
      saveButton.disabled = false;
      saveButton.textContent = 'Save Transaction';
    });
});

/** Initializes the stock transaction dialog from the clicked ingredient row. */
function openProductTransaction(button) {
  var modal = document.getElementById('productTransactionModal');
  var productId = document.getElementById('productTransactionProductId');
  var productName = document.getElementById('productTransactionProductName');
  var available = document.getElementById('productTransactionAvailable');
  var type = document.getElementById('productTransactionType');
  var title = document.getElementById('productTransactionTitle');
  var quantityInput = document.getElementById('productTransactionQuantity');
  var quantityLabel = document.getElementById('productTransactionQuantityLabel');
  var quantityUnitSelect = document.getElementById('transactionQuantityUnit');
  var removeReasonField = document.getElementById('removeStockReasonField');
  var removeReasonSelect = document.getElementById('removeStockReason');
  var remarksInput = document.getElementById('transactionRemarks');
  var remarksLabel = document.getElementById('transactionRemarksLabel');
  productId.value = button.dataset.productId;
  document.getElementById('transactionConfirmed').value = '0';
  productName.value = button.dataset.productName;
  var availableStock = Number(String(button.dataset.productStock || '0').replace(/,/g, ''));
  var formattedStock = Number.isFinite(availableStock)
    ? formatInventoryDisplay(availableStock, button.dataset.productUnitStorage)
    : '0 ' + button.dataset.productUnit;
  currentTransactionContext = {
    stock: availableStock,
    unit: button.dataset.productUnitStorage,
  };
  available.textContent = 'Current stock: ' + formattedStock;
  var compatibleUnits = [];
  try {
    compatibleUnits = JSON.parse(button.dataset.compatibleUnits || '[]');
  } catch (e) {
    compatibleUnits = [];
  }
  quantityUnitSelect.replaceChildren();
  compatibleUnits.forEach(function (unit) {
    var option = document.createElement('option');
    option.value = unit;
    option.textContent = unit;
    quantityUnitSelect.appendChild(option);
  });
  var defaultQuantityUnit = canonicalInventoryUnit(button.dataset.productUnitStorage);
  quantityUnitSelect.value =
    compatibleUnits.indexOf(defaultQuantityUnit) !== -1
      ? defaultQuantityUnit
      : button.dataset.productUnitStorage;
  type.value = button.dataset.stockType;
  title.textContent =
    button.dataset.stockType === 'Stock In'
      ? 'Add Stock'
      : button.dataset.stockType === 'Stock Out'
        ? 'Remove Stock'
        : button.dataset.stockType;
  if (removeReasonField) removeReasonField.hidden = button.dataset.stockType !== 'Stock Out';
  if (removeReasonSelect && button.dataset.stockType !== 'Stock Out')
    removeReasonSelect.value = 'usage';
  if (remarksInput) remarksInput.value = '';
  document.getElementById('ingredientTransactionError').hidden = true;
  if (button.dataset.stockType === 'Stock Adjustment') {
    quantityLabel.textContent = 'Actual counted stock (' + quantityUnitSelect.value + ')';
    quantityInput.value = formatInventoryInput(availableStock);
  } else {
    quantityLabel.textContent = 'Quantity (' + quantityUnitSelect.value + ')';
    quantityInput.value = '';
  }
  quantityUnitSelect.onchange = function () {
    var labelPrefix =
      button.dataset.stockType === 'Stock Adjustment' ? 'Actual counted stock' : 'Quantity';
    quantityLabel.textContent = labelPrefix + ' (' + quantityUnitSelect.value + ')';
    refreshTransactionPreview();
  };
  function updateWasteReasonRequirement() {
    var isWaste =
      type.value === 'Stock Out' && removeReasonSelect && removeReasonSelect.value === 'waste';
    if (remarksInput) remarksInput.required = isWaste;
    if (remarksLabel) remarksLabel.textContent = isWaste ? 'Waste reason (required)' : 'Remarks';
  }
  if (removeReasonSelect) removeReasonSelect.onchange = updateWasteReasonRequirement;
  updateWasteReasonRequirement();
  refreshTransactionPreview();
  window.beanStackDialog.open(modal);
}
document.querySelectorAll('.product-stock-action:not([hidden])').forEach(function (button) {
  button.addEventListener('click', function () {
    openProductTransaction(button);
  });
});
var restockIngredientId = new URLSearchParams(window.location.search).get('stock_in_ingredient');
if (restockIngredientId) {
  function openRequestedRestock() {
    var restockButton = Array.from(
      document.querySelectorAll('.product-stock-action[data-stock-type="Stock In"]'),
    ).find(function (button) {
      return button.dataset.productId === restockIngredientId;
    });
    if (restockButton) {
      var restockUrl = new URL(window.location.href);
      restockUrl.searchParams.delete('stock_in_ingredient');
      window.history.replaceState({}, '', restockUrl);
      openProductTransaction(restockButton);
    } else {
      console.error('The requested ingredient is not available for stock-in.');
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', openRequestedRestock, { once: true });
  } else {
    openRequestedRestock();
  }
}
/** Opens and closes the admin-only unit-cost dialog. */
(function () {
  var dialog = document.getElementById('ingredientUnitCostDialog');
  if (!dialog) return;
  document.querySelectorAll('[data-open-ingredient-costs]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!dialog.open) dialog.showModal();
    });
  });
  document.querySelectorAll('[data-close-ingredient-costs]').forEach(function (button) {
    button.addEventListener('click', function () {
      dialog.close();
    });
  });
})();

/** Handles selecting, restoring, and permanently deleting archived ingredients. */
(function () {
  var dialog = document.getElementById('ingredientArchiveDialog');
  if (!dialog) return;
  document.querySelectorAll('[data-open-ingredient-archive]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!dialog.open) dialog.showModal();
    });
  });
  document.querySelectorAll('[data-close-ingredient-archive]').forEach(function (button) {
    button.addEventListener('click', function () {
      dialog.close();
    });
  });
  var form = document.getElementById('archivedIngredientsForm');
  if (!form) return;
  var confirmationDialog = document.getElementById('archiveDeleteDialog');
  var checkboxes = Array.prototype.slice.call(
    form.querySelectorAll('input[name="ingredient_ids[]"]'),
  );
  var selectAll = document.getElementById('selectAllArchivedIngredients');
  var selectionCount = document.getElementById('archivedIngredientSelectionCount');
  var actionInput = document.getElementById('archivedIngredientsAction');
  var restoreButton = document.getElementById('restoreArchivedIngredients');
  var deleteButton = document.getElementById('showArchiveDeleteConfirmation');
  var confirmationText = document.getElementById('archiveDeleteConfirmationText');
  var confirmDeleteButton = document.getElementById('confirmArchiveDelete');
  /** Returns the archived ingredient checkboxes currently selected. */
  function selectedCheckboxes() {
    return checkboxes.filter(function (checkbox) {
      return checkbox.checked;
    });
  }
  function closeDeleteConfirmation() {
    if (confirmationDialog.open) confirmationDialog.close();
    form.dataset.deleteConfirmed = 'false';
    actionInput.value = 'restore_archived_ingredients';
  }
  /** Synchronizes selection count, bulk-action buttons, and select-all state. */
  function updateSelection() {
    var selectedCount = selectedCheckboxes().length;
    selectionCount.textContent = selectedCount + ' selected';
    restoreButton.disabled = selectedCount === 0;
    deleteButton.disabled = selectedCount === 0;
    selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
    selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
  }
  selectAll.addEventListener('change', function () {
    checkboxes.forEach(function (checkbox) {
      checkbox.checked = selectAll.checked;
    });
    closeDeleteConfirmation();
    updateSelection();
  });
  checkboxes.forEach(function (checkbox) {
    checkbox.addEventListener('change', function () {
      closeDeleteConfirmation();
      updateSelection();
    });
  });
  restoreButton.addEventListener('click', function () {
    actionInput.value = 'restore_archived_ingredients';
  });
  deleteButton.addEventListener('click', function () {
    var count = selectedCheckboxes().length;
    if (!count) return;
    form.dataset.deleteConfirmed = 'false';
    var selectedLabel = count === 1 ? ' ingredient' : ' ingredients';
    confirmationText.textContent =
      count +
      selectedLabel +
      ' will be permanently deleted. Transaction history will be kept, but stock batches and recipe links will be removed.';
    if (!confirmationDialog.open) confirmationDialog.showModal();
  });
  confirmDeleteButton.addEventListener('click', function () {
    form.dataset.deleteConfirmed = 'true';
    actionInput.value = 'delete_archived_ingredients';
  });
  form.addEventListener('submit', function (event) {
    if (
      actionInput.value === 'delete_archived_ingredients' &&
      form.dataset.deleteConfirmed !== 'true'
    ) {
      event.preventDefault();
      actionInput.value = 'restore_archived_ingredients';
      deleteButton.click();
    }
  });
  confirmationDialog.addEventListener('close', function () {
    form.dataset.deleteConfirmed = 'false';
    actionInput.value = 'restore_archived_ingredients';
  });
  dialog.addEventListener('close', function () {
    if (confirmationDialog.open) confirmationDialog.close();
    form.dataset.deleteConfirmed = 'false';
    actionInput.value = 'restore_archived_ingredients';
  });
  updateSelection();
})();
