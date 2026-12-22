<?php
declare(strict_types=1);
// প্রথম অ্যাডমিন বানানোর পাতা। একজন অ্যাডমিন হয়ে গেলে এটা আর কাজ করে না।
require __DIR__ . '/../inc/core.php';
require __DIR__ . '/../inc/admin.php';
try {
  if ((int)val('SELECT COUNT(*) FROM admins')) go('');
  $err = ''; $key = cfg('setup_key');
  if (strlen($key) < 16) $err = 'config.php ফাইলে setup_key-তে অন্তত ১৬ অক্ষরের গোপন লেখা বসান, তারপর এই পাতা আবার খুলুন।';
  elseif ($_SERVER['REQUEST_METHOD'] === 'POST') try {
    check_csrf(); throttle('setup:' . ip(), 10, 15);
    if (!hash_equals($key, post('key'))) throw new UserError('setup_key মেলেনি।');
    $mail = strtolower(text(post('email'), 120)); if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) throw new UserError('সঠিক ইমেইল দিন।');
    if (strlen(post('pass')) < 10) throw new UserError('পাসওয়ার্ড অন্তত ১০ অক্ষরের দিন।');
    q('INSERT INTO admins (name,email,pass,created_at) VALUES (?,?,?,?)', [text(post('name'), 80, 'নাম লিখুন।'), $mail, password_hash(post('pass'), PASSWORD_DEFAULT), now()]);
    session_regenerate_id(true); $_SESSION = ['admin' => db()->lastInsertId()]; go('?p=settings');
  } catch (UserError $e) { $err = $e->getMessage(); }
  echo page_top('প্রথম অ্যাডমিন'), '<h1>প্রথম অ্যাডমিন বানান</h1>', $err ? '<p class="flash bad">' . h($err) . '</p>' : '', form('setup'),
    input('name', 'নাম', post('name'), 'required'), input('email', 'ইমেইল', post('email'), 'type="email" required'),
    input('pass', 'পাসওয়ার্ড', '', 'type="password" required autocomplete="new-password"', 'অন্তত ১০ অক্ষর'), input('key', 'setup_key', '', 'type="password" required autocomplete="off"', 'config.php-এ যেটা বসিয়েছেন'),
    '<button>অ্যাডমিন বানান</button></form></main></body></html>';
} catch (PDOException $e) { error_log((string)$e); http_response_code(500); echo 'ডাটাবেজে সমস্যা হয়েছে। config.php-এর তথ্য আর schema.sql ইমপোর্ট হয়েছে কি না দেখুন।'; }
