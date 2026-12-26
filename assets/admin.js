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
// ব্যানার: তালিকায় আসল চেহারা, আর এডিট করার সময় সঙ্গে সঙ্গে বদল
document.querySelectorAll('.bshow').forEach(function (e) { e.innerHTML = bannerHtml(JSON.parse(e.dataset.b), '../'); });
document.querySelectorAll('.bform').forEach(function (f) {
  var url = '', up = function () {
    var v = function (n) { return f.querySelector('[name=' + n + ']'); }, p = f.querySelector('.bprev'), file = v('image').files[0], no = v('noimg');
    if (url) URL.revokeObjectURL(url); url = '';
    p.innerHTML = bannerHtml({ title: v('title').value || 'বড় লেখা এখানে', sub: v('sub').value, color: v('color').value, art: v('art').value, link: v('link').value, image: file || no && no.checked ? '' : f.dataset.image }, '../');
    if (file) { url = URL.createObjectURL(file); p.innerHTML = '<img alt="">'; p.firstChild.src = url; }
  };
  up(); f.addEventListener('input', up); f.addEventListener('change', up);
});
// রিচার্জের অপেক্ষমাণ পাতা মিনিটে একবার নিজে নতুন হয়; কেউ কিছু লিখতে থাকলে হয় না
if (document.querySelector('[data-auto]')) setInterval(function () {
  if (document.hidden || document.querySelector('.rc details[open]') || /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) || document.querySelector('button:disabled')) return;
  location.reload();
}, 60000);
// নোটিফিকেশনে ছবি বাছলে পপ আপের ঘরে নিজে টিক পড়ে; না চাইলে তুলে দেওয়া যায়
(function () { var f = document.getElementById('nform'); if (f) f.querySelector('[name=image]').addEventListener('change', function () { if (this.files.length) f.querySelector('[name=pop]').checked = true; }); })();
