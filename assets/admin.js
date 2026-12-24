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
// ড্রয়ের নিয়ম: শতাংশ লিখলে কত ড্রতে একবার, আর সংখ্যা লিখলে কত শতাংশ, সঙ্গে সঙ্গে দেখায়
function eq(f) {
  var bn = function (s) { return String(s).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
  var x = f.querySelector('[name="c[]"]').value.replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }).replace(/[%,\s]/g, ''), u = f.querySelector('[name="u[]"]').value, n = u === 'n', v = +x, t = ''; f.dataset.u = u;
  var com = function (k) { return bn(String(k).replace(/\B(?=(\d{3})+(?!\d))/g, ',')); };
  if (u === 'all') t = 'বড় কোনো পুরস্কার না উঠলে প্রতি ড্রতে এটা উঠবে।'; else if (u === 'date') { t = 'অন্য কোনো দিন উঠবে না। কাস্টমার অ্যাপে এই তারিখ দেখবে।'; var d = f.querySelectorAll('.dts input'), z = d[d.length - 1]; if (z.value) { z = z.cloneNode(); z.value = ''; z.removeAttribute('value'); d[0].parentNode.appendChild(z); } }
  else if (x !== '' && !isNaN(v)) t = v === 0 ? (n ? '' : 'কখনো হবে না') : n ? (v >= 1 ? '= প্রতি ড্রতে ' + bn((100 / v).toFixed(7).replace(/0+$/, '').replace(/\.$/, '')) + '% সম্ভাবনা' : '') : v >= 100 ? '= প্রতি ড্রতেই হবে' : v > 50 ? '' : '= গড়ে প্রায় ' + com(Math.round(100 / v)) + ' ড্রতে একবার';
  f.querySelector('.eq').textContent = t;
}
document.querySelectorAll('.rules fieldset').forEach(function (f) { eq(f); ['input', 'change'].forEach(function (k) { f.addEventListener(k, function () { eq(f); }); }); });
