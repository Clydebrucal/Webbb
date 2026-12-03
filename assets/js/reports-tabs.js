/** Handles report tabs, filters, table exports, and transaction detail dialogs. */
(function () {
  var tabs = Array.from(document.querySelectorAll('[data-report-tab]'));
  var panels = tabs
    .map(function (tab) {
      return document.getElementById(tab.dataset.reportTab);
    })
    .filter(Boolean);

  /** Selects a report panel and keeps its tab and chart state in sync. */
  function activateTab(panelId, focusTab, animate) {
    var update = function () {
      tabs.forEach(function (tab) {
        var selected = tab.dataset.reportTab === panelId;
        tab.setAttribute('aria-selected', selected ? 'true' : 'false');
        tab.tabIndex = selected ? 0 : -1;
        var panel = document.getElementById(tab.dataset.reportTab);
        if (panel) panel.hidden = !selected;
        if (selected && focusTab) tab.focus();
      });
    };
    if (window.beanStackFilterMotion && panels.length) {
      window.beanStackFilterMotion.run(panels[0].parentElement, panels, update, !!animate);
    } else update();
    if (window.Chart)
      window.requestAnimationFrame(function () {
        var panel = document.getElementById(panelId);
        if (panel)
          panel.querySelectorAll('canvas').forEach(function (canvas) {
            var chart = Chart.getChart(canvas);
            if (chart) chart.resize();
          });
      });
  }

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () {
      activateTab(tab.dataset.reportTab, false, true);
    });
    tab.addEventListener('keydown', function (event) {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
      event.preventDefault();
      var next =
        event.key === 'Home'
          ? 0
          : event.key === 'End'
            ? tabs.length - 1
            : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
      activateTab(tabs[next].dataset.reportTab, true, true);
    });
  });
  if (tabs.length) activateTab('reportOverview', false, false);

  var periodSelect = document.getElementById('reportPeriod');
  var startDate = document.getElementById('reportStartDate');
  var endDate = document.getElementById('reportEndDate');
  /** Enables date inputs only when the custom reporting period is selected. */
  function syncCustomDates() {
    var custom = periodSelect && periodSelect.value === 'custom';
    [startDate, endDate].forEach(function (input) {
      if (!input) return;
      input.disabled = !custom;
    });
  }
  if (periodSelect) {
    periodSelect.addEventListener('change', syncCustomDates);
    syncCustomDates();
  }

  /** Returns data rows while excluding each table's empty-state row. */
  function rowsFor(table) {
    return table
      ? Array.from(table.querySelectorAll('tbody tr')).filter(function (row) {
          return !row.id || !/NoResults$/.test(row.id);
        })
      : [];
  }
  /** Applies a table's configured search, sort, paging, and empty-state behavior. */
  function bindTableFilter(config) {
    var table = document.getElementById(config.table);
    if (!table) return;
    var rows = rowsFor(table);
    var noResults = document.getElementById(config.empty);
    var count = document.getElementById(config.count);
    var more = document.getElementById(config.more);
    var shown = config.limit || rows.length;
    rows.forEach(function (row, index) {
      row.dataset.reportOriginalIndex = String(index);
    });

    function update(animate) {
      var apply = function () {
        var matches = rows.filter(config.matches);
        if (config.sort) matches.sort(config.sort);
        rows.forEach(function (row) {
          row.hidden = true;
          row.dataset.reportMatches = 'false';
        });
        matches.slice(0, shown).forEach(function (row) {
          row.hidden = false;
          row.dataset.reportMatches = 'true';
        });
        matches.forEach(function (row) {
          row.dataset.reportMatches = 'true';
        });
        if (config.sort)
          matches.forEach(function (row) {
            table.tBodies[0].appendChild(row);
          });
        if (noResults) noResults.hidden = matches.length > 0;
        if (count)
          count.textContent = matches.length + (matches.length === 1 ? ' record' : ' records');
        if (more) {
          more.hidden = matches.length <= shown;
          more.textContent =
            'Load more (' + Math.min(shown, matches.length) + ' of ' + matches.length + ')';
        }
      };
      if (window.beanStackFilterMotion) {
        window.beanStackFilterMotion.run(
          table.closest('.report-data-panel') || table.parentElement,
          rows,
          apply,
          !!animate,
        );
      } else apply();
    }
    config.inputs.forEach(function (input) {
      if (input)
        input.addEventListener(input.tagName === 'SELECT' ? 'change' : 'input', function () {
          shown = config.limit || rows.length;
          update(input.tagName === 'SELECT');
        });
    });
    if (more)
      more.addEventListener('click', function () {
        shown += config.limit || rows.length;
        update(true);
      });
    update();
    return { rows: rows, update: update };
  }

  var valuationSearch = document.getElementById('valuationSearch');
  var valuationCategory = document.getElementById('valuationCategoryFilter');
  var valuationSort = document.getElementById('valuationSort');
  bindTableFilter({
    table: 'valuationTable',
    empty: 'valuationNoResults',
    inputs: [valuationSearch, valuationCategory, valuationSort],
    matches: function (row) {
      var query = (valuationSearch.value || '').trim().toLocaleLowerCase();
      return row.dataset.reportName.indexOf(query) !== -1 ||
        row.textContent.toLocaleLowerCase().includes(query)
        ? valuationCategory.value === 'all' ||
            row.dataset.reportCategory === valuationCategory.value
        : false;
    },
    sort: function (a, b) {
      var mode = valuationSort.value;
      var cmp =
        mode === 'value-desc' || mode === 'value-asc'
          ? Number(a.dataset.reportValue) - Number(b.dataset.reportValue)
          : mode === 'category-asc'
            ? a.dataset.reportCategory.localeCompare(b.dataset.reportCategory)
            : a.dataset.reportName.localeCompare(b.dataset.reportName);
      if (mode === 'value-desc') cmp *= -1;
      return cmp || Number(a.dataset.reportOriginalIndex) - Number(b.dataset.reportOriginalIndex);
    },
  });

  var transactionSearch = document.getElementById('transactionSearch');
  var transactionType = document.getElementById('transactionTypeFilter');
  var transactionIngredient = document.getElementById('transactionIngredientFilter');
  var transactionStaff = document.getElementById('transactionStaffFilter');
  var transactionTable = bindTableFilter({
    table: 'transactionsTable',
    empty: 'transactionNoResults',
    count: 'transactionResultCount',
    more: 'transactionMore',
    limit: 25,
    inputs: [transactionSearch, transactionType, transactionIngredient, transactionStaff],
    matches: function (row) {
      return (
        (!transactionSearch.value.trim() ||
          row.dataset.transactionSearch.indexOf(
            transactionSearch.value.trim().toLocaleLowerCase(),
          ) !== -1) &&
        (transactionType.value === 'all' ||
          row.dataset.transactionType === transactionType.value) &&
        (transactionIngredient.value === 'all' ||
          row.dataset.transactionIngredient === transactionIngredient.value) &&
        (transactionStaff.value === 'all' ||
          row.dataset.transactionStaff === transactionStaff.value)
      );
    },
  });

  var movementSearch = document.getElementById('movementSearch');
  var movementType = document.getElementById('movementTypeFilter');
  bindTableFilter({
    table: 'movementTable',
    empty: 'movementNoResults',
    count: 'movementResultCount',
    more: 'movementMore',
    limit: 25,
    inputs: [movementSearch, movementType],
    matches: function (row) {
      return (
        (!movementSearch.value.trim() ||
          row.dataset.transactionSearch.indexOf(movementSearch.value.trim().toLocaleLowerCase()) !==
            -1) &&
        (movementType.value === 'all' || row.dataset.transactionType === movementType.value)
      );
    },
  });

  var lowSearch = document.getElementById('lowStockSearch');
  var lowCategory = document.getElementById('lowStockCategory');
  var lowStatus = document.getElementById('lowStockStatus');
  var lowSort = document.getElementById('lowStockSort');
  bindTableFilter({
    table: 'lowStockTable',
    empty: 'lowStockNoResults',
    count: 'lowStockResultCount',
    inputs: [lowSearch, lowCategory, lowStatus, lowSort],
    matches: function (row) {
      var query = lowSearch.value.trim().toLocaleLowerCase();
      return (
        (!query ||
          row.dataset.lowName.indexOf(query) !== -1 ||
          row.textContent.toLocaleLowerCase().includes(query)) &&
        (lowCategory.value === 'all' || row.dataset.lowCategory === lowCategory.value) &&
        (lowStatus.value === 'all' || row.dataset.lowStatus === lowStatus.value)
      );
    },
    sort: function (a, b) {
      var mode = lowSort.value;
      var cmp =
        mode === 'stock-asc'
          ? Number(a.dataset.lowCurrent) - Number(b.dataset.lowCurrent)
          : mode === 'category-asc'
            ? a.dataset.lowCategory.localeCompare(b.dataset.lowCategory)
            : a.dataset.lowName.localeCompare(b.dataset.lowName);
      return cmp || a.dataset.lowName.localeCompare(b.dataset.lowName);
    },
  });

  document.querySelectorAll('[data-export-table]').forEach(function (button) {
    button.addEventListener('click', function () {
      var table = document.getElementById(button.dataset.exportTable);
      if (!table) return;
      var csv = Array.from(table.querySelectorAll('thead tr, tbody tr'))
        .filter(function (row) {
          return (
            row.parentElement.tagName === 'THEAD' ||
            (!row.id && row.dataset.reportMatches !== 'false')
          );
        })
        .map(function (row) {
          return Array.from(row.querySelectorAll('th,td'))
            .map(function (cell) {
              return '"' + cell.innerText.trim().replace(/"/g, '""') + '"';
            })
            .join(',');
        })
        .join('\r\n');
      var link = document.createElement('a');
      link.href = URL.createObjectURL(
        new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }),
      );
      link.download = button.dataset.exportTable.replace(/Table$/, '').toLowerCase() + '.csv';
      link.click();
      window.setTimeout(function () {
        URL.revokeObjectURL(link.href);
      }, 1000);
    });
  });

  var modal = document.getElementById('reportTransactionModal');
  if (modal) {
    modal.querySelectorAll('[data-close-report-detail]').forEach(function (button) {
      button.addEventListener('click', function () {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      });
    });
    modal.addEventListener('click', function (event) {
      if (event.target === modal) {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && modal.classList.contains('open')) {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      }
    });
  }
})();
