/** Builds the sales dashboard charts, product ranking, and transaction controls. */
(function () {
  var dataElement = document.getElementById('salesDashboardData');
  if (!dataElement) return;

  var dashboardData;
  try {
    dashboardData = JSON.parse(dataElement.textContent || '{}');
  } catch (error) {
    console.error('Sales dashboard data could not be read.', error);
    return;
  }

  var colors = [
    '#74523a',
    '#b78c63',
    '#c9ad8f',
    '#8a9b79',
    '#9c746c',
    '#d2bd8c',
    '#607a79',
    '#a8a095',
  ];
  var money = new Intl.NumberFormat('en-PH', {
    style: 'currency',
    currency: 'PHP',
    minimumFractionDigits: 2,
  });
  var trendCanvas = document.getElementById('salesTrendChart');
  var categoryCanvas = document.getElementById('salesCategoryChart');
  var trendSummary = document.getElementById('salesTrendSummary');
  var trendDataPoints = document.getElementById('salesTrendDataPoints');
  var periodControl = document.getElementById('salesTrendPeriod');
  var periodFilter = document.getElementById('salesPeriodFilterValue');
  var trendChart = null;
  var categoryChart = null;
  Array.prototype.forEach.call(
    document.querySelectorAll('[data-range-preset="today"]'),
    function (button) {
      button.addEventListener('click', function () {
        if (periodFilter) periodFilter.value = 'daily';
        if (periodControl) periodControl.value = 'daily';
      });
    },
  );

  /** Groups daily or hourly sales data into the selected reporting periods. */
  function trendBuckets(period) {
    if (period === 'daily' && dashboardData.dateFrom === dashboardData.dateTo) {
      var hourlyBuckets = new Map();
      (dashboardData.hourlyTrend || []).forEach(function (point) {
        var hour = Number(point.hour);
        if (!Number.isInteger(hour) || hour < 0 || hour > 23) return;
        hourlyBuckets.set(hour, {
          sales: Number(point.sales) || 0,
          orders: Number(point.orders) || 0,
        });
      });
      return Array.from({ length: 24 }, function (_, hour) {
        var bucket = hourlyBuckets.get(hour) || { sales: 0, orders: 0 };
        return {
          label: new Date(Date.UTC(2000, 0, 1, hour)).toLocaleTimeString('en-PH', {
            hour: 'numeric',
            timeZone: 'UTC',
          }),
          sales: bucket.sales,
          orders: bucket.orders,
        };
      });
    }

    var buckets = new Map();
    (dashboardData.dailyTrend || []).forEach(function (point) {
      var date = new Date(point.date + 'T00:00:00Z');
      if (Number.isNaN(date.getTime())) return;
      var keyDate = new Date(date.getTime());
      if (period === 'weekly') {
        var weekday = (keyDate.getUTCDay() + 6) % 7;
        keyDate.setUTCDate(keyDate.getUTCDate() - weekday);
      } else if (period === 'monthly') {
        keyDate.setUTCDate(1);
      }
      var key = keyDate.toISOString().slice(0, 10);
      var bucket = buckets.get(key);
      if (!bucket) {
        bucket = { date: keyDate, sales: 0, orders: 0 };
        buckets.set(key, bucket);
      }
      bucket.sales += Number(point.sales) || 0;
      bucket.orders += Number(point.orders) || 0;
    });
    var rangeStart = new Date(String(dashboardData.dateFrom || '') + 'T00:00:00Z');
    var rangeEnd = new Date(String(dashboardData.dateTo || '') + 'T00:00:00Z');
    if (
      !Number.isNaN(rangeStart.getTime()) &&
      !Number.isNaN(rangeEnd.getTime()) &&
      rangeStart <= rangeEnd
    ) {
      var firstDate = new Date(rangeStart.getTime());
      if (period === 'weekly') {
        firstDate.setUTCDate(firstDate.getUTCDate() - ((firstDate.getUTCDay() + 6) % 7));
      } else if (period === 'monthly') {
        firstDate.setUTCDate(1);
      }
      var lastDate = new Date(rangeEnd.getTime());
      if (period === 'weekly') {
        lastDate.setUTCDate(lastDate.getUTCDate() - ((lastDate.getUTCDay() + 6) % 7));
      } else if (period === 'monthly') {
        lastDate.setUTCDate(1);
      }
      var cursor = new Date(firstDate.getTime());
      var periodCount = 0;
      while (cursor <= lastDate && periodCount < 366) {
        var key = cursor.toISOString().slice(0, 10);
        if (!buckets.has(key))
          buckets.set(key, { date: new Date(cursor.getTime()), sales: 0, orders: 0 });
        if (period === 'weekly') cursor.setUTCDate(cursor.getUTCDate() + 7);
        else if (period === 'monthly') cursor.setUTCMonth(cursor.getUTCMonth() + 1);
        else cursor.setUTCDate(cursor.getUTCDate() + 1);
        periodCount++;
      }
    }
    return Array.from(buckets.entries())
      .sort(function (a, b) {
        return a[0].localeCompare(b[0]);
      })
      .map(function (entry) {
        var bucket = entry[1];
        var label;
        if (period === 'monthly') {
          label = bucket.date.toLocaleDateString('en-PH', {
            month: 'short',
            year: 'numeric',
            timeZone: 'UTC',
          });
        } else if (period === 'weekly') {
          var weekEnd = new Date(bucket.date.getTime());
          weekEnd.setUTCDate(weekEnd.getUTCDate() + 6);
          label =
            bucket.date.toLocaleDateString('en-PH', {
              month: 'short',
              day: 'numeric',
              timeZone: 'UTC',
            }) +
            ' – ' +
            weekEnd.toLocaleDateString('en-PH', {
              month: 'short',
              day: 'numeric',
              timeZone: 'UTC',
            });
        } else {
          label = bucket.date.toLocaleDateString('en-PH', {
            month: 'short',
            day: 'numeric',
            timeZone: 'UTC',
          });
        }
        return { label: label, sales: bucket.sales, orders: bucket.orders };
      });
  }

  /** Rebuilds the sales trend chart and its accessible text summary. */
  function renderTrend() {
    if (!trendCanvas || typeof window.Chart !== 'function') return;
    var periodControl = document.getElementById('salesTrendPeriod');
    var period = periodControl ? periodControl.value : 'daily';
    var buckets = trendBuckets(period);
    var hasRecordedRevenue = buckets.some(function (bucket) {
      return bucket.sales > 0;
    });
    var usesOrderCount =
      !hasRecordedRevenue &&
      buckets.some(function (bucket) {
        return bucket.orders > 0;
      });
    if (trendDataPoints) {
      trendDataPoints.replaceChildren();
      buckets.forEach(function (bucket) {
        var item = document.createElement('li');
        item.textContent = usesOrderCount
          ? bucket.label +
            ': ' +
            bucket.orders +
            ' confirmed order' +
            (bucket.orders === 1 ? '' : 's') +
            '.'
          : bucket.label +
            ': ' +
            money.format(bucket.sales) +
            ' across ' +
            bucket.orders +
            ' confirmed order' +
            (bucket.orders === 1 ? '' : 's') +
            '.';
        trendDataPoints.appendChild(item);
      });
    }
    if (trendSummary) {
      if (!buckets.length) {
        trendSummary.textContent = 'No confirmed sales were recorded in this date range.';
      } else if (usesOrderCount) {
        var orderBuckets = buckets.filter(function (bucket) {
          return bucket.orders > 0;
        });
        var totalOrders = orderBuckets.reduce(function (sum, bucket) {
          return sum + bucket.orders;
        }, 0);
        var peakOrderBucket = orderBuckets.reduce(function (peak, bucket) {
          return bucket.orders > peak.orders ? bucket : peak;
        }, orderBuckets[0]);
        var orderPeriodLabel =
          period === 'daily' && dashboardData.dateFrom === dashboardData.dateTo ? 'hour' : period;
        trendSummary.textContent =
          orderBuckets.length +
          ' ' +
          orderPeriodLabel +
          ' period' +
          (orderBuckets.length === 1 ? '' : 's') +
          ' with confirmed orders; ' +
          totalOrders +
          ' confirmed order' +
          (totalOrders === 1 ? '' : 's') +
          '. Revenue totals were not recorded.';
      } else if (!hasRecordedRevenue) {
        trendSummary.textContent =
          'No recorded revenue or confirmed orders were found in this date range.';
      } else {
        var totalSales = buckets.reduce(function (sum, bucket) {
          return sum + bucket.sales;
        }, 0);
        var salesBuckets = buckets.filter(function (bucket) {
          return bucket.sales > 0;
        });
        var peakBucket = salesBuckets.reduce(function (peak, bucket) {
          return bucket.sales > peak.sales ? bucket : peak;
        }, salesBuckets[0]);
        var periodLabel =
          period === 'daily' && dashboardData.dateFrom === dashboardData.dateTo ? 'hour' : period;
        trendSummary.textContent =
          salesBuckets.length +
          ' ' +
          periodLabel +
          ' period' +
          (salesBuckets.length === 1 ? '' : 's') +
          ' with recorded sales; total ' +
          money.format(totalSales) +
          '. Highest period: ' +
          peakBucket.label +
          ' at ' +
          money.format(peakBucket.sales) +
          ' across ' +
          peakBucket.orders +
          ' confirmed order' +
          (peakBucket.orders === 1 ? '' : 's') +
          '.';
      }
    }
    if (trendChart) trendChart.destroy();
    trendChart = new window.Chart(trendCanvas, {
      type: 'line',
      data: {
        labels: buckets.map(function (bucket) {
          return bucket.label;
        }),
        datasets: [
          {
            label: usesOrderCount ? 'Confirmed Orders' : 'Sales',
            data: buckets.map(function (bucket) {
              return usesOrderCount ? bucket.orders : bucket.sales;
            }),
            borderColor: '#74523a',
            backgroundColor: 'rgba(116, 82, 58, 0.12)',
            pointBackgroundColor: '#74523a',
            pointBorderColor: '#fffdf9',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            fill: true,
            tension: 0.28,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (context) {
                var bucket = buckets[context.dataIndex];
                return usesOrderCount
                  ? ' Confirmed orders: ' + bucket.orders
                  : ' Sales: ' +
                      money.format(context.parsed.y) +
                      ' · ' +
                      bucket.orders +
                      ' completed order' +
                      (bucket.orders === 1 ? '' : 's');
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: '#79695b', maxRotation: 0, autoSkip: true, maxTicksLimit: 9 },
          },
          y: {
            beginAtZero: true,
            grid: { color: 'rgba(105, 82, 62, 0.09)' },
            ticks: {
              color: '#79695b',
              callback: function (value) {
                return usesOrderCount
                  ? Number(value).toLocaleString('en-PH')
                  : '₱' + Number(value).toLocaleString('en-PH');
              },
            },
          },
        },
      },
    });
  }

  /** Renders confirmed-order totals by product category. */
  function renderCategories() {
    if (!categoryCanvas || typeof window.Chart !== 'function') return;
    var categories = (dashboardData.categories || []).filter(function (category) {
      return Number(category.orders) > 0;
    });
    var legend = document.getElementById('salesCategoryLegend');
    if (legend) {
      Array.prototype.forEach.call(legend.children, function (item, index) {
        item.style.setProperty('--sales-swatch', colors[index % colors.length]);
      });
    }
    if (!categories.length) return;
    var chartWrap = categoryCanvas.parentElement;
    if (chartWrap) chartWrap.style.height = Math.max(180, categories.length * 38) + 'px';
    categoryChart = new window.Chart(categoryCanvas, {
      type: 'bar',
      data: {
        labels: categories.map(function (category) {
          return category.name;
        }),
        datasets: [
          {
            data: categories.map(function (category) {
              return category.orders;
            }),
            backgroundColor: categories.map(function (_, index) {
              return colors[index % colors.length];
            }),
            borderRadius: 5,
            barPercentage: 0.72,
            categoryPercentage: 0.8,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (context) {
                var category = categories[context.dataIndex];
                var label =
                  ' ' + category.orders + ' confirmed order' + (category.orders === 1 ? '' : 's');
                if (Number(category.sales) > 0)
                  label += ' · ' + money.format(category.sales) + ' recorded sales';
                return label;
              },
            },
          },
        },
        scales: {
          x: {
            beginAtZero: true,
            ticks: {
              precision: 0,
              color: '#79695b',
            },
            grid: { color: 'rgba(105, 82, 62, 0.09)' },
          },
          y: {
            grid: { display: false },
            ticks: { color: '#79695b' },
          },
        },
      },
    });
  }

  /** Sorts product performance rows and refreshes their rank indicators. */
  function renderProductPerformance() {
    var table = document.getElementById('salesProductTable');
    var sort = document.getElementById('salesProductSort');
    if (!table || !sort) return;
    var body = table.tBodies[0];
    var rows = Array.prototype.slice.call(body.querySelectorAll('[data-sales-performance-row]'));
    var key = sort.value === 'revenue' ? 'revenue' : 'units';
    rows.sort(function (a, b) {
      var difference = Number(b.dataset[key]) - Number(a.dataset[key]);
      return difference || a.cells[1].textContent.localeCompare(b.cells[1].textContent);
    });
    rows.forEach(function (row, index) {
      row.cells[0].querySelector('.sales-rank').textContent = String(index + 1);
      var signal = row.querySelector('[data-sales-signal]');
      signal.textContent = '';
      signal.removeAttribute('data-signal');
      if (index === 0) {
        signal.textContent =
          key === 'units' ? 'Highest recorded units' : 'Highest recorded revenue';
        signal.dataset.signal = 'top';
      } else if (rows.length > 1 && index === rows.length - 1) {
        signal.textContent = key === 'units' ? 'Fewest recorded units' : 'Lowest recorded revenue';
        signal.dataset.signal = 'low';
      }
      body.appendChild(row);
    });
  }

  /** Wires transaction search and sortable columns. */
  function setupTransactions() {
    var body = document.getElementById('salesTransactionRows');
    if (!body) return;
    var search = document.getElementById('salesTransactionSearch');
    var empty = document.getElementById('salesNoTransactions');
    var rows = Array.prototype.slice.call(body.querySelectorAll('[data-sales-transaction-row]'));
    var sortKey = 'date';
    var descending = true;

    function update() {
      var query = (search ? search.value : '').trim().toLocaleLowerCase();
      var sorted = rows.slice().sort(function (a, b) {
        var first;
        var second;
        if (sortKey === 'id' || sortKey === 'total') {
          first = Number(a.dataset[sortKey]);
          second = Number(b.dataset[sortKey]);
        } else {
          first = a.dataset.date;
          second = b.dataset.date;
        }
        var result = typeof first === 'number' ? first - second : first.localeCompare(second);
        return descending ? -result : result;
      });
      var visible = 0;
      sorted.forEach(function (row) {
        var matches = (row.dataset.search || '').indexOf(query) !== -1;
        row.hidden = !matches;
        if (matches) visible += 1;
        body.appendChild(row);
      });
      if (empty) empty.hidden = visible > 0;
    }

    if (search) search.addEventListener('input', update);
    Array.prototype.forEach.call(
      document.querySelectorAll('[data-transaction-sort]'),
      function (button) {
        button.addEventListener('click', function () {
          var nextKey = button.dataset.transactionSort;
          if (sortKey === nextKey) descending = !descending;
          else {
            sortKey = nextKey;
            descending = nextKey !== 'id';
          }
          update();
        });
      },
    );
    update();
  }

  if (periodControl) {
    periodControl.addEventListener('change', function () {
      if (periodFilter) periodFilter.value = periodControl.value;
      renderTrend();
    });
  }
  var productSort = document.getElementById('salesProductSort');
  if (productSort) productSort.addEventListener('change', renderProductPerformance);

  renderTrend();
  renderCategories();
  renderProductPerformance();
  setupTransactions();
})();
