<?php
if ($do === 'make') {
  $n = (int)digits(post('qty')); $name = text(post('name'), 100, 'শিটের নাম দিন।'); $b = make_coupons($name, $n);
  logit("কুপন শিট: $name, {$n}টি"); flash(bn($n) . 'টি কুপন তৈরি হয়েছে।'); go('?p=coupons');
}
if ($do === 'block') { $n = q("UPDATE coupons SET status='blocked' WHERE batch_id=? AND status='unused'", [(int)post('id')])->rowCount(); logit("অব্যবহৃত কুপন বন্ধ: {$n}টি"); flash(bn($n) . 'টি অব্যবহৃত কুপন বন্ধ হয়েছে।'); go('?p=coupons'); }

if (($id = (int)get('id')) && in_array($as = get('as'), ['csv', 'print'], true)) {
  $b = row('SELECT * FROM coupon_batches WHERE id=?', [$id]); if (!$b) go('?p=coupons');
  $l = rows("SELECT code,status FROM coupons WHERE batch_id=? AND status='unused' ORDER BY id", [$id]);
  logit(($as === 'csv' ? 'কুপন শিট নামানো: ' : 'কুপন শিট প্রিন্ট: ') . $b['name']);
  while (ob_get_level()) ob_end_clean();
  if ($as === 'csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="coupons-' . $id . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['ক্রম', 'কুপন নম্বর'], ',', '"', '');
    foreach ($l as $i => $c) fputcsv($o, [$i + 1, g4($c['code'])], ',', '"', ''); exit;
  }
  $c1 = preg_match('/^#[0-9a-f]{6}$/i', setting('color_main')) ? setting('color_main') : '#4A1D52';
  echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>', h($b['name']), '</title><link rel="stylesheet" href="../assets/print.css"><script src="../assets/admin.js" defer></script></head><body style="--c:', $c1, '"><p class="noprint"><button type="button" data-print>প্রিন্ট করুন</button> A4 কাগজ, ', bn(count($l)), 'টি অব্যবহৃত কুপন</p>';
  foreach (array_chunk($l, 10) as $page) { echo '<section>'; foreach ($page as $c) echo '<div class="cp"><b>', setting('logo') !== '' ? '<img src="../media.php?f=' . h(setting('logo')) . '" alt="">' : '', h(setting('shop_name')), '</b><span>কুপন নম্বর</span><strong>', g4($c['code']), '</strong><small>অ্যাপের "কুপন" পাতায় এই নম্বর দিয়ে অ্যাক্টিভ করুন।</small></div>'; echo '</section>'; }
  echo $l ? '' : '<p>এই শিটে আর অব্যবহৃত কুপন নেই।</p>', '</body></html>'; exit;
}
echo '<p class="help">এই কুপন ছাপিয়ে ইউজারকে দিন। ইউজার অ্যাপে নম্বর দিলে ১০ সংখ্যার কার্ড নম্বর পাবে, আর সেটা দিয়ে ড্র হবে। মেয়াদ এখন অ্যাক্টিভ করার পর ', bn(setting('coupon_days')), ' দিন, <a href="?p=settings#coupon">বদলান</a>।</p>';
echo form('make', [], 'class="card"'), '<h3>নতুন কুপন শিট</h3>', input('name', 'শিটের নাম', $old['name'] ?? '', 'required placeholder="যেমন: জানুয়ারি, মিরপুর"'), input('qty', 'কয়টি কুপন', $old['qty'] ?? '100', 'inputmode="numeric" required', 'একবারে সর্বোচ্চ ৫০০০টি। এক পাতায় ১০টি ছাপা হয়।'), '<button>কুপন তৈরি করুন</button></form>';
[$lim, $pg] = pager((int)val('SELECT COUNT(*) FROM coupon_batches'), ['p' => 'coupons'], 20);
foreach (rows("SELECT b.*,SUM(c.status='unused') u,SUM(c.status='active') a,SUM(c.status='blocked') x FROM coupon_batches b JOIN coupons c ON c.batch_id=b.id GROUP BY b.id,b.name,b.qty,b.created_at ORDER BY b.id DESC$lim") as $b) {
  echo '<div class="card"><h3>', h($b['name']), '</h3><p>মোট ', bn($b['qty']), ', অ্যাক্টিভ হয়েছে ', bn($b['a']), ', বাকি ', bn($b['u']), $b['x'] ? ', বন্ধ ' . bn($b['x']) : '', '<small>', when($b['created_at']), '</small></p><div class="acts"><a class="b" target="_blank" href="?p=coupons&as=print&id=', $b['id'], '">প্রিন্ট শিট</a><a class="ghost" href="?p=coupons&as=csv&id=', $b['id'], '">Excel-এ নামান</a>';
  if ($b['u']) echo btn('block', ['id' => $b['id']], 'বাকিগুলো বন্ধ করুন', 'danger', 'এই শিটের অব্যবহৃত সব কুপন বন্ধ করবেন? ছাপানো কুপনগুলোও আর কাজ করবে না।');
  echo '</div></div>';
}
echo $pg;
