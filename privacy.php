<?php
declare(strict_types=1);
// প্রাইভেসি পলিসি ও অ্যাকাউন্ট মোছার নিয়ম। Play Store-এ এই পাতার ঠিকানা দিতে হয়। লেখা অ্যাপ কন্ট্রোল থেকে বদলানো যায়।
require __DIR__ . '/inc/core.php';
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'");
try { $n = setting('shop_name'); $own = trim(setting('privacy')); $ways = array_filter(['ইমেইল' => setting('email'), 'ফোন' => setting('phone'), 'হোয়াটসঅ্যাপ' => setting('whatsapp')]); $g = setting('google_id') !== ''; }
catch (PDOException $e) { error_log((string)$e); http_response_code(503); exit('একটু পরে আবার চেষ্টা করুন।'); }
$del = '<section id="delete"><h2>অ্যাকাউন্ট ও তথ্য মুছে ফেলা</h2><p>অ্যাপের <b>অ্যাকাউন্ট, প্রোফাইল ও ঠিকানা, অ্যাকাউন্ট মুছুন</b> থেকে যেকোনো সময় নিজেই মুছতে পারেন। অ্যাপ ফোনে না থাকলে নিচের বাটনে চেপে লগইন করেও মোছা যায়।</p><p><a class="b" href="./?go=delme">অ্যাকাউন্ট মুছুন</a></p>
<p><b>সঙ্গে সঙ্গে মুছে যায়:</b> নাম, মোবাইল নম্বর, ইমেইল, ঠিকানা, রেফার কোড, পয়েন্ট ও নোটিফিকেশন।</p><p><b>থেকে যায়:</b> আগের অর্ডার, রিচার্জ ও ড্রয়ের হিসাব। এগুলো দোকানের হিসাবের জন্য লাগে, তবে অ্যাকাউন্টের সঙ্গে আর যুক্ত থাকে না। চালু কুপন কার্ড আপনার মোবাইল নম্বরে থাকে, যাতে জিতলে জানানো যায়। এগুলোও মুছতে চাইলে নিচের ঠিকানায় জানান।</p></section>';
?><!DOCTYPE html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>প্রাইভেসি পলিসি, <?= h($n) ?></title><link rel="icon" href="assets/brand/icon.png"><link rel="stylesheet" href="assets/app/style.css">
<style>body{overflow:auto;height:auto;background:#fff}.doc{max-width:720px;margin:0 auto;padding:22px 18px 60px;font-size:17px;line-height:1.65}.doc h1{font-size:28px;line-height:1.3;margin:14px 0 4px}.doc h2{font-size:21px;margin:28px 0 6px}.doc p{margin:0 0 10px}.doc ul{margin:0 0 10px;padding-left:22px;list-style:disc}.doc li{margin:4px 0}.doc .b{display:inline-block;background:#D80100;color:#fff;border-radius:12px;padding:11px 20px;font-weight:700;text-decoration:none}.doc .own{white-space:pre-line}.doc hr{border:0;border-top:1px solid #E6E1E1;margin:34px 0}</style></head>
<body><div class="doc"><img src="assets/brand/logo.png" alt="<?= h($n) ?>" width="130">
<h1>প্রাইভেসি পলিসি</h1>
<?php if ($own !== ''): ?><div class="own"><?= h($own) ?></div><?= $del ?>
<?php else: ?>
<p>এই পাতায় লেখা আছে <?= h($n) ?> অ্যাপ ও ওয়েবসাইট আপনার কোন তথ্য নেয়, কেন নেয় আর কীভাবে মুছবেন।</p>
<h2>কোন তথ্য নেওয়া হয়</h2><ul>
<li><b>অর্ডার:</b> নাম, মোবাইল নম্বর, ডেলিভারির ঠিকানা, কী কিনেছেন।</li>
<li><b>কুপন ও লাকি ড্র:</b> নাম, মোবাইল নম্বর, কুপন ও কার্ড নম্বর।</li>
<li><b>মোবাইল রিচার্জ:</b> যে নম্বরে রিচার্জ হবে, অপারেটর, বিকাশের TrxID। বিকাশের পিন বা কার্ডের তথ্য কখনো চাওয়া হয় না।</li>
<li><b>অ্যাকাউন্ট:</b> নাম, মোবাইল নম্বর, ঠিকানা, আর গোপন আকারে রাখা পাসওয়ার্ড<?= $g ? '। গুগল দিয়ে ঢুকলে গুগল থেকে নাম, ইমেইল ও গুগলের দেওয়া একটি পরিচয় নম্বর' : '' ?>।</li>
<li><b>সেলার আবেদন:</b> দোকানের নাম, ঠিকানা, মালিকের নাম ও মোবাইল নম্বর।</li>
<li><b>ফোন চেনার চাবি:</b> লগইন ছাড়াও নিজের অর্ডার দেখানোর জন্য অ্যাপ ফোনে একটি এলোমেলো চাবি রাখে।</li>
<li><b>আইপি ঠিকানা:</b> বারবার ভুল চেষ্টা আটকাতে অল্প সময়ের জন্য রাখা হয়।</li><?php if (setting('fcm') !== ''): ?>
<li><b>নোটিফিকেশনের ঠিকানা:</b> Android অ্যাপে খবর পাঠাতে গুগলের Firebase ফোনের জন্য একটি ঠিকানা (টোকেন) দেয়। নোটিফিকেশনের লেখা গুগলের মাধ্যমে ফোনে যায়।</li><?php endif ?></ul>
<p>ফোনের কন্টাক্ট, ছবি, ক্যামেরা, মাইক বা লোকেশন নেওয়া হয় না। অ্যাপে কোনো বিজ্ঞাপন নেই।</p>
<h2>কেন নেওয়া হয়</h2><p>অর্ডার পৌঁছানো, রিচার্জ পাঠানো, কুপন ও ড্র চালানো, বিজয়ীকে জানানো, পয়েন্টের হিসাব রাখা আর আপনাকে খবর পাঠানোর জন্য।</p>
<h2>কে দেখতে পায়</h2><ul><li>দোকানের লোকজন, আর ডেলিভারির জন্য যার জানা দরকার।</li><li>রিচার্জ পাঠাতে নম্বরটি মোবাইল অপারেটরের কাছে যায়।</li><li>ড্রতে সবচেয়ে বেশি সংখ্যা মিললে কার্ড নম্বর আর মাঝখান ঢাকা মোবাইল নম্বর অ্যাপে সবাই দেখতে পায়। ড্র চলার সময় লাইভে অংশ নেওয়া মানুষদের নাম, কার্ড নম্বর আর মাঝখান ঢাকা মোবাইল নম্বর দেখানো হতে পারে।</li><li>সাইটটি যে হোস্টিং কোম্পানির সার্ভারে চলে, তথ্য সেখানে জমা থাকে।</li><li><?= $g ? 'গুগল দিয়ে ঢুকলে বা ' : '' ?>ড্রয়ের ভিডিও চালালে গুগল ও ইউটিউবের নিজস্ব নিয়ম প্রযোজ্য।</li></ul>
<p>আপনার তথ্য বিক্রি করা হয় না।</p>
<h2>নিরাপত্তা</h2><p>তথ্য এনক্রিপ্ট করা সংযোগে (HTTPS) যাওয়া-আসা করে। পাসওয়ার্ড এমনভাবে রাখা হয় যাতে দোকানও পড়তে পারে না।</p>
<?= $del ?>
<?php endif ?>
<h2>যোগাযোগ</h2><?php if ($ways): ?><ul><?php foreach ($ways as $k => $v) echo '<li>', h($k), ': <b>', h($v), '</b></li>'; ?></ul><?php else: ?><p>অ্যাপের সাহায্য অংশ থেকে দোকানের সঙ্গে যোগাযোগ করুন।</p><?php endif ?>
<?php if ($own === ''): ?><hr><section lang="en"><h2>Summary in English</h2>
<p><?= h($n) ?> collects the name, phone number, delivery address, order details, coupon and card numbers, recharge number and payment reference (TrxID) that you enter, plus <?= $g ? 'your name, email and account ID from Google if you sign in with Google, ' : '' ?>a random device key and, briefly, your IP address to prevent abuse.<?= setting('fcm') !== '' ? ' The Android app also uses a push token from Google Firebase Cloud Messaging to deliver notifications.' : '' ?> We use this to deliver orders, send recharges, run draws, contact winners and send you updates. We do not access contacts, photos, camera, microphone or location, show no ads, and do not sell your data. Draw winners are shown in the app with the card number and a partly hidden phone number; the live draw may also show the names, card numbers and partly hidden phone numbers of participants and winners.</p>
<p>Data travels over HTTPS and passwords are stored hashed. You can delete your account at any time in the app (Account, Profile, Delete account) or <a href="./?go=delme">on the web</a>. Name, phone, email, address, points and notifications are erased at once. Past order, recharge and draw records are kept for shop accounts without a link to your account; contact us to have those erased too.</p></section><?php endif ?>
</div></body></html>
