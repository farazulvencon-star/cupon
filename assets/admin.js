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
  // ৩ ডট: ফোনে মেনু খোলে, বড় পর্দায় লুকায়; পছন্দটা মনে থাকে
  if (e.target.closest('.burger')) {
    if (matchMedia('(max-width:900px)').matches) document.body.classList.toggle('open');
    else document.cookie = 'navoff=' + (document.body.classList.toggle('navoff') ? 1 : 0) + ';path=/admin;max-age=31536000;samesite=strict';
  } else if (!e.target.closest('.side')) document.body.classList.remove('open');
});
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.body.classList.remove('open'); });
var on = document.querySelector('.side .on'), sd = document.querySelector('.side'); if (on && sd && on.offsetTop > sd.clientHeight - 60) sd.scrollTop = on.offsetTop - 120;
addEventListener('pageshow', function () { document.querySelectorAll('button:disabled').forEach(function (b) { b.disabled = false; }); });
// ফোনে বাড়তি ফিল্টার গুটিয়ে রাখে; কোনো ফিল্টার দেওয়া থাকলে খোলা থাকে
document.querySelectorAll('form.find:not([method=post])').forEach(function (f) {
  var x = [].slice.call(f.querySelectorAll('.f')).slice(1); if (x.length < 2) return;
  var b = document.createElement('button'); b.type = 'button'; b.className = 'ghost morebtn'; b.textContent = 'আরও ফিল্টার';
  b.onclick = function () { f.classList.toggle('fold'); }; f.classList.add('can'); f.insertBefore(b, f.querySelector('button'));
  if (!x.some(function (l) { return l.querySelector('input,select').value; })) f.classList.add('fold');
});
