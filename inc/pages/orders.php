<?php
if ($do === 'status') {
  $id = (int)post('id'); set_order_status($id, post('to')); logit("অর্ডার $id: " . ORDER_STATUS[post('to')]); flash('অর্ডারের অবস্থা বদলেছে।'); go('?p=orders&id=' . $id);
}
if ($id = (int)get('id')) {
  $o = row('SELECT * FROM orders WHERE id=?', [$id]); if (!$o) { flash('অর্ডার পাওয়া যায়নি।', true); go('?p=orders'); }
  $title = 'অর্ডার ' . bn($id);
  echo '<div class="card"><p>', tag(ORDER_STATUS[$o['status']], $o['status']), ' <small>', when($o['created_at']), '</small></p><h3>', h($o['name']), '</h3><p><a href="tel:', h($o['phone']), '">', h($o['phone']), '</a><br>', nl2br(h($o['addr'])), '</p></div><div class="card"><table><tr><th>পণ্য</th><th>সংখ্যা</th><th>দাম</th></tr>';
  foreach (rows('SELECT * FROM order_items WHERE order_id=?', [$id]) as $i) echo '<tr><td>', h($i['name']), '</td><td>', bn($i['qty']), '</td><td>', tk($i['price'] * $i['qty']), '</td></tr>';
  echo '<tr><td colspan="2">ডেলিভারি</td><td>', tk($o['delivery']), '</td></tr><tr class="sum"><td colspan="2">মোট</td><td>', tk($o['total']), '</td></tr></table></div>';
  if ($o['status'] !== 'cancelled') {
    echo '<h2>অবস্থা বদলান</h2><div class="acts">';
    foreach (ORDER_STATUS as $k => $v) if ($k !== $o['status']) echo btn('status', ['id' => $id, 'to' => $k], $v, $k === 'cancelled' ? 'danger' : '', $k === 'cancelled' ? 'অর্ডারটি বাতিল করবেন? বাতিল করলে আর চালু করা যাবে না।' : '');
    echo '</div>';
  }
  return;
}
$s = get('s'); $f = trim(get('q')); $w = ['1=1']; $a = [];
if (isset(ORDER_STATUS[$s])) { $w[] = 'status=?'; $a[] = $s; }
if ($f !== '') { $w[] = '(id=? OR phone LIKE ? OR name LIKE ?)'; array_push($a, (int)digits($f), '%' . en($f) . '%', '%' . $f . '%'); }
$w = implode(' AND ', $w); [$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM orders WHERE $w", $a), ['p' => 'orders', 's' => $s, 'q' => $f]);
echo '<form class="find"><input type="hidden" name="p" value="orders">', select('s', 'অবস্থা', ['' => 'সব'] + ORDER_STATUS, $s), input('q', 'খুঁজুন', $f, 'type="search" placeholder="অর্ডার নম্বর, মোবাইল বা নাম"'), '<button>দেখুন</button></form>';
$l = rows("SELECT * FROM orders WHERE $w ORDER BY id DESC$lim", $a); echo $l ? '' : none('কোনো অর্ডার নেই।');
foreach ($l as $o) echo '<a class="card line" href="?p=orders&id=', $o['id'], '"><div><b>', bn($o['id']), ' · ', h($o['name']), '</b><small>', h($o['phone']), ', ', when($o['created_at']), '</small></div><div class="r"><b>', tk($o['total']), '</b>', tag(ORDER_STATUS[$o['status']], $o['status']), '</div></a>';
echo $pg;
