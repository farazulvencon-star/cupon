<?php
$now = now(); $P = periods(); $t = get('t'); $from = get('from'); $to = get('to'); $bid = (int)get('b'); $sel = (int)get('sl');
if ($from . $to !== '') $t = 'custom'; elseif (!isset($P[$t])) $t = 'today';
if ($t !== 'custom') [, $from, $to] = $P[$t];
$name = $t === 'custom' ? trim(($from ? when($from, false) . ' থেকে ' : '') . ($to ? when($to, false) . ' পর্যন্ত' : '')) : $P[$t][0];
$in = fn($col) => between($col, $from, $to); $f = fn($x) => bn(number_format((int)$x)); $rng = array_filter(['from' => $from, 'to' => $to]);
$url = fn($p, $a = []) => '?' . http_build_query(['p' => $p] + $a);
$box = function (array $l) { echo '<div class="stats">'; foreach ($l as $x) echo isset($x[2]) ? '<a href="' . h($x[2]) . '">' : '<div>', '<span>', $x[0], '</span><b>', $x[1], '</b>', isset($x[2]) ? '</a>' : '</div>'; echo '</div>'; };
if (setting('app_off') === '1') echo '<p class="flash bad">অ্যাপ এখন বন্ধ আছে, ইউজাররা কিছু করতে পারছে না। <a href="?p=settings">চালু করুন</a></p>';

$cf = array_filter(['b' => $bid, 'sl' => $sel]); // কুপনের ফিল্টার সময় বদলালেও থাকে
echo '<div class="seg">'; foreach ($P as $k => $x) echo '<a href="', h($url('home', ['t' => $k] + $cf)), '"', $k === $t ? ' class="on" aria-current="true"' : '', '>', $x[0], '</a>'; echo '</div>';
echo '<form class="find"><input type="hidden" name="p" value="home">', input('from', 'তারিখ থেকে', $t === 'custom' ? $from : '', 'type="date"'), input('to', 'পর্যন্ত', $t === 'custom' ? $to : '', 'type="date"'),
  select('b', 'কুপন শিট', ['' => 'সব শিট'] + array_column(rows('SELECT id,name FROM coupon_batches ORDER BY id DESC'), 'name', 'id'), $bid ?: ''), select('sl', 'সেলার', ['' => 'সব সেলার'] + array_column(rows('SELECT id,shop FROM sellers ORDER BY shop'), 'shop', 'id'), $sel ?: ''),
  $t !== 'custom' ? '<input type="hidden" name="t" value="' . h($t) . '">' : '', '<button>ফিল্টার করুন</button></form>';
if ($cf || $t === 'custom') echo '<p class="quick"><a href="?p=home">সব ফিল্টার মুছুন</a></p>';

[$w, $a] = $in('created_at');
$o = row("SELECT COUNT(*) n,COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total ELSE 0 END),0) t,COALESCE(SUM(status='delivered'),0) d,COALESCE(SUM(status='cancelled'),0) c FROM orders WHERE 1=1$w", $a);
$sw = $sel ? ' AND seller_id=?' : ''; $sa = $sel ? [$sel] : [];
$e = row("SELECT COALESCE(SUM(CASE WHEN kind='give' THEN amount ELSE 0 END),0) g,COALESCE(SUM(CASE WHEN kind='return' THEN amount ELSE 0 END),0) r,COALESCE(SUM(CASE WHEN kind='pay' THEN amount ELSE 0 END),0) p FROM seller_entries WHERE 1=1$w$sw", [...$a, ...$sa]);
$sp = $sel ? ['id' => $sel] : [];
echo '<h2>বিক্রি <small>', h($name), '</small></h2>'; $box([['অর্ডার এসেছে', $f($o['n']), $url('orders', $rng)], ['মোট বিক্রি', tk($o['t']), $url('orders', $rng)], ['ডেলিভারি হয়েছে', $f($o['d']), $url('orders', ['s' => 'delivered'] + $rng)], ['বাতিল', $f($o['c']), $url('orders', ['s' => 'cancelled'] + $rng)], ['সেলার মাল নিয়েছে', tk($e['g'] - $e['r']), $url('sellers', $sp)], ['সেলার টাকা দিয়েছে', tk($e['p']), $url('sellers', $sp)]]);

$bw = ''; $ba = []; if ($bid) { $bw .= ' AND c.batch_id=?'; $ba[] = $bid; } if ($sel) { $bw .= ' AND c.seller_id=?'; $ba[] = $sel; }
[$mw, $ma] = $in('b.created_at'); [$aw, $aa] = $in('c.activated_at'); [$xw, $xa] = $in('c.expires_at');
$act = row("SELECT COUNT(*) n,COUNT(DISTINCT c.holder_phone) p FROM coupons c WHERE c.card_no IS NOT NULL$aw$bw", [...$aa, ...$ba]);
echo '<h2>কুপন <small>', h($name), '</small></h2>'; $box([['নতুন তৈরি', $f(val("SELECT COUNT(*) FROM coupons c JOIN coupon_batches b ON b.id=c.batch_id WHERE 1=1$mw$bw", [...$ma, ...$ba]))], ['অ্যাক্টিভ হয়েছে', $f($act['n']), $url('cards', ['s' => 'act'] + $rng + $cf)], ['কতজন করেছে', $f($act['p']), $url('cards', ['s' => 'people'] + $rng + $cf)], ['মেয়াদ শেষ হয়েছে', $f(val("SELECT COUNT(*) FROM coupons c WHERE c.status='active' AND c.expires_at<=?$xw$bw", [$now, ...$xa, ...$ba]))]]);

$c = row("SELECT COUNT(*) al,COALESCE(SUM(c.status='unused'),0) u,COALESCE(SUM(c.status='active' AND c.expires_at>?),0) li,COALESCE(SUM(c.status='active' AND c.expires_at<=?),0) ol FROM coupons c WHERE 1=1$bw", [$now, $now, ...$ba]);
echo '<h2>এই মুহূর্তে</h2>'; $box([['অপেক্ষমাণ অর্ডার', $f(val("SELECT COUNT(*) FROM orders WHERE status='pending'")), $url('orders', ['s' => 'pending'])], ['সেলারের কাছে বাকি', tk(val('SELECT ' . DUE_SQL . ' FROM seller_entries WHERE 1=1' . $sw, $sa)), $url('sellers', $sp)], ['মোট কুপন', $f($c['al']), $url('cards', $cf)], ['ব্যবহার হয়নি', $f($c['u']), $url('cards', ['s' => 'unused'] + $cf)], ['চালু আছে', $f($c['li']), $url('cards', ['s' => 'live'] + $cf)], ['মেয়াদ শেষ', $f($c['ol']), $url('cards', ['s' => 'old'] + $cf)], ['পরের ড্রতে থাকবে', bn(pool_count()), $url('draws')], ['সেলার আবেদন', $f(val("SELECT COUNT(*) FROM sellers WHERE status='pending'")), $url('sellers', ['s' => 'pending'])]]);

echo '<div class="cols" style="margin-top:28px"><div><div class="hd"><h2>অর্ডার</h2><a href="', h($url('orders', $rng)), '">সব দেখুন</a></div>'; $l = rows("SELECT * FROM orders WHERE 1=1$w ORDER BY id DESC LIMIT 6", $a); echo $l ? '' : none('এই সময়ে কোনো অর্ডার আসেনি।');
foreach ($l as $x) echo '<a class="card line" href="?p=orders&id=', $x['id'], '"><div><b>', bn($x['id']), ', ', h($x['name']), '</b><small>', when($x['created_at']), '</small></div><div class="r"><b>', tk($x['total']), '</b>', tag(ORDER_STATUS[$x['status']], $x['status']), '</div></a>';
echo '</div><div><div class="hd"><h2>কুপন অ্যাক্টিভেশন</h2><a href="', h($url('cards', ['s' => 'act'] + $rng + $cf)), '">সব দেখুন</a></div>'; $l = rows("SELECT c.* FROM coupons c WHERE c.card_no IS NOT NULL$aw$bw ORDER BY c.activated_at DESC,c.id DESC LIMIT 6", [...$aa, ...$ba]); echo $l ? '' : none('এই সময়ে কেউ কুপন অ্যাক্টিভ করেনি।');
foreach ($l as $x) echo '<a class="card line" href="?p=cards&id=', $x['id'], '"><div><b>', h($x['holder_name']), '</b><small>', h($x['holder_phone']), '</small></div><div class="r"><span class="cn">', h($x['card_no']), '</span><small>', when($x['activated_at']), '</small></div></a>';
echo '</div></div><details class="card"><summary>প্যানেলে কে কী করেছে</summary>'; $l = rows('SELECT * FROM audit ORDER BY id DESC LIMIT 30'); echo $l ? '' : none('এখনো কিছু নেই।');
foreach ($l as $x) echo '<p class="log">', h($x['action']), '<small>', h($x['admin']), ', ', when($x['created_at']), '</small></p>'; echo '</details>';
