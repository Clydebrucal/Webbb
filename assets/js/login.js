/** Adds password visibility, Caps Lock feedback, and duplicate-submit protection. */
(function () {
  var form = document.getElementById('loginForm');
  var emailInput = document.getElementById('loginEmail');
  var password = document.getElementById('loginPassword');
  var togglePassword = document.getElementById('toggleLoginPassword');
  var toggleLabel = togglePassword
    ? togglePassword.querySelector('.login-password-toggle-label')
    : null;
  var capsWarning = document.getElementById('loginCapsWarning');
  var submitButton = document.getElementById('loginSubmit');
  var submitLabel = submitButton ? submitButton.querySelector('.login-submit-label') : null;

  if (!form || !emailInput || !password || !togglePassword || !capsWarning || !submitButton) return;

  /** Shows the Caps Lock hint when keyboard state is available. */
  function updateCapsWarning(event) {
    if (!event || typeof event.getModifierState !== 'function') return;
    capsWarning.hidden = !event.getModifierState('CapsLock');
  }

  togglePassword.addEventListener('click', function () {
    var revealing = password.type === 'password';
    password.type = revealing ? 'text' : 'password';
    togglePassword.setAttribute('aria-pressed', revealing ? 'true' : 'false');
    togglePassword.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
    if (toggleLabel) toggleLabel.textContent = revealing ? 'Hide' : 'Show';
    password.focus();
  });

  ['keydown', 'keyup'].forEach(function (eventName) {
    password.addEventListener(eventName, updateCapsWarning);
  });
  password.addEventListener('blur', function () {
    capsWarning.hidden = true;
  });
  password.addEventListener('focus', function (event) {
    updateCapsWarning(event);
  });

  form.addEventListener('submit', function () {
    if (submitButton.disabled) return;
    form.setAttribute('aria-busy', 'true');
    submitButton.disabled = true;
    submitButton.setAttribute('aria-busy', 'true');
    if (submitLabel) submitLabel.textContent = 'Signing in…';
  });
})();
