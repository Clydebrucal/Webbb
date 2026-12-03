/** Shared application behavior for themes, dialogs, dashboard refresh, and forms. */
(function () {
  /** Applies chart text and grid colors to match the active page theme. */
  function syncChartTheme(theme) {
    if (!window.Chart) return;
    var dark = theme === 'dark';
    var textColor = dark ? '#d7cabe' : '#665b52';
    var gridColor = dark ? 'rgba(226,211,195,.16)' : 'rgba(105,82,62,.09)';
    window.Chart.defaults.color = textColor;
    window.Chart.defaults.borderColor = gridColor;
    var charts = window.Chart.instances || {};
    Object.keys(charts).forEach(function (key) {
      var chart = charts[key];
      chart.options.color = textColor;
      Object.keys(chart.options.scales || {}).forEach(function (axis) {
        var scale = chart.options.scales[axis];
        if (scale.ticks) scale.ticks.color = textColor;
        if (scale.title) scale.title.color = textColor;
        if (scale.grid) scale.grid.color = gridColor;
        if (scale.border) scale.border.color = gridColor;
      });
      chart.update('none');
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;
    function setTheme(theme, persist) {
      var nextTheme = theme === 'dark' ? 'dark' : 'light';
      document.documentElement.dataset.theme = nextTheme;
      var nextLabel = nextTheme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
      toggle.setAttribute('aria-label', nextLabel);
      toggle.setAttribute('aria-pressed', nextTheme === 'dark' ? 'true' : 'false');
      toggle.title = nextLabel;
      toggle.innerHTML =
        '<i data-lucide="' + (nextTheme === 'dark' ? 'sun' : 'moon') + '" aria-hidden="true"></i>';
      if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.8 } });
      if (persist) {
        try {
          window.localStorage.setItem('beanstack-theme', nextTheme);
        } catch (error) {
          console.warn('Theme preference could not be saved.', error);
        }
      }
      syncChartTheme(nextTheme);
    }
    setTheme(document.documentElement.dataset.theme, false);
    toggle.addEventListener('click', function () {
      setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark', true);
    });
  });
})();

// Shared accessible modal helpers coordinate scroll locking and focus restoration.
window.beanStackDialog = (function () {
  const closeDelay = 180;
  const openSelector =
    '.modal-backdrop.open, .logout-confirm-backdrop.open, .account-page-modal.open, .transaction-success-backdrop.open, .auth-feedback-backdrop.open, .modal-backdrop.is-closing, .logout-confirm-backdrop.is-closing, .account-page-modal.is-closing, .transaction-success-backdrop.is-closing, .auth-feedback-backdrop.is-closing';

  /** Keeps page scrolling disabled while any managed dialog is visible. */
  function syncScrollLock() {
    document.documentElement.classList.toggle(
      'beanstack-modal-open',
      Boolean(document.querySelector(openSelector)),
    );
  }

  /** Opens a modal and remembers its previous focus target. */
  function open(modal) {
    if (!modal) return;
    window.clearTimeout(modal.beanStackCloseTimer);
    if (!modal.classList.contains('open')) modal.beanStackReturnFocus = document.activeElement;
    modal.classList.remove('is-closing');
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('beanstack-modal-open');
    window.requestAnimationFrame(() => {
      modal.classList.add('open');
      syncScrollLock();
    });
  }

  /** Closes a modal, restores focus, and runs an optional completion callback. */
  function close(modal, afterClose) {
    if (!modal) return;
    modal.classList.remove('open');
    modal.classList.add('is-closing');
    modal.setAttribute('aria-hidden', 'true');
    syncScrollLock();
    window.clearTimeout(modal.beanStackCloseTimer);
    modal.beanStackCloseTimer = window.setTimeout(() => {
      if (!modal.classList.contains('open')) {
        modal.classList.remove('is-closing');
        modal.style.display = 'none';
        syncScrollLock();
        if (modal.beanStackReturnFocus && modal.beanStackReturnFocus.focus)
          modal.beanStackReturnFocus.focus();
        modal.beanStackReturnFocus = null;
        if (typeof afterClose === 'function') afterClose();
      }
    }, closeDelay);
  }

  return { open, close, syncScrollLock };
})();

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    document
      .querySelectorAll(
        '.modal-backdrop.open:not([data-modal-managed]), .transaction-success-backdrop.open, .auth-feedback-backdrop.open',
      )
      .forEach((modal) => window.beanStackDialog.close(modal));
  }
});

document.addEventListener('DOMContentLoaded', () => {
  window.beanStackDialog.syncScrollLock();
  if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.8 } });
  const dashboardMetrics = document.querySelector('[data-dashboard-endpoint]');
  if (dashboardMetrics) {
    const refreshButton = document.querySelector('[data-dashboard-refresh]');
    const status = document.querySelector('[data-dashboard-status]');
    const metricNames = ['totalProducts', 'inStock', 'lowStock', 'outOfStock', 'todayTransactions'];
    let requestInProgress = false;

    /** Fetches and renders fresh dashboard metrics without overlapping requests. */
    async function refreshDashboardMetrics() {
      if (requestInProgress) return;
      requestInProgress = true;
      dashboardMetrics.setAttribute('aria-busy', 'true');
      if (refreshButton) refreshButton.disabled = true;
      if (status) {
        status.dataset.state = 'loading';
        status.textContent = 'Refreshing inventory metrics…';
      }

      try {
        const response = await fetch(dashboardMetrics.dataset.dashboardEndpoint, {
          credentials: 'same-origin',
          cache: 'no-store',
          headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Dashboard metrics request failed.');
        const data = await response.json();
        const validMetrics =
          metricNames.every((name) => Number.isSafeInteger(data[name]) && data[name] >= 0) &&
          Number.isFinite(data.totalStockValue) &&
          data.totalStockValue >= 0;
        if (!validMetrics) throw new Error('Dashboard metrics response was invalid.');

        metricNames.forEach((name) => {
          const value = document.querySelector('[data-dashboard-metric="' + name + '"]');
          if (value) value.textContent = data[name].toLocaleString();
        });
        const stockValue = document.querySelector('[data-dashboard-metric="totalStockValue"]');
        if (stockValue) {
          stockValue.textContent =
            '₱' +
            data.totalStockValue.toLocaleString('en-PH', {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
            });
        }
        if (status) {
          const refreshedAt = new Date(data.refreshedAt);
          const timestamp = Number.isNaN(refreshedAt.getTime())
            ? ''
            : ' · ' + refreshedAt.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
          status.dataset.state = data.totalProducts === 0 ? 'empty' : 'success';
          status.textContent =
            data.totalProducts === 0
              ? 'No products are recorded yet' + timestamp + '.'
              : 'Inventory metrics updated' + timestamp + '.';
        }
      } catch {
        if (status) {
          status.dataset.state = 'error';
          status.textContent = 'Live refresh unavailable. Showing the server-loaded totals.';
        }
      } finally {
        dashboardMetrics.setAttribute('aria-busy', 'false');
        if (refreshButton) refreshButton.disabled = false;
        requestInProgress = false;
      }
    }

    if (refreshButton) refreshButton.addEventListener('click', refreshDashboardMetrics);
    refreshDashboardMetrics();
  }

  const activityList = document.querySelector('[data-dashboard-activity-list]');
  if (activityList) {
    const filterButtons = Array.from(document.querySelectorAll('[data-activity-filter]'));
    const activityRows = Array.from(activityList.querySelectorAll('[data-activity-direction]'));
    const emptyState = document.querySelector('[data-dashboard-activity-empty]');
    const displayLimit = 5;

    /** Filters dashboard activity rows by direction or staff role. */
    function applyActivityFilter(filter, animate) {
      filterButtons.forEach((button) => {
        const active = button.dataset.activityFilter === filter;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
      });

      const update = () => {
        let matchingRows = 0;
        activityRows.forEach((row) => {
          const matches =
            filter === 'all' ||
            row.dataset.activityDirection === filter ||
            row.dataset.activityRole === filter;
          const visible = matches && matchingRows < displayLimit;
          if (matches) matchingRows += 1;
          row.hidden = !visible;
        });
        if (emptyState) emptyState.hidden = matchingRows > 0;
      };
      if (window.beanStackFilterMotion) {
        window.beanStackFilterMotion.run(activityList, activityRows, update, !!animate);
      } else update();
    }

    filterButtons.forEach((button) =>
      button.addEventListener('click', () => {
        applyActivityFilter(button.dataset.activityFilter, true);
      }),
    );
    applyActivityFilter('all');
  }

  document
    .querySelectorAll('[data-dismiss]')
    .forEach((btn) => btn.addEventListener('click', () => btn.parentElement.remove()));

  document.querySelectorAll('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const modal = document.getElementById(btn.dataset.modalOpen);
      if (!modal) return;
      window.beanStackDialog.open(modal);
      if (btn.dataset.stockin) {
        const select = document.getElementById('alertProduct');
        if (select) select.value = btn.dataset.stockin;
      }
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach((btn) =>
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal-backdrop');
      if (modal) window.beanStackDialog.close(modal);
    }),
  );
  document.querySelectorAll('.modal-backdrop:not([data-modal-managed])').forEach((modal) =>
    modal.addEventListener('click', (event) => {
      if (event.target === modal) window.beanStackDialog.close(modal);
    }),
  );

  const search = document.getElementById('tableSearch');
  const table = document.getElementById('dataTable');
  if (search && table)
    search.addEventListener('input', () => {
      const query = search.value.toLowerCase();
      table
        .querySelectorAll('tbody tr')
        .forEach((row) => (row.hidden = !row.innerText.toLowerCase().includes(query)));
    });

  document.querySelectorAll('form').forEach((form) => {
    if (form.method.toLowerCase() !== 'post') return;
    form.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
      }
      form.dataset.submitting = 'true';
      form.setAttribute('aria-busy', 'true');
      form
        .querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
        .forEach((button) => {
          button.disabled = true;
        });
    });
  });
});
