/**
 * Client-side validation (mirrors the server rules) + live purchase total.
 * Server-side validation is still authoritative.
 */
(function () {
  'use strict';

  function message(input) {
    var label = input.dataset.label || input.name;
    var v = input.value.trim();
    if (input.required && v === '') return label + ' is required.';
    if (v === '') return '';
    if (input.type === 'number' && isNaN(Number(v))) return label + ' must be a number.';
    if (input.hasAttribute('data-integer') && !/^-?\d+$/.test(v)) return label + ' must be a whole number.';
    if (input.hasAttribute('data-positive') && Number(v) <= 0) return label + ' must be greater than 0.';
    if (input.name === 'price' && !/^\d+(\.\d{1,3})?$/.test(v)) return label + ' may have at most 3 decimal places.';
    if (input.min !== '' && Number(v) < Number(input.min)) return label + ' must be at least ' + input.min + '.';
    if (input.max !== '' && Number(v) > Number(input.max)) return label + ' must not exceed ' + input.max + '.';
    if (input.minLength > 0 && v.length < input.minLength) return label + ' must be at least ' + input.minLength + ' characters.';
    if (input.pattern && !new RegExp('^(?:' + input.pattern + ')$').test(v)) return label + ' has an invalid format.';
    if (input.dataset.match) {
      var other = input.form.querySelector('[name="' + input.dataset.match + '"]');
      if (other && other.value !== input.value) return 'Passwords do not match.';
    }
    return '';
  }

  function show(input, msg) {
    var field = input.closest('.field');
    var slot = input.form.querySelector('[data-error-for="' + input.name + '"]');
    if (slot) slot.textContent = msg;
    if (field) field.classList.toggle('has-error', msg !== '');
    input.setAttribute('aria-invalid', msg !== '' ? 'true' : 'false');
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var inputs = form.querySelectorAll('input:not([type=hidden])');
    inputs.forEach(function (input) {
      input.addEventListener('blur', function () { show(input, message(input)); });
      input.addEventListener('input', function () {
        if (input.closest('.field.has-error')) show(input, message(input));
      });
    });
    form.addEventListener('submit', function (e) {
      var firstInvalid = null;
      inputs.forEach(function (input) {
        if (input.disabled) return;
        var msg = message(input);
        show(input, msg);
        if (msg && !firstInvalid) firstInvalid = input;
      });
      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.focus();
      }
    });
  });

  // Live total on the purchase page
  var qty = document.querySelector('input[data-price]');
  var total = document.querySelector('[data-total]');
  if (qty && total) {
    var update = function () {
      var q = parseInt(qty.value, 10);
      var milli = Math.round(parseFloat(qty.dataset.price) * 1000);
      if (!(q > 0)) { total.textContent = '—'; return; }
      var t = (milli * q / 1000).toFixed(3).replace(/0$/, '');
      total.textContent = '$' + t;
    };
    qty.addEventListener('input', update);
    update();
  }
})();
