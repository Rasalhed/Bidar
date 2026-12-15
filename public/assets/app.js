(function () {
  'use strict';
  // Show the pesticide/fertiliser box only for that category.
  var radios = document.querySelectorAll('input[name="category"]');
  var box = document.querySelector('[data-show-for]');
  function sync() {
    if (!box) return;
    var sel = document.querySelector('input[name="category"]:checked');
    box.classList.toggle('show', !!sel && sel.value === box.getAttribute('data-show-for'));
  }
  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();
  // Limit number of selected photos in the browser (server enforces too).
  document.querySelectorAll('input[type=file][data-max]').forEach(function (f) {
    f.addEventListener('change', function () {
      var max = parseInt(f.getAttribute('data-max'), 10);
      if (f.files.length > max) { alert(max + ' max'); f.value = ''; }
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
  if ('serviceWorker' in navigator) {
    var base = document.querySelector('link[rel=manifest]').getAttribute('href').replace(/\/manifest\.webmanifest$/, '');
    navigator.serviceWorker.register(base + '/sw.js').catch(function () {});
  }
})();
