(function () {
  'use strict';
  // Подтверждение действий: <button data-confirm="Текст вопроса?">
  document.addEventListener('click', function (event) {
    var el = event.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) event.preventDefault();
  });
})();
