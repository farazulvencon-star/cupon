<?php
// সব কুপনের পূর্ণাঙ্গ হিসাব: কে, কবে, কোন শিট, কোন সেলার, মেয়াদ
$now = now();
$STATE = ['unused' => ['ব্যবহার হয়নি', ''], 'live' => ['চালু', 'delivered'], 'old' => ['মেয়াদ শেষ', 'pending'], 'off' => ['বন্ধ', 'cancelled'], 'void' => ['নষ্ট করা', 'cancelled']];
$state = fn($c) => $c['status'] === 'void' ? 'void' : ($c['status'] === 'blocked' ? 'off' : ($c['status'] === 'unused' ? 'unused' : ($c['expires_at'] > $now ? 'live' : 'old')));
$left = function ($c) use ($now) { $d = (int)ceil((strtotime($c['expires_at']) - time()) / 86400); return $c['expires_at'] > $now ? bn($d) . ' দিন বাকি' : bn(max(0, -$d)) . ' দিন আগে শেষ'; };
$cid = (int)(post('id') ?: get('id')); $C = $cid ? row('SELECT c.*,s.shop,b.name batch,r.name rname FROM coupons c LEFT JOIN users r ON r.id=c.ref_user_id LEFT JOIN sellers s ON s.id=c.seller_id LEFT JOIN coupon_batches b ON b.id=c.batch_id WHERE c.id=?', [$cid]) : null;
if ($do && !$C) throw new UserError('কুপন পাওয়া যায়নি।');
if ($do === 'extend') {
  $n = (int)digits(post('days')); if (!$C['card_no']) throw new UserError('কুপনটি এখনো অ্যাক্টিভ হয়নি।'); if ($C['expires_at'] <= $now) throw new UserError('মেয়াদ শেষ হওয়া কার্ড আর চালু করা যায় না।');
  $max = (int)floor((strtotime(last_day($C['activated_at'])) - time()) / 86400); if ($n < 1 || $n > $max) throw new UserError('একটি কার্ড অ্যাক্টিভ হওয়ার দিন থেকে সর্বোচ্চ ৩৬৫ দিন চলে। এই কার্ডে ১ থেকে ' . bn(max(1, $max)) . ' দিন দেওয়া যাবে।');
  q('UPDATE coupons SET expires_at=? WHERE id=?', [date('Y-m-d H:i:s', strtotime("+$n days")), $cid]); logit("কার্ড {$C['card_no']}: মেয়াদ আজ থেকে $n দিন"); flash('মেয়াদ বদলেছে।'); go('?p=cards&id=' . $cid);
}
if ($do === 'void') {
  if ($C['card_no']) throw new UserError('এই কুপন অ্যাক্টিভ হয়ে গেছে, নষ্ট করা যাবে না।'); if ($C['seller_id']) throw new UserError('কুপনটি সেলারের কাছে আছে। আগে সেলারের খাতায় ফেরত নিন।');
  if (!q("UPDATE coupons SET status='void' WHERE id=? AND card_no IS NULL AND seller_id IS NULL AND status IN ('unused','blocked')", [$cid])->rowCount()) throw new UserError('এই কুপন এখন আর নষ্ট করা যাবে না।');
  logit('কুপন নষ্ট: ' . g4($C['code']) . ", ক্রমিক {$C['serial']}"); flash('কুপনটি নষ্ট করা হয়েছে। ক্রমিক ' . bn($C['serial']) . ' এখন খালি।'); go('?p=cards&id=' . $cid);
}
if ($do === 'toggle') {
  if ($C['status'] === 'void') throw new UserError('নষ্ট করা কুপন আর চালু করা যায় না।');
  $to = $C['status'] !== 'blocked' ? 'blocked' : ($C['card_no'] ? 'active' : 'unused'); q('UPDATE coupons SET status=? WHERE id=?', [$to, $cid]); logit('কুপন ' . g4($C['code']) . ': ' . ($to === 'blocked' ? 'বন্ধ' : 'চালু')); flash($to === 'blocked' ? 'কুপনটি বন্ধ হয়েছে।' : 'কুপনটি আবার চালু হয়েছে।'); go('?p=cards&id=' . $cid);
}
if ($C) {
  $title = 'কুপন ' . g4($C['code']); $k = $state($C); $dl = fn($l, $v) => $v === '' ? '' : '<div><dt>' . $l . '</dt><dd>' . $v . '</dd></div>';
  echo '<p class="crumb"><a href="?p=cards">সব কুপন</a></p><div class="cols"><div class="card"><p>', tag($STATE[$k][0], $STATE[$k][1]), '</p><dl>', $dl('কার্ড নম্বর', $C['card_no'] ? '<b class="no">' . h($C['card_no']) . '</b>' : 'অ্যাক্টিভ হলে পাবে'), $dl('নাম', h($C['holder_name'])), $dl('মোবাইল', phone_link($C['holder_phone'])), $dl('অ্যাক্টিভ হয়েছে', when($C['activated_at'])), $dl('মেয়াদ', $C['expires_at'] ? when($C['expires_at']) . ', ' . $left($C) : ''), $dl('মেয়াদ বেড়েছে', $C['renewed'] ? bn($C['renewed']) . ' বার, নতুন কুপন অ্যাক্টিভ করায়' : ''), $dl('সর্বোচ্চ চলবে', $k === 'live' ? when(last_day($C['activated_at']), false) . ' পর্যন্ত' : ''),
    $dl('যার কোড দিয়ে', $C['rname'] !== null ? '<a href="?p=users&id=' . $C['ref_user_id'] . '">' . h($C['rname']) . '</a>' : ''), $dl('শিট', '<a href="?p=coupons&id=' . $C['batch_id'] . '">' . h($C['batch']) . '</a>, ক্রমিক ' . bn($C['serial'])), $dl('সেলার', $C['shop'] !== null ? '<a href="?p=sellers&id=' . $C['seller_id'] . '">' . h($C['shop']) . '</a>' : ''), '</dl></div><div class="card"><h3>ব্যবস্থা নিন</h3>';
  if ($k === 'old') echo '<p>মেয়াদ শেষ। এই কার্ড আর কখনো চালু হবে না, ড্রতেও থাকবে না।</p>';
  elseif ($C['card_no']) echo form('extend', ['id' => $cid]), input('days', 'আজ থেকে নতুন মেয়াদ (দিন)', '', 'inputmode="numeric" required'), '<button>মেয়াদ বদলান</button></form><hr>';
  if ($k === 'void') echo '<p>এই কুপন নষ্ট করা হয়েছে। আর কখনো চালু হবে না, আর ক্রমিক ', bn($C['serial']), ' নতুন কুপনে দেওয়া যাবে।</p>'; else echo $C['status'] === 'blocked' ? btn('toggle', ['id' => $cid], 'আবার চালু করুন', '') : btn('toggle', ['id' => $cid], 'এই কুপন বন্ধ করুন', 'danger', $C['card_no'] ? 'বন্ধ করলে এই কার্ড আর ড্রতে থাকবে না। বন্ধ করবেন?' : 'বন্ধ করলে এই কুপন আর অ্যাক্টিভ করা যাবে না। বন্ধ করবেন?');
  if (!$C['card_no'] && $k !== 'void') echo '<hr>', btn('void', ['id' => $cid], 'চিরতরে নষ্ট করুন', 'danger', 'এই কুপন আর কখনো চালু করা যাবে না, আর ক্রমিকটা নতুন কুপনে দেওয়া যাবে। নষ্ট করবেন?');
  echo '</div></div>';
  if ($w = rows('SELECT w.*,d.title dt,d.run_at FROM draw_winners w JOIN draws d ON d.id=w.draw_id WHERE w.coupon_id=? ORDER BY w.id DESC', [$cid])) { echo '<h2>ড্রতে মিলেছে</h2>'; foreach ($w as $x) echo '<a class="card line" href="?p=draws&id=', $x['draw_id'], '"><div><b>', h(prize_label($x['title'], $x['prize'], (int)$x['matches'], true)[0]), '</b><small>', h($x['dt']), ', ', when($x['run_at'], false), '</small></div>', tag(bn($x['matches']) . 'টি মিল', 'delivered'), '</a>'; }
  return;
}

$s = get('s'); $f = trim(get('q')); $bid = (int)get('b'); $sel = get('sl'); $from = get('from'); $to = get('to');
[$dw, $a] = between('c.activated_at', $from, $to); $w = '1=1' . $dw;
if ($bid) { $w .= ' AND c.batch_id=?'; $a[] = $bid; }
if ($sel === 'none') $w .= ' AND c.seller_id IS NULL'; elseif ((int)$sel) { $w .= ' AND c.seller_id=?'; $a[] = (int)$sel; }
if ($f !== '') { $d = preg_match('/[a-z]/i', $f) ? '' : digits($f); // অক্ষর থাকলে ওটা কুপন নম্বর বা নাম, মোবাইল বা কার্ড নয়
  $x = $d !== '' ? "%$d%" : '-'; $k = code_text($f); $w .= ' AND (c.holder_name LIKE ? OR c.card_no LIKE ? OR c.code LIKE ? OR c.holder_phone LIKE ?)'; array_push($a, "%$f%", $x, $k !== '' ? "%$k%" : '-', $x); }
$WON = 'EXISTS (SELECT 1 FROM draw_winners w WHERE w.coupon_id=c.id)';
$n = row("SELECT COUNT(*) al,COALESCE(SUM(c.status='unused'),0) un,COALESCE(SUM(c.status='active' AND c.expires_at>?),0) li,COALESCE(SUM(c.status='active' AND c.expires_at<=?),0) ol,COALESCE(SUM(c.status='blocked'),0) bl,COALESCE(SUM(c.status='void'),0) vo,COALESCE(SUM(c.card_no IS NOT NULL),0) ac,COALESCE(SUM($WON),0) wo FROM coupons c WHERE $w", [$now, $now, ...$a]);
$keep = array_filter(['p' => 'cards', 'q' => $f, 'b' => $bid, 'sl' => $sel, 'from' => $from, 'to' => $to]);
$T = ['' => ['সব কুপন', $n['al']], 'unused' => ['ব্যবহার হয়নি', $n['un']], 'act' => ['অ্যাক্টিভ করেছে', $n['ac']], 'live' => ['চালু আছে', $n['li']], 'old' => ['মেয়াদ শেষ', $n['ol']], 'off' => ['বন্ধ', $n['bl']], 'void' => ['নষ্ট করা', $n['vo']], 'won' => ['ড্রতে মিলেছে', $n['wo']], 'people' => ['মানুষ অনুযায়ী']]; if (!isset($T[$s])) $s = '';
$w .= ['' => '', 'unused' => " AND c.status='unused'", 'act' => ' AND c.card_no IS NOT NULL', 'live' => " AND c.status='active' AND c.expires_at>?", 'old' => " AND c.status='active' AND c.expires_at<=?", 'off' => " AND c.status='blocked'", 'void' => " AND c.status='void'", 'won' => " AND $WON", 'people' => " AND c.holder_phone<>''"][$s]; if ($s === 'live' || $s === 'old') $a[] = $now;
$bat = ['' => 'সব শিট'] + array_column(rows('SELECT id,name FROM coupon_batches ORDER BY id DESC'), 'name', 'id'); $sls = ['' => 'সবাই', 'none' => 'সেলার ছাড়া'] + array_column(rows('SELECT id,shop FROM sellers ORDER BY shop'), 'shop', 'id');
$from_sql = "FROM coupons c LEFT JOIN sellers s ON s.id=c.seller_id LEFT JOIN coupon_batches b ON b.id=c.batch_id WHERE $w"; $csv = get('as') === 'csv';
$people = "SELECT c.holder_phone phone,MAX(c.holder_name) name,COUNT(*) n,SUM(c.status='active' AND c.expires_at>?) li,SUM(c.status='active' AND c.expires_at<=?) ol,MAX(c.activated_at) la FROM coupons c WHERE $w GROUP BY c.holder_phone ORDER BY la DESC";
if ($csv && $s === 'people') xlsx_out('coupon-people', 'কুপন যারা অ্যাক্টিভ করেছে', ['নাম', 'মোবাইল', 'মোট কার্ড', 'চালু', 'মেয়াদ শেষ', 'শেষ অ্যাক্টিভ'], array_map(fn($p) => [$p['name'], ' ' . $p['phone'], $p['n'], $p['li'], $p['ol'], $p['la']], rows("$people LIMIT 50000", [$now, $now, ...$a])));
if ($csv) xlsx_out('coupons', 'কুপনের হিসাব', ['কুপন নম্বর', 'শিট', 'ক্রমিক', 'সেলার', 'অবস্থা', 'নাম', 'মোবাইল', 'কার্ড নম্বর', 'অ্যাক্টিভ', 'মেয়াদ'], array_map(fn($c) => [g4($c['code']), $c['batch'], $c['serial'], $c['shop'], $STATE[$state($c)][0], $c['holder_name'], ' ' . $c['holder_phone'], ' ' . $c['card_no'], $c['activated_at'], $c['expires_at']], rows("SELECT c.*,s.shop,b.name batch $from_sql ORDER BY c.id LIMIT 50000", $a)));

echo tabs($T, $s, 's', $keep), '<form class="find"><input type="hidden" name="p" value="cards"><input type="hidden" name="s" value="', h($s), '">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="নাম, মোবাইল, কুপন বা কার্ড নম্বর"'), select('b', 'শিট', $bat, $bid ?: ''), select('sl', 'সেলার', $sls, $sel), input('from', 'অ্যাক্টিভ থেকে', $from, 'type="date"'), input('to', 'পর্যন্ত', $to, 'type="date"'), '<button>দেখুন</button></form><div class="seg">', implode('', array_map(fn($x) => '<a href="?' . h(http_build_query(['s' => $s] + array_filter(['from' => $x[1], 'to' => $x[2]]) + array_diff_key($keep, ['from' => 1, 'to' => 1]))) . '"' . ($x[1] === $from && $x[2] === $to ? ' class="on" aria-current="true"' : '') . '>' . $x[0] . '</a>', periods())), '</div><p class="quick">', count($keep) > 1 ? '<a href="?p=cards">সব ফিল্টার মুছুন</a>' : '', '<a href="?', h(http_build_query($keep + ['s' => $s, 'as' => 'csv'])), '">এই তালিকা Excel-এ নামান</a></p>';
if ($s === 'people') {
  [$lim, $pg] = pager((int)val("SELECT COUNT(DISTINCT c.holder_phone) FROM coupons c WHERE $w", $a), $keep + ['s' => $s]);
  echo table(['নাম', 'মোবাইল', 'মোট কার্ড', 'চালু', 'মেয়াদ শেষ', 'শেষ অ্যাক্টিভ', ''], array_map(fn($p) => ['<b class="main">' . h($p['name']) . '</b>', phone_link($p['phone']), bn($p['n']), bn($p['li']), bn($p['ol']), when($p['la']), '<div class="ra"><a class="ghost sm" href="?p=cards&s=act&q=' . h($p['phone']) . '">কার্ড দেখুন</a></div>'], rows($people . $lim, [$now, $now, ...$a])), 'এখনো কেউ কুপন অ্যাক্টিভ করেনি।'), $pg; return;
}
[$lim, $pg] = pager((int)val("SELECT COUNT(*) $from_sql", $a), $keep + ['s' => $s]); $R = [];
foreach (rows("SELECT c.*,s.shop,b.name batch $from_sql ORDER BY " . ($s === '' || $s === 'unused' ? 'c.activated_at IS NULL,c.activated_at DESC,c.batch_id DESC,c.serial' : 'c.activated_at DESC,c.id DESC') . $lim, $a) as $c) {
  $k = $state($c);
  $R[] = ['<a class="main" href="?p=cards&id=' . $c['id'] . '"><b>' . g4($c['code']) . '</b><small>' . h($c['batch']) . ', ক্রমিক ' . bn($c['serial']) . '</small></a>', $c['holder_name'] !== '' ? '<b>' . h($c['holder_name']) . '</b><br>' . phone_link($c['holder_phone']) : '', $c['card_no'] ? '<span class="cn">' . h($c['card_no']) . '</span>' : '', h($c['shop'] ?? ''), $c['activated_at'] ? when($c['activated_at']) : '', $c['expires_at'] ? when($c['expires_at'], false) . '<small>' . $left($c) . '</small>' : '', tag($STATE[$k][0], $STATE[$k][1])];
}
echo table(['কুপন', 'কে অ্যাক্টিভ করেছে', 'কার্ড নম্বর', 'সেলার', 'অ্যাক্টিভ', 'মেয়াদ', 'অবস্থা'], $R, 'এই তালিকায় কোনো কুপন নেই।'), $pg;
