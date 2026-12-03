<?php /* Provides shared page data and client-side interaction and chart scripts. */ ?><script>
  window.beanStackData = {
    labels: <?= json_encode($chartLabels) ?>,
    stockIn: <?= json_encode($chartIn) ?>,
    stockOut: <?= json_encode($chartOut) ?>,
    stockWaste: <?= json_encode($chartWaste ?? []) ?>,
    categoryLabels: <?= json_encode(array_column($reportCategoryValueData ?? [], 'category')) ?>,
    categoryValues: <?= json_encode(array_map('floatval', array_column($reportCategoryValueData ?? [], 'value'))) ?>,
    categoryCounts: <?= json_encode(array_map('intval', array_column($reportCategoryValueData ?? [], 'ingredient_count'))) ?>,
    categoryColors: <?= json_encode($reportCategoryColors ?? []) ?>,
    reportStockByUnit: <?= json_encode($reportStockChartData) ?>,
    reportCategoryValueByCategory: <?= json_encode($reportCategoryValueData ?? []) ?>,
    reportStockUnit: <?= json_encode($reportChartUnit) ?>,
    reportCategoryUnit: <?= json_encode($reportCategoryUnit) ?>,
    isReportPage: <?= $page === 'reports' ? 'true' : 'false' ?>
  };

  function validateBeanStackDateRange(form) {
    if (!form) {
      return true;
    }

    const startInput = form.querySelector('input[type="date"][name*="start_date"]');
    const endInput = form.querySelector('input[type="date"][name*="end_date"]');
    if (!startInput || !endInput || !startInput.value || !endInput.value) {
      return true;
    }

    const startDate = new Date(startInput.value + 'T00:00:00');
    const endDate = new Date(endInput.value + 'T00:00:00');
    if (Number.isNaN(startDate.getTime()) || Number.isNaN(endDate.getTime())) {
      return true;
    }

    const errorMessage = 'End date must be on or after the start date.';
    const existingError = form.querySelector('.date-range-alert');

    if (endDate < startDate) {
      startInput.setCustomValidity(errorMessage);
      endInput.setCustomValidity(errorMessage);
      if (existingError) {
        existingError.textContent = errorMessage;
      } else {
        const alert = document.createElement('p');
        alert.className = 'form-note date-range-alert';
        alert.setAttribute('role', 'alert');
        alert.textContent = errorMessage;
        form.appendChild(alert);
      }
      return false;
    }

    startInput.setCustomValidity('');
    endInput.setCustomValidity('');
    if (existingError) {
      existingError.remove();
    }
    return true;
  }

  function initializeBeanStackCharts() {
    if (typeof Chart === 'undefined' || !window.beanStackData) {
      document.querySelectorAll('.stock-chart-type').forEach(function(control) {
        control.hidden = true;
      });
      return false;
    }

    const stockCanvas = document.getElementById('stockChart');
    if (stockCanvas && !Chart.getChart(stockCanvas)) {
      const isReportChart = !!window.beanStackData.isReportPage;
      const selectedStockUnit = window.beanStackData.reportStockUnit || '';
      const stockInColor = isReportChart ? '#38845b' : '#6f4e37';
      const stockOutColor = isReportChart ? '#c84f43' : '#c08a5b';
      const reportMovement = isReportChart
        ? (window.beanStackData.reportStockByUnit[selectedStockUnit] || {labels: window.beanStackData.labels || [], stockIn: [], stockOut: [], waste: []})
        : null;
      const reportLabels = reportMovement ? reportMovement.labels : (window.beanStackData.labels || []);
      const reportHasUnit = isReportChart && selectedStockUnit !== 'all';
      const stockDatasets = isReportChart ? [
        {
          label: 'Stock In',
          data: reportHasUnit ? reportMovement.stockIn : [],
          backgroundColor: '#38845b',
          hoverBackgroundColor: '#2d704b',
          borderColor: '#38845b',
          borderWidth: 1,
          borderRadius: 5,
          borderSkipped: false,
          maxBarThickness: 26
        },
        {
          label: 'Stock Out',
          data: reportHasUnit ? reportMovement.stockOut : [],
          backgroundColor: '#c86b63',
          hoverBackgroundColor: '#b6534b',
          borderColor: '#c86b63',
          borderWidth: 1,
          borderRadius: 5,
          borderSkipped: false,
          maxBarThickness: 26
        },
        {
          label: 'Waste',
          data: reportHasUnit ? reportMovement.waste : [],
          backgroundColor: '#d49a5b',
          hoverBackgroundColor: '#bd8247',
          borderColor: '#d49a5b',
          borderWidth: 1,
          borderRadius: 5,
          borderSkipped: false,
          maxBarThickness: 26
        }
      ] : [
        {
          label: 'Stock In',
          data: window.beanStackData.stockIn || [],
          backgroundColor: stockInColor,
          hoverBackgroundColor: stockInColor,
          borderColor: stockInColor,
          borderWidth: 1,
          borderRadius: 7,
          borderSkipped: false,
          maxBarThickness: 34
        },
        {
          label: 'Stock Out / Waste',
          data: window.beanStackData.stockOut || [],
          backgroundColor: stockOutColor,
          hoverBackgroundColor: stockOutColor,
          borderColor: stockOutColor,
          borderWidth: 1,
          borderRadius: 7,
          borderSkipped: false,
          maxBarThickness: 34
        }
      ];

      new Chart(stockCanvas, {
        type: 'bar',
        data: {
          labels: reportLabels,
          datasets: stockDatasets
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: 650, easing: 'easeOutQuart' },
          interaction: isReportChart ? { mode: 'index', intersect: false } : { mode: 'nearest', intersect: true, axis: 'xy' },
          plugins: {
            legend: {
              position: 'bottom',
              align: 'center',
              labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                boxWidth: 8,
                padding: 14,
                color: '#5f665d',
                font: { family: 'inherit', size: 12 }
              }
            },
            tooltip: {
              mode: isReportChart ? 'index' : 'nearest',
              intersect: !isReportChart,
              callbacks: {
                label: function(context) {
                  const quantity = Number(context.parsed.y || 0);
                  const activeUnit = window.beanStackData.reportStockUnit || '';
                  const unit = isReportChart && activeUnit !== 'all' ? ' ' + activeUnit : '';
                  return ' ' + context.dataset.label + ': ' + quantity.toLocaleString() + unit;
                },
                afterBody: function(items) {
                  if (!items.length || !isReportChart) {
                    return '';
                  }
                  const activeUnit = window.beanStackData.reportStockUnit || '';
                  return activeUnit !== 'all' ? 'Unit: ' + activeUnit : 'Select a unit to view comparable quantities.';
                }
              }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              ticks: isReportChart ? { maxRotation: 0, autoSkip: true } : {}
            },
            y: {
              beginAtZero: true,
              ticks: isReportChart
                ? { callback: function(value) { return Number(value).toLocaleString(); } }
                : { precision: 0 },
              title: {
                display: isReportChart && reportHasUnit,
                text: reportHasUnit ? selectedStockUnit : ''
              },
              grid: { color: 'rgba(120,130,120,.13)' }
            }
          }
        }
      });

      const stockFallback = stockCanvas.parentElement ? stockCanvas.parentElement.querySelector('[data-chart-fallback="stock"]') : null;
      if (stockFallback) {
        stockFallback.style.display = 'none';
      }
    }

    const stockChartTypeButtons = Array.from(document.querySelectorAll('[data-stock-chart-type]'));
    if (stockChartTypeButtons.length) {
      const stockChart = stockCanvas ? Chart.getChart(stockCanvas) : null;
      const stockChartTypeControl = stockChartTypeButtons[0].parentElement;
      if (!stockChart) {
        stockChartTypeControl.hidden = true;
      } else {
        stockChartTypeButtons.forEach(function(button) {
          button.addEventListener('click', function() {
            const selectedType = button.dataset.stockChartType;
            if (selectedType !== 'bar' && selectedType !== 'line') {
              return;
            }
            stockChart.config.type = selectedType;
            stockChart.data.datasets.forEach(function(dataset) {
              const color = dataset.label.indexOf('Stock In') === 0 ? '#6f4e37' : '#c08a5b';
              dataset.borderColor = color;
              if (selectedType === 'line') {
                dataset.backgroundColor = color;
                dataset.borderWidth = 2;
                dataset.borderRadius = 0;
                dataset.pointRadius = 3;
                dataset.pointHoverRadius = 5;
                dataset.pointBackgroundColor = color;
                dataset.fill = false;
                dataset.tension = 0.3;
              } else {
                dataset.backgroundColor = color;
                dataset.borderWidth = 1;
                dataset.borderRadius = 7;
                dataset.pointRadius = 0;
                dataset.tension = 0;
                dataset.fill = false;
              }
            });
            stockChartTypeButtons.forEach(function(typeButton) {
              const active = typeButton === button;
              typeButton.classList.toggle('active', active);
              typeButton.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            stockChart.update();
          });
        });
      }
    }

    const categoryCanvas = document.getElementById('categoryChart');
    if (categoryCanvas && !Chart.getChart(categoryCanvas)) {
      const labels = window.beanStackData.categoryLabels || [];
      const actualValues = window.beanStackData.categoryValues || [];
      const actualTotal = actualValues.reduce(function(sum, item) { return sum + Number(item || 0); }, 0);
      const actualShares = actualValues.map(function(value) {
        return actualTotal > 0 && Number(value) > 0 ? Number(value) / actualTotal : 0;
      });
      const positiveValueCount = actualShares.filter(function(share) { return share > 0; }).length;
      const minimumVisibleShare = positiveValueCount ? Math.min(0.02, 0.8 / positiveValueCount) : 0;
      const smallSliceIndexes = new Set();
      actualShares.forEach(function(share, index) {
        if (share > 0 && share < minimumVisibleShare) smallSliceIndexes.add(index);
      });
      const largerShareTotal = actualShares.reduce(function(sum, share, index) {
        return sum + (smallSliceIndexes.has(index) ? 0 : share);
      }, 0);
      const remainingShare = 1 - smallSliceIndexes.size * minimumVisibleShare;
      const displayValues = actualValues.map(function(value, index) {
        const share = actualShares[index];
        if (share <= 0) return 0;
        const displayShare = smallSliceIndexes.has(index)
          ? minimumVisibleShare
          : share * remainingShare / largerShareTotal;
        return displayShare * actualTotal;
      });

      const categoryHoverTooltip = document.createElement('div');
      categoryHoverTooltip.className = 'report-category-hover-tooltip';
      categoryHoverTooltip.setAttribute('role', 'tooltip');
      categoryHoverTooltip.style.display = 'none';
      document.body.appendChild(categoryHoverTooltip);

      const categoryChart = new Chart(categoryCanvas, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{
            label: 'Stock value',
            data: displayValues,
            backgroundColor: window.beanStackData.categoryColors || [],
            spacing: 0,
            hoverOffset: 6,
            borderColor: '#fffdf9',
            borderWidth: 1,
            borderRadius: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '62%',
          events: [],
          plugins: {
            legend: {display: false},
            tooltip: {enabled: false}
          }
        }
      });

      let hoveredCategoryIndex = -1;
      function positionCategoryTooltip(event) {
        categoryHoverTooltip.style.display = 'block';
        const bounds = categoryHoverTooltip.getBoundingClientRect();
        let left = event.clientX + 12;
        let top = event.clientY + 12;
        if (left + bounds.width > window.innerWidth - 8) left = event.clientX - bounds.width - 12;
        if (top + bounds.height > window.innerHeight - 8) top = event.clientY - bounds.height - 12;
        categoryHoverTooltip.style.left = Math.max(8, left) + 'px';
        categoryHoverTooltip.style.top = Math.max(8, top) + 'px';
      }
      function clearCategoryHover() {
        if (hoveredCategoryIndex >= 0) {
          hoveredCategoryIndex = -1;
          categoryChart.setActiveElements([]);
          categoryChart.update('none');
        }
        categoryHoverTooltip.style.display = 'none';
      }
      categoryCanvas.addEventListener('mousemove', function(event) {
        const arcs = categoryChart.getDatasetMeta(0).data;
        if (!arcs.length) return;
        const bounds = categoryCanvas.getBoundingClientRect();
        const x = (event.clientX - bounds.left) * categoryChart.width / bounds.width;
        const y = (event.clientY - bounds.top) * categoryChart.height / bounds.height;
        const firstArc = arcs[0];
        const deltaX = x - firstArc.x;
        const deltaY = y - firstArc.y;
        const distance = Math.sqrt(deltaX * deltaX + deltaY * deltaY);
        const radialTolerance = 4;
        if (distance < firstArc.innerRadius - radialTolerance
            || distance > firstArc.outerRadius + radialTolerance) {
          clearCategoryHover();
          return;
        }

        const fullTurn = Math.PI * 2;
        const angle = ((Math.atan2(deltaY, deltaX) - firstArc.startAngle) % fullTurn + fullTurn) % fullTurn;
        const index = arcs.findIndex(function(arc) {
          const start = arc.startAngle - firstArc.startAngle;
          const end = arc.endAngle - firstArc.startAngle;
          return end > start && angle >= start && angle < end;
        });
        if (index < 0) {
          clearCategoryHover();
          return;
        }

        if (hoveredCategoryIndex !== index) {
          hoveredCategoryIndex = index;
          categoryChart.setActiveElements([{datasetIndex: 0, index: index}]);
          categoryChart.update('none');
        }
        const value = Number(actualValues[index] || 0);
        const count = Number((window.beanStackData.categoryCounts || [])[index] || 0);
        const share = actualTotal > 0 ? value / actualTotal * 100 : 0;
        categoryHoverTooltip.textContent = labels[index] + ' · ₱'
          + value.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})
          + ' · ' + share.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})
          + '% · ' + count.toLocaleString() + ' ingredient' + (count === 1 ? '' : 's');
        positionCategoryTooltip(event);
      });
      categoryCanvas.addEventListener('mouseleave', clearCategoryHover);
      window.addEventListener('scroll', clearCategoryHover, {passive: true});
      window.addEventListener('resize', clearCategoryHover);
    }

    const valuationCanvas = document.getElementById('valuationCategoryChart');
    if (valuationCanvas && !Chart.getChart(valuationCanvas)) {
      const labels = window.beanStackData.categoryLabels || [];
      const values = window.beanStackData.categoryValues || [];
      new Chart(valuationCanvas, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Stock value',
            data: values,
            backgroundColor: '#8b6749',
            hoverBackgroundColor: '#6f4e37',
            borderColor: '#8b6749',
            borderWidth: 1,
            borderRadius: 5,
            borderSkipped: false
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          indexAxis: 'y',
          layout: {padding: {right: 76}},
          plugins: {
            legend: {display: false},
            tooltip: {
              callbacks: {
                label: function(context) {
                  return ' ₱' + Number(context.parsed.x || 0).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }
              }
            }
          },
          scales: {
            x: {
              beginAtZero: true,
              grid: {color: 'rgba(120,130,120,.13)'},
              ticks: {callback: function(value) { return '₱' + Number(value).toLocaleString('en-PH'); }}
            },
            y: {grid: {display: false}, ticks: {color: '#514337'}}
          }
        },
        plugins: [{
          id: 'valuationCategoryValueLabels',
          afterDatasetsDraw: function(chart) {
            const context = chart.ctx;
            context.save();
            context.fillStyle = '#49382a';
            context.font = '600 11px sans-serif';
            context.textBaseline = 'middle';
            chart.getDatasetMeta(0).data.forEach(function(bar, index) {
              const value = Number(chart.data.datasets[0].data[index] || 0);
              context.fillText('₱' + value.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2}), bar.x + 6, bar.y);
            });
            context.restore();
          }
        }]
      });
    }

    if (window.beanStackData.isReportPage && stockCanvas) {
      const stockSelect = document.getElementById('reportStockUnit');
      const stockChart = Chart.getChart(stockCanvas);
      const unitNotice = document.getElementById('stockChartUnitNotice');
      const stockSummary = document.getElementById('stockChartSummary');
      const stockDataPoints = document.getElementById('stockChartDataPoints');
      function updateStockChartSummary(selected) {
        if (!stockSummary) return;
        if (selected === 'all') {
          stockSummary.textContent = 'Select one unit to review movement totals; different units are not combined.';
          return;
        }
        const series = window.beanStackData.reportStockByUnit[selected];
        if (!series) {
          stockSummary.textContent = 'No stock movement data is available for this unit.';
          return;
        }
        const total = function(key) {
          return (series[key] || []).reduce(function(sum, value) { return sum + (Number(value) || 0); }, 0);
        };
        const quantity = function(value) {
          return value.toLocaleString('en-PH', {maximumFractionDigits: 3});
        };
        stockSummary.textContent = 'For ' + selected + ', across ' + (series.labels || []).length + ' dates: '
          + quantity(total('stockIn')) + ' stock in, '
          + quantity(total('stockOut')) + ' stock out, and '
          + quantity(total('waste')) + ' waste.';
      }
      function updateStockChartData(selected) {
        if (!stockDataPoints) return;
        const series = window.beanStackData.reportStockByUnit[selected];
        const rows = selected === 'all' || !series
          ? ['Select a unit to view individual movement values.']
          : (series.labels || []).map(function(label, index) {
            return label + ': '
              + Number((series.stockIn || [])[index] || 0).toLocaleString('en-PH', {maximumFractionDigits: 3}) + ' ' + selected + ' in, '
              + Number((series.stockOut || [])[index] || 0).toLocaleString('en-PH', {maximumFractionDigits: 3}) + ' ' + selected + ' out, '
              + Number((series.waste || [])[index] || 0).toLocaleString('en-PH', {maximumFractionDigits: 3}) + ' ' + selected + ' waste.';
          });
        stockDataPoints.replaceChildren();
        rows.forEach(function(text) {
          const item = document.createElement('li');
          item.textContent = text;
          stockDataPoints.appendChild(item);
        });
      }
      function updateStockUnitNotice(selected, notice) {
        if (!notice) return;
        const series = window.beanStackData.reportStockByUnit[selected];
        const hasMovement = series && ['stockIn', 'stockOut', 'waste'].some(function(key) {
          return (series[key] || []).some(function(value) { return Number(value) > 0; });
        });
        notice.hidden = selected !== 'all' && !!hasMovement;
        notice.textContent = selected === 'all'
          ? 'Select a unit to view comparable quantities. Different units are never combined.'
          : (hasMovement ? '' : 'No stock movement recorded for ' + selected + ' in this date range.');
      }
      function updateSelectedUnit(selected) {
        const series = window.beanStackData.reportStockByUnit[selected] || {labels: window.beanStackData.labels || []};
        const hasUnit = selected !== 'all' && !!window.beanStackData.reportStockByUnit[selected];
        if (stockChart) {
          stockChart.data.labels = series.labels || window.beanStackData.labels || [];
          stockChart.data.datasets.forEach(function(dataset) {
            const key = dataset.label === 'Stock In' ? 'stockIn' : (dataset.label === 'Stock Out' ? 'stockOut' : 'waste');
            dataset.data = hasUnit ? (series[key] || []) : [];
          });
          stockChart.options.scales.y.title.display = hasUnit;
          stockChart.options.scales.y.title.text = hasUnit ? selected : '';
          stockChart.update();
        }
        window.beanStackData.reportStockUnit = selected;
        updateStockUnitNotice(selected, unitNotice);
        updateStockChartSummary(selected);
        updateStockChartData(selected);
      }
      if (stockSelect && !stockSelect.dataset.chartBound) {
        stockSelect.dataset.chartBound = 'true';
        stockSelect.addEventListener('change', function() {
          updateSelectedUnit(stockSelect.value);
        });
      }
      const currentUnit = stockSelect ? stockSelect.value : 'all';
      updateSelectedUnit(currentUnit);
      const categoryEmptyNotice = document.getElementById('categoryChartEmptyNotice');
      if (categoryEmptyNotice) {
        categoryEmptyNotice.hidden = (window.beanStackData.categoryLabels || []).length > 0;
      }
    }

    return true;
  }

  function startBeanStackCharts() {
    if (initializeBeanStackCharts()) {
      return;
    }

    let attempts = 0;
    const retry = window.setInterval(function() {
      attempts += 1;
      if (initializeBeanStackCharts() || attempts >= 30) {
        window.clearInterval(retry);
      }
    }, 200);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startBeanStackCharts, { once: true });
  } else {
    startBeanStackCharts();
  }

  document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('form[data-date-range-form]').forEach(function(form) {
      const startInput = form.querySelector('input[type="date"][name*="start_date"]');
      const endInput = form.querySelector('input[type="date"][name*="end_date"]');
      if (!startInput || !endInput) {
        return;
      }

      [startInput, endInput].forEach(function(input) {
        input.addEventListener('change', function() {
          validateBeanStackDateRange(form);
        });
      });

      form.addEventListener('submit', function(event) {
        if (!validateBeanStackDateRange(form)) {
          event.preventDefault();
          if (endInput && typeof endInput.focus === 'function') {
            endInput.focus();
          }
        }
      });
    });
  });
</script>
<script>

// In-app notifications center.
(function(){
 const modal=document.getElementById('notificationsModal');
 const trigger=document.querySelector('[data-notifications-open]');
 if(!modal||!trigger)return;
 const closeButtons=modal.querySelectorAll('[data-notifications-close]');
 function openModal(){trigger.setAttribute('aria-expanded','true');window.beanStackDialog.open(modal);}
 function closeModal(){trigger.setAttribute('aria-expanded','false');window.beanStackDialog.close(modal);}
 trigger.addEventListener('click',function(){
   if(modal.classList.contains('open'))closeModal();
   else openModal();
 });
 closeButtons.forEach(button=>button.addEventListener('click',closeModal));
 modal.addEventListener('click',event=>{if(event.target===modal)closeModal();});
 document.addEventListener('keydown',event=>{
   if(event.key==='Escape'&&modal.classList.contains('open'))trigger.setAttribute('aria-expanded','false');
 },true);
})();
(function(){
  var modal=document.getElementById('accountPageModal');
  var frame=document.getElementById('accountPageModalFrame');
  var closeButton=document.getElementById('accountPageModalClose');
  var title=document.getElementById('accountPageModalTitle');
  var returnFocus=null;
  function closeAccountModal(){if(!modal)return;window.beanStackDialog.close(modal,function(){if(frame)frame.src='about:blank';if(returnFocus&&returnFocus.focus)returnFocus.focus();});}
  document.querySelectorAll('[data-account-page]').forEach(function(button){button.addEventListener('click',function(){if(!modal||!frame)return;var page=button.getAttribute('data-account-page');if(!['users','settings'].includes(page))return;var menu=document.getElementById('topUserMenu');var toggle=document.getElementById('topUserMenuToggle');returnFocus=toggle||button;if(menu)menu.classList.remove('open');if(toggle)toggle.setAttribute('aria-expanded','false');title.textContent=page==='users'?'User Management':'Settings';frame.src='index.php?page='+encodeURIComponent(page)+'&popup=1';window.beanStackDialog.open(modal);closeButton.focus();});});
  if(closeButton)closeButton.addEventListener('click',closeAccountModal);
  if(modal)modal.addEventListener('click',function(event){if(event.target===modal)closeAccountModal();});
  document.addEventListener('keydown',function(event){if(event.key==='Escape'&&modal&&modal.classList.contains('open'))closeAccountModal();});
})();

(function(){
  var logoutLinks=document.querySelectorAll('[data-logout-confirm]');
  var modal=document.getElementById('logoutConfirmModal');
  var cancel=document.getElementById('cancelLogout');
  var menu=document.getElementById('topUserMenu');
  var menuToggle=document.getElementById('topUserMenuToggle');
  var menuItems=menu?Array.from(menu.querySelectorAll('.account-modal-link,.dropdown-logout')):[];
  var returnFocus=null;
  function closeMenu(restoreFocus){if(menu){menu.classList.remove('open');if(menuToggle)menuToggle.setAttribute('aria-expanded','false');if(restoreFocus&&menuToggle)menuToggle.focus();}}
  function openMenu(focusLast){if(!menu||!menuToggle)return;menu.classList.add('open');menuToggle.setAttribute('aria-expanded','true');var target=focusLast?menuItems[menuItems.length-1]:menuItems[0];if(target)target.focus();}
  if(menu && menuToggle){
    menuToggle.addEventListener('click',function(event){event.stopPropagation();if(menu.classList.contains('open'))closeMenu();else{menu.classList.add('open');menuToggle.setAttribute('aria-expanded','true');}});
    menuToggle.addEventListener('keydown',function(event){
      if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();openMenu(event.key==='ArrowUp');}
      else if(event.key==='Escape'&&menu.classList.contains('open')){event.preventDefault();closeMenu(true);}
    });
    menu.addEventListener('keydown',function(event){
      if(event.key==='Escape'){event.preventDefault();closeMenu(true);return;}
      if(!menuItems.length)return;
      var index=menuItems.indexOf(document.activeElement);
      if(event.key==='ArrowDown'||event.key==='ArrowUp'||event.key==='Home'||event.key==='End'){
        event.preventDefault();
        if(event.key==='Home')index=0;
        else if(event.key==='End')index=menuItems.length-1;
        else index=(index+(event.key==='ArrowDown'?1:-1)+menuItems.length)%menuItems.length;
        menuItems[index].focus();
      }
    });
    document.addEventListener('click',function(event){if(!menu.contains(event.target))closeMenu();});
    menu.querySelectorAll('a').forEach(function(link){link.addEventListener('click',function(){if(!link.hasAttribute('data-logout-confirm'))closeMenu();});});
  }
  if(modal){
    function closeLogoutModal(){window.beanStackDialog.close(modal,function(){if(returnFocus&&returnFocus.focus)returnFocus.focus();});}
    logoutLinks.forEach(function(logoutLink){logoutLink.addEventListener('click',function(event){if(event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;event.preventDefault();returnFocus=menuToggle||logoutLink;closeMenu();window.beanStackDialog.open(modal);if(cancel)cancel.focus();});});
    if(cancel)cancel.addEventListener('click',closeLogoutModal);
    modal.addEventListener('click',function(event){if(event.target===modal)closeLogoutModal();});
    document.addEventListener('keydown',function(event){if(event.key==='Escape'){var menuWasOpen=menu&&menu.classList.contains('open');closeMenu();if(modal.classList.contains('open'))closeLogoutModal();else if(menuWasOpen&&menuToggle)menuToggle.focus();}});
  }
})();

// Live search and transaction-type filter for today's report table.
(function(){
  var table=document.getElementById('todayTransactionsTable');
  var search=document.getElementById('todayTransactionsSearch');
  var type=document.getElementById('todayTransactionsType');
  var count=document.getElementById('todayTransactionsCount');
  var clear=document.getElementById('clearTodayTransactions');
  var empty=document.getElementById('todayTransactionsNoResults');
  if(!table||!search||!type||!count||!empty)return;
  var rows=Array.from(table.querySelectorAll('tbody tr[data-transaction-type]'));
  var more=document.getElementById('todayTransactionsMore');
  var pageSize=25,shown=pageSize;
  function filterRows(){
    var query=search.value.trim().toLocaleLowerCase();var selected=type.value;var visible=0;
    var matches=[];
    rows.forEach(function(row){var matchesText=row.textContent.toLocaleLowerCase().includes(query);var matchesType=selected==='all'||row.dataset.transactionType===selected;if(matchesText&&matchesType)matches.push(row);});
    rows.forEach(function(row){row.hidden=true;});
    matches.slice(0,shown).forEach(function(row){row.hidden=false;});
    visible=Math.min(shown,matches.length);
    empty.hidden=matches.length!==0;
    count.textContent=visible+' of '+matches.length+' records shown';
    if(more)more.hidden=matches.length<=shown;
  }
  search.addEventListener('input',function(){shown=pageSize;filterRows();});
  type.addEventListener('change',function(){shown=pageSize;filterRows();});
  if(more)more.addEventListener('click',function(){shown+=pageSize;filterRows();});
  if(clear)clear.addEventListener('click',function(){search.value='';type.value='all';shown=pageSize;filterRows();});
  filterRows();
})();
(function(){
  var table=document.getElementById('stockHistoryTable');
  var search=document.getElementById('stockHistorySearch');
  var type=document.getElementById('stockHistoryType');
  var count=document.getElementById('stockHistoryCount');
  var clear=document.getElementById('clearStockHistoryFilters');
  var empty=document.getElementById('stockHistoryNoResults');
  var more=document.getElementById('stockHistoryMore');
  var pageSize=25,shown=pageSize;
  if(!table||!search||!type||!count||!empty)return;
  var rows=Array.from(table.querySelectorAll('tbody tr[data-transaction-type]'));
  function filterRows(){
    var query=search.value.trim().toLocaleLowerCase();
    var selectedType=type.value;
    var matches=[];
    rows.forEach(function(row){
      var matchesText=row.textContent.toLocaleLowerCase().includes(query);
      var matchesType=selectedType==='all'||row.dataset.transactionType===selectedType;
      if(matchesText&&matchesType)matches.push(row);
    });
    rows.forEach(function(row){row.hidden=true;});
    matches.slice(0,shown).forEach(function(row){row.hidden=false;});
    var visible=Math.min(shown,matches.length);
    empty.hidden=matches.length!==0;
    empty.querySelector('td').textContent='No stock movements match the selected search and transaction type.';
    count.textContent=visible+' of '+matches.length+' records shown';
    if(more)more.hidden=matches.length<=shown;
  }
  search.addEventListener('input',function(){shown=pageSize;filterRows();});
  type.addEventListener('change',function(){shown=pageSize;filterRows();});
  if(more)more.addEventListener('click',function(){shown+=pageSize;filterRows();});
  if(clear)clear.addEventListener('click',function(){
    search.value='';
    type.value='all';
    shown=pageSize;
    filterRows();
  });
  filterRows();
})();
(function(){
  var button=document.getElementById('menuToggle');
  var sidebar=document.getElementById('sidebar');
  if(!button||!sidebar)return;
  var mobile=window.matchMedia('(max-width: 850px)');
  document.body.classList.toggle('sidebar-hidden',mobile.matches);
  document.body.classList.remove('sidebar-collapsed');
  function syncAria(){
    var expanded=mobile.matches
      ?!document.body.classList.contains('sidebar-hidden')
      :!document.body.classList.contains('sidebar-collapsed');
    button.setAttribute('aria-expanded',expanded?'true':'false');
    button.setAttribute('aria-controls','sidebar');
    var label=mobile.matches
      ?(expanded?'Close navigation':'Open navigation')
      :(expanded?'Collapse sidebar':'Expand sidebar');
    button.setAttribute('aria-label',label);
    button.setAttribute('title',label);
  }
  function toggle(event){
    if(event){event.preventDefault();event.stopPropagation();}
    if(mobile.matches){
      document.body.classList.toggle('sidebar-hidden');
    }else{
      document.body.classList.toggle('sidebar-collapsed');
    }
    syncAria();
  }
  button.setAttribute('type','button');
  button.addEventListener('click',toggle);
  document.addEventListener('click',function(event){
    var eventPath=typeof event.composedPath==='function'?event.composedPath():[];
    var clickedInside=eventPath.length
      ?eventPath.includes(sidebar)||eventPath.includes(button)
      :sidebar.contains(event.target)||button.contains(event.target);
    if(mobile.matches&&!document.body.classList.contains('sidebar-hidden')&&!clickedInside){
      document.body.classList.add('sidebar-hidden');syncAria();
    }
  });
  document.addEventListener('keydown',function(event){
    if(event.key!=='Escape')return;
    if(mobile.matches&&!document.body.classList.contains('sidebar-hidden')){
      document.body.classList.add('sidebar-hidden');syncAria();
    }else if(!mobile.matches&&document.body.classList.contains('sidebar-collapsed')){
      document.body.classList.remove('sidebar-collapsed');syncAria();
    }
  });
  function handleBreakpoint(){
    document.body.classList.toggle('sidebar-hidden',mobile.matches);
    document.body.classList.remove('sidebar-collapsed');
    syncAria();
  }
  if(mobile.addEventListener)mobile.addEventListener('change',handleBreakpoint);else if(mobile.addListener)mobile.addListener(handleBreakpoint);
  syncAria();
})();

// Keep internal BeanStack navigation in the current tab, even if a link has target="_blank".
// Modifier clicks (Ctrl/Cmd/Shift-click) remain browser-native.
(function(){
  function isInternal(link){ try { return new URL(link.href, window.location.href).origin === window.location.origin; } catch(e){ return false; } }
  document.querySelectorAll('a[href][target="_blank"]').forEach(function(link){ if(isInternal(link)) link.removeAttribute('target'); });
  document.addEventListener('click', function(event){
    const link = event.target.closest('a[href]');
    if (!link || !isInternal(link) || link.hasAttribute('data-logout-confirm') || link.hasAttribute('download') || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.location.assign(link.href);
  }, true);
})();

// Build a temporary, printable copy so section printing never hides or mutates the live page.
(function(){
  var reportStats=document.querySelector('.report-stats');
  var salesSummary=document.querySelector('.sales-kpi-grid');
  if(!reportStats&&!salesSummary)return;
  function createPrintButton(title,targetId,isChart){
    var button=document.createElement('button');
    button.type='button';
    button.className='section-print-button print-control';
    button.dataset.printSectionTarget=targetId;
    button.setAttribute('aria-label','Print '+title+(isChart?' chart':' report'));
    button.title='Print '+title+(isChart?' chart':' report');
    button.innerHTML='<svg class="report-inline-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6zM18 12h.01"/></svg>';
    return button;
  }
  function ensureTargetId(target,prefix,index){
    if(!target.id)target.id=prefix+index;
    return target.id;
  }
  if(reportStats)ensureTargetId(reportStats,'beanstackReportSection',1);
  var printablePanels=Array.from(document.querySelectorAll('.report-grid>.panel,.report-tab-panel>.panel,.sales-panel'));
  printablePanels.forEach(function(panel,index){
    if(panel.hasAttribute('data-no-section-print'))return;
    var heading=panel.querySelector('.panel-heading,.table-toolbar,.sales-panel-heading');
    if(!heading||heading.querySelector('.section-print-button'))return;
    var titleNode=heading.querySelector('h2');
    var title=titleNode?titleNode.textContent.trim():'Report Section';
    var canvas=panel.querySelector('canvas[id]');
    var targetId=canvas?canvas.id:ensureTargetId(panel,'beanstackReportSection',index+2);
    heading.appendChild(createPrintButton(title,targetId,!!canvas));
  });
  document.addEventListener('click',function(event){
    var control=event.target.closest('[data-print-all],[data-print-section-target]');
    if(!control)return;
    var isPrintAll=control.hasAttribute('data-print-all');
    var source=isPrintAll
      ?document.querySelector('.page-content')
      :document.getElementById(control.dataset.printSectionTarget);
    if(!source)return;
    if(!isPrintAll&&source.matches('canvas')){
      source=source.closest('.panel')||source;
    }
    var root=document.createElement('div');
    root.id='beanstackPrintRoot';
    var banner=document.createElement('header');
    banner.className='print-document-header';
    var brand=document.createElement('strong');
    brand.textContent='BeanStack · Café Marieta';
    var printedAt=document.createElement('span');
    printedAt.textContent='Printed '+new Date().toLocaleString('en-PH',{
      timeZone:'Asia/Manila',dateStyle:'medium',timeStyle:'short'
    });
    banner.append(brand,printedAt);
    var shell=document.createElement('div');
    shell.className='app-shell print-app-shell';
    var content=source.cloneNode(true);
    content.classList.add('print-copy');
    if(isPrintAll&&content.querySelector('.report-page-content')){
      content.querySelectorAll('.report-tab-panel[hidden]').forEach(function(panel){panel.removeAttribute('hidden');});
    }
    content.querySelectorAll('button:not(.sales-sort-button),form,.sales-compact-control,.section-print-button,.print-control,.modal-backdrop,.transaction-success-backdrop,.logout-confirm-backdrop,.account-page-modal').forEach(function(element){element.remove();});
    content.querySelectorAll('.sales-sort-button').forEach(function(button){
      button.replaceWith(document.createTextNode(button.textContent.trim()));
    });
    var salesRange=document.querySelector('.sales-filter-range');
    if(salesRange&&salesSummary){
      var rangeSummary=document.createElement('p');
      rangeSummary.className='sales-print-range';
      rangeSummary.textContent=salesRange.textContent.trim();
      var salesKpis=content.querySelector('.sales-kpi-grid');
      if(isPrintAll&&salesKpis)content.insertBefore(rangeSummary,salesKpis);
      else content.insertBefore(rangeSummary,content.firstChild);
    }
    var originalCanvases=source.matches('canvas')?[source]:Array.from(source.querySelectorAll('canvas'));
    var copiedCanvases=content.matches('canvas')?[content]:Array.from(content.querySelectorAll('canvas'));
    copiedCanvases.forEach(function(canvas,index){
      var original=originalCanvases[index];
      var chart=original&&window.Chart&&typeof window.Chart.getChart==='function'?window.Chart.getChart(original):null;
      if(chart){
        var image=document.createElement('img');
        image.className='print-chart-image';
        var titleId=original.getAttribute('aria-labelledby');
        var titleNode=titleId?document.getElementById(titleId):null;
        image.alt=(titleNode?titleNode.textContent.trim():original.id)+' chart';
        image.src=chart.toBase64Image();
        canvas.replaceWith(image);
      }else{
        canvas.remove();
      }
    });
    shell.appendChild(content);
    root.append(banner,shell);
    document.body.appendChild(root);
    document.body.classList.add('beanstack-print-active');
    var cleaned=false;
    function cleanup(){
      if(cleaned)return;
      cleaned=true;
      document.body.classList.remove('beanstack-print-active');
      root.remove();
      window.removeEventListener('afterprint',cleanup);
    }
    window.addEventListener('afterprint',cleanup,{once:true});
    Promise.resolve(document.fonts&&document.fonts.ready).then(function(){
      return Promise.all(Array.from(root.querySelectorAll('img')).map(function(image){
        if(image.complete)return Promise.resolve();
        return new Promise(function(resolve){image.addEventListener('load',resolve,{once:true});image.addEventListener('error',resolve,{once:true});});
      }));
    }).then(function(){
      window.print();
    });
  });
})();
</script>
