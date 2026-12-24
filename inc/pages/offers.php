<?php
if ($do === 'pay') {
  $n = post('bkash_number') !== '' ? phone(post('bkash_number')) : ''; $v = ['bkash_number' => $n, 'bkash_how' => text(post('bkash_how'), 40, 'টাকা কীভাবে পাঠাবে, সেটা লিখুন।'), 'recharge_note' => text(post('recharge_note'), 200)];
  tx(function () use ($v) { foreach ($v as $k => $x) q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $x]); }); logit('রিচার্জের বিকাশ নম্বর: ' . ($n ?: 'ফাঁকা')); flash('বিকাশের তথ্য সেভ হয়েছে।'); go('?p=offers');
}
if ($do === 'logos') {
  $n = 0; foreach (OPERATORS as $k => $x) {
    $img = upload('op_' . $k, 512, true); if (!$img && !post('rm_' . $k)) continue; $o = setting('op_' . $k);
    q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', ['op_' . $k, (string)$img]); if ($o !== '') drop_image($o); $n++;
  }
  logit('সিমের লোগো বদল'); flash($n ? 'লোগো সেভ হয়েছে।' : 'কোনো লোগো বাছা হয়নি।'); go('?p=offers');
}
if ($do === 'save') {
  $id = (int)post('id'); $op = post('operator'); if ($op !== '' && !isset(OPERATORS[$op])) throw new UserError('অপারেটর ঠিক নেই।'); $pr = money('price', 'কাস্টমার কত টাকা দেবে, লিখুন।'); if ($pr < 1) throw new UserError('কাস্টমার কত টাকা দেবে, লিখুন।');
  $v = [text(post('title'), 120, 'অফারের নাম লিখুন।'), $op, text(post('details'), 250), $pr, point_num(post('points')), min((int)digits(post('sort')), 999999), post('active') ? 1 : 0];
  $id ? q('UPDATE recharge_offers SET title=?,operator=?,details=?,price=?,points=?,sort=?,active=? WHERE id=?', [...$v, $id]) : q('INSERT INTO recharge_offers (title,operator,details,price,points,sort,active) VALUES (?,?,?,?,?,?,?)', $v);
  logit('রিচার্জ অফার: ' . $v[0] . ', ' . $pr . ' টাকা'); flash('অফার সেভ হয়েছে।'); go('?p=offers');
}
if ($do === 'del') { q('DELETE FROM recharge_offers WHERE id=?', [(int)post('id')]); flash('অফার মুছে গেছে।'); go('?p=offers'); }
$oldId = isset($old['title']) ? (int)($old['id'] ?? 0) : -1;
$f = function (array $c) use ($old, $oldId): string {
  $id = (int)($c['id'] ?? 0); if ($oldId === $id) $c = $old + ['active' => 0] + $c; $g = fn($k) => $c[$k] ?? '';
  return form('save', ['id' => $id]) . input('title', 'অফারের নাম', $g('title'), 'required placeholder="যেমন: ৫০ টাকা রিচার্জ, বা ৩০ জিবি ৩০ দিন"') . select('operator', 'কোন সিম', ['' => 'সব সিম'] + OPERATORS, $g('operator'))
    . '<div class="two">' . input('price', 'কাস্টমার দেবে (টাকা)', $g('price'), 'inputmode="numeric" required') . input('points', 'কত পয়েন্ট পাবে', $g('points') ?: '', 'inputmode="numeric" placeholder="০"') . '</div>' . input('details', 'মেয়াদ বা ছোট বিবরণ', $g('details'), 'placeholder="যেমন: মেয়াদ ৩০ দিন"', 'না দিলেও চলবে')
    . '<div class="two">' . input('sort', 'ক্রম', $g('sort'), 'inputmode="numeric"', 'ছোট সংখ্যা আগে দেখায়') . check('active', 'অ্যাপে দেখাও', (bool)($c['active'] ?? 1)) . '</div><button>সেভ করুন</button></form>';
};
$bk = $old['bkash_number'] ?? setting('bkash_number'); $l = rows('SELECT * FROM recharge_offers ORDER BY sort,price,id');
if (setting('bkash_number') === '') echo '<p class="flash bad">বিকাশ নম্বর দেওয়া নেই, তাই অ্যাপে রিচার্জের পাতা ফাঁকা দেখাচ্ছে। নিচে নম্বরটা দিন।</p>'; elseif (setting('on_recharge') !== '1') echo '<p class="flash bad">অ্যাপ কন্ট্রোলে মোবাইল রিচার্জ বন্ধ করা আছে।</p>'; elseif (!$l) echo '<p class="flash bad">কোনো অফার নেই, তাই অ্যাপে রিচার্জের পাতা ফাঁকা দেখাচ্ছে। নিচে একটা অফার যোগ করুন।</p>';
echo '<div class="cols">', form('pay', [], 'class="card"'), '<h3>টাকা নেওয়ার বিকাশ নম্বর</h3>', input('bkash_number', 'বিকাশ নম্বর', $bk, 'type="tel" placeholder="01XXXXXXXXX"', 'ফাঁকা রাখলে অ্যাপে কোনো অফার দেখাবে না'), input('bkash_how', 'কীভাবে পাঠাবে', $old['bkash_how'] ?? setting('bkash_how'), 'required', 'পার্সোনাল নম্বর হলে "সেন্ড মানি", মার্চেন্ট হলে "পেমেন্ট"'), area('recharge_note', 'কাস্টমারকে যা জানাবেন', $old['recharge_note'] ?? setting('recharge_note')), '<button>সেভ করুন</button></form>',
  '<div class="card"><h3>নতুন অফার</h3>', $f([]), '</div></div><h2>অফারের তালিকা</h2>';
if (!$l) echo none('এখনো কোনো অফার নেই।');
foreach ($l as $c) echo '<details class="card"', $oldId === (int)$c['id'] ? ' open' : '', '><summary><b>', h($c['title']), '</b> <small>', h(OPERATORS[$c['operator']] ?? 'সব সিম'), ', ', tk($c['price']), ', ', bn($c['points']), ' পয়েন্ট', $c['active'] ? '' : ', লুকানো', '</small></summary>', $f($c), btn('del', ['id' => $c['id']], 'মুছুন', 'danger', 'অফারটি মুছবেন? কেউ টাকা পাঠিয়ে থাকলে সে আর অনুরোধ জমা দিতে পারবে না। সাময়িক বন্ধ করতে চাইলে মুছবেন না, "অ্যাপে দেখাও" তুলে দিন।'), '</details>';
echo form('logos', [], 'class="card" enctype="multipart/form-data"'), '<h3>সিমের লোগো</h3><p class="help">লোগো বসানো আছে। বদলাতে চাইলে নতুন ছবি দিন, সরালে আগেরটা ফিরে আসবে।</p><div class="slots">';
foreach (OPERATORS as $k => $x) { $o = setting('op_' . $k); echo '<div><b>', h($x), '</b>', $o !== '' ? '<img src="../media.php?f=' . h($o) . '" alt=""><label class="chk"><input type="checkbox" name="rm_' . $k . '" value="1"> সরান</label>' : '<img src="../assets/app/op/' . $k . '.png" alt="">', '<input type="file" name="op_', $k, '" accept="image/png,image/jpeg,image/webp" aria-label="', h($x), ' লোগো"></div>'; }
echo '</div><button>লোগো সেভ করুন</button></form>';
