<?php
if ($do === 'send') {
  $t = text(post('title'), 120, 'শিরোনাম লিখুন।'); $b = text(post('body'), 400, 'মেসেজ লিখুন।'); $u = null;
  if (trim(post('phone')) !== '') { $u = val('SELECT id FROM users WHERE phone=?', [phone(post('phone'))]); if (!$u) throw new UserError('এই নম্বরে কোনো ইউজার নেই।'); }
  notify($u ? (int)$u : null, $t, $b); logit('নোটিফিকেশন: ' . $t); flash($u ? 'ইউজারকে পাঠানো হয়েছে।' : 'সব ইউজারকে পাঠানো হয়েছে।'); go('?p=notify');
}
if ($do === 'del') { q('DELETE FROM notifications WHERE id=? AND user_id IS NULL', [(int)post('id')]); flash('নোটিফিকেশন মুছে গেছে।'); go('?p=notify'); }
echo form('send', [], 'class="card" data-confirm="নোটিফিকেশনটি পাঠাবেন?"'), input('title', 'শিরোনাম', $old['title'] ?? '', 'required'), area('body', 'মেসেজ', $old['body'] ?? ''), input('phone', 'শুধু একজনকে', $old['phone'] ?? '', 'type="tel"', 'ফাঁকা রাখলে সবাই পাবে। একজনকে পাঠাতে তার মোবাইল নম্বর দিন।'), '<button>পাঠান</button></form><h2>সবাইকে পাঠানো</h2>';
$l = rows('SELECT * FROM notifications WHERE user_id IS NULL ORDER BY id DESC LIMIT 40'); echo $l ? '' : none('এখনো কিছু পাঠানো হয়নি।');
foreach ($l as $x) echo '<div class="card"><h3>', h($x['title']), '</h3><p>', h($x['body']), '<small>', when($x['created_at']), '</small></p>', btn('del', ['id' => $x['id']], 'মুছুন', 'danger', 'অ্যাপ থেকে নোটিফিকেশনটি মুছবেন?'), '</div>';
