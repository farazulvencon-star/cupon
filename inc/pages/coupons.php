<?php
if ($do === 'make') {
  $n = (int)digits(post('qty')); $name = text(post('name'), 100, 'শিটের নাম দিন।'); $st = post('start') === '' ? next_serial() : small_int(post('start'), 'ক্রমিক'); $b = make_coupons($name, $n, $st); $end = $st + $n - 1; $cl = serial_clash($st, $end, $b);
  logit("কুপন শিট: $name, {$n}টি, ক্রমিক $st-$end"); flash(bn($n) . 'টি কুপন তৈরি হয়েছে, ক্রমিক ' . bn($st) . ' থেকে ' . bn($end) . '।' . ($cl !== '' ? ' খেয়াল করুন: এর কিছু ক্রমিক "' . $cl . '" শিটেও আছে।' : ' এখন প্রিন্ট করতে পারেন।')); go('?p=coupons&id=' . $b);
}
if ($do === 'serial') {
  $id = (int)post('id'); $st = small_int(post('start'), 'ক্রমিক'); $end = move_serials($id, $st); $cl = serial_clash($st, $end, $id);
  logit("কুপন শিট $id: ক্রমিক এখন $st-$end"); flash('এই শিটের ক্রমিক এখন ' . bn($st) . ' থেকে ' . bn($end) . '।' . ($cl !== '' ? ' খেয়াল করুন: এর কিছু ক্রমিক "' . $cl . '" শিটেও আছে।' : '')); go('?p=coupons&id=' . $id);
}
if ($do === 'reset') {
  $key = 'reset:' . $me['id']; throttle_check($key, 5, 30);
  if (!password_verify(post('pass'), (string)val('SELECT pass FROM admins WHERE id=?', [$me['id']]))) { throttle_hit($key); throw new UserError('পাসওয়ার্ড ঠিক নেই। কিছুই মোছা হয়নি।'); }
  $dr = post('draws') === '1'; $r = reset_coupons($dr); logit("সব কুপন মুছে নতুন শুরু: {$r['n']}টি" . ($dr ? ', ড্রসহ' : '') . ', ব্যাকআপ ' . $r['file']);
  flash(bn($r['n']) . 'টি কুপন মুছে গেছে' . ($dr ? ', ড্র ও বিজয়ীর তালিকাও' : '') . '। এখন একদম নতুন করে শুরু করতে পারেন।'); go('?p=coupons');
}
if ($do === 'block') { $n = q("UPDATE coupons SET status='blocked' WHERE batch_id=? AND status='unused'", [(int)post('id')])->rowCount(); logit("অব্যবহৃত কুপন বাতিল: {$n}টি"); flash(bn($n) . 'টি অব্যবহৃত কুপন বাতিল হয়েছে।'); go('?p=coupons&id=' . (int)post('id')); }

$now = now();
$SUMS = "SUM(c.seller_id IS NOT NULL) sl,SUM(c.status='unused') u,SUM(c.card_no IS NOT NULL) ac,SUM(c.status='active' AND c.expires_at>'$now') li,SUM(c.status='active' AND c.expires_at<='$now') ol,SUM(c.status='blocked') x,MIN(c.serial) lo,MAX(c.serial) hi";
if ($id = (int)get('id')) {
  $b = row('SELECT * FROM coupon_batches WHERE id=?', [$id]); if (!$b) go('?p=coupons');
  $R = row('SELECT MIN(serial) lo,MAX(serial) hi FROM coupons WHERE batch_id=?', [$id]); $as = get('as'); $lo = max(1, (int)substr(digits(get('from')), 0, 7)); $hi = (int)substr(digits(get('to')), 0, 7) ?: (int)$R['hi'];
  if ($as === 'csv' || $as === 'print') {
    $l = rows("SELECT c.code,c.serial,s.shop FROM coupons c LEFT JOIN sellers s ON s.id=c.seller_id WHERE c.batch_id=? AND c.status='unused' AND c.serial BETWEEN ? AND ? ORDER BY c.serial", [$id, $lo, $hi]);
    logit(($as === 'csv' ? 'কুপন শিট নামানো: ' : 'কুপন শিট প্রিন্ট: ') . $b['name']);
    if ($as === 'csv') xlsx_out('coupons-' . $id, 'কুপন শিট: ' . $b['name'], ['ক্রমিক', 'কুপন নম্বর', 'সেলার'], array_map(fn($c) => [$c['serial'], g4($c['code']), $c['shop']], $l));
    while (ob_get_level()) ob_end_clean();
    $c1 = preg_match('/^#[0-9a-f]{6}$/i', setting('color_main')) ? setting('color_main') : '#4A1D52';
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>', h($b['name']), '</title><link rel="stylesheet" href="../assets/print.css"><script src="../assets/admin.js" defer></script></head><body style="--c:', $c1, '"><p class="noprint"><button type="button" data-print>প্রিন্ট করুন</button> A4 কাগজ, ', bn(count($l)), 'টি অব্যবহৃত কুপন</p>';
    foreach (array_chunk($l, 10) as $page) { echo '<section>'; foreach ($page as $c) echo '<div class="cp"><b>', setting('logo') !== '' ? '<img src="../media.php?f=' . h(setting('logo')) . '" alt="">' : '', h(setting('shop_name')), '</b><span>কুপন নম্বর <i>ক্রমিক ', bn($c['serial']), '</i></span><strong>', g4($c['code']), '</strong><small>অ্যাপের "কুপন" পাতায় এই নম্বর দিয়ে অ্যাক্টিভ করুন।</small></div>'; echo '</section>'; }
    echo $l ? '' : '<p>এই সীমায় আর অব্যবহৃত কুপন নেই।</p>', '</body></html>'; exit;
  }
  $title = $b['name']; $t = row("SELECT $SUMS FROM coupons c WHERE c.batch_id=?", [$id]); $u = fn($s, $l, $n) => '<a href="?p=cards&b=' . $id . ($s ? '&s=' . $s : '') . '"><span>' . $l . '</span><b>' . bn((int)$n) . '</b></a>';
  echo '<p class="crumb"><a href="?p=coupons">সব শিট</a> <small>তৈরি ', when($b['created_at']), ', ক্রমিক ', bn((int)$t['lo']), ' থেকে ', bn((int)$t['hi']), '</small></p><div class="stats">', $u('', 'মোট কুপন', $b['qty']), $u('unused', 'ব্যবহার হয়নি', $t['u']), $u('live', 'চালু আছে', $t['li']), $u('old', 'মেয়াদ শেষ', $t['ol']), $u('off', 'বাতিল', $t['x']), $u('', 'সেলারকে দেওয়া', $t['sl']), '</div>';
  echo '<div class="cols"><form class="card" target="_blank"><h3>কাগজে ছাপান</h3><input type="hidden" name="p" value="coupons"><input type="hidden" name="as" value="print"><input type="hidden" name="id" value="', $id, '"><div class="two">', input('from', 'কত নম্বর থেকে', $t['lo'], 'inputmode="numeric"'), input('to', 'কত নম্বর পর্যন্ত', $t['hi'], 'inputmode="numeric"'), '</div><button>প্রিন্ট শিট খুলুন</button><small style="margin-top:8px">এক A4 পাতায় ১০টি। শুধু অব্যবহৃত কুপন ছাপা হয়।</small></form>';
  echo '<div class="card"><h3>ছাপাখানার জন্য</h3><p>সব অব্যবহৃত কুপন নম্বরের তালিকা। প্রেসে কার্ড ছাপাতে দিলে এটা দিন।</p><div class="acts"><a class="b" href="?p=coupons&as=csv&id=', $id, '">Excel-এ নামান</a></div></div></div>';
  if (!$t['ac'] && !$t['sl']) echo form('serial', ['id' => $id], 'class="card" data-confirm="এই শিটের সব কার্ডের ক্রমিক বদলে যাবে। আগে ছাপানো কার্ড থাকলে তার ক্রমিক আর মিলবে না। বদলাবেন?"'), '<h3>ক্রমিক কত থেকে শুরু হবে</h3><div class="two">', input('start', 'শুরু', $old['start'] ?? $t['lo'], 'inputmode="numeric" required', 'এখন ' . bn((int)$t['lo']) . ' থেকে ' . bn((int)$t['hi']) . '। কুপন নম্বর বদলাবে না, শুধু ক্রমিক বদলাবে।'), '</div><button>ক্রমিক বদলান</button></form>';
  if ($t['u'] > 0) echo '<details class="card warn"><summary>কুপন চুরি বা হারিয়ে গেলে</summary><p>এই শিটের ', bn($t['u']), 'টি অব্যবহৃত কুপন একসঙ্গে বাতিল করা যায়। <b>কাস্টমার বা সেলারের হাতে থাকা কুপনও আর কাজ করবে না।</b> যেগুলো অ্যাক্টিভ হয়ে গেছে সেগুলোর কিছু হবে না।</p>', btn('block', ['id' => $id], 'অব্যবহৃত সব কুপন বাতিল করুন', 'danger', 'এই শিটের অব্যবহৃত সব কুপন বাতিল করবেন? ছাপানো কুপনগুলোও আর কাজ করবে না।'), '</details>';
  return;
}
$t = row("SELECT COUNT(*) al,$SUMS FROM coupons c"); $u = fn($s, $l, $n) => '<a href="?p=cards' . ($s ? '&s=' . $s : '') . '"><span>' . $l . '</span><b>' . bn(number_format((int)$n)) . '</b></a>';
echo '<div class="stats">', $u('', 'মোট কুপন', $t['al']), $u('unused', 'ব্যবহার হয়নি', $t['u']), $u('live', 'চালু আছে', $t['li']), $u('old', 'মেয়াদ শেষ', $t['ol']), $u('off', 'বাতিল', $t['x']), $u('people', 'অ্যাক্টিভ করেছে', $t['ac']), '</div>';
echo form('make', [], 'class="card"'), '<h3>নতুন কুপন তৈরি</h3><div class="two">', input('name', 'শিটের নাম', $old['name'] ?? '', 'required placeholder="যেমন: জানুয়ারি, মিরপুর"'), input('qty', 'কয়টি কুপন', $old['qty'] ?? '100', 'inputmode="numeric" required', 'একবারে সর্বোচ্চ ৫০০০টি'), '</div><div class="two">', input('start', 'ক্রমিক কত থেকে শুরু', $old['start'] ?? next_serial(), 'inputmode="numeric" required', 'আগের শিট যেখানে শেষ, তার পর থেকে বসানো আছে। চাইলে বদলান।'), '</div><button>কুপন তৈরি করুন</button><small style="margin-top:8px">অ্যাক্টিভ করার পর মেয়াদ থাকবে ', bn(setting('coupon_days')), ' দিন। <a href="?p=settings#coupon">বদলান</a></small></form><h2>সব শিট</h2>';
[$lim, $pg] = pager((int)val('SELECT COUNT(*) FROM coupon_batches'), ['p' => 'coupons'], 25);
echo table(['শিট', 'মোট', 'সেলারকে দেওয়া', 'ব্যবহার হয়নি', 'চালু', 'মেয়াদ শেষ', 'বাতিল', ''], array_map(fn($b) => ['<a class="main" href="?p=coupons&id=' . $b['id'] . '"><b>' . h($b['name']) . '</b><small>ক্রমিক ' . bn($b['lo']) . ' থেকে ' . bn($b['hi']) . '<br>' . when($b['created_at']) . '</small></a>', bn($b['qty']), bn($b['sl']), bn($b['u']), bn($b['li']), bn($b['ol']), bn($b['x']), '<div class="ra"><a class="b sm" href="?p=coupons&id=' . $b['id'] . '">খুলুন</a></div>'],
  rows("SELECT b.id,b.name,b.qty,b.created_at,$SUMS FROM coupon_batches b JOIN coupons c ON c.batch_id=b.id GROUP BY b.id,b.name,b.qty,b.created_at ORDER BY b.id DESC$lim")), 'এখনো কোনো কুপন তৈরি হয়নি।'), $pg;
$dn = (int)val('SELECT COUNT(*) FROM draws'); $wn = (int)val('SELECT COUNT(*) FROM draw_winners');
if ($t['al'] || $dn) echo '<details class="card warn" style="margin-top:24px"><summary>সব কুপন মুছে শুরু থেকে শুরু করুন</summary><p>মুছে যাবে: <b>', bn((int)$t['al']), 'টি কুপন</b>, যার মধ্যে ', bn((int)$t['ac']), 'টি অ্যাক্টিভ করা। <b>ছাপানো বা কাস্টমারের হাতে থাকা কোনো কুপনই আর কাজ করবে না,</b> কাস্টমারের কার্ড নম্বরও চলে যাবে।</p><p>অর্ডার, ইউজার, পয়েন্ট, রিচার্জ আর সেলারের টাকার হিসাব থেকে যাবে।</p>',
  form('reset', [], 'data-confirm="সব কুপন চিরতরে মুছে যাবে। প্যানেল থেকে আর ফেরানো যাবে না। মুছবেন?"'), '<label class="chk"><input type="checkbox" name="draws" value="1" checked><span>লাকি ড্র ও বিজয়ীর তালিকাও মুছুন (', bn($dn), 'টি ড্র, ', bn($wn), ' জন বিজয়ী)</span></label>', input('pass', 'আপনার অ্যাডমিন পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'), '<button class="danger">সব কুপন মুছুন</button></form></details>';
