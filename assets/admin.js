document.addEventListener('submit', function (e) {
  var m = e.target.getAttribute('data-confirm');
  if (m && !confirm(m)) { e.preventDefault(); return; }
  var b = e.target.querySelector('button:not([type=button])');
  if (b && e.target.method === 'post') setTimeout(function () { b.disabled = true; }, 0); // দুইবার চাপ আটকায়
});
document.addEventListener('click', function (e) {
  if (e.target.closest('[data-print]')) print();
  var m = e.target.closest('[data-more]');
  if (m) { var its = m.parentNode.querySelector('.its'), n = its.lastElementChild.cloneNode(true); n.querySelectorAll('input,select').forEach(function (x) { x.value = ''; }); its.appendChild(n); }
  var b = e.target.closest('.burger');
  if (b) b.setAttribute('aria-expanded', document.body.classList.toggle('open'));
  else if (!e.target.closest('.side')) document.body.classList.remove('open');
});
addEventListener('pageshow', function () { document.querySelectorAll('button:disabled').forEach(function (b) { b.disabled = false; }); });
