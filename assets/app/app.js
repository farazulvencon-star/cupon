(function () {
var $ = function (s) { return document.querySelector(s); };
var P = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">';
var I = {
  home: P + '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/></svg>',
  card: P + '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6 15h5"/></svg>',
  list: P + '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/></svg>',
  user: P + '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.5 3.5-7 8-7s8 2.5 8 7"/></svg>',
  cart: P + '<path d="M2 3h3l2.5 12h11L21 7H6"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>',
  back: P + '<path d="M20 12H4M11 5l-7 7 7 7"/></svg>',
  plus: P + '<path d="M12 4.5v15M4.5 12h15"/></svg>',
  grid: P + '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><circle cx="17" cy="17" r="3.5"/></svg>',
  tick: P + '<path d="M2.5 8V6.5h19V8a4 4 0 000 8v1.5h-19V16a4 4 0 000-8zM14.5 7v2.5M14.5 11v2M14.5 14.5V17M6.5 12h4"/></svg>',
  truck: P + '<path d="M2.5 5.5h11v11h-11zM13.5 9h4l4 4v3.5h-8"/><circle cx="7" cy="17.5" r="2" fill="#fff"/><circle cx="17" cy="17.5" r="2" fill="#fff"/></svg>',
  cash: P + '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.8"/><path d="M6 9.5v5M18 9.5v5"/></svg>',
  cup: P + '<path d="M7 3.5h10V10a5 5 0 01-10 0zM7 5.5H3.5C3.5 9 5 10.5 7.3 10.5M17 5.5h3.5c0 3.5-1.5 5-3.800 5M12 15v3.5M8 20.5h8"/></svg>',
  find: P + '<circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>',
  heart: P + '<path d="M12 20S3.5 15 3.5 8.8A4.6 4.6 0 0112 6.5a4.6 4.6 0 018.5 2.3C20.5 15 12 20 12 20z"/></svg>',
  shop: P + '<path d="M4 10v10h16V10M3 9l2-5h14l2 5a3 3 0 01-6 0 3 3 0 01-6 0 3 3 0 01-6 0zM10 20v-5h4v5"/></svg>',
  bell: P + '<path d="M6 16V10.5a6 6 0 0112 0V16l2 2.5H4zM10 21.5h4"/></svg>',
  gift: P + '<rect x="3.5" y="11" width="17" height="10"/><path d="M2.5 7h19v4h-19zM12 7v14M12 7S7 7 7 4.5 11 3 12 7zM12 7s5 0 5-2.5S13 3 12 7z"/></svg>',
  fb: P + '<path d="M15 3h-1.5A4.5 4.5 0 009 7.5V10H6.5v4H9v7h4v-7h2.7l.8-4H13V8a1 1 0 011-1h2V3z"/></svg>',
  phone: P + '<path d="M5 3h4l2 5-2.5 2a12 12 0 005.5 5.5l2-2.5 5 2v4a2 2 0 01-2 2A16 16 0 013 5a2 2 0 012-2z"/></svg>',
  chat: P + '<path d="M4 20l1.3-4A8 8 0 118 18.7zM8.5 10.5h7M8.5 13.5h4"/></svg>',
  info: P + '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.1"/></svg>',
  out: P + '<path d="M10 4H5v16h5M9 12h11M16 8l4 4-4 4"/></svg>',
  mob: P + '<rect x="6.5" y="2.5" width="11" height="19" rx="2.500"/><path d="M12.700 7l-2.700 4.800h4L11.300 16.600"/></svg>',
  play: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.500v13l11-6.500z"/></svg>',
  clock: P + '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.300l3.500 2"/></svg>',
  star: P + '<circle cx="12" cy="12" r="9"/><path d="M12 7l1.500 3.200 3.500.5-2.500 2.400.6 3.500L12 14.900l-3.100 1.700.6-3.500L7 10.700l3.500-.5z"/></svg>',
  share: P + '<circle cx="6" cy="12" r="2.600"/><circle cx="17.500" cy="5.500" r="2.600"/><circle cx="17.500" cy="18.500" r="2.600"/><path d="M8.300 10.700l6.900-3.900M8.300 13.300l6.900 3.900"/></svg>',
  dots: '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>'
};
I.heartOn = I.heart.replace('fill="none"', 'fill="var(--plum)"').replace('stroke="currentColor"', 'stroke="var(--plum)"');

function bn(n) { return String(n).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
function tk(n) { return '৳ ' + bn(String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ',')); }
function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
function g4(s) { return s.replace(/([A-Z0-9]{4})(?=[A-Z0-9])/g, '$1 '); }
var MON = 'জানুয়ারি ফেব্রুয়ারি মার্চ এপ্রিল মে জুন জুলাই আগস্ট সেপ্টেম্বর অক্টোবর নভেম্বর ডিসেম্বর'.split(' ');
function day(t) { var p = String(t).slice(0, 10).split('-'); return bn(+p[2]) + ' ' + MON[p[1] - 1] + ' ' + bn(p[0]); }

/* ছবি না থাকলে আঁকা প্যাকেট */
function art(p) {
  if (p.image) return '<img src="' + SERVER + 'media.php?f=' + esc(p.image) + '" alt="" loading="lazy">';
  var a = /^(pouch|bottle|jar|box|bundle),(#[0-9A-F]{6}),(#[0-9A-F]{6})$/i.exec(p.art) || [0, 'box', '#8A7391', '#EDE5EF'];
  var g = a[1] === 'bundle'
    ? '<g transform="translate(66 62) scale(.92)">' + one('bottle', '#2F8F4E', '#D9F27C') + '</g><g transform="translate(136 66) scale(.82)">' + one('jar', '#C2341D', '#FFD9C7') + '</g><g transform="translate(101 70) scale(.98)">' + one('pouch', '#2457A6', '#8FD0F5') + '</g><g transform="translate(152 98) scale(.5)">' + one('box', '#7C9A3B', '#EDF3C9') + '</g>'
    : '<g transform="translate(100 72)">' + one(a[1], a[2], a[3]) + '</g>';
  return '<svg viewBox="0 0 200 140" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect x="-200" y="-200" width="600" height="600" fill="' + a[3] + '" fill-opacity=".28"/><ellipse cx="100" cy="118" rx="56" ry="6" fill="#2B1230" fill-opacity=".13"/>' + g + '</svg>';
}

/* অবস্থা */
var S = { dt: {}, stack: [{ v: 'home' }], cat: 0, q: '', cart: Store.get('cart', {}), fav: Store.get('fav', []), busy: false, mode: 'login', pq: 1, pic: 0 };
function set(k) { return D.boot.settings[k] || ''; }
function on(k) { return set('on_' + k) === '1'; }
function prod(id) { return D.boot.products.filter(function (p) { return p.id === +id; })[0]; }
function items() { return Object.keys(S.cart).map(function (id) { return { p: prod(id), q: S.cart[id] }; }).filter(function (x) { return x.p; }); }
// নিজের কার্ড: অ্যাকাউন্টের গুলো আর এই ফোনে অ্যাক্টিভ করা গুলো একসঙ্গে
function myCards() { var l = D.me.coupons.slice(), has = {}; l.forEach(function (c) { has[c.card_no] = 1; }); Store.get('cards', []).forEach(function (c) { if (!has[c.card_no]) l.push(c); }); return l; }
function pts() { return D.me.points || { total: 0, log: [] }; }
// রেফার লিংক দিয়ে ঢুকলে কোডটা ২৪ ঘণ্টা বা একটা অর্ডার পর্যন্ত মনে থাকে; নিজের কোড নিজের অর্ডারে বসে না
function refNow() { var r = Store.get('ref', null), u = D.me.user; return r && Date.now() - r.at < 864e5 && !(u && u.ref === r.code) ? r.code : ''; }
// পয়েন্ট দিয়ে কুপন: যত পয়েন্ট ততগুলো পর্যন্ত বাছা যায়, পয়েন্ট না থাকলে বন্ধ
function pointPick() {
  var n = Math.max(0, pts().total), o = '<option value="0">' + (n ? 'কয়টি কুপন নেবেন, বাছুন' : 'আপনার কোনো পয়েন্ট নেই') + '</option>';
  if (!n && !on('points')) return '';
  for (var i = 1; i <= Math.min(n, 100); i++) o += '<option value="' + i + '">' + bn(i) + 'টি কুপন (' + bn(i) + ' পয়েন্ট)</option>';
  return '<label for="pn">পয়েন্ট দিয়ে কুপন নিন</label><select id="pn"' + (n ? '' : ' disabled') + '>' + o + '</select><p class="mute">' + (n ? 'জমা আছে ' + bn(n) + ' পয়েন্ট। পয়েন্ট দিয়ে নিলে ওপরে কুপন নম্বর লিখতে হবে না।' : 'পয়েন্ট জমলে এখান থেকে কুপন নেওয়া যাবে। ১ পয়েন্ট = ১টি কুপন।') + '</p>';
}
function pickN() { return $('#pn') ? +$('#pn').value : 0; }
function addState() { var n = pickN(), ok = codeText($('#code').value).length === 12; $('#cb').disabled = !n && !ok; $('#cb').textContent = n ? bn(n) + 'টি কুপন নিন' : 'অ্যাক্টিভ করুন'; }
function refField() { return on('points') ? field('ref', 'রেফার কোড (থাকলে)', refNow(), 'text', 'না থাকলে ফাঁকা রাখুন', 'autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false"') : ''; }
// নিজের কোড: বড় করে, পাশে কপি ও শেয়ার
function myCode() { return '<div class="row"><span class="mute">আমার রেফার কোড</span><b class="cno" id="mycode">' + esc(D.me.user.ref) + '</b></div><div class="ask"><button class="btn line" data-copy="' + esc(D.me.user.ref) + '">কোড কপি</button><button class="btn" data-act="share">শেয়ার করুন</button></div>'; }
function refUrl(id) { return (SERVER || location.origin + location.pathname) + '?ref=' + D.me.user.ref + (id ? '&p=' + id : ''); }
function share(id) {
  if (!D.me.user || !D.me.user.ref) { toast('রেফার লিংক পেতে অ্যাকাউন্ট খুলুন'); S.mode = 'register'; go('plogin'); return; }
  var u = refUrl(id), t = id ? prod(id).name : set('shop_name');
  if (SHELL) shell('share', { text: t + '\n' + u }); else if (navigator.share) navigator.share({ title: t, text: t, url: u }).catch(function () {}); else copy(u, 'লিংক কপি হয়েছে');
}
function offers() { return D.boot.offers || []; }
function rechs() { return D.me.recharges || []; }
var OPS = { gp: ['গ্রামীণফোন'], bl: ['বাংলালিংক'], airtel: ['এয়ারটেল'], robi: ['রবি'], tt: ['টেলিটক'] };
// সিমের লোগো: প্যানেল থেকে আপলোড করা থাকলে সেটা, নইলে অ্যাপের সঙ্গে দেওয়াটা
function opIcon(k) { var f = (D.boot.op_logos || {})[k]; return OPS[k] ? '<i class="opi pic"><img src="' + SERVER + (f ? 'media.php?f=' + esc(f) : 'assets/app/op/' + k + '.png') + '" alt=""></i>' : '<i class="opi all">' + I.mob + '</i>'; }
// নামে শুধু সংখ্যা লিখলে "৫০০ টাকা রিচার্জ" দেখায়
function ofrName(o) { return /^[0-9০-৯]+$/.test(o.title) ? bn(o.title) + ' টাকা রিচার্জ' : o.title; }
function isSeller() { return D.me.sellers.some(function (s) { return s.ledger; }); }
function draws() { return D.boot.draws || []; }
function myWins() { var m = {}; myCards().forEach(function (c) { m[c.card_no] = 1; }); return draws().filter(function (d) { return d.winners.some(function (w) { return m[w.card_no]; }); }); }
function live(c) { return c.live !== undefined ? c.live : c.status !== 'blocked' && new Date(c.expires_at.replace(' ', 'T') + '+06:00') > new Date(); }
function left(c) { var h = (new Date(c.expires_at.replace(' ', 'T') + '+06:00') - new Date()) / 36e5; return h >= 48 ? 'আর ' + bn(Math.floor(h / 24)) + ' দিন' : h >= 1 ? 'আর ' + bn(Math.floor(h)) + ' ঘণ্টা' : 'আর ১ ঘণ্টারও কম'; }
function renewTip() { return on('coupon') && myCards().some(live) ? '<p class="demo" style="margin-top:0"><b>মেয়াদ বাড়াতে চান?</b> মেয়াদ শেষ হওয়ার আগে একই মোবাইল নম্বরে নতুন কুপন যুক্ত করুন। আপনার সব চালু কার্ডও সেদিন থেকে নতুন করে ' + bn(set('coupon_days')) + ' দিন চলবে। একটি কার্ড সর্বোচ্চ ৩৬৫ দিন চলে।</p>' : ''; }
function count() { return items().reduce(function (s, x) { return s + x.q; }, 0); }
function sum() { return items().reduce(function (s, x) { return s + x.q * x.p.price; }, 0); }
function ptSum() { return items().reduce(function (s, x) { return s + x.q * (x.p.points || 0); }, 0); }
// ডেলিভারি চার্জ: পণ্যে আলাদা না থাকলে সাধারণটা। "একবারই" পণ্যগুলোর সবচেয়ে বেশিটা একবার, আর "আলাদা" পণ্যেরটা বাড়তি যোগ (সার্ভারে order_fee-তেও একই হিসাব)
function feeOf(p) { return p.fee === null || p.fee === undefined ? +set('delivery_fee') || 0 : p.fee; }
function feeOne() { return items().reduce(function (m, x) { return x.p.fee_each ? m : Math.max(m, feeOf(x.p)); }, 0); }
function fee() { return items().reduce(function (s, x) { return s + (x.p.fee_each ? feeOf(x.p) : 0); }, feeOne()); }
function feeNote() {
  var l = items(), e = l.filter(function (x) { return x.p.fee_each && feeOf(x.p); });
  return l.length < 2 ? '' : e.length ? '<p class="mute">আলাদা চার্জ: ' + e.map(function (x) { return esc(x.p.name) + ' ' + tk(feeOf(x.p)); }).join(', ') + (feeOne() ? '। বাকিগুলো একসঙ্গে ' + tk(feeOne()) : '') + '</p>'
    : l.some(function (x) { return feeOf(x.p) !== feeOne(); }) ? '<p class="mute">একসঙ্গে নিলে সবচেয়ে বেশি ডেলিভারি চার্জটা একবারই লাগে।</p>' : '';
}
function change(id, n) {
  var p = prod(id), v = (S.cart[id] || 0) + n, max = p && p.stock !== null ? Math.min(99, p.stock) : 99;
  var hit = v > max; if (hit) v = max;
  if (v <= 0) delete S.cart[id]; else S.cart[id] = v;
  Store.set('cart', S.cart); return !hit;
}
var NEED = { plogin: 1, sellers: 1, sellerform: 1, ledger: 1, profile: 1, delme: 1 }; // শুধু এগুলোতে লগইন লাগে

/* চলাচল */
function cur() { return S.stack[S.stack.length - 1]; }
/* কম্পিউটারে ওয়েবসাইটের চেহারা: ব্রাউজার যথেষ্ট চওড়া হলে, আর Android অ্যাপের ভেতরে না হলে। ফোনে কিছুই বদলায় না। সাজ web.css-এ */
var WQ = window.matchMedia ? matchMedia('(min-width:960px)') : { matches: false }, WIDE = false;
function wideSet() { WIDE = !SHELL && WQ.matches; document.documentElement.classList.toggle('web', WIDE); if ('scrollRestoration' in history) history.scrollRestoration = WIDE ? 'manual' : 'auto'; }
wideSet(); if (WQ.addEventListener) WQ.addEventListener('change', function () { keep(); wideSet(); if (D.boot) { cur().y = 0; closeMenu(); render(); } });
function scr() { return WIDE ? document.scrollingElement : $('main'); }
// ব্রাউজারের পেছনে-সামনে বাটন: প্রতিটা পাতা আলাদা ধাপ
function hist(push) { if (!WIDE) return; try { history[push ? 'pushState' : 'replaceState']({ s: S.stack }, ''); } catch (e) {} }
window.addEventListener('popstate', function (e) { if (!WIDE || !D.boot || !e.state || !e.state.s) return; clear(); popClose(); S.stack = e.state.s; S.pq = 1; S.pic = 0; render(); });
function keep() { var m = scr(); if (m) cur().y = m.scrollTop; }
function clear() { var t = $('.toast'); if (t) t.remove(); }
function go(v, a) { clear(); keep(); hist(); if (v === 'product') { S.pq = 1; S.pic = 0; } if (v === 'draws' || v === 'winners') { S.pzAt = 0; S.dt = {}; } S.stack.push({ v: v, a: a }); hist(1); render(); refresh(); if (v === 'draws' || v === 'winners') live2(); }
function tab(v) { clear(); if (WIDE) { keep(); hist(); if (v === 'home') { S.q = ''; S.cat = 0; } } S.stack = v === 'home' ? [{ v: 'home' }] : [{ v: 'home' }, { v: v }]; hist(1); render(); refresh(); }
function back() { clear(); if (popClose() || closeMenu()) return true; if (S.stack.length > 1) { S.stack.pop(); hist(1); render(); } else return false; return true; }
window.appBack = back; // অ্যান্ড্রয়েডের ব্যাক বাটন এটা ডাকে; false পেলে অ্যাপ বন্ধ হয়
var tt; function toast(m) { clear(); var e = document.createElement('div'); e.className = 'toast'; e.setAttribute('role', 'status'); e.textContent = m; document.body.appendChild(e); clearTimeout(tt); tt = setTimeout(function () { e.remove(); }, 2600); }
/* নিজে নিজে আপডেট: প্যানেলে কিছু বদলালে খোলা পাতাতেই চলে আসে, রিফ্রেশ লাগে না */
// কেউ লিখতে থাকলে, মেনু খোলা থাকলে বা ভিডিও চললে পাতা নড়ে না; সেটা শেষ হলে পরের বারে বদলায়
function calm() { return !$('.pop,.adp') && !S.busy && !$('.yt iframe') && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName); }
function redraw() {
  if (cur().v === 'rbuy') return; // টাকা পাঠানোর মাঝখানে দাম বা নম্বর বদলে যাওয়া ঠিক না
  if (!calm()) { S.stale = 1; return; }
  S.stale = 0; keep();
  var all = function (q) { return Array.prototype.slice.call(document.querySelectorAll(q)); }, form = {}, side = {};
  all('main input,main textarea,main select').forEach(function (e) { if (e.id && e.id !== 'q' && (e.tagName === 'SELECT' ? e.selectedIndex > 0 : e.value !== e.defaultValue)) form[e.id] = e.value; }); // শুধু ইউজারের লেখা
  var open = all('main details').map(function (d) { return d.open; }); ['.chips', '.ops'].forEach(function (q) { if ($(q)) side[q] = $(q).scrollLeft; });
  render(); all('.ofr').forEach(function (e) { e.style.animation = 'none'; });
  Object.keys(form).forEach(function (id) { var e = $('#' + id); if (e && !e.disabled) { e.value = form[id]; if (e.tagName === 'SELECT' && e.selectedIndex < 0) e.selectedIndex = 0; } });
  var now = all('main details'); if (now.length === open.length) now.forEach(function (d, i) { d.open = open[i]; }); Object.keys(side).forEach(function (q) { if ($(q)) $(q).scrollLeft = side[q]; });
  if ($('#cb')) addState(); if (cur().y) scr().scrollTop = cur().y;
}
function resync() { Api.sync().then(function (ch) { if (ch) redraw(); }); }
// দোকানের তথ্য আনে; সত্যিই কিছু বদলালে তবেই পাতা আবার আঁকে
function live2() { var was = JSON.stringify(D.boot); return Api.boot().then(function () { if (JSON.stringify(D.boot) !== was) { theme(); redraw(); } }, function () {}); }
function refresh() {
  resync(); var old = D.me.notes.reduce(function (m, n) { return Math.max(m, n.id); }, 0); var was = JSON.stringify(D.me);
  return Api.state().then(function () {
    S.fresh = 1; var nw = D.me.notes.filter(function (n) { return !n.seen && !n.pop && n.id > old; }); if (nw.length && old && cur().v !== 'notes' && !S.busy) toast('নতুন নোটিফিকেশন: ' + nw[0].title);
    if (JSON.stringify(D.me) !== was) redraw(); pushReg();
  }, function (e) { if (e.login) { redraw(); Api.state().catch(function () {}); } });
}
/* পপ আপ নোটিফিকেশন: ইউজার কেটে দিলে এই ফোনে আর আসে না। কিছু লেখা বা টাকা পাঠানোর মাঝখানে আসে না */
var FORMS = { checkout: 1, rbuy: 1, add: 1, find: 1, profile: 1, delme: 1, sellerform: 1, plogin: 1, unique: 1, done: 1 }, popWait = 0;
function popClose() {
  var e = $('.adp'); if (!e) return false; Store.set('popseen', Store.get('popseen', []).concat(+e.dataset.n).slice(-100)); e.remove(); return true;
}
function popTry() {
  if (popWait || !S.fresh || document.hidden || $('#splash') || !calm() || FORMS[cur().v] || (NEED[cur().v] && !D.token)) return;
  var seen = Store.get('popseen', []), n = D.me.notes.filter(function (x) { return x.pop && seen.indexOf(x.id) < 0; })[0]; if (!n) return;
  var show = function (img) {
    popWait = 0; if ($('#splash') || !calm() || FORMS[cur().v] || !D.me.notes.some(function (x) { return x.id === n.id && x.pop; })) return;
    var go = n.link && BANNER_GO[n.link.split(':')[0]] && (n.link !== 'fb' || set('facebook_url')) ? (n.link === 'coupon' ? 'কুপন দেখুন' : BANNER_GO[n.link.split(':')[0]]) : '', e = document.createElement('div');
    e.className = 'adp'; e.dataset.n = n.id; e.setAttribute('role', 'dialog'); e.setAttribute('aria-modal', 'true'); e.setAttribute('aria-label', n.title);
    e.innerHTML = '<div class="adc"><button class="adx" data-act="popx" aria-label="কেটে দিন"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' + (img ? '<img src="' + img + '" alt="">' : '') + '<div class="adt"><b>' + esc(n.title) + '</b>' + (n.body ? '<p>' + esc(n.body) + '</p>' : '') + (go ? '<button class="btn" data-link="' + esc(n.link) + '">' + go + '</button>' : '') + '</div></div>';
    document.body.appendChild(e); $('.adx').focus({ preventScroll: true });
  };
  if (!n.image) return show(''); popWait = 1; var im = new Image(), u = SERVER + 'media.php?f=' + esc(n.image); im.onload = function () { show(u); }; im.onerror = function () { show(''); }; im.src = u;
}
setInterval(popTry, 900);
// ব্যানার, পপ আপ বা নোটিফিকেশনের গন্তব্য; অচেনা হলে false
function goLink(l) {
  var m = String(l || '').split(':');
  if (m[0] === 'cat' && /^\d+$/.test(m[1])) { if (WIDE) { keep(); hist(); } S.cat = +m[1]; S.q = ''; S.stack = [{ v: 'home' }]; hist(1); render(); $('.chips').scrollIntoView(); }
  else if (m[0] === 'pro' && /^\d+$/.test(m[1])) go('product', m[1]);
  else if (m[0] === 'fb') { if (set('facebook_url')) ACT.fb(); }
  else if (l === 'coupon' || l === 'orders') tab(l);
  else if (/^(draws|winners|sellers|tutorials|recharge|rhist|points|mycards|notes)$/.test(l)) go(l); else return false;
  return true;
}
/* ফোনের নোটিফিকেশন (শুধু Android অ্যাপে): ফোনের ঠিকানা সার্ভারে জানায়, লগইন বদলালে আবার জানায় */
var pTok = '', pSent = '', pAsk = 0;
function pushReg() {
  if (!SHELL || !D.boot || !D.boot.push || pAsk) return; pAsk = 1; var who = D.token || 'g';
  (pTok ? Promise.resolve(pTok) : shell('push', { conf: JSON.stringify(D.boot.push) })).then(function (t) { pTok = t; return pSent === who + t ? 0 : Api.call('push', { token: t }).then(function () { pSent = who + t; }); }).then(function () { pAsk = 0; }, function () { pAsk = 0; });
}
// ফোনের নোটিফিকেশনে চাপলে অ্যাপ এটা ডাকে। পপ আপ হলে সেটাই ভেসে ওঠে, নইলে ঠিক পাতাটা খোলে
window.appOpen = function (j) {
  var n; try { n = JSON.parse(j); } catch (e) { return; } if (!n || !n.nid || !D.boot) return; closeMenu(); popClose();
  Api.state().catch(function () {}).then(function () {
    S.fresh = 1; var x = D.me.notes.filter(function (y) { return String(y.id) === String(n.nid); })[0];
    if (x && x.pop && Store.get('popseen', []).indexOf(x.id) < 0) tab('home'); else if (!goLink(n.link)) go('notes');
  });
};
// অ্যাপের কোড বদলালে সুবিধামতো সময়ে নিজে নতুন করে খোলে, আগের পাতাতেই থাকে
function hop() {
  if (SERVER || !calm() || FORMS[cur().v] || (NEED[cur().v] && !D.token)) return;
  try { if (Date.now() - (+sessionStorage.getItem('hop') || 0) < 120000) return; sessionStorage.setItem('hop', Date.now()); keep(); sessionStorage.setItem('stack', JSON.stringify(S.stack)); } catch (e) { return; }
  location.reload();
}
var pulsing = false;
function pulse() {
  if (document.hidden || !D.boot || S.busy || pulsing) return; pulsing = true;
  Api.call('pulse').then(function (p) {
    pulsing = false; var m = D.me.notes.reduce(function (x, n) { return Math.max(x, n.id); }, 0), nb = p.b !== D.boot.rev;
    if (nb) live2(); if (nb || p.m !== m) refresh(); else if (S.stale) redraw();
    if (S.ver && p.v !== S.ver) hop(); S.ver = S.ver || p.v;
  }, function (e) { pulsing = false; if (e.login) refresh(); });
}

/* সাধারণ অংশ */
function badge(n) { return n ? '<span class="badge">' + bn(n) + '</span>' : ''; }
function cartBtn() { return on('shop') ? '<button class="ib" data-go="cart" aria-label="কার্ট">' + I.cart + badge(count()) + '</button>' : ''; }
function bar() { return '<button class="ib" data-go="notes" aria-label="নোটিফিকেশন">' + I.bell + badge(D.me.notes.filter(function (n) { return !n.seen; }).length) + '</button>' + cartBtn() + '<button class="ib" data-act="menu" aria-label="মেনু" aria-haspopup="true">' + I.dots + '</button>'; }
function head(t, sub, right) { return '<header class="top' + (sub ? ' sub' : '') + '">' + (sub ? '<button class="ib" data-back aria-label="পেছনে">' + I.back + '</button>' : '') + '<h1>' + t + '</h1>' + (right === undefined ? (sub ? cartBtn() : bar()) : right) + '</header>'; }
function nav(v) { return '<nav class="nav">' + [['home', 'হোম', 'home', 1], ['coupon', 'কুপন', 'card', on('coupon')], ['orders', 'অর্ডার', 'list', on('shop')], ['account', 'অ্যাকাউন্ট', 'user', 1]].filter(function (x) { return x[3]; }).map(function (x) { return '<button data-tab="' + x[0] + '"' + (v === x[0] ? ' class="on"' : '') + '>' + I[x[2]] + x[1] + '</button>'; }).join('') + '</nav>'; }
function links() {
  return '<button data-go="profile">' + I.user + '<span>প্রোফাইল ও ঠিকানা</span></button>' + (on('points') || pts().total > 0 ? '<button data-go="points">' + I.star + '<span>আমার পয়েন্ট ও রেফার</span><b class="tag gold">' + bn(pts().total) + '</b></button>' : '') + (on('recharge') || rechs().length ? '<button data-go="recharge">' + I.mob + '<span>মোবাইল রিচার্জ</span></button>' : '') + (on('shop') ? '<button data-tab="orders">' + I.list + '<span>আমার অর্ডার</span></button>' : '') + '<button data-go="fav">' + I.heart + '<span>পছন্দের তালিকা</span></button>'
    + (on('coupon') || on('draw') ? '<button data-go="find">' + I.find + '<span>আমার কার্ড খুঁজুন</span></button>' : '') + (on('draw') ? '<button data-go="draws">' + I.gift + '<span>লাকি ড্র</span></button>' : '') + (on('seller') || isSeller() ? '<button data-go="sellers">' + I.shop + '<span>' + (isSeller() ? 'আমার সেলার হিসাব' : 'সেলার রেজিস্ট্রেশন') + '</span></button>' : '')
    + (on('tutorial') ? '<button data-go="tutorials">' + I.play + '<span>টিউটোরিয়াল</span></button>' : '') + (set('facebook_url') ? '<button data-act="fb">' + I.fb + '<span>ফেসবুক পেজ</span></button>' : '') + (set('whatsapp') ? '<button data-act="wa">' + I.chat + '<span>হোয়াটসঅ্যাপে লিখুন</span></button>' : '') + (set('help_text') ? '<button data-go="help">' + I.info + '<span>সাহায্য ও শর্ত</span></button>' : '') + (set('phone') ? '<button data-act="call">' + I.phone + '<span>কল করুন, ' + esc(set('phone')) + '</span></button>' : '') + '<button data-act="privacy">' + I.info + '<span>প্রাইভেসি পলিসি</span></button>';
}
function closeMenu() { var m = $('.pop'); if (m) m.remove(); return !!m; }
function openMenu() { var m = document.createElement('div'); m.className = 'pop'; m.innerHTML = '<div class="menu popin">' + links() + '</div>'; document.body.appendChild(m); }
function empty(t, s, b) { return '<div class="empty"><b>' + t + '</b><span class="mute">' + s + '</span>' + (b || '') + '</div>'; }
var SHOPBTN = '<button class="btn" data-tab="home">প্রোডাক্ট দেখুন</button>';
function price(p) { return '<span class="price">' + tk(p.price) + (p.old_price ? '<s>' + tk(p.old_price) + '</s>' : '') + '</span>'; }
function addBtn(p, c) { return !on('shop') ? '' : p.stock !== null && p.stock <= 0 ? '<button class="btn ' + c + '" disabled>স্টক নেই</button>' : '<button class="btn ' + c + '" data-add="' + p.id + '">কার্টে নিন</button>'; }
function cards(l) { return l.length ? '<div class="grid">' + l.map(function (p) { return '<div class="prod"><button class="pic" data-go="product" data-a="' + p.id + '" aria-label="' + esc(p.name) + '">' + art(p) + '</button><div class="in"><button class="nm" data-go="product" data-a="' + p.id + '">' + esc(p.name) + '</button><small>' + esc(p.unit) + '</small>' + (on('points') && p.points ? '<span class="ptag">' + bn(p.points) + ' পয়েন্ট</span>' : '') + price(p) + addBtn(p, 'sm') + '</div></div>'; }).join('') + '</div>' : empty('কিছু পাওয়া যায়নি', 'অন্য নামে খুঁজুন বা অন্য ক্যাটাগরি দেখুন।'); }
// ব্যানার: একবারে একটাই, নিজে নিজে ঘোরে। শেষে প্রথমটার একটা কপি থাকে, তাই শেষ থেকে শুরুতে যাওয়াও সামনের দিকেই হয়।
function banners() {
  var l = D.boot.banners, n = l.length; if (!n) return '';
  var one = function (b, copy) { var i = bannerHtml(b, SERVER), x = copy ? ' aria-hidden="true" tabindex="-1"' : ''; return b.link ? '<button data-link="' + esc(b.link) + '"' + x + '>' + i + '</button>' : '<div' + x + '>' + i + '</div>'; };
  return '<div class="slider"><div class="banners">' + l.map(function (b) { return one(b); }).join('') + (n > 1 ? one(l[0], 1) : '') + '</div>'
    + (n > 1 ? '<div class="dots">' + l.map(function (b, i) { return '<button data-ban="' + i + '" aria-label="ব্যানার ' + bn(i + 1) + '"></button>'; }).join('') + '</div>' : '') + '</div>';
}
var B = { at: 0, hold: 0, down: false, t: 0 };
function banStep(e) { return e.children.length > 1 ? e.children[1].offsetLeft - e.children[0].offsetLeft : e.clientWidth; }
function banDots() { Array.prototype.forEach.call(document.querySelectorAll('.dots button'), function (d, i) { d.className = i === B.at ? 'on' : ''; if (i === B.at) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); }); }
function banGo(i, smooth) { var e = $('.banners'); if (e) e.scrollTo({ left: i * banStep(e), behavior: smooth ? 'smooth' : 'instant' }); }
function banInit() { var n = D.boot ? D.boot.banners.length : 0; if (!$('.banners')) return; if (B.at >= n) B.at = 0; banGo(B.at); banDots(); }
document.addEventListener('scroll', function (ev) {
  var e = ev.target; if (!e.classList || !e.classList.contains('banners')) return;
  var n = D.boot.banners.length, i = Math.round(e.scrollLeft / banStep(e)); B.at = i % n; banDots();
  clearTimeout(B.t); B.t = setTimeout(function () { if (e.isConnected && n > 1 && !B.down && Math.round(e.scrollLeft / banStep(e)) >= n) banGo(0); }, 140); // কপিতে পৌঁছালে চুপচাপ আসলটায় ফেরে
}, true);
['pointerdown', 'pointerup', 'pointercancel', 'touchend'].forEach(function (k) { document.addEventListener(k, function (e) { if (k === 'pointerdown' ? e.target.closest && e.target.closest('.slider') : B.down) { B.down = k === 'pointerdown' || k === 'pointercancel' && B.down; B.hold = Date.now() + 5000; } if (k === 'touchend') B.down = false; }, true); });
window.addEventListener('resize', function () { banGo(B.at); });
setInterval(function () { // হাত দিলে, মাউস রাখলে, মেনু খোলা থাকলে বা অন্য অ্যাপে গেলে থেমে থাকে
  if ($('#splash')) B.hold = Date.now() + 2400; // শুরুর এনিমেশন সরার পর প্রথম ব্যানার থেকে শুরু
  var e = $('.banners'); if (!e || D.boot.banners.length < 2 || document.hidden || B.down || Date.now() < B.hold || $('.pop,.adp') || $('.slider:hover') && matchMedia('(hover:hover)').matches || $('.slider :focus-visible')) return;
  if (matchMedia('(prefers-reduced-motion:reduce)').matches) return;
  banGo(Math.round(e.scrollLeft / banStep(e)) + 1, true);
}, 2500);
// ব্যানারের নিচের আইকনের সারি; প্যানেলে যা বন্ধ সেটা এখানেও থাকে না
// অর্ডার নিচের বারেও আছে, তাই রিচার্জ চালু থাকলে সারিতে তার জায়গায় রিচার্জ বসে
function tuts() { return D.boot.tutorials || []; }
function video(yt, t) { return '<button class="yt" data-yt="' + esc(yt) + '" data-vt="' + esc(t) + '" aria-label="ভিডিও চালান: ' + esc(t) + '"><img src="https://i.ytimg.com/vi/' + esc(yt) + '/hqdefault.jpg" alt="" loading="lazy"><i>' + I.play + '</i></button>'; }
function quick() {
  var l = [['go', 'cats', 'grid', 'ক্যাটাগরি', D.boot.categories.length, 'c1'], ['tab', 'coupon', 'tick', 'কুপন', on('coupon'), 'c2'], ['go', 'draws', 'cup', 'লাকি ড্র', on('draw'), 'c3'], on('recharge') ? ['go', 'recharge', 'mob', 'রিচার্জ', 1, 'c4'] : ['tab', 'orders', 'list', 'অর্ডার', on('shop'), 'c4'], ['go', 'sellers', 'shop', 'সেলার', on('seller') || isSeller(), 'c5']].filter(function (x) { return x[4]; });
  return l.length > 1 ? '<div class="quick">' + l.map(function (x) { return '<button class="' + x[5] + '" data-' + x[0] + '="' + x[1] + '"><i>' + I[x[2]] + '</i>' + x[3] + '</button>'; }).join('') + '</div>' : '';
}
// পণ্যের সব ছবি; আপলোড করা না থাকলে আঁকা ছবি
function photos(p) { var l = (p.image ? [p.image] : []).concat(p.images ? p.images.split(',') : []); return l.length ? l.map(function (f) { return '<img src="' + SERVER + 'media.php?f=' + esc(f) + '" alt="' + esc(p.name) + '">'; }) : [art(p).replace('xMidYMid slice', 'xMidYMid meet')]; }
function picAt() { var g = $('.gal'), c = $('.cnt'); if (!g || !c) return; c.textContent = bn(S.pic + 1) + ' / ' + bn(g.children.length); Array.prototype.forEach.call(document.querySelectorAll('.ths button'), function (b, i) { b.classList.toggle('on', i === S.pic); }); }
document.addEventListener('scroll', function (e) { var g = e.target; if (!g.classList || !g.classList.contains('gal')) return; S.pic = Math.round(g.scrollLeft / g.clientWidth); picAt(); }, true);
function filtered() { var q = S.q.trim().toLowerCase(); return D.boot.products.filter(function (p) { return (!S.cat || p.category_id === S.cat) && (!q || p.name.toLowerCase().indexOf(q) >= 0); }); }
function field(id, l, v, type, ph, extra) { return '<div class="field"><label for="' + id + '">' + l + '</label>' + (type === 'area' ? '<textarea id="' + id + '" rows="3" maxlength="250" placeholder="' + ph + '">' + esc(v) + '</textarea>' : '<input id="' + id + '" type="' + type + '" maxlength="72" placeholder="' + ph + '" value="' + esc(v) + '" ' + (extra || '') + '>') + '</div>'; }
var ERR = '<p class="err" id="err" role="alert"></p>';
function v(id) { return $('#' + id).value.trim(); }
function fail(e) { S.busy = false; if (e.login) { render(); toast(e.msg); return; } var x = $('#err'); if (x) { x.textContent = e.msg; x.scrollIntoView({ block: 'center' }); } else toast(e.msg); busyBtn(false); }
function busyBtn(b) { Array.prototype.forEach.call(document.querySelectorAll('[data-send]'), function (x) { x.disabled = b; }); }
function send(p, done) { if (S.busy) return; S.busy = true; busyBtn(true); p().then(function (r) { S.busy = false; done(r); }, fail); }

/* লাকি ড্র: "মেগা", "মেগা (২)" মিলে একটি র‍্যাফেল */
function raffles() {
  var by = {}, l = [];
  draws().forEach(function (d) {
    var m = / \(([০-৯]+)\)$/.exec(d.title), n = m ? d.title.slice(0, m.index) : d.title; d.no = m ? +digits(m[1]) : 1;
    var g = by['n' + n]; if (!g) { g = by['n' + n] = { name: n, ready: [], done: [], wins: 0, top: 0 }; l.push(g); }
    g[d.status === 'done' ? 'done' : 'ready'].push(d); g.wins += d.winners.length; g.top = Math.max(g.top, d.id);
  });
  l.forEach(function (g) { g.done.sort(function (a, b) { return b.id - a.id; }); }); return l.sort(function (a, b) { return b.top - a.top; });
}
// যেসব ড্রতে কেউ জিতেছে, নতুনটা আগে
function winners() { var l = []; raffles().forEach(function (g) { g.done.forEach(function (d) { if (d.winners.length) { d.name = g.name; l.push(d); } }); }); return l.sort(function (a, b) { return a.run_at < b.run_at ? 1 : a.run_at > b.run_at ? -1 : b.id - a.id; }); }
// প্রথম সংখ্যা থেকে সিরিয়ালি কয়টি মিলেছে; প্রথম অমিলেই গোনা শেষ
function hits(c, w) { var n = 0; while (n < 10 && c[n] === w[n]) n++; return n; }
function balls(n) { return '<div class="balls" aria-label="' + esc(n) + '">' + n.split('').map(function (c) { return '<i class="d' + c + '">' + c + '</i>'; }).join('') + '</div>'; }
// won: আগের নিয়মে জেতা কার্ড হলে তার সব মিলই রং হয়
function cells(c, w, won) { var n = hits(c, w); return '<div class="cells" aria-label="' + esc(c) + '">' + c.split('').map(function (x, i) { return '<i' + ((won > n ? x === w[i] : i < n) ? ' class="hit"' : '') + '>' + x + '</i>'; }).join('') + '</div>'; }
function when(d) { var n = Math.round((new Date(d + 'T00:00:00+06:00') - new Date(new Date(Date.now() + 216e5).toISOString().slice(0, 10) + 'T00:00:00+06:00')) / 864e5); return n === 0 ? ', আজ' : n === 1 ? ', আগামীকাল' : n > 1 ? ', ' + bn(n) + ' দিন বাকি' : ''; }
// ওই ড্রয়ের সময় চালু ছিল এমন নিজের কার্ড; আগে জিতে থাকলে পরের ড্রতে থাকে না
function wonBefore(c, id) { return set('exclude_winners') === '1' && draws().some(function (x) { return x.id < id && x.winners.some(function (w) { return w.card_no === c.card_no; }); }); }
function inDraw(d, mine) { return mine.filter(function (c) { return c.activated_at && c.activated_at <= d.run_at && c.expires_at > d.run_at && c.status !== 'blocked' && !wonBefore(c, d.id); }); }
// র‍্যাফেলের মোট ড্র, আর কোন পুরস্কার কয়বার উঠবে ও উঠে গেছে
// পুরস্কারের তালিকা: ওপর থেকে নিচে এক লাইনে। ১০টি দাগের যতগুলো ভরা, শুরু থেকে ততগুলো মিলতে হবে
function prizeList(p) {
  return '<details class="box how pzd" data-dt="pz"' + (S.dt.pz ? ' open' : '') + '><summary>শুরু থেকে কয়টা মিললে কী পাবেন</summary><div><ol class="pz">' + p.map(function (r, i) {
    var bars = ''; for (var k = 0; k < 10; k++) bars += '<i' + (k < r.matches ? ' class="f" style="--k:' + k + '"' : '') + '></i>';
    return '<li style="--i:' + i + '"><strong>' + bn(r.matches) + '</strong><div><p><b>' + esc(r.title) + '</b><span>' + (r.matches === 10 ? 'সব ১০টি মিললে' : 'প্রথম ' + bn(r.matches) + 'টি মিললে') + '</span></p>' + (r.prize ? '<p class="gift">' + esc(r.prize) + '</p>' : '') + '<div class="bars" aria-hidden="true">' + bars + '</div></div></li>';
  }).join('') + '</ol><p class="mute">সব পুরস্কার প্রতিদিন ওঠে না। কোন র‍্যাফেলে কোনটা কয়বার উঠবে, নিচে লেখা আছে। যে ড্রতে পুরস্কার থাকে না, সেখানে কিছু সংখ্যা মিললেও পুরস্কার নেই।</p></div></details>';
}
// খোলা না বন্ধ মনে রাখে, যাতে পাতা আবার আঁকা হলে নিজে থেকে বন্ধ না হয়
document.addEventListener('click', function (e) {
  var m = e.target.closest('summary'), d = m && m.parentNode; if (!d || !d.dataset.dt) return;
  S.dt[d.dataset.dt] = !d.open; if (d.open && d.querySelector('iframe')) setTimeout(function () { keep(); render(); }, 0); // বন্ধ করলে ভিডিওর শব্দও থামে
  if (d.dataset.dt === 'pz' && !d.open) { S.pzAt = 0; $('.pz').classList.remove('run'); setTimeout(prizeRun, 0); }
});
// তালিকা চোখের সামনে এলে একবার অ্যানিমেশন চলে; পাতা মাঝপথে আবার আঁকা হলে যেখানে ছিল সেখান থেকেই চলে
function prizeRun() {
  var l = $('.pz'); if (!l) return;
  var run = function () { if (!S.pzAt) S.pzAt = Date.now(); l.style.setProperty('--t', (S.pzAt - Date.now()) + 'ms'); l.classList.add('run'); };
  if (S.pzAt || !window.IntersectionObserver) return run();
  var o = new IntersectionObserver(function (e) { if (e.some(function (x) { return x.isIntersecting; })) { o.disconnect(); run(); } }, { threshold: 0.15 }); o.observe(l);
}
function planBox(name) {
  var p = (D.boot.plans || []).filter(function (x) { return x.name === name; })[0]; if (!p) return '';
  return '<div class="plan"><b>মোট ' + bn(p.total) + 'টি ড্র</b>' + (p.wins.length ? p.wins.map(function (w) {
    var left = w.times - w.given; return '<p class="row"><span>' + esc(w.title) + (w.prize ? ', ' + esc(w.prize) : '') + '<br><span class="mute">' + (w.matches === 10 ? '১০টি সংখ্যাই মিললে' : 'প্রথম ' + bn(w.matches) + 'টি মিললে') + '</span></span><span class="tag' + (left ? ' gold' : ' off') + '">' + (left ? (w.given ? 'আরও ' : '') + bn(left) + ' বার উঠবে' : 'উঠে গেছে') + '</span></p>'; }).join('') : '<p>এই র‍্যাফেলে কোনো পুরস্কার উঠবে না।</p>') + '</div>';
}
function round(d, mine) {
  var m = {}, me = inDraw(d, mine); d.winners.forEach(function (w) { m[w.card_no] = w; });
  var won = mine.filter(function (c) { return m[c.card_no]; });
  me = me.filter(function (c) { return !m[c.card_no]; }).sort(function (a, b) { return hits(b.card_no, d.winning_no) - hits(a.card_no, d.winning_no); });
  return '<div class="rnd"><p class="rh"><b>ড্র ' + bn(d.no) + '</b><span>' + day(d.run_at) + '</span></p>' + balls(d.winning_no)
    + won.map(function (c) { var w = m[c.card_no]; return '<div class="youwon"><b>আপনি জিতেছেন! ' + esc(w.title) + '</b>' + (w.prize ? '<p>' + esc(w.prize) + '</p>' : '') + cells(c.card_no, d.winning_no, w.matches) + '<p>পুরস্কার নিতে আমরা আপনার মোবাইলে যোগাযোগ করব।</p></div>'; }).join('')
    + me.slice(0, 2).map(function (c) { return '<div class="mine"><span>আপনার কার্ড</span>' + cells(c.card_no, d.winning_no) + '<p>' + (hits(c.card_no, d.winning_no) ? 'শুরু থেকে ' + bn(hits(c.card_no, d.winning_no)) + 'টি সংখ্যা মিলেছে, এবার পুরস্কার হয়নি' : 'প্রথম সংখ্যাই মেলেনি, তাই এবার হয়নি') + '</p></div>'; }).join('')
    + (d.winners.length ? '<div class="wl"><span>বিজয়ী</span>' + d.winners.slice(0, 5).map(function (w) { return '<p><b>' + esc(w.title) + '</b><span>' + esc(w.phone) + '</span></p>'; }).join('') + (d.winners.length > 5 ? '<p>আরও ' + bn(d.winners.length - 5) + ' জন</p>' : '') + '</div>' : '<p class="nowin">এই ড্রতে কেউ জেতেননি</p>') + '</div>';
}

/* গুগল দিয়ে লগইন */
var gJs = null, gFor = '';
function inApp() { return !SHELL && /; wv\)|FBAN|FBAV|Instagram/.test(navigator.userAgent); } // ফেসবুক বা অন্য অ্যাপের ভেতরের ব্রাউজারে গুগল লগইন হতে দেয় না
function gBox() {
  if (!set('google_id')) return '';
  return inApp() ? '<p class="mute" style="text-align:center">গুগল দিয়ে ঢুকতে এই পাতাটা Chrome ব্রাউজারে খুলুন।</p>' : (SHELL ? '<button class="btn line" data-send data-act="glogin">Google দিয়ে চালিয়ে যান</button>' : '<div id="gbtn"></div>') + '<p class="err" id="gerr" role="alert"></p>';
}
function gErr(m) { if ($('#gerr')) $('#gerr').textContent = m; else toast(m); }
function gNonce() { // টোকেনটা শুধু এই ফোনেই চলে
  if (!window.crypto || !crypto.subtle) return Promise.reject();
  return crypto.subtle.digest('SHA-256', new TextEncoder().encode('google:' + D.guest)).then(function (h) { return Array.prototype.map.call(new Uint8Array(h), function (b) { return ('0' + b.toString(16)).slice(-2); }).join(''); });
}
function gLoad() {
  return gJs = gJs || new Promise(function (ok, no) { var s = document.createElement('script'); s.src = 'https://accounts.google.com/gsi/client?hl=bn'; s.async = true; s.onload = ok; s.onerror = function () { gJs = null; s.remove(); no(); }; document.head.appendChild(s); });
}
function gBtn() {
  var id = set('google_id'), was = $('#gbtn'); if (!was || !id) return;
  Promise.all([gLoad(), gNonce()]).then(function (r) {
    var e = $('#gbtn'); if (!e || e !== was) return; var g = window.google.accounts.id;
    if (gFor !== id) { gFor = id; g.initialize({ client_id: id, callback: gDone, nonce: r[1], auto_select: false }); }
    g.renderButton(e, { theme: 'outline', size: 'large', shape: 'rectangular', text: 'continue_with', logo_alignment: 'center', width: Math.min(400, e.clientWidth), locale: 'bn' });
  }).catch(function () { gErr('গুগল বাটন আনা যায়নি। মোবাইল নম্বর দিয়ে ঢুকুন, বা ইন্টারনেট দেখে আবার খুলুন।'); });
}
function gDone(r) {
  if (S.busy) return; var join = !!D.token; if (join && cur().v !== 'profile') return;
  gErr(''); S.busy = true; busyBtn(true);
  Api.call('google', { cred: r.credential }).then(function (x) { return join ? Api.state() : Api.took(x.token); }).then(function () { S.busy = false; if (join) { render(); toast('গুগল যুক্ত হয়েছে'); } else authed(); },
    function (e) { S.busy = false; busyBtn(false); if (e.login) render(); gErr(e.msg); });
}
function authed() { pushReg(); if (document.activeElement.blur) document.activeElement.blur(); if (cur().v === 'profile' && S.stack.length > 1) S.stack.pop(); if (cur().v === 'plogin') { S.stack.pop(); if (cur().v !== 'product' && cur().v !== 'points') S.stack.push({ v: 'points' }); } render(); }

// ফর্মে আগে থেকে বসানোর তথ্য: অ্যাকাউন্টে নম্বর না থাকলে এই ফোনে শেষবার যা দিয়েছিল
function who(k) { var u = D.me.user || {}, s = (k && Store.get(k, null)) || Store.get('holder', {}); return { name: u.name || s.name || '', phone: u.phone || s.phone || (Store.get('ship', null) || {}).phone || '', addr: u.addr || s.addr || '' }; }

/* পাতা */
var V = {
  auth: function () {
    var r = S.mode === 'register';
    return head(r ? 'অ্যাকাউন্ট খুলুন' : 'লগইন', S.stack.length > 1, '') + '<main><form data-form="auth"><p style="margin-bottom:16px">' + (r ? 'অর্ডারের খবর আর নোটিফিকেশন আপনার অ্যাকাউন্টে জমা থাকবে।' : 'এগিয়ে যেতে আপনার অ্যাকাউন্টে ঢুকুন।') + '</p>'
      + (r ? field('name', 'নাম', '', 'text', 'আপনার পুরো নাম', 'autocomplete="name"') : '') + field('phone', 'মোবাইল নম্বর', '', 'tel', '01XXXXXXXXX', 'autocomplete="tel"') + field('pass', 'পাসওয়ার্ড', '', 'password', r ? 'অন্তত ৬ অক্ষর' : '', 'autocomplete="' + (r ? 'new' : 'current') + '-password"') + ERR
      + '<button class="btn" data-send>' + (r ? 'অ্যাকাউন্ট খুলুন' : 'লগইন করুন') + '</button></form><button class="btn line" style="margin-top:10px" data-act="mode">' + (r ? 'আগেই অ্যাকাউন্ট আছে, লগইন করুন' : 'নতুন অ্যাকাউন্ট খুলুন') + '</button>' + (set('google_id') ? '<p class="or"><span>অথবা</span></p>' + gBox() : '') + '</main>';
  },
  home: function () {
    var c = [{ id: 0, name: 'সব' }].concat(D.boot.categories);
    return head(set('logo') ? '<img class="lg" src="' + SERVER + 'media.php?f=' + esc(set('logo')) + '" alt="">' + esc(set('shop_name')) : '<img class="wm" src="assets/brand/logo.png" alt="' + esc(set('shop_name')) + '">') + '<main>' + (WIDE ? '' : '<div class="srow"><div class="search">' + I.find + '<input id="q" type="search" placeholder="কী কিনতে চান?" aria-label="প্রোডাক্ট খুঁজুন" value="' + esc(S.q) + '"></div>' + (on('points') || pts().total > 0 ? '<button class="pchip" data-go="points" aria-label="আমার পয়েন্ট ' + bn(pts().total) + '">' + I.star + '<span><b>' + bn(pts().total) + '</b>পয়েন্ট</span></button>' : '') + '</div>')
      + (set('notice') ? '<p class="demo" style="margin-top:0">' + esc(set('notice')) + '</p>' : '')
      + banners() + quick()
      + (myWins().some(function (d) { return Store.get('winseen', []).indexOf(d.id) < 0; }) ? '<button class="box sell won" data-go="draws">' + I.gift + '<span><b>অভিনন্দন! আপনার কার্ড জিতেছে</b><br>ফল দেখতে চাপুন</span></button>' : '')
      + (on('coupon') ? '<button class="pcard" data-go="add"><b>' + esc(set('coupon_title')) + '</b><p>' + esc(set('coupon_text')) + '</p><span class="strip">' + esc(set('coupon_btn') || 'কুপন অ্যাক্টিভ করুন') + '</span></button>' : '')
      + (on('tutorial') ? '<button class="box sell tut" data-go="tutorials">' + I.play + '<span><b>টিউটোরিয়াল</b><br><span class="mute">' + (tuts().length ? 'অ্যাপ কীভাবে চালাবেন, ভিডিওতে দেখুন' : 'অ্যাপ চালানোর ভিডিও শীঘ্রই আসছে') + '</span></span></button>' : '')
      + '<div class="chips">' + c.map(function (x) { return '<button data-cat="' + x.id + '"' + (S.cat === x.id ? ' class="on"' : '') + '>' + esc(x.name) + '</button>'; }).join('') + '</div><div id="list">' + cards(filtered()) + '</div>'
      + (on('seller') && !isSeller() ? '<button class="box sell" data-go="sellers">' + I.shop + '<span><b>আমাদের সেলার হোন</b><br><span class="mute">আমাদের প্রোডাক্ট ও কুপন কার্ড বিক্রি করুন</span></span></button>' : '') + '</main>' + nav('home');
  },
  cats: function () {
    return head('ক্যাটাগরি', 1) + '<main><div class="cats">' + D.boot.categories.map(function (c) {
      var l = D.boot.products.filter(function (p) { return p.category_id === c.id; });
      return '<button data-link="cat:' + c.id + '"><span class="pic">' + (l.length ? art(l[0]) : I.grid) + '</span><b>' + esc(c.name) + '</b><span class="mute">' + (l.length ? bn(l.length) + 'টি প্রোডাক্ট' : 'এখনো প্রোডাক্ট নেই') + '</span></button>'; }).join('') + '</div></main>';
  },
  product: function (id) {
    var p = prod(id); if (!p) return head('প্রোডাক্ট', 1) + '<main>' + empty('প্রোডাক্টটি এখন আর নেই', '', SHOPBTN) + '</main>';
    var f = S.fav.indexOf(p.id) >= 0, pics = photos(p), n = pics.length, out = p.stock !== null && p.stock <= 0, cat = D.boot.categories.filter(function (c) { return c.id === p.category_id; })[0];
    var save = p.old_price ? p.old_price - p.price : 0, inCart = S.cart[p.id] || 0, wa = set('whatsapp'), ph = set('phone');
    var rows = (p.specs || '').split('\n').map(function (l) { var k = l.indexOf(':'); return k < 0 ? [l.trim(), ''] : [l.slice(0, k).trim(), l.slice(k + 1).trim()]; }).filter(function (x) { return x[0]; });
    var info = function (ic, t, m) { return '<div><i>' + I[ic] + '</i><span><b>' + t + '</b>' + (m ? '<span class="mute">' + m + '</span>' : '') + '</span></div>'; };
    var same = D.boot.products.filter(function (x) { return x.id !== p.id; }).sort(function (a, b) { return (b.category_id === p.category_id) - (a.category_id === p.category_id); }).slice(0, 6);
    return head('প্রোডাক্ট', 1, '<button class="ib" data-fav="' + p.id + '" aria-label="পছন্দ" aria-pressed="' + f + '">' + (f ? I.heartOn : I.heart) + '</button>' + cartBtn())
      + '<main class="pd"><div class="galw"><div class="gal">' + pics.map(function (x) { return '<div class="pic">' + x + '</div>'; }).join('') + '</div>' + (save ? '<span class="off">' + bn(Math.max(1, Math.round(save / p.old_price * 100))) + '% ছাড়</span>' : '') + (n > 1 ? '<span class="cnt" aria-hidden="true"></span>' : '') + '</div>'
      + (n > 1 ? '<div class="ths">' + pics.map(function (x, i) { return '<button class="pic" data-pic="' + i + '" aria-label="ছবি ' + bn(i + 1) + '">' + x + '</button>'; }).join('') + '</div>' : '')
      + '<section class="pcd">' + (cat ? '<button class="pcat" data-link="cat:' + cat.id + '">' + esc(cat.name) + '</button>' : '') + '<h2 class="pt">' + esc(p.name) + '</h2>' + (p.unit ? '<p class="mute">' + esc(p.unit) + '</p>' : '')
      + '<p class="pp"><b>' + tk(p.price) + '</b>' + (p.old_price ? '<s>' + tk(p.old_price) + '</s><span class="sv">' + tk(save) + ' সাশ্রয়</span>' : '') + '</p>'
      + '<p class="stk' + (out ? ' no' : p.stock !== null && p.stock <= 5 ? ' low' : '') + '">' + (out ? 'এখন স্টকে নেই' : p.stock !== null && p.stock <= 5 ? 'স্টকে আর ' + bn(p.stock) + 'টি আছে' : 'স্টকে আছে') + '</p>'
      + (on('shop') && !out ? '<div class="row pqr"><span><b>কয়টি নেবেন</b>' + (inCart ? '<br><span class="mute">কার্টে আছে ' + bn(inCart) + 'টি</span>' : '') + '</span><div class="qty"><button data-pq="-1" aria-label="কমান">−</button><span id="pq">' + bn(S.pq) + '</span><button data-pq="1" aria-label="বাড়ান">+</button></div></div>' : '') + '</section>'
      + '<section class="pcd inf">' + (on('points') && p.points ? '<button data-go="points"><i>' + I.star + '</i><span><b>কিনলে ' + bn(p.points) + ' পয়েন্ট পাবেন</b><span class="mute">১ পয়েন্ট = ১টি কুপন। পণ্য হাতে পেলে জমা হবে।</span></span></button>' : '') + (on('points') && (p.ref_points || +set('ref_buy')) ? '<button data-act="pshare"><i>' + I.share + '</i><span><b>শেয়ার করে ' + bn(p.ref_points || set('ref_buy')) + ' পয়েন্ট পান</b><span class="mute">কেউ আপনার কোড দিয়ে এটা কিনে হাতে পেলে।</span></span></button>' : '') + info('truck', feeOf(p) ? 'ডেলিভারি চার্জ ' + tk(feeOf(p)) : 'হোম ডেলিভারি ফ্রি', 'আপনার ঠিকানায় পৌঁছে দেওয়া হবে') + info('cash', 'ক্যাশ অন ডেলিভারি', esc(set('pay_note') || 'পণ্য হাতে পেয়ে টাকা দিন।'))
      + (set('help_text') ? '<button data-go="help">' + '<i>' + I.info + '</i><span><b>সাহায্য ও শর্ত</b><span class="mute">ফেরত ও অন্যান্য নিয়ম দেখুন</span></span></button>' : '') + '</section>'
      + (p.description ? '<section class="pcd"><h3>বিবরণ</h3><p class="desc">' + esc(p.description) + '</p></section>' : '')
      + (rows.length ? '<section class="pcd"><h3>বিস্তারিত</h3><dl>' + rows.map(function (x) { return '<div><dt>' + esc(x[0]) + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl></section>' : '')
      + (ph || wa ? '<section class="pcd"><h3>এই পণ্য নিয়ে প্রশ্ন আছে?</h3><div class="ask">' + (ph ? '<button class="btn line" data-act="call">কল করুন</button>' : '') + (wa ? '<button class="btn line" data-act="wa">হোয়াটসঅ্যাপ</button>' : '') + '</div></section>' : '')
      + (same.length ? '<h3 class="more">আরও দেখুন</h3><div class="rel">' + same.map(function (x) { return '<button data-go="product" data-a="' + x.id + '"><span class="pic">' + art(x) + '</span><b>' + esc(x.name) + '</b><span class="price">' + tk(x.price) + '</span></button>'; }).join('') + '</div>' : '')
      + '</main>' + (on('shop') ? '<div class="foot two">' + (out ? '<button class="btn" disabled>স্টক নেই</button>' : '<button class="btn line" data-act="pcart">কার্টে নিন</button><button class="btn gold" data-act="pbuy">এখনই কিনুন<small id="pt">' + tk(p.price * S.pq) + '</small></button>') + '</div>' : '');
  },
  cart: function () {
    var l = items(); if (!l.length) return head('কার্ট', 1, '') + '<main>' + empty('কার্ট খালি', 'পছন্দের প্রোডাক্ট কার্টে নিন।', SHOPBTN) + '</main>';
    return head('কার্ট', 1, '') + '<main>' + l.map(function (x) { return '<div class="box li"><div class="th pic">' + art(x.p) + '</div><div class="tx"><b>' + esc(x.p.name) + '</b><br><span class="mute">' + tk(x.p.price * x.q) + '</span></div><div class="qty"><button data-dec="' + x.p.id + '" aria-label="কমান">−</button><span>' + bn(x.q) + '</span><button data-inc="' + x.p.id + '" aria-label="বাড়ান">+</button></div></div>'; }).join('') + '</main><div class="foot"><div class="row"><span>পণ্যের দাম</span><b>' + tk(sum()) + '</b></div><div class="row"><span>ডেলিভারি</span><b>' + (fee() ? tk(fee()) : 'ফ্রি') + '</b></div>' + feeNote() + '<div class="row" style="margin:4px 0 10px"><span>মোট</span><span class="price">' + tk(sum() + fee()) + '</span></div>' + (sum() < +set('min_order') ? '<p class="err" style="margin-top:0">কমপক্ষে ' + tk(+set('min_order')) + '-এর পণ্য নিতে হবে।</p>' : '') + '<button class="btn" data-go="checkout"' + (sum() < +set('min_order') ? ' disabled' : '') + '>অর্ডার করতে এগিয়ে যান</button></div>';
  },
  checkout: function () {
    if (!items().length) return V.cart();
    var u = who('ship'); S.tot = sum() + fee(); // যে দাম দেখেছে সেটাই পাঠানো হয়
    return head('অর্ডার নিশ্চিত করুন', 1, '') + '<main>' + (D.token ? '' : '<p class="mute" style="margin-bottom:14px">অ্যাকাউন্ট লাগবে না। নিচের তথ্য দিলেই অর্ডার হয়ে যাবে।</p>') + field('name', 'নাম', u.name, 'text', 'আপনার পুরো নাম') + field('phone', 'মোবাইল নম্বর', u.phone, 'tel', '01XXXXXXXXX') + field('addr', 'ডেলিভারির ঠিকানা', u.addr, 'area', 'বাসা, রোড, এলাকা, জেলা') + (refField()) + ERR
      + '<div class="box"><div class="row"><span>পণ্যের দাম (' + bn(count()) + 'টি)</span><b>' + tk(sum()) + '</b></div><div class="row"><span>ডেলিভারি</span><b>' + (fee() ? tk(fee()) : 'ফ্রি') + '</b></div>' + feeNote() + '<div class="row"><span>পেমেন্ট</span><b>ক্যাশ অন ডেলিভারি</b></div>' + (on('points') && ptSum() ? '<div class="row"><span>পণ্য হাতে পেলে পাবেন</span><b>' + bn(ptSum()) + ' পয়েন্ট</b></div>' : '') + '</div></main><div class="foot"><button class="btn gold" data-send data-act="order">অর্ডার করুন, ' + tk(sum() + fee()) + '</button></div>';
  },
  done: function (id) { return head('অর্ডার হয়েছে', 1, '') + '<main>' + empty('অর্ডার নম্বর ' + bn(id), 'আমরা অর্ডারটি পেয়েছি। নিশ্চিত হলে এই অ্যাপেই নোটিফিকেশন পাবেন।', '<button class="btn" data-tab="orders">আমার অর্ডার দেখুন</button>') + '</main>'; },
  orders: function () {
    var l = D.me.orders;
    return head('আমার অর্ডার') + '<main>' + (l.length ? l.map(function (o) { return '<div class="box"><div class="row"><b>অর্ডার ' + bn(o.id) + '</b><span class="tag">' + esc(o.status) + '</span></div><p class="mute">' + day(o.created_at) + '</p><p style="margin:8px 0">' + o.items.map(function (i) { return esc(i.name) + ' × ' + bn(i.qty); }).join(', ') + '</p><div class="row"><span class="price">' + tk(o.total) + '</span>' + (o.points && !o.off ? '<span class="tag gold">' + (o.done ? bn(o.points) + ' পয়েন্ট পেয়েছেন' : 'হাতে পেলে ' + bn(o.points) + ' পয়েন্ট') + '</span>' : '') + '</div></div>'; }).join('') : empty('এখনো কোনো অর্ডার নেই', 'অর্ডার করলে এখানে দেখা যাবে।', SHOPBTN)) + '</main>' + nav('orders');
  },
  // কুপন পাতা: আগে তিনটি অপশন, প্রতিটির কাজ নিজের পাতায়
  coupon: function () {
    var l = myCards(), ok = l.filter(live).length, w = winners().reduce(function (n, d) { return n + d.winners.length; }, 0);
    var o = function (v, ic, t, p, c) { return '<button class="opt' + (c || '') + '" data-go="' + v + '"><i>' + I[ic] + '</i><span><b>' + t + '</b><span>' + p + '</span></span></button>'; };
    return head('কুপন') + '<main class="mid"><div>' + o('add', 'plus', 'নতুন কুপন যুক্ত', 'কুপন নম্বর দিয়ে কার্ড নম্বর নিন', ' first')
      + o('mycards', 'card', 'আমার কুপন লিস্ট', l.length ? bn(l.length) + 'টি কার্ড আছে' + (ok < l.length ? ', চালু ' + bn(ok) + 'টি' : '') : 'আপনার সব কার্ড নম্বর এখানে')
      + (on('draw') ? o('winners', 'cup', 'উইনার লিস্ট', w ? 'এ পর্যন্ত ' + bn(w) + ' জন জিতেছেন' : 'ড্রতে কারা জিতলেন দেখুন') : '') + '</div></main>' + nav('coupon');
  },
  add: function () {
    var u = who();
    return head('নতুন কুপন যুক্ত', 1, '') + '<main><form data-form="coupon"><div class="pcard"><b>কুপন নম্বর লিখুন</b><p>কুপনে ছাপা অক্ষর ও সংখ্যা যেমন আছে তেমন লিখুন। মেয়াদ ' + bn(set('coupon_days')) + ' দিন।</p><input class="strip" id="code" type="text" autocapitalize="characters" autocorrect="off" spellcheck="false" autocomplete="off" placeholder="XXXX XXXX XXXX" aria-label="কুপন নম্বর"></div><div style="margin-top:16px">' + field('name', 'আপনার নাম', u.name, 'text', 'পুরো নাম', 'autocomplete="name"') + field('phone', 'মোবাইল নম্বর', u.phone, 'tel', '01XXXXXXXXX', 'autocomplete="tel"') + '<div class="field" id="pnf">' + pointPick() + '</div></div><p class="mute">অ্যাকাউন্ট লাগবে না। ড্রতে জিতলে এই নম্বরেই যোগাযোগ করা হবে।</p>' + ERR + '<button class="btn" id="cb" data-send disabled>অ্যাক্টিভ করুন</button></form>' + renewTip().replace('margin-top:0', 'margin:16px 0 0') + '</main>';
  },
  mycards: function () {
    var l = myCards(), won = {}; winners().forEach(function (d) { d.winners.forEach(function (w) { won[w.card_no] = w; }); });
    return head('আমার কুপন লিস্ট', 1, '') + '<main>' + renewTip() + (l.length ? l.map(function (c) {
      var w = won[c.card_no], k = live(c);
      return '<div class="box' + (w ? ' won' : '') + '" style="margin:0 0 12px"><div class="row"><b class="cno">' + esc(c.card_no) + '</b><span class="tag' + (w ? ' gold' : k ? '' : ' off') + '">' + (w ? 'জিতেছে' : k ? 'চালু' : c.status === 'blocked' ? 'বন্ধ আছে' : 'মেয়াদ শেষ') + '</span></div>'
        + (w ? '<p><b>' + esc(w.title) + '</b>' + (w.prize ? ': ' + esc(w.prize) : '') + '</p>' : '')
        + '<div class="row"><p class="mute">কুপন ' + esc(g4(c.code)) + (c.status === 'blocked' ? '' : '<br>' + (k ? 'মেয়াদ ' + day(c.expires_at) + ' পর্যন্ত<br>' + left(c) : 'মেয়াদ শেষ হয়েছে ' + day(c.expires_at))) + '</p><button class="btn line" style="width:auto;min-height:44px" data-copy="' + esc(c.card_no) + '">কপি</button></div></div>'; }).join('')
      : empty('এখনো কোনো কার্ড নেই', 'কুপন যুক্ত করলেই কার্ড নম্বর এখানে জমা হবে।', on('coupon') ? '<button class="btn" data-go="add">নতুন কুপন যুক্ত করুন</button>' : ''))
      + '<button class="box sell" style="margin-top:16px" data-go="find">' + I.find + '<span><b>আমার কার্ড খুঁজুন</b><br><span class="mute">আগে অ্যাক্টিভ করা কার্ড দেখা না গেলে</span></span></button></main>';
  },
  // উইনার লিস্ট: দিন ধরে সাজানো; আগে সেদিনের লাইভ ভিডিও, তারপর সেদিনের বিজয়ী
  tutorials: function () {
    var l = on('tutorial') ? tuts() : [];
    return head('টিউটোরিয়াল', 1, '') + '<main>' + (l.length ? l.map(function (x) { return '<div class="box vid tv">' + video(x.yt, x.title) + '<b>' + esc(x.title) + '</b>' + (x.about ? '<p class="mute">' + esc(x.about) + '</p>' : '') + '</div>'; }).join('') : empty('ভিডিও শীঘ্রই আসছে', 'অ্যাপ কীভাবে চালাবেন, তার ভিডিও এখানে পাবেন।')) + '</main>';
  },
  winners: function () {
    var mine = {}, by = {}, days = []; myCards().forEach(function (c) { mine[c.card_no] = 1; });
    var at = function (k) { if (!by[k]) { by[k] = { v: [], d: [] }; days.push(k); } return by[k]; };
    (D.boot.lives || []).forEach(function (x) { at(x.day).v.push(x); }); winners().forEach(function (d) { at(String(d.run_at).slice(0, 10)).d.push(d); }); days.sort().reverse();
    var row = function (w) { var me = mine[w.card_no]; return '<div class="winr' + (me ? ' mine' : '') + '"><p class="row"><b>' + esc(w.title) + '</b>' + (me ? '<span class="tag gold">আপনি জিতেছেন</span>' : '') + '</p>' + (w.prize ? '<p>' + esc(w.prize) + '</p>' : '') + '<p class="row mute"><span>কার্ড ' + esc(w.card_no) + '</span><span>' + esc(w.phone) + '</span></p></div>'; };
    var one = function (k) {
      var g = by[k], n = g.d.reduce(function (s, d) { return s + d.winners.length; }, 0);
      var nv = g.v.length, fresh = Date.now() - new Date(k + 'T00:00:00+06:00') < 7 * 864e5; // ভিডিও না দেওয়া নতুন দিনেও জায়গাটা দেখা যায়
      return '<section class="raf"><header><b>' + day(k) + '</b><span>' + (n ? bn(n) + ' জন জিতেছেন' : 'ড্রয়ের ভিডিও') + '</span></header>'
        + (nv || fresh ? '<details class="old vdd" data-dt="v' + k + '"' + (S.dt['v' + k] ? ' open' : '') + '><summary><span>' + I.play + 'ড্রয়ের ভিডিও দেখুন</span></summary>' + (nv ? g.v.map(function (x) {
        return '<div class="vid">' + video(x.yt, x.title || 'ড্রয়ের লাইভ') + '<p class="row"><span>' + esc(x.title || 'ড্রয়ের লাইভ') + '</span><button class="lnk" data-yo="' + esc(x.yt) + '">ইউটিউবে দেখুন</button></p></div>'; }).join('') : '<p class="soon1">এই দিনের ভিডিও শীঘ্রই আসছে</p>') + '</details>' : '')
        + g.d.map(function (d) {
          var a = d.winners.slice().sort(function (x, y) { return (mine[y.card_no] || 0) - (mine[x.card_no] || 0) || y.matches - x.matches; }), more = a.slice(10);
          return '<div class="wins"><p class="mute">' + esc(d.name) + ', ড্র ' + bn(d.no) + '-এর নম্বর</p>' + balls(d.winning_no) + a.slice(0, 10).map(row).join('') + '</div>' + (more.length ? '<details class="old"><summary>আরও ' + bn(more.length) + ' জন দেখুন</summary><div class="wins">' + more.map(row).join('') + '</div></details>' : ''); }).join('') + '</section>'; };
    return head('উইনার লিস্ট', 1, '') + '<main>' + (days.length ? days.slice(0, 7).map(one).join('') + (days.length > 7 ? '<details class="box how"><summary>আগের আরও ' + bn(days.length - 7) + ' দিন</summary><div class="oldd">' + days.slice(7).map(one).join('') + '</div></details>' : '') : empty('এখনো কেউ জেতেননি', 'ড্রতে কেউ জিতলে তাঁর কার্ড নম্বর ও পুরস্কার এখানে দেখা যাবে।'))
      + '<button class="box sell" style="margin-top:16px" data-go="draws">' + I.gift + '<span><b>লাকি ড্র</b><br><span class="mute">পুরস্কার, নিয়ম, পরের ড্রয়ের তারিখ</span></span></button></main>';
  },
  find: function () {
    var h = who();
    return head('আমার কার্ড খুঁজুন', 1, '') + '<main><form data-form="find"><p style="margin-bottom:18px">অন্য ফোন বা ব্রাউজারে অ্যাক্টিভ করা কার্ডও এখানে পাবেন। পাসওয়ার্ড লাগবে না।</p>'
      + field('phone', 'যে মোবাইল নম্বর দিয়ে অ্যাক্টিভ করেছিলেন', h.phone, 'tel', '01XXXXXXXXX', 'autocomplete="tel"')
      + '<div class="field"><label for="last4">যেকোনো একটি কুপন নম্বরের শেষ ৪টি</label><div class="cpn" aria-hidden="true"><span>K7PX 4MQ9</span><b>TR3W</b></div><input id="last4" class="l4" type="text" autocapitalize="characters" autocorrect="off" spellcheck="false" autocomplete="off" maxlength="14" placeholder="শেষ ৪টি লিখুন"></div>' + ERR
      + '<button class="btn" data-send>কার্ড খুঁজুন</button></form><p class="mute" style="margin-top:18px">কয়েকটা কুপন অ্যাক্টিভ করে থাকলে যেকোনো একটির শেষ ৪টি দিলেই সবগুলো আসবে। কুপনের কাগজ হারিয়ে গেলে আমাদের সঙ্গে যোগাযোগ করুন।</p>' + (set('phone') ? '<button class="btn line" style="margin-top:12px" data-act="call">কল করুন</button>' : '') + '</main>';
  },
  unique: function (r) { return head(r.again ? 'আপনার আগের কার্ড' : 'কুপন অ্যাক্টিভ হয়েছে', 1, '') + '<main><div class="pcard" style="padding:24px 18px"><b>আপনার কার্ড নম্বর</b><div class="strip num" style="height:80px;margin:18px 0 12px">' + esc(r.card_no) + '</div><p style="max-width:100%">এই নম্বর লাকি ড্রতে থাকবে ' + day(r.expires_at) + ' পর্যন্ত। আমার কুপন লিস্টে সেভ আছে, তবু কুপনটা রেখে দিন। একই কুপন ও মোবাইল নম্বর দিলে কার্ড নম্বর আবার দেখা যাবে।</p></div>' + (r.renewed && r.renewed.length ? '<div class="box" style="margin-top:12px"><b>আগের ' + bn(r.renewed.length) + 'টি চালু কার্ডের মেয়াদও বেড়েছে</b>' + r.renewed.slice(0, 5).map(function (c) { return '<p class="row"><span>' + esc(c.card_no) + '</span><span class="mute">' + day(c.expires_at) + ' পর্যন্ত</span></p>'; }).join('') + (r.renewed.length > 5 ? '<p class="mute">আরও ' + bn(r.renewed.length - 5) + 'টি কার্ড আমার কুপন লিস্টে দেখুন</p>' : '') + '</div>' : '') + '<button class="btn" style="margin-top:16px" data-copy="' + esc(r.card_no) + '">নম্বর কপি করুন</button><button class="btn line" style="margin-top:10px" data-act="mylist">আমার কুপন লিস্ট</button><button class="btn line" style="margin-top:10px" data-back>আরেকটি কুপন যুক্ত করুন</button></main>'; },
  draws: function () {
    var p = D.boot.prizes, mine = myCards(), on_ = mine.filter(function (c) { return live(c) && !wonBefore(c, Infinity); }), G = raffles();
    var ex = '1234567890', dr = '1234507125'; // বোঝানোর নমুনা
    return head('লাকি ড্র', 1, '') + '<main>'
      + (on_.length ? '<div class="pcard my"><b>আপনার ' + bn(on_.length) + 'টি কার্ড ড্রতে আছে</b>' + on_.slice(0, 5).map(function (c) { return '<span class="mc">' + esc(c.card_no) + '</span>'; }).join('') + '<p style="margin-top:10px">মেয়াদ ' + day(on_.map(function (c) { return c.expires_at; }).sort()[0]) + (on_.length > 1 ? ' থেকে শেষ হতে শুরু করবে' : ' পর্যন্ত') + '</p>' + (on_.length > 5 ? '<p>আরও ' + bn(on_.length - 5) + 'টি কার্ড আমার কুপন লিস্টে আছে</p>' : '') + '</div>'
        : on('coupon') ? '<div class="pcard my"><b>ড্রতে আপনার কোনো কার্ড নেই</b><p>কুপন অ্যাক্টিভ করলেই কার্ড নম্বর পাবেন, আর পরের ড্রতে থাকবেন।</p><button class="btn gold" style="margin-top:14px" data-go="add">কুপন অ্যাক্টিভ করুন</button><button class="btn sm clear" data-go="find">আগে করেছি, আমার কার্ড খুঁজুন</button></div>' : '')
      + '<details class="box how" data-dt="how"' + ((S.dt.how === undefined ? !G.some(function (g) { return g.done.length; }) : S.dt.how) ? ' open' : '') + '><summary>কীভাবে জিতবেন</summary><ol class="st"><li><b>কুপন অ্যাক্টিভ করুন</b>১০ সংখ্যার একটি কার্ড নম্বর পাবেন।</li><li><b>ড্রয়ের দিন</b>মেশিন থেকে ১০টি সংখ্যা উঠবে, সেটাই ড্র নম্বর।</li><li><b>মিলিয়ে দেখুন</b><b class="in">প্রথম সংখ্যা থেকে সিরিয়ালি</b> মিলতে হবে। যেখানে মিলবে না, গোনা সেখানেই শেষ।</li></ol><div class="ex"><span>ড্র নম্বর</span>' + balls(dr) + '<span>কার্ড নম্বর</span>' + cells(ex, dr) + '<p>নমুনা: এখানে শুরু থেকে ' + bn(hits(ex, dr)) + 'টি মিলেছে</p><p class="mute">এরপর 6 মেলেনি, তাই পরের 7 মিললেও ধরা হয়নি।</p></div></details>'
      + (p.length ? prizeList(p) : '')
      + ((D.boot.lives || []).length ? '<button class="box sell" style="margin:0 0 4px" data-go="winners">' + I.play + '<span><b>ড্রয়ের লাইভ ভিডিও</b><br><span class="mute">শেষ ভিডিও ' + day(D.boot.lives[0].day) + '</span></span></button>' : '') + '<h2>ড্র ও ফল</h2>' + (G.length ? G.map(function (g) {
        var old = g.done.slice(2);
        return '<section class="raf"><header><b>' + esc(g.name) + '</b><span>' + (g.done.length ? bn(g.done.length) + ' বার ড্র হয়েছে, ' + (g.wins ? bn(g.wins) + ' জন জিতেছেন' : 'এখনো কেউ জেতেননি') : 'এখনো ড্র হয়নি') + '</span></header>' + planBox(g.name)
          + g.ready.map(function (d) { return '<div class="soon"><b>' + (g.done.length ? 'পরের ড্র' : 'ড্র হবে') + '</b><span>' + day(d.draw_date) + when(d.draw_date) + '</span></div>'; }).join('')
          + g.done.slice(0, 2).map(function (d) { return round(d, mine); }).join('') + (old.length ? '<details class="old"><summary>আগের আরও ' + bn(old.length) + 'টি ড্র দেখুন</summary>' + old.map(function (d) { return round(d, mine); }).join('') + '</details>' : '') + '</section>';
      }).join('') : empty('এখনো কোনো ড্র নেই', 'ড্রয়ের তারিখ ঠিক হলে এখানে দেখা যাবে।')) + '</main>';
  },
  sellers: function () {
    var l = D.me.sellers;
    return head('সেলার', 1, '') + '<main>' + (l.length ? l.map(function (x) { return '<div class="box"><div class="row"><b style="font-size:18px;min-width:0;overflow-wrap:anywhere">' + esc(x.shop) + '</b><span class="tag" style="margin-left:8px">' + esc(x.status) + '</span></div><p>' + esc(x.owner) + ', ' + esc(x.phone) + '</p><p class="mute">' + esc(x.addr) + '' + (x.ledger ? '' : '<br>আবেদন ' + day(x.created_at)) + '</p>' + (x.ledger ? '<div class="row due"><span>' + (x.ledger.due < 0 ? 'বেশি দিয়েছেন' : 'বাকি আছে') + '</span><span class="price">' + tk(Math.abs(x.ledger.due)) + '</span></div><button class="btn sm" data-go="ledger" data-a="' + x.id + '">পুরো হিসাব দেখুন</button>' : '') + '</div>'; }).join('') : empty('আমাদের সেলার হোন', 'আমাদের প্রোডাক্ট ও কুপন কার্ড নিয়ে বিক্রি করতে আবেদন করুন। অনুমোদন হলে নোটিফিকেশন পাবেন।')) + (!on('seller') ? '' : '<button class="btn' + (isSeller() ? ' line' : '') + '" data-go="sellerform">' + (l.length ? 'আরেকটি দোকানের আবেদন করুন' : 'রেজিস্ট্রেশন করুন') + '</button>') + '</main>';
  },
  ledger: function (id) {
    var s = D.me.sellers.filter(function (x) { return x.id === +id && x.ledger; })[0];
    if (!s) return head('সেলার হিসাব', 1, '') + '<main>' + empty('হিসাব পাওয়া যায়নি', 'সেলার হিসেবে অনুমোদন থাকলে এখানে হিসাব দেখা যায়।') + '</main>';
    var g = s.ledger, cell = function (l, n, c) { return '<div' + (c ? ' class="' + c + '"' : '') + '><span>' + l + '</span><b>' + n + '</b></div>'; };
    return head(esc(s.shop), 1, '') + '<main><div class="sums">' + cell('মাল নিয়েছেন', tk(g.taken)) + cell('টাকা দিয়েছেন', tk(g.paid)) + cell(g.due < 0 ? 'বেশি দিয়েছেন' : 'বাকি আছে', tk(Math.abs(g.due)), 'big') + cell('কার্ড নিয়েছেন', bn(g.cards)) + cell('অ্যাক্টিভ হয়েছে', bn(g.used)) + '</div>'
      + (g.held.length ? '<h2>প্রোডাক্ট</h2><div class="box">' + g.held.map(function (h) { return '<div class="row led"><span>' + esc(h.name) + (h.back ? '<br><span class="mute">নিয়েছেন ' + bn(h.given) + ', ফেরত ' + bn(h.back) + '</span>' : '') + '</span><b>' + bn(h.given - h.back) + 'টি</b></div>'; }).join('') + '</div>' : '')
      + '<h2>লেনদেন</h2>' + (g.log.length ? g.log.map(function (e) {
        return '<div class="box"><div class="row"><b>' + { give: 'মাল নিয়েছেন', 'return': 'মাল ফেরত দিয়েছেন', pay: 'টাকা দিয়েছেন' }[e.kind] + '</b><b>' + (e.kind === 'give' ? '' : '− ') + tk(e.amount) + '</b></div><p class="mute">' + day(e.at) + '</p>' + e.items.map(function (i) { return '<p>' + esc(i.name) + ' × ' + bn(i.qty) + ', ' + tk(i.price) + ' করে</p>'; }).join('') + (e.cards ? '<p>কুপন কার্ড × ' + bn(e.cards) + (e.card_price ? ', ' + tk(e.card_price) + ' করে' : '') + '</p><p class="mute">' + esc(e.card_info) + '</p>' : '') + '</div>';
      }).join('') : '<p class="mute">এখনো কোনো লেনদেন নেই।</p>') + '<p class="mute">হিসাবে ভুল মনে হলে আমাদের জানান।</p></main>';
  },
  sellerform: function () {
    var u = who();
    return head('সেলার রেজিস্ট্রেশন', 1, '') + '<main>' + field('shop', 'দোকানের নাম', '', 'text', 'যেমন: রহিম স্টোর') + field('owner', 'আপনার নাম', u.name, 'text', 'পুরো নাম') + field('phone', 'মোবাইল নম্বর', u.phone, 'tel', '01XXXXXXXXX') + field('addr', 'দোকানের ঠিকানা', '', 'area', 'দোকান, রোড, এলাকা, জেলা') + ERR + '</main><div class="foot"><button class="btn gold" data-send data-act="seller">আবেদন করুন</button></div>';
  },
  notes: function () {
    var l = D.me.notes;
    return head('নোটিফিকেশন', 1, '') + '<main>' + (l.length ? l.map(function (n) {
      var k = V[n.link] ? n.link : '', at = k === 'orders' || k === 'coupon' ? 'data-tab="' + k + '"' : k ? 'data-go="' + k + '"' : /^(cat|pro):\d+$/.test(n.link) || (n.link === 'fb' && set('facebook_url')) ? 'data-link="' + esc(n.link) + '"' : '', t = at ? 'button' : 'div';
      return '<' + t + ' ' + at + ' class="box note' + (n.seen ? '' : ' new') + '">' + (n.image ? '<img class="nim" src="' + SERVER + 'media.php?f=' + esc(n.image) + '" alt="" loading="lazy">' : '') + '<b>' + esc(n.title) + '</b><br>' + (n.body ? esc(n.body) + '<br>' : '') + '<span class="mute">' + day(n.created_at) + '</span></' + t + '>';
    }).join('') : empty('কোনো নোটিফিকেশন নেই', 'অর্ডার, কুপন ও ড্রয়ের খবর এখানে আসবে।')) + '</main>';
  },
  // রিচার্জ: অফার বাছা, বিকাশে টাকা পাঠানো, TrxID দেওয়া
  recharge: function () {
    var see = offers().filter(function (o) { return !S.op || !o.operator || o.operator === S.op; }), w = rechs().filter(function (r) { return r.state === 'pending'; }).length;
    var tile = function (k, n, i) { return '<button data-op="' + k + '"' + ((S.op || '') === k ? ' class="on" aria-pressed="true"' : ' aria-pressed="false"') + '>' + i + '<span>' + n + '</span></button>'; };
    return head('মোবাইল রিচার্জ', 1, '') + '<main>' + banners() + '<div class="ops">' + tile('', 'সব', '<i class="opi all">' + I.grid + '</i>') + Object.keys(OPS).map(function (k) { return tile(k, k === 'gp' ? 'জিপি' : OPS[k][0], opIcon(k)); }).join('') + '</div>'
      + '<div class="ask rcx">' + (set('phone') ? '<button class="btn line" data-act="call">' + I.phone + '<span>সাহায্য নিন</span></button>' : '') + '<button class="btn" data-go="rhist">' + I.list + '<span>রিচার্জ হিস্ট্রি</span>' + (w ? '<b class="tag gold">' + bn(w) + '</b>' : '') + '</button></div>'
      + (set('recharge_note') ? '<p class="rnote">' + I.clock + '<span>' + esc(set('recharge_note')) + '</span></p>' : '')
      + '<h2 class="ofh">' + (S.op ? OPS[S.op][0] + '-এর অফার' : 'সব অফার') + '</h2>'
      + (see.length ? see.map(function (o, i) { return '<button class="ofr" style="--i:' + Math.min(i, 8) + '" data-go="rbuy" data-a="' + o.id + '">' + opIcon(o.operator) + '<span class="tx"><b>' + esc(ofrName(o)) + '</b><span class="mute">' + (o.details ? esc(o.details) : o.operator ? OPS[o.operator][0] : 'যেকোনো সিমে') + '</span>' + (on('points') && o.points ? '<span class="ptag">+' + bn(o.points) + ' পয়েন্ট</span>' : '') + '</span><span class="by"><b>' + tk(o.price) + '</b><em>কিনুন</em></span></button>'; }).join('')
        : offers().length ? empty('এই সিমের অফার এখন নেই', 'অন্য সিম বাছুন, বা পরে আবার দেখুন।') : empty('রিচার্জ শীঘ্রই চালু হচ্ছে', 'অফার এলে এখানেই দেখতে পাবেন।')) + '</main>';
  },
  rhist: function () {
    var l = rechs();
    return head('রিচার্জ হিস্ট্রি', 1, '') + '<main>' + (l.length ? l.map(function (r) { return '<div class="box rh1">' + opIcon(r.op) + '<div class="tx"><div class="row"><b>' + esc(ofrName(r)) + '</b><span class="tag' + (r.state === 'done' ? '' : r.state === 'rejected' ? ' bad' : ' gold') + '">' + esc(r.status) + '</span></div><p>' + esc(r.phone) + '</p><p class="mute">' + day(r.created_at) + '<br>TrxID ' + esc(r.trx) + '</p>' + (r.why ? '<p class="err" style="margin:6px 0 0">কারণ: ' + esc(r.why) + '</p>' : '') + '<div class="row" style="margin-top:6px"><span class="price">' + tk(r.price) + '</span>' + (r.points && r.state !== 'rejected' ? '<span class="mute">' + (r.state === 'done' ? bn(r.points) + ' পয়েন্ট পেয়েছেন' : 'রিচার্জ হলে ' + bn(r.points) + ' পয়েন্ট') + '</span>' : '') + '</div></div></div>'; }).join('') : empty('এখনো কোনো রিচার্জ করেননি', 'রিচার্জ করলে তার অবস্থা এখানে দেখা যাবে।', '<button class="btn" data-go="recharge">অফার দেখুন</button>')) + '</main>';
  },
  rbuy: function (id) {
    var o = offers().filter(function (x) { return x.id === +id; })[0], u = who(); if (!o) return head('মোবাইল রিচার্জ', 1, '') + '<main>' + empty('অফারটি এখন আর নেই', 'টাকা পাঠিয়ে থাকলে আমাদের জানান।', '<button class="btn" data-go="recharge">অন্য অফার দেখুন</button>') + '</main>';
    var no = set('bkash_number'); S.rb = o; // টাকা পাঠাতে গিয়ে অফার বদলালেও এটাই জমা হবে
    return head('রিচার্জ করুন', 1, '') + '<main><div class="box"><div class="rb0">' + opIcon(o.operator) + '<div class="tx"><div class="row"><b>' + esc(ofrName(o)) + '</b><b class="price">' + tk(o.price) + '</b></div><p class="mute">' + (o.operator ? OPS[o.operator][0] : 'সব সিম') + (o.details ? ', ' + esc(o.details) : '') + (on('points') && o.points ? '<br>রিচার্জ হলে ' + bn(o.points) + ' পয়েন্ট পাবেন' : '') + '</p></div></div></div>'
      + '<section class="pcd stp"><h3><i>১</i>বিকাশে টাকা পাঠান</h3><p>নিচের নম্বরে <b>' + esc(set('bkash_how')) + '</b> করুন।</p><div class="row pay"><span><span class="mute">বিকাশ নম্বর</span><b>' + esc(no) + '</b></span><button class="btn line" data-copy="' + esc(no) + '">কপি</button></div><div class="row pay"><span><span class="mute">টাকা</span><b>' + tk(o.price) + '</b></span><button class="btn line" data-copy="' + o.price + '" data-m="টাকার অঙ্ক কপি হয়েছে">কপি</button></div></section>'
      + '<section class="pcd stp"><h3><i>২</i>তথ্য দিয়ে জমা দিন</h3>' + field('phone', 'যে নম্বরে রিচার্জ হবে', u.phone, 'tel', '01XXXXXXXXX') + (o.operator ? '' : '<div class="field"><label for="op">কোন সিম</label><select id="op"><option value="">বাছুন</option>' + Object.keys(OPS).map(function (k) { return '<option value="' + k + '">' + OPS[k][0] + '</option>'; }).join('') + '</select></div>')
      + field('trx', 'বিকাশের TrxID', '', 'text', 'যেমন: DLO7ABC123', 'autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false"') + '<p class="mute">টাকা পাঠানোর পর বিকাশের মেসেজে TrxID থাকে।</p>' + ERR + '<button class="btn gold" style="margin-top:12px" data-send data-act="recharge">জমা দিন</button><p class="mute" style="margin-top:10px">' + esc(set('recharge_note')) + '</p></section></main>';
  },
  plogin: function () { return V.points(); },
  // পয়েন্ট: ১ পয়েন্ট = ১টি কুপন
  points: function () {
    var p = pts(), u = D.me.user, n = Math.max(0, p.total), li = function (ic, t, m) { return '<div><i>' + I[ic] + '</i><span><b>' + t + '</b><span class="mute">' + m + '</span></span></div>'; };
    var K = { buy: 'কেনাকাটা', ref: 'আপনার কোড দিয়ে কেনা', refc: 'আপনার কোড দিয়ে কুপন', rech: 'রিচার্জ', coupon: 'কুপন নিয়েছেন', admin: 'দোকান থেকে' };
    return head('আমার পয়েন্ট', 1, '') + '<main><div class="pcard my ptc"><b>জমা আছে</b><strong>' + bn(p.total) + ' <small>পয়েন্ট</small></strong><p>১ পয়েন্ট = ১টি কুপন। কুপন নিলেই লাকি ড্রয়ের কার্ড নম্বর পাবেন।</p>'
      + (on('coupon') && n ? '<button class="btn gold" style="margin-top:14px" data-go="add">কুপন নিন</button>' : '') + '</div>' + ERR
      + (on('points') ? '<h2>পয়েন্ট পাবেন যেভাবে</h2><section class="pcd inf">' + li('cart', 'প্রোডাক্ট কিনে', 'কোনটায় কত পয়েন্ট, প্রোডাক্টের গায়ে লেখা আছে।') + (offers().some(function (o) { return o.points; }) ? li('mob', 'মোবাইল রিচার্জ করে', 'রিচার্জ পাঠানো হলে জমা হবে।') : '') + (on('shop') ? li('share', 'কেউ আপনার কোড দিয়ে কিনলে', (+set('ref_buy') ? 'কমপক্ষে ' + bn(set('ref_buy')) + ' পয়েন্ট, ' : '') + 'পণ্য তার হাতে পৌঁছালে।') : '') + li('truck', 'কেনার পয়েন্ট কখন জমবে', 'পণ্য হাতে পাওয়ার পর। শুধু অর্ডার করলে জমবে না।') + '</section>'
        + '<h2>আমার কোড</h2><div class="box">' + (u && u.ref ? myCode() : '<p class="mute">লগইন করলেই আপনার নিজের কোড তৈরি হয়ে যাবে।</p><button class="btn line" style="margin-top:10px" data-act="pjoin">অ্যাকাউন্ট খুলুন</button>') + '</div>' : '')
      + (p.log.length ? '<h2>পয়েন্টের হিসাব</h2><div class="box plog">' + p.log.map(function (x) { return '<div class="row"><span>' + (x.kind === 'admin' && x.note ? esc(x.note) : K[x.kind] || '') + (x.amount < 0 && x.kind !== 'coupon' && x.kind !== 'admin' ? ' (ফেরত)' : '') + '<br><span class="mute">' + day(x.created_at) + '</span></span><b class="' + (x.amount > 0 ? 'pl' : 'mi') + '">' + (x.amount > 0 ? '+' : '−') + bn(Math.abs(x.amount)) + '</b></div>'; }).join('') + '</div>' : '') + '</main>';
  },
  help: function () { return head('সাহায্য ও শর্ত', 1, '') + '<main><div class="box desc">' + esc(set('help_text')) + '</div></main>'; },
  fav: function () { var l = S.fav.map(prod).filter(Boolean); return head('পছন্দের তালিকা', 1) + '<main>' + (l.length ? cards(l) : empty('তালিকা খালি', 'প্রোডাক্টের পাতায় হার্ট চাপলে এখানে জমা হবে।', SHOPBTN)) + '</main>'; },
  profile: function () { var u = D.me.user || {}; return head('প্রোফাইল', 1, '') + '<main>' + field('name', 'নাম', u.name, 'text', 'আপনার পুরো নাম') + field('addr', 'ঠিকানা', u.addr, 'area', 'বাসা, রোড, এলাকা, জেলা') + (u.phone ? '<p class="mute" style="margin-bottom:12px">মোবাইল নম্বর ' + esc(u.phone) + '</p>' : field('phone', 'মোবাইল নম্বর (না দিলেও চলবে)', '', 'tel', '01XXXXXXXXX', 'autocomplete="tel"')) + ERR + '<button class="btn" data-send data-act="profile">সেভ করুন</button>'
    + (typeof u.google === 'string' ? '<p class="mute" style="margin:18px 0 0">গুগল যুক্ত আছে: ' + esc(u.google) + '</p>' : set('google_id') ? '<p class="or"><span>গুগল যুক্ত করুন</span></p>' + gBox() : '')
    + '<button class="dl" data-go="delme">অ্যাকাউন্ট মুছুন</button></main>'; },
  delme: function () {
    var u = D.me.user || {};
    return head('অ্যাকাউন্ট মুছুন', 1, '') + '<main><div class="box"><b>যা চিরতরে মুছে যাবে</b><p>আপনার নাম, মোবাইল নম্বর, ইমেইল, ঠিকানা, রেফার কোড, নোটিফিকেশন আর জমা ' + bn(pts().total) + ' পয়েন্ট।</p><b>যা থাকবে</b><p>আগের অর্ডার, রিচার্জ আর ড্রয়ের হিসাব দোকানের খাতায় থাকবে, কিন্তু আপনার অ্যাকাউন্টের সঙ্গে যুক্ত থাকবে না। চালু কুপন কার্ড আপনার মোবাইল নম্বরে থেকে যাবে।</p></div>'
      + (u.haspass ? field('pass', 'আপনার পাসওয়ার্ড', '', 'password', '', 'autocomplete="current-password"') : '') + '<label class="ck"><input type="checkbox" id="sure"><span>বুঝেছি, এটা আর ফেরানো যাবে না</span></label>' + ERR + '<button class="btn" data-send data-act="delme">অ্যাকাউন্ট মুছে ফেলুন</button><button class="btn line" style="margin-top:10px" data-act="back">না, থাক</button></main>';
  },
  account: function () {
    var u = D.me.user;
    return head('অ্যাকাউন্ট') + '<main><div class="box"><b style="font-size:20px">' + (u ? esc(u.name) : 'লগইন করা নেই') + '</b><p class="mute">' + (u ? esc(u.phone || u.google || '') : 'অর্ডার, কুপন আর নোটিফিকেশনে লগইন লাগে না। লগইন করলে অন্য ফোন থেকেও নিজের অর্ডার দেখতে পারবেন।') + '</p>' + (u ? '' : '<button class="btn sm" data-go="profile">লগইন করুন</button>') + '</div>' + (on('points') ? '<div class="box"><button class="row acp" data-go="points"><span>জমা পয়েন্ট</span><b>' + bn(pts().total) + '</b></button>' + (u && u.ref ? myCode() : '<p class="mute">লগইন করলেই নিজের রেফার কোড পাবেন।</p>') + '</div>' : '') + '<div class="box menu" style="padding:0 14px">' + links() + (u ? '<button data-act="logout">' + I.out + '<span>লগআউট</span></button>' : '') + '</div></main>' + nav('account');
  }
};
/* ---------- কম্পিউটারের ওয়েবসাইট ---------- */
function wlogo() { return set('logo') ? '<img class="lg" src="' + SERVER + 'media.php?f=' + esc(set('logo')) + '" alt=""><b>' + esc(set('shop_name')) + '</b>' : '<img class="wm" src="assets/brand/logo.png" alt="' + esc(set('shop_name')) + '">'; }
function wlink(x) { return '<button data-' + x[0] + '="' + x[1] + '"' + (x[4] ? ' class="on" aria-current="page"' : '') + '>' + x[2] + '</button>'; }
function whead() {
  var u = D.me.user, l = [['tab', 'home', 'হোম', 1], ['go', 'cats', 'ক্যাটাগরি', D.boot.categories.length], ['tab', 'coupon', 'কুপন', on('coupon')], ['go', 'draws', 'লাকি ড্র', on('draw')], ['go', 'winners', 'উইনার লিস্ট', on('draw')], ['go', 'recharge', 'মোবাইল রিচার্জ', on('recharge')], ['tab', 'orders', 'আমার অর্ডার', on('shop')], ['go', 'tutorials', 'টিউটোরিয়াল', on('tutorial')], ['go', 'sellers', isSeller() ? 'সেলার হিসাব' : 'সেলার হোন', on('seller') || isSeller()]].filter(function (x) { return x[3]; });
  var at = S.stack.map(function (x) { return x.v; }).reverse().filter(function (v) { return l.some(function (x) { return x[1] === v; }); })[0]; if (/^(account|cart|checkout|notes|profile|points|fav)$/.test(cur().v)) at = '';
  var ic = function (a, i, t, n) { return '<button class="wi" ' + a + '><span>' + I[i] + badge(n) + '</span>' + t + '</button>'; };
  return '<header class="wh"><div class="wc"><button class="wlogo" data-tab="home" aria-label="' + esc(set('shop_name')) + ', হোম">' + wlogo() + '</button>'
    + '<form class="search" data-form="q" role="search">' + I.find + '<input id="q" type="search" placeholder="কী কিনতে চান?" aria-label="প্রোডাক্ট খুঁজুন" value="' + esc(S.q) + '"><button>খুঁজুন</button></form>'
    + (on('points') || pts().total > 0 ? ic('data-go="points"', 'star', bn(pts().total) + ' পয়েন্ট', 0) : '') + ic('data-go="notes"', 'bell', 'নোটিফিকেশন', D.me.notes.filter(function (n) { return !n.seen; }).length) + (on('shop') ? ic('data-go="cart"', 'cart', 'কার্ট', count()) : '') + ic('data-tab="account"', 'user', 'অ্যাকাউন্ট', 0)
    + '</div></header><nav class="wn" aria-label="মেনু"><div class="wc">' + l.map(function (x) { x[4] = x[1] === at; return wlink(x); }).join('') + '</div></nav>';
}
function wfoot() {
  var col = function (t, l) { l = l.filter(function (x) { return x[3]; }); return l.length ? '<div><b>' + t + '</b>' + l.map(wlink).join('') + '</div>' : ''; };
  return '<footer class="wf"><div class="wc"><div class="wfl">' + wlogo() + '</div>'
    + col('কেনাকাটা', [['tab', 'home', 'সব প্রোডাক্ট', 1], ['go', 'cats', 'ক্যাটাগরি', D.boot.categories.length], ['go', 'fav', 'পছন্দের তালিকা', 1], ['tab', 'orders', 'আমার অর্ডার', on('shop')], ['go', 'recharge', 'মোবাইল রিচার্জ', on('recharge')]])
    + col('কুপন ও লাকি ড্র', [['go', 'add', 'কুপন অ্যাক্টিভ করুন', on('coupon')], ['go', 'mycards', 'আমার কুপন লিস্ট', on('coupon')], ['go', 'find', 'আমার কার্ড খুঁজুন', on('coupon') || on('draw')], ['go', 'draws', 'লাকি ড্র ও ফল', on('draw')], ['go', 'winners', 'উইনার লিস্ট', on('draw')]])
    + col('সাহায্য', [['act', 'call', 'কল করুন, ' + esc(set('phone')), set('phone')], ['act', 'wa', 'হোয়াটসঅ্যাপ', set('whatsapp')], ['act', 'fb', 'ফেসবুক পেজ', set('facebook_url')], ['go', 'tutorials', 'টিউটোরিয়াল', on('tutorial')], ['go', 'help', 'সাহায্য ও শর্ত', set('help_text')], ['act', 'privacy', 'প্রাইভেসি পলিসি', 1]]) + '</div></footer>';
}
// ফোনের পাতার টুকরোগুলোই চওড়া পর্দায় পাশাপাশি বসে, তাই দুই জায়গার তথ্য কখনো আলাদা হয় না
function wideFix(v) {
  var m = $('main'), kids = Array.prototype.slice.call(m.children), foot = $('.foot'), box = function (c, l) { var d = document.createElement('div'); d.className = c; l.forEach(function (e) { if (e) d.appendChild(e); }); return d; };
  var is = function (q) { return kids.filter(function (e) { return e.matches(q); }); }, not = function (q) { return kids.filter(function (e) { return !e.matches(q); }); };
  var side = function (q) { var a = is(q), b = not(q); if (!a.length || !b.length) return; m.classList.add('two'); m.append(box('ws', a), box('wb', b)); };
  if (v === 'home') {
    var sl = $('.slider'), st = [$('main>.pcard'), $('main>.tut')].filter(Boolean), nx = draws().filter(function (d) { return d.status !== 'done'; }).sort(function (a, b) { return a.draw_date < b.draw_date ? -1 : 1; })[0];
    var sv = function (a, i, t, p) { return '<button ' + a + '><i>' + I[i] + '</i><span><b>' + t + '</b><span>' + p + '</span></span></button>'; };
    var hero = box('whero' + (!sl || !st.length ? ' one' : ''), [sl, st.length ? box('wst', st) : null]), rows = document.createElement('div'); rows.className = 'wsv';
    rows.innerHTML = (on('draw') ? sv('data-go="draws"', 'cup', 'লাকি ড্র', nx ? 'পরের ড্র ' + day(nx.draw_date) : 'পুরস্কার, নিয়ম ও ফল') : '') + (on('recharge') ? sv('data-go="recharge"', 'mob', 'মোবাইল রিচার্জ', 'সব সিমের অফার') : '') + (on('points') ? sv('data-go="points"', 'star', 'পয়েন্ট ও রেফার', '১ পয়েন্ট = ১টি কুপন') : '') + (on('seller') ? sv('data-go="sellers"', 'shop', isSeller() ? 'সেলার হিসাব' : 'আমাদের সেলার হোন', isSeller() ? 'মাল, টাকা ও কার্ডের হিসাব' : 'প্রোডাক্ট ও কুপন কার্ড বিক্রি করুন') : '');
    var q = $('main>.quick'); if (q) q.remove(); var se = $('#list').nextElementSibling; if (se) se.remove();
    m.insertBefore(hero, $('main>.won,main>.chips')); if (rows.children.length) hero.after(rows);
    var h = document.createElement('h2'); h.textContent = 'প্রোডাক্ট'; m.insertBefore(box('wch', [h, $('.chips')]), $('#list'));
  }
  if (v === 'product' && $('.galw')) {
    var sec = is('.pcd'), info = sec.filter(function (e) { return e.querySelector('h3'); }), ask = info.filter(function (e) { return e.querySelector('.ask'); });
    m.prepend(box('wpd', [box('wgl', [$('.galw'), $('.ths')].concat(info.filter(function (e) { return ask.indexOf(e) < 0; }))), box('wr', [sec[0], foot].concat(sec.slice(1).filter(function (e) { return info.indexOf(e) < 0; }), ask))]));
  }
  if (v === 'checkout' && foot && $('main>.box')) foot.prepend($('main>.box'));
  if (foot && v !== 'product') $('.wp').classList.add('wside');
  if (v === 'draws') side('.pcard,.how,.sell'); if (v === 'account') side('.menu'); if (v === 'recharge') side('.slider,.rcx,.rnote');
  if (v === 'points') { var g = null; kids.forEach(function (e) { if (e.tagName === 'H2') { g = box('wg', []); e.before(g); } if (g) g.appendChild(e); }); kids = Array.prototype.slice.call(m.children); kids.forEach(function (e) { if (e.className === 'wg' && !e.querySelector('.inf,.plog')) e.classList.add('wc1'); }); side('.pcard,.err,.wc1'); }
}
function theme() {
  var r = document.documentElement.style, hex = /^#[0-9a-f]{6}$/i;
  if (hex.test(set('color_main'))) r.setProperty('--plum', set('color_main'));
  if (hex.test(set('color_accent'))) { // দ্বিতীয় রং হালকা হলে তার ওপর লেখা কালো, গাঢ় হলে সাদা
    var c = parseInt(set('color_accent').slice(1), 16); r.setProperty('--gold', set('color_accent')); r.setProperty('--ongold', (c >> 16) * .299 + (c >> 8 & 255) * .587 + (c & 255) * .114 > 150 ? '#151313' : '#fff');
    document.body.classList.toggle('lite', (c >> 16) * .299 + (c >> 8 & 255) * .587 + (c & 255) * .114 > 225); // দ্বিতীয় রং সাদা হলে লেবেলে দাগ টানা হয়, নইলে সাদার ওপর হারিয়ে যায়
  }
  document.title = set('shop_name');
  if (set('logo')) { var l = $('link[rel=icon]') || document.head.appendChild(document.createElement('link')); l.rel = 'icon'; l.href = SERVER + 'media.php?f=' + set('logo'); }
}
function render() {
  if (!D.boot) return;
  if (set('app_off') === '1') { $('#app').innerHTML = head(esc(set('shop_name')), 0, '') + '<main>' + empty('অ্যাপ এখন বন্ধ আছে', esc(set('app_off_msg') || 'কিছুক্ষণ পর আবার আসুন।')) + '</main>'; return; }
  var c = cur(); var need = NEED[c.v] && !D.token, h = need ? V.auth() : V[c.v](c.a);
  document.body.dataset.v = need ? 'auth' : c.v; $('#app').innerHTML = WIDE ? whead() + '<div class="wp">' + h + '</div>' + wfoot() : h;
  if (WIDE) { wideFix(c.v); scr().scrollTop = c.y || 0; } else if (c.y) $('main').scrollTop = c.y;
  // বিকাশ অ্যাপে গিয়ে ফেরার পর ব্রাউজার পাতা নতুন করে খুললেও রিচার্জের পাতাতেই থাকে
  try { if (c.v === 'rbuy') sessionStorage.setItem('rbuy', c.a); else sessionStorage.removeItem('rbuy'); } catch (e) {}
  gBtn(); banInit(); prizeRun(); if (c.v === 'product' && $('.gal')) { $('.gal').scrollLeft = S.pic * $('.gal').clientWidth; picAt(); }
  if (c.v === 'draws' || c.v === 'winners') Store.set('winseen', myWins().map(function (d) { return d.id; }));
  if (c.v === 'notes' && D.me.notes.some(function (n) { return !n.seen; })) { var ns = D.me.notes; if (!D.token) Store.set('noteseen', ns[0].id); (D.token ? Api.call('seen') : Promise.resolve()).then(function () { ns.forEach(function (n) { n.seen = true; }); }, function () {}); }
}

/* কাজ */
function openUrl(u) { if (SHELL) shell('open', { url: u }); else window.open(u, '_blank', 'noopener'); }
function copy(t, m) { if (SHELL) shell('copy', { text: t }); else if (navigator.clipboard) navigator.clipboard.writeText(t); toast(m || 'নম্বর কপি হয়েছে'); }
var ACT = {
  recharge: function () {
    var o = S.rb, b = { offer: o.id, price: o.price, operator: $('#op') ? v('op') : o.operator, phone: v('phone'), trx: v('trx') };
    send(function () { return Api.act('recharge', b); }, function () { document.activeElement.blur(); S.op = ''; S.stack = [{ v: 'home' }, { v: 'recharge' }, { v: 'rhist' }]; render(); toast('অনুরোধ জমা হয়েছে'); });
  },
  pshare: function () { share(cur().a); }, share: function () { share(); },
  pjoin: function () { S.mode = 'register'; go('plogin'); },
  pcart: function () { var id = cur().a, ok = change(id, S.pq); S.pq = 1; keep(); render(); toast(ok ? 'কার্টে যোগ হয়েছে' : 'স্টকে যা আছে সবটা কার্টে নেওয়া হয়েছে'); },
  pbuy: function () { var id = cur().a, had = S.cart[id] || 0; if (had < S.pq) change(id, S.pq - had); go(items().length > 1 || sum() < +set('min_order') ? 'cart' : 'checkout'); }, // কার্টে অন্য পণ্যও থাকলে আগে কার্ট দেখায়
  mylist: function () { S.stack = [{ v: 'home' }, { v: 'coupon' }]; go('mycards'); },
  menu: function () { if (!closeMenu()) openMenu(); },
  mode: function () { S.mode = S.mode === 'login' ? 'register' : 'login'; render(); },
  fb: function () { openUrl(set('facebook_url')); },
  wa: function () { openUrl('https://wa.me/88' + digits(set('whatsapp')).replace(/^88/, '')); },
  back: function () { back(); },
  popx: function () {}, // popClose আগেই কেটে দেয়
  privacy: function () { openUrl(new URL('privacy.php', SERVER || location.href).href); },
  call: function () { location.href = 'tel:' + digits(set('phone')); },
  logout: function () { Api.call('logout').catch(function () {}); Api.forget(); pushReg(); tab('home'); toast('লগআউট হয়েছে'); },
  retry: function () { start(); },
  profile: function () { send(function () { return Api.act('profile', { name: v('name'), addr: v('addr'), phone: $('#phone') ? v('phone') : '' }); }, function () { back(); toast('প্রোফাইল সেভ হয়েছে'); }); },
  delme: function () {
    if (!$('#sure').checked) { $('#err').textContent = 'আগে ওপরের ঘরে টিক দিন।'; return; }
    send(function () { return Api.call('delme', { pass: $('#pass') ? $('#pass').value : '' }); }, function () { Api.forget(); pushReg(); Store.set('ship', null); tab('home'); toast('আপনার অ্যাকাউন্ট মুছে গেছে'); });
  },
  glogin: function () {
    if (S.busy) return; gErr(''); busyBtn(true);
    gNonce().then(function (n) { return shell('google', { client: set('google_id'), nonce: n }); }).then(function (c) { busyBtn(false); if (c) gDone({ credential: c }); }, function (e) { busyBtn(false); gErr(e && e.msg || 'গুগল দিয়ে ঢোকা যায়নি। মোবাইল নম্বর দিয়ে চেষ্টা করুন।'); });
  },
  seller: function () { send(function () { return Api.act('seller', { shop: v('shop'), owner: v('owner'), phone: v('phone'), addr: v('addr') }); }, function () { S.stack.pop(); if (cur().v !== 'sellers') S.stack.push({ v: 'sellers' }); render(); toast('আবেদন জমা হয়েছে'); }); },
  order: function () {
    var it = {}; items().forEach(function (x) { it[x.p.id] = x.q; });
    var o = { name: v('name'), phone: v('phone'), addr: v('addr'), ref: $('#ref') ? v('ref') : '', items: it, total: S.tot }, put = function () { return Api.act('order', o); };
    send(function () { return put().catch(function (e) { if (e.login) return put(); throw e; }).catch(function (e) { return Api.boot().then(function () { S.busy = false; if (document.activeElement.blur) document.activeElement.blur(); redraw(); throw e; }, function () { throw e; }); }); },
      function (r) { Store.set('ship', { name: o.name, phone: o.phone, addr: o.addr }); S.cart = {}; Store.set('cart', S.cart); Store.set('ref', null); S.stack = [{ v: 'home' }, { v: 'done', a: r.id }]; render(); Api.boot().catch(function () {}); });
  }
};
document.addEventListener('click', function (e) {
  var b = e.target.closest('button'); if (!(b && b.dataset.act === 'menu')) closeMenu();
  if (b && b.closest('.adp')) popClose();
  if (!b || b.disabled) return; var d = b.dataset;
  if ('back' in d) back();
  else if (d.pic) { var gl = $('.gal'); gl.scrollTo({ left: d.pic * gl.clientWidth, behavior: 'smooth' }); }
  else if (d.pq) {
    var pr = prod(cur().a), mx = pr.stock !== null ? Math.min(99, pr.stock) : 99, q = S.pq + +d.pq; if (q > mx) toast(mx < 99 ? 'স্টকে মাত্র ' + bn(mx) + 'টি আছে' : 'একবারে সর্বোচ্চ ৯৯টি নেওয়া যায়');
    S.pq = Math.max(1, Math.min(mx, q)); $('#pq').textContent = bn(S.pq); $('#pt').textContent = tk(pr.price * S.pq);
  }
  else if (d.ban) { B.hold = Date.now() + 5000; banGo(+d.ban, true); }
  else if (d.go) go(d.go, d.a);
  else if (d.tab) tab(d.tab);
  else if (d.link) goLink(d.link);
  else if (d.cat) { keep(); S.cat = +d.cat; var x = $('.chips').scrollLeft; render(); $('.chips').scrollLeft = x; }
  else if (d.add) { var ok = change(d.add, 1); keep(); render(); toast(ok ? 'কার্টে যোগ হয়েছে' : 'স্টকে আর নেই'); }
  else if (d.inc || d.dec) { var k = change(d.inc || d.dec, d.inc ? 1 : -1); keep(); render(); if (!k) toast('স্টকে আর নেই'); }
  else if (d.fav) { var i = S.fav.indexOf(+d.fav); if (i < 0) S.fav.push(+d.fav); else S.fav.splice(i, 1); Store.set('fav', S.fav); render(); toast(i < 0 ? 'পছন্দের তালিকায় যোগ হয়েছে' : 'তালিকা থেকে সরানো হয়েছে'); }
  else if (d.op !== undefined) { keep(); S.op = d.op; render(); }
  else if (d.yt) { // একসঙ্গে একটাই ভিডিও চলে
    Array.prototype.forEach.call(document.querySelectorAll('.yt iframe'), function (f) { var o = f.parentNode; if (o.was) o.replaceWith(o.was); });
    var fr = document.createElement('iframe'); fr.src = 'https://www.youtube-nocookie.com/embed/' + d.yt + '?autoplay=1&playsinline=1&rel=0'; fr.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture'; fr.allowFullscreen = true; fr.title = d.vt || 'ভিডিও'; fr.referrerPolicy = 'strict-origin-when-cross-origin';
    var bx = document.createElement('div'); bx.className = 'yt'; bx.appendChild(fr); bx.was = b; b.replaceWith(bx);
  }
  else if (d.yo) openUrl('https://www.youtube.com/watch?v=' + d.yo);
  else if (d.copy) copy(d.copy, d.m);
  else if (ACT[d.act]) ACT[d.act]();
});
function tidy(t) {
  var end = t.selectionStart === t.value.length, pos = codeText(t.value.slice(0, t.selectionStart)).length, n = g4(codeText(t.value).slice(0, 12));
  if (n === t.value) return; t.value = n; if (!end) { pos += Math.floor(Math.max(0, pos - 1) / 4); t.setSelectionRange(pos, pos); }
}
document.addEventListener('focusout', function (e) { if (e.target.id === 'code') tidy(e.target); });
document.addEventListener('input', function (e) {
  var t = e.target; if ($('#err')) $('#err').textContent = '';
  if (t.id === 'q') { S.q = t.value; if ($('#list')) { $('#list').innerHTML = cards(filtered()); if (WIDE && S.q && $('.chips').getBoundingClientRect().top > innerHeight * .5) $('.chips').scrollIntoView(); } }
  if (t.id === 'code') {
    // কিবোর্ড শব্দ গড়ার মাঝপথে থাকলে লেখা বদলাই না, নইলে কিছু ফোনে অক্ষর দুইবার আসে; সাজানো হয় ঘর ছাড়ার সময়
    if (!e.isComposing) tidy(t); if (t.value && $('#pn')) $('#pn').value = '0'; addState();
  }
});
document.addEventListener('change', function (e) { if (e.target.id !== 'pn') return; if (pickN()) $('#code').value = ''; if ($('#err')) $('#err').textContent = ''; addState(); });
document.addEventListener('submit', function (e) {
  e.preventDefault(); var f = e.target.dataset.form;
  if (f === 'q') { S.q = v('q'); if (cur().v !== 'home') { keep(); hist(); S.cat = 0; S.stack = [{ v: 'home' }]; hist(1); render(); } $('.chips').scrollIntoView(); return; }
  if (f === 'auth') send(function () { return Api.enter(S.mode, S.mode === 'register' ? { name: v('name'), phone: v('phone'), pass: $('#pass').value } : { phone: v('phone'), pass: $('#pass').value }); }, authed);
  if (f === 'find') send(function () { return Api.call('find', { phone: v('phone'), last4: v('last4') }); }, function (r) {
    var got = {}; r.cards.forEach(function (c) { got[c.card_no] = 1; });
    Store.set('cards', r.cards.concat(Store.get('cards', []).filter(function (c) { return !got[c.card_no]; })));
    var h = Store.get('holder', {}); Store.set('holder', { name: h.name || '', phone: digits(v('phone')).replace(/^88/, '') });
    document.activeElement.blur(); S.stack = [{ v: 'home' }, { v: 'coupon' }, { v: 'mycards' }]; render(); toast(bn(r.cards.length) + 'টি কার্ড পাওয়া গেছে');
  });
  var pn = f === 'coupon' ? pickN() : 0;
  if (pn) send(function () { return Api.act('redeem', { n: pn, name: v('name'), phone: v('phone') }); }, function (r) {
    Store.set('cards', r.cards.map(function (c) { return { code: c.code, card_no: c.card_no, activated_at: c.activated_at, expires_at: c.expires_at }; }).concat(Store.get('cards', []))); Api.fresh(r.renewed);
    Store.set('holder', { name: v('name'), phone: v('phone') }); document.activeElement.blur(); S.stack = [{ v: 'home' }, { v: 'coupon' }, { v: 'mycards' }]; render(); toast(bn(pn) + 'টি কুপন পেয়েছেন');
  });
  else if (f === 'coupon') send(function () { return Api.act('activate', { code: codeText(v('code')).slice(0, 12), name: v('name'), phone: v('phone') }); }, function (r) {
    var l = Store.get('cards', []).filter(function (c) { return c.card_no !== r.card_no; }); Store.set('cards', [{ code: r.code, card_no: r.card_no, activated_at: r.activated_at, expires_at: r.expires_at }].concat(l)); Api.fresh(r.renewed || []); Store.set('holder', { name: v('name'), phone: v('phone') }); document.activeElement.blur(); go('unique', r); });
});
document.addEventListener('visibilitychange', function () { if (!document.hidden && D.boot) { live2(); refresh(); } });
// খোলা থাকলে প্রতি ১০ সেকেন্ডে দেখে কিছু বদলেছে কি না; ৫ মিনিট কেউ হাত না দিলে ৩০ সেকেন্ডে একবার
var touched = Date.now(), beat = 0; ['pointerdown', 'keydown', 'scroll'].forEach(function (k) { document.addEventListener(k, function () { touched = Date.now(); }, true); });
setInterval(function () { beat++; if (Date.now() - touched < 3e5 || beat % 3 === 0) pulse(); }, 10000);
setInterval(function () { if (!document.hidden && D.boot && !S.busy) refresh(); }, 3e5); // কার্ডের মেয়াদ ইত্যাদি

// রেফার লিংক: ?ref=কোড&p=প্রোডাক্ট
(function () {
  var q = function (k) { var m = new RegExp('[?&]' + k + '=([A-Za-z0-9]{1,12})(?=&|$)').exec(location.search); return m ? m[1] : ''; }, r = q('ref'), p = q('p');
  if (r) Store.set('ref', { code: codeText(r), at: Date.now() });
  try { var st = JSON.parse(sessionStorage.getItem('stack')); sessionStorage.removeItem('stack'); if (st && st.length && !p) { S.stack = st; S.deep = 1; } } catch (e) {} // নতুন কোডের জন্য নিজে নতুন করে খুললে আগের পাতা
  if (/^\d+$/.test(p)) { S.stack.push({ v: 'product', a: p }); S.deep = 1; }
  try { if (WIDE && !p && !q('go') && !S.deep && history.state && history.state.s) { S.stack = history.state.s; S.deep = 1; } } catch (e) {} // কম্পিউটারে রিফ্রেশ দিলে একই পাতায় থাকে
  try { var rb = sessionStorage.getItem('rbuy'); if (rb && !p && cur().v !== 'rbuy') { S.stack.push({ v: 'recharge' }, { v: 'rbuy', a: rb }); S.deep = 1; } } catch (e) {}
  if (q('go') === 'delme') { S.stack.push({ v: 'account' }, { v: 'delme' }); S.deep = 1; } // মুছে ফেলার সরাসরি লিংক (Play Store-এ দিতে হয়)
  if (r || p || q('go')) try { history.replaceState(null, '', location.pathname); } catch (e) {}
  hist();
})();

function start() {
  var first = !D.boot || S.deep; S.deep = 0;
  if (D.boot) { theme(); render(); } else $('#app').innerHTML = '<div class="wait"><img class="wm" src="assets/brand/logo.png" alt="">লোড হচ্ছে…</div>';
  Api.boot().then(function () { theme(); if (first) render(); else redraw(); refresh(); if (SHELL) shell('ready', {}).then(function (j) { if (j) appOpen(j); }, function () {}); },
    function (e) { if (!D.boot) $('#app').innerHTML = '<main>' + empty('অ্যাপ লোড হয়নি', esc(e.msg), '<button class="btn" data-act="retry">আবার চেষ্টা করুন</button>') + '</main>'; else toast(e.msg); });
}
start();
})();
