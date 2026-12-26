<?php
declare(strict_types=1);
// অ্যাপের API: POST api/?a=কাজ, বডি JSON, লগইন টোকেন X-Token হেডারে।
require __DIR__ . '/../inc/core.php';
require __DIR__ . '/../inc/shop.php';
require __DIR__ . '/../inc/upgrade.php';
require __DIR__ . '/../inc/google.php';
require __DIR__ . '/../inc/push.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Access-Control-Allow-Origin: *'); // কুকি ব্যবহার হয় না, তাই নিরাপদ; মোবাইল অ্যাপ থেকে ডাকতে লাগে
header('Access-Control-Allow-Headers: Content-Type, X-Token, X-Guest');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

function out($d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function user(): array {
  $t = $_SERVER['HTTP_X_TOKEN'] ?? '';
  $u = $t ? row('SELECT u.* FROM tokens t JOIN users u ON u.id=t.user_id WHERE t.hash=?', [hash('sha256', $t)]) : null;
  if (!$u || $u['blocked']) out(['error' => 'আবার লগইন করুন।', 'login' => true], 401);
  return $u;
}
// অ্যাকাউন্ট ছাড়া ফোন: অ্যাপ নিজে একটা এলোমেলো গোপন চাবি রাখে, ডেটাবেজে থাকে শুধু তার হ্যাশ
function guest(): ?string { $g = $_SERVER['HTTP_X_GUEST'] ?? ''; return preg_match('/^[a-f0-9]{64}$/D', $g) ? hash('sha256', $g) : null; }
function logged(): ?array { return ($_SERVER['HTTP_X_TOKEN'] ?? '') !== '' ? user() : null; }
function token(int $uid): string {
  $t = bin2hex(random_bytes(32)); q('INSERT INTO tokens (hash,user_id,created_at) VALUES (?,?,?)', [hash('sha256', $t), $uid, now()]); return $t;
}
function need(string $k): void { if (setting($k) !== '1' || setting('app_off') === '1') throw new UserError('এই সুবিধা এখন বন্ধ আছে।'); }
function ints(array $r, array $keys): array { foreach ($keys as $k) if ($r[$k] !== null) $r[$k] = (int)$r[$k]; return $r; }

function shown(array $r, bool $won): array { [$r['title'], $r['prize']] = prize_label($r['title'], $r['prize'], $r['matches'], $won); return $r; }
// তথ্যের চিহ্ন: প্যানেলের বদল, আর যে ড্রয়ের ফল অ্যাপে দেখানোর সময় হয়েছে
function rev(): string { return setting('rev') . '-' . val("SELECT MAX(run_at) FROM draws WHERE status='done' AND (opens IS NULL OR opens<=?)", [now()]); }
// অ্যাপের কোডের চিহ্ন: নতুন আপডেট এলে বদলায়
function app_ver(): string { $r = dirname(__DIR__); $h = ''; foreach (['index.html', 'assets/app/app.js', 'assets/app/api.js', 'assets/app/art.js', 'assets/app/style.css', 'assets/app/banner.css', 'assets/app/web.css'] as $f) $h .= @md5_file("$r/$f"); return substr(md5($h), 0, 12); }
function boot(): array {
  $s = settings();
  $rev = rev(); // আগে নেওয়া, যাতে মাঝপথে বদলালে অ্যাপ আবার আনে
  return [
    'rev' => $rev, 'settings' => array_intersect_key($s, array_flip(['shop_name','logo','phone','facebook_url','notice','color_main','color_accent','delivery_fee','coupon_days','coupon_title','coupon_text','on_shop','on_coupon','on_draw','on_seller','on_points','ref_buy','on_recharge','on_tutorial','bkash_number','bkash_how','recharge_note','app_off','app_off_msg','min_order','whatsapp','help_text','pay_note','coupon_btn','exclude_winners','google_id'])),
    'categories' => array_map(fn($r) => ints($r, ['id']), rows('SELECT id,name FROM categories WHERE active=1 ORDER BY sort,id')),
    'banners' => rows('SELECT title,sub,color,art,image,link FROM banners WHERE active=1 ORDER BY sort,id'),
    'products' => array_map(fn($r) => ints($r, ['id','category_id','price','old_price','stock','points','ref_points','fee','fee_each']),
      rows("SELECT p.id,p.category_id,p.name,p.unit,p.price,p.old_price,p.stock,p.description,p.image,p.art,p.images,p.specs,p.points,p.ref_points,p.fee,p.fee_each FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND (c.id IS NULL OR c.active=1) ORDER BY p.sort,p.id")),
    'prizes' => $s['on_draw'] === '1' ? array_map(fn($r) => shown(ints($r, ['matches']), false), rows('SELECT matches,title,prize FROM draw_rules ORDER BY matches DESC')) : [],
    'op_logos' => (object)array_filter(array_combine(array_keys(OPERATORS), array_map(fn($k) => $s['op_' . $k] ?? '', array_keys(OPERATORS)))),
    'offers' => recharge_on() ? array_map(fn($r) => ints($r, ['id','price','points']), rows('SELECT id,title,operator,details,price,points FROM recharge_offers WHERE active=1 ORDER BY sort,price,id')) : [],
    'push' => push_conf(),
    'tutorials' => $s['on_tutorial'] === '1' ? rows('SELECT id,yt,title,about FROM tutorials WHERE active=1 ORDER BY sort,id LIMIT 100') : [],
    'lives' => $s['on_draw'] === '1' ? rows('SELECT day,yt,title FROM lives ORDER BY day DESC,id DESC LIMIT 60') : [],
    'draws' => $l = draws(),
    'plans' => plans($l),
  ];
}
// ড্রয়ের ফল সবাই দেখতে পারে; মোবাইল নম্বরের মাঝখান ঢাকা থাকে
// মঞ্চে অ্যানিমেশন শেষ হওয়ার আগে অ্যাপে যেন ফল ফাঁস না হয়
function draws(): array {
  $l = $all = [];
  if (setting('on_draw') === '1') foreach (rows("SELECT id,title,draw_date,status,winning_no,run_at,opens FROM draws ORDER BY status='ready' DESC,draw_date DESC,id DESC LIMIT 120") as $d) $all[] = $d;
  $won = []; if ($all) foreach (rows('SELECT * FROM draw_winners WHERE draw_id IN (' . implode(',', array_fill(0, count($all), '?')) . ') ORDER BY matches DESC,id', array_column($all, 'id')) as $w) $won[$w['draw_id']][] = $w;
  foreach ($all as $d) {
    $d['id'] = (int)$d['id']; $wait = $d['status'] === 'done' && $d['opens'] !== null && $d['opens'] > now(); unset($d['opens']);
    if ($wait) { $d['status'] = 'ready'; $d['winning_no'] = $d['run_at'] = null; $d['winners'] = []; $l[] = $d; continue; }
    $d['winners'] = array_map(fn($w) => shown(['card_no' => $w['card_no'], 'phone' => substr($w['phone'], 0, 3) . '*****' . substr($w['phone'], -3), 'matches' => (int)$w['matches'], 'title' => $w['title'], 'prize' => $w['prize']], true),
      array_slice($won[$d['id']] ?? [], 0, 100));
    $l[] = $d;
  }
  return $l;
}
// প্রতিটি র‍্যাফেলে কোন পুরস্কার কয়বার উঠবে আর কয়বার উঠে গেছে। কত নম্বর ড্রতে উঠবে সেটা অ্যাপে যায় না।
function plans(array $draws): array {
  $o = []; $rules = prizes();
  $done = []; foreach ($draws as $d) { $b = raffle_base($d['title']); $done[$b] ??= []; if ($d['status'] === 'done') $done[$b][] = raffle_no($d['title']); }
  foreach ($done as $b => $nos) {
    if (!$p = raffle_plan((string)$b)) continue; $w = [];
    foreach ($p['wins'] as $m => $l) if ($l) $w[] = shown(['matches' => (int)$m, 'title' => $rules[$m]['title'], 'prize' => $rules[$m]['prize']], false) + [ 'times' => count($l), 'given' => count(array_filter($l, fn($n) => $nos && $n <= max($nos)))];
    $o[] = ['name' => (string)$b, 'total' => $p['total'], 'wins' => $w];
  }
  return $o;
}
function my_orders(string $col, $id): array {
  $orders = array_map(fn($o) => ints($o, ['id','total','delivery','points']) + ['items' => []], rows("SELECT id,total,delivery,status,created_at,(SELECT COALESCE(SUM(i.points*i.qty),0) FROM order_items i WHERE i.order_id=orders.id) points FROM orders WHERE $col=? ORDER BY id DESC LIMIT 50", [$id]));
  foreach ($orders as &$o) { $o['done'] = $o['status'] === 'delivered'; $o['off'] = $o['status'] === 'cancelled'; $o['status'] = ORDER_STATUS[$o['status']] ?? $o['status']; $o['items'] = array_map(fn($i) => ints($i, ['qty']), rows('SELECT name,qty FROM order_items WHERE order_id=?', [$o['id']])); }
  return $orders;
}
// নিজের খবর আর সবাইকে পাঠানো খবর একসঙ্গে
function notes_where(string $col): string { return "($col=? OR (user_id IS NULL AND guest IS NULL AND created_at>=?)) AND (link<>'draws' OR created_at<=?)"; }
function notes_args($id, string $since): array { return [$id, $since, date('Y-m-d H:i:s', time() - DRAW_DELAY)]; }
function my_notes(string $col, $id, string $since): array {
  $fix = function ($n) { if ($n['link'] === 'draws') $n['body'] = preg_replace([nukta('/: ' . RANK . ', /iu'), nukta('/: ' . RANK . '(?=।)/iu')], [': ', ''], nukta($n['body'])); $n['pop'] = (int)$n['pop'] === 1 && ($n['pop_until'] === null || $n['pop_until'] > now()); unset($n['pop_until']); return ints($n, ['id']); }; // আগে পাঠানো খবরেও ক্রম দেখায় না
  return array_map($fix, rows("SELECT id,title,body,link,image,pop,pop_until,created_at FROM notifications WHERE " . notes_where($col) . ' ORDER BY id DESC LIMIT 50', notes_args($id, $since)));
}
function my_recharges(string $col, $id): array {
  return array_map(fn($r) => ['id' => (int)$r['id'], 'state' => $r['status'], 'status' => RECHARGE_STATUS[$r['status']] ?? $r['status'], 'op' => $r['operator'], 'operator' => OPERATORS[$r['operator']] ?? ''] + ints($r, ['price','points']), rows("SELECT id,title,operator,phone,price,points,trx,status,why,created_at FROM recharges WHERE $col=? ORDER BY id DESC LIMIT 30", [$id]));
}
function my_points(string $col, $id): array {
  return ['total' => points_of($col, $id), 'log' => array_map(fn($p) => ints($p, ['amount']), rows("SELECT amount,kind,note,created_at FROM points WHERE $col=? ORDER BY id DESC LIMIT 50", [$id]))];
}
// অ্যাকাউন্ট ছাড়া ফোনের অর্ডার ও নোটিফিকেশন; কোনটা দেখা হয়েছে সেটা ফোনেই থাকে
function guest_state(): array {
  $g = guest() ?? ''; return ['orders' => $g ? my_orders('guest', $g) : [], 'notes' => my_notes('guest', $g, date('Y-m-d H:i:s', time() - 30 * 86400)), 'points' => $g ? my_points('guest', $g) : ['total' => 0, 'log' => []], 'recharges' => $g ? my_recharges('guest', $g) : []];
}
function state(array $u): array {
  $id = (int)$u['id']; $orders = my_orders('user_id', $id);
  $notes = array_map(fn($n) => $n + ['seen' => $n['id'] <= $u['notes_seen']], my_notes('user_id', $id, $u['created_at']));
  return [
    'user' => ['name' => $u['name'], 'phone' => $u['phone'] ?? '', 'addr' => $u['addr'], 'google' => $u['google_sub'] !== null ? $u['email'] : null, 'haspass' => $u['pass'] !== '', 'ref' => setting('on_points') === '1' ? ref_code($u) : ''], 'points' => my_points('user_id', $id), 'recharges' => my_recharges('user_id', $id),
    'orders' => $orders, 'notes' => $notes,
    'coupons' => array_map(fn($c) => $c + ['live' => $c['status'] === 'active' && $c['expires_at'] > now()], rows("SELECT code,card_no,status,activated_at,expires_at FROM coupons WHERE user_id=? ORDER BY activated_at DESC,id DESC", [$id])),
    'sellers' => array_map(function ($s) { $s['id'] = (int)$s['id']; $s['ledger'] = $s['status'] === 'approved' ? seller_ledger($s['id']) : null; $s['status'] = SELLER_STATUS[$s['status']] ?? $s['status']; return $s; }, rows('SELECT id,shop,owner,phone,addr,status,created_at FROM sellers WHERE user_id=? ORDER BY id DESC', [$id])),
  ];
}

try {
  $in = json_decode(file_get_contents('php://input') ?: '{}', true); if (!is_array($in)) $in = [];
  upgrade_db();
  $a = $_GET['a'] ?? 'boot';
  if ($a !== 'boot' && $_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'POST দরকার।'], 405);
  switch ($a) {
    case 'boot': out(boot());
    case 'register':
      throttle('reg:' . ip(), 60, 60); // মোবাইল নেটে অনেক কাস্টমারের আইপি এক, তাই আইপির সীমা ঢিলা
      $name = text($in['name'] ?? '', 80, 'নাম লিখুন।'); $ph = phone($in['phone'] ?? ''); $pw = (string)($in['pass'] ?? '');
      if (strlen($pw) < 6 || strlen($pw) > 72) throw new UserError('পাসওয়ার্ড অন্তত ৬ অক্ষরের দিন।');
      try { q('INSERT INTO users (name,phone,pass,created_at) VALUES (?,?,?,?)', [$name, $ph, password_hash($pw, PASSWORD_DEFAULT), now()]); }
      catch (PDOException $e) { if (dup($e)) throw new UserError('এই নম্বরে আগেই অ্যাকাউন্ট আছে। লগইন করুন।'); throw $e; }
      $id = (int)db()->lastInsertId(); claim_guest($id, $ph, guest()); out(['token' => token($id)]);
    case 'login':
      $ph = phone($in['phone'] ?? ''); throttle('login:' . $ph, 8, 15); throttle('loginip:' . ip(), 150, 15);
      $u = row('SELECT * FROM users WHERE phone=?', [$ph]);
      if (!$u || !password_verify((string)($in['pass'] ?? ''), $u['pass'])) throw new UserError('মোবাইল নম্বর বা পাসওয়ার্ড ঠিক নেই।');
      if ($u['blocked']) throw new UserError('এই অ্যাকাউন্ট বন্ধ আছে। দোকানের সঙ্গে যোগাযোগ করুন।');
      q('DELETE FROM attempts WHERE k=?', ['login:' . $ph]);
      claim_guest((int)$u['id'], $ph, guest()); out(['token' => token((int)$u['id'])]);
    case 'google': // গুগলেই ঢোকা শেষ, মোবাইল নম্বর লাগে না। লগইন করা থাকলে সেই অ্যাকাউন্টে গুগল যুক্ত হয়
      throttle('google:' . ip(), 200, 15); $me = logged();
      $g = google_check((string)($in['cred'] ?? ''), (string)($_SERVER['HTTP_X_GUEST'] ?? '')); $u = row('SELECT * FROM users WHERE google_sub=?', [$g['sub']]);
      if ($me) {
        if ($u && (int)$u['id'] !== (int)$me['id']) throw new UserError('এই গুগল অ্যাকাউন্ট দিয়ে আগেই আরেকটা অ্যাকাউন্ট খোলা আছে।');
        if ($me['google_sub'] !== null && $me['google_sub'] !== $g['sub']) throw new UserError('আপনার অ্যাকাউন্টে আগেই একটা গুগল যুক্ত আছে।');
        try { q('UPDATE users SET google_sub=?,email=? WHERE id=?', [$g['sub'], $g['email'], $me['id']]); } catch (PDOException $e) { if (dup($e)) throw new UserError('আবার চেষ্টা করুন।'); throw $e; }
        out(['ok' => 1]);
      }
      if (!$u) {
        throttle('reg:' . ip(), 60, 60);
        try { q("INSERT INTO users (name,phone,pass,google_sub,email,created_at) VALUES (?,NULL,'',?,?,?)", [$g['name'] !== '' ? $g['name'] : 'কাস্টমার', $g['sub'], $g['email'], now()]); } catch (PDOException $e) { if (!dup($e)) throw $e; }
        $u = row('SELECT * FROM users WHERE google_sub=?', [$g['sub']]); if (!$u) throw new UserError('আবার চেষ্টা করুন।');
      }
      if ($u['blocked']) throw new UserError('এই অ্যাকাউন্ট বন্ধ আছে। দোকানের সঙ্গে যোগাযোগ করুন।');
      claim_guest((int)$u['id'], $u['phone'], guest()); out(['token' => token((int)$u['id'])]);
    case 'delme': // নিজের অ্যাকাউন্ট মোছা; পাসওয়ার্ড থাকলে সেটা লাগে
      $u = user(); throttle('delme:' . $u['id'], 8, 15);
      if ($u['pass'] !== '' && !password_verify((string)($in['pass'] ?? ''), $u['pass'])) throw new UserError('পাসওয়ার্ড ঠিক নেই। অ্যাকাউন্ট মোছা হয়নি।');
      delete_user((int)$u['id']); out(['ok' => 1]);
    case 'logout': q('DELETE FROM tokens WHERE hash=?', [hash('sha256', $_SERVER['HTTP_X_TOKEN'] ?? '')]); out(['ok' => 1]);
    case 'push': // অ্যাপের ফোন নিজের ঠিকানা দেয়; লগইন বদলালে আবার দেয়
      $t = (string)($in['token'] ?? ''); if (!preg_match('/^[\w:.-]{20,500}$/D', $t)) throw new UserError('টোকেন ঠিক নেই।');
      throttle('push:' . ip(), 600, 15); $u = logged(); $gst = $u ? null : guest(); if (!$u && !$gst) throw new UserError('ফোন চেনা যায়নি।');
      q('INSERT INTO push_tokens (hash,token,user_id,guest,seen_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),guest=VALUES(guest),seen_at=VALUES(seen_at)', [hash('sha256', $t), $t, $u ? (int)$u['id'] : null, $gst, now()]); out(['ok' => 1]);
    case 'pulse': register_shutdown_function(function () { try { push_later(); } catch (Throwable $e) { error_log((string)$e); } }); // খোলা অ্যাপ কয়েক সেকেন্ড পরপর ডাকে, তাই খুব হালকা
      $u = logged(); [$c, $i, $s] = $u ? ['user_id', (int)$u['id'], $u['created_at']] : ['guest', guest() ?? '', date('Y-m-d H:i:s', time() - 30 * 86400)];
      out(['b' => rev(), 'm' => (int)val('SELECT MAX(id) FROM notifications WHERE ' . notes_where($c), notes_args($i, $s)), 'v' => app_ver()]);
    case 'guest': out(guest_state());
    case 'state': out(state(user()));
    case 'profile':
      $u = user(); $name = text($in['name'] ?? '', 80, 'নাম লিখুন।'); $addr = text($in['addr'] ?? '', 250);
      if ($u['phone'] === null && trim((string)($in['phone'] ?? '')) !== '') { // গুগল দিয়ে খোলা অ্যাকাউন্টে পরে নিজের নম্বর বসানো
        $ph = phone($in['phone']); throttle('setph:' . $u['id'], 10, 60);
        try { q('UPDATE users SET phone=? WHERE id=? AND phone IS NULL', [$ph, $u['id']]); } catch (PDOException $e) { if (dup($e)) throw new UserError('এই নম্বরে আগেই আরেকটা অ্যাকাউন্ট আছে। সেটায় মোবাইল নম্বর আর পাসওয়ার্ড দিয়ে ঢুকে প্রোফাইল থেকে গুগল যুক্ত করুন।'); throw $e; }
        claim_guest((int)$u['id'], $ph, guest());
      }
      q('UPDATE users SET name=?,addr=? WHERE id=?', [$name, $addr, $u['id']]); out(['ok' => 1]);
    case 'seen': $u = user(); q('UPDATE users SET notes_seen=(SELECT COALESCE(MAX(id),0) FROM notifications) WHERE id=?', [$u['id']]); out(['ok' => 1]);
    case 'order': $u = logged(); need('on_shop');
      text($in['name'] ?? '', 80, 'নাম লিখুন।'); $ph = phone($in['phone'] ?? '');
      $keys = $u ? ['order:' . $u['id'] => 20] : ['orderip:' . ip() => 150, 'orderph:' . $ph => 10]; // শুধু সফল অর্ডার গোনা হয়
      foreach ($keys as $k => $max) throttle_check($k, $max, 60);
      $r = place_order($u, $in, guest()); foreach ($keys as $k => $max) throttle_hit($k);
      if (val('SELECT COUNT(*) FROM order_items i JOIN products p ON p.id=i.product_id WHERE i.order_id=? AND p.stock IS NOT NULL', [$r['id']])) bump(); // স্টক কমেছে
      if ($u && $u['addr'] === '') q('UPDATE users SET addr=? WHERE id=?', [text($in['addr'], 250), $u['id']]); out($r);
    case 'find': $r = find_cards($in); // মালিকানা মিলেছে, তাই এখন থেকে জেতার খবর এই ফোনে আসবে
      if (guest()) q('UPDATE coupons SET guest=? WHERE holder_phone=? AND user_id IS NULL', [guest(), phone($in['phone'] ?? '')]); out($r);
    case 'sync': out(sync_cards($in));
    case 'activate': need('on_coupon'); out(activate_coupon(logged(), $in, guest()));
    case 'recharge': $u = logged(); if (setting('app_off') === '1' || !recharge_on()) throw new UserError('রিচার্জ এখন বন্ধ আছে। টাকা পাঠিয়ে থাকলে দোকানে যোগাযোগ করুন।');
      $key = 'rech:' . ($u ? $u['id'] : substr(guest() ?? ip(), 0, 40)); throttle_check('rechip:' . ip(), 150, 60); throttle_hit('rechip:' . ip()); throttle_check($key, 30, 60); $r = place_recharge($u ? (int)$u['id'] : null, guest(), $in); throttle_hit($key); out($r);
    case 'redeem': $u = logged(); need('on_coupon'); throttle('redeem:' . ($u ? $u['id'] : substr(guest() ?? ip(), 0, 40)), 60, 60); out(points_to_coupons($u, guest(), $in));
    case 'seller': $u = user(); need('on_seller'); throttle('seller:' . $u['id'], 10, 60); add_seller($in, (int)$u['id'], 'pending'); out(['ok' => 1]);
  }
  out(['error' => 'অজানা অনুরোধ।'], 404);
} catch (UserError $e) { out(['error' => $e->getMessage()], 422); }
catch (Throwable $e) { error_log((string)$e); out(['error' => 'সার্ভারে সমস্যা হয়েছে। একটু পরে আবার চেষ্টা করুন।'], 500); }
