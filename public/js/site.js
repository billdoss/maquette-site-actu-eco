document.addEventListener('click', function (e) {
  var t = e.target.closest('[data-menu-toggle]');
  if (t) {
    var nav = document.querySelector('.nav');
    var open = nav.classList.toggle('open');
    t.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  var c = e.target.closest('[data-confirm]');
  if (c && !window.confirm(c.getAttribute('data-confirm'))) e.preventDefault();
  var cp = e.target.closest('[data-copy]');
  if (cp) {
    navigator.clipboard && navigator.clipboard.writeText(cp.getAttribute('data-copy'));
    var old = cp.textContent; cp.textContent = 'Copié !'; setTimeout(function () { cp.textContent = old; }, 1500);
  }
});
