(function () {
var $ = function (s) { return document.querySelector(s); }, C = JSON.parse(document.body.dataset.stage), B = document.body.classList;
var calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
function bn(n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x !== undefined) e.textContent = x; return e; }
var COL = [['#FF5A5F', '#B3202B'], ['#FFB020', '#B86E00'], ['#34C37A', '#0E7A45'], ['#3FA9F5', '#1364A8'], ['#A46BF5', '#5E2CAD'], ['#FF7AB8', '#B52D72'], ['#19C6C1', '#077B78'], ['#FF8748', '#B84A10'], ['#9BCB3C', '#5A8210'], ['#6C8CFF', '#2F49B8']];
var speed = 1, busy = false, result = C.result;
function wait(ms) { return new Promise(function (r) { var left = ms, last = performance.now(); (function f() { var n = performance.now(); left -= (n - last) * speed; last = n; if (left <= 0) r(); else setTimeout(f, 30); })(); }); }

/* ---------- শব্দ: ফাইল ছাড়াই ব্রাউজারে তৈরি ---------- */
var ac, out, muted = false, noiseBuf, mixNode;
function audio() {
  if (ac) { if (ac.state === 'suspended') ac.resume(); return; }
  var K = window.AudioContext || window.webkitAudioContext; if (!K) return;
  ac = new K(); out = ac.createGain(); out.gain.value = muted ? 0 : .5; out.connect(ac.destination);
  noiseBuf = ac.createBuffer(1, ac.sampleRate, ac.sampleRate); var d = noiseBuf.getChannelData(0); for (var i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
}
function tone(f, at, len, vol, type, to) { if (!ac) return; var t = ac.currentTime + at, o = ac.createOscillator(), g = ac.createGain(); o.type = type || 'triangle'; o.frequency.setValueAtTime(f, t); if (to) o.frequency.exponentialRampToValueAtTime(to, t + len); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + .012); g.gain.exponentialRampToValueAtTime(0.0001, t + len); o.connect(g); g.connect(out); o.start(t); o.stop(t + len + .05); }
function hit(at, vol, freq) { if (!ac) return; var t = ac.currentTime + at, s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = noiseBuf; f.type = 'bandpass'; f.frequency.value = freq || 1800; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.0001, t + .07); s.connect(f); f.connect(g); g.connect(out); s.start(t, Math.random() * .8, .09); }
function roll(sec) { for (var t = 0; t < sec; t += .052) hit(t, .1 + .38 * t / sec, 900); }
function mixing(on) {
  if (!ac) return;
  if (on && !mixNode) { var s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = noiseBuf; s.loop = true; f.type = 'lowpass'; f.frequency.value = 520; g.gain.value = 0; g.gain.linearRampToValueAtTime(.16, ac.currentTime + .8); s.connect(f); f.connect(g); g.connect(out); s.start(); mixNode = { s: s, g: g }; }
  else if (!on && mixNode) { mixNode.g.gain.linearRampToValueAtTime(0, ac.currentTime + .5); mixNode.s.stop(ac.currentTime + .6); mixNode = null; }
}
function fanfare(big) { [[523, 0], [659, .14], [784, .28], [1047, .42], [784, .62], [1047, .76]].forEach(function (n) { tone(n[0], n[1], n[1] > .7 ? 1.2 : .3, .34, 'sawtooth'); tone(n[0] / 2, n[1], .35, .2); }); if (big) for (var i = 0; i < 14; i++) tone(1200 + Math.random() * 1600, .9 + i * .09, .3, .1, 'sine'); }

/* ---------- বলের মেশিন ---------- */
var cv = $('#cv'), g = cv.getContext('2d'), W, H, dpr, M = { x: 0, y: 0, r: 100, a: 1 }, balls = [], N = 42, power = .16, fly = null, conf = [], spr = [], sprR = 0;
function sprite(d) {
  var r = sprR, c = document.createElement('canvas'), s = Math.ceil(r * 2 * dpr) + 4; c.width = c.height = s; var k = c.getContext('2d'); k.scale(dpr, dpr); k.translate(s / dpr / 2, s / dpr / 2);
  var q = k.createRadialGradient(-r * .34, -r * .42, r * .08, 0, 0, r); q.addColorStop(0, '#fff'); q.addColorStop(.32, COL[d][0]); q.addColorStop(1, COL[d][1]); k.fillStyle = q; k.beginPath(); k.arc(0, 0, r, 0, 7); k.fill();
  k.fillStyle = '#fff'; k.beginPath(); k.arc(0, 0, r * .6, 0, 7); k.fill(); k.fillStyle = '#062438'; k.font = '800 ' + r * 1.02 + 'px Anek,sans-serif'; k.textAlign = 'center'; k.textBaseline = 'middle'; k.fillText(d, 0, r * .08); return c;
}
function size() {
  dpr = Math.min(devicePixelRatio || 1, 1.5); W = innerWidth; H = innerHeight; cv.width = W * dpr; cv.height = H * dpr;
  var b = $('#machine').getBoundingClientRect(), port = W < H, old = M.r, h = b.height;
  M.r = Math.max(50, Math.min(h * .405, W * (port ? .4 : B.contains('list') ? .13 : .19))); M.x = b.left + b.width / 2; M.y = b.top + Math.max(M.r + 6, (h - M.r * 2.4) / 2 + M.r);
  sprR = M.r * .118; for (var i = 0; i < 10; i++) spr[i] = sprite(i);
  balls.forEach(function (p) { p.x *= M.r / old; p.y *= M.r / old; });
}
function fill() { balls = []; for (var i = 0; i < N; i++) { var a = Math.random() * 6.28, q = Math.random() * .7 * M.r; balls.push({ x: Math.cos(a) * q, y: Math.sin(a) * q, vx: 0, vy: 0, d: i % 10, t: Math.random() * 6.28, w: 0 }); } }
function step(dt) {
  var R = M.r, r = sprR, i, j, p, q, G = R * 5.5;
  for (i = 0; i < balls.length; i++) {
    p = balls[i]; p.vy += G * dt;
    // নিচ থেকে হাওয়া: মাঝখানে ওপরে ঠেলে, পাশে ঘোরায়
    var lift = Math.max(0, 1 - Math.abs(p.x) / (R * .55)) * Math.max(0, .35 + p.y / R);
    p.vy -= G * lift * (power > .5 ? 6.5 : 2.1) * dt * (.6 + Math.random() * .8);
    p.vx += (Math.random() - .5) * R * 60 * power * dt - p.y * 5 * power * dt;
    var v = Math.hypot(p.vx, p.vy), mx = R * (power > .5 ? 5.2 : 2); if (v > mx) { p.vx *= mx / v; p.vy *= mx / v; }
    p.x += p.vx * dt; p.y += p.vy * dt; p.t += p.w * dt;
    var d = Math.hypot(p.x, p.y), lim = R - r - 3;
    if (d > lim) { var nx = p.x / d, ny = p.y / d, vn = p.vx * nx + p.vy * ny; p.x = nx * lim; p.y = ny * lim; if (vn > 0) { p.vx -= 1.72 * vn * nx; p.vy -= 1.72 * vn * ny; } p.w = (p.vx * -ny + p.vy * nx) / r * .5; }
  }
  for (i = 0; i < balls.length; i++) for (j = i + 1; j < balls.length; j++) {
    p = balls[i]; q = balls[j]; var dx = q.x - p.x, dy = q.y - p.y, dd = dx * dx + dy * dy;
    if (dd < 4 * r * r && dd > .01) { var e = Math.sqrt(dd), ox = dx / e, oy = dy / e, over = (2 * r - e) / 2; p.x -= ox * over; p.y -= oy * over; q.x += ox * over; q.y += oy * over; var rel = (p.vx - q.vx) * ox + (p.vy - q.vy) * oy; if (rel > 0) { rel *= .92; p.vx -= rel * ox; p.vy -= rel * oy; q.vx += rel * ox; q.vy += rel * oy; } }
  }
}
function ball(d, x, y, t, s) { g.save(); g.translate(x, y); g.rotate(t); var k = sprR * 2 * (s || 1) + 4 / dpr; g.drawImage(spr[d], -k / 2, -k / 2, k, k); g.restore(); }
function machine() {
  var x = M.x, y = M.y, R = M.r; g.save(); g.globalAlpha = M.a;
  // পায়া
  g.fillStyle = '#04263C'; g.beginPath(); g.moveTo(x - R * .5, y + R * .8); g.lineTo(x + R * .5, y + R * .8); g.lineTo(x + R * .68, y + R * 1.34); g.lineTo(x - R * .68, y + R * 1.34); g.fill();
  g.fillStyle = '#FFC93C'; g.fillRect(x - R * .74, y + R * 1.32, R * 1.48, R * .07); g.fillStyle = '#062F4A'; g.beginPath(); g.arc(x, y + R * 1.12, R * .16, 0, 7); g.fill(); g.lineWidth = R * .025; g.strokeStyle = '#FFC93C'; g.stroke();
  // কাচ
  g.fillStyle = 'rgba(3,38,62,.55)'; g.beginPath(); g.arc(x, y, R, 0, 7); g.fill();
  balls.forEach(function (p) { ball(p.d, x + p.x, y + p.y, p.t); });
  var q = g.createRadialGradient(x - R * .35, y - R * .45, R * .05, x, y, R); q.addColorStop(0, 'rgba(255,255,255,.34)'); q.addColorStop(.35, 'rgba(255,255,255,.05)'); q.addColorStop(.85, 'rgba(255,255,255,0)'); q.addColorStop(1, 'rgba(190,232,255,.4)'); g.fillStyle = q; g.beginPath(); g.arc(x, y, R, 0, 7); g.fill();
  g.lineWidth = R * .035; g.strokeStyle = '#FFC93C'; g.stroke(); g.lineWidth = R * .035; g.lineCap = 'round'; g.strokeStyle = 'rgba(255,255,255,.6)'; g.beginPath(); g.arc(x, y, R * .87, 3.6, 4.3); g.stroke();
  g.restore();
}
function burst(n) { if (calm) n = 24; for (var i = 0; i < n; i++) { var L = i % 2; conf.push({ x: L ? W + 10 : -10, y: H * .72, vx: (L ? -1 : 1) * (.25 + Math.random() * .85) * W * .8, vy: -(.7 + Math.random() * .75) * H * 1.15, c: COL[i % 10][0], s: 6 + Math.random() * 9, a: Math.random() * 6, w: (Math.random() - .5) * 14, l: 0 }); } }
var last = 0;
function frame(n) {
  var dt = Math.min(.034, (n - last) / 1000 || 0); last = n; g.setTransform(dpr, 0, 0, dpr, 0, 0); g.clearRect(0, 0, W, H);
  if (B.contains('done')) M.a = Math.max(0, M.a - dt * 2); else M.a = Math.min(1, M.a + dt * 2);
  if (M.a > 0) { if (!calm || !last) { step(dt / 2); step(dt / 2); } machine(); }
  if (fly) { // মেশিনের মুখ থেকে নিজের ঘরে
    fly.p = Math.min(1, fly.p + dt * speed / fly.len); var p = fly.p, e = p < .5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2, u = 1 - e;
    var x = u * u * fly.x0 + 2 * u * e * fly.x0 + e * e * fly.x1, y = u * u * fly.y0 + 2 * u * e * (fly.y0 + (fly.y1 - fly.y0) * .55) + e * e * fly.y1;
    ball(fly.d, x, y, (1 - p) * 9 * (fly.x1 < fly.x0 ? 1 : -1), 1.25 + (fly.s1 - 1.25) * e); if (p >= 1) { var f = fly; fly = null; f.done(); }
  }
  for (var i = conf.length - 1; i >= 0; i--) { var c = conf[i]; c.l += dt; c.vy += H * 1.15 * dt; c.vx *= 1 - 1.1 * dt; if (c.vy > H * .26) c.vy = H * .26; c.x += c.vx * dt; c.y += c.vy * dt; c.a += c.w * dt; if (c.y > H + 20) { conf.splice(i, 1); continue; } g.save(); g.translate(c.x, c.y); g.rotate(c.a); g.scale(1, Math.cos(c.a * 2.3)); g.fillStyle = c.c; g.fillRect(-c.s / 2, -c.s / 3, c.s, c.s * .66); g.restore(); }
  requestAnimationFrame(frame);
}

/* ---------- ড্রয়ের ধাপ ---------- */
var slots = [].slice.call(document.querySelectorAll('#slots i')), say = function (t) { $('#say').textContent = t; };
var NTH = ['প্রথম', 'দ্বিতীয়', 'তৃতীয়', 'চতুর্থ', 'পঞ্চম', 'ষষ্ঠ', 'সপ্তম', 'অষ্টম', 'নবম', 'শেষ'];
function reset() { slots.forEach(function (s) { s.className = ''; s.textContent = ''; }); $('#win').textContent = ''; $('#win').className = ''; $('#live').textContent = ''; B.remove('done', 'hot', 'list'); conf = []; if (balls.length < N) fill(); say(''); }
function drop(i, d) {
  return new Promise(function (ok) {
    var b = slots[i].getBoundingClientRect(), best = 0; balls.forEach(function (p, k) { if (p.y > balls[best].y) best = k; }); if (balls.length) balls.splice(best, 1);
    tone(320, 0, .22, .3, 'sine', 900);
    fly = { d: d, p: 0, len: i === 9 ? 2.2 : 1.6, x0: M.x, y0: M.y + M.r * 1.12, x1: b.left + b.width / 2, y1: b.top + b.height / 2, s1: b.width / 2 / sprR, done: function () {
      var s = slots[i]; s.className = 'on'; s.style.setProperty('--c', COL[d][0]); s.style.setProperty('--d', COL[d][1]); s.appendChild(el('span', '', d)); hit(0, .5, 700); tone(440 * Math.pow(2, i / 12), .02, .5, .32); ok();
    } };
  });
}
async function count() { for (var k = 3; k; k--) { var c = $('#count'); c.className = ''; c.textContent = bn(k); void c.offsetWidth; c.className = 'go'; tone(k > 1 ? 440 : 660, 0, .3, .35); await wait(900); } $('#count').textContent = ''; }
// এক চাপে একটা নম্বর; প্রতিটার পর কারা টিকে আছে সেই তালিকা
var go = null;
// প্রতিটা নম্বরের আগে মেশিন কত সেকেন্ড ঘুরবে; শেষ তিনটায় একটু বেশি। এই কম্পিউটারে মনে থাকে
var PACE = [3, 5, 8, 12], pace = 5; try { pace = PACE.indexOf(+localStorage.pace) < 0 ? 5 : +localStorage.pace; } catch (e) {}
function paceUi() { $('#pace').textContent = 'সময়: ' + bn(pace) + ' সেকেন্ড'; }
function press1(label, hint) {
  return new Promise(function (ok) {
    var b = $('#step'); b.textContent = label; b.hidden = false; $('#skip').hidden = true; say(B.contains('fs') ? '' : hint || ''); size(); wake(); var v = $('#live'); if (v.scrollHeight > v.clientHeight + 1) refit();
    go = function () { go = null; b.hidden = true; $('#skip').hidden = false; speed = 1; size(); ok(); };
  });
}
async function show(r) {
  var st = r.steps && r.steps.length === 11 ? r.steps : null; B.add('hot'); if (st) { B.add('list'); board(r, 0); } size();
  for (var i = 0; i < 10; i++) {
    if (i) await press1('পরের নম্বর (' + bn(i + 1) + '/১০)', bn(i) + 'টি নম্বর উঠেছে');
    power = 1; mixing(true); slots[i].className = 'next'; say(NTH[i] + ' সংখ্যা'); var t = (pace + Math.max(0, i - 6)) * 1000; if (i > 6) roll(t / 1000); await wait(t); await drop(i, +r.number[i]); power = .16; mixing(false);
    if (st) { await wait(450); await out1(r, i + 1); board(r, i + 1); }
  }
  await press1('ফলাফল দেখুন', 'ড্র নম্বর সম্পূর্ণ'); B.remove('list'); B.add('done'); size(); await winners(r);
}
// যারা এই নম্বরে বাদ পড়ল তাদের কার্ড লাল হয়ে সরে যায়
async function out1(r, k) {
  var n = 0; [].forEach.call(document.querySelectorAll('#live .mini'), function (e) { if (e.dataset.c.slice(0, k) !== r.number.slice(0, k)) { e.classList.add('gone'); n++; } });
  if (r.steps[k - 1].p > r.steps[k].p) tone(300, 0, .35, .22, 'sawtooth', 120); if (n) await wait(1100);
}
var seen = null; // পর্দার মাপ বদলালে তালিকা আবার মাপমতো বসে
function refit() { if (seen && B.contains('list') && !$('.mini.gone')) board(seen[0], seen[1]); }
function board(r, k) {
  seen = [r, k];
  var s = r.steps[k], was = k ? r.steps[k - 1] : s, box = $('#live'), n = k, hd = el('div', 'cnt'), d; box.textContent = '';
  d = el('div', 'in'); d.appendChild(el('b', '', bn(s.p))); d.appendChild(el('span', '', k ? 'জন টিকে আছে' : 'জন অংশ নিচ্ছে')); hd.appendChild(d);
  if (k) { d = el('div', 'off'); d.appendChild(el('b', '', bn(was.p - s.p))); d.appendChild(el('span', '', 'জন বাদ গেল')); hd.appendChild(d); }
  box.appendChild(hd);
  if (!k) { box.appendChild(el('p', 'hint', 'মোট ' + bn(s.c) + 'টি কার্ড। প্রতিটা নম্বরের পর যাদের কার্ড মিলবে, তারাই থাকবে।')); return; }
  while (n && !r.steps[n].p) n--;
  if (n < k) box.appendChild(el('p', 'hint', n ? 'আর কেউ টিকে নেই। সবচেয়ে দূর পর্যন্ত, ' + bn(n) + 'টি নম্বর মিলিয়ে গিয়েছিল:' : 'প্রথম নম্বরেই সবাই বাদ পড়েছে।')); if (!n) return;
  if (n === k && s.c > s.p) box.appendChild(el('p', 'hint', 'তাদের ' + bn(s.c) + 'টি কার্ড'));
  var l = r.steps[n].l, ls = el('div', 'minis' + (l.length < 4 ? ' few' : '') + (n < k ? ' old' : '')); box.appendChild(ls);
  l.forEach(function (w, i) { var m = el('div', 'mini'), e = el('em'); m.dataset.c = w.card; m.style.animationDelay = Math.min(i * .04, .6) + 's'; m.appendChild(el('b', '', w.name)); m.appendChild(el('small', '', w.phone)); w.card.split('').forEach(function (c, x) { e.appendChild(el('i', x < n ? 'hit' : '', c)); }); m.appendChild(e); ls.appendChild(m); });
  var more = el('p', 'more'), fit = function () { more.textContent = r.steps[n].c > ls.children.length ? 'আরও ' + bn(r.steps[n].c - ls.children.length) + 'টি কার্ড' : ''; }; box.appendChild(more); fit();
  while (ls.children.length > 1 && box.scrollHeight > box.clientHeight + 1) { ls.lastChild.remove(); fit(); } // পর্দায় যতগুলো ধরে
}
function ticket(w, delay) {
  var t = el('div', 'tk'); t.style.animationDelay = delay + 's'; t.appendChild(el('b', '', w.name)); t.appendChild(el('small', '', w.phone)); var e = el('em');
  w.card.split('').forEach(function (c, i) { e.appendChild(el('i', w.hit[i] ? 'hit' : '', c)); }); t.appendChild(e); return t;
}
async function winners(r) {
  var box = $('#win'), by = {}, keys = [];
  r.winners.forEach(function (w) { var k = w.title; if (!by[k]) { by[k] = []; keys.push(k); } by[k].push(w); });
  if (!keys.length) { box.appendChild(el('h2', '', 'এবার কারও নম্বর মেলেনি')); box.appendChild(el('p', '', 'সবচেয়ে বেশি মিল ছিল ' + bn(r.best) + 'টি। পরের ড্রতে আবার সুযোগ!')); say(''); tone(392, 0, .5, .25); tone(330, .3, .8, .25); return; }
  keys.reverse(); // কম মিল আগে, সবচেয়ে বেশি মিল সবার শেষে
  for (var i = 0; i < keys.length; i++) {
    var l = by[keys[i]], top = i === keys.length - 1, max = innerWidth < innerHeight ? 4 : 8; box.textContent = ''; say('');
    if (speed === 1) roll(1.5); say(/মিলেছে$/.test(keys[i]) ? keys[i] + '…' : keys[i] + ' পাচ্ছেন…'); await wait(1700); say('');
    box.className = l.length === 1 ? 'one' : l.length > 3 ? 'many' : ''; box.appendChild(el('h2', '', keys[i])); box.appendChild(el('p', '', l[0].prize || ''));
    var pp = el('div', 'people'); l.slice(0, max).forEach(function (w, k) { pp.appendChild(ticket(w, .25 + k * .18)); }); if (l.length > max) pp.appendChild(el('span', 'more', 'আরও ' + bn(l.length - max) + ' জন')); box.appendChild(pp);
    fanfare(top); burst(top ? 220 : 70); if (top) { await wait(1400); burst(160); } await wait(top ? 1200 : 4200);
  }
  say('অভিনন্দন! মোট বিজয়ী ' + bn(r.winners.length) + ' জন');
}
function post(act) {
  var f = new FormData(); f.append('do', act); f.append('csrf', C.csrf);
  return fetch(location.href, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error); return j; }); }, function () { throw new Error('সার্ভারে পৌঁছানো যায়নি। পাতাটা রিফ্রেশ করে দেখুন ড্র হয়েছে কি না।'); });
}
function ui(run) { busy = run; $('#go').hidden = run || (!!result && !C.demo); $('#again').hidden = run || !result; $('#next').hidden = run || !result || C.demo; $('#step').hidden = true; $('#skip').hidden = !run; size(); }
async function play(get) {
  if (busy) return; audio(); speed = 1; reset(); ui(true);
  try { var both = await Promise.all([get(), count()]); result = both[0]; await show(result); if (!C.demo) await post('shown').then(function (x) { C.held = false; return x; }).catch(function () { return wait(2500).then(function () { return post('shown'); }); }).catch(function () { say('ফল অ্যাপে পাঠানো যায়নি। ইন্টারনেট দেখে "আবার দেখান" চাপুন, নইলে এক ঘণ্টা পর নিজে যাবে।'); }); }
  catch (e) { power = .16; mixing(false); reset(); say(e.message || 'সমস্যা হয়েছে। আবার চেষ্টা করুন।'); }
  speed = 1; go = null; ui(false); wake();
}
$('#go').onclick = function () { play(function () { return post(C.demo ? 'demo' : 'run'); }); };
$('#step').onclick = function () { if (go) go(); };
$('#again').onclick = function () { play(function () { return Promise.resolve(result); }); };
$('#next').onclick = function () { var b = this; b.disabled = true; post('next').then(function (r) { // পাতা না বদলে, যাতে ফুলস্ক্রিন থেকে যায়
    b.disabled = false; history.replaceState(null, '', 'stage.php?id=' + r.id); document.title = r.title; result = null; C.held = false; C.pool = r.pool; reset(); ui(false); idle();
  }, function (e) { b.disabled = false; say(e.message); }); };
$('#pace').onclick = function () { pace = PACE[(PACE.indexOf(pace) + 1) % PACE.length]; try { localStorage.pace = pace; } catch (e) {} paceUi(); }; paceUi();
$('#skip').onclick = function () { speed = 6; };
$('#mute').onclick = function () { muted = !muted; if (out) out.gain.value = muted ? 0 : .5; $('#mute').setAttribute('aria-pressed', muted); $('#mute').textContent = muted ? 'শব্দ চালু' : 'শব্দ বন্ধ'; };
$('#full').onclick = function () { if (document.fullscreenElement) document.exitFullscreen(); else if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {}); };
var qt; function wake() { B.remove('quiet'); clearTimeout(qt); qt = setTimeout(function () { if (busy) B.add('quiet'); }, 2500); } // ড্র চলার সময় বাটন ও মাউস লুকায়
addEventListener('mousemove', wake); addEventListener('touchstart', wake); addEventListener('resize', function () { size(); refit(); });

function idle() {
  say(C.demo ? 'শব্দ ও পর্দা ঠিক আছে কি না দেখে নিন' : result ? C.held ? 'এই ড্র মাঝপথে থেমেছিল। "আবার দেখান" চেপে শুরু থেকে দেখান, তারপর ফল অ্যাপে যাবে।' : 'এই ড্র হয়ে গেছে' : C.pool ? '' : 'ড্র করার মতো কোনো চালু কার্ড নেই');
  $('#go').disabled = !C.demo && !result && !C.pool;
}

/* কিবোর্ড: Space বা Enter দিয়ে শুরু, ড্র হয়ে গেলে আবার দেখান */
function press(id) { var b = $(id); if (!b.hidden && !b.disabled) b.click(); }
function main() { if (go) return go(); if (busy) return; if (result && !C.demo) press('#again'); else press('#go'); }
document.addEventListener('keydown', function (e) {
  if (e.ctrlKey || e.metaKey || e.altKey) return; var k = e.key.toLowerCase(), enter = k === ' ' || k === 'enter';
  if (enter && !B.contains('fs') && document.activeElement.closest('.tools')) return; // নিচের ছোট বাটন ট্যাব দিয়ে ধরা থাকলে সেটাই চলবে
  var act = enter ? main : { n: function () { press('#next'); }, f: function () { press('#full'); }, m: function () { press('#mute'); }, s: function () { press('#skip'); }, t: function () { press('#pace'); if (B.contains('fs')) { say('প্রতি নম্বরে ' + bn(pace) + ' সেকেন্ড'); setTimeout(function () { if (/সেকেন্ড$/.test($('#say').textContent)) say(''); }, 1500); } } }[k];
  if (act) { e.preventDefault(); if (!e.repeat) act(); }
});
document.addEventListener('keyup', function (e) { if (e.key === ' ' && !document.activeElement.closest('.tools')) e.preventDefault(); });
// টাচ স্ক্রিনে কিবোর্ড নেই, তাই ফুলস্ক্রিনে পর্দায় ছুঁলেও চলে
document.addEventListener('click', function (e) { if (e.pointerType === 'touch' && B.contains('fs') && !e.target.closest('button,a')) main(); });
var fsq = matchMedia('(display-mode: fullscreen)'); // F11 দিয়ে করলেও ধরে
function full() { var on = !!document.fullscreenElement || fsq.matches; if (on !== B.contains('fs')) { B.toggle('fs', on); if (on && document.activeElement) document.activeElement.blur(); } $('#full').textContent = on ? 'ছোট করুন' : 'ফুলস্ক্রিন'; setTimeout(function () { size(); refit(); }, 60); }
document.addEventListener('fullscreenchange', full); if (fsq.addEventListener) fsq.addEventListener('change', full); full();

size(); ui(false); idle();
size(); fill(); requestAnimationFrame(frame);
if (document.fonts && document.fonts.load) document.fonts.load('800 40px Anek', '0').then(size, function () {});
})();
