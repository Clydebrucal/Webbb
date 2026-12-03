/** Enhances eligible application selects with an accessible custom listbox. */
(function () {
  const selectSelector = '.app-shell select:not([multiple]):not([size])';
  const enhancedSelects = new WeakMap();
  let activeDropdown = null;
  let typeahead = '';
  let typeaheadTimer = 0;

  /** Returns selectable options while excluding disabled options and groups. */
  function getEnabledOptions(select) {
    return Array.from(select.options).filter(
      (option) => !option.disabled && !option.parentElement.disabled,
    );
  }

  /** Builds and wires the custom listbox corresponding to a native select. */
  function createDropdown(select) {
    if (enhancedSelects.has(select)) return;

    const menu = document.createElement('div');
    menu.className = 'beanstack-select-menu';
    menu.id = 'beanstack-select-menu-' + Math.random().toString(36).slice(2);
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;
    document.body.appendChild(menu);

    const dropdown = { select, menu, options: [], activeIndex: -1, closeTimer: 0 };
    enhancedSelects.set(select, dropdown);
    select.setAttribute('aria-haspopup', 'listbox');
    select.setAttribute('aria-controls', menu.id);
    select.setAttribute('aria-expanded', 'false');

    /** Mirrors the native select's options and selected state into the menu. */
    function renderOptions() {
      menu.replaceChildren();
      dropdown.options = [];
      Array.from(select.children).forEach((child) => {
        if (child instanceof HTMLOptGroupElement) {
          if (child.label) {
            const group = document.createElement('div');
            group.className = 'beanstack-select-group';
            group.textContent = child.label;
            menu.appendChild(group);
          }
          Array.from(child.children).forEach((option) => appendOption(option));
        } else if (child instanceof HTMLOptionElement) {
          appendOption(child);
        }
      });

      function appendOption(option) {
        const index = Array.prototype.indexOf.call(select.options, option);
        const item = document.createElement('div');
        item.className = 'beanstack-select-option';
        item.id = menu.id + '-option-' + index;
        item.setAttribute('role', 'option');
        item.dataset.optionIndex = String(index);
        item.textContent = option.label || option.textContent.trim();
        const disabled = option.disabled || Boolean(option.parentElement.disabled);
        item.setAttribute('aria-disabled', disabled ? 'true' : 'false');
        item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        if (option.selected) item.classList.add('is-selected');
        if (option.value === '' && !option.textContent.trim()) item.classList.add('is-empty');
        menu.appendChild(item);
        dropdown.options.push(item);
      }

      if (!dropdown.options.length) {
        const empty = document.createElement('div');
        empty.className = 'beanstack-select-option is-empty';
        empty.textContent = 'No options available';
        menu.appendChild(empty);
      }
    }

    /** Updates the active listbox option and optionally scrolls it into view. */
    function syncActiveOption(index, scrollIntoView) {
      const options = dropdown.options;
      if (!options.length) return;
      const enabled = options.filter((item) => item.getAttribute('aria-disabled') !== 'true');
      if (!enabled.length) return;

      const current = options[index];
      const next =
        current && current.getAttribute('aria-disabled') !== 'true' ? current : enabled[0];
      dropdown.activeIndex = options.indexOf(next);
      options.forEach((item) => item.classList.toggle('is-active', item === next));
      select.setAttribute('aria-activedescendant', next.id);
      if (scrollIntoView) next.scrollIntoView({ block: 'nearest' });
    }

    /** Positions the popup above or below its select within the viewport. */
    function positionMenu() {
      const rect = select.getBoundingClientRect();
      const viewportPadding = 12;
      const availableBelow = window.innerHeight - rect.bottom - viewportPadding;
      const availableAbove = rect.top - viewportPadding;
      const openAbove = availableBelow < 180 && availableAbove > availableBelow;
      const maxHeight = Math.max(100, Math.min(280, openAbove ? availableAbove : availableBelow));
      menu.style.maxHeight = maxHeight + 'px';
      menu.style.left =
        Math.max(
          viewportPadding,
          Math.min(rect.left, window.innerWidth - rect.width - viewportPadding),
        ) + 'px';
      menu.style.width = Math.min(rect.width, window.innerWidth - viewportPadding * 2) + 'px';
      menu.style.top =
        (openAbove
          ? Math.max(viewportPadding, rect.top - Math.min(menu.scrollHeight, maxHeight) - 5)
          : rect.bottom + 5) + 'px';
      menu.style.transformOrigin = openAbove ? 'bottom center' : 'top center';
    }

    /** Opens the listbox and focuses its currently selected option. */
    function openMenu() {
      if (select.disabled || activeDropdown === dropdown) return;
      if (activeDropdown) activeDropdown.closeMenu();
      window.clearTimeout(dropdown.closeTimer);
      renderOptions();
      menu.hidden = false;
      positionMenu();
      select.setAttribute('aria-expanded', 'true');
      activeDropdown = dropdown;
      window.requestAnimationFrame(() => menu.classList.add('is-open'));
      const selectedIndex = Array.from(select.options).findIndex((option) => option.selected);
      syncActiveOption(selectedIndex, true);
    }

    /** Closes the listbox and clears its active descendant reference. */
    function closeMenu() {
      if (activeDropdown !== dropdown) return;
      menu.classList.remove('is-open');
      select.setAttribute('aria-expanded', 'false');
      select.removeAttribute('aria-activedescendant');
      activeDropdown = null;
      dropdown.closeTimer = window.setTimeout(() => {
        if (activeDropdown !== dropdown) menu.hidden = true;
      }, 170);
    }

    /** Selects an enabled option and dispatches native input/change events. */
    function chooseOption(index) {
      const option = select.options[index];
      if (!option || option.disabled || option.parentElement.disabled) return;
      const changed = select.selectedIndex !== index;
      select.selectedIndex = index;
      if (changed) {
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      closeMenu();
      select.focus();
    }

    dropdown.closeMenu = closeMenu;
    dropdown.positionMenu = positionMenu;

    select.addEventListener('mousedown', (event) => {
      if (event.button !== 0 || select.disabled) return;
      event.preventDefault();
      select.focus();
    });
    select.addEventListener('click', (event) => {
      if (select.disabled) return;
      event.preventDefault();
      if (activeDropdown === dropdown) closeMenu();
      else openMenu();
    });
    select.addEventListener('change', () => {
      if (activeDropdown === dropdown) {
        renderOptions();
        syncActiveOption(select.selectedIndex, false);
      }
    });
    select.addEventListener('keydown', (event) => {
      const enabledOptions = getEnabledOptions(select);
      if (event.key === 'Tab') {
        closeMenu();
        return;
      }
      if (event.key === 'Escape') {
        if (activeDropdown === dropdown) {
          event.preventDefault();
          closeMenu();
        }
        return;
      }
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (activeDropdown !== dropdown) openMenu();
        const direction = event.key === 'ArrowDown' ? 1 : -1;
        const current = dropdown.options[dropdown.activeIndex];
        const currentIndex = current
          ? enabledOptions.findIndex(
              (option) => option.index === Number(current.dataset.optionIndex),
            )
          : -1;
        const nextIndex =
          currentIndex < 0
            ? direction > 0
              ? 0
              : enabledOptions.length - 1
            : (currentIndex + direction + enabledOptions.length) % enabledOptions.length;
        const optionIndex = enabledOptions[nextIndex] ? enabledOptions[nextIndex].index : -1;
        syncActiveOption(optionIndex, true);
        return;
      }
      if (event.key === 'Home' || event.key === 'End') {
        if (activeDropdown !== dropdown) return;
        event.preventDefault();
        const option =
          event.key === 'Home' ? enabledOptions[0] : enabledOptions[enabledOptions.length - 1];
        if (option) syncActiveOption(option.index, true);
        return;
      }
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (activeDropdown === dropdown)
          chooseOption(Number(dropdown.options[dropdown.activeIndex]?.dataset.optionIndex));
        else openMenu();
        return;
      }
      if (event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
        typeahead += event.key.toLocaleLowerCase();
        window.clearTimeout(typeaheadTimer);
        typeaheadTimer = window.setTimeout(() => {
          typeahead = '';
        }, 650);
        const match = enabledOptions.find((option) =>
          (option.label || option.textContent).trim().toLocaleLowerCase().startsWith(typeahead),
        );
        if (match) {
          event.preventDefault();
          if (activeDropdown !== dropdown) openMenu();
          syncActiveOption(match.index, true);
        }
      }
    });

    menu.addEventListener('pointermove', (event) => {
      const item = event.target.closest('.beanstack-select-option[data-option-index]');
      if (!item || item.getAttribute('aria-disabled') === 'true') return;
      syncActiveOption(Number(item.dataset.optionIndex), false);
    });
    menu.addEventListener('click', (event) => {
      const item = event.target.closest('.beanstack-select-option[data-option-index]');
      if (item) chooseOption(Number(item.dataset.optionIndex));
    });
    menu.addEventListener('scroll', () => positionMenu(), { passive: true });

    const optionObserver = new MutationObserver(() => {
      if (activeDropdown === dropdown) renderOptions();
    });
    optionObserver.observe(select, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['disabled', 'label', 'selected', 'value'],
      characterData: true,
    });
  }

  document.addEventListener('pointerdown', (event) => {
    if (!activeDropdown) return;
    const target = event.target;
    if (target === activeDropdown.select || activeDropdown.menu.contains(target)) return;
    activeDropdown.closeMenu();
  });
  document.addEventListener(
    'scroll',
    () => {
      if (activeDropdown) activeDropdown.positionMenu();
    },
    true,
  );
  window.addEventListener('resize', () => {
    if (activeDropdown) activeDropdown.positionMenu();
  });

  /** Enhances eligible selects within a root node, including the root itself. */
  function enhanceSelects(root) {
    if (root instanceof HTMLSelectElement && root.matches(selectSelector)) createDropdown(root);
    if (root.querySelectorAll) root.querySelectorAll(selectSelector).forEach(createDropdown);
  }

  /** Enhances existing selects and observes later DOM additions. */
  function start() {
    enhanceSelects(document);
    new MutationObserver((mutations) => {
      mutations.forEach((mutation) =>
        mutation.addedNodes.forEach((node) => {
          if (node instanceof Element) enhanceSelects(node);
        }),
      );
    }).observe(document.body, { childList: true, subtree: true });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
