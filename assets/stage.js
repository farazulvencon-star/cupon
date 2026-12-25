(function () {
var $ = function (s) { return document.querySelector(s); }, C = JSON.parse(document.body.dataset.stage), B = document.body.classList;
var calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
function bn(n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x !== undefined) e.textContent = x; return e; }
var COL = [['#F0483E', '#7A0B0B'], ['#5A4C50', '#150D0F'], ['#F3C65A', '#8A5A0C'], ['#C9202B', '#4E0508'], ['#7C6A6E', '#1E1416'], ['#FF6A4D', '#8E1A0E'], ['#E0A93A', '#6E4306'], ['#A5151F', '#38040A'], ['#4A3D41', '#0E0809'], ['#F7D98B', '#9A6B17']];
var CONF = ['#F2B632', '#C9202B', '#1C0D0E', '#FF6A4D', '#A30F0F'];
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
function beat(at, vol) { tone(92, at, .17, vol, 'triangle', 48); hit(at, vol * .5, 140); tone(80, at + .24, .2, vol * .7, 'triangle', 42); }
// গা ছমছমে লম্বা সুর, মাঝে মাঝে
function eerie(vol) { if (!ac) return; var h = [311, 370, 415, 466, 622][Math.random() * 5 | 0]; [h, h * 1.006].forEach(function (f) { var t = ac.currentTime, o = ac.createOscillator(), g = ac.createGain(); o.type = 'sine'; o.frequency.setValueAtTime(f, t); o.frequency.linearRampToValueAtTime(f * .94, t + 3); g.gain.setValueAtTime(0, t); g.gain.linearRampToValueAtTime(vol, t + 1.1); g.gain.linearRampToValueAtTime(0, t + 3); o.connect(g); g.connect(out); o.start(t); o.stop(t + 3.1); }); }
function boom() { tone(150, 0, .9, .8, 'sine', 34); hit(0, .8, 260); hit(.02, .4, 2400); tone(1320, .05, 1.1, .1, 'sine'); tone(1980, .1, 1.3, .06, 'sine'); }
var dr;
function drone(on, sec) { // শুধু নম্বর ওঠার সময় বাজে, ধীরে বাড়ে
  if (!ac || on === !!dr) return; if (!on) { dr.g.gain.cancelScheduledValues(ac.currentTime); dr.g.gain.setTargetAtTime(0, ac.currentTime, .12); dr.o.forEach(function (o) { o.stop(ac.currentTime + 1.1); }); dr = null; return; }
  var g = ac.createGain(), f = ac.createBiquadFilter(); f.type = 'lowpass'; f.frequency.value = 330; g.gain.value = 0; g.gain.linearRampToValueAtTime(.05, ac.currentTime + 2); g.gain.linearRampToValueAtTime(.17, ac.currentTime + Math.max(3, sec || 0)); f.connect(g); g.connect(out);
  dr = { g: g, o: [73.4, 74.1, 110, 130.8].map(function (h) { var o = ac.createOscillator(); o.type = 'sawtooth'; o.frequency.value = h; o.connect(f); o.start(); return o; }) };
}
function fanfare(big) { [[523, 0], [659, .14], [784, .28], [1047, .42], [784, .62], [1047, .76]].forEach(function (n) { tone(n[0], n[1], n[1] > .7 ? 1.2 : .3, .34, 'sawtooth'); tone(n[0] / 2, n[1], .35, .2); }); if (big) for (var i = 0; i < 14; i++) tone(1200 + Math.random() * 1600, .9 + i * .09, .3, .1, 'sine'); }

/* ---------- বলের মেশিন ---------- */
var cds = [].slice.call(document.querySelectorAll('#cands i')), cv = $('#cv'), g = cv.getContext('2d'), W, H, dpr, M = { x: 0, y: 0, r: 100, a: 1 }, balls = [], N = 46, power = .16, ember = [], conf = [], spr = [], sprR = 0;
function sprite(d) {
  var r = sprR, c = document.createElement('canvas'), s = Math.ceil(r * 2 * dpr) + 4; c.width = c.height = s; var k = c.getContext('2d'); k.scale(dpr, dpr); k.translate(s / dpr / 2, s / dpr / 2);
  var q = k.createRadialGradient(-r * .34, -r * .42, r * .08, 0, 0, r); q.addColorStop(0, '#fff'); q.addColorStop(.32, COL[d][0]); q.addColorStop(1, COL[d][1]); k.fillStyle = q; k.beginPath(); k.arc(0, 0, r, 0, 7); k.fill();
  k.fillStyle = '#fff'; k.beginPath(); k.arc(0, 0, r * .6, 0, 7); k.fill(); k.fillStyle = '#1A0A0B'; k.font = '600 ' + r * 1.02 + 'px Osw,sans-serif'; k.textAlign = 'center'; k.textBaseline = 'middle'; k.fillText(d, 0, r * .08); return c;
}
function size() {
  dpr = Math.min(devicePixelRatio || 1, 1.5); W = innerWidth; H = innerHeight; cv.width = W * dpr; cv.height = H * dpr;
  var b = $('#machine').getBoundingClientRect(), port = W < H, old = M.r, h = b.height;
  M.r = Math.max(50, Math.min(h * .405, W * (port ? .4 : .19))); if (port && B.contains('hot') && !B.contains('done')) M.r = Math.max(50, Math.min(M.r, (h - cds[0].offsetWidth * 2.5) / 2.45)); M.x = b.left + b.width / 2; M.y = b.top + Math.max(M.r + 6, port && B.contains('hot') ? 0 : (h - M.r * 2.4) / 2 + M.r);
  sprR = M.r * .118; for (var i = 0; i < 10; i++) spr[i] = sprite(i);
  balls.forEach(function (p) { p.x *= M.r / old; p.y *= M.r / old; });
}
function fill() { balls = []; for (var i = 0; i < N; i++) { var a = Math.random() * 6.28, q = Math.sqrt(Math.random()) * .86 * M.r; balls.push({ x: Math.cos(a) * q, y: Math.sin(a) * q, vx: 0, vy: 0, d: i % 10, t: 0, a: Math.random() * 6.28, w: Math.random() * 6.28 }); } }
// বলগুলো কাচের ভেতর যে যার মতো এদিক-ওদিক ভাসে; একসঙ্গে চাকার মতো ঘোরা বা নিচে জমা হওয়া নেই, তাই কাচ সবসময় ভরা
function step(dt) {
  var R = M.r, r = sprR, i, j, p, q, V = R * (power > .5 ? 2.5 : .4), L = 0, I = 1, mx = 0, my = 0, n = balls.length || 1;
  for (i = 0; i < balls.length; i++) {
    p = balls[i]; p.a += (Math.random() - .5) * 14 * Math.sqrt(dt); if (Math.random() < dt * 1.3) p.a = Math.random() * 6.28;
    var k = Math.min(1, dt * 4); p.vx += (Math.cos(p.a) * V - p.vx) * k; p.vy += (Math.sin(p.a) * V - p.vy) * k;
    L += p.x * p.vy - p.y * p.vx; I += p.x * p.x + p.y * p.y; mx += p.vx / n; my += p.vy / n;
  }
  L /= I; // সবার মিলিত ঘূর্ণন আর একদিকে সরা বাদ
  for (i = 0; i < balls.length; i++) {
    p = balls[i]; p.vx += L * p.y - mx; p.vy -= L * p.x + my; p.x += p.vx * dt; p.y += p.vy * dt; p.w += dt * (power > .5 ? 5 : 1.2); p.t = Math.sin(p.w) * .45;
    var d = Math.hypot(p.x, p.y), lim = R - r - 3;
    if (d > lim) { var nx = p.x / d, ny = p.y / d, vn = p.vx * nx + p.vy * ny; p.x = nx * lim; p.y = ny * lim; if (vn > 0) { p.vx -= 1.8 * vn * nx; p.vy -= 1.8 * vn * ny; } p.a = Math.atan2(-ny, -nx) + (Math.random() - .5) * 2.4; }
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
  g.fillStyle = '#A30F0F'; g.beginPath(); g.moveTo(x - R * .5, y + R * .8); g.lineTo(x + R * .5, y + R * .8); g.lineTo(x + R * .68, y + R * 1.34); g.lineTo(x - R * .68, y + R * 1.34); g.fill();
  g.fillStyle = '#1C0D0E'; g.fillRect(x - R * .74, y + R * 1.32, R * 1.48, R * .07); g.fillStyle = '#fff'; g.beginPath(); g.arc(x, y + R * 1.12, R * .16, 0, 7); g.fill(); g.lineWidth = R * .025; g.strokeStyle = '#1C0D0E'; g.stroke();
  // কাচ
  g.fillStyle = 'rgba(255,255,255,.8)'; g.beginPath(); g.arc(x, y, R, 0, 7); g.fill();
  balls.forEach(function (p) { ball(p.d, x + p.x, y + p.y, p.t); });
  var q = g.createRadialGradient(x - R * .35, y - R * .45, R * .05, x, y, R); q.addColorStop(0, 'rgba(255,255,255,.34)'); q.addColorStop(.35, 'rgba(255,255,255,.05)'); q.addColorStop(.85, 'rgba(255,255,255,0)'); q.addColorStop(1, 'rgba(163,15,15,.2)'); g.fillStyle = q; g.beginPath(); g.arc(x, y, R, 0, 7); g.fill();
  g.lineWidth = R * .035; g.strokeStyle = '#A30F0F'; g.stroke(); g.lineWidth = R * .035; g.lineCap = 'round'; g.strokeStyle = 'rgba(255,255,255,.55)'; g.beginPath(); g.arc(x, y, R * .87, 3.6, 4.3); g.stroke();
  g.restore();
}
function burst(n) { if (calm) n = 24; for (var i = 0; i < n; i++) { var L = i % 2; conf.push({ x: L ? W + 10 : -10, y: H * .72, vx: (L ? -1 : 1) * (.25 + Math.random() * .85) * W * .8, vy: -(.7 + Math.random() * .75) * H * 1.15, c: CONF[i % 5], s: 6 + Math.random() * 9, a: Math.random() * 6, w: (Math.random() - .5) * 14, l: 0 }); } }
var last = 0;
function frame(n) {
  var dt = Math.min(.034, (n - last) / 1000 || 0); last = n; g.setTransform(dpr, 0, 0, dpr, 0, 0); g.clearRect(0, 0, W, H); if (B.contains('list')) return requestAnimationFrame(frame); // পর্দা খোলা থাকলে পেছনে কিছু আঁকার দরকার নেই
  if (B.contains('done')) M.a = Math.max(0, M.a - dt * 2); else M.a = Math.min(1, M.a + dt * 2);
  if (M.a > 0) { if (!calm || !last) { step(dt / 2); step(dt / 2); } machine(); }
  // উড়ন্ত আগুনের কণা
  if (!calm) { if (ember.length < 46) ember.push({ x: Math.random() * W, y: H + 8, v: .04 + Math.random() * .07, s: .8 + Math.random() * 1.9, p: Math.random() * 6 });
    for (var j = ember.length - 1; j >= 0; j--) { var m = ember[j]; m.y -= m.v * H * dt; m.x += Math.sin(n / 1400 + m.p) * 12 * dt; if (m.y < -8) { ember.splice(j, 1); continue; } g.globalAlpha = Math.max(0, Math.min(1, m.y / H)) * (.35 + .3 * Math.sin(n / 300 + m.p)); g.fillStyle = '#C9202B'; g.beginPath(); g.arc(m.x, m.y, m.s, 0, 7); g.fill(); } g.globalAlpha = 1; }
  for (var i = conf.length - 1; i >= 0; i--) { var c = conf[i]; c.l += dt; c.vy += H * 1.15 * dt; c.vx *= 1 - 1.1 * dt; if (c.vy > H * .26) c.vy = H * .26; c.x += c.vx * dt; c.y += c.vy * dt; c.a += c.w * dt; if (c.y > H + 20) { conf.splice(i, 1); continue; } g.save(); g.translate(c.x, c.y); g.rotate(c.a); g.scale(1, Math.cos(c.a * 2.3)); g.fillStyle = c.c; g.fillRect(-c.s / 2, -c.s / 3, c.s, c.s * .66); g.restore(); }
  requestAnimationFrame(frame);
}

/* ---------- ড্রয়ের ধাপ ---------- */
var slots = [].slice.call(document.querySelectorAll('#slots i')), say = function (t) { $('#say').textContent = t; };
var NTH = ['প্রথম', 'দ্বিতীয়', 'তৃতীয়', 'চতুর্থ', 'পঞ্চম', 'ষষ্ঠ', 'সপ্তম', 'অষ্টম', 'নবম', 'শেষ'];
function reset() { slots.forEach(function (s) { s.className = ''; s.textContent = ''; }); $('#win').textContent = ''; $('#win').className = ''; $('#live').textContent = ''; B.remove('done', 'hot', 'list', 'dark', 'focus', 'hush'); clear(); halt(); conf = []; if (balls.length < N) fill(); say(''); }
/* এক নম্বরের পুরো অপেক্ষা: ০ থেকে ৯ দশটা সংখ্যা কাচ থেকে বেরিয়ে দাঁড়ায়, আলো ঘুরে ঘুরে একটা একটা করে বাদ দেয়,
   শেষে দুইটা মুখোমুখি। কোন সংখ্যা উঠবে তা সার্ভারে আগেই ঠিক; এটা শুধু দেখানোর ধরন। */
var live = [], duel = false;
cds.forEach(function (c, n) { c.style.setProperty('--c', COL[n][0]); c.style.setProperty('--d', COL[n][1]); });
function put(c, x, y, k) { c.style.transform = 'translate(' + x + 'px,' + y + 'px) translate(-50%,-50%) scale(' + k + ')'; c.at = [x, y]; }
function place() {
  var b = $('#mid').getBoundingClientRect(), S = cds[0].offsetWidth, wide = W > H;
  live.forEach(function (n, q) {
    if (duel) return put(cds[n], wide ? W / 2 + (q ? 1 : -1) * Math.max(W * .25, M.r + S * 1.2) : W * (q ? .74 : .26), wide ? b.top + b.height * .46 : b.bottom - S * 1.25, wide ? 1.75 : 1.55);
    if (!wide) return put(cds[n], W / 2 + (n % 5 - 2) * S * 1.22, b.bottom - S * (n < 5 ? 1.75 : .6), 1);
    var m = n % 5, up = m < 2, r = M.r + S * .85 + (n < 5 ? up ? 1 - m : 4 - m : up ? m : m - 2) * S * 1.2; put(cds[n], W / 2 + (n < 5 ? -r : r), b.top + b.height * (up ? .25 : .75), 1);
  });
}
function clear() { duel = false; live = []; cds.forEach(function (c) { c.className = ''; c.lastChild.textContent = ''; put(c, M.x, M.y + M.r * .6, .2); }); }
function light(n) { cds.forEach(function (c, k) { c.classList.toggle('lit', k === n); }); }
function pick(a) { return a[Math.random() * a.length | 0]; }
function shards(x, y, col, n) { for (var i = 0; i < n; i++) { var a = Math.random() * 6.28, v = (.1 + Math.random() * .45) * H; conf.push({ x: x, y: y, vx: Math.cos(a) * v, vy: Math.sin(a) * v - H * .2, c: col, s: 4 + Math.random() * 10, a: a, w: (Math.random() - .5) * 18, l: 0 }); } }
async function suspense(d, sec, first, held) {
  var ev = [], at = function (t, f) { ev.push([t, f]); }, loud = function () { return speed === 1; }, rest = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9].filter(function (n) { return n !== d; }), rival, k, j, t = 0, last = performance.now(), nb = sec * .1, ne = 3, p;
  var own = held ? rest.filter(function (n) { return held[n]; }) : []; rival = pick(own.length ? own : rest); rest = rest.filter(function (n) { return n !== rival; }).sort(function () { return Math.random() - .5; });
  clear(); say(first); drone(true, sec); mixing(true); power = 1;
  cds.forEach(function (c, n) { at(sec * (.02 + n * .009), function () { live.push(n); live.sort(); c.className = 'in'; place(); if (loud()) tone(262 * Math.pow(2, n / 12), 0, .3, .16, 'sine'); }); });
  at(sec * .125, function () { say('দশটা সংখ্যা, টিকবে মাত্র একটা'); mixing(false); power = .8; });
  // ৮টা বাদ পড়ে; যত কমে তত সময় নেয়
  var a = sec * .15, a0 = a, end = sec * .7, sum = 0; for (j = 0; j < 8; j++) sum += 1 + j * .28;
  rest.forEach(function (out, j) {
    var w = (end - a) * (1 + j * .28) / sum, hops = 3 + (Math.random() * 3 | 0), was = -1, s0 = a0; a0 += w;
    for (var h = 0; h < hops; h++) (function (h) { at(s0 + w * .62 * Math.pow(h / hops, 1.35), function () { var o = live.filter(function (n) { return n !== was && (h < hops - 1 || n !== out); }); was = pick(o); light(was); if (loud()) tone(760 + h * 40, 0, .06, .16, 'square'); }); })(h);
    at(s0 + w * .62, function () { light(out); cds[out].classList.add('fear'); if (loud()) tone(196, 0, w * .36, .2, 'triangle', 330); });
    at(s0 + w * .985, function () {
      var c = cds[out]; light(-1); live = live.filter(function (n) { return n !== out; }); c.className = 'in out'; put(c, c.at[0], c.at[1] + H * .16, .35); shards(c.at[0], c.at[1] - H * .16, COL[out][0], calm ? 4 : 14);
      if (loud()) { hit(0, .6, 1500); hit(.04, .4, 500); tone(240, 0, .4, .26, 'sawtooth', 60); }
      say(live.length > 3 ? 'আর ' + bn(live.length) + 'টা বাকি' : live.length === 3 ? 'শেষ তিনটা…' : '');
    });
  });
  // মুখোমুখি: আলো একবার এর ওপর, একবার ওর ওপর, ধীরে ধীরে থামে
  at(sec * .72, function () {
    duel = true; B.add('focus'); place(); say(live[0] + ' নাকি ' + live[1] + '?'); if (loud()) { tone(98, 0, 1.4, .4, 'triangle', 65); hit(0, .5, 220); }
    live.forEach(function (n) { cds[n].classList.add('fin'); if (held) cds[n].lastChild.textContent = held[n] ? bn(held[n]) + 'টি কার্ড টিকবে' : 'কেউ টিকবে না'; });
  });
  var x = sec * .77, g1 = .28, q = 0, stop = sec - 1.7; while (x < stop) { (function (q) { at(x, function () { light(live[q % 2]); if (loud()) tone(q % 2 ? 494 : 415, 0, .16, .2, 'triangle'); }); })(q++); x += g1; g1 *= 1.16; }
  at(sec - 1.5, function () { light(-1); B.add('hush'); say('এবার…'); drone(false); }); // ফল আসার আগে এক মুহূর্ত নীরবতা
  ev.sort(function (a, b) { return a[0] - b[0]; });
  while (t < sec) {
    await new Promise(function (r) { setTimeout(r, 30); }); var n = performance.now(); t += (n - last) / 1000 * speed; last = n; p = Math.min(1, t / sec);
    while (ev.length && ev[0][0] <= t) ev.shift()[1]();
    if (speed > 1 || sec - t < 1.6) continue;
    if (t >= nb) { beat(0, .26 + .55 * p); nb = t + 1.3 - .8 * p; var sh = $('#shade'); sh.classList.remove('thump'); void sh.offsetWidth; sh.classList.add('thump'); }
    if (t >= ne) { eerie(.04 + .06 * p); ne = t + 4 + Math.random() * 4; }
  }
  while (ev.length) ev.shift()[1](); drone(false); mixing(false); power = .4; speed = 1;
}
async function drop(i, d) {
  var w = cds[d], l = cds[live.filter(function (n) { return n !== d; })[0]], b = slots[i].getBoundingClientRect(), S = w.offsetWidth;
  if (l) { l.className = 'in fin out'; put(l, l.at[0], l.at[1] + H * .2, .3); shards(l.at[0], l.at[1] - H * .2, l.style.getPropertyValue('--c'), calm ? 8 : 46); hit(0, .7, 1200); } // আগে একটা ভাঙে
  await wait(260); B.remove('hush'); live = [d]; w.className = 'in fin win'; w.lastChild.textContent = ''; put(w, w.at[0], w.at[1], W > H ? 2.1 : 1.8); say(''); boom(); await wait(2300);
  B.remove('focus'); w.className = 'in fly'; put(w, b.left + b.width / 2, b.top + b.height / 2, b.width / S); tone(520, 0, .5, .12, 'sine', 260); await wait(820);
  var s = slots[i]; s.className = 'on'; s.style.setProperty('--c', COL[d][0]); s.style.setProperty('--d', COL[d][1]); s.appendChild(el('span', '', d)); clear(); hit(0, .5, 700); power = .16;
}
async function count() { for (var k = 3; k; k--) { var c = $('#count'); c.className = ''; c.textContent = bn(k); void c.offsetWidth; c.className = 'go'; tone(k > 1 ? 440 : 660, 0, .3, .35); await wait(900); } $('#count').textContent = ''; }
// এক চাপে একটা নম্বর; প্রতিটার পর কারা টিকে আছে সেই তালিকা
var go = null;
// চাপ দেওয়ার পর একটা নম্বর বেরোতে কত সেকেন্ড লাগবে। এই কম্পিউটারে মনে থাকে
var PACE = [15, 30, 45, 60], pace = 30; try { pace = PACE.indexOf(+localStorage.pace2) < 0 ? 30 : +localStorage.pace2; } catch (e) {}
function paceUi() { $('#pace').textContent = 'সময়: ' + bn(pace) + ' সেকেন্ড'; }
function press1(label, hint) {
  return new Promise(function (ok) {
    var b = $('#step'); b.textContent = label; b.hidden = false; $('#skip').hidden = true; say(hint || ''); size(); wake();
    go = function () { go = null; b.hidden = true; $('#skip').hidden = false; speed = 1; size(); ok(); };
  });
}
async function show(r) {
  var st = r.steps && r.steps.length === 11 ? r.steps : null, left = function (k) { return st ? st[k].p ? ' · ' + bn(st[k].p) + (k ? ' জন টিকে আছে' : ' জন অপেক্ষায়') : ' · আর কেউ টিকে নেই' : ''; }; B.add('hot'); size();
  // এই ঘরে কোন সংখ্যা উঠলে কয়টা কার্ড টিকবে; প্রথম নম্বরে তালিকা থাকে না
  var held = function (k) { if (!st || !k || !st[k].p || st[k].l.length !== st[k].c) return null; var o = {}; st[k].l.forEach(function (x) { o[x.card[k]] = (o[x.card[k]] || 0) + 1; }); return o; };
  for (var i = 0; i < 10; i++) {
    if (i) await press1('পরের নম্বর (' + bn(i + 1) + '/১০)', bn(i) + 'টি নম্বর উঠেছে' + left(i));
    B.add('dark'); slots[i].className = 'next'; size(); await suspense(+r.number[i], pace, NTH[i] + ' সংখ্যা' + left(i), held(i)); await drop(i, +r.number[i]); B.remove('dark');
    if (st && st[i].p) { await wait(500); await screen(r, i + 1); await linger(); await shut(); size(); } // তালিকা দেখিয়ে আবার মেশিনে; সবাই আগেই বাদ পড়লে তালিকা আর খোলে না
  }
  await press1('ফলাফল দেখুন', 'ড্র নম্বর সম্পূর্ণ'); B.add('done'); size(); await winners(r);
}
// তালিকা কিছুক্ষণ থাকে, নাম বেশি হলে একবার পুরোটা ওঠা পর্যন্ত (সর্বোচ্চ ৪৫ সেকেন্ড); চাপলে আগেই মেশিনে ফেরে
var stay = 8;
async function linger() {
  var b = $('#back'), end = false; speed = 1; b.hidden = false; $('#skip').hidden = true; wake(); go = function () { end = true; };
  for (var t = 0; t < stay && !end; t += .1) await wait(100); go = null; b.hidden = true; $('#skip').hidden = false; speed = 1;
}

/* ---------- মিলে যাওয়া সবার পর্দা ---------- */
var seen = null, sc = 0; // seen: পর্দার মাপ বদলালে আবার মাপমতো বসে
function halt() { sc++; }
async function shut() { halt(); $('#live').className = 'shut'; tone(620, 0, .3, .12, 'sine', 120); await wait(380); B.remove('list'); $('#live').className = ''; $('#live').textContent = ''; seen = null; }
function row1(w, n, i) {
  var m = el('div', 'nm'), e = el('em'); m.dataset.c = w.card; m.style.animationDelay = Math.min(i * .035, .9) + 's';
  m.appendChild(el('b', '', w.name)); m.appendChild(el('small', '', w.phone)); e.appendChild(el('i', 'hit', w.card.slice(0, n))); e.appendChild(el('i', '', w.card.slice(n))); m.appendChild(e); return m;
}
function wall(l, n, cls) {
  var o = $('#wall'); if (o) o.remove(); var c = l.length, w = el('div', c < 4 ? 'few' : c < 9 ? 'some' : c < 25 ? 'lots' : 'all'); w.id = 'wall'; if (cls) w.classList.add(cls);
  l.forEach(function (x, i) { w.appendChild(row1(x, n, i)); }); $('#live').insertBefore(w, $('#live .more')); return w;
}
function tick(e, from, to, ms) { var p = 0; return (async function () { while (p < 1) { await wait(40); p = Math.min(1, p + 40 / ms); e.textContent = bn(Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)))); } })(); }
function room() { var v = $('#live'); v.style.paddingBottom = (B.contains('fs') ? H * .06 : H - $('nav').getBoundingClientRect().top + 10) + 'px'; }
async function screen(r, k) {
  var s = r.steps[k], was = r.steps[k - 1], v = $('#live'), num = r.number.slice(0, k), bar = el('div', 'bar'), c = el('div', 'cnt'), a = el('b', '', bn(was.p)), z = el('b', '', bn(0)), d;
  v.textContent = ''; for (var i = 0; i < 10; i++) bar.appendChild(el('i', i < k ? 'hit' + (i === k - 1 ? ' new' : '') : '', i < k ? r.number[i] : '?')); v.appendChild(bar);
  d = el('div', 'in'); d.appendChild(a); d.appendChild(el('span', '', 'জন টিকে আছে')); c.appendChild(d); d = el('div', 'off'); d.appendChild(z); d.appendChild(el('span', '', 'জন বাদ গেল')); c.appendChild(d); v.appendChild(c);
  v.appendChild(el('p', 'hint')); v.appendChild(el('p', 'more'));
  B.add('list'); size(); room(); v.className = 'turn'; tone(90, 0, .5, .3, 'sawtooth', 640); hit(0, .35, 3200); await wait(650);
  if (k > 1 && was.p) { // আগের সবাই আসে, তারপর যারা মিলল না তারা মিলিয়ে যায়
    var ok = function (x) { return x.card.slice(0, k) === num; }, l = was.l.filter(ok).slice(0, 12).concat(was.l.filter(function (x) { return !ok(x); }).slice(0, 28)).sort(function (x, y) { return x.card < y.card ? -1 : 1; });
    var w = wall(l, k - 1, 'scan'), h = $('#live .hint'); h.textContent = 'মিলিয়ে দেখা হচ্ছে…'; await wait(1500); h.textContent = '';
    if (was.p > s.p) tone(300, 0, .7, .2, 'sawtooth', 70);
    [].forEach.call(w.children, function (e) { if (e.dataset.c.slice(0, k) !== num) e.classList.add('gone'); else { e.classList.add('stay'); e.querySelector('.hit').textContent = num; e.querySelector('i:last-child').textContent = e.dataset.c.slice(k); } });
    await Promise.all([tick(a, was.p, s.p, 1200), tick(z, 0, was.p - s.p, 1200), wait(1500)]);
  } else { if (s.p) wall(s.l, k); await Promise.all([tick(a, was.p, s.p, 1200), tick(z, 0, was.p - s.p, 1200)]); }
  board(r, k, k === 1 && s.p); if (s.p) [523, 659, 784].forEach(function (f, i) { tone(f, i * .09, .7, .13, 'sine'); }); await wait(500);
}
function refit() { if (seen && B.contains('list')) { room(); crawl(); } }
function board(r, k, keep) {
  seen = [r, k]; var s = r.steps[k], n = k; while (n && !r.steps[n].p) n--;
  $('#live .hint').textContent = n < k ? n ? 'আর কেউ টিকে নেই। সবচেয়ে দূর পর্যন্ত, শুরু থেকে ' + bn(n) + 'টি সংখ্যা মিলেছিল যাদের' : 'প্রথম সংখ্যাতেই সবাই বাদ পড়েছে।' : (k > 1 ? 'প্রথম ' + bn(k) + 'টি সংখ্যা' : 'প্রথম সংখ্যা') + ' মিলেছে যাদের' + (s.c > s.p ? ' · ' + bn(s.c) + 'টি কার্ড' : '');
  if (!keep) { if (n) wall(r.steps[n].l, n, n < k ? 'old' : ''); else if ($('#wall')) $('#wall').remove(); }
  $('#live .more').textContent = n && r.steps[n].c > r.steps[n].l.length ? 'আরও ' + bn(r.steps[n].c - r.steps[n].l.length) + 'টি কার্ড' : ''; crawl();
}
// নাম পর্দায় না ধরলে সিনেমার শেষের নামের মতো ধীরে ওপরে ওঠে, শেষ হলে আবার শুরু
function crawl() {
  halt(); var me = sc, w = $('#wall'), y = 0, hold = 3, last = performance.now(); stay = w ? 8 : 5; if (!w) return; w.classList.remove('roll'); w.scrollTop = 0; if (w.scrollHeight <= w.clientHeight + 10) return; w.classList.add('roll');
  var v = Math.max(H * .06, Math.min(H * .16, w.scrollHeight / 45)); stay = Math.min(45, (w.scrollHeight - w.clientHeight) / v + 6); w.onwheel = w.ontouchstart = function () { hold = 4; y = -1; stay += .5; };
  (function f(n) { if (me !== sc) return; var dt = Math.min(.1, (n - last) / 1000 || 0), max = w.scrollHeight - w.clientHeight; last = n;
    if (hold > 0) { hold -= dt; if (hold <= 0 && y >= max) { y = 0; w.scrollTop = 0; hold = 3; } } else { if (y < 0) y = w.scrollTop; y += v * dt; w.scrollTop = y; if (y >= max) { y = max; hold = 3; } }
    requestAnimationFrame(f); })(last);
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
function ui(run) { busy = run; $('#go').hidden = run || (!!result && !C.demo); $('#again').hidden = run || !result; $('#next').hidden = run || !result || C.demo; $('#step').hidden = $('#back').hidden = true; $('#skip').hidden = !run; size(); }
async function play(get) {
  if (busy) return; audio(); speed = 1; reset(); ui(true);
  try { var both = await Promise.all([get(), count()]); result = both[0]; await show(result); if (!C.demo) await post('shown').then(function (x) { C.held = false; return x; }).catch(function () { return wait(2500).then(function () { return post('shown'); }); }).catch(function () { say('ফল অ্যাপে পাঠানো যায়নি। ইন্টারনেট দেখে "আবার দেখান" চাপুন, নইলে এক ঘণ্টা পর নিজে যাবে।'); }); }
  catch (e) { power = .16; mixing(false); drone(false); reset(); say(e.message || 'সমস্যা হয়েছে। আবার চেষ্টা করুন।'); }
  speed = 1; go = null; ui(false); wake();
}
$('#go').onclick = function () { play(function () { return post(C.demo ? 'demo' : 'run'); }); };
$('#step').onclick = $('#back').onclick = function () { if (go) go(); };
$('#again').onclick = function () { play(function () { return Promise.resolve(result); }); };
$('#next').onclick = function () { var b = this; b.disabled = true; post('next').then(function (r) { // পাতা না বদলে, যাতে ফুলস্ক্রিন থেকে যায়
    b.disabled = false; history.replaceState(null, '', 'stage.php?id=' + r.id); document.title = r.title; result = null; C.held = false; C.pool = r.pool; reset(); ui(false); idle();
  }, function (e) { b.disabled = false; say(e.message); }); };
$('#pace').onclick = function () { pace = PACE[(PACE.indexOf(pace) + 1) % PACE.length]; try { localStorage.pace2 = pace; } catch (e) {} paceUi(); }; paceUi();
$('#skip').onclick = function () { speed = B.contains('dark') && !$('#cands .win') ? 60 : 6; };
$('#mute').onclick = function () { muted = !muted; if (out) out.gain.value = muted ? 0 : .5; $('#mute').setAttribute('aria-pressed', muted); $('#mute').textContent = muted ? 'শব্দ চালু' : 'শব্দ বন্ধ'; };
$('#full').onclick = function () { if (document.fullscreenElement) document.exitFullscreen(); else if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {}); };
var qt; function wake() { B.remove('quiet'); clearTimeout(qt); qt = setTimeout(function () { if (busy) B.add('quiet'); }, 2500); } // ড্র চলার সময় বাটন ও মাউস লুকায়
addEventListener('mousemove', wake); addEventListener('touchstart', wake); addEventListener('resize', function () { size(); refit(); if (live.length) place(); });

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
if (document.fonts && document.fonts.load) { document.fonts.load('700 40px Srf', 'ক'); document.fonts.load('600 40px Osw', '0').then(size, function () {}); }
})();
