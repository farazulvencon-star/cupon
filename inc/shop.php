<?php
declare(strict_types=1);
// অর্ডার, কুপন ও লাকি ড্রয়ের নিয়ম। API ও অ্যাডমিন প্যানেল দুটোই এখান থেকে চলে।

// পণ্যের ডেলিভারি চার্জ; ফাঁকা হলে অ্যাপ কন্ট্রোলের সাধারণটা
function fee_of(array $p): int { return $p['fee'] === null ? (int)setting('delivery_fee') : (int)$p['fee']; }
// একসঙ্গে কয়েকটা পণ্য নিলে: "একবারই" পণ্যগুলোর মধ্যে সবচেয়ে বেশি চার্জটা একবার, তার সঙ্গে প্রতিটা "আলাদা" পণ্যের চার্জ যোগ। একই পণ্য কয়েকটা নিলেও তার চার্জ একবার।
const FEE_WAY = ['0' => 'একবারই (এক পার্সেলে যাবে)', '1' => 'আলাদা যোগ হবে'];
function order_fee(array $ps): int { $one = $each = 0; foreach ($ps as $p) if ((int)$p['fee_each']) $each += fee_of($p); else $one = max($one, fee_of($p)); return $one + $each; }
// লগইন ছাড়াও অর্ডার হয়: তখন $user ফাঁকা, আর অর্ডারটি ফোনের চাবির ($guest) সঙ্গে বাঁধা থাকে
function place_order(?array $user, array $in, ?string $guest = null): array {
  $name = text($in['name'] ?? '', 80, 'নাম লিখুন।'); $ph = phone($in['phone'] ?? ''); $addr = text($in['addr'] ?? '', 250, 'পুরো ঠিকানা লিখুন।');
  if (!$user && val('SELECT COUNT(*) FROM users WHERE phone=? AND blocked=1', [$ph])) throw new UserError('এই নম্বর দিয়ে অর্ডার করা যাচ্ছে না। দোকানের সঙ্গে যোগাযোগ করুন।');
  $uid = $user ? (int)$user['id'] : null; if ($uid) $guest = null;
  $want = [];
  foreach ((array)($in['items'] ?? []) as $id => $n) { $n = (int)$n; if ((int)$id > 0 && $n > 0) $want[(int)$id] = min($n, 99); }
  if (!$want || count($want) > 60) throw new UserError('কার্ট খালি।');
  ksort($want);
  $pt = setting('on_points') === '1'; $ref = $pt ? referrer($in['ref'] ?? '', $uid, $ph) : null;
  return tx(function () use ($uid, $guest, $in, $name, $ph, $addr, $want, $pt, $ref) {
    $items = $ps = []; $sub = 0;
    foreach ($want as $id => $n) {
      $p = row('SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE', [$id]);
      if (!$p) throw new UserError('কার্টের একটি পণ্য এখন আর নেই। কার্ট দেখে আবার অর্ডার করুন।');
      if ($p['stock'] !== null) {
        if ((int)$p['stock'] < $n) throw new UserError($p['name'] . ': স্টকে আছে ' . bn(max(0, (int)$p['stock'])) . 'টি।');
        q('UPDATE products SET stock=stock-? WHERE id=?', [$n, $id]);
      }
      $items[] = [$id, trim($p['name'] . ' ' . $p['unit']), (int)$p['price'], $n, $pt ? (int)$p['points'] : 0, $ref ? (int)$p['ref_points'] : 0]; $sub += $p['price'] * $n; $ps[] = $p;
    }
    $fee = order_fee($ps);
    $min = (int)setting('min_order'); if ($sub < $min) throw new UserError('কমপক্ষে ' . tk($min) . ' টাকার পণ্য নিতে হবে।');
    if ((int)($in['total'] ?? -1) !== $sub + $fee) throw new UserError('দাম বদলেছে। নতুন দাম দেখে আবার অর্ডার করুন।');
    $rp = $ref ? (array_sum(array_map(fn($i) => $i[3] * $i[5], $items)) ?: (int)setting('ref_buy')) : 0; // পণ্যে আলাদা রেফার পয়েন্ট না থাকলে সাধারণটা
    q('INSERT INTO orders (user_id,guest,ref_user_id,ref_points,name,phone,addr,subtotal,delivery,total,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [$uid, $guest, $ref, $rp, $name, $ph, $addr, $sub, $fee, $sub + $fee, now()]);
    $oid = (int)db()->lastInsertId();
    foreach ($items as $i) q('INSERT INTO order_items (order_id,product_id,name,price,qty,points,ref_points) VALUES (?,?,?,?,?,?,?)', [$oid, ...$i]);
    if ($uid || $guest) notify($uid, 'অর্ডার পেয়েছি', 'অর্ডার নম্বর ' . bn($oid) . '। নিশ্চিত হলে জানানো হবে।', 'orders', $guest);
    return ['id' => $oid];
  });
}
/* ---------- রিচার্জ ---------- */
// কাস্টমার বিকাশে টাকা পাঠিয়ে TrxID দেয়, দোকান মিলিয়ে দেখে হাতে রিচার্জ পাঠায়
function place_recharge(?int $uid, ?string $guest, array $in): array {
  $o = row('SELECT * FROM recharge_offers WHERE id=?', [(int)($in['offer'] ?? 0)]); // লুকানো অফারও নেয়: কেউ টাকা পাঠিয়ে ফেলার পর লুকানো হতে পারে
  if (!$o) throw new UserError('এই অফারটি আর নেই। টাকা পাঠিয়ে থাকলে দোকানে যোগাযোগ করুন।');
  $op = $o['operator'] ?: (is_string($in['operator'] ?? null) ? $in['operator'] : ''); if (!isset(OPERATORS[$op])) throw new UserError('কোন সিম, সেটা বাছুন।');
  $ph = phone($in['phone'] ?? ''); $trx = preg_replace('/[^A-Z0-9]/', '', strtoupper(en($in['trx'] ?? '')));
  if (!preg_match('/^[A-Z0-9]{8,12}$/', $trx)) throw new UserError('বিকাশের TrxID ঠিকমতো লিখুন। টাকা পাঠানোর পর বিকাশের মেসেজে এটা থাকে।');
  if ($uid) $guest = null; $saw = (int)($in['price'] ?? $o['price']);
  try {
    q('INSERT INTO recharges (user_id,guest,offer_id,title,operator,phone,price,points,trx,trx_key,note,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [$uid, $guest, $o['id'], $o['title'], $op, $ph, $o['price'], setting('on_points') === '1' ? $o['points'] : 0, $trx, $trx,
      $saw !== (int)$o['price'] ? 'কাস্টমার অ্যাপে দাম দেখেছিল ' . tk($saw) : '', now()]);
  } catch (PDOException $e) { if (dup($e)) throw new UserError('এই TrxID দিয়ে আগেই একটি রিচার্জের অনুরোধ করা হয়েছে।'); throw $e; }
  $id = (int)db()->lastInsertId();
  if ($uid || $guest) notify($uid, 'রিচার্জের অনুরোধ পেয়েছি', $o['title'] . ', ' . $ph . '। টাকা মিলিয়ে রিচার্জ পাঠানো হবে।', 'rhist', $guest);
  return ['id' => $id];
}
function set_recharge(int $id, string $to, string $why = ''): void {
  if (!isset(RECHARGE_STATUS[$to])) throw new UserError('ভুল স্ট্যাটাস।');
  tx(function () use ($id, $to, $why) {
    $r = row('SELECT * FROM recharges WHERE id=? FOR UPDATE', [$id]); if (!$r) throw new UserError('রিচার্জের অনুরোধ পাওয়া যায়নি।'); if ($r['status'] === $to) return;
    // বাতিল হলে TrxID ছেড়ে দেয়, যাতে ভুল নম্বর দিয়ে থাকলে আসল কাস্টমার আবার অনুরোধ করতে পারে
    try { q('UPDATE recharges SET status=?,trx_key=?,why=?,done_at=? WHERE id=?', [$to, $to === 'rejected' ? null : $r['trx'], $to === 'rejected' ? $why : '', $to === 'pending' ? null : now(), $id]); }
    catch (PDOException $e) { if (dup($e)) throw new UserError('এই TrxID দিয়ে এর মধ্যে আরেকটি অনুরোধ হয়েছে।'); throw $e; }
    $uid = $r['user_id'] ? (int)$r['user_id'] : null; if (!$uid && !$r['guest']) return;
    $d = ($to === 'done' ? (int)$r['points'] : 0) - (int)val("SELECT COALESCE(SUM(amount),0) FROM points WHERE order_id=? AND kind='rech'", [$id]);
    if ($d) add_points($uid, $r['guest'], $d, 'rech', $id);
    if ($to === 'done') notify($uid, 'রিচার্জ পাঠানো হয়েছে', $r['title'] . ', ' . $r['phone'] . ($d > 0 ? '। ' . bn($d) . ' পয়েন্ট পেয়েছেন।' : ''), 'rhist', $r['guest']);
    elseif ($to === 'rejected') notify($uid, 'রিচার্জ বাতিল হয়েছে', $r['title'] . ', ' . $r['phone'] . ($why !== '' ? '। কারণ: ' . $why : ''), 'rhist', $r['guest']);
  });
}
function recharge_on(): bool { return setting('on_recharge') === '1' && setting('bkash_number') !== ''; }

/* ---------- পয়েন্ট ---------- */
// প্রতিটি জমা ও খরচ আলাদা সারি, মোট = যোগফল। ১ পয়েন্ট = ১টি কুপন।
function point_num($v): int { $n = small_int($v, 'পয়েন্ট'); if ($n > 1000) throw new UserError('একটি পণ্যে সর্বোচ্চ ১০০০ পয়েন্ট দেওয়া যায়।'); return $n; }
function points_of(string $col, $id): int { return (int)val("SELECT COALESCE(SUM(amount),0) FROM points WHERE $col=?", [$id]); }
function add_points(?int $uid, ?string $guest, int $n, string $kind, ?int $oid = null, string $note = ''): void {
  q('INSERT INTO points (user_id,guest,amount,kind,order_id,note,created_at) VALUES (?,?,?,?,?,?,?)', [$uid, $uid ? null : $guest, $n, $kind, $oid, $note, now()]);
}
// অর্ডারের পয়েন্ট শুধু "ডেলিভারি হয়েছে" অবস্থায় থাকে; অবস্থা পিছিয়ে দিলে ফেরত যায়, আবার ডেলিভারি করলেও দুইবার জমে না
function settle_points(array $o, bool $got): void {
  $s = ['buy' => val('SELECT COALESCE(SUM(points*qty),0) FROM order_items WHERE order_id=?', [$o['id']]), 'ref' => $o['ref_points']];
  foreach (['buy' => [$o['user_id'], $o['guest']], 'ref' => [$o['ref_user_id'], null]] as $k => [$uid, $guest]) {
    if (!$uid && !$guest) continue;
    $d = ($got ? (int)$s[$k] : 0) - (int)val('SELECT COALESCE(SUM(amount),0) FROM points WHERE order_id=? AND kind=?', [$o['id'], $k]); if (!$d) continue;
    add_points($uid ? (int)$uid : null, $guest, $d, $k, (int)$o['id']);
    notify($uid ? (int)$uid : null, $d > 0 ? bn($d) . ' পয়েন্ট পেয়েছেন' : bn(-$d) . ' পয়েন্ট ফেরত গেছে', $k === 'ref' ? ($d > 0 ? 'আপনার কোড দিয়ে কেনা একটি অর্ডার ডেলিভারি হয়েছে।' : 'আপনার কোড দিয়ে কেনা একটি অর্ডারের ডেলিভারি বাতিল হয়েছে।') : 'অর্ডার নম্বর ' . bn($o['id']) . ($d > 0 ? ' ডেলিভারি হয়েছে।' : '-এর ডেলিভারি বাতিল হয়েছে।'), 'points', $guest);
  }
}
function ref_code(array $u): string {
  if ((string)$u['ref_code'] !== '') return $u['ref_code'];
  for ($i = 0; ; $i++) {
    $c = substr(random_code(), 0, 6);
    try { q('UPDATE users SET ref_code=? WHERE id=? AND ref_code IS NULL', [$c, $u['id']]); return (string)val('SELECT ref_code FROM users WHERE id=?', [$u['id']]); }
    catch (PDOException $e) { if (!dup($e) || $i > 20) throw $e; }
  }
}
function referrer($code, ?int $uid, string $ph): ?int {
  $c = code_text($code); if ($c === '') return null;
  $r = row('SELECT id,phone FROM users WHERE ref_code=? AND blocked=0', [$c]);
  if (!$r) throw new UserError('এই রেফার কোড ঠিক নেই। মিলিয়ে লিখুন, না থাকলে ঘরটা ফাঁকা রাখুন।');
  if ((int)$r['id'] === $uid || $r['phone'] === $ph) throw new UserError('নিজের রেফার কোড নিজে ব্যবহার করা যায় না। ঘরটা ফাঁকা রাখুন।');
  return (int)$r['id'];
}
// পয়েন্ট দিয়ে কুপন: যার যত পয়েন্ট, সে ততগুলো কুপন নিতে পারে। কুপন বানিয়ে সঙ্গে সঙ্গে দেওয়া নাম ও মোবাইলে অ্যাক্টিভ হয়।
function points_to_coupons(?array $u, ?string $guest, array $in): array {
  $n = (int)($in['n'] ?? 0); if ($n < 1 || $n > 100) throw new UserError('একবারে ১ থেকে ১০০টি কুপন নেওয়া যায়।');
  $who = ['name' => text($in['name'] ?? '', 80, 'আপনার নাম লিখুন।'), 'phone' => phone($in['phone'] ?? '')];
  $uid = $u ? (int)$u['id'] : null; if ($uid) $guest = null; [$col, $id] = $uid ? ['user_id', $uid] : ['guest', $guest];
  if (!$id) throw new UserError('আপনার এত পয়েন্ট নেই।');
  return tx(function () use ($u, $uid, $guest, $col, $id, $n, $who) {
    row("SELECT v FROM settings WHERE k='on_points' FOR UPDATE"); // সবার আগে এই তালা: একজন শেষ করলে পরের জন, তাই ক্রমিকও মেলে না
    rows("SELECT id FROM points WHERE $col=? FOR UPDATE", [$id]); // একসঙ্গে দুইবার চাপলেও পয়েন্টের বেশি খরচ হয় না
    if (points_of($col, $id) < $n) throw new UserError('আপনার এত পয়েন্ট নেই।');
    $b = (int)val("SELECT v FROM settings WHERE k='points_batch'");
    if (!$b) { q('INSERT INTO coupon_batches (name,qty,created_at) VALUES (?,0,?)', ['পয়েন্টের কুপন', now()]); $b = (int)db()->lastInsertId(); q("INSERT INTO settings (k,v) VALUES ('points_batch',?)", [$b]); }
    $sl = (int)val('SELECT COALESCE(MAX(serial),0) FROM coupons WHERE batch_id=?', [$b]); $out = [];
    for ($i = 1; $i <= $n; $i++) {
      do { $code = random_code(); } while (val('SELECT COUNT(*) FROM coupons WHERE code=?', [$code]));
      q('INSERT INTO coupons (batch_id,code,serial) VALUES (?,?,?)', [$b, $code, $sl + $i]);
      $out[] = activate_coupon($u, ['code' => $code] + $who, $guest, true);
    }
    $more = renew_cards($who['phone'], 0, $out[0]['activated_at'], $out[$n - 1]['expires_at']); // সবগুলোর পরে একবারই
    q('UPDATE coupon_batches SET qty=? WHERE id=?', [$sl + $n, $b]);
    add_points($uid, $guest, -$n, 'coupon');
    notify($uid, bn($n) . 'টি নতুন কুপন', bn($n) . ' পয়েন্ট দিয়ে ' . bn($n) . 'টি কার্ড নম্বর পেয়েছেন।', 'mycards', $guest);
    return ['cards' => $out, 'renewed' => $more];
  });
}
// অ্যাকাউন্ট খুললে বা লগইন করলে এই ফোন থেকে করা আগের অর্ডার ও খবর সেই অ্যাকাউন্টে যায়; কার্ড যায় শুধু একই মোবাইলের হলে
function claim_guest(int $uid, ?string $ph, ?string $guest): void {
  if ($guest === null) return;
  tx(function () use ($uid, $ph, $guest) {
    q('UPDATE orders SET user_id=?,guest=NULL WHERE guest=? AND user_id IS NULL', [$uid, $guest]);
    q('UPDATE recharges SET user_id=?,guest=NULL WHERE guest=? AND user_id IS NULL', [$uid, $guest]);
    q('UPDATE points SET user_id=?,guest=NULL WHERE guest=? AND user_id IS NULL', [$uid, $guest]);
    if ($ph !== null) q('UPDATE coupons SET user_id=?,guest=NULL WHERE guest=? AND holder_phone=? AND user_id IS NULL', [$uid, $guest, $ph]);
    q('UPDATE notifications SET user_id=?,guest=NULL WHERE guest=? AND user_id IS NULL', [$uid, $guest]);
  });
}
// কাস্টমার নিজের অ্যাকাউন্ট মুছলে: নাম, নম্বর, ঠিকানা, ইমেইল, লগইন, পয়েন্ট ও নোটিফিকেশন মুছে যায়।
// অর্ডার, রিচার্জ ও ড্রয়ের হিসাব দোকানের খাতা হিসেবে থাকে, কিন্তু কোনো অ্যাকাউন্টের সঙ্গে আর যুক্ত থাকে না। চালু কার্ড মোবাইল নম্বরে থেকে যায়।
function delete_user(int $id): void {
  tx(function () use ($id) {
    if (!row('SELECT id FROM users WHERE id=? FOR UPDATE', [$id])) return;
    q('DELETE FROM tokens WHERE user_id=?', [$id]); q('DELETE FROM notifications WHERE user_id=?', [$id]); q('DELETE FROM points WHERE user_id=?', [$id]);
    foreach (['orders', 'recharges', 'coupons', 'sellers', 'draw_winners', 'push_tokens'] as $t) q("UPDATE $t SET user_id=NULL WHERE user_id=?", [$id]);
    foreach (['orders', 'coupons'] as $t) q("UPDATE $t SET ref_user_id=NULL WHERE ref_user_id=?", [$id]);
    q('DELETE FROM users WHERE id=?', [$id]);
  });
}
function set_order_status(int $id, string $to): void {
  if (!isset(ORDER_STATUS[$to])) throw new UserError('ভুল স্ট্যাটাস।');
  tx(function () use ($id, $to) {
    $o = row('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id]);
    if (!$o || $o['status'] === $to) return;
    if ($o['status'] === 'cancelled') throw new UserError('বাতিল হওয়া অর্ডার আবার চালু করা যায় না।');
    if ($to === 'cancelled') foreach (rows('SELECT product_id,qty FROM order_items WHERE order_id=? AND product_id IS NOT NULL', [$id]) as $i)
      q('UPDATE products SET stock=stock+? WHERE id=? AND stock IS NOT NULL', [$i['qty'], $i['product_id']]);
    q('UPDATE orders SET status=? WHERE id=?', [$to, $id]); settle_points($o, $to === 'delivered');
    if ($o['user_id'] || $o['guest']) notify($o['user_id'] ? (int)$o['user_id'] : null, 'অর্ডার ' . bn($id) . ': ' . ORDER_STATUS[$to], 'আপনার অর্ডারের অবস্থা বদলেছে।', 'orders', $o['guest']);
  });
}
/* ---------- সেলার ---------- */
function add_seller(array $in, ?int $userId, string $status): void {
  $a = [$userId, text($in['shop'] ?? '', 100, 'দোকানের নাম লিখুন।'), text($in['owner'] ?? '', 80, 'সেলারের নাম লিখুন।'), phone($in['phone'] ?? ''), text($in['addr'] ?? '', 250, 'পুরো ঠিকানা লিখুন।'), $status, now()];
  try { q('INSERT INTO sellers (user_id,shop,owner,phone,addr,status,created_at) VALUES (?,?,?,?,?,?,?)', $a); }
  catch (PDOException $e) { if (dup($e)) throw new UserError('এই মোবাইল নম্বর দিয়ে আগেই সেলার আছে।'); throw $e; }
}
function small_int($v, string $what): int { $d = digits($v); if (strlen($d) > 7) throw new UserError($what . ' বেশি বড়।'); return (int)$d; }
// সেলারকে মাল ও কার্ড দেওয়া (give) বা ফেরত নেওয়া (return)। স্টক, কার্ড আর টাকার হিসাব একসঙ্গে বদলায়।
function seller_entry(int $sid, string $kind, array $in, string $admin): void {
  if (!in_array($kind, ['give', 'return'], true)) throw new UserError('ভুল অনুরোধ।');
  tx(function () use ($sid, $kind, $in, $admin) {
    $s = row('SELECT * FROM sellers WHERE id=? FOR UPDATE', [$sid]); $give = $kind === 'give';
    if (!$s) throw new UserError('সেলার পাওয়া যায়নি।');
    if ($give && $s['status'] !== 'approved') throw new UserError('আগে সেলারকে অনুমোদন করুন।');
    $items = []; $sum = 0;
    foreach ((array)($in['pid'] ?? []) as $i => $pid) {
      $n = small_int($in['qty'][$i] ?? '', 'সংখ্যা'); $pid = (int)$pid; if (!$pid && !$n) continue;
      if (!$pid) throw new UserError('সংখ্যা দিয়েছেন, কিন্তু প্রোডাক্ট বাছেননি।');
      $p = row('SELECT * FROM products WHERE id=? FOR UPDATE', [$pid]); if (!$p) throw new UserError('প্রোডাক্ট পাওয়া যায়নি।');
      if (!$n) throw new UserError($p['name'] . ': কয়টি, সেটা লিখুন।');
      $price = digits($in['price'][$i] ?? '') === '' ? (int)$p['price'] : small_int($in['price'][$i], 'দাম');
      if ($give) {
        if ($p['stock'] !== null && (int)$p['stock'] < $n) throw new UserError($p['name'] . ': স্টকে আছে ' . bn(max(0, (int)$p['stock'])) . 'টি।');
      } else {
        $held = (int)val("SELECT COALESCE(SUM(CASE WHEN e.kind='give' THEN i.qty ELSE -CAST(i.qty AS SIGNED) END),0) FROM seller_items i JOIN seller_entries e ON e.id=i.entry_id WHERE e.seller_id=? AND i.product_id=?", [$sid, $pid]);
        if ($held < $n) throw new UserError($p['name'] . ': এই সেলারের কাছে আছে ' . bn($held) . 'টি।');
      }
      q('UPDATE products SET stock=stock' . ($give ? '-' : '+') . '? WHERE id=? AND stock IS NOT NULL', [$n, $pid]);
      $items[] = [$pid, trim($p['name'] . ' ' . $p['unit']), $n, $price]; $sum += $n * $price;
      // একই প্রোডাক্ট দুই সারিতে দিলে পরের সারির হিসাব যেন ঠিক থাকে
      if (count(array_filter($items, fn($x) => $x[0] === $pid)) > 1) throw new UserError($p['name'] . ' দুইবার দেওয়া হয়েছে। এক সারিতে লিখুন।');
    }
    $batch = (int)($in['batch'] ?? 0); $from = small_int($in['from'] ?? '', 'ক্রমিক'); $to = small_int($in['to'] ?? '', 'ক্রমিক'); $cards = 0; $cp = 0; $info = '';
    if ($batch || $from || $to) {
      $b = row('SELECT * FROM coupon_batches WHERE id=?', [$batch]); if (!$b) throw new UserError('কোন কুপন শিট থেকে, সেটা বাছুন।');
      if ($from < 1 || $to < $from || $to > (int)$b['qty']) throw new UserError('ক্রমিক ঠিক নেই। এই শিটে আছে ১ থেকে ' . bn($b['qty']) . '।');
      $cards = $to - $from + 1; $w = "batch_id=? AND serial BETWEEN ? AND ? AND status='unused' AND " . ($give ? 'seller_id IS NULL' : 'seller_id=?'); $a = [$batch, $from, $to]; if (!$give) $a[] = $sid;
      $n = q('UPDATE coupons SET seller_id=? WHERE ' . $w, [$give ? $sid : null, ...$a])->rowCount();
      if ($n !== $cards) throw new UserError($give ? 'এই ক্রমিকের ' . bn($cards - $n) . 'টি কার্ড আগেই কোনো সেলারকে দেওয়া, অ্যাক্টিভ বা বন্ধ।' : 'এই ক্রমিকের ' . bn($cards - $n) . 'টি কার্ড এই সেলারের কাছে নেই বা অ্যাক্টিভ হয়ে গেছে।');
      $cp = small_int($in['cprice'] ?? '', 'দাম'); $sum += $cards * $cp; $info = $b['name'] . ', ক্রমিক ' . bn($from) . ' থেকে ' . bn($to);
    }
    if (!$items && !$cards) throw new UserError('অন্তত একটি প্রোডাক্ট বা কার্ড দিন।');
    if ($sum > 4000000000) throw new UserError('টাকার পরিমাণ বেশি বড়।');
    q('INSERT INTO seller_entries (seller_id,kind,amount,cards,card_price,card_info,note,admin,created_at) VALUES (?,?,?,?,?,?,?,?,?)', [$sid, $kind, $sum, $cards, $cp, $info, text($in['note'] ?? '', 200), $admin, now()]);
    $eid = (int)db()->lastInsertId();
    if ($s['user_id']) notify((int)$s['user_id'], $give ? 'মাল দেওয়া হয়েছে' : 'মাল ফেরত নেওয়া হয়েছে', $s['shop'] . ', মোট ' . tk($sum) . ($cards ? ', কার্ড ' . bn($cards) . 'টি' : '') . '। হিসাব মিলিয়ে দেখুন।', 'sellers');
    foreach ($items as $i) q('INSERT INTO seller_items (entry_id,product_id,name,qty,price) VALUES (?,?,?,?,?)', [$eid, ...$i]);
  });
}
// সেলার অ্যাপে নিজের যে হিসাব দেখে। প্যানেলের নোট ও অ্যাডমিনের নাম এখানে যায় না।
function seller_ledger(int $sid): array {
  $t = row("SELECT COALESCE(SUM(CASE WHEN kind='give' THEN amount END),0) g,COALESCE(SUM(CASE WHEN kind='return' THEN amount END),0) r,COALESCE(SUM(CASE WHEN kind='pay' THEN amount END),0) p FROM seller_entries WHERE seller_id=?", [$sid]);
  $c = row("SELECT COUNT(*) n,COALESCE(SUM(status='unused'),0) u,COALESCE(SUM(card_no IS NOT NULL),0) a FROM coupons WHERE seller_id=?", [$sid]);
  $held = rows("SELECT MAX(i.name) name,SUM(CASE WHEN e.kind='give' THEN i.qty ELSE 0 END) g,SUM(CASE WHEN e.kind='return' THEN i.qty ELSE 0 END) r FROM seller_items i JOIN seller_entries e ON e.id=i.entry_id WHERE e.seller_id=? GROUP BY i.product_id ORDER BY 1", [$sid]);
  $log = array_map(fn($e) => ['kind' => $e['kind'], 'amount' => (int)$e['amount'], 'cards' => (int)$e['cards'], 'card_price' => (int)$e['card_price'], 'card_info' => $e['card_info'], 'at' => $e['created_at'],
    'items' => $e['kind'] === 'pay' ? [] : array_map(fn($i) => ['name' => $i['name'], 'qty' => (int)$i['qty'], 'price' => (int)$i['price']], rows('SELECT name,qty,price FROM seller_items WHERE entry_id=?', [$e['id']]))],
    rows('SELECT * FROM seller_entries WHERE seller_id=? ORDER BY id DESC LIMIT 60', [$sid]));
  return ['taken' => $t['g'] - $t['r'], 'paid' => (int)$t['p'], 'due' => $t['g'] - $t['r'] - $t['p'], 'cards' => (int)$c['n'], 'used' => (int)$c['a'], 'left' => (int)$c['u'],
    'held' => array_map(fn($h) => ['name' => $h['name'], 'given' => (int)$h['g'], 'back' => (int)$h['r']], $held), 'log' => $log];
}
// সেলারদের টাকার হিসাব: দেওয়া মাল - ফেরত - টাকা পাওয়া = বাকি
const DUE_SQL = "COALESCE(SUM(CASE WHEN kind='give' THEN CAST(amount AS SIGNED) ELSE -CAST(amount AS SIGNED) END),0)";

/* ---------- কুপন ---------- */
function random_digits(int $len): string { $s = (string)random_int(1, 9); while (strlen($s) < $len) $s .= random_int(0, 9); return $s; }

// কুপন নম্বর: অক্ষর ও সংখ্যা মেশানো ১২ ঘর। দেখতে একরকম অক্ষর-সংখ্যা (0 O, 1 I L, Z, S, B, U) বাদ, যাতে পড়তে ভুল না হয়।
const CODE_CHARS = 'ACDEFGHJKMNPQRTVWXY23456789';
function random_code(): string {
  do { $s = ''; for ($i = 0; $i < 12; $i++) $s .= CODE_CHARS[random_int(0, strlen(CODE_CHARS) - 1)]; $n = strlen(digits($s)); } while ($n < 3 || $n > 9);
  return $s;
}
// ইউজারের লেখা: ছোট হাতের অক্ষর, বাংলা সংখ্যা, ফাঁক সব চলে। আগের শুধু-সংখ্যার কুপনও চলে।
function code_text($s): string { return strtr(preg_replace('/[^A-Z0-9]/', '', strtoupper(en($s))), ['O' => '0', 'I' => '1', 'L' => '1']); }

const MAX_SERIAL = 9999999;
function check_start(int $start, int $qty): void { if ($start < 1 || $start + $qty - 1 > MAX_SERIAL) throw new UserError('ক্রমিক ১ থেকে ' . bn(MAX_SERIAL) . '-এর মধ্যে হতে হবে।'); }
// নতুন শিটের জন্য পরের ফাঁকা ক্রমিক; পয়েন্টের কুপন ছাপা হয় না, তাই ওগুলো বাদ
function next_serial(): int { return (int)val('SELECT COALESCE(MAX(serial),0)+1 FROM coupons WHERE batch_id<>?', [(int)setting('points_batch')]); }
// এই ক্রমিকগুলো অন্য কোন শিটে আগেই আছে
function serial_clash(int $lo, int $hi, int $batch): string { return (string)val('SELECT b.name FROM coupons c JOIN coupon_batches b ON b.id=c.batch_id WHERE c.batch_id<>? AND c.batch_id<>? AND c.serial BETWEEN ? AND ? LIMIT 1', [$batch, (int)setting('points_batch'), $lo, $hi]); }
// আগের শিটের ক্রমিক অন্য জায়গা থেকে শুরু করা; কোনো কার্ড কাস্টমার বা সেলারের হাতে গেলে আর বদলানো যায় না
function move_serials(int $batch, int $start): int {
  return tx(function () use ($batch, $start) {
    if (!row('SELECT id FROM coupon_batches WHERE id=? FOR UPDATE', [$batch])) throw new UserError('শিট পাওয়া যায়নি।');
    $s = row('SELECT MIN(serial) lo,COUNT(*) n,SUM(card_no IS NOT NULL OR seller_id IS NOT NULL) used FROM coupons WHERE batch_id=?', [$batch]);
    if ($s['used'] > 0) throw new UserError('এই শিটের কিছু কার্ড কাস্টমার বা সেলারের হাতে চলে গেছে, তাই ক্রমিক আর বদলানো যায় না।');
    check_start($start, (int)$s['n']); q('UPDATE coupons SET serial=serial+? WHERE batch_id=?', [$start - (int)$s['lo'], $batch]); return $start + (int)$s['n'] - 1;
  });
}
// মোছার আগে cupon-data/backup-এ পুরো কপি; কপি না হলে ভুল দেখিয়ে থামে, তাই কিছুই মোছে না। tx()-এর ভেতরে ডাকতে হয়।
function backup_tables(string $name, array $tables): string {
  $dir = data_dir() . '/backup'; if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $file = $dir . '/' . $name . '-' . date('Y-m-d-His') . '-' . bin2hex(random_bytes(4)) . '.json.gz';
  $z = @gzopen($file, 'wb6'); if (!$z) throw new UserError('ব্যাকআপ রাখা যায়নি, তাই কিছুই মোছা হয়নি। cupon-data ফোল্ডারের অনুমতি দেখুন।'); $ok = true;
  foreach ($tables as $t) foreach (rows("SELECT * FROM $t" . (in_array($t, ['coupons', 'draws'], true) ? ' FOR UPDATE' : '')) as $r) $ok = gzwrite($z, json_encode([$t, $r], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n") && $ok;
  if (!gzclose($z) || !$ok) { @unlink($file); throw new UserError('ব্যাকআপ পুরো লেখা যায়নি, তাই কিছুই মোছা হয়নি।'); }
  return basename($file);
}
// আগের ড্র ও বিজয়ী মুছে নতুন করে শুরু। $base খালি হলে সব র‍্যাফেল। $keep হলে নাম আর ছক থাকে, গোনা আবার ড্র ১ থেকে। কুপন ও কার্ডে হাত পড়ে না।
function reset_draws(string $base, bool $keep, bool $videos): array {
  return tx(function () use ($base, $keep, $videos) {
    $file = backup_tables('draws', ['draws', 'draw_winners', 'raffle_plans', 'lives']);
    $l = $base === '' ? rows('SELECT * FROM draws ORDER BY id') : raffle_rows($base); if ($base !== '' && !$l) throw new UserError('র‍্যাফেল পাওয়া যায়নি।');
    $w = 0; $names = [];
    foreach ($l as $d) {
      $names[raffle_base($d['title'])] = 1; $w += q('DELETE FROM draw_winners WHERE draw_id=?', [$d['id']])->rowCount(); q('DELETE FROM draws WHERE id=?', [$d['id']]);
      q("DELETE FROM notifications WHERE link='draws' AND (user_id IS NOT NULL OR guest IS NOT NULL) AND body LIKE ?", [addcslashes($d['title'], '%_\\') . ': %']); // "আপনি জিতেছেন" খবর
    }
    if ($base === '') q("DELETE FROM notifications WHERE link='draws' AND (user_id IS NOT NULL OR guest IS NOT NULL)");
    foreach (array_keys($names) as $b) { $b = (string)$b; if ($keep) q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$b, date('Y-m-d')]); else q('DELETE FROM raffle_plans WHERE base=?', [$b]); }
    if ($base === '' && !$keep) q('DELETE FROM raffle_plans');
    $v = 0; if ($videos && $base === '') { $v = q('DELETE FROM lives')->rowCount(); q("DELETE FROM notifications WHERE link='winners' AND user_id IS NULL AND guest IS NULL"); }
    return ['draws' => count($l), 'winners' => $w, 'videos' => $v, 'file' => $file];
  });
}
// সব কুপন মুছে একদম নতুন করে শুরু। মোছার আগে cupon-data/backup-এ পুরো কপি রাখে; কপি না হলে কিছুই মোছে না।
function reset_coupons(bool $draws): array {
  return tx(function () use ($draws) {
    row("SELECT v FROM settings WHERE k='on_points' FOR UPDATE"); // এই সময় পয়েন্ট দিয়ে কুপন নেওয়া থেমে থাকে
    $file = backup_tables('coupons', ['coupon_batches', 'coupons', 'draws', 'draw_winners', 'raffle_plans']);
    if ($draws) { q('DELETE FROM draw_winners'); q('DELETE FROM draws'); q('DELETE FROM raffle_plans'); }
    $n = q('DELETE FROM coupons')->rowCount(); q('DELETE FROM coupon_batches'); q("DELETE FROM settings WHERE k='points_batch'");
    q("DELETE FROM notifications WHERE link IN ('coupon','mycards'" . ($draws ? ",'draws'" : '') . ') AND (user_id IS NOT NULL OR guest IS NOT NULL)');
    return ['n' => $n, 'file' => $file];
  });
}
function make_coupons(string $name, int $qty, int $start = 1): int {
  if ($qty < 1 || $qty > 5000) throw new UserError('একবারে ১ থেকে ৫০০০টি কুপন বানানো যায়।'); check_start($start, $qty);
  return tx(function () use ($name, $qty, $start) {
    q('INSERT INTO coupon_batches (name,qty,created_at) VALUES (?,?,?)', [$name, $qty, now()]);
    $b = (int)db()->lastInsertId(); $left = $qty; $sl = $start - 1;
    while ($left > 0) {
      $codes = []; while (count($codes) < min(500, $left)) $codes['n' . random_code()] = 1;
      $codes = array_map(fn($c) => substr($c, 1), array_keys($codes));
      $old = array_column(rows('SELECT code FROM coupons WHERE code IN (' . implode(',', array_fill(0, count($codes), '?')) . ')', $codes), 'code');
      $codes = array_values(array_diff($codes, $old)); if (!$codes) continue;
      $args = []; foreach ($codes as $c) array_push($args, $b, $c, ++$sl);
      q('INSERT INTO coupons (batch_id,code,serial) VALUES ' . implode(',', array_fill(0, count($codes), '(?,?,?)')), $args);
      $left -= count($codes);
    }
    return $b;
  });
}
// একটি কার্ড অ্যাক্টিভ হওয়ার দিন থেকে সর্বোচ্চ এত দিন চলতে পারে
const MAX_DAYS = 365;
function last_day(string $activated): string { return date('Y-m-d H:i:s', strtotime($activated . ' +' . MAX_DAYS . ' days')); }
// নতুন কুপন অ্যাক্টিভ করলে একই মোবাইলের যে কার্ডগুলোর মেয়াদ এখনো আছে সেগুলোর মেয়াদ নতুন কুপনের সমান ($exp) হয়।
// কোনো কার্ডের মেয়াদ আগে থেকেই তার বেশি থাকলে কমে না।
// মেয়াদ শেষ বা বন্ধ কার্ড কখনো বাড়ে না। প্রতিটি সারি তালা দিয়ে পড়া হয়, তাই একসঙ্গে দুইবার হলেও হিসাব ঠিক থাকে।
function renew_cards(string $ph, int $except, string $at, string $exp): array {
  $done = [];
  foreach (rows("SELECT id FROM coupons WHERE holder_phone=? AND id<>? AND status='active' AND expires_at>? ORDER BY id", [$ph, $except, $at]) as $x) {
    $c = row('SELECT id,card_no,status,activated_at,expires_at FROM coupons WHERE id=? FOR UPDATE', [$x['id']]);
    if ($c['status'] !== 'active' || $c['expires_at'] <= $at) continue;
    $to = min($exp, last_day($c['activated_at'])); if ($to <= $c['expires_at']) continue;
    q('UPDATE coupons SET expires_at=?,renewed=renewed+1 WHERE id=?', [$to, $c['id']]); $done[] = ['card_no' => $c['card_no'], 'expires_at' => $to];
  }
  return $done;
}
// ফোনে সেভ থাকা কার্ডের এখনকার মেয়াদ; অন্য ফোনে মেয়াদ বাড়লেও যেন ঠিক দেখায়
function sync_cards(array $in): array {
  $l = array_values(array_unique(array_filter(array_map(fn($x) => is_scalar($x) ? digits($x) : '', array_slice((array)($in['cards'] ?? []), 0, 200)), fn($x) => strlen($x) === 10)));
  return ['cards' => $l ? rows('SELECT card_no,status,expires_at FROM coupons WHERE card_no IN (' . implode(',', array_fill(0, count($l), '?')) . ')', $l) : []];
}
// অ্যাকাউন্ট ছাড়াই যে কেউ পারে। নাম ও মোবাইল লাগে বিজয়ীকে খুঁজে পেতে।
// একটি কুপন সারা জীবনে একজনই নিতে পারে: UPDATE-এর শর্তগুলো একসঙ্গে আসা অনুরোধেও শুধু প্রথমজনকে দেয়,
// আর card_no বসে গেলে কোথাও সেটা মোছা বা অন্য কাউকে দেওয়ার পথ নেই।
// একই মোবাইল দিয়ে একই কুপন আবার দিলে আগের কার্ড নম্বরটাই ফেরত আসে।
function activate_coupon(?array $user, array $in, ?string $guest = null, bool $quiet = false): array {
  $code = code_text($in['code'] ?? '');
  if (strlen($code) !== 12) throw new UserError('কুপন নম্বরের ১২টি ঘর পুরো লিখুন।');
  $name = text($in['name'] ?? '', 80, 'আপনার নাম লিখুন।'); $ph = phone($in['phone'] ?? ''); $uid = $user ? (int)$user['id'] : null; if ($uid) $guest = null;
  $keys = ['act:' . ip() => 200, 'actph:' . $ph => 25]; foreach ($keys as $k => $max) throttle_check($k, $max, 30); // শুধু ভুল কুপন গোনা হয়
  $bad = function (string $m) use ($keys) { foreach ($keys as $k => $x) throttle_hit($k); throw new UserError($m); };
  $c = row('SELECT * FROM coupons WHERE code=?', [$code]);
  if (!$c || ($c['status'] === 'blocked' && $c['card_no'] === null)) $bad('এই নম্বরের কোনো চালু কুপন নেই। কুপনের সঙ্গে মিলিয়ে আবার লিখুন।');
  if ($c['card_no'] !== null) {
    if ($c['holder_phone'] !== $ph) $bad('এই কুপন আগেই অন্য নম্বর দিয়ে অ্যাক্টিভ করা হয়েছে।');
    return ['code' => $code, 'card_no' => $c['card_no'], 'activated_at' => $c['activated_at'], 'expires_at' => $c['expires_at'], 'again' => true];
  }
  [$no, $at, $exp, $more] = tx(function () use ($c, $uid, $guest, $name, $ph, $quiet) {
    $days = min(MAX_DAYS, max(1, (int)setting('coupon_days'))); $at = now(); $exp = date('Y-m-d H:i:s', strtotime("$at +$days days"));
    for ($i = 0; ; $i++) {
      $no = random_digits(10);
      try {
        $n = q("UPDATE coupons SET status='active',user_id=?,guest=?,holder_name=?,holder_phone=?,card_no=?,activated_at=?,expires_at=? WHERE id=? AND status='unused' AND card_no IS NULL AND holder_phone=''", [$uid, $guest, $name, $ph, $no, $at, $exp, $c['id']])->rowCount();
        if (!$n) throw new UserError('এই কুপন আগেই অ্যাক্টিভ করা হয়েছে।');
        break;
      } catch (PDOException $e) { if (!dup($e) || $i > 20) throw $e; }
    }
    return [$no, $at, $exp, $quiet ? [] : renew_cards($ph, (int)$c['id'], $at, $exp)];
  });
  if (!$quiet && ($uid || $guest)) notify($uid, 'কুপন অ্যাক্টিভ হয়েছে', 'আপনার কার্ড নম্বর ' . $no . ($more ? '। আগের ' . bn(count($more)) . 'টি চালু কার্ডের মেয়াদও বেড়েছে।' : ''), 'coupon', $guest);
  return ['code' => $code, 'card_no' => $no, 'activated_at' => $at, 'expires_at' => $exp, 'renewed' => $more];
}

// লগইন ছাড়া নিজের কার্ড ফিরে পাওয়া: মোবাইল + সেই মোবাইলের যেকোনো একটি কুপনের শেষ ৪ সংখ্যা।
// কোনটা ভুল সেটা বলা হয় না, আর ভুল হলে মোবাইল ও আইপি দুই দিক থেকেই চেষ্টা সীমিত।
function find_cards(array $in): array {
  $ph = phone($in['phone'] ?? ''); $d = code_text($in['last4'] ?? '');
  if (strlen($d) !== 4 && strlen($d) !== 12) throw new UserError('কুপন নম্বরের শেষ ৪টি লিখুন।');
  $keys = ['find:' . $ph => 6, 'findip:' . ip() => 100]; foreach ($keys as $k => $max) throttle_check($k, $max, 30);
  $l = rows('SELECT code,card_no,status,activated_at,expires_at FROM coupons WHERE holder_phone=? AND card_no IS NOT NULL ORDER BY activated_at DESC,id DESC LIMIT 200', [$ph]);
  $ok = false; foreach ($l as $c) if (str_ends_with($c['code'], $d)) $ok = true;
  if (!$ok) { foreach ($keys as $k => $max) throttle_hit($k); throw new UserError('মোবাইল নম্বর আর কুপন নম্বর মিলছে না। দুটোই আবার দেখে লিখুন।'); }
  foreach ($l as &$c) $c['code'] = '…' . substr($c['code'], -4); // পুরো কুপন নম্বর ফেরত যায় না
  return ['cards' => $l];
}

/* ---------- লাকি ড্র ---------- */
// "Bg (৩)" নামের মূল অংশ "Bg", আর এটি সেই র‍্যাফেলের ৩ নম্বর ড্র
function raffle_base(string $t): string { return preg_replace('/ \([০-৯]+\)$/u', '', $t); }
function raffle_no(string $t): int { return preg_match('/ \(([০-৯]+)\)$/u', $t, $m) ? (int)digits($m[1]) : 1; }
// "প্রথম/১ম/তৃতীয় পুরস্কার" জাতীয় ক্রম কাস্টমার কোথাও দেখে না; শুধু কী জিতেছে, নয়তো কয়টি মিলেছে সেটা দেখে
const RANK = '(?:প্রথম|দ্বিতীয়|তৃতীয়|চতুর্থ|পঞ্চম|ষষ্ঠ|সপ্তম|অষ্টম|নবম|দশম|[0-9০-৯]+ ?(?:ম|য়|র্থ|ষ্ঠ|শ|st|nd|rd|th|মিলের)) *(?:পুরস্কার|পুরষ্কার|prize)';
function nukta(string $s): string { return str_replace("\u{09DF}", "\u{09AF}\u{09BC}", $s); } // "য়" দুইভাবে লেখা যায়, দেখতে এক
function no_rank(string $s): string { return trim(preg_replace(nukta('/^\s*' . RANK . '[\s:,।-]*/iu'), '', nukta($s))); }
// [বড় লেখা, ছোট লেখা]; $won হলে "মিলেছে", নইলে শুধু "পুরস্কার"
function prize_label(string $title, string $prize, int $m, bool $won): array {
  $t = no_rank($title); $p = no_rank($prize);
  return $t !== '' ? [$t, $p] : [$p !== '' ? $p : ($won ? ($m === 10 ? '১০টি সংখ্যাই মিলেছে' : 'শুরু থেকে ' . bn($m) . 'টি সংখ্যা মিলেছে') : 'পুরস্কার'), ''];
}
// ইউটিউবের যেকোনো রকম লিংক থেকে ভিডিওর আইডি
function youtube_id(string $u): string {
  $u = trim($u); if (preg_match('/^[\w-]{11}$/D', $u)) return $u;
  return preg_match('~^(?:https?://)?(?:www\.|m\.|music\.|studio\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:live/|video/|embed/|shorts/|v/|watch/?\?(?:[^#\s]*&)?v=))([\w-]{11})(?![\w-])~i', $u, $m) ? $m[1] : '';
}
function raffle_rows(string $base): array { return array_values(array_filter(rows('SELECT * FROM draws WHERE title LIKE ? ORDER BY id', [addcslashes($base, '%_\\') . '%']), fn($d) => raffle_base($d['title']) === $base)); }
// র‍্যাফেলের ছক: ['total' => মোট ড্র, 'wins' => [মিল => [ড্র নম্বর, ...]]]; বসানো না থাকলে null
function raffle_plan(string $base): ?array { $p = row('SELECT * FROM raffle_plans WHERE base=?', [$base]); return $p ? ['total' => (int)$p['total'], 'wins' => json_decode($p['wins'], true) ?: []] : null; }
function raffle_done(string $base): int { $n = 0; foreach (raffle_rows($base) as $d) if ($d['status'] === 'done') $n = max($n, raffle_no($d['title'])); return $n; }
// ওই নম্বর ড্রতে কোন মিল উঠবে; ০ মানে কেউ জিতবে না
function plan_target(array $plan, int $no): int { foreach ($plan['wins'] as $m => $l) if (in_array($no, $l, true)) return (int)$m; return 0; }
// ফর্ম থেকে ছক তৈরি। যে ড্র হয়ে গেছে তার হিসাব আর বদলায় না।
function save_plan(string $base, $total, array $in): array {
  $done = raffle_done($base); $was = raffle_plan($base); $total = (int)substr(digits($total), 0, 6); $wins = []; $used = [];
  if ($total < 1 || $total > 500) throw new UserError('মোট ড্র ১ থেকে ৫০০-এর মধ্যে দিন।');
  if ($total < $done) throw new UserError('এই র‍্যাফেলে ' . bn($done) . 'টি ড্র হয়ে গেছে, মোট তার কম দেওয়া যায় না।');
  for ($m = 10; $m >= 1; $m--) {
    $l = array_values(array_filter($was['wins'][$m] ?? [], fn($n) => $n <= $done));
    foreach (preg_split('/[^0-9]+/', en($in[$m] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $n) {
      $n = (int)substr($n, 0, 6); if (in_array($n, $l, true)) continue;
      if ($n < 1 || $n > $total) throw new UserError(bn($m) . ' মিলে ' . bn($n) . ' নম্বর ড্র দেওয়া হয়েছে, কিন্তু মোট ড্র ' . bn($total) . 'টি।');
      if ($n <= $done) throw new UserError(bn($n) . ' নম্বর ড্র হয়ে গেছে, ওটাতে আর পুরস্কার বসানো যায় না।');
      $l[] = $n;
    }
    foreach ($l as $n) { if (isset($used[$n])) throw new UserError(bn($n) . ' নম্বর ড্রতে দুইটা পুরস্কার দেওয়া হয়েছে। এক ড্রতে একটাই নম্বর ওঠে, তাই একটা রাখুন।'); $used[$n] = 1; }
    sort($l); if ($l) $wins[$m] = $l;
  }
  q('DELETE FROM raffle_plans WHERE base=?', [$base]); q('INSERT INTO raffle_plans (base,total,wins) VALUES (?,?,?)', [$base, $total, json_encode((object)$wins)]);
  return ['total' => $total, 'wins' => $wins];
}
// মিলের পুরস্কারের নাম; "পুরস্কার" পাতায় নাম না দিলে সাধারণ নাম
function prizes(): array {
  $o = []; $has = array_column(rows('SELECT matches,title,prize FROM draw_rules'), null, 'matches');
  for ($m = 10; $m >= 1; $m--) $o[$m] = ['matches' => $m, 'title' => $has[$m]['title'] ?? bn($m) . ' মিলের পুরস্কার', 'prize' => $has[$m]['prize'] ?? ''];
  return $o;
}
// $cards টি কার্ড থাকলে ওই মিলে গড়ে কতজন জেতে; প্রথম সংখ্যা ১ থেকে ৯, বাকিগুলো ০ থেকে ৯
function crowd(int $m, int $cards): float { return 1 + max(0, $cards - 1) * 0.1 ** ($m - 1) / 9; }
function plan_text(array $p): string { $o = []; foreach ($p['wins'] as $m => $l) if ($l) $o[] = $m . ' মিল ড্র ' . implode(',', $l); return 'মোট ' . $p['total'] . '; ' . ($o ? implode('; ', $o) : 'পুরস্কার নেই'); }
// র‍্যাফেলের পরের ড্র; আগেরটা বাকি থাকলে সেটাই ফেরত দেয়। [id, নাম]
function next_round(string $base): array {
  $no = 0; foreach (raffle_rows($base) as $d) { if ($d['status'] === 'ready') return [(int)$d['id'], $d['title']]; $no = max($no, raffle_no($d['title'])); }
  $p = raffle_plan($base); if (!$p) throw new UserError('আগে এই র‍্যাফেলের ছক বসান: মোট কয়টা ড্র, কোন ড্রতে কোন পুরস্কার।'); if ($no >= $p['total']) throw new UserError('এই র‍্যাফেলের ' . bn($p['total']) . 'টি ড্র শেষ।');
  $t = $no ? $base . ' (' . bn($no + 1) . ')' : $base; q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$t, date('Y-m-d')]); $id = (int)db()->lastInsertId(); logit("নতুন ড্র: $t"); return [$id, $t];
}
// ড্রতে থাকবে: অ্যাক্টিভ, মেয়াদ আছে, ইউজার ব্লক নয়; সেটিংস চালু থাকলে আগের জেতা কার্ড বাদ
function pool_sql(): string {
  return "FROM coupons c LEFT JOIN users u ON u.id=c.user_id WHERE c.status='active' AND c.expires_at>? AND COALESCE(u.blocked,0)=0"
    . (setting('exclude_winners') === '1' ? ' AND NOT EXISTS (SELECT 1 FROM draw_winners w WHERE w.coupon_id=c.id)' : '');
}
function pool_count(): int { return (int)val('SELECT COUNT(*) ' . pool_sql(), [now()]); }
// প্রথম সংখ্যা থেকে সিরিয়ালি কয়টি হুবহু মিলেছে। প্রথম অমিলেই গোনা শেষ, পরে মিললেও ধরা হয় না।
function match_run(string $a, string $b): int { return strspn($a ^ $b, "\0"); }
// কোন ঘরগুলো রং হবে। আগের নিয়মে যে জিতেছিল তার সব মিলই দেখায়।
function match_cells(string $card, string $num, int $won): array {
  $n = match_run($card, $num); $o = []; for ($i = 0; $i < 10; $i++) $o[] = $won > $n ? $card[$i] === $num[$i] : $i < $n;
  return $o;
}
// কার্ডের প্রথম $run টি সংখ্যা রেখে বাকি সব বদলে দেয়
function number_like(string $card, int $run): string {
  for ($p = $run, $num = $card; $p < 10; $p++) { do { $d = (string)random_int($p === 0 ? 1 : 0, 9); } while ($d === $card[$p]); $num[$p] = $d; }
  return $num;
}
// $target থাকলে সমান সম্ভাবনায় একটি কার্ড নিয়ে তার সঙ্গে শুরু থেকে ঠিক $target টি সংখ্যা মেলে এমন নম্বর।
// ০ হলে এমন নম্বর যেটার শুরুর $low টি সংখ্যা কোনো কার্ডে নেই; কার্ড বেশি বলে না পেলে তার পরের সবচেয়ে কম মিল।
function make_number(array $cards, int $target, int $low): string {
  if ($target) return number_like($cards[random_int(0, count($cards) - 1)], $target);
  for ($k = $low; $k <= 10; $k++) {
    $has = []; foreach ($cards as $c) $has[substr($c, 0, $k)] = 1;
    for ($t = 0; $t < 20000; $t++) { $num = random_digits(10); if (!isset($has[substr($num, 0, $k)])) return $num; }
  }
  return $num;
}
// প্রতিটি সংখ্যার পর কতজন ও কয়টি কার্ড টিকে আছে, আর তাদের কয়েকজন: [জন, কার্ড, [কুপন আইডি]]; ০ নম্বর ঘরে শুরুর হিসাব
function draw_steps(array $pool, string $num): array {
  $p = $n = $ids = array_fill(0, 11, []);
  foreach ($pool as $c) for ($k = 0, $m = match_run($c['card_no'], $num); $k <= $m; $k++) { $p[$k][$c['phone']] = 1; $n[$k][] = 1; if ($k && count($ids[$k]) < 4000) $ids[$k][] = $c['id']; }
  return array_map(fn($k) => [count($p[$k]), count($n[$k]), $ids[$k]], range(0, 10));
}
// মঞ্চে দেখানো শেষ: ফল আর বিজয়ীর খবর এখন অ্যাপে যাবে
function open_draw(int $id): void {
  tx(function () use ($id) {
    $d = row("SELECT * FROM draws WHERE id=? AND status='done' AND opens IS NOT NULL FOR UPDATE", [$id]); if (!$d) return;
    q('UPDATE draws SET opens=NULL WHERE id=?', [$id]);
    if ($d['opens'] > now()) q("UPDATE notifications SET created_at=? WHERE link='draws' AND created_at>? AND (user_id IS NOT NULL OR guest IS NOT NULL) AND body LIKE ?", [date('Y-m-d H:i:s', time() - DRAW_DELAY), now(), addcslashes($d['title'], '%_\\') . ': %']);
  });
}
function run_draw(int $id, int $adminId): void {
  @set_time_limit(120);
  tx(function () use ($id, $adminId) {
    $d = row('SELECT * FROM draws WHERE id=? FOR UPDATE', [$id]);
    if (!$d || $d['status'] !== 'ready') throw new UserError('এই ড্র আগেই হয়ে গেছে।');
    $plan = raffle_plan(raffle_base($d['title'])); if (!$plan) throw new UserError('এই র‍্যাফেলের ছক বসানো নেই। প্যানেলে লাকি ড্র থেকে আগে ছক বসান।');
    $target = plan_target($plan, raffle_no($d['title'])); $all = prizes(); $used = array_keys(array_filter($plan['wins'])); $rules = array_values(array_intersect_key($all, array_flip($used)));
    $pool = rows('SELECT c.id,c.card_no,c.user_id,c.guest,c.holder_name name,c.holder_phone phone ' . pool_sql() . ' ORDER BY c.id', [now()]);
    if (!$pool) throw new UserError('ড্র করার মতো কোনো চালু কার্ড নেই।'); $last = (int)val('SELECT COALESCE(MAX(id),0) FROM notifications');
    $num = make_number(array_column($pool, 'card_no'), $target, $used ? min($used) : 1); $max = 0;
    foreach ($pool as $c) {
      $m = match_run($c['card_no'], $num); $max = max($max, $m); if (!$target || $m < $target) continue; $p = $all[$target]; // জেতে শুধু এই ড্রয়ে বসানো পুরস্কার
      q('INSERT INTO draw_winners (draw_id,coupon_id,user_id,card_no,name,phone,matches,title,prize) VALUES (?,?,?,?,?,?,?,?,?)',
        [$id, $c['id'], $c['user_id'], $c['card_no'], $c['name'], $c['phone'], $m, $p['title'], $p['prize']]);
      if ($c['user_id'] || $c['guest']) notify($c['user_id'] ? (int)$c['user_id'] : null, 'অভিনন্দন! আপনি জিতেছেন', $d['title'] . ': ' . implode(', ', array_filter(prize_label($p['title'], $p['prize'], $m, true))) . '। কার্ড ' . $c['card_no'], 'draws', $c['guest']);
    }
    q("UPDATE draws SET status='done',winning_no=?,target=?,best=?,eligible=?,rules=?,admin_id=?,run_at=?,steps=?,opens=? WHERE id=?",
      [$num, $target, $max, count($pool), json_encode($rules, JSON_UNESCAPED_UNICODE), $adminId, now(), json_encode(draw_steps($pool, $num)), date('Y-m-d H:i:s', time() + DRAW_HOLD), $id]);
    q("UPDATE notifications SET created_at=? WHERE link='draws' AND created_at>=? AND id>? AND body LIKE ?", [date('Y-m-d H:i:s', time() + DRAW_HOLD), date('Y-m-d H:i:s', time() - 60), $last, addcslashes($d['title'], '%_\\') . ': %']);
  });
}
