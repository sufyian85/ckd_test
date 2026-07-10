// Shared front-end behaviour. Vanilla JS, no framework/build step.
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('.app-shell__nav-toggle');
  var nav = document.querySelector('.app-shell__nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Auto-dismiss flash messages after a few seconds.
  document.querySelectorAll('.flash').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity 0.4s ease';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 400);
    }, 5000);
  });

  // Generic confirm-before-delete for any [data-confirm] form/button.
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });
});
