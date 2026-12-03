/** Powers order creation, cart recovery, checkout review, and order history UI. */
(function () {
  var recipeData = window.beanStackOrderData || {};
  /** Creates a UUID-shaped key for safely identifying a checkout attempt. */
  function newIdempotencyKey() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function')
      return window.crypto.randomUUID();
    var bytes = new Uint8Array(16);
    if (window.crypto && typeof window.crypto.getRandomValues === 'function')
      window.crypto.getRandomValues(bytes);
    else
      for (var index = 0; index < bytes.length; index++)
        bytes[index] = Math.floor(Math.random() * 256);
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    var hex = Array.from(bytes, function (byte) {
      return byte.toString(16).padStart(2, '0');
    }).join('');
    return (
      hex.slice(0, 8) +
      '-' +
      hex.slice(8, 12) +
      '-' +
      hex.slice(12, 16) +
      '-' +
      hex.slice(16, 20) +
      '-' +
      hex.slice(20)
    );
  }
  var form = document.getElementById('createOrderForm');
  var cart = document.getElementById('orderCartItems');
  var idempotencyKeyInput = document.getElementById('orderIdempotencyKey');
  if (form && cart) {
    var picker = document.getElementById('orderRecipeCards');
    var orderForm = document.getElementById('createOrderForm');
    var search =
      orderForm && !orderForm.hidden
        ? document.getElementById('orderRecipeSearch')
        : document.getElementById('orderHistorySearch');
    var tabs = document.getElementById('orderCategoryTabs');
    var emptyRecipes = document.getElementById('orderRecipeEmpty');
    var cartEmpty = document.getElementById('orderCartEmpty');
    var cartCount = document.getElementById('orderCartCount');
    var cartTotal = document.getElementById('orderCartTotal');
    var cartTotalItems = document.getElementById('orderCartTotalItems');
    var cartSubtotal = document.getElementById('orderCartSubtotal');
    var amountReceived = document.getElementById('orderAmountReceived');
    var changeAmount = document.getElementById('orderChangeAmount');
    var paymentError = document.getElementById('orderPaymentError');
    var stockSummary = document.getElementById('orderIngredientSummary');
    var emptySummary = document.getElementById('orderSummaryEmpty');
    var insufficientMessage = document.getElementById('orderInsufficientMessage');
    var pickerMessage = document.getElementById('orderPickerMessage');
    var cartError = document.getElementById('orderCartError');
    var reviewButton = document.getElementById('reviewOrderButton');
    var clearButton = document.getElementById('clearOrderCart');
    var clearModal = document.getElementById('clearCartModal');
    var checkoutModal = document.getElementById('checkoutConfirmModal');
    var checkoutConfirmButton = document.getElementById('confirmCheckoutButton');
    var checkoutSubmitting = false;
    var allowCheckoutSubmit = false;
    var currentSubtotal = 0;
    var insufficientStock = false;
    var currentCategory = '';
    var checkoutStorageKey = 'beanstack.pos.cart.' + form.dataset.userId;

    function fmt(value) {
      var result = Number(value).toFixed(2);
      return result.endsWith('.00') ? result.slice(0, -3) : result;
    }
    function formatQuantityInput(value) {
      var quantity = Number(value);
      if (!Number.isFinite(quantity)) return String(value);
      var formatted = quantity.toFixed(6).replace(/0+$/, '');
      return formatted.endsWith('.') ? formatted.slice(0, -1) : formatted;
    }
    function money(value) {
      return (
        '₱' +
        Number(value || 0).toLocaleString('en-PH', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        })
      );
    }
    function lineTotal(product, quantity) {
      return Math.round((Number(product.unit_price) * quantity + Number.EPSILON) * 100) / 100;
    }
    function cartRows() {
      return Array.from(cart.querySelectorAll('[data-cart-item]'));
    }
    function productIdFor(row) {
      return row.querySelector('[name="order_product_id[]"]').value;
    }
    /** Persists the active cart and payment fields for session recovery. */
    function saveCartToSession() {
      try {
        sessionStorage.setItem(
          checkoutStorageKey,
          JSON.stringify({
            items: cartRows().map(function (row) {
              return {
                id: productIdFor(row),
                quantity: row.querySelector('[name="order_quantity[]"]').value,
              };
            }),
            received: amountReceived.value,
            idempotencyKey: idempotencyKeyInput.value,
          }),
        );
        cartError.hidden = true;
      } catch (error) {
        cartError.hidden = false;
        cartError.textContent = 'The cart could not be saved for recovery in this browser session.';
        console.error('Unable to preserve the POS cart.', error);
      }
    }
    function setModal(modal, open) {
      if (!modal) return;
      modal.classList.toggle('open', open);
      modal.setAttribute('aria-hidden', open ? 'false' : 'true');
    }
    function makeElement(tag, className, text) {
      var element = document.createElement(tag);
      if (className) element.className = className;
      if (text !== undefined) element.textContent = text;
      return element;
    }
    /** Aggregates ingredient demand across all cart rows. */
    function requirementsForRows() {
      var requirements = {};
      cartRows().forEach(function (row) {
        var product = recipeData[productIdFor(row)];
        var quantity = Number(row.querySelector('[name="order_quantity[]"]').value);
        if (!product || !Number.isFinite(quantity) || quantity <= 0) return;
        product.lines.forEach(function (line) {
          if (!line.valid) return;
          if (!requirements[line.ingredient_id]) {
            requirements[line.ingredient_id] = {
              name: line.name,
              quantity: 0,
              stock: line.stock,
              minimum: line.minimum,
              unit: line.unit,
            };
          }
          requirements[line.ingredient_id].quantity += line.quantity_per_serving * quantity;
        });
      });
      return requirements;
    }
    /** Rebuilds visible cart rows from the current product and quantity inputs. */
    function renderCart() {
      var rows = cartRows();
      cart.replaceChildren();
      rows.forEach(function (row) {
        var product = recipeData[productIdFor(row)];
        if (!product || !product.checkout_available) return;
        var quantityInput = row.querySelector('[name="order_quantity[]"]');
        var item = makeElement('div', 'pos-cart-item');
        item.dataset.cartItem = 'true';
        var hidden = makeElement('input');
        hidden.type = 'hidden';
        hidden.name = 'order_product_id[]';
        hidden.value = String(product.id);
        var copy = makeElement('div', 'pos-cart-item-copy');
        copy.append(
          makeElement('strong', '', product.name),
          makeElement('span', '', money(product.unit_price) + ' each'),
          makeElement('strong', 'pos-cart-line-total', '₱0.00'),
        );
        copy.lastElementChild.dataset.lineTotal = String(product.id);
        var actions = makeElement('div', 'pos-cart-item-actions');
        var decrease = makeElement('button', 'pos-qty-step', '−');
        decrease.type = 'button';
        decrease.dataset.quantityAction = 'decrease';
        decrease.setAttribute('aria-label', 'Decrease ' + product.name + ' quantity');
        var input = makeElement('input', 'pos-cart-quantity');
        input.type = 'number';
        input.name = 'order_quantity[]';
        input.min = '0.000001';
        input.step = 'any';
        input.inputMode = 'decimal';
        input.value = formatQuantityInput(quantityInput.value);
        input.setAttribute('aria-label', product.name + ' quantity in servings');
        var increase = makeElement('button', 'pos-qty-step', '+');
        increase.type = 'button';
        increase.dataset.quantityAction = 'increase';
        increase.setAttribute('aria-label', 'Increase ' + product.name + ' quantity');
        var remove = makeElement('button', 'pos-remove-item', 'Remove');
        remove.type = 'button';
        remove.dataset.quantityAction = 'remove';
        remove.setAttribute('aria-label', 'Remove ' + product.name + ' from order');
        actions.append(decrease, input, increase, remove);
        item.append(hidden, copy, actions);
        quantityInput = input;
        cart.appendChild(item);
        item.dataset.recipeId = String(product.id);
      });
      updateCartTotals();
      renderSummary();
      saveCartToSession();
    }
    form.addEventListener('beanstack:render-order-cart', renderCart);
    /** Recalculates item counts, totals, and cash-change validation. */
    function updateCartTotals() {
      var rows = cartRows(),
        servingTotal = 0,
        subtotalCents = 0;
      rows.forEach(function (row) {
        var product = recipeData[productIdFor(row)];
        var quantity = Number(row.querySelector('[name="order_quantity[]"]').value);
        if (!product || !Number.isFinite(quantity) || quantity <= 0) return;
        servingTotal += quantity;
        var amount = lineTotal(product, quantity);
        subtotalCents += Math.round(amount * 100);
        var lineLabel = row.querySelector('[data-line-total]');
        if (lineLabel) lineLabel.textContent = money(amount);
      });
      currentSubtotal = subtotalCents / 100;
      cartCount.textContent = String(rows.length);
      cartTotalItems.textContent = fmt(servingTotal);
      cartSubtotal.textContent = money(currentSubtotal);
      cartTotal.textContent = money(currentSubtotal);
      cartEmpty.hidden = rows.length > 0;
      clearButton.disabled = rows.length === 0;
      reviewButton.disabled = rows.length === 0;
      var received = Number(amountReceived.value);
      var receivedRaw = amountReceived.value.trim();
      var validReceived =
        /^\d+(?:\.\d{1,2})?$/.test(receivedRaw) &&
        Number.isFinite(received) &&
        received >= currentSubtotal;
      changeAmount.textContent = money(validReceived ? received - currentSubtotal : 0);
      paymentError.hidden = receivedRaw === '' || validReceived;
      paymentError.textContent =
        receivedRaw !== '' && !validReceived
          ? 'Cash received must be a valid amount at least equal to the total.'
          : '';
    }
    /** Renders the ingredient stock preview and shortage warning. */
    function renderSummary() {
      var activeItems = cartRows();
      emptySummary.hidden = activeItems.length > 0;
      var requirements = requirementsForRows();
      var ingredientRows = [];
      var insufficient = [];
      Object.keys(requirements).forEach(function (id) {
        var item = requirements[id];
        var status =
          item.stock <= 0
            ? 'Out of Stock'
            : item.quantity > item.stock + 0.0000005
              ? 'Insufficient Stock'
              : item.stock <= item.minimum
                ? 'Low Stock'
                : 'Available';
        var statusClass =
          status === 'Available'
            ? 'is-available'
            : status === 'Low Stock'
              ? 'is-low'
              : status === 'Out of Stock'
                ? 'is-out'
                : 'is-insufficient';
        ingredientRows.push({
          name: item.name,
          required: fmt(item.quantity) + ' ' + item.unit,
          available: fmt(item.stock) + ' ' + item.unit,
          status: status,
          statusClass: statusClass,
        });
        if (status === 'Insufficient Stock' || status === 'Out of Stock')
          insufficient.push(item.name);
      });
      stockSummary.replaceChildren();
      if (ingredientRows.length) {
        var table = makeElement('table');
        var head = makeElement('thead'),
          headRow = makeElement('tr');
        ['Ingredient', 'Required', 'Available', 'Status'].forEach(function (label) {
          headRow.appendChild(makeElement('th', '', label));
        });
        head.appendChild(headRow);
        var body = makeElement('tbody');
        ingredientRows.forEach(function (item) {
          var row = makeElement('tr');
          [item.name, item.required, item.available].forEach(function (value) {
            row.appendChild(makeElement('td', '', value));
          });
          var statusCell = makeElement('td');
          statusCell.appendChild(
            makeElement('span', 'pos-stock-status ' + item.statusClass, item.status),
          );
          row.appendChild(statusCell);
          body.appendChild(row);
        });
        table.append(head, body);
        stockSummary.appendChild(table);
      }
      insufficientStock = insufficient.length > 0;
      insufficientMessage.hidden = insufficient.length === 0;
      insufficientMessage.textContent = insufficient.length
        ? 'Stock preview indicates a possible shortage for: ' +
          insufficient.join(', ') +
          '. Stock can change; the server will validate current availability during checkout.'
        : '';
      cartError.hidden = true;
      renderPicker();
      updateCartTotals();
    }
    /** Applies search and category filters to available recipe cards. */
    function renderPicker(animate) {
      var query = search.value.trim().toLocaleLowerCase();
      var selected = {};
      cartRows().forEach(function (row) {
        selected[productIdFor(row)] = true;
      });
      var cards = Array.from(picker.querySelectorAll('[data-recipe-card]'));
      var apply = function () {
        var visibleCount = 0;
        cards.forEach(function (card) {
          var product = recipeData[card.dataset.recipeId];
          var categoryMatches =
            !currentCategory ||
            (currentCategory === 'Uncategorized' && !card.dataset.category) ||
            card.dataset.category === currentCategory;
          var searchMatches = !query || card.dataset.name.indexOf(query) !== -1;
          card.hidden = !(categoryMatches && searchMatches);
          if (!card.hidden) visibleCount++;
          var add = card.querySelector('[data-add-recipe]');
          if (add) {
            var alreadyAdded = !!selected[String(product.id)];
            card.classList.toggle('is-added', alreadyAdded);
            add.disabled = !product.checkout_available;
            add.textContent = alreadyAdded ? '+1' : 'Add';
            add.setAttribute(
              'aria-label',
              alreadyAdded
                ? 'Add another ' + product.name + ' to order'
                : 'Add ' + product.name + ' to order',
            );
          }
        });
        emptyRecipes.hidden = visibleCount > 0;
        emptyRecipes.textContent = Object.keys(recipeData).length
          ? 'No recipes found for the current search or category.'
          : 'No recipes are available yet. Activate a complete recipe to start an order.';
      };
      if (window.beanStackFilterMotion) {
        window.beanStackFilterMotion.run(picker, cards, apply, !!animate);
      } else apply();
    }
    /** Adds a checkout-eligible recipe to the cart or increments its quantity. */
    function addRecipe(id) {
      var product = recipeData[String(id)];
      if (!product || !product.checkout_available) return;
      var existing = cartRows().find(function (row) {
        return productIdFor(row) === String(id);
      });
      if (existing) {
        var existingQuantity = existing.querySelector('[name="order_quantity[]"]');
        existingQuantity.value = String((Number(existingQuantity.value) || 0) + 1);
        renderCart();
        return;
      }
      var row = makeElement('div');
      row.dataset.cartItem = 'true';
      var productInput = makeElement('input');
      productInput.type = 'hidden';
      productInput.name = 'order_product_id[]';
      productInput.value = String(id);
      var quantityInput = makeElement('input');
      quantityInput.type = 'number';
      quantityInput.name = 'order_quantity[]';
      quantityInput.min = '0.000001';
      quantityInput.step = 'any';
      quantityInput.inputMode = 'decimal';
      quantityInput.value = '1';
      row.append(productInput, quantityInput);
      cart.appendChild(row);
      renderCart();
    }
    picker.addEventListener('click', function (event) {
      var button = event.target.closest('[data-add-recipe]');
      if (!button || button.disabled) return;
      pickerMessage.textContent = '';
      addRecipe(button.dataset.addRecipe);
    });
    picker.addEventListener('keydown', function (event) {
      var card = event.target.closest('[data-recipe-card]');
      if (!card || card.hidden) return;
      if ((event.key === 'Enter' || event.key === ' ') && event.target === card) {
        event.preventDefault();
        var addButton = card.querySelector('[data-add-recipe]');
        if (addButton && !addButton.disabled) addButton.click();
        return;
      }
      if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
      var visibleCards = Array.from(picker.querySelectorAll('[data-recipe-card]:not([hidden])'));
      var cardIndex = visibleCards.indexOf(card);
      if (cardIndex < 0) return;
      event.preventDefault();
      var nextIndex =
        (cardIndex +
          (event.key === 'ArrowLeft' || event.key === 'ArrowUp' ? -1 : 1) +
          visibleCards.length) %
        visibleCards.length;
      visibleCards[nextIndex].focus();
    });
    search.addEventListener('input', renderPicker);
    tabs.addEventListener('click', function (event) {
      var button = event.target.closest('[data-category-filter]');
      if (!button) return;
      currentCategory = button.dataset.categoryFilter;
      tabs.querySelectorAll('[data-category-filter]').forEach(function (tab) {
        var active = tab === button;
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      renderPicker(true);
    });
    cart.addEventListener('click', function (event) {
      var button = event.target.closest('[data-quantity-action]');
      if (!button) return;
      var row = button.closest('[data-cart-item]');
      if (!row) return;
      var input = row.querySelector('[name="order_quantity[]"]');
      if (button.dataset.quantityAction === 'remove') {
        row.remove();
        renderCart();
        return;
      }
      var quantity = Number(input.value) || 0;
      input.value = String(
        button.dataset.quantityAction === 'increase' ? quantity + 1 : Math.max(0, quantity - 1),
      );
      if (Number(input.value) <= 0) {
        row.remove();
      }
      renderCart();
    });
    cart.addEventListener('input', function (event) {
      if (event.target.matches('[name="order_quantity[]"]')) {
        var quantity = Number(event.target.value);
        if (event.target.value.trim() !== '' && Number.isFinite(quantity) && quantity <= 0) {
          event.target.closest('[data-cart-item]').remove();
          renderCart();
          return;
        }
        updateCartTotals();
        renderSummary();
        saveCartToSession();
      }
    });
    amountReceived.addEventListener('input', function () {
      updateCartTotals();
      saveCartToSession();
    });
    clearButton.addEventListener('click', function () {
      setModal(clearModal, true);
    });
    clearModal.querySelectorAll('[data-close-clear-cart]').forEach(function (button) {
      button.addEventListener('click', function () {
        setModal(clearModal, false);
      });
    });
    clearModal.addEventListener('click', function (event) {
      if (event.target === clearModal) setModal(clearModal, false);
    });
    document.getElementById('confirmClearCart').addEventListener('click', function () {
      try {
        sessionStorage.removeItem(checkoutStorageKey);
      } catch (error) {
        cartError.hidden = false;
        cartError.textContent =
          'The cart could not be cleared from this browser session. Reload the page and check before continuing.';
        return;
      }
      cart.replaceChildren();
      amountReceived.value = '';
      idempotencyKeyInput.value = newIdempotencyKey();
      setModal(clearModal, false);
      renderCart();
    });
    checkoutModal.querySelectorAll('[data-close-checkout]').forEach(function (button) {
      button.addEventListener('click', function () {
        setModal(checkoutModal, false);
      });
    });
    checkoutModal.addEventListener('click', function (event) {
      if (event.target === checkoutModal) setModal(checkoutModal, false);
    });
    /** Validates cart and payment values before showing checkout confirmation. */
    function openCheckoutReview() {
      var rows = cartRows();
      var invalid = rows.find(function (row) {
        var raw = row.querySelector('[name="order_quantity[]"]').value.trim();
        return (
          !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(raw) ||
          !Number.isFinite(Number(raw)) ||
          Number(raw) <= 0 ||
          (raw.split('.')[1] || '').replace(/0+$/, '').length > 6
        );
      });
      if (!rows.length || invalid) {
        cartError.hidden = false;
        cartError.textContent = !rows.length
          ? 'Add at least one product before checkout.'
          : 'Enter a valid quantity greater than zero (up to six decimal places) for every product.';
        if (invalid) invalid.querySelector('[name="order_quantity[]"]').focus();
        return false;
      }
      var receivedRaw = amountReceived.value.trim(),
        received = Number(receivedRaw);
      if (
        !/^\d+(?:\.\d{1,2})?$/.test(receivedRaw) ||
        !Number.isFinite(received) ||
        received < currentSubtotal
      ) {
        paymentError.hidden = false;
        paymentError.textContent = 'Enter cash received equal to or greater than the order total.';
        amountReceived.focus();
        return false;
      }
      var stockWarning = document.getElementById('checkoutStockWarning');
      stockWarning.hidden = !insufficientStock;
      stockWarning.textContent = insufficientStock
        ? 'The current stock preview shows a possible shortage. You may continue; current stock will be checked again before the order is committed.'
        : 'Stock shown is a preview and will be checked again before the order is committed.';
      var summary = document.getElementById('checkoutSummaryLines');
      summary.replaceChildren();
      rows.forEach(function (row) {
        var product = recipeData[productIdFor(row)];
        var quantity = Number(row.querySelector('[name="order_quantity[]"]').value);
        var amount = lineTotal(product, quantity);
        var line = makeElement('div', 'checkout-summary-line');
        line.append(
          makeElement('strong', '', product.name + ' × ' + fmt(quantity)),
          makeElement('strong', '', money(amount)),
        );
        line.appendChild(makeElement('small', '', money(product.unit_price) + ' each'));
        summary.appendChild(line);
      });
      document.getElementById('checkoutSummaryTotal').textContent = money(currentSubtotal);
      document.getElementById('checkoutSummaryReceived').textContent = money(received);
      document.getElementById('checkoutSummaryChange').textContent = money(
        received - currentSubtotal,
      );
      setModal(checkoutModal, true);
      checkoutConfirmButton.focus();
      return true;
    }
    form.addEventListener('submit', function (event) {
      if (checkoutSubmitting) {
        event.preventDefault();
        return;
      }
      if (!allowCheckoutSubmit) {
        event.preventDefault();
        openCheckoutReview();
        return;
      }
      try {
        sessionStorage.setItem(
          checkoutStorageKey,
          JSON.stringify({
            items: cartRows().map(function (row) {
              return {
                id: productIdFor(row),
                quantity: row.querySelector('[name="order_quantity[]"]').value,
              };
            }),
            received: amountReceived.value,
            idempotencyKey: idempotencyKeyInput.value,
          }),
        );
      } catch (error) {
        event.preventDefault();
        cartError.hidden = false;
        cartError.textContent =
          'Could not safely preserve this cart for checkout. Check browser storage and try again.';
        allowCheckoutSubmit = false;
        return;
      }
      checkoutSubmitting = true;
      checkoutConfirmButton.disabled = true;
      checkoutConfirmButton.textContent = 'Processing checkout…';
      reviewButton.disabled = true;
      reviewButton.textContent = 'Processing checkout…';
    });
    checkoutConfirmButton.addEventListener('click', function () {
      if (checkoutSubmitting) return;
      allowCheckoutSubmit = true;
      form.requestSubmit();
    });
    var orderHeading = document.querySelector('[data-order-success]');
    if (orderHeading && orderHeading.dataset.orderSuccess === '1') {
      try {
        sessionStorage.removeItem(checkoutStorageKey);
      } catch (error) {
        console.error('Unable to clear the completed POS cart from session storage.', error);
      }
    } else {
      try {
        var savedCart = JSON.parse(sessionStorage.getItem(checkoutStorageKey) || 'null');
        if (savedCart && Array.isArray(savedCart.items)) {
          if (
            typeof savedCart.idempotencyKey === 'string' &&
            /^[a-f0-9-]{36}$/i.test(savedCart.idempotencyKey)
          ) {
            idempotencyKeyInput.value = savedCart.idempotencyKey;
          }
          savedCart.items.forEach(function (savedItem) {
            var product = recipeData[String(savedItem.id)];
            var quantity = String(savedItem.quantity || '');
            if (
              !product ||
              !product.checkout_available ||
              !/^(?:\d+(?:\.\d*)?|\.\d+)$/.test(quantity) ||
              Number(quantity) <= 0
            )
              return;
            var row = makeElement('div');
            var productInput = makeElement('input');
            productInput.type = 'hidden';
            productInput.name = 'order_product_id[]';
            productInput.value = String(product.id);
            var quantityInput = makeElement('input');
            quantityInput.type = 'number';
            quantityInput.name = 'order_quantity[]';
            quantityInput.min = '0.000001';
            quantityInput.step = 'any';
            quantityInput.value = quantity;
            row.append(productInput, quantityInput);
            cart.appendChild(row);
          });
          amountReceived.value = typeof savedCart.received === 'string' ? savedCart.received : '';
        }
      } catch (error) {
        cartError.hidden = false;
        cartError.textContent =
          'The saved cart could not be restored. Please verify items before checkout.';
        console.error('Unable to restore the POS cart.', error);
      }
    }
    renderCart();
  }

  document.addEventListener('keydown', function (event) {
    if (event.key !== '/' || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey)
      return;
    var target = event.target;
    if (
      target instanceof HTMLElement &&
      (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT|BUTTON)$/.test(target.tagName))
    )
      return;
    if (document.querySelector('.order-modal-backdrop.open')) return;
    var search = document.getElementById('orderRecipeSearch');
    if (search) {
      event.preventDefault();
      search.focus();
    }
  });

  document.querySelectorAll('[data-repeat-order]').forEach(function (button) {
    button.addEventListener('click', function () {
      var form = document.getElementById('createOrderForm');
      var cart = document.getElementById('orderCartItems');
      var search = document.getElementById('orderRecipeSearch');
      var idempotencyKeyInput = document.getElementById('orderIdempotencyKey');
      var pickerMessage = document.getElementById('orderPickerMessage');
      if (!form || !cart || !idempotencyKeyInput || !pickerMessage) return;
      var items;
      try {
        items = JSON.parse(button.dataset.repeatOrder || '[]');
      } catch (error) {
        pickerMessage.textContent =
          'This saved order cannot be repeated because its item data is invalid.';
        return;
      }
      if (!Array.isArray(items)) {
        pickerMessage.textContent =
          'This saved order cannot be repeated because its item data is invalid.';
        return;
      }
      var repeatable = items.filter(function (item) {
        var product = item && recipeData[String(item.id)];
        var quantity = String((item && item.quantity) || '');
        return (
          product &&
          product.checkout_available &&
          /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(quantity) &&
          Number.isFinite(Number(quantity)) &&
          Number(quantity) > 0
        );
      });
      if (!repeatable.length) {
        pickerMessage.textContent =
          'None of this order’s products are currently available to repeat.';
        return;
      }
      cart.replaceChildren();
      repeatable.forEach(function (item) {
        var product = recipeData[String(item.id)];
        var row = document.createElement('div');
        row.dataset.cartItem = 'true';
        var productInput = document.createElement('input');
        productInput.type = 'hidden';
        productInput.name = 'order_product_id[]';
        productInput.value = String(product.id);
        var quantityInput = document.createElement('input');
        quantityInput.type = 'number';
        quantityInput.name = 'order_quantity[]';
        quantityInput.min = '0.000001';
        quantityInput.step = 'any';
        quantityInput.inputMode = 'decimal';
        quantityInput.value = String(item.quantity);
        row.append(productInput, quantityInput);
        cart.appendChild(row);
      });
      idempotencyKeyInput.value = newIdempotencyKey();
      var amountReceived = document.getElementById('orderAmountReceived');
      if (amountReceived) amountReceived.value = '';
      if (search) search.value = '';
      var newOrderTab = document.getElementById('newOrderTab');
      if (newOrderTab) newOrderTab.click();
      form.dispatchEvent(new Event('beanstack:render-order-cart'));
      var skipped = items.length - repeatable.length;
      pickerMessage.textContent =
        'Order copied to the cart.' +
        (skipped
          ? ' ' + skipped + ' unavailable item' + (skipped === 1 ? ' was' : 's were') + ' skipped.'
          : '') +
        ' Review current stock and prices before checkout.';
      var firstQuantity = cart.querySelector('[name="order_quantity[]"]');
      if (firstQuantity) firstQuantity.focus();
    });
  });

  /** Connects a modal's close controls and returns its close operation. */
  function bindModal(modal, closeButtons) {
    if (!modal) return;
    function close() {
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
    }
    closeButtons.forEach(function (button) {
      button.addEventListener('click', close);
    });
    modal.addEventListener('click', function (event) {
      if (event.target === modal) close();
    });
    return close;
  }
  var confirmForm = document.querySelector('[data-confirm-order-form]');
  var confirmModal = document.getElementById('orderConfirmModal');
  if (confirmForm && confirmModal) {
    var confirmButton = document.getElementById('confirmOrderNow');
    var draftPaymentInput = document.getElementById('draftOrderAmountReceived');
    var draftPaymentHidden = document.getElementById('confirmOrderAmountReceived');
    var draftPaymentError = document.getElementById('draftOrderPaymentError');
    var draftTotalElement = confirmModal.querySelector('[data-order-total]');
    var closeConfirm = bindModal(
      confirmModal,
      Array.from(confirmModal.querySelectorAll('[data-close-order-confirm]')),
    );
    var allowSubmit = false,
      submitting = false;
    confirmForm.addEventListener('submit', function (event) {
      if (submitting) {
        event.preventDefault();
        return;
      }
      if (!allowSubmit) {
        event.preventDefault();
        confirmModal.classList.add('open');
        confirmModal.setAttribute('aria-hidden', 'false');
        confirmButton.focus();
        return;
      }
      submitting = true;
      confirmButton.disabled = true;
      confirmButton.textContent = 'Processing order…';
    });
    confirmButton.addEventListener('click', function () {
      if (submitting) return;
      var receivedRaw = draftPaymentInput.value.trim();
      var received = Number(receivedRaw);
      var expected = Number(draftTotalElement.dataset.orderTotal);
      if (
        !/^\d+(?:\.\d{1,2})?$/.test(receivedRaw) ||
        !Number.isFinite(received) ||
        received < expected
      ) {
        draftPaymentError.hidden = false;
        draftPaymentError.textContent =
          'Enter cash received equal to or greater than the order total.';
        draftPaymentInput.focus();
        return;
      }
      draftPaymentHidden.value = receivedRaw;
      draftPaymentError.hidden = true;
      allowSubmit = true;
      confirmForm.requestSubmit();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && confirmModal.classList.contains('open')) closeConfirm();
    });
  }
  var reversalButton = document.getElementById('openOrderReversal');
  var reversalModal = document.getElementById('orderReversalModal');
  if (reversalButton && reversalModal) {
    var closeReversal = bindModal(
      reversalModal,
      Array.from(reversalModal.querySelectorAll('[data-close-order-reversal]')),
    );
    reversalButton.addEventListener('click', function () {
      reversalModal.classList.add('open');
      reversalModal.setAttribute('aria-hidden', 'false');
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && reversalModal.classList.contains('open')) closeReversal();
    });
  }
  document.querySelectorAll('[data-order-details]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      var modal = document.getElementById('orderDetailsModal-' + link.dataset.orderDetails);
      if (!modal) return;
      event.preventDefault();
      activeOrderDetailsTrigger = link;
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
      void modal.offsetWidth;
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      var closeButton = modal.querySelector('[data-close-order-details]');
      if (closeButton) closeButton.focus();
    });
  });
  var activeOrderDetailsTrigger = null;
  document.querySelectorAll('[data-close-order-details]').forEach(function (button) {
    button.addEventListener('click', function () {
      var modal = button.closest('.order-modal-backdrop');
      if (modal) {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      }
      if (activeOrderDetailsTrigger) {
        activeOrderDetailsTrigger.focus();
        activeOrderDetailsTrigger = null;
      }
    });
  });
  document
    .querySelectorAll('.order-modal-backdrop[id^="orderDetailsModal-"]')
    .forEach(function (modal) {
      modal.addEventListener('click', function (event) {
        if (event.target === modal) {
          modal.classList.remove('open');
          modal.setAttribute('aria-hidden', 'true');
          if (activeOrderDetailsTrigger) {
            activeOrderDetailsTrigger.focus();
            activeOrderDetailsTrigger = null;
          }
        }
      });
    });
  var selectedOrderModal = document.getElementById('selectedOrderDetailsModal');
  if (selectedOrderModal) {
    var closeSelectedOrderModal = bindModal(
      selectedOrderModal,
      Array.from(selectedOrderModal.querySelectorAll('[data-close-selected-order-details]')),
    );
    function dismissSelectedOrderModal() {
      closeSelectedOrderModal();
      var url = new URL(location.href);
      url.searchParams.delete('order_id');
      url.searchParams.delete('order_confirmed');
      history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
    selectedOrderModal
      .querySelectorAll('[data-close-selected-order-details]')
      .forEach(function (button) {
        button.addEventListener('click', dismissSelectedOrderModal);
      });
    selectedOrderModal.addEventListener('click', function (event) {
      if (event.target === selectedOrderModal) dismissSelectedOrderModal();
    });
    if (
      new URLSearchParams(location.search).has('order_id') &&
      !document.querySelector('[data-order-success="1"]')
    ) {
      selectedOrderModal.classList.add('open');
      selectedOrderModal.setAttribute('aria-hidden', 'false');
      var selectedModalClose = selectedOrderModal.querySelector(
        '[data-close-selected-order-details]',
      );
      if (selectedModalClose) selectedModalClose.focus();
    }
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && selectedOrderModal.classList.contains('open'))
        dismissSelectedOrderModal();
    });
  }
  var orderViewTabs = Array.from(document.querySelectorAll('.orders-view-tabs [role="tab"]'));
  var orderHistoryView = document.getElementById('orderHistoryView');
  if (orderViewTabs.length && form && orderHistoryView) {
    var orderViews = { newOrder: form, history: orderHistoryView };
    orderViewTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var showHistory = tab.id === 'orderHistoryTab';
        var update = function () {
          orderViewTabs.forEach(function (other) {
            var active = other === tab;
            other.classList.toggle('active', active);
            other.setAttribute('aria-selected', active ? 'true' : 'false');
            other.tabIndex = active ? 0 : -1;
          });
          orderViews.newOrder.hidden = showHistory;
          orderViews.newOrder.setAttribute('aria-hidden', showHistory ? 'true' : 'false');
          orderViews.history.hidden = !showHistory;
          orderViews.history.setAttribute('aria-hidden', showHistory ? 'false' : 'true');
        };
        update();
      });
      tab.addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        var nextIndex =
          (orderViewTabs.indexOf(tab) +
            (event.key === 'ArrowRight' ? 1 : -1) +
            orderViewTabs.length) %
          orderViewTabs.length;
        orderViewTabs[nextIndex].focus();
        orderViewTabs[nextIndex].click();
      });
    });
  }
  var historySearch = document.getElementById('orderHistorySearch');
  var historyStatus = document.getElementById('orderHistoryStatus');
  var historyDate = document.getElementById('orderHistoryDate');
  var historySort = document.getElementById('orderHistorySort');
  var historyRows = document.getElementById('orderHistoryRows');
  var historyCount = document.getElementById('orderHistoryResultCount');
  var historyEmpty = document.getElementById('orderHistoryEmpty');
  if (
    historySearch &&
    historyStatus &&
    historyDate &&
    historySort &&
    historyRows &&
    historyCount &&
    historyEmpty
  ) {
    var historyOrderRows = Array.from(historyRows.querySelectorAll('[data-order-history-row]'));
    /** Filters order history by free-text query, status, and date. */
    function applyOrderHistoryFilters(animate) {
      var query = historySearch.value.trim().toLocaleLowerCase();
      var apply = function () {
        var visibleCount = 0;
        historyOrderRows.forEach(function (row) {
          var searchMatches =
            !query ||
            row.dataset.orderId.indexOf(query.replace(/^#/, '')) !== -1 ||
            row.dataset.orderProducts.indexOf(query) !== -1;
          var statusMatches =
            !historyStatus.value || row.dataset.orderStatus === historyStatus.value;
          var dateMatches = !historyDate.value || row.dataset.orderDate === historyDate.value;
          row.hidden = !(searchMatches && statusMatches && dateMatches);
          if (!row.hidden) visibleCount++;
        });
        historyCount.textContent =
          'Showing ' + visibleCount + ' of ' + historyOrderRows.length + ' recent orders.';
        historyEmpty.hidden = historyOrderRows.length === 0 || visibleCount > 0;
      };
      if (window.beanStackFilterMotion) {
        window.beanStackFilterMotion.run(
          historyRows.closest('.order-history-scroll'),
          historyOrderRows,
          apply,
          !!animate,
        );
      } else apply();
    }
    /** Sorts order history by its timestamp and stable order identifier. */
    function sortOrderHistory() {
      historyOrderRows.sort(function (left, right) {
        var difference = Number(left.dataset.orderTimestamp) - Number(right.dataset.orderTimestamp);
        if (difference === 0)
          difference = Number(left.dataset.orderId) - Number(right.dataset.orderId);
        return historySort.value === 'oldest' ? difference : -difference;
      });
      historyOrderRows.forEach(function (row) {
        historyRows.appendChild(row);
      });
      applyOrderHistoryFilters();
    }
    historySearch.addEventListener('input', applyOrderHistoryFilters);
    historyStatus.addEventListener('change', function () {
      applyOrderHistoryFilters(true);
    });
    historyDate.addEventListener('change', function () {
      applyOrderHistoryFilters(true);
    });
    historySort.addEventListener('change', sortOrderHistory);
    sortOrderHistory();
  }
  var successModal = document.getElementById('orderReceiptModal');
  if (successModal) {
    var closeSuccess = bindModal(
      successModal,
      Array.from(successModal.querySelectorAll('[data-close-order-success]')),
    );
    function clearSuccessQuery() {
      var url = new URL(location.href);
      url.searchParams.delete('order_confirmed');
      history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
    successModal.classList.add('open');
    successModal.querySelectorAll('[data-close-order-success]').forEach(function (button) {
      button.addEventListener('click', clearSuccessQuery);
    });
    document.getElementById('printOrderReceipt').addEventListener('click', function () {
      window.print();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && successModal.classList.contains('open')) {
        closeSuccess();
        clearSuccessQuery();
      }
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var clearModal = document.getElementById('clearCartModal');
    if (clearModal && clearModal.classList.contains('open')) {
      clearModal.classList.remove('open');
      clearModal.setAttribute('aria-hidden', 'true');
    }
    if (checkoutModal && checkoutModal.classList.contains('open')) {
      checkoutModal.classList.remove('open');
      checkoutModal.setAttribute('aria-hidden', 'true');
    }
    document
      .querySelectorAll('.order-modal-backdrop[id^="orderDetailsModal-"].open')
      .forEach(function (modal) {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      });
  });
})();
