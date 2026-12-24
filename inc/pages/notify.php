<?php
if ($do === 'send') {
  $t = text(post('title'), 120, 'শিরোনাম লিখুন।'); $b = text(post('body'), 400, 'মেসেজ লিখুন।'); $u = $g = null;
  if (trim(post('phone')) !== '') { $ph = phone(post('phone')); $u = val('SELECT id FROM users WHERE phone=?', [$ph]);
    // অ্যাকাউন্ট না থাকলে ওই নম্বরে সবশেষ যে ফোন থেকে অর্ডার বা কুপন হয়েছে
    if (!$u) $g = val('SELECT guest FROM orders WHERE phone=? AND guest IS NOT NULL ORDER BY id DESC LIMIT 1', [$ph]) ?: val('SELECT guest FROM coupons WHERE holder_phone=? AND guest IS NOT NULL ORDER BY activated_at DESC LIMIT 1', [$ph]);
    if (!$u && !$g) throw new UserError('এই নম্বরে অ্যাকাউন্ট নেই, আর অ্যাপ থেকে কোনো অর্ডার বা কুপনও হয়নি।'); }
  notify($u ? (int)$u : null, $t, $b, '', $g ?: null); logit('নোটিফিকেশন: ' . $t); flash($u || $g ? 'কাস্টমারকে পাঠানো হয়েছে।' : 'সবাইকে পাঠানো হয়েছে।'); go('?p=notify');
}
if ($do === 'del') { q('DELETE FROM notifications WHERE id=? AND user_id IS NULL AND guest IS NULL', [(int)post('id')]); flash('নোটিফিকেশন মুছে গেছে।'); go('?p=notify'); }
echo form('send', [], 'class="card" data-confirm="নোটিফিকেশনটি পাঠাবেন?"'), input('title', 'শিরোনাম', $old['title'] ?? '', 'required'), area('body', 'মেসেজ', $old['body'] ?? ''), input('phone', 'শুধু একজনকে', $old['phone'] ?? '', 'type="tel"', 'ফাঁকা রাখলে সবাই পাবে, অ্যাকাউন্ট না থাকলেও। একজনকে পাঠাতে তার মোবাইল নম্বর দিন।'), '<button>পাঠান</button></form><h2>সবাইকে পাঠানো</h2>';
$l = rows('SELECT * FROM notifications WHERE user_id IS NULL AND guest IS NULL ORDER BY id DESC LIMIT 40'); echo $l ? '' : none('এখনো কিছু পাঠানো হয়নি।');
foreach ($l as $x) echo '<div class="card"><h3>', h($x['title']), '</h3><p>', h($x['body']), '<small>', when($x['created_at']), '</small></p>', btn('del', ['id' => $x['id']], 'মুছুন', 'danger', 'অ্যাপ থেকে নোটিফিকেশনটি মুছবেন?'), '</div>';
