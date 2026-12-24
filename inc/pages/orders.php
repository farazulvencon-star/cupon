<?php
if ($do === 'status') {
  $id = (int)post('id'); set_order_status($id, post('to')); logit("অর্ডার $id: " . ORDER_STATUS[post('to')]); flash('অর্ডার ' . bn($id) . ': ' . ORDER_STATUS[post('to')] . '। কাস্টমার নোটিফিকেশন পেয়েছে।');
  go(str_starts_with(post('back'), '?p=orders') ? post('back') : '?p=orders&id=' . $id);
}
if ($id = (int)get('id')) {
  $o = row('SELECT * FROM orders WHERE id=?', [$id]); if (!$o) { flash('অর্ডার পাওয়া যায়নি।', true); go('?p=orders'); }
  $title = 'অর্ডার ' . bn($id); $st = $o['status']; $steps = ['pending', 'confirmed', 'shipped', 'delivered']; $at = array_search($st, $steps, true);
  echo '<p class="crumb"><a href="?p=orders">সব অর্ডার</a> <button type="button" class="ghost sm" data-print>মেমো প্রিন্ট</button></p>';
  if ($at === false) echo '<div class="card">', tag('বাতিল', 'cancelled'), ' এই অর্ডার বাতিল হয়েছে, স্টক ফেরত গেছে।</div>';
  else { echo '<ol class="steps">'; foreach ($steps as $i => $k) echo '<li class="', $i < $at ? 'ok' : ($i === $at ? 'ok now' : ''), '"><i>', $i <= $at ? '✓' : bn($i + 1), '</i>', ORDER_STATUS[$k], '</li>'; echo '</ol>'; }
  if (isset(NEXT[$st])) echo '<div class="acts noprint" style="margin-bottom:16px">', btn('status', ['id' => $id, 'to' => NEXT[$st][0]], NEXT[$st][1], 'big'), btn('status', ['id' => $id, 'to' => 'cancelled'], 'অর্ডার বাতিল', 'danger', 'অর্ডারটি বাতিল করবেন? বাতিল করলে আর চালু করা যাবে না।'), '</div>';
  echo '<div class="cols"><div class="card"><h3>পণ্য</h3><table class="plain">';
  foreach (rows('SELECT i.*,p.image FROM order_items i LEFT JOIN products p ON p.id=i.product_id WHERE i.order_id=?', [$id]) as $i) echo '<tr><td>', !empty($i['image']) ? '<img class="mini" src="../media.php?f=' . h($i['image']) . '" alt="">' : '', h($i['name']), '<small>', tk($i['price']), ' × ', bn($i['qty']), '</small></td><td><b>', tk($i['price'] * $i['qty']), '</b></td></tr>';
  echo '<tr><td>ডেলিভারি</td><td>', $o['delivery'] ? tk($o['delivery']) : 'ফ্রি', '</td></tr><tr class="sum"><td>মোট</td><td>', tk($o['total']), '</td></tr></table></div>';
  $n = $o['user_id'] ? (int)val('SELECT COUNT(*) FROM orders WHERE user_id=?', [$o['user_id']]) : (int)val('SELECT COUNT(*) FROM orders WHERE phone=?', [$o['phone']]);
  echo '<div class="card"><h3>কাস্টমার</h3><p class="who">', h($o['name']), '</p><p>', h($o['phone']), '<br>', nl2br(h($o['addr'])), '</p><p><small>অর্ডার করেছে ', when($o['created_at']), '<br>', $n > 1 ? 'এই কাস্টমারের মোট অর্ডার ' . bn($n) : 'এই কাস্টমারের প্রথম অর্ডার', '</small></p><div class="acts noprint"><a class="b" href="tel:', h($o['phone']), '">কল করুন</a><a class="ghost" target="_blank" rel="noopener" href="https://wa.me/88', h($o['phone']), '">হোয়াটসঅ্যাপ</a></div></div></div>';
  $pt = ['buy' => (int)val('SELECT COALESCE(SUM(points*qty),0) FROM order_items WHERE order_id=?', [$id]), 'ref' => (int)$o['ref_points']]; $ru = $o['ref_user_id'] ? row('SELECT id,name,phone FROM users WHERE id=?', [$o['ref_user_id']]) : null;
  if ($pt['buy'] || $ru) echo '<div class="card noprint"><h3>পয়েন্ট</h3><p>কাস্টমার: <b>', bn($pt['buy']), '</b>', $ru ? '<br>রেফার করেছে <a href="?p=users&id=' . $ru['id'] . '">' . h($ru['name']) . '</a> (' . h($ru['phone']) . '): <b>' . bn($pt['ref']) . '</b>' : '', '<small>', $st === 'delivered' ? 'ডেলিভারি হয়েছে, পয়েন্ট জমা হয়ে গেছে।' : ($st === 'cancelled' ? 'অর্ডার বাতিল, তাই পয়েন্ট জমবে না।' : '"ডেলিভারি হয়েছে" করলে তবেই জমা হবে।'), '</small></p></div>';
  if (in_array($st, ['confirmed', 'shipped', 'delivered'], true)) {
    echo '<details class="card noprint"><summary>ভুল হলে অবস্থা বদলান</summary><div class="acts">'; foreach ($steps as $k) if ($k !== $st) echo btn('status', ['id' => $id, 'to' => $k], ORDER_STATUS[$k], 'ghost'); echo '</div></details>';
  }
  return;
}
$s = get('s'); if (!isset(ORDER_STATUS[$s])) $s = ''; $f = trim(get('q')); $from = get('from'); $to = get('to');
[$w, $a] = between('created_at', $from, $to); $w = '1=1' . $w;
if ($f !== '') { $w .= ' AND (id=? OR phone LIKE ? OR name LIKE ?)'; array_push($a, (int)substr(digits($f), 0, 9), '%' . en($f) . '%', '%' . $f . '%'); }
$cnt = array_column(rows("SELECT status,COUNT(*) n,SUM(total) t FROM orders WHERE $w GROUP BY status", $a), null, 'status');
$keep = array_filter(['p' => 'orders', 'q' => $f, 'from' => $from, 'to' => $to]); $T = ['' => ['সব', array_sum(array_column($cnt, 'n'))]]; foreach (ORDER_STATUS as $k => $v) $T[$k] = [$v, $cnt[$k]['n'] ?? 0];
if ($s) { $w .= ' AND status=?'; $a[] = $s; }
if (get('as') === 'csv') xlsx_out('orders', 'অর্ডারের তালিকা', ['অর্ডার', 'তারিখ', 'নাম', 'মোবাইল', 'ঠিকানা', 'পণ্য', 'ডেলিভারি', 'মোট', 'অবস্থা'], array_map(fn($o) => [$o['id'], $o['created_at'], $o['name'], ' ' . $o['phone'], $o['addr'], implode('; ', array_map(fn($i) => $i['name'] . ' x' . $i['qty'], rows('SELECT name,qty FROM order_items WHERE order_id=?', [$o['id']]))), $o['delivery'], $o['total'], ORDER_STATUS[$o['status']]], rows("SELECT * FROM orders WHERE $w ORDER BY id DESC LIMIT 10000", $a)));
echo tabs($T, $s, 's', $keep), '<form class="find"><input type="hidden" name="p" value="orders"><input type="hidden" name="s" value="', h($s), '">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="অর্ডার নম্বর, মোবাইল বা নাম"'), input('from', 'তারিখ থেকে', $from, 'type="date"'), input('to', 'পর্যন্ত', $to, 'type="date"'), '<button>দেখুন</button></form>';
$base = array_filter(['p' => 'orders', 's' => $s, 'q' => $f]); echo '<div class="seg">'; foreach (periods() as $x) echo '<a href="?', h(http_build_query($base + array_filter(['from' => $x[1], 'to' => $x[2]]))), '"', $x[1] === $from && $x[2] === $to ? ' class="on" aria-current="true"' : '', '>', $x[0], '</a>'; echo '</div><p class="quick">', $f . $from . $to !== '' ? '<a href="?p=orders">সব ফিল্টার মুছুন</a>' : '', '<a href="?', h(http_build_query($keep + ['s' => $s, 'as' => 'csv'])), '">Excel-এ নামান</a></p>';
[$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM orders WHERE $w", $a), $keep + ['s' => $s], 30); $back = '?' . http_build_query($keep + ['s' => $s, 'n' => get('n') ?: 1]); $R = [];
foreach (rows("SELECT o.*,(SELECT COUNT(*) FROM order_items i WHERE i.order_id=o.id) n,(SELECT name FROM order_items i WHERE i.order_id=o.id ORDER BY i.id LIMIT 1) first FROM orders o WHERE $w ORDER BY o.id DESC$lim", $a) as $o)
  $R[] = ['<a class="main" href="?p=orders&id=' . $o['id'] . '"><b>' . bn($o['id']) . '</b><small>' . when($o['created_at']) . '</small></a>', '<b>' . h($o['name']) . '</b><br>' . phone_link($o['phone']), h($o['first']) . ($o['n'] > 1 ? '<small>আরও ' . bn($o['n'] - 1) . 'টি পণ্য</small>' : ''), '<b class="amt">' . tk($o['total']) . '</b>', tag(ORDER_STATUS[$o['status']], $o['status']),
    '<div class="ra">' . (isset(NEXT[$o['status']]) ? btn('status', ['id' => $o['id'], 'to' => NEXT[$o['status']][0], 'back' => $back], NEXT[$o['status']][1], 'sm') : '') . '<a class="ghost sm" href="?p=orders&id=' . $o['id'] . '">বিস্তারিত</a></div>'];
echo table(['অর্ডার', 'কাস্টমার', 'পণ্য', 'মোট', 'অবস্থা', ''], $R, $f . $from . $to . $s !== '' ? 'এই ফিল্টারে কোনো অর্ডার নেই।' : 'এখনো কোনো অর্ডার আসেনি।'), $pg;
