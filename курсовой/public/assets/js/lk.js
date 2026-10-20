(function () {
  'use strict';
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (event) {
      if (!window.confirm(el.getAttribute('data-confirm') || 'Подтвердить действие?')) event.preventDefault();
    });
  });
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.reportValidity()) event.preventDefault();
    });
  });
})();
