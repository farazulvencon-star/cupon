<?php
if ($do === 'add') { add_seller($_POST, null, 'approved'); logit('সেলার যোগ: ' . post('shop')); flash('সেলার যোগ হয়েছে।'); go('?p=sellers'); }
if ($do === 'status') {
  $s = row('SELECT * FROM sellers WHERE id=?', [(int)post('id')]); $to = post('to'); if (!$s || !isset(SELLER_STATUS[$to])) throw new UserError('সেলার পাওয়া যায়নি।');
  q('UPDATE sellers SET status=? WHERE id=?', [$to, $s['id']]); logit('সেলার ' . $s['shop'] . ': ' . SELLER_STATUS[$to]);
  if ($s['user_id']) notify((int)$s['user_id'], 'সেলার আবেদন: ' . SELLER_STATUS[$to], $s['shop'], 'sellers');
  flash('সেলারের অবস্থা বদলেছে।'); go('?p=sellers');
}
if ($do === 'del') { $s = row('SELECT * FROM sellers WHERE id=?', [(int)post('id')]); if ($s) { q('UPDATE products SET active=0 WHERE seller_id=?', [$s['id']]); q('DELETE FROM sellers WHERE id=?', [$s['id']]); logit('সেলার মুছেছে: ' . $s['shop']); } flash('সেলার মুছে গেছে।'); go('?p=sellers'); }
$g = fn($k) => $old[$k] ?? '';
echo '<details class="card"', $old ? ' open' : '', '><summary><b>নতুন সেলার যোগ করুন</b></summary>', form('add'), input('shop', 'দোকানের নাম', $g('shop'), 'required'), input('owner', 'মালিকের নাম', $g('owner'), 'required'), input('phone', 'মোবাইল নম্বর', $g('phone'), 'type="tel" required'), area('addr', 'ঠিকানা', $g('addr')), input('category', 'কী বিক্রি করেন', $g('category')), '<button>সেলার যোগ করুন</button></form></details>';
$s = get('s'); $f = trim(get('q')); $w = '(shop LIKE ? OR owner LIKE ? OR phone LIKE ?)'; $a = ["%$f%", "%$f%", '%' . en($f) . '%']; if (isset(SELLER_STATUS[$s])) { $w .= ' AND s.status=?'; $a[] = $s; }
[$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM sellers s WHERE $w", $a), ['p' => 'sellers', 's' => $s, 'q' => $f]);
echo '<form class="find"><input type="hidden" name="p" value="sellers">', select('s', 'অবস্থা', ['' => 'সব'] + SELLER_STATUS, $s), input('q', 'খুঁজুন', $f, 'type="search" placeholder="দোকান, নাম বা মোবাইল"'), '<button>দেখুন</button></form>';
$l = rows("SELECT s.*,(SELECT COUNT(*) FROM products p WHERE p.seller_id=s.id) n FROM sellers s WHERE $w ORDER BY s.status='pending' DESC,s.id DESC$lim", $a); echo $l ? '' : none('কোনো সেলার নেই।');
foreach ($l as $x) {
  echo '<div class="card"><p>', tag(SELLER_STATUS[$x['status']], ['pending' => 'pending', 'approved' => 'delivered', 'rejected' => 'cancelled'][$x['status']]), '</p><h3>', h($x['shop']), '</h3><p>', h($x['owner']), ', <a href="tel:', h($x['phone']), '">', h($x['phone']), '</a><br>', h($x['addr']), '<small>', h($x['category'] ?: 'ধরন লেখা নেই'), ', ', bn($x['n']), 'টি প্রোডাক্ট, ', when($x['created_at'], false), '</small></p><div class="acts">';
  if ($x['status'] !== 'approved') echo btn('status', ['id' => $x['id'], 'to' => 'approved'], 'অনুমোদন করুন', '');
  if ($x['status'] !== 'rejected') echo btn('status', ['id' => $x['id'], 'to' => 'rejected'], 'বাতিল করুন', 'ghost', 'সেলার বাতিল করলে তার প্রোডাক্ট অ্যাপে দেখাবে না। বাতিল করবেন?');
  echo btn('del', ['id' => $x['id']], 'মুছুন', 'danger', 'সেলার মুছবেন? তার প্রোডাক্টগুলো লুকানো হয়ে যাবে।'), '</div></div>';
}
echo $pg;
