/** Initializes shared date-range presets, custom-range dialogs, and validation. */
(function () {
  /** Formats a local calendar date as the value used by date inputs. */
  function localDateString(date) {
    var year = date.getFullYear();
    var month = String(date.getMonth() + 1).padStart(2, '0');
    var day = String(date.getDate()).padStart(2, '0');
    return year + '-' + month + '-' + day;
  }

  /** Gets today's calendar date in the application's Manila business timezone. */
  function businessToday() {
    try {
      var parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
      }).formatToParts(new Date());
      var values = {};
      parts.forEach(function (part) {
        if (part.type !== 'literal') values[part.type] = part.value;
      });
      return new Date(Number(values.year), Number(values.month) - 1, Number(values.day));
    } catch (error) {
      return new Date();
    }
  }

  function setPressed(buttons, selected) {
    buttons.forEach(function (button) {
      button.setAttribute('aria-pressed', button === selected ? 'true' : 'false');
    });
  }

  /** Wires date-range forms and their preset, validation, and modal controls. */
  function initializeDateRanges() {
    document.querySelectorAll('form[data-date-range-form]').forEach(function (form) {
      var startInput = form.querySelector('[data-range-start]');
      var endInput = form.querySelector('[data-range-end]');
      if (!startInput || !endInput) return;

      var presetButtons = Array.from(form.querySelectorAll('[data-range-preset]'));
      var presetShell = form.querySelector('.beanstack-date-range-presets');
      var isAuditForm = form.dataset.dateRangeForm === 'audit';
      var isReportsForm = form.dataset.dateRangeForm === 'reports';
      var customRangeModal =
        isAuditForm || isReportsForm ? form.querySelector('[data-custom-range-modal]') : null;
      var periodSelect = isReportsForm ? form.querySelector('[name="report_period"]') : null;
      var customOnlyElements =
        form.dataset.dateRangeForm === 'sales'
          ? Array.from(form.querySelectorAll('[data-range-custom-only]'))
          : [];
      var customButton = presetButtons.find(function (button) {
        return button.dataset.rangePreset === 'custom';
      });
      var modalReturnFocus = null;
      var modalStartValue = '';
      var modalEndValue = '';

      function setCustomRangeVisible(visible) {
        customOnlyElements.forEach(function (element) {
          element.hidden = !visible;
        });
      }

      function openCustomRangeModal(trigger) {
        if (!customRangeModal) return;
        modalReturnFocus = trigger || document.activeElement;
        modalStartValue = startInput.value;
        modalEndValue = endInput.value;
        customRangeModal.classList.add('open');
        customRangeModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add(
          isAuditForm ? 'audit-custom-range-open' : 'report-custom-range-open',
        );
        window.requestAnimationFrame(function () {
          startInput.focus();
        });
      }

      function closeCustomRangeModal(restoreValues) {
        if (!customRangeModal || !customRangeModal.classList.contains('open')) return;
        customRangeModal.classList.remove('open');
        customRangeModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove(
          isAuditForm ? 'audit-custom-range-open' : 'report-custom-range-open',
        );
        if (restoreValues) {
          startInput.value = modalStartValue;
          endInput.value = modalEndValue;
          updateLimits();
          updateActivePreset();
          validateRange(false);
        }
        if (modalReturnFocus && typeof modalReturnFocus.focus === 'function')
          modalReturnFocus.focus();
      }

      /** Keeps ordered start and end dates within each other's input limits. */
      function updateLimits() {
        if (isReportsForm) return;
        var ordered = !startInput.value || !endInput.value || startInput.value <= endInput.value;
        if (ordered) {
          endInput.min = startInput.value;
          startInput.max = endInput.value;
        } else {
          endInput.removeAttribute('min');
          startInput.removeAttribute('max');
        }
      }

      /** Reflects the current date values in the preset buttons' pressed state. */
      function updateActivePreset() {
        if (!presetButtons.length || isReportsForm) return;
        var start = startInput.value;
        var end = endInput.value;
        var today = businessToday();
        var todayValue = localDateString(today);
        var last7Start = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 6);
        var monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
        var lastMonthEnd = new Date(today.getFullYear(), today.getMonth(), 0);
        var lastMonthStart = new Date(lastMonthEnd.getFullYear(), lastMonthEnd.getMonth(), 1);
        var matchingPreset =
          presetButtons.find(function (button) {
            var preset = button.dataset.rangePreset;
            return (
              (preset === 'today' && start === todayValue && end === todayValue) ||
              (preset === 'last7' && start === localDateString(last7Start) && end === todayValue) ||
              (preset === 'month' && start === localDateString(monthStart) && end === todayValue) ||
              (preset === 'lastmonth' &&
                start === localDateString(lastMonthStart) &&
                end === localDateString(lastMonthEnd))
            );
          }) || null;
        var keepCustomOpen =
          isAuditForm &&
          customRangeModal &&
          customRangeModal.classList.contains('open') &&
          customButton &&
          customButton.getAttribute('aria-pressed') === 'true';
        if (!matchingPreset && (start || end || keepCustomOpen))
          matchingPreset = customButton || null;
        setPressed(presetButtons, matchingPreset);
      }

      /** Validates date order and required custom dates, updating inline feedback. */
      function validateRange(showMessage) {
        var customSelected = isAuditForm
          ? customButton && customButton.getAttribute('aria-pressed') === 'true'
          : isReportsForm && periodSelect && periodSelect.value === 'custom';
        var validateDates = !isReportsForm || customSelected;
        var invalid =
          validateDates &&
          Boolean(startInput.value && endInput.value && startInput.value > endInput.value);
        var missingCustomDate = !!customSelected && (!startInput.value || !endInput.value);
        var message = invalid
          ? 'The end date must be on or after the start date.'
          : missingCustomDate
            ? 'Choose both a start and an end date for a custom range.'
            : '';
        var dateOrderMessage = invalid && showMessage ? message : '';
        startInput.setCustomValidity(dateOrderMessage);
        endInput.setCustomValidity(dateOrderMessage);
        startInput.setAttribute('aria-invalid', invalid ? 'true' : 'false');
        endInput.setAttribute('aria-invalid', invalid ? 'true' : 'false');
        updateLimits();

        var alert = customRangeModal
          ? customRangeModal.querySelector('[data-range-error]')
          : form.querySelector('.date-range-alert');
        if (message && showMessage) {
          if (!alert) {
            alert = document.createElement('p');
            alert.className = 'form-note date-range-alert';
            alert.setAttribute('role', 'alert');
            if (customRangeModal)
              customRangeModal.querySelector('.audit-custom-range-card').appendChild(alert);
            else if (presetShell) presetShell.parentElement.appendChild(alert);
            else form.appendChild(alert);
          }
          alert.textContent = message;
          alert.hidden = false;
        } else if (!message && alert) {
          alert.hidden = true;
          alert.textContent = '';
        }
        return !invalid && !missingCustomDate;
      }

      /** Applies a named date preset or opens the custom-range controls. */
      function applyPreset(preset) {
        var end = businessToday();
        var start = new Date(end.getTime());

        if (preset === 'last7') {
          start.setDate(start.getDate() - 6);
        } else if (preset === 'month') {
          start = new Date(end.getFullYear(), end.getMonth(), 1);
        } else if (preset === 'lastmonth') {
          end = new Date(end.getFullYear(), end.getMonth(), 0);
          start = new Date(end.getFullYear(), end.getMonth(), 1);
        } else if (preset === 'custom') {
          setPressed(presetButtons, customButton || null);
          if (customRangeModal) openCustomRangeModal(customButton);
          else {
            setCustomRangeVisible(true);
            startInput.focus();
          }
          return;
        } else if (preset !== 'today') {
          return;
        }

        startInput.value = localDateString(start);
        endInput.value = localDateString(end);
        [startInput, endInput].forEach(function (input) {
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        setPressed(
          presetButtons,
          presetButtons.find(function (button) {
            return button.dataset.rangePreset === preset;
          }) || null,
        );

        if (form.dataset.dateRangeForm === 'sales') {
          var target = new URL(form.action, window.location.href);
          target.search = '';
          target.searchParams.set('page', 'sales');
          target.searchParams.set('sales_range', preset);
          target.searchParams.set('date_from', startInput.value);
          target.searchParams.set('date_to', endInput.value);
          var periodInput = form.querySelector('input[name="period"]');
          if (periodInput && periodInput.value)
            target.searchParams.set('period', periodInput.value);
          window.location.href = target.href;
        } else if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      }

      startInput.addEventListener('change', function () {
        validateRange(false);
        updateActivePreset();
      });
      endInput.addEventListener('change', function () {
        validateRange(false);
        updateActivePreset();
      });

      presetButtons.forEach(function (button) {
        button.addEventListener('click', function () {
          applyPreset(button.dataset.rangePreset);
        });
      });

      form.addEventListener('submit', function (event) {
        if (validateRange(true)) return;
        event.preventDefault();
        if (customRangeModal) {
          if (!customRangeModal.classList.contains('open')) openCustomRangeModal(customButton);
          if (startInput.value && endInput.value) endInput.reportValidity();
          else (!startInput.value ? startInput : endInput).focus();
        } else {
          endInput.reportValidity();
        }
      });

      if (customRangeModal) {
        customRangeModal.querySelectorAll('[data-range-close]').forEach(function (button) {
          button.addEventListener('click', function () {
            closeCustomRangeModal(true);
          });
        });
        customRangeModal.addEventListener('click', function (event) {
          if (event.target === customRangeModal) closeCustomRangeModal(true);
        });
        customRangeModal.addEventListener('keydown', function (event) {
          if (event.key !== 'Tab') return;
          var focusable = Array.from(
            customRangeModal.querySelectorAll('button:not(:disabled),input:not(:disabled)'),
          ).filter(function (element) {
            return element.getClientRects().length > 0;
          });
          if (!focusable.length) return;
          var first = focusable[0];
          var last = focusable[focusable.length - 1];
          if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
          } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
          }
        });
        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') closeCustomRangeModal(true);
        });
      }

      updateLimits();
      updateActivePreset();
      setCustomRangeVisible(false);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeDateRanges, { once: true });
  } else {
    initializeDateRanges();
  }
})();
