// Adds reporting-period presets and chart fallbacks for report and dashboard pages.
(function () {
  var form = document.querySelector('.report-period-toolbar');
  var periodSelect = document.getElementById('reportPeriod');
  if (form && periodSelect) {
    var labels = {
      today: 'Today',
      last7: 'Last 7 days',
      last30: 'Last 30 days',
      month: 'This month',
      custom: 'Custom range',
    };
    var tabs = document.createElement('div');
    tabs.className = 'report-period-tabs beanstack-date-range-presets';
    tabs.setAttribute('role', 'group');
    tabs.setAttribute('aria-label', 'Reporting period');
    Object.keys(labels).forEach(function (value) {
      var button = document.createElement('button');
      button.type = 'button';
      button.textContent = labels[value];
      button.setAttribute('aria-pressed', periodSelect.value === value ? 'true' : 'false');
      if (value === 'custom') {
        button.dataset.rangePreset = value;
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-controls', 'reportCustomRangeModal');
      }
      button.addEventListener('click', function () {
        periodSelect.value = value;
        periodSelect.dispatchEvent(new Event('change', { bubbles: true }));
        tabs.querySelectorAll('button').forEach(function (tab) {
          tab.setAttribute('aria-pressed', tab.textContent === labels[value] ? 'true' : 'false');
        });
        if (value === 'custom') {
          var start = document.getElementById('reportStartDate');
          if (start) start.focus();
        } else if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      });
      tabs.appendChild(button);
    });
    var periodLabel = form.querySelector('label[for="reportPeriod"]');
    if (periodLabel) form.insertBefore(tabs, periodLabel);
  }

  /** Waits for report data and charts, then fills in unit-aware chart behavior. */
  function initializeUnitCharts(attempt) {
    var data = window.beanStackData;
    var chartLibrary = window.Chart;
    if (!data) {
      if (attempt < 30)
        window.setTimeout(function () {
          initializeUnitCharts(attempt + 1);
        }, 100);
      return;
    }
    if (data.isReportPage) {
      var reportStockCanvas = document.getElementById('stockChart');
      var reportCategoryCanvas = document.getElementById('categoryChart');
      var reportStockUnit = document.getElementById('reportStockUnit');
      if (!chartLibrary && reportStockUnit) {
        var reportStockFallback = document.querySelector('[data-chart-fallback="stock"]');
        /** Draws the selected report unit's stock series when Chart.js is unavailable. */
        function renderReportStockFallback() {
          if (!reportStockFallback) return;
          var unit = reportStockUnit.value;
          reportStockFallback.replaceChildren();
          if (unit === 'all') {
            var notice = document.createElement('p');
            notice.className = 'muted';
            notice.textContent =
              'Select a unit to view comparable quantities. Different units are never combined.';
            reportStockFallback.appendChild(notice);
            return;
          }
          var series = data.reportStockByUnit[unit];
          if (!series) {
            var empty = document.createElement('p');
            empty.className = 'muted';
            empty.textContent = 'No stock movement recorded for ' + unit + ' in this date range.';
            reportStockFallback.appendChild(empty);
            return;
          }
          var legend = document.createElement('div');
          legend.className = 'report-fallback-legend';
          [
            ['chart-fallback-in', 'Stock In'],
            ['chart-fallback-out', 'Stock Out'],
            ['chart-fallback-waste', 'Waste'],
          ].forEach(function (entry) {
            var item = document.createElement('span');
            item.className = entry[0];
            item.textContent = entry[1];
            legend.appendChild(item);
          });
          reportStockFallback.appendChild(legend);
          var values = (series.stockIn || []).concat(series.stockOut || [], series.waste || []);
          var maximum = Math.max.apply(null, values.concat([1]));
          (series.labels || []).forEach(function (label, index) {
            var row = document.createElement('div');
            row.className = 'chart-fallback-row';
            var date = document.createElement('span');
            date.textContent = label;
            var track = document.createElement('div');
            track.className = 'chart-fallback-track';
            [
              ['chart-fallback-in', series.stockIn],
              ['chart-fallback-out', series.stockOut],
              ['chart-fallback-waste', series.waste],
            ].forEach(function (entry) {
              var bar = document.createElement('span');
              bar.className = 'chart-fallback-bar ' + entry[0];
              bar.style.width =
                Math.max(
                  1,
                  Math.round((Number((entry[1] && entry[1][index]) || 0) / maximum) * 100),
                ) + '%';
              track.appendChild(bar);
            });
            var summary = document.createElement('span');
            summary.className = 'chart-fallback-values';
            summary.textContent =
              [
                Number((series.stockIn && series.stockIn[index]) || 0),
                Number((series.stockOut && series.stockOut[index]) || 0),
                Number((series.waste && series.waste[index]) || 0),
              ]
                .map(function (value) {
                  return value.toLocaleString();
                })
                .join(' / ') +
              ' ' +
              unit;
            row.append(date, track, summary);
            reportStockFallback.appendChild(row);
          });
        }
        if (!reportStockUnit.dataset.fallbackBound) {
          reportStockUnit.dataset.fallbackBound = 'true';
          reportStockUnit.addEventListener('change', renderReportStockFallback);
        }
        renderReportStockFallback();
      }
      if (
        !chartLibrary ||
        !chartLibrary.getChart(reportStockCanvas) ||
        !chartLibrary.getChart(reportCategoryCanvas)
      ) {
        if (attempt < 30)
          window.setTimeout(function () {
            initializeUnitCharts(attempt + 1);
          }, 100);
      }
      return;
    }
    var unitEntries = Object.keys(data.reportStockByUnit || {}).filter(function (unit) {
      return unit !== 'all';
    });
    if (!chartLibrary) {
      var stockFallback = document.querySelector('[data-chart-fallback="stock"]');
      if (stockFallback && unitEntries.length) {
        stockFallback.replaceChildren();
        unitEntries.forEach(function (unit) {
          var series = data.reportStockByUnit[unit] || {};
          var labels = series.labels || data.labels || [];
          var maxValue = Math.max.apply(
            null,
            (series.stockIn || []).concat(series.stockOut || [], [1]),
          );
          var heading = document.createElement('div');
          heading.textContent = 'Stock In / Stock Out · ' + unit;
          heading.style.cssText = 'font-weight:600;margin:10px 0';
          stockFallback.appendChild(heading);
          labels.forEach(function (label, index) {
            var row = document.createElement('div');
            row.className = 'chart-fallback-row';
            var date = document.createElement('span');
            date.textContent = label;
            var track = document.createElement('div');
            track.className = 'chart-fallback-track';
            [
              ['chart-fallback-in', series.stockIn && series.stockIn[index]],
              ['chart-fallback-out', series.stockOut && series.stockOut[index]],
            ].forEach(function (item) {
              var bar = document.createElement('span');
              bar.className = 'chart-fallback-bar ' + item[0];
              bar.style.width =
                Math.max(1, Math.round((Number(item[1] || 0) / maxValue) * 100)) + '%';
              track.appendChild(bar);
            });
            var values = document.createElement('span');
            values.className = 'chart-fallback-values';
            values.textContent =
              Number((series.stockIn && series.stockIn[index]) || 0).toLocaleString() +
              ' / ' +
              Number((series.stockOut && series.stockOut[index]) || 0).toLocaleString();
            row.append(date, track, values);
            stockFallback.appendChild(row);
          });
        });
      }
      var categoryFallback = document.querySelector('[data-chart-fallback="category"]');
      var categoryMap = data.reportCategoryByUnit || {};
      if (categoryFallback && Object.keys(categoryMap).length) {
        categoryFallback.replaceChildren();
        Object.keys(categoryMap).forEach(function (unit) {
          var rows = categoryMap[unit] || [];
          var maximum = Math.max.apply(
            null,
            rows
              .map(function (row) {
                return Number(row.quantity || 0);
              })
              .concat([1]),
          );
          var heading = document.createElement('div');
          heading.textContent = 'Stock by category · ' + unit;
          heading.style.cssText = 'font-weight:600;margin:10px 0';
          categoryFallback.appendChild(heading);
          rows.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'chart-fallback-row';
            var category = document.createElement('span');
            category.textContent = item.category;
            var track = document.createElement('div');
            track.className = 'chart-fallback-track';
            var bar = document.createElement('span');
            bar.className = 'chart-fallback-bar chart-fallback-category';
            bar.style.width =
              Math.max(1, Math.round((Number(item.quantity || 0) / maximum) * 100)) + '%';
            track.appendChild(bar);
            var value = document.createElement('span');
            value.className = 'chart-fallback-values';
            value.textContent = Number(item.quantity || 0).toLocaleString() + ' ' + unit;
            row.append(category, track, value);
            categoryFallback.appendChild(row);
          });
        });
      }
      if (attempt < 30)
        window.setTimeout(function () {
          initializeUnitCharts(attempt + 1);
        }, 100);
      return;
    }
    var stockCanvas = document.getElementById('stockChart');
    var categoryCanvas = document.getElementById('categoryChart');
    if (
      ((stockCanvas && !chartLibrary.getChart(stockCanvas)) ||
        (categoryCanvas && !chartLibrary.getChart(categoryCanvas))) &&
      attempt < 30
    ) {
      window.setTimeout(function () {
        initializeUnitCharts(attempt + 1);
      }, 100);
      return;
    }
    var stockChart = stockCanvas && chartLibrary.getChart(stockCanvas);
    if (stockChart && unitEntries.length) {
      var inColors = [
        '#38845b',
        '#6f4e37',
        '#4f74a8',
        '#8a6e9b',
        '#6f8ca8',
        '#a88e69',
        '#7c9f91',
        '#b8849f',
      ];
      var outColors = [
        '#c84f43',
        '#c08a5b',
        '#d38c5d',
        '#c97d62',
        '#b86457',
        '#7c9f91',
        '#b8849f',
        '#6f8ca8',
      ];
      var movementData = data.reportStockByUnit;
      stockChart.data.labels =
        (movementData[unitEntries[0]] && movementData[unitEntries[0]].labels) || data.labels || [];
      stockChart.data.datasets = unitEntries.reduce(function (datasets, unit, index) {
        var series = movementData[unit] || {};
        var inColor = inColors[index % inColors.length];
        var outColor = outColors[index % outColors.length];
        datasets.push(
          {
            label: 'Stock In (' + unit + ')',
            data: series.stockIn || [],
            backgroundColor: inColor,
            hoverBackgroundColor: inColor,
            borderColor: inColor,
            borderWidth: 1,
            borderRadius: 6,
            borderSkipped: false,
            maxBarThickness: 24,
          },
          {
            label: 'Stock Out / Waste (' + unit + ')',
            data: series.stockOut || [],
            backgroundColor: outColor,
            hoverBackgroundColor: outColor,
            borderColor: outColor,
            borderWidth: 1,
            borderRadius: 6,
            borderSkipped: false,
            maxBarThickness: 24,
          },
        );
        return datasets;
      }, []);
      stockChart.options.interaction = { mode: 'index', intersect: false };
      stockChart.options.plugins.tooltip.mode = 'index';
      stockChart.options.plugins.tooltip.intersect = false;
      stockChart.options.scales.y.title = { display: true, text: 'Separate quantities by unit' };
      stockChart.update();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener(
      'DOMContentLoaded',
      function () {
        window.setTimeout(function () {
          initializeUnitCharts(0);
        }, 0);
      },
      { once: true },
    );
  } else {
    window.setTimeout(function () {
      initializeUnitCharts(0);
    }, 0);
  }
})();
