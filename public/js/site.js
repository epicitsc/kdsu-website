/* KDSU site script – small progressive enhancements only.
   The site works fully without JavaScript. Loaded as an external file so the
   Content-Security-Policy can forbid inline scripts. */
(function () {
  'use strict';

  // Mobile menu + dropdowns (<details>): close with Escape, when clicking
  // outside, or after choosing a link; keep aria-expanded in sync.
  var menus = document.querySelectorAll('details.mnav, details.dd-wrap');
  function closeAll(except) {
    menus.forEach(function (d) {
      if (d !== except && d.open) { d.open = false; }
    });
  }
  menus.forEach(function (d) {
    var summary = d.querySelector('summary');
    if (summary) { summary.setAttribute('aria-expanded', d.open ? 'true' : 'false'); }
    d.addEventListener('toggle', function () {
      if (summary) { summary.setAttribute('aria-expanded', d.open ? 'true' : 'false'); }
      if (d.open) { closeAll(d); }
    });
    d.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { d.open = false; });
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    menus.forEach(function (d) {
      if (d.open) {
        d.open = false;
        var s = d.querySelector('summary');
        if (s) { s.focus(); }
      }
    });
  });
  document.addEventListener('click', function (e) {
    menus.forEach(function (d) {
      if (d.open && !d.contains(e.target)) { d.open = false; }
    });
  });

  // Register-interest form: JavaScript check token (bots that do not run JS are flagged).
  document.querySelectorAll('form[data-register]').forEach(function (form) {
    var t = form.querySelector('input[name="_t"]');
    var js = form.querySelector('input[name="_js"]');
    if (t && js) { js.value = t.value.split('').reverse().join(''); }
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.setAttribute('aria-busy', 'true'); }
    });
  });
})();
