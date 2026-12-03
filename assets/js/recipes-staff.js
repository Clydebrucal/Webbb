/** Provides search, sorting, filtering, and read-only recipe details for staff. */
(() => {
  const search = document.getElementById('staffRecipeSearch');
  const cards = [...document.querySelectorAll('[data-staff-recipe-card]')];
  const empty = document.getElementById('staffRecipeNoResults');
  const count = document.getElementById('staffRecipeCount');
  const categoryFilter = document.getElementById('staffRecipeCategoryFilter');
  const summaryButtons = [...document.querySelectorAll('[data-staff-summary-filter]')];
  const sortSelect = document.getElementById('staffRecipeSort');
  const clearFilters = document.getElementById('clearStaffRecipeFilters');
  const cardGrid = document.getElementById('staffRecipeCardGrid');
  let selectedCategory = '';
  let selectedStatus = 'all';
  /** Orders the recipe cards by name in the selected direction. */
  const sortCards = () => {
    if (!cardGrid || !sortSelect) return;
    cards.sort((left, right) => {
      const comparison = left.dataset.name.localeCompare(right.dataset.name, undefined, {
        sensitivity: 'base',
      });
      return sortSelect.value === 'name-desc' ? -comparison : comparison;
    });
    cards.forEach((card) => cardGrid.appendChild(card));
  };
  /** Applies the active text, category, and status filters to recipe cards. */
  const update = (animate) => {
    const query = search.value.trim().toLocaleLowerCase();
    const apply = () => {
      let visible = 0;
      cards.forEach((card) => {
        const matches =
          card.dataset.search.includes(query) &&
          (!selectedCategory || card.dataset.category === selectedCategory) &&
          (selectedStatus === 'all' ||
            (selectedStatus === 'published'
              ? card.dataset.displayStatus === 'available'
              : card.dataset.status === selectedStatus));
        card.hidden = !matches;
        if (matches) visible += 1;
      });
      if (empty) empty.hidden = visible !== 0;
      if (count) count.textContent = `${visible} product${visible === 1 ? '' : 's'}`;
    };
    if (window.beanStackFilterMotion) {
      window.beanStackFilterMotion.run(
        cardGrid && cardGrid.closest('.recipe-staff-library'),
        cards,
        apply,
        !!animate,
      );
    } else apply();
  };
  if (search) search.addEventListener('input', update);
  if (categoryFilter)
    categoryFilter.addEventListener('change', () => {
      selectedCategory = categoryFilter.value;
      update(true);
    });
  if (sortSelect) sortSelect.addEventListener('change', sortCards);
  if (clearFilters)
    clearFilters.addEventListener('click', () => {
      search.value = '';
      selectedCategory = '';
      if (categoryFilter) categoryFilter.value = '';
      selectedStatus = 'all';
      summaryButtons.forEach((button) => {
        const active = button.dataset.staffSummaryFilter === 'all';
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      if (sortSelect) sortSelect.value = 'name-asc';
      sortCards();
      update(true);
    });
  summaryButtons.forEach((button) =>
    button.addEventListener('click', () => {
      selectedStatus = button.dataset.staffSummaryFilter;
      summaryButtons.forEach((card) => {
        const active = card === button;
        card.classList.toggle('active', active);
        card.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      update(true);
    }),
  );

  const viewModal = document.getElementById('staffRecipeViewModal');
  /** Opens a recipe dialog and moves focus to its first control. */
  const openModal = (modal) => {
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    const focusTarget = modal.querySelector('select, input, button');
    if (focusTarget) focusTarget.focus();
  };
  /** Hides a recipe dialog from display and assistive technology. */
  const closeModal = (modal) => {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  };
  document.querySelectorAll('[data-staff-close-modal]').forEach((button) => {
    button.addEventListener('click', () =>
      closeModal(button.closest('.staff-recipe-modal-backdrop')),
    );
  });
  if (viewModal)
    viewModal.addEventListener('click', (event) => {
      if (event.target === viewModal) closeModal(viewModal);
    });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && viewModal?.classList.contains('open')) closeModal(viewModal);
  });
  document.querySelectorAll('[data-staff-view-recipe]').forEach((button) => {
    button.addEventListener('click', () => {
      const recipe = recipeDetails[button.dataset.staffViewRecipe];
      if (!recipe) return;
      document.getElementById('staffRecipeViewTitle').textContent = recipe.name;
      const sellingPrice =
        recipe.unit_price === null || Number(recipe.unit_price) <= 0
          ? 'Price not set'
          : `₱${Number(recipe.unit_price).toFixed(2)}`;
      document.getElementById('staffRecipeViewSubtitle').textContent =
        `${recipe.category} · ${recipe.display_status} · ${recipe.availability}`;
      const price = document.getElementById('staffRecipeViewPrice');
      price.textContent = sellingPrice;
      price.classList.toggle('is-unpriced', sellingPrice === 'Price not set');
      const stockWarning = document.getElementById('staffRecipeViewStockWarning');
      stockWarning.textContent = recipe.availability_summary
        ? `Stock warning: ${recipe.availability_summary}`
        : '';
      stockWarning.hidden = !recipe.availability_summary;
      stockWarning.classList.toggle('is-unavailable', recipe.availabilityStatus === 'unavailable');
      const image = document.getElementById('staffRecipeViewImage');
      image.onerror = () => {
        image.onerror = null;
        image.src = 'assets/recipe-placeholder.svg';
      };
      image.src = recipe.image_url || 'assets/recipe-placeholder.svg';
      image.alt = recipe.image_url ? recipe.name : 'No recipe image available';
      const container = document.getElementById('staffRecipeIngredients');
      container.replaceChildren();
      if (!recipe.lines.length) {
        const message = document.createElement('p');
        message.className = 'staff-recipe-form-empty';
        message.textContent = 'No ingredients have been saved for this product yet.';
        container.appendChild(message);
      } else {
        const table = document.createElement('table');
        table.className = 'staff-recipe-ingredient-list';
        table.innerHTML =
          '<thead><tr><th>Ingredient</th><th>Per serving</th><th>Available stock</th><th>Status</th></tr></thead>';
        const body = document.createElement('tbody');
        recipe.lines.forEach((line) => {
          const row = document.createElement('tr');
          const ingredient = document.createElement('td');
          ingredient.textContent = line.name;
          const quantity = document.createElement('td');
          quantity.textContent = `${line.quantity} ${line.unit}`;
          const stock = document.createElement('td');
          stock.textContent =
            line.required === null
              ? `Unknown conversion · ${line.available} ${line.inventoryUnit}`
              : `${line.available} ${line.inventoryUnit} (requires ${line.required} ${line.inventoryUnit})`;
          const status = document.createElement('td');
          const badge = document.createElement('span');
          badge.className = `staff-recipe-status status-${line.status}`;
          badge.textContent = line.availability;
          status.appendChild(badge);
          [ingredient, quantity, stock, status].forEach((cell) => row.appendChild(cell));
          body.appendChild(row);
        });
        table.appendChild(body);
        container.appendChild(table);
      }
      openModal(viewModal);
    });
  });
  cards.forEach((card) => {
    const openRecipeButton = card.querySelector('[data-staff-view-recipe]');
    if (!openRecipeButton) return;
    card.addEventListener('click', (event) => {
      if (event.target.closest('button, a, input, select, textarea')) return;
      openRecipeButton.click();
    });
    card.addEventListener('keydown', (event) => {
      if (event.target !== card || (event.key !== 'Enter' && event.key !== ' ')) return;
      event.preventDefault();
      openRecipeButton.click();
    });
  });
})();
