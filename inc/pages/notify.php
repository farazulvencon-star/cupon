<?php
$LINKS = link_options(); $DAYS = ['1' => '১ দিন', '3' => '৩ দিন', '7' => '৭ দিন', '15' => '১৫ দিন', '30' => '৩০ দিন'];
if ($do === 'send') {
  $t = text(post('title'), 120, 'শিরোনাম লিখুন।'); $has = ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
  $b = text(post('body'), 400, $has ? '' : 'মেসেজ লিখুন, বা একটা ছবি দিন।'); $u = $g = null;
  if (trim(post('phone')) !== '') { $ph = phone(post('phone')); $u = val('SELECT id FROM users WHERE phone=?', [$ph]);
    // অ্যাকাউন্ট না থাকলে ওই নম্বরে সবশেষ যে ফোন থেকে অর্ডার বা কুপন হয়েছে
    if (!$u) $g = val('SELECT guest FROM orders WHERE phone=? AND guest IS NOT NULL ORDER BY id DESC LIMIT 1', [$ph]) ?: val('SELECT guest FROM coupons WHERE holder_phone=? AND guest IS NOT NULL ORDER BY activated_at DESC LIMIT 1', [$ph]);
    if (!$u && !$g) throw new UserError('এই নম্বরে অ্যাকাউন্ট নেই, আর অ্যাপ থেকে কোনো অর্ডার বা কুপনও হয়নি।'); }
  $pop = post('pop') === '1'; $days = isset($DAYS[post('days')]) ? (int)post('days') : 7; $link = isset($LINKS[post('link')]) && strlen(post('link')) <= 12 ? post('link') : '';
  $img = upload('image', 1000);
  q('INSERT INTO notifications (user_id,guest,title,body,link,image,pop,pop_until,created_at) VALUES (?,?,?,?,?,?,?,?,?)', [$u ? (int)$u : null, $u ? null : ($g ?: null), $t, $b, $link, $img, $pop ? 1 : 0, $pop ? date('Y-m-d H:i:s', time() + $days * 86400) : null, now()]);
  logit(($pop ? 'পপ আপ নোটিফিকেশন: ' : 'নোটিফিকেশন: ') . $t); flash($u || $g ? 'কাস্টমারকে পাঠানো হয়েছে।' : 'সবাইকে পাঠানো হয়েছে।'); go('?p=notify');
}
if ($do === 'push') { // Firebase-এর দুটো ফাইল; পাসওয়ার্ড লাগে
  $key = 'reset:' . $me['id']; throttle_check($key, 5, 30);
  if (!password_verify(post('pass'), (string)val('SELECT pass FROM admins WHERE id=?', [$me['id']]))) { throttle_hit($key); throw new UserError('পাসওয়ার্ড ঠিক নেই।'); }
  $r = function (string $n, string $what): string { $f = $_FILES[$n] ?? null; if (!$f || !is_string($f['tmp_name']) || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 65536) throw new UserError($what . ' ফাইলটা দিন।'); return (string)file_get_contents($f['tmp_name']); };
  push_setup($r('gs', 'google-services.json'), $r('sa', 'চাবির'), 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\') . '/');
  logit('ফোনের নোটিফিকেশন (Firebase) চালু'); flash('ফোনের নোটিফিকেশন চালু হয়েছে। অ্যাপটা একবার খুলুন, তারপর নিজের নম্বরে একটা পাঠিয়ে দেখুন।'); go('?p=notify');
}
if ($do === 'pushoff') { @unlink(push_file()); @unlink(data_dir() . '/firebase-pass.json'); q("DELETE FROM settings WHERE k='fcm'"); logit('ফোনের নোটিফিকেশন (Firebase) বন্ধ'); flash('বন্ধ হয়েছে। এখন শুধু অ্যাপ খোলা থাকলে নোটিফিকেশন দেখা যাবে।'); go('?p=notify'); }
$N = in_array($do, ['pop', 'del'], true) ? row('SELECT * FROM notifications WHERE id=? AND user_id IS NULL AND guest IS NULL', [(int)post('id')]) : null;
if ($do === 'pop') { if ($N) { $on = $N['pop'] && $N['pop_until'] > now(); q('UPDATE notifications SET pop=?,pop_until=? WHERE id=?', [$on ? 0 : 1, $on ? null : date('Y-m-d H:i:s', time() + 7 * 86400), $N['id']]); logit('পপ আপ ' . ($on ? 'বন্ধ: ' : 'চালু: ') . $N['title']); flash($on ? 'পপ আপ বন্ধ হয়েছে। নোটিফিকেশনের তালিকায় থেকে যাবে।' : 'পপ আপ ৭ দিনের জন্য চালু হয়েছে। যারা কেটে দিয়েছে তারা আর দেখবে না।'); } go('?p=notify'); }
if ($do === 'del') { if ($N) { q('DELETE FROM notifications WHERE id=?', [$N['id']]); if ($N['image'] !== '') drop_image($N['image']); } flash('নোটিফিকেশন মুছে গেছে।'); go('?p=notify'); }
$o = ($old['do'] ?? '') === 'push' ? [] : $old; $C = push_conf(); $np = (int)val('SELECT COUNT(*) FROM push_tokens');
echo '<details class="card" id="push"', ($old['do'] ?? '') === 'push' ? ' open' : '', '><summary>অ্যাপ বন্ধ থাকলেও ফোনে নোটিফিকেশন: <b>', $C ? 'চালু আছে' : 'এখনো চালু হয়নি', '</b></summary>',
  $C ? '<p>এখান থেকে যা পাঠাবেন সেটা ফোনের ওপরেও যাবে। এখন <b>' . bn($np) . 'টি ফোন</b> যুক্ত আছে।</p>' : '<p>গুগলের Firebase থেকে দুটো ফাইল এনে এখানে দিলেই চালু হবে। শুধু Android অ্যাপে যাবে, ব্রাউজারে না।</p>',
  '<ol><li>console.firebase.google.com খুলে Create project চাপুন, আর আগের গুগল প্রজেক্ট Lucky বেছে নিন।</li><li>Android আইকনে চেপে অ্যাপ যোগ করুন। package name: <b>com.vencon.lucky.test</b>। একইভাবে আরেকটা যোগ করুন: <b>com.vencon.lucky</b></li><li>Project settings, General পাতার নিচে google-services.json নামান।</li><li>Project settings, Service accounts পাতায় Generate new private key চেপে চাবির ফাইল নামান।</li></ol><p><b>চাবির ফাইলটা গোপন।</b> শুধু এখানেই দেবেন, আর কাউকে পাঠাবেন না।</p>',
  form('push', [], 'enctype="multipart/form-data"'), '<label class="f"><span>google-services.json</span><input type="file" name="gs" accept=".json,application/json" required></label><label class="f"><span>চাবির ফাইল (.json)</span><input type="file" name="sa" accept=".json,application/json" required></label>', input('pass', 'আপনার অ্যাডমিন পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'), '<button>', $C ? 'নতুন ফাইল বসান' : 'চালু করুন', '</button></form>',
  $C ? btn('pushoff', [], 'বন্ধ করুন', 'danger', 'অ্যাপ বন্ধ থাকলে আর নোটিফিকেশন যাবে না। বন্ধ করবেন?') : '', '</details>';
echo form('send', [], 'class="card" enctype="multipart/form-data" id="nform" data-confirm="নোটিফিকেশনটি পাঠাবেন?"'), input('title', 'শিরোনাম', $o['title'] ?? '', 'required'), area('body', 'মেসেজ', $o['body'] ?? '', 'ছবি দিলে মেসেজ না লিখলেও চলবে।'),
  '<label class="f"><span>ছবি</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>না দিলেও চলবে। চারকোনা (১০৮০ × ১০৮০) বা একটু লম্বা (১০৮০ × ১৩৫০) ছবি সবচেয়ে ভালো দেখায়।</small></label>',
  check('pop', 'পপ আপ আকারে দেখাও। অ্যাপ খুললে মাঝখানে ভেসে উঠবে, ইউজার কেটে দেবে', !empty($o['pop'])), '<div class="two">', select('days', 'পপ আপ কত দিন চলবে', $DAYS, (string)($o['days'] ?? '7')), select('link', 'বাটনে চাপলে কোথায় যাবে', $LINKS, $o['link'] ?? ''), '</div>',
  input('phone', 'শুধু একজনকে', $o['phone'] ?? '', 'type="tel"', 'ফাঁকা রাখলে সবাই পাবে, অ্যাকাউন্ট না থাকলেও। একজনকে পাঠাতে তার মোবাইল নম্বর দিন।'), '<button>পাঠান</button></form><h2>সবাইকে পাঠানো</h2>';
$l = rows('SELECT * FROM notifications WHERE user_id IS NULL AND guest IS NULL ORDER BY id DESC LIMIT 40'); echo $l ? '' : none('এখনো কিছু পাঠানো হয়নি।');
foreach ($l as $x) { $on = $x['pop'] && $x['pop_until'] > now();
  echo '<div class="card"><h3>', h($x['title']), ' ', $on ? tag('পপ আপ চলছে', 'delivered') : '', '</h3>', $x['image'] !== '' ? '<img src="../media.php?f=' . h($x['image']) . '" alt="" style="max-width:160px;max-height:180px;border-radius:10px;display:block;margin:8px 0">' : '', '<p>', h($x['body']), '<small>', when($x['created_at']), $on ? ', পপ আপ চলবে ' . when($x['pop_until']) . ' পর্যন্ত' : '', '</small></p><div class="acts">',
    btn('pop', ['id' => $x['id']], $on ? 'পপ আপ বন্ধ করুন' : 'পপ আপ করে দেখান'), btn('del', ['id' => $x['id']], 'মুছুন', 'danger', 'অ্যাপ থেকে নোটিফিকেশনটি মুছবেন?'), '</div></div>'; }
