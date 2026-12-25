// অ্যাপ ও সার্ভারের যোগাযোগ।
// একই ডোমেইনে চললে ফাঁকা রাখুন। মোবাইল অ্যাপের ভেতরে বসালে আপনার ঠিকানা দিন, যেমন 'https://example.com/'
var SERVER = '';
var Store = {
  get: function (k, d) { try { var v = localStorage.getItem(k); return v ? JSON.parse(v) : d; } catch (e) { return d; } },
  set: function (k, v) { v = JSON.stringify(v); try { localStorage.setItem(k, v); } catch (e) {} }
};
// অ্যান্ড্রয়েড অ্যাপের সঙ্গে কথা: android/ ফোল্ডারের MainActivity শুধু নিজের সাইটের মূল পাতায় LuckyApp দেয়
var SHELL = window.LuckyApp && LuckyApp.postMessage ? LuckyApp : null, shellWait = {}, shellNo = 0;
if (SHELL) SHELL.onmessage = function (e) { var m = JSON.parse(e.data), w = shellWait[m.id]; delete shellWait[m.id]; if (w) { if (m.err) w[1]({ msg: m.err }); else w[0](m.ok); } };
function shell(t, d) { return new Promise(function (ok, no) { d.id = ++shellNo; d.t = t; shellWait[d.id] = [ok, no]; SHELL.postMessage(JSON.stringify(d)); }); }
var EMPTY = { user: null, orders: [], notes: [], coupons: [], sellers: [], points: { total: 0, log: [] }, recharges: [] };
var D = { boot: Store.get('boot', null), me: Store.get('me', EMPTY), token: Store.get('token', '') };
// লগইন ছাড়া এই ফোনকে চেনার গোপন চাবি: এতেই নিজের অর্ডার আর নোটিফিকেশন আসে
D.guest = Store.get('guest', '');
if (!/^[a-f0-9]{64}$/.test(D.guest)) { D.guest = Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(32)), function (b) { return ('0' + b.toString(16)).slice(-2); }).join(''); Store.set('guest', D.guest); }
function digits(s) { return String(s).replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/[^0-9]/g, ''); }
// কুপন নম্বর: বড় হাতের অক্ষর ও সংখ্যা
function codeText(s) { return String(s).replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).toUpperCase().replace(/[^A-Z0-9]/g, '').replace(/O/g, '0').replace(/[IL]/g, '1'); }

var Api = {
  call: function (a, body) {
    var h = { 'Content-Type': 'application/json', 'X-Guest': D.guest }; if (D.token) h['X-Token'] = D.token;
    return fetch(SERVER + 'api/?a=' + a, { method: 'POST', headers: h, body: JSON.stringify(body || {}) }).then(function (r) {
      return r.json().then(function (j) {
        if (r.ok) return j;
        if (j.login) Api.forget();
        throw { msg: j.error, login: j.login };
      }, function () { throw { msg: 'সার্ভারে সমস্যা হয়েছে। একটু পরে আবার চেষ্টা করুন।' }; });
    }, function () { throw { msg: 'ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।' }; });
  },
  boot: function () { return Api.call('boot').then(function (b) { D.boot = b; Store.set('boot', b); }); },
  state: function () {
    var t = D.token;
    return Api.call(t ? 'state' : 'guest').then(function (s) {
      if (D.token !== t) return; // মাঝপথে লগইন বা লগআউট হয়েছে
      if (!t) { var k = Store.get('noteseen', 0); s.notes.forEach(function (n) { n.seen = n.id <= k; }); s = { user: null, orders: s.orders, notes: s.notes, coupons: [], sellers: [], points: s.points, recharges: s.recharges }; }
      D.me = s; Store.set('me', s);
    });
  },
  // ফোনে সেভ থাকা কার্ডের মেয়াদ মিলিয়ে নেয়; কিছু বদলালে true
  sync: function () {
    var l = Store.get('cards', []); if (!l.length) return Promise.resolve(false);
    return Api.call('sync', { cards: l.map(function (c) { return c.card_no; }) }).then(function (r) {
      // দোকান থেকে মুছে ফেলা কার্ড এই ফোন থেকেও সরে যায় (সার্ভার একবারে ২০০টা পর্যন্ত মেলায়)
      var has = {}, sent = {}, was = Store.get('cards', []); r.cards.forEach(function (c) { has[c.card_no] = 1; }); l.slice(0, 200).forEach(function (c) { sent[c.card_no] = 1; });
      var left = was.filter(function (c) { return !sent[c.card_no] || has[c.card_no]; }); if (left.length < was.length) Store.set('cards', left);
      return Api.fresh(r.cards) || left.length < was.length;
    }, function () { return false; });
  },
  fresh: function (cards) {
    var m = {}, ch = false, l = Store.get('cards', []); cards.forEach(function (c) { m[c.card_no] = c; });
    l.forEach(function (c) { var n = m[c.card_no]; if (n && (n.expires_at !== c.expires_at || (n.status && n.status !== (c.status || 'active')))) { c.expires_at = n.expires_at; if (n.status) c.status = n.status; ch = true; } });
    if (ch) Store.set('cards', l); return ch;
  },
  enter: function (a, body) { return Api.call(a, body).then(function (r) { return Api.took(r.token); }); },
  took: function (t) { D.token = t; Store.set('token', t); return Api.state(); },
  forget: function () { D.token = ''; D.me = EMPTY; Store.set('token', ''); Store.set('me', EMPTY); },
  // কাজ শেষে নিজের তথ্য নতুন করে আনে; আনতে না পারলেও কাজটা সফল ধরা হয়
  act: function (a, body) { return Api.call(a, body).then(function (r) { return Api.state().then(function () { return r; }, function () { return r; }); }); }
};
