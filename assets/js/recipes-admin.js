/** Manages the recipe library, editor, categories, image cropper, and publishing flow. */
(function () {
  var data = window.beanStackRecipeData || { products: {}, ingredients: {}, units: {} };
  var productId = document.getElementById('recipeProductId');
  var productSearch = document.getElementById('recipeProductSearch');
  var categoryInput = document.getElementById('recipeCategory');
  var pickerSearch = document.getElementById('ingredientSearch');
  var pickerResults = document.getElementById('ingredientPickerResults');
  var pickerMessage = document.getElementById('ingredientPickerMessage');
  var rows = document.getElementById('recipeRows');
  var form = document.getElementById('recipeForm');
  var yieldInput = document.getElementById('recipeYield');
  var sellingPriceInput = document.getElementById('recipeSellingPrice');
  var message = document.getElementById('recipeMessage');
  var editorModal = document.getElementById('recipeEditorModal');
  var recipeCategoryFilter = document.getElementById('recipeCategoryFilter');
  var categoryManagerModal = document.getElementById('recipeCategoryManagerModal');
  var categoryManagerForm = document.getElementById('recipeCategoryManagerForm');
  var categoryManagerList = document.getElementById('recipeCategoryManagerList');
  var categoryManagerMessage = document.getElementById('recipeCategoryManagerMessage');
  var categoryManagerError = document.getElementById('recipeCategoryManagerError');
  var categoryManagerInput = document.getElementById('recipeCategoryName');
  var categoryManagerOperation = document.getElementById('recipeCategoryOperation');
  var categoryManagerId = document.getElementById('recipeCategoryId');
  var categoryManagerSaveButton = document.getElementById('saveRecipeCategory');
  var categoryManagerCancelEdit = document.getElementById('cancelRecipeCategoryEdit');
  var categoryDeleteConfirm = document.getElementById('recipeCategoryDeleteConfirm');
  var pendingCategoryDelete = null;
  var categorySaveInProgress = false;
  var recipeImageInput = document.getElementById('recipeImageInput');
  var recipeImageAction = document.getElementById('recipeImageAction');
  var recipeImagePreview = document.getElementById('recipeImagePreview');
  var recipeImageError = document.getElementById('recipeImageError');
  var keepRecipeImageButton = document.getElementById('keepRecipeImage');
  var removeRecipeImageButton = document.getElementById('removeRecipeImage');
  var cropRecipeImageButton = document.getElementById('cropRecipeImage');
  var recipeImagePreviewUrl = null;
  var recipeCropCanvas = document.getElementById('recipeCropCanvas');
  var recipeCropPreview = document.getElementById('recipeCropPreview');
  var recipeCropImage = null;
  var recipeCropPositionX = 0.5;
  var recipeCropPositionY = 0.5;
  var recipeCropZoom = document.getElementById('recipeCropZoom');
  var recipeCropDragging = null;
  var overwriteIntent = '';
  var editorMode = 'create';
  var modalFocus = null;
  var recipeSubmitAttempted = false;
  var recipeSaveInProgress = false;
  var unitSpecs = data.units || {};
  /** Maps supported unit aliases to recipe conversion keys. */
  function normalizeUnit(unit) {
    var key = String(unit || '')
      .trim()
      .toLowerCase();
    var aliases = {
      liter: 'l',
      litre: 'l',
      liters: 'l',
      litres: 'l',
      ml: 'ml',
      milliliter: 'ml',
      milliliters: 'ml',
      millilitre: 'ml',
      millilitres: 'ml',
      pcs: 'pc',
      piece: 'pc',
      pieces: 'pc',
    };
    key = aliases[key] || key;
    return unitSpecs[key] ? key : '';
  }
  function unitLabel(unit) {
    var key = String(unit || '')
      .trim()
      .toLowerCase();
    if (['l', 'liter', 'litre', 'liters', 'litres'].indexOf(key) !== -1) return 'L';
    if (['ml', 'milliliter', 'milliliters', 'millilitre', 'millilitres'].indexOf(key) !== -1)
      return 'mL';
    if (['pc', 'pcs', 'piece', 'pieces'].indexOf(key) !== -1) return 'pc';
    return unit;
  }
  function number(value) {
    var n = Number(value);
    return Number.isFinite(n) ? n : 0;
  }
  function format(value) {
    var rounded = Math.round((number(value) + Number.EPSILON) * 100) / 100;
    if (rounded === 0) return '0';
    return rounded.toLocaleString(undefined, {
      minimumFractionDigits: Number.isInteger(rounded) ? 0 : 2,
      maximumFractionDigits: 2,
    });
  }
  /** Checks the accepted positive price format and supported monetary range. */
  function validSellingPrice(value) {
    var raw = String(value === null || value === undefined ? '' : value).trim(),
      amount = Number(raw);
    return (
      /^\d{1,10}(?:\.\d{1,2})?$/.test(raw) &&
      Number.isFinite(amount) &&
      amount > 0 &&
      amount <= 9999999999.99
    );
  }
  function product(id) {
    return data.products[String(id)] || null;
  }
  function optionIdForValue(list, value, attribute) {
    var normalized = String(value || '')
      .trim()
      .toLocaleLowerCase();
    var option = Array.prototype.find.call(list.options, function (item) {
      return item.value.trim().toLocaleLowerCase() === normalized;
    });
    return option ? option.dataset[attribute] || '' : '';
  }
  function statusLabel(status, displayStatus) {
    return (
      displayStatus ||
      { published: 'Available', draft: 'Draft', incomplete: 'Incomplete', no_recipe: 'No Recipe' }[
        status
      ] ||
      'No Recipe'
    );
  }
  /** Converts a quantity only when both units share a known dimension. */
  function convert(value, from, to) {
    var a = unitSpecs[normalizeUnit(from)],
      b = unitSpecs[normalizeUnit(to)];
    return !a || !b || a.dimension !== b.dimension ? null : (number(value) * a.factor) / b.factor;
  }
  function showMessage(text, type) {
    message.textContent = text;
    message.dataset.kind = type || 'info';
    message.hidden = !text;
  }
  function setRecipeImagePreview(path, alt) {
    recipeImagePreview.onerror = function () {
      recipeImagePreview.onerror = null;
      recipeImagePreview.src = 'assets/recipe-placeholder.svg';
    };
    recipeImagePreview.src = path || 'assets/recipe-placeholder.svg';
    recipeImagePreview.alt = alt || 'No recipe image selected';
  }
  function updateRecipeImageEditor(selected) {
    if (recipeImagePreviewUrl) {
      URL.revokeObjectURL(recipeImagePreviewUrl);
      recipeImagePreviewUrl = null;
    }
    recipeImageInput.value = '';
    recipeImageAction.value = 'keep';
    recipeImageError.hidden = true;
    keepRecipeImageButton.hidden = true;
    removeRecipeImageButton.disabled = !(selected && selected.image_url);
    cropRecipeImageButton.disabled = !(selected && selected.image_url);
    setRecipeImagePreview(
      selected && selected.image_url,
      selected && selected.image_url ? selected.name + ' recipe image' : 'No recipe image selected',
    );
    updateSummary();
  }
  function cropRatio() {
    return document.getElementById('recipeCropRatio').value === '1:1' ? 1 : 4 / 3;
  }
  /** Draws the movable crop and matching output preview on their canvases. */
  function drawRecipeCrop() {
    if (!recipeCropImage || !recipeCropCanvas.clientWidth) return;
    var ratio = cropRatio();
    var scaleFactor = Math.min(window.devicePixelRatio || 1, 2);
    var width = Math.max(4, Math.round(recipeCropCanvas.clientWidth * scaleFactor));
    if (ratio === 4 / 3) width = Math.max(4, Math.round(width / 4) * 4);
    var height = ratio === 1 ? width : (width * 3) / 4;
    if (recipeCropCanvas.width !== width || recipeCropCanvas.height !== height) {
      recipeCropCanvas.width = width;
      recipeCropCanvas.height = height;
    }
    var context = recipeCropCanvas.getContext('2d');
    var scale =
      Math.max(width / recipeCropImage.naturalWidth, height / recipeCropImage.naturalHeight) *
      Number(recipeCropZoom.value);
    var imageWidth = recipeCropImage.naturalWidth * scale,
      imageHeight = recipeCropImage.naturalHeight * scale;
    var extraX = Math.max(0, imageWidth - width),
      extraY = Math.max(0, imageHeight - height);
    var offsetX = -extraX * recipeCropPositionX,
      offsetY = -extraY * recipeCropPositionY;
    context.clearRect(0, 0, width, height);
    context.fillStyle = '#f5eee5';
    context.fillRect(0, 0, width, height);
    context.drawImage(recipeCropImage, offsetX, offsetY, imageWidth, imageHeight);
    var previewRatio = ratio,
      previewWidth = 600,
      previewHeight = Math.round(previewWidth / previewRatio);
    recipeCropPreview.width = previewWidth;
    recipeCropPreview.height = previewHeight;
    var previewContext = recipeCropPreview.getContext('2d');
    previewContext.clearRect(0, 0, previewWidth, previewHeight);
    previewContext.fillStyle = '#f5eee5';
    previewContext.fillRect(0, 0, previewWidth, previewHeight);
    previewContext.drawImage(
      recipeCropImage,
      Math.max(0, -offsetX / scale),
      Math.max(0, -offsetY / scale),
      width / scale,
      height / scale,
      0,
      0,
      previewWidth,
      previewHeight,
    );
  }
  /** Loads the current image into the crop editor, reporting image-load errors. */
  function openRecipeCropEditor() {
    var source = recipeImagePreview.currentSrc || recipeImagePreview.src;
    recipeImageError.hidden = true;
    if (!source || source.indexOf('recipe-placeholder.svg') !== -1) {
      recipeImageError.textContent = 'Choose a recipe image before opening the crop editor.';
      recipeImageError.hidden = false;
      return;
    }
    var image = new Image();
    image.onload = function () {
      recipeCropImage = image;
      recipeCropPositionX = 0.5;
      recipeCropPositionY = 0.5;
      recipeCropZoom.value = '1';
      document.getElementById('recipeCropMessage').hidden = true;
      openModal('recipeImageCropModal');
      window.requestAnimationFrame(drawRecipeCrop);
    };
    image.onerror = function () {
      recipeImageError.textContent = 'The selected image could not be opened for cropping.';
      recipeImageError.hidden = false;
    };
    image.src = source;
  }
  cropRecipeImageButton.addEventListener('click', openRecipeCropEditor);
  document.getElementById('recipeCropRatio').addEventListener('change', function () {
    recipeCropPositionX = 0.5;
    recipeCropPositionY = 0.5;
    drawRecipeCrop();
  });
  recipeCropZoom.addEventListener('input', drawRecipeCrop);
  document.getElementById('resetRecipeCrop').addEventListener('click', function () {
    recipeCropPositionX = 0.5;
    recipeCropPositionY = 0.5;
    recipeCropZoom.value = '1';
    drawRecipeCrop();
  });
  recipeCropCanvas.addEventListener('pointerdown', function (event) {
    if (!recipeCropImage) return;
    recipeCropDragging = { x: event.clientX, y: event.clientY };
    recipeCropCanvas.setPointerCapture(event.pointerId);
  });
  recipeCropCanvas.addEventListener('pointermove', function (event) {
    if (!recipeCropDragging || !recipeCropImage) return;
    var ratio = cropRatio(),
      factor = Math.min(window.devicePixelRatio || 1, 2);
    var width = Math.max(4, Math.round(recipeCropCanvas.clientWidth * factor));
    if (ratio === 4 / 3) width = Math.max(4, Math.round(width / 4) * 4);
    var height = ratio === 1 ? width : (width * 3) / 4;
    var scale =
      Math.max(width / recipeCropImage.naturalWidth, height / recipeCropImage.naturalHeight) *
      Number(recipeCropZoom.value);
    var extraX = Math.max(0, recipeCropImage.naturalWidth * scale - width);
    var extraY = Math.max(0, recipeCropImage.naturalHeight * scale - height);
    var deltaX = (event.clientX - recipeCropDragging.x) * factor;
    var deltaY = (event.clientY - recipeCropDragging.y) * factor;
    recipeCropPositionX = extraX
      ? Math.max(0, Math.min(1, recipeCropPositionX - deltaX / extraX))
      : recipeCropPositionX;
    recipeCropPositionY = extraY
      ? Math.max(0, Math.min(1, recipeCropPositionY - deltaY / extraY))
      : recipeCropPositionY;
    recipeCropDragging = { x: event.clientX, y: event.clientY };
    drawRecipeCrop();
  });
  recipeCropCanvas.addEventListener('pointerup', function () {
    recipeCropDragging = null;
  });
  recipeCropCanvas.addEventListener('pointercancel', function () {
    recipeCropDragging = null;
  });
  document.getElementById('applyRecipeCrop').addEventListener('click', function () {
    var cropMessage = document.getElementById('recipeCropMessage');
    var applyButton = this;
    if (!recipeCropImage) return;
    if (typeof DataTransfer === 'undefined' || typeof File === 'undefined') {
      cropMessage.textContent =
        'This browser cannot attach the cropped image. Choose a newer browser or upload the original image.';
      cropMessage.hidden = false;
      return;
    }
    applyButton.disabled = true;
    cropMessage.hidden = true;
    var ratio = cropRatio(),
      output = document.createElement('canvas');
    output.width = 1200;
    output.height = Math.round(output.width / ratio);
    var scale =
      Math.max(
        recipeCropCanvas.width / recipeCropImage.naturalWidth,
        recipeCropCanvas.height / recipeCropImage.naturalHeight,
      ) * Number(recipeCropZoom.value);
    var extraX = Math.max(0, recipeCropImage.naturalWidth * scale - recipeCropCanvas.width);
    var extraY = Math.max(0, recipeCropImage.naturalHeight * scale - recipeCropCanvas.height);
    var offsetX = -extraX * recipeCropPositionX,
      offsetY = -extraY * recipeCropPositionY;
    var sx = Math.max(0, -offsetX / scale),
      sy = Math.max(0, -offsetY / scale);
    var sw = recipeCropCanvas.width / scale,
      sh = recipeCropCanvas.height / scale;
    var outputContext = output.getContext('2d');
    outputContext.fillStyle = '#f5eee5';
    outputContext.fillRect(0, 0, output.width, output.height);
    outputContext.drawImage(recipeCropImage, sx, sy, sw, sh, 0, 0, output.width, output.height);
    output.toBlob(
      function (blob) {
        if (!blob) {
          cropMessage.textContent = 'The cropped image could not be created. Please try again.';
          cropMessage.hidden = false;
          applyButton.disabled = false;
          return;
        }
        if (blob.size > 5 * 1024 * 1024) {
          cropMessage.textContent =
            'The cropped image exceeds the 5 MB upload limit. Reduce the zoom or use a smaller source image.';
          cropMessage.hidden = false;
          applyButton.disabled = false;
          return;
        }
        try {
          var transfer = new DataTransfer();
          transfer.items.add(new File([blob], 'recipe-crop.jpg', { type: 'image/jpeg' }));
          recipeImageInput.files = transfer.files;
        } catch (error) {
          cropMessage.textContent =
            'The cropped image could not be attached to the recipe form. Please try again.';
          cropMessage.hidden = false;
          applyButton.disabled = false;
          return;
        }
        if (recipeImagePreviewUrl) URL.revokeObjectURL(recipeImagePreviewUrl);
        recipeImagePreviewUrl = URL.createObjectURL(blob);
        setRecipeImagePreview(recipeImagePreviewUrl, 'Recipe image crop preview');
        updateSummary();
        recipeImageAction.value = 'keep';
        cropRecipeImageButton.disabled = false;
        keepRecipeImageButton.hidden = !(
          product(productId.value) && product(productId.value).image_url
        );
        removeRecipeImageButton.disabled = false;
        applyButton.disabled = false;
        closeModal(document.getElementById('recipeImageCropModal'));
      },
      'image/jpeg',
      0.9,
    );
  });
  recipeImageInput.addEventListener('change', function () {
    var file = recipeImageInput.files && recipeImageInput.files[0];
    recipeImageError.hidden = true;
    if (!file) return;
    if (
      file.size > 5 * 1024 * 1024 ||
      file.size === 0 ||
      ['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1
    ) {
      recipeImageInput.value = '';
      recipeImageError.textContent =
        file.size > 5 * 1024 * 1024
          ? 'Image must be no larger than 5 MB.'
          : 'Choose a valid JPG, PNG, or WEBP image.';
      recipeImageError.hidden = false;
      return;
    }
    if (recipeImagePreviewUrl) URL.revokeObjectURL(recipeImagePreviewUrl);
    recipeImagePreviewUrl = URL.createObjectURL(file);
    setRecipeImagePreview(recipeImagePreviewUrl, file.name);
    recipeImageAction.value = 'keep';
    keepRecipeImageButton.hidden = !(
      product(productId.value) && product(productId.value).image_url
    );
    removeRecipeImageButton.disabled = false;
    cropRecipeImageButton.disabled = false;
    updateSummary();
  });
  removeRecipeImageButton.addEventListener('click', function () {
    recipeImageInput.value = '';
    recipeImageAction.value = 'remove';
    recipeImageError.hidden = true;
    keepRecipeImageButton.hidden = !(
      product(productId.value) && product(productId.value).image_url
    );
    removeRecipeImageButton.disabled = true;
    cropRecipeImageButton.disabled = true;
    if (recipeImagePreviewUrl) {
      URL.revokeObjectURL(recipeImagePreviewUrl);
      recipeImagePreviewUrl = null;
    }
    setRecipeImagePreview(null, 'Recipe image will be removed');
    updateSummary();
  });
  keepRecipeImageButton.addEventListener('click', function () {
    updateRecipeImageEditor(product(productId.value));
  });
  /** Opens a recipe dialog and remembers the element to restore focus to. */
  function openModal(id) {
    var modal = document.getElementById(id);
    if (!modal) return;
    modalFocus = document.activeElement;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('beanstack-modal-open');
    var focusable = modal.querySelector('input:not([type=hidden]),select,button');
    if (focusable) focusable.focus({ preventScroll: true });
  }
  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.recipe-modal-backdrop.open'))
      document.documentElement.classList.remove('beanstack-modal-open');
    if (modalFocus && modalFocus.focus) modalFocus.focus();
    modalFocus = null;
  }
  function rowElements() {
    return Array.prototype.slice.call(rows.querySelectorAll('[data-recipe-row]'));
  }
  /** Recalculates a recipe line's validation, converted amount, and stock status. */
  function updateRow(row) {
    var ingredient = row._ingredient,
      raw = String(row._quantity.value).trim(),
      amount = Number(raw),
      unit = row._unit.value;
    var quantityValid =
      /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw) &&
      Number.isFinite(amount) &&
      amount > 0 &&
      (raw.split('.')[1] || '').replace(/0+$/, '').length <= 6;
    var quantityError = '';
    if (!quantityValid) {
      quantityError =
        !raw || !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw) || !Number.isFinite(amount)
          ? 'Enter a valid quantity greater than zero.'
          : amount <= 0
            ? 'Quantity must be greater than zero.'
            : 'Use no more than six decimal places.';
    }
    row._quantityError.textContent = quantityError;
    var showQuantityError = !quantityValid && (recipeSubmitAttempted || row._quantityTouched);
    row._quantityError.hidden = !showQuantityError;
    row._quantity.setAttribute('aria-invalid', showQuantityError ? 'true' : 'false');
    var inventoryUnit = ingredient ? normalizeUnit(ingredient.unit) : '';
    var converted =
      ingredient && unit && inventoryUnit && quantityValid
        ? convert(amount, unit, inventoryUnit)
        : null;
    var yieldValue = number(yieldInput.value);
    var perServing = converted === null || yieldValue <= 0 ? null : converted / yieldValue;
    row._converted.textContent =
      perServing === null ? 'Not convertible' : format(perServing) + ' ' + unitLabel(inventoryUnit);
    row._stock.className = 'recipe-stock-status recipe-row-status';
    if (!ingredient || perServing === null) {
      row._stock.textContent = 'Unavailable';
      row._stock.classList.add('stock-unavailable');
    } else if (ingredient.stock + 0.0000005 < perServing) {
      row._stock.textContent = 'Unavailable';
      row._stock.classList.add('stock-unavailable');
    } else if (ingredient.stock <= ingredient.minimum) {
      row._stock.textContent = 'Low Stock';
      row._stock.classList.add('stock-low');
    } else {
      row._stock.textContent = 'Ready';
      row._stock.classList.add('stock-ready');
    }
    row._summaryAmount.textContent = quantityValid
      ? format(amount) + ' ' + unitLabel(unit)
      : 'Enter quantity';
    row._summaryAvailable.textContent =
      'Available: ' + format(ingredient.stock) + ' ' + unitLabel(ingredient.unit);
    row._summaryStatus.textContent = row._stock.textContent;
    row._summaryStatus.className = row._stock.className + ' recipe-row-summary-status';
    row.dataset.search = (
      ingredient.name +
      ' ' +
      row._summaryAmount.textContent +
      ' ' +
      row._summaryAvailable.textContent
    ).toLocaleLowerCase();
  }
  /** Rebuilds the ingredient picker and marks items already in the recipe. */
  function renderIngredientPicker() {
    if (!pickerResults) return;
    var query = pickerSearch.value.trim().toLocaleLowerCase(),
      selected = {};
    rowElements().forEach(function (row) {
      if (row._ingredient) selected[String(row._ingredient.id)] = true;
    });
    pickerResults.replaceChildren();
    var matches = Object.keys(data.ingredients || {})
      .map(function (id) {
        return data.ingredients[id];
      })
      .filter(function (ingredient) {
        return (
          (ingredient.name + ' ' + unitLabel(ingredient.unit))
            .toLocaleLowerCase()
            .indexOf(query) !== -1
        );
      });
    matches.forEach(function (ingredient) {
      var isAdded = !!selected[String(ingredient.id)];
      var card = document.createElement('div');
      card.className = 'recipe-picker-card';
      card.setAttribute('role', 'listitem');
      var copy = document.createElement('span');
      copy.className = 'recipe-picker-card-copy';
      var name = document.createElement('strong');
      name.textContent = ingredient.name;
      var stock = document.createElement('small');
      stock.textContent =
        'Available: ' + format(ingredient.stock) + ' ' + unitLabel(ingredient.unit);
      copy.append(name, stock);
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'recipe-picker-add';
      button.dataset.addIngredient = String(ingredient.id);
      button.disabled = isAdded;
      button.textContent = isAdded ? 'Added' : '＋ Add';
      button.setAttribute(
        'aria-label',
        (isAdded ? 'Already added: ' : 'Add ingredient: ') + ingredient.name,
      );
      card.append(copy, button);
      pickerResults.appendChild(card);
    });
    pickerMessage.textContent = matches.length
      ? matches.length +
        ' ingredient' +
        (matches.length === 1 ? '' : 's') +
        ' found. Ingredients already in the recipe are marked Added.'
      : 'No ingredients match your search.';
  }
  function refreshRows() {
    var list = rowElements();
    document.getElementById('recipeRowsEmpty').hidden = list.length > 0;
    document.getElementById('recipeLineCounter').textContent =
      list.length + ' ingredient' + (list.length === 1 ? '' : 's');
    document.getElementById('recipeAddedSearchWrap').hidden = list.length < 8;
    list.forEach(updateRow);
    filterAddedRows();
    updateSummary();
  }
  function filterAddedRows() {
    var query = document.getElementById('recipeAddedSearch').value.trim().toLocaleLowerCase();
    rowElements().forEach(function (row) {
      row.hidden = !!query && row.dataset.search.indexOf(query) === -1;
    });
  }
  /** Creates an editable ingredient line unless it is missing or duplicated. */
  function addRow(rowData) {
    var ingredient = data.ingredients[String((rowData && rowData.ingredient_id) || '')];
    if (!ingredient) {
      showMessage('Select an ingredient from the inventory list first.', 'error');
      return false;
    }
    if (
      rowElements().some(function (row) {
        return row._ingredient && row._ingredient.id === ingredient.id;
      })
    ) {
      showMessage(ingredient.name + ' is already in this recipe.', 'error');
      return false;
    }
    var row = document.createElement('div');
    row.className = 'recipe-ingredient-row is-expanded';
    row.dataset.recipeRow = '1';
    row.setAttribute('role', 'listitem');
    var summary = document.createElement('div');
    summary.className = 'recipe-row-summary';
    var summaryButton = document.createElement('button');
    summaryButton.type = 'button';
    summaryButton.className = 'recipe-row-summary-button';
    summaryButton.setAttribute('aria-expanded', 'true');
    var summaryCopy = document.createElement('span');
    summaryCopy.className = 'recipe-row-summary-copy';
    var name = document.createElement('strong');
    name.textContent = ingredient.name;
    var summaryMeta = document.createElement('span');
    summaryMeta.className = 'recipe-row-summary-meta';
    var summaryAmount = document.createElement('span');
    summaryAmount.className = 'recipe-row-summary-amount';
    var summaryAvailable = document.createElement('span');
    summaryAvailable.className = 'recipe-row-summary-available';
    summaryMeta.append(summaryAmount, document.createTextNode(' · '), summaryAvailable);
    summaryCopy.append(name, summaryMeta);
    var summarySide = document.createElement('span');
    summarySide.className = 'recipe-row-summary-side';
    var summaryStatus = document.createElement('span');
    summaryStatus.className = 'recipe-stock-status recipe-row-summary-status';
    var expandIcon = document.createElement('span');
    expandIcon.className = 'recipe-row-expand-icon';
    expandIcon.setAttribute('aria-hidden', 'true');
    expandIcon.textContent = '⌄';
    summarySide.append(summaryStatus, expandIcon);
    summaryButton.append(summaryCopy, summarySide);
    summaryButton.setAttribute('aria-label', 'Expand ingredient details for ' + ingredient.name);
    summary.appendChild(summaryButton);
    var removeWrap = document.createElement('span');
    removeWrap.className = 'recipe-row-remove';
    var remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'recipe-remove-row';
    remove.title = 'Remove ingredient';
    remove.setAttribute('aria-label', 'Remove ' + ingredient.name);
    remove.textContent = '×';
    removeWrap.appendChild(remove);
    summary.appendChild(removeWrap);
    var details = document.createElement('div');
    details.className = 'recipe-row-details';
    details.id = 'recipeIngredientDetails-' + ingredient.id;
    summaryButton.setAttribute('aria-controls', details.id);
    var unitSelect = document.createElement('select');
    unitSelect.className = 'recipe-control recipe-unit-select';
    unitSelect.setAttribute('aria-label', 'Recipe unit for ' + ingredient.name);
    (ingredient.recipeUnits || []).forEach(function (value) {
      var option = document.createElement('option');
      option.value = value;
      option.textContent = unitLabel(value);
      unitSelect.appendChild(option);
    });
    unitSelect.value =
      (ingredient.recipeUnits || []).indexOf(rowData && rowData.unit) !== -1
        ? rowData.unit
        : ingredient.recipeUnits[0] || '';
    var qtyWrap = document.createElement('label');
    qtyWrap.className = 'recipe-row-quantity-wrap';
    var qtyTitle = document.createElement('span');
    qtyTitle.className = 'recipe-row-unit-label';
    qtyTitle.textContent = 'Quantity';
    var quantityControl = document.createElement('span');
    quantityControl.className = 'recipe-quantity-control';
    var qty = document.createElement('input');
    qty.className = 'recipe-control recipe-quantity';
    qty.type = 'text';
    qty.inputMode = 'decimal';
    qty.autocomplete = 'off';
    qty.setAttribute('aria-label', 'Quantity for ' + ingredient.name);
    qty.value = rowData && rowData.quantity != null ? format(number(rowData.quantity)) : '';
    var qtyError = document.createElement('small');
    qtyError.className = 'recipe-quantity-error';
    qtyError.id = 'recipeQuantityError-' + ingredient.id;
    qtyError.hidden = true;
    qty.setAttribute('aria-describedby', qtyError.id);
    quantityControl.append(qty, unitSelect);
    qtyWrap.append(qtyTitle, quantityControl, qtyError);
    var converted = document.createElement('div');
    converted.className = 'recipe-row-converted';
    var convertedTitle = document.createElement('span');
    convertedTitle.className = 'recipe-row-converted-label';
    convertedTitle.textContent = 'Inventory per serving';
    var convertedValue = document.createElement('strong');
    convertedValue.textContent = '—';
    var convertedHelp = document.createElement('small');
    convertedHelp.className = 'recipe-row-converted-help';
    convertedHelp.textContent =
      'Available: ' + format(ingredient.stock) + ' ' + unitLabel(ingredient.unit);
    converted.append(convertedTitle, convertedValue, convertedHelp);
    var stock = document.createElement('span');
    stock.className = 'recipe-stock-status recipe-row-status';
    stock.textContent = 'Unavailable';
    var idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'ingredient_id[]';
    idInput.value = String(ingredient.id);
    var unitInput = document.createElement('input');
    unitInput.type = 'hidden';
    unitInput.name = 'recipe_unit[]';
    unitInput.value = unitSelect.value;
    qty.name = 'recipe_quantity[]';
    details.append(qtyWrap, converted, stock, idInput, unitInput);
    row.append(summary, details);
    row._ingredient = ingredient;
    row._quantity = qty;
    row._quantityError = qtyError;
    row._quantityTouched = false;
    row._unit = unitSelect;
    row._unitInput = unitInput;
    row._converted = convertedValue;
    row._stock = stock;
    row._summaryAmount = summaryAmount;
    row._summaryAvailable = summaryAvailable;
    row._summaryStatus = summaryStatus;
    row._details = details;
    row._summaryButton = summaryButton;
    unitSelect.addEventListener('change', function () {
      unitInput.value = unitSelect.value;
      updateRow(row);
      updateSummary();
    });
    qty.addEventListener('input', function () {
      row._quantityTouched = true;
      updateRow(row);
      filterAddedRows();
      updateSummary();
    });
    rows.appendChild(row);
    updateRow(row);
    refreshRows();
    renderIngredientPicker();
    return true;
  }
  rows.addEventListener('click', function (event) {
    var removeButton = event.target.closest('.recipe-remove-row');
    if (removeButton) {
      var removeRow = removeButton.closest('[data-recipe-row]');
      if (removeRow) {
        removeRow.remove();
        refreshRows();
        renderIngredientPicker();
      }
      return;
    }
    var summaryButton = event.target.closest('.recipe-row-summary-button');
    if (!summaryButton) return;
    var selectedRow = summaryButton.closest('[data-recipe-row]');
    var opening = !selectedRow.classList.contains('is-expanded');
    rowElements().forEach(function (row) {
      var expanded = row === selectedRow && opening;
      row.classList.toggle('is-expanded', expanded);
      row._details.hidden = !expanded;
      row._summaryButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
  });
  document.getElementById('recipeAddedSearch').addEventListener('input', filterAddedRows);
  /** Collects normalized values from the current recipe ingredient lines. */
  function currentRows() {
    return rowElements().map(function (row) {
      var ingredient = row._ingredient;
      return {
        id: ingredient ? ingredient.id : 0,
        name: ingredient ? ingredient.name : '',
        quantity: row._quantity.value,
        unit: row._unit.value,
        inventoryUnit: ingredient ? ingredient.unit : '',
        converted: ingredient
          ? convert(number(row._quantity.value), row._unit.value, ingredient.unit)
          : null,
        stock: ingredient ? ingredient.stock : 0,
        minimum: ingredient ? ingredient.minimum : 0,
      };
    });
  }
  /** Validates recipe identity, price, category, yield, and ingredient lines. */
  function validate() {
    var issues = [],
      id = productId.value,
      yieldValue = Number(yieldInput.value),
      list = currentRows(),
      seen = {};
    var recipeName = productSearch.value.trim();
    var validProduct =
      editorMode === 'create'
        ? recipeName !== '' && recipeName.length <= 120
        : !!id && !!product(id) && recipeName !== '' && recipeName.length <= 120;
    var validPrice = validSellingPrice(sellingPriceInput.value);
    var validCategory =
      !data.recipeCategoryAvailable ||
      (data.recipeCategories || []).indexOf(categoryInput.value) !== -1;
    var yieldRaw = String(yieldInput.value).trim();
    var validYield =
      /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(yieldRaw) &&
      Number.isFinite(yieldValue) &&
      yieldValue > 0 &&
      (yieldRaw.split('.')[1] || '').replace(/0+$/, '').length <= 6;
    if (!validProduct) issues.push('Enter a recipe name up to 120 characters.');
    if (!validPrice)
      issues.push('Enter a selling price greater than zero with no more than two decimal places.');
    if (!validCategory) issues.push('Choose a recipe category.');
    var selectedProduct = validProduct ? product(id) : null;
    if (
      editorMode === 'create' &&
      selectedProduct &&
      selectedProduct.lines &&
      selectedProduct.lines.length
    ) {
      issues.push('This product already has a recipe. Close this form and choose Edit Recipe.');
    }
    if (!validYield)
      issues.push(
        'Recipe yield must be a valid number greater than zero with no more than six decimal places.',
      );
    if (list.length === 0) issues.push('Add at least one ingredient before saving this recipe.');
    list.forEach(function (row, index) {
      if (!row.id) {
        issues.push('Choose an ingredient for row ' + (index + 1) + '.');
        return;
      }
      if (seen[row.id])
        issues.push(
          'Each ingredient may appear only once. Remove the duplicate ' + row.name + ' row.',
        );
      seen[row.id] = true;
      var raw = String(row.quantity).trim();
      if (
        !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw) ||
        !Number.isFinite(Number(raw)) ||
        Number(raw) <= 0
      )
        issues.push(row.name + ': enter a valid quantity greater than zero.');
      else if ((raw.split('.')[1] || '').replace(/0+$/, '').length > 6)
        issues.push(row.name + ': use no more than six decimal places.');
      if (!row.unit || row.converted === null)
        issues.push(row.name + ': choose a compatible recipe unit.');
    });
    rowElements().forEach(updateRow);
    document.getElementById('recipeProductError').hidden = validProduct || !recipeSubmitAttempted;
    productSearch.setAttribute('aria-invalid', validProduct ? 'false' : 'true');
    document.getElementById('recipeSellingPriceError').hidden =
      validPrice || !recipeSubmitAttempted;
    sellingPriceInput.setAttribute('aria-invalid', validPrice ? 'false' : 'true');
    document.getElementById('recipeCategoryError').hidden = validCategory;
    categoryInput.setAttribute('aria-invalid', validCategory ? 'false' : 'true');
    document.getElementById('recipeYieldError').textContent = validYield
      ? ''
      : 'Enter a valid yield greater than zero with no more than six decimal places.';
    document.getElementById('recipeYieldError').hidden = validYield;
    yieldInput.setAttribute('aria-invalid', validYield ? 'false' : 'true');
    return {
      valid: issues.length === 0,
      issues: issues,
      rows: list,
      validCategory: validCategory,
      validProduct: validProduct,
      validPrice: validPrice,
    };
  }
  /** Refreshes the review panel from the current recipe editor values. */
  function updateSummary() {
    var list = currentRows(),
      yieldValue = number(yieldInput.value),
      target = document.getElementById('recipeReviewSummary');
    var selected = product(productId.value);
    var displayedName =
      editorMode === 'edit'
        ? productSearch.value.trim()
        : selected
          ? selected.name
          : productSearch.value.trim();
    document.getElementById('recipeSummaryName').textContent =
      displayedName || 'No recipe name entered';
    document.getElementById('recipeSummaryNote').textContent = selected
      ? 'This recipe will use the existing catalog product, preserve its POS relationship, and save the selling price you entered.'
      : 'The name will be checked against the catalog to prevent duplicates. The product and selling price will be saved with this recipe.';
    document.getElementById('recipeSummaryCategory').textContent =
      categoryInput.value || 'No category selected';
    document.getElementById('recipeSummaryPrice').textContent = validSellingPrice(
      sellingPriceInput.value,
    )
      ? '₱' +
        Number(sellingPriceInput.value).toLocaleString(undefined, {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        })
      : 'Price not set';
    var summaryImage = document.getElementById('recipeSummaryImage');
    summaryImage.onerror = function () {
      summaryImage.onerror = null;
      summaryImage.src = 'assets/recipe-placeholder.svg';
    };
    summaryImage.src = recipeImagePreview.src || 'assets/recipe-placeholder.svg';
    summaryImage.alt = selected ? selected.name + ' recipe image' : 'No recipe image available';
    target.replaceChildren();
    var summary = document.createElement('div');
    summary.className = 'recipe-review-line';
    var name = document.createElement('strong');
    name.textContent = displayedName || 'No recipe name entered';
    var yieldLabel = document.createElement('span');
    yieldLabel.textContent = format(yieldValue) + ' serving(s)';
    summary.append(name, yieldLabel);
    target.appendChild(summary);
    list.forEach(function (row) {
      var item = document.createElement('div');
      item.className = 'recipe-review-line';
      var ingredientName = document.createElement('strong');
      ingredientName.textContent = row.name || 'Ingredient missing';
      var raw = String(row.quantity).trim(),
        quantityNumber = Number(raw);
      var quantityValid =
        /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw) &&
        Number.isFinite(quantityNumber) &&
        quantityNumber > 0 &&
        (raw.split('.')[1] || '').replace(/0+$/, '').length <= 6;
      var inventoryQty =
        row.converted === null
          ? 'Unit mismatch'
          : format(row.converted / yieldValue) +
            ' ' +
            unitLabel(normalizeUnit(row.inventoryUnit)) +
            ' / serving';
      var amount = document.createElement('span');
      amount.textContent = quantityValid
        ? format(quantityNumber / yieldValue) + ' ' + unitLabel(row.unit) + ' · ' + inventoryQty
        : 'Enter a valid quantity';
      item.append(ingredientName, amount);
      target.appendChild(item);
    });
    if (!list.length) {
      var empty = document.createElement('div');
      empty.className = 'recipe-review-line';
      empty.textContent = 'No ingredients selected.';
      target.appendChild(empty);
    }
  }
  function syncEditorCategory() {
    categoryInput.setAttribute('aria-invalid', categoryInput.value ? 'false' : 'true');
  }
  function renderEditorCategoryOptions() {
    if (!categoryInput) return;
    categoryInput.replaceChildren();
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Choose a category';
    categoryInput.appendChild(placeholder);
    (data.recipeCategories || []).forEach(function (category) {
      var option = document.createElement('option');
      option.value = category;
      option.textContent = category;
      categoryInput.appendChild(option);
    });
    syncEditorCategory();
  }
  function showCategoryManagerMessage(text, kind) {
    if (!categoryManagerMessage) return;
    categoryManagerMessage.textContent = text;
    categoryManagerMessage.dataset.kind = kind || 'info';
    categoryManagerMessage.hidden = !text;
  }
  /** Renders category names, product usage counts, and available actions. */
  function renderCategoryManagerList() {
    if (!categoryManagerList) return;
    categoryManagerList.replaceChildren();
    var records = data.recipeCategoryRecords || [];
    if (!records.length) {
      var empty = document.createElement('p');
      empty.className = 'recipe-category-manager-empty';
      empty.textContent = 'No recipe categories are available.';
      categoryManagerList.appendChild(empty);
      return;
    }
    records.forEach(function (record) {
      var row = document.createElement('div');
      row.className = 'recipe-category-manager-row';
      var copy = document.createElement('div');
      copy.className = 'recipe-category-manager-copy';
      var name = document.createElement('strong');
      name.textContent = record.name;
      var productCount = Number(record.product_count) || 0;
      var usage = document.createElement('small');
      usage.textContent = productCount + ' catalog product' + (productCount === 1 ? '' : 's');
      copy.append(name, usage);
      var actions = document.createElement('div');
      actions.className = 'recipe-category-manager-row-actions';
      var rename = document.createElement('button');
      rename.type = 'button';
      rename.className = 'btn btn-outline';
      rename.dataset.categoryRename = String(record.id);
      rename.textContent = 'Rename';
      var remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn btn-outline';
      remove.dataset.categoryDelete = String(record.id);
      remove.textContent = 'Delete';
      remove.disabled = productCount > 0;
      if (remove.disabled) remove.title = 'This category is assigned to a catalog product.';
      actions.append(rename, remove);
      row.append(copy, actions);
      categoryManagerList.appendChild(row);
    });
  }
  function resetCategoryManagerForm() {
    if (!categoryManagerForm) return;
    categoryManagerForm.reset();
    categoryManagerOperation.value = 'add';
    categoryManagerId.value = '';
    categoryManagerSaveButton.textContent = 'Add Category';
    categoryManagerCancelEdit.hidden = true;
    categoryManagerError.hidden = true;
    categoryManagerInput.setAttribute('aria-invalid', 'false');
    pendingCategoryDelete = null;
    categoryDeleteConfirm.hidden = true;
  }
  function beginCategoryRename(categoryId) {
    var record = (data.recipeCategoryRecords || []).find(function (item) {
      return String(item.id) === String(categoryId);
    });
    if (!record) return;
    categoryManagerOperation.value = 'rename';
    categoryManagerId.value = String(record.id);
    categoryManagerInput.value = record.name;
    categoryManagerSaveButton.textContent = 'Save Changes';
    categoryManagerCancelEdit.hidden = false;
    categoryManagerError.hidden = true;
    categoryManagerInput.setAttribute('aria-invalid', 'false');
    pendingCategoryDelete = null;
    categoryDeleteConfirm.hidden = true;
    showCategoryManagerMessage(
      'Renaming “' + record.name + '” updates its assigned catalog products.',
      'info',
    );
    categoryManagerInput.focus();
  }
  function updateRecipeCategories(result, operation) {
    var selected = categoryInput.value;
    if (operation === 'rename' && selected === result.renamed_from) selected = result.category;
    if (operation === 'delete' && selected === result.category) selected = '';
    data.recipeCategories = result.categories || [];
    data.recipeCategoryRecords = result.records || [];
    renderEditorCategoryOptions();
    categoryInput.value = data.recipeCategories.indexOf(selected) !== -1 ? selected : '';
    renderCategoryManagerList();
    document.getElementById('recipeCategoryError').hidden = !!categoryInput.value;
    categoryInput.setAttribute('aria-invalid', categoryInput.value ? 'false' : 'true');
    updateSummary();
  }
  /** Saves a category operation and synchronizes the editor with its response. */
  async function sendRecipeCategoryRequest(operation, categoryId, categoryName) {
    if (categorySaveInProgress) return;
    categorySaveInProgress = true;
    categoryManagerSaveButton.disabled = true;
    document.getElementById('confirmRecipeCategoryDelete').disabled = true;
    try {
      var payload = new FormData(categoryManagerForm);
      payload.set('category_operation', operation);
      payload.set('category_id', categoryId || '');
      payload.set('category_name', categoryName || '');
      var response = await fetch(
        categoryManagerForm.getAttribute('action') || window.location.href,
        {
          method: 'POST',
          body: payload,
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        },
      );
      var result;
      try {
        result = await response.json();
      } catch (parseError) {
        throw new Error(
          response.ok
            ? 'The category change could not be verified. Reload the Recipe Library before retrying.'
            : 'The category could not be changed. Please retry or contact an administrator.',
        );
      }
      if (!response.ok || !result || result.success !== true) {
        showCategoryManagerMessage(
          result && typeof result.message === 'string'
            ? result.message
            : 'The category could not be changed. Review the details and try again.',
          'error',
        );
        return;
      }
      updateRecipeCategories(result, operation);
      resetCategoryManagerForm();
      showCategoryManagerMessage(result.message || 'Recipe categories updated.', 'success');
    } catch (error) {
      showCategoryManagerMessage(
        error instanceof Error ? error.message : 'The category could not be changed. Please retry.',
        'error',
      );
    } finally {
      categoryManagerSaveButton.disabled = false;
      document.getElementById('confirmRecipeCategoryDelete').disabled = false;
      categorySaveInProgress = false;
    }
  }
  /** Populates the editor for creating, editing, or duplicating a recipe. */
  function fillEditor(id, mode, lines) {
    var selected = product(id);
    editorMode = mode;
    document.getElementById('recipeMode').value =
      mode === 'edit' ? 'edit' : mode === 'duplicate' ? 'duplicate' : 'create';
    recipeSubmitAttempted = false;
    recipeSaveInProgress = false;
    form.removeAttribute('aria-busy');
    [document.getElementById('saveRecipeDraft'), document.getElementById('publishRecipe')].forEach(
      function (button) {
        button.disabled = false;
      },
    );
    document.getElementById('recipeProductError').hidden = true;
    document.getElementById('recipeYieldError').hidden = true;
    document.getElementById('recipeSellingPriceError').hidden = true;
    sellingPriceInput.setAttribute('aria-invalid', 'false');
    document.getElementById('recipeSummaryMessage').hidden = true;
    document.getElementById('recipeSummaryMessage').textContent = '';
    productId.value = selected ? String(id) : '';
    productSearch.value = selected ? selected.name : '';
    sellingPriceInput.value =
      selected && selected.unit_price !== null ? String(selected.unit_price) : '';
    productSearch.readOnly = mode === 'duplicate' || (mode === 'create' && !!id);
    categoryInput.value = selected ? selected.category || '' : '';
    syncEditorCategory();
    updateRecipeImageEditor(selected);
    document.getElementById('recipeCategoryError').hidden = true;
    categoryInput.setAttribute('aria-invalid', 'false');
    yieldInput.value = '1';
    document.getElementById('recipeAddedSearch').value = '';
    var list = Array.isArray(lines)
      ? lines
      : mode === 'edit' && selected
        ? selected.lines || []
        : [];
    rows.replaceChildren();
    refreshRows();
    list.forEach(function (line) {
      addRow({ ingredient_id: line.ingredient_id, quantity: line.quantity, unit: line.unit });
    });
    renderIngredientPicker();
    var title = document.getElementById('recipeEditorTitle');
    title.textContent =
      mode === 'edit' ? 'Edit Recipe' : mode === 'duplicate' ? 'Duplicate Recipe' : 'Create Recipe';
    document.getElementById('publishRecipe').textContent = 'Confirm';
    document.getElementById('saveRecipeDraft').hidden = mode === 'duplicate';
    document.getElementById('saveRecipeDraftFromEditor').hidden = mode === 'duplicate';
    var hasExistingRecipe = !!(selected && selected.lines && selected.lines.length);
    document.getElementById('existingRecipeWarning').hidden = !(
      hasExistingRecipe && mode !== 'edit'
    );
    document.getElementById('existingRecipeWarningText').textContent =
      mode === 'duplicate'
        ? 'Saving will replace the target product recipe after the explicit replacement confirmation.'
        : 'Choose Edit Recipe to change its saved ingredients.';
    showMessage('', 'info');
    updateSummary();
  }
  function showEditor(id, mode, lines) {
    fillEditor(id || '', mode || 'create', lines);
    openModal('recipeEditorModal');
  }
  var selectedRecipeCategory = '';
  /** Applies status, search, and category filters to the recipe library. */
  function updateFilters(filter, animate) {
    document.querySelectorAll('[data-recipe-filter]').forEach(function (button) {
      var active = button.dataset.recipeFilter === filter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-summary-filter]').forEach(function (button) {
      var active = button.dataset.summaryFilter === filter;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    var query = document.getElementById('recipeLibrarySearch').value.trim().toLocaleLowerCase();
    var grid = document.getElementById('recipeCardGrid');
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-recipe-card]'));
    var apply = function () {
      var visible = 0;
      cards.forEach(function (card) {
        var statusMatch =
          filter === 'all' ||
          (filter === 'published'
            ? card.dataset.displayStatus === 'available'
            : card.dataset.status === filter);
        var textMatch = card.dataset.search.indexOf(query) !== -1;
        var categoryMatch =
          !selectedRecipeCategory || card.dataset.category === selectedRecipeCategory;
        card.hidden = !(statusMatch && textMatch && categoryMatch);
        if (!card.hidden) visible++;
      });
      var noResults = document.getElementById('recipeLibraryNoResults');
      if (noResults) noResults.hidden = visible !== 0;
      document.getElementById('recipeLibraryCount').textContent =
        visible + ' product' + (visible === 1 ? '' : 's');
    };
    var library = grid && grid.closest('.recipe-library');
    if (window.beanStackFilterMotion) {
      window.beanStackFilterMotion.run(library || grid, cards, apply, !!animate);
    } else apply();
  }
  if (recipeCategoryFilter)
    recipeCategoryFilter.addEventListener('change', function () {
      selectedRecipeCategory = recipeCategoryFilter.value;
      var active = document.querySelector('[data-recipe-filter].active');
      updateFilters(active ? active.dataset.recipeFilter : 'all', true);
    });
  var recipeSort = document.getElementById('recipeSort');
  /** Sorts library cards by name without changing their filter state. */
  function sortRecipeCards() {
    if (!recipeSort) return;
    var grid = document.getElementById('recipeCardGrid');
    if (!grid) return;
    var cards = Array.prototype.slice.call(grid.querySelectorAll('[data-recipe-card]'));
    cards.sort(function (left, right) {
      var comparison = left.dataset.name.localeCompare(right.dataset.name, undefined, {
        sensitivity: 'base',
      });
      return recipeSort.value === 'name-desc' ? -comparison : comparison;
    });
    cards.forEach(function (card) {
      grid.appendChild(card);
    });
  }
  if (recipeSort) recipeSort.addEventListener('change', sortRecipeCards);
  document.getElementById('clearRecipeFilters').addEventListener('click', function () {
    document.getElementById('recipeLibrarySearch').value = '';
    selectedRecipeCategory = '';
    if (recipeCategoryFilter) recipeCategoryFilter.value = '';
    if (recipeSort) recipeSort.value = 'name-asc';
    sortRecipeCards();
    updateFilters('all', true);
  });

  document.getElementById('createRecipeButton').addEventListener('click', function () {
    showEditor('', 'create', []);
  });
  document.querySelectorAll('[data-create-for-product]').forEach(function (button) {
    button.addEventListener('click', function () {
      showEditor(button.dataset.createForProduct, 'create', []);
    });
  });
  document.querySelectorAll('[data-edit-recipe]').forEach(function (button) {
    button.addEventListener('click', function () {
      var selected = product(button.dataset.editRecipe);
      showEditor(
        button.dataset.editRecipe,
        selected && selected.lines && selected.lines.length ? 'edit' : 'create',
      );
    });
  });
  /** Resolves the typed product name and updates its related editor fields. */
  function applyProductSelection() {
    if (editorMode === 'edit') {
      updateSummary();
      return;
    }
    var options = document.getElementById('recipeProductOptions');
    var selectedId = optionIdForValue(options, productSearch.value, 'productId');
    var selected = product(selectedId);
    var nextId = selected ? String(selectedId) : '';
    if (productId.value !== nextId) {
      productId.value = nextId;
      categoryInput.value = selected ? selected.category || '' : '';
      sellingPriceInput.value =
        selected && selected.unit_price !== null ? String(selected.unit_price) : '';
      document.getElementById('recipeSellingPriceError').hidden =
        validSellingPrice(sellingPriceInput.value) || !recipeSubmitAttempted;
      sellingPriceInput.setAttribute(
        'aria-invalid',
        validSellingPrice(sellingPriceInput.value)
          ? 'false'
          : recipeSubmitAttempted
            ? 'true'
            : 'false',
      );
      syncEditorCategory();
      updateRecipeImageEditor(selected);
      rows.replaceChildren();
      if (editorMode === 'edit' && selected && selected.lines)
        selected.lines.forEach(function (line) {
          addRow(line);
        });
      document.getElementById('existingRecipeWarning').hidden = !(
        selected &&
        selected.lines &&
        selected.lines.length &&
        editorMode !== 'edit'
      );
    }
    if (selected) productSearch.value = selected.name;
    var validName =
      editorMode === 'create'
        ? productSearch.value.trim() !== '' && productSearch.value.trim().length <= 120
        : !!selected;
    document.getElementById('recipeProductError').hidden = validName || !recipeSubmitAttempted;
    productSearch.setAttribute(
      'aria-invalid',
      validName ? 'false' : recipeSubmitAttempted ? 'true' : 'false',
    );
    updateSummary();
  }
  productSearch.addEventListener('input', applyProductSelection);
  productSearch.addEventListener('change', applyProductSelection);
  if (categoryInput)
    categoryInput.addEventListener('change', function () {
      syncEditorCategory();
      document.getElementById('recipeCategoryError').hidden = !!categoryInput.value;
      updateSummary();
    });
  if (categoryManagerModal) {
    document.getElementById('openRecipeCategoryManager').addEventListener('click', function () {
      resetCategoryManagerForm();
      showCategoryManagerMessage('', 'info');
      renderCategoryManagerList();
      openModal('recipeCategoryManagerModal');
    });
    categoryManagerList.addEventListener('click', function (event) {
      var renameButton = event.target.closest('[data-category-rename]');
      if (renameButton) {
        beginCategoryRename(renameButton.dataset.categoryRename);
        return;
      }
      var deleteButton = event.target.closest('[data-category-delete]');
      if (!deleteButton || deleteButton.disabled) return;
      var record = (data.recipeCategoryRecords || []).find(function (item) {
        return String(item.id) === String(deleteButton.dataset.categoryDelete);
      });
      if (!record) return;
      pendingCategoryDelete = record;
      document.getElementById('recipeCategoryDeleteMessage').textContent =
        'Delete “' + record.name + '”? This category is not assigned to a catalog product.';
      categoryDeleteConfirm.hidden = false;
      showCategoryManagerMessage('', 'info');
    });
    categoryManagerForm.addEventListener('submit', function (event) {
      event.preventDefault();
      if (categorySaveInProgress) return;
      var name = categoryManagerInput.value.trim();
      if (name === '' || name.length > 30) {
        categoryManagerError.textContent =
          name === '' ? 'Enter a category name.' : 'Category names must be 30 characters or fewer.';
        categoryManagerError.hidden = false;
        categoryManagerInput.setAttribute('aria-invalid', 'true');
        categoryManagerInput.focus();
        return;
      }
      categoryManagerError.hidden = true;
      categoryManagerInput.setAttribute('aria-invalid', 'false');
      sendRecipeCategoryRequest(categoryManagerOperation.value, categoryManagerId.value, name);
    });
    categoryManagerCancelEdit.addEventListener('click', function () {
      resetCategoryManagerForm();
      showCategoryManagerMessage('Category edit cancelled.', 'info');
    });
    document.getElementById('cancelRecipeCategoryDelete').addEventListener('click', function () {
      pendingCategoryDelete = null;
      categoryDeleteConfirm.hidden = true;
    });
    document.getElementById('confirmRecipeCategoryDelete').addEventListener('click', function () {
      if (!pendingCategoryDelete || categorySaveInProgress) return;
      sendRecipeCategoryRequest('delete', String(pendingCategoryDelete.id), '');
    });
  }
  pickerSearch.addEventListener('input', renderIngredientPicker);
  document.getElementById('clearIngredientSearch').addEventListener('click', function () {
    pickerSearch.value = '';
    renderIngredientPicker();
    pickerSearch.focus();
  });
  document.getElementById('reviewRecipeStep').addEventListener('click', function () {
    recipeSubmitAttempted = true;
    var validation = validate();
    if (!validation.valid) {
      showMessage(validation.issues[0], 'error');
      var invalidQuantity = rows.querySelector('[aria-invalid="true"]');
      if (invalidQuantity) invalidQuantity.focus();
      else if (!validation.validProduct) productSearch.focus();
      else if (!validation.validCategory) {
        categoryInput.focus();
      } else if (Number(yieldInput.value) <= 0 || !Number.isFinite(Number(yieldInput.value)))
        yieldInput.focus();
      else if (!validation.validPrice) sellingPriceInput.focus();
      return;
    }
    updateSummary();
    openModal('recipeSummaryModal');
  });
  document.getElementById('saveRecipeDraftFromEditor').addEventListener('click', function () {
    submitRecipe('draft');
  });
  document.getElementById('backToRecipeEditor').addEventListener('click', function () {
    closeModal(document.getElementById('recipeSummaryModal'));
  });
  pickerResults.addEventListener('click', function (event) {
    var button = event.target.closest('[data-add-ingredient]');
    if (!button || button.disabled) return;
    var ingredient = data.ingredients[String(button.dataset.addIngredient)];
    if (!ingredient) return;
    if (
      addRow({
        ingredient_id: ingredient.id,
        quantity: '',
        unit: (ingredient.recipeUnits || [])[0] || '',
      })
    ) {
      pickerMessage.textContent = ingredient.name + ' added to this recipe.';
      showMessage('', 'info');
      renderIngredientPicker();
      var addedRow = rowElements().find(function (row) {
        return row._ingredient && row._ingredient.id === ingredient.id;
      });
      if (addedRow) addedRow._quantity.focus();
    }
  });
  yieldInput.addEventListener('input', function () {
    var valid =
      /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(yieldInput.value.trim()) && Number(yieldInput.value) > 0;
    document.getElementById('recipeYieldError').hidden = valid || !recipeSubmitAttempted;
    yieldInput.setAttribute(
      'aria-invalid',
      valid ? 'false' : recipeSubmitAttempted ? 'true' : 'false',
    );
    rowElements().forEach(updateRow);
    updateSummary();
  });
  sellingPriceInput.addEventListener('input', function () {
    var valid = validSellingPrice(sellingPriceInput.value);
    document.getElementById('recipeSellingPriceError').hidden = valid || !recipeSubmitAttempted;
    sellingPriceInput.setAttribute(
      'aria-invalid',
      valid ? 'false' : recipeSubmitAttempted ? 'true' : 'false',
    );
    updateSummary();
  });
  document.getElementById('recipeLibrarySearch').addEventListener('input', function () {
    var active = document.querySelector('[data-recipe-filter].active');
    updateFilters(active ? active.dataset.recipeFilter : 'all');
  });
  document.querySelectorAll('[data-recipe-filter]').forEach(function (button) {
    button.addEventListener('click', function () {
      updateFilters(button.dataset.recipeFilter, true);
    });
  });
  document.querySelectorAll('[data-summary-filter]').forEach(function (button) {
    button.addEventListener('click', function () {
      updateFilters(button.dataset.summaryFilter, true);
    });
  });
  var resetFilters = document.getElementById('resetRecipeFilters');
  if (resetFilters)
    resetFilters.addEventListener('click', function () {
      document.getElementById('recipeLibrarySearch').value = '';
      selectedRecipeCategory = '';
      if (recipeCategoryFilter) recipeCategoryFilter.value = '';
      updateFilters('all', true);
    });
  /** Populates and opens the read-only recipe details dialog. */
  function showRecipeView(productIdValue) {
    var selected = product(productIdValue);
    if (!selected) return;
    document.getElementById('recipeViewTitle').textContent = selected.name;
    document.getElementById('recipeViewSubtitle').textContent =
      statusLabel(selected.status, selected.display_status) + ' · ' + selected.updated;
    var recipeViewImage = document.getElementById('recipeViewImage');
    recipeViewImage.onerror = function () {
      recipeViewImage.onerror = null;
      recipeViewImage.src = 'assets/recipe-placeholder.svg';
    };
    recipeViewImage.src = selected.image_url || 'assets/recipe-placeholder.svg';
    recipeViewImage.alt = selected.image_url ? selected.name : 'No recipe image available';
    var meta = document.getElementById('recipeViewMeta');
    meta.replaceChildren();
    var possibleServings = Infinity,
      hasUsableLines = Array.isArray(selected.lines) && selected.lines.length > 0;
    (selected.lines || []).forEach(function (line) {
      var needed = convert(line.quantity, line.unit, line.inventory_unit);
      if (needed === null || needed <= 0) {
        possibleServings = 0;
        return;
      }
      possibleServings = Math.min(possibleServings, Math.floor(Math.max(0, line.stock) / needed));
    });
    if (!Number.isFinite(possibleServings)) possibleServings = 0;
    var categoryLabel = !data.recipeCategoryAvailable
      ? 'Not available (migration required)'
      : selected.category || 'Uncategorized';
    var sellingPrice =
      selected.unit_price === null || Number(selected.unit_price) <= 0
        ? 'Price not set'
        : '₱' + Number(selected.unit_price).toFixed(2);
    var price = document.getElementById('recipeViewPrice');
    price.textContent = sellingPrice;
    price.classList.toggle('is-unpriced', sellingPrice === 'Price not set');
    var stockWarning = document.getElementById('recipeViewStockWarning');
    stockWarning.textContent = selected.availability_summary
      ? 'Stock warning: ' + selected.availability_summary
      : '';
    stockWarning.hidden = !selected.availability_summary;
    stockWarning.classList.toggle('is-unavailable', selected.availability === 'unavailable');
    [
      ['Category', categoryLabel],
      ['Status', statusLabel(selected.status, selected.display_status)],
      ['Estimated servings possible', hasUsableLines ? String(possibleServings) : 'Unavailable'],
      ['Last updated', selected.updated],
    ].forEach(function (pair) {
      var entry = document.createElement('span');
      entry.textContent = pair[0] + ': ' + pair[1];
      meta.appendChild(entry);
    });
    var list = document.getElementById('recipeViewIngredients');
    list.replaceChildren();
    var hasRecipe = Array.isArray(selected.lines) && selected.lines.length > 0;
    selected.lines.forEach(function (line) {
      var item = document.createElement('div');
      item.className = 'recipe-view-line';
      var left = document.createElement('div');
      var title = document.createElement('strong');
      title.textContent = line.name;
      var detail = document.createElement('small');
      detail.textContent =
        'Recipe unit: ' +
        unitLabel(line.unit) +
        ' · Inventory unit: ' +
        unitLabel(line.inventory_unit);
      left.append(title, detail);
      var right = document.createElement('span');
      var converted = convert(line.quantity, line.unit, line.inventory_unit);
      right.textContent = format(line.quantity) + ' ' + unitLabel(line.unit) + ' / serving';
      var sub = document.createElement('small');
      sub.textContent =
        converted === null
          ? 'Not convertible'
          : format(converted) + ' ' + unitLabel(line.inventory_unit) + ' inventory / serving';
      right.appendChild(sub);
      var stock = document.createElement('small');
      stock.textContent =
        converted === null
          ? 'Unavailable'
          : line.stock + 0.0000005 < converted
            ? 'Insufficient for one serving'
            : line.stock <= line.minimum
              ? 'Low stock'
              : 'Available';
      right.appendChild(stock);
      item.append(left, right);
      list.appendChild(item);
    });
    list.hidden = !hasRecipe;
    document.getElementById('recipeViewEmpty').hidden = hasRecipe;
    var editorButton = document.getElementById('editFromRecipeView');
    editorButton.dataset.productId = String(productIdValue);
    editorButton.dataset.editorMode = hasRecipe ? 'edit' : 'create';
    editorButton.textContent = hasRecipe ? 'Edit Recipe' : 'Create Recipe';
    var duplicateButton = document.getElementById('duplicateFromRecipeView');
    duplicateButton.dataset.duplicateRecipe = String(productIdValue);
    duplicateButton.hidden = !hasRecipe;
    var publicationButton = document.getElementById('publicationFromRecipeView');
    publicationButton.dataset.publicationAction = String(productIdValue);
    publicationButton.dataset.nextStatus = selected.status === 'published' ? 'draft' : 'published';
    publicationButton.dataset.productName = selected.name;
    publicationButton.textContent = selected.status === 'published' ? 'Deactivate' : 'Activate';
    publicationButton.hidden = !hasRecipe;
    publicationButton.disabled =
      selected.status !== 'published' &&
      (!selected.valid || selected.unit_price === null || Number(selected.unit_price) <= 0);
    publicationButton.title = publicationButton.disabled
      ? 'Complete the recipe and set a selling price before activation.'
      : '';
    var deleteButton = document.getElementById('deleteFromRecipeView');
    deleteButton.dataset.deleteRecipe = String(productIdValue);
    deleteButton.dataset.productName = selected.name;
    deleteButton.dataset.ingredientCount = String(selected.ingredient_count || 0);
    deleteButton.dataset.orderCount = String(selected.order_count || 0);
    deleteButton.hidden = !hasRecipe;
    openModal('recipeViewModal');
  }
  document.querySelectorAll('[data-recipe-card]').forEach(function (card) {
    var viewButton = card.querySelector('[data-view-recipe]');
    if (!viewButton) return;
    card.addEventListener('click', function (event) {
      if (event.target.closest('button, a, input, select, textarea')) return;
      showRecipeView(card.dataset.cardProductId);
    });
    card.addEventListener('keydown', function (event) {
      if (event.target !== card || (event.key !== 'Enter' && event.key !== ' ')) return;
      event.preventDefault();
      showRecipeView(card.dataset.cardProductId);
    });
  });
  document.getElementById('editFromRecipeView').addEventListener('click', function () {
    var id = this.dataset.productId,
      mode = this.dataset.editorMode || 'edit';
    closeModal(document.getElementById('recipeViewModal'));
    showEditor(id, mode);
  });
  /** Prompts for a destination product before copying recipe ingredients. */
  function showDuplicateDialog(button) {
    var source = product(button.dataset.duplicateRecipe);
    if (!source) return;
    document.getElementById('duplicateRecipeDescription').textContent =
      'Copy ingredients from ' + source.name + ' into an editable recipe.';
    var target = document.getElementById('duplicateTargetProduct'),
      continueButton = document.getElementById('duplicateRecipeContinue');
    target.value = '';
    continueButton.disabled = true;
    document.getElementById('duplicateTargetWarning').hidden = true;
    target.onchange = function () {
      continueButton.disabled = !target.value || target.value === String(source.id);
      var dest = product(target.value);
      document.getElementById('duplicateTargetWarning').hidden = !(
        dest &&
        dest.lines &&
        dest.lines.length
      );
    };
    continueButton.onclick = function () {
      var dest = Number(target.value);
      closeModal(document.getElementById('duplicateRecipeModal'));
      showEditor(dest, 'duplicate', source.lines);
    };
    openModal('duplicateRecipeModal');
  }
  /** Prepares the confirmation dialog with the recipe's deletion impact. */
  function showDeleteDialog(button) {
    document.getElementById('deleteRecipeProductId').value = button.dataset.deleteRecipe;
    document.getElementById('deleteRecipeProductName').textContent = button.dataset.productName;
    var ingredientCount = Number(button.dataset.ingredientCount) || 0;
    var orderCount = Number(button.dataset.orderCount) || 0;
    var description = document.getElementById('deleteRecipeDescription');
    description.textContent =
      'This will permanently remove ' +
      ingredientCount +
      ' saved recipe ingredient detail' +
      (ingredientCount === 1 ? '' : 's') +
      ' and deactivate the product. The product will remain in the catalog; ' +
      orderCount +
      ' historical order record' +
      (orderCount === 1 ? ' will' : 's will') +
      ' be preserved.';
    openModal('deleteRecipeModal');
  }
  /** Prepares the activation or deactivation confirmation dialog. */
  function showPublicationDialog(button) {
    var next = button.dataset.nextStatus;
    document.getElementById('publicationProductId').value = button.dataset.publicationAction;
    document.getElementById('publicationStatus').value = next;
    document.getElementById('publicationTitle').textContent =
      next === 'published' ? 'Activate this recipe?' : 'Deactivate this recipe?';
    document.getElementById('publicationDescription').textContent =
      next === 'published'
        ? 'This recipe will be available for new orders. Inventory is checked when an order is confirmed.'
        : 'This product will no longer be available for new orders. Existing confirmed orders and deductions are unchanged.';
    document.getElementById('publicationConfirmButton').textContent =
      next === 'published' ? 'Activate' : 'Deactivate';
    openModal('publicationModal');
  }
  document.addEventListener('click', function (event) {
    var button = event.target.closest(
      '[data-view-recipe],[data-duplicate-recipe],[data-delete-recipe],[data-publication-action]',
    );
    if (!button) return;
    if (button.closest('#recipeViewModal')) closeModal(document.getElementById('recipeViewModal'));
    if (button.matches('[data-view-recipe]')) showRecipeView(button.dataset.viewRecipe);
    else if (button.matches('[data-duplicate-recipe]')) showDuplicateDialog(button);
    else if (button.matches('[data-delete-recipe]')) showDeleteDialog(button);
    else if (button.matches('[data-publication-action]')) showPublicationDialog(button);
  });
  document.querySelectorAll('[data-close-recipe-modal]').forEach(function (button) {
    button.addEventListener('click', function () {
      closeModal(button.closest('.recipe-modal-backdrop'));
    });
  });
  document
    .querySelectorAll('.recipe-modal-backdrop:not(#duplicateRecipeModal)')
    .forEach(function (modal) {
      modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal(modal);
      });
    });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var openModals = Array.prototype.slice.call(
      document.querySelectorAll('.recipe-modal-backdrop.open'),
    );
    if (openModals.length) closeModal(openModals[openModals.length - 1]);
  });

  /** Validates the editor and routes existing recipes through overwrite review. */
  function submitRecipe(intent) {
    recipeSubmitAttempted = true;
    var validation = validate();
    if (!validation.valid) {
      showMessage(validation.issues[0], 'error');
      var invalidQuantity = rows.querySelector('[aria-invalid="true"]');
      if (invalidQuantity) invalidQuantity.focus();
      else if (!validation.validProduct) productSearch.focus();
      else if (!validation.validCategory) {
        categoryInput.focus();
      } else if (Number(yieldInput.value) <= 0 || !Number.isFinite(Number(yieldInput.value)))
        yieldInput.focus();
      else if (!validation.validPrice) sellingPriceInput.focus();
      return;
    }
    if (intent === 'published' && validation.rows.length === 0) {
      showMessage('Add at least one ingredient before activating.', 'error');
      return;
    }
    var current = product(productId.value);
    if (
      current &&
      current.lines &&
      current.lines.length &&
      document.getElementById('existingRecipeWarning').hidden === false
    ) {
      overwriteIntent = intent;
      openModal('overwriteRecipeModal');
      return;
    }
    postRecipe(intent);
  }
  /** Posts a validated recipe and reports success or recoverable save errors. */
  async function postRecipe(intent) {
    if (recipeSaveInProgress) return;
    recipeSaveInProgress = true;
    document.getElementById('recipeIntent').value = intent === 'published' ? 'publish' : 'draft';
    var buttons = [
      document.getElementById('saveRecipeDraft'),
      document.getElementById('publishRecipe'),
    ];
    buttons.forEach(function (button) {
      button.disabled = true;
    });
    var summaryMessage = document.getElementById('recipeSummaryMessage');
    summaryMessage.textContent = intent === 'published' ? 'Saving recipe…' : 'Saving recipe draft…';
    summaryMessage.dataset.kind = 'info';
    summaryMessage.hidden = false;
    form.setAttribute('aria-busy', 'true');
    try {
      var response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        redirect: 'follow',
        headers: { Accept: 'application/json' },
      });
      var result;
      try {
        result = await response.json();
      } catch (parseError) {
        throw new Error(
          response.ok
            ? 'The save result could not be verified. Your form is still available; check the Recipe Library before retrying.'
            : 'The server could not complete the save. Your form is still available; please retry or contact an administrator.',
        );
      }
      if (!response.ok || !result || result.success !== true) {
        summaryMessage.textContent =
          result && typeof result.message === 'string'
            ? result.message
            : 'The recipe could not be saved. Review the details and try again.';
        summaryMessage.dataset.kind = 'error';
        summaryMessage.hidden = false;
        buttons.forEach(function (button) {
          button.disabled = false;
        });
        form.removeAttribute('aria-busy');
        recipeSaveInProgress = false;
        return;
      }
      closeModal(document.getElementById('recipeSummaryModal'));
      closeModal(document.getElementById('recipeEditorModal'));
      var priorNotification = document.querySelector('.transaction-success-backdrop.open');
      if (priorNotification) {
        await new Promise(function (resolve) {
          window.beanStackDialog.close(priorNotification, resolve);
        });
      }
      var redirectUrl = new URL(
        result.redirect_url || 'index.php?page=recipes',
        window.location.href,
      );
      if (redirectUrl.origin !== window.location.origin)
        redirectUrl = new URL('index.php?page=recipes', window.location.href);
      var successPopup = document.createElement('div');
      var successCard = document.createElement('section');
      var successIcon = document.createElement('div');
      var successTitle = document.createElement('h2');
      var successDescription = document.createElement('p');
      var successButton = document.createElement('button');
      var titleId = 'recipeSaveSuccessTitle';
      successPopup.className = 'transaction-success-backdrop';
      successPopup.dataset.notificationType = 'success';
      successPopup.setAttribute('role', 'alertdialog');
      successPopup.setAttribute('aria-modal', 'true');
      successPopup.setAttribute('aria-labelledby', titleId);
      successCard.className = 'transaction-success-card';
      successIcon.className = 'transaction-success-icon';
      successIcon.setAttribute('aria-hidden', 'true');
      successIcon.textContent = '✓';
      successTitle.id = titleId;
      successTitle.textContent = result.message || 'Recipe saved successfully.';
      successDescription.textContent = 'The server confirmed that your changes were saved.';
      successButton.type = 'button';
      successButton.className = 'btn';
      successButton.textContent = 'Okay';
      successButton.setAttribute('aria-label', 'Close notification and refresh the Recipe Library');
      successCard.append(successIcon, successTitle, successDescription, successButton);
      successPopup.appendChild(successCard);
      document.body.appendChild(successPopup);
      var closeSuccess = function () {
        window.beanStackDialog.close(successPopup, function () {
          window.location.assign(redirectUrl.href);
        });
      };
      successButton.addEventListener('click', closeSuccess);
      successPopup.addEventListener('click', function (event) {
        if (event.target === successPopup) closeSuccess();
      });
      window.beanStackDialog.open(successPopup);
    } catch (error) {
      summaryMessage.textContent =
        error instanceof Error ? error.message : 'The recipe could not be saved. Please try again.';
      summaryMessage.dataset.kind = 'error';
      summaryMessage.hidden = false;
      buttons.forEach(function (button) {
        button.disabled = false;
      });
      form.removeAttribute('aria-busy');
      recipeSaveInProgress = false;
    }
  }
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    showMessage('Review the recipe before saving.', 'info');
  });
  document.getElementById('saveRecipeDraft').addEventListener('click', function () {
    submitRecipe('draft');
  });
  document.getElementById('publishRecipe').addEventListener('click', function () {
    submitRecipe('published');
  });
  document.getElementById('confirmRecipeOverwrite').addEventListener('click', function () {
    closeModal(document.getElementById('overwriteRecipeModal'));
    postRecipe(overwriteIntent);
  });
  renderIngredientPicker();
  updateFilters('all');
  updateSummary();
})();
