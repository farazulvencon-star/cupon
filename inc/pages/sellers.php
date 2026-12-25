<?php
$sid = (int)(post('sid') ?: get('id'));
$S = $sid ? row('SELECT * FROM sellers WHERE id=?', [$sid]) : null; $here = '?p=sellers&id=' . $sid;
if ($do === 'add') { add_seller($_POST, null, 'approved'); logit('সেলার যোগ: ' . post('shop')); flash('সেলার যোগ হয়েছে।'); go('?p=sellers'); }
if ($do && !$S) throw new UserError('সেলার পাওয়া যায়নি।');
if ($do === 'entry') { seller_entry($sid, post('kind'), $_POST, $me['email']); logit($S['shop'] . (post('kind') === 'give' ? ': মাল দেওয়া' : ': মাল ফেরত')); flash('হিসাবে উঠেছে।'); go($here); }
if ($do === 'pay') {
  $n = money('amount', 'কত টাকা পেয়েছেন লিখুন।'); if ($n < 1) throw new UserError('কত টাকা পেয়েছেন লিখুন।');
  q("INSERT INTO seller_entries (seller_id,kind,amount,note,admin,created_at) VALUES (?,'pay',?,?,?,?)", [$sid, $n, text(post('note'), 200), $me['email'], now()]); logit($S['shop'] . ": টাকা পাওয়া $n"); if ($S['user_id']) notify((int)$S['user_id'], 'টাকা জমা হয়েছে', $S['shop'] . ', ' . tk($n), 'sellers'); flash('টাকা জমা হয়েছে।'); go($here);
}
if ($do === 'delpay') { $e = row("SELECT * FROM seller_entries WHERE id=? AND seller_id=? AND kind='pay'", [(int)post('eid'), $sid]); if ($e) { q('DELETE FROM seller_entries WHERE id=?', [$e['id']]); logit($S['shop'] . ": টাকার হিসাব মুছেছে {$e['amount']}"); flash('টাকার হিসাবটা মুছে গেছে।'); } go($here); }
if ($do === 'link') { // ফোন নম্বর যাচাই করা থাকে না, তাই অ্যাডমিন নিজে নিশ্চিত হয়ে যুক্ত করে
  $k = trim(post('uphone')); $u = str_contains($k, '@') ? row('SELECT * FROM users WHERE email=? AND google_sub IS NOT NULL AND blocked=0', [$k]) : row('SELECT * FROM users WHERE phone=? AND blocked=0', [phone($k)]); if (!$u) throw new UserError('এই নম্বরে অ্যাপে কোনো অ্যাকাউন্ট নেই। আগে সেলারকে অ্যাপে অ্যাকাউন্ট খুলতে বলুন।');
  q('UPDATE sellers SET user_id=? WHERE id=?', [$u['id'], $sid]); notify((int)$u['id'], 'আপনি এখন আমাদের সেলার', $S['shop'] . '। অ্যাপেই নিজের হিসাব দেখতে পাবেন।', 'sellers');
  logit($S['shop'] . ': অ্যাপ অ্যাকাউন্ট যুক্ত ' . ($u['phone'] ?? $u['email'])); flash('অ্যাকাউন্ট যুক্ত হয়েছে। সেলার এখন অ্যাপে হিসাব দেখতে পাবে।'); go($here);
}
if ($do === 'unlink') { q('UPDATE sellers SET user_id=NULL WHERE id=?', [$sid]); logit($S['shop'] . ': অ্যাপ অ্যাকাউন্ট বিচ্ছিন্ন'); flash('অ্যাকাউন্ট আলাদা করা হয়েছে।'); go($here); }
if ($do === 'status') {
  $to = post('to'); if (!isset(SELLER_STATUS[$to])) throw new UserError('ভুল অবস্থা।');
  q('UPDATE sellers SET status=? WHERE id=?', [$to, $sid]); logit('সেলার ' . $S['shop'] . ': ' . SELLER_STATUS[$to]);
  if ($S['user_id']) notify((int)$S['user_id'], 'সেলার আবেদন: ' . SELLER_STATUS[$to], $S['shop'], 'sellers');
  flash('সেলারের অবস্থা বদলেছে।'); go($here);
}
if ($do === 'del') {
  if (val('SELECT COUNT(*) FROM seller_entries WHERE seller_id=?', [$sid])) throw new UserError('এই সেলারের হিসাব আছে, তাই মোছা যায় না। তার বদলে বাতিল করুন।');
  q('DELETE FROM sellers WHERE id=?', [$sid]); logit('সেলার মুছেছে: ' . $S['shop']); flash('সেলার মুছে গেছে।'); go('?p=sellers');
}
$stag = fn($s) => tag(SELLER_STATUS[$s], ['pending' => 'pending', 'approved' => 'delivered', 'rejected' => 'cancelled'][$s]);

if ($S) {
  $title = $S['shop'];
  $t = row("SELECT COALESCE(SUM(CASE WHEN kind='give' THEN amount END),0) g,COALESCE(SUM(CASE WHEN kind='return' THEN amount END),0) r,COALESCE(SUM(CASE WHEN kind='pay' THEN amount END),0) p FROM seller_entries WHERE seller_id=?", [$sid]);
  $c = row("SELECT COUNT(*) n,COALESCE(SUM(status='unused'),0) u,COALESCE(SUM(card_no IS NOT NULL),0) a FROM coupons WHERE seller_id=?", [$sid]); $due = $t['g'] - $t['r'] - $t['p'];
  echo '<p>', $stag($S['status']), '</p><p style="margin:8px 0 16px">', h($S['owner']), ', <a class="ph" href="tel:', h($S['phone']), '">', h($S['phone']), '</a><br>', h($S['addr']), '</p>';
  echo '<div class="stats"><div><span>মাল নিয়েছে</span><b>', tk($t['g'] - $t['r']), '</b></div><div><span>টাকা দিয়েছে</span><b>', tk($t['p']), '</b></div><div class="due"><span>', $due < 0 ? 'বেশি দিয়েছে' : 'বাকি আছে', '</span><b>', tk(abs($due)), '</b></div><div><span>কার্ড নিয়েছে</span><b>', bn($c['n']), '</b></div><div><span>অ্যাক্টিভ হয়েছে</span><b>', bn($c['a']), '</b></div><div><span>কার্ড এখনো বাকি</span><b>', bn($c['u']), '</b></div></div><p class="quick"><a href="?p=cards&sl=', $sid, '">এই সেলারের সব কার্ডের তালিকা</a></p>';

  if ($S['status'] === 'approved' || $t['g'] > 0) {
    $prods = ['' => 'প্রোডাক্ট বাছুন']; foreach (rows('SELECT id,name,unit,price,stock FROM products ORDER BY sort,id') as $p) $prods[$p['id']] = trim($p['name'] . ' ' . $p['unit']) . ' (' . tk($p['price']) . ($p['stock'] !== null ? ', স্টক ' . bn($p['stock']) : '') . ')';
    $bat = ['' => 'কার্ড নেই']; foreach (rows('SELECT b.id,b.name,MIN(c.serial) lo,MAX(c.serial) hi FROM coupon_batches b JOIN coupons c ON c.batch_id=b.id GROUP BY b.id,b.name ORDER BY b.id DESC LIMIT 100') as $b) $bat[$b['id']] = $b['name'] . ' (' . bn($b['lo']) . ' থেকে ' . bn($b['hi']) . ')';
    $keep = $isPost ? [] : ($_POST ?: []); // ভুল হলে ফর্মের লেখা থেকে যায়
    foreach (['give' => ['মাল ও কার্ড দিন', 'হিসাবে তুলুন'], 'return' => ['মাল ও কার্ড ফেরত নিন', 'ফেরত নিন']] as $k => $l) {
      $o = ($keep['kind'] ?? '') === $k ? $keep : []; $g = fn($n, $i = null) => is_scalar($x = $i === null ? ($o[$n] ?? '') : ($o[$n][$i] ?? '')) ? $x : '';
      echo '<details class="card"', $o ? ' open' : '', '><summary><b>', $l[0], '</b></summary>', form('entry', ['sid' => $sid, 'kind' => $k]), '<div class="its">';
      for ($i = 0; $i < max(3, count((array)($o['pid'] ?? []))); $i++) echo '<fieldset>', select('pid[]', 'প্রোডাক্ট', $prods, $g('pid', $i)), input('qty[]', 'কয়টি', $g('qty', $i), 'inputmode="numeric"'), input('price[]', 'প্রতিটির দাম', $g('price', $i), 'inputmode="numeric" placeholder="অ্যাপের দাম"'), '</fieldset>';
      echo '</div><button type="button" class="ghost" data-more>আরেকটি প্রোডাক্ট</button><h3 style="margin-top:20px">কুপন কার্ড</h3>', select('batch', 'কোন শিট', $bat, $g('batch')), '<div class="two">', input('from', 'ক্রমিক থেকে', $g('from'), 'inputmode="numeric"'), input('to', 'পর্যন্ত', $g('to'), 'inputmode="numeric"'), '</div>', input('cprice', 'প্রতি কার্ডের দাম', $g('cprice'), 'inputmode="numeric"', 'ফ্রি হলে ফাঁকা রাখুন'), input('note', 'নোট', $g('note')), '<button>', $l[1], '</button></form></details>';
    }
    $o = ($keep['do'] ?? '') === 'pay' ? $keep : [];
    echo '<details class="card"', $o ? ' open' : '', '><summary><b>টাকা জমা নিন</b></summary>', form('pay', ['sid' => $sid]), input('amount', 'কত টাকা', $o['amount'] ?? '', 'inputmode="numeric" required'), input('note', 'নোট', $o['note'] ?? '', 'placeholder="যেমন: বিকাশ, নগদ"'), '<button>জমা নিন</button></form></details>';
  }
  $held = rows("SELECT i.product_id,MAX(i.name) name,SUM(CASE WHEN e.kind='give' THEN i.qty ELSE 0 END) g,SUM(CASE WHEN e.kind='return' THEN i.qty ELSE 0 END) r FROM seller_items i JOIN seller_entries e ON e.id=i.entry_id WHERE e.seller_id=? GROUP BY i.product_id ORDER BY name", [$sid]);
  if ($held) { echo '<h2>কোন প্রোডাক্ট কত নিয়েছে</h2><div class="card"><table><tr><th>প্রোডাক্ট</th><th>নিয়েছে</th><th>ফেরত</th><th>মোট</th></tr>'; foreach ($held as $x) echo '<tr><td>', h($x['name']), '</td><td>', bn($x['g']), '</td><td>', bn($x['r']), '</td><td><b>', bn($x['g'] - $x['r']), '</b></td></tr>'; echo '</table></div>'; }
  [$lim, $pg] = pager((int)val('SELECT COUNT(*) FROM seller_entries WHERE seller_id=?', [$sid]), ['p' => 'sellers', 'id' => $sid], 30);
  $l = rows("SELECT * FROM seller_entries WHERE seller_id=? ORDER BY id DESC$lim", [$sid]); echo '<h2>খাতা</h2>', $l ? '' : none('এখনো কোনো লেনদেন নেই।');
  foreach ($l as $e) {
    echo '<div class="card"><div class="line"><div>', tag(['give' => 'মাল দেওয়া', 'return' => 'মাল ফেরত', 'pay' => 'টাকা পাওয়া'][$e['kind']], ['give' => '', 'return' => 'pending', 'pay' => 'delivered'][$e['kind']]), '<small>', when($e['created_at']), '</small></div><b>', $e['kind'] === 'give' ? '' : '− ', tk($e['amount']), '</b></div>';
    $it = $e['kind'] === 'pay' ? [] : rows('SELECT * FROM seller_items WHERE entry_id=?', [$e['id']]); if ($it || $e['cards']) echo '<p style="margin-top:8px">';
    foreach ($it as $i) echo h($i['name']), ' × ', bn($i['qty']), ', ', tk($i['price']), ' করে<br>';
    if ($e['cards']) echo 'কুপন কার্ড × ', bn($e['cards']), $e['card_price'] ? ', ' . tk($e['card_price']) . ' করে' : '', '<small>', h($e['card_info']), '</small>';
    if ($it || $e['cards']) echo '</p>'; if ($e['note'] !== '') echo '<p>', h($e['note']), '</p>';
    if ($e['kind'] === 'pay') echo btn('delpay', ['sid' => $sid, 'eid' => $e['id']], 'মুছুন', 'danger', 'এই টাকার হিসাবটা মুছবেন? বাকি আবার বেড়ে যাবে।'); echo '</div>';
  }
  echo $pg, '<h2>সেলারের অ্যাপ অ্যাকাউন্ট</h2><div class="card">'; $au = $S['user_id'] ? row('SELECT name,COALESCE(phone,email) phone FROM users WHERE id=?', [$S['user_id']]) : null;
  if ($au) echo '<p>', h($au['name']), ', ', h($au['phone']), '<small>', $S['status'] === 'approved' ? 'এই অ্যাকাউন্টে লগইন করলে সেলার নিজের হিসাব দেখতে পায়।' : 'অনুমোদন করলে এই অ্যাকাউন্টে হিসাব দেখা যাবে।', '</small></p>', btn('unlink', ['sid' => $sid], 'আলাদা করুন', 'danger', 'এই অ্যাকাউন্ট থেকে আর হিসাব দেখা যাবে না। আলাদা করবেন?');
  else echo '<p>কোনো অ্যাকাউন্ট যুক্ত নেই, তাই সেলার অ্যাপে হিসাব দেখতে পায় না। সেলার অ্যাপে অ্যাকাউন্ট খুললে তাকে ফোন করে নিশ্চিত হয়ে যুক্ত করুন।</p>', form('link', ['sid' => $sid], 'data-confirm="এই নম্বরের অ্যাকাউন্টটা সত্যিই এই সেলারের তো? যুক্ত করলে সে পুরো হিসাব দেখতে পাবে।"'), input('uphone', 'অ্যাপে খোলা অ্যাকাউন্টের মোবাইল বা জিমেইল', $S['phone'], 'required'), '<button>যুক্ত করুন</button></form>';
  echo '</div><h2>সেলারের অবস্থা</h2><div class="acts">';
  if ($S['status'] !== 'approved') echo btn('status', ['sid' => $sid, 'to' => 'approved'], 'অনুমোদন করুন', '');
  if ($S['status'] !== 'rejected') echo btn('status', ['sid' => $sid, 'to' => 'rejected'], 'বাতিল করুন', 'danger', 'সেলার বাতিল করলে তাকে আর মাল দেওয়া যাবে না। হিসাব থেকে যাবে। বাতিল করবেন?');
  if (!$l) echo btn('del', ['sid' => $sid], 'মুছুন', 'danger', 'সেলার মুছবেন?');
  echo '</div><p style="margin-top:20px"><a href="?p=sellers">সব সেলার</a></p>';
  return;
}
$g = fn($k) => $old[$k] ?? '';
echo '<p class="help">সেলার আপনাদের কাছ থেকে প্রোডাক্ট ও কুপন কার্ড নিয়ে বিক্রি করে। কে কত নিল আর কত টাকা বাকি, নামে চাপলে দেখা যাবে।</p><details class="card"', $old ? ' open' : '', '><summary><b>নতুন সেলার যোগ করুন</b></summary>', form('add'), input('shop', 'দোকান বা এলাকার নাম', $g('shop'), 'required'), input('owner', 'সেলারের নাম', $g('owner'), 'required'), input('phone', 'মোবাইল নম্বর', $g('phone'), 'type="tel" required'), area('addr', 'ঠিকানা', $g('addr')), '<button>সেলার যোগ করুন</button></form></details>';
$s = get('s'); if (!isset(SELLER_STATUS[$s])) $s = ''; $f = trim(get('q')); $w = '(s.shop LIKE ? OR s.owner LIKE ? OR s.phone LIKE ?)'; $a = ["%$f%", "%$f%", '%' . en($f) . '%'];
$n = array_column(rows("SELECT s.status,COUNT(*) n FROM sellers s WHERE $w GROUP BY s.status", $a), 'n', 'status'); $T = ['' => ['সব', array_sum($n)]]; foreach (SELLER_STATUS as $k => $v) $T[$k] = [$v, $n[$k] ?? 0];
if ($s) { $w .= ' AND s.status=?'; $a[] = $s; } $keep = array_filter(['p' => 'sellers', 'q' => $f]); [$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM sellers s WHERE $w", $a), $keep + ['s' => $s]);
echo tabs($T, $s, 's', $keep), '<form class="find"><input type="hidden" name="p" value="sellers"><input type="hidden" name="s" value="', h($s), '">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="দোকান, নাম বা মোবাইল"'), '<button>দেখুন</button></form>';
echo table(['সেলার', 'মোবাইল', 'কার্ড নিয়েছে', 'অ্যাক্টিভ হয়েছে', 'বাকি', 'অবস্থা', ''], array_map(fn($x) => ['<a class="main" href="?p=sellers&id=' . $x['id'] . '"><b>' . h($x['shop']) . '</b><small>' . h($x['owner']) . '</small></a>', phone_link($x['phone']), bn($x['cards']), bn($x['used']), '<b class="amt' . ($x['due'] > 0 ? ' due' : '') . '">' . tk(abs((int)$x['due'])) . '</b>' . ($x['due'] < 0 ? '<small>বেশি দিয়েছে</small>' : ''), $stag($x['status']), '<div class="ra"><a class="b sm" href="?p=sellers&id=' . $x['id'] . '">' . ($x['status'] === 'pending' ? 'দেখে অনুমোদন' : 'হিসাব') . '</a></div>'],
  rows("SELECT s.*,(SELECT " . DUE_SQL . " FROM seller_entries WHERE seller_id=s.id) due,(SELECT COUNT(*) FROM coupons WHERE seller_id=s.id) cards,(SELECT COUNT(*) FROM coupons WHERE seller_id=s.id AND card_no IS NOT NULL) used FROM sellers s WHERE $w ORDER BY s.status='pending' DESC,s.id DESC$lim", $a)), 'কোনো সেলার নেই।'), $pg;
