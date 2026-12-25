<?php
declare(strict_types=1);
require __DIR__ . '/../inc/core.php';
require __DIR__ . '/../inc/shop.php';
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/upgrade.php';
require __DIR__ . '/../inc/push.php';

try {
  upgrade_db();
  if (!(int)val('SELECT COUNT(*) FROM admins')) go('setup.php');
  $me = me(); $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

  if (!$me) {
    $err = '';
    if ($isPost) try {
      check_csrf(); $mail = strtolower(text(post('email'), 120));
      throttle('admin:' . $mail, 8, 15); throttle('adminip:' . ip(), 30, 15);
      $a = row('SELECT * FROM admins WHERE email=?', [$mail]);
      if (!$a || !password_verify(post('pass'), $a['pass'])) throw new UserError('ইমেইল বা পাসওয়ার্ড ঠিক নেই।');
      session_regenerate_id(true); $_SESSION = ['admin' => $a['id']]; q('DELETE FROM attempts WHERE k=?', ['admin:' . $mail]); go('?p=home');
    } catch (UserError $e) { $err = $e->getMessage(); }
    echo page_top('লগইন'), '<h1>', h(setting('shop_name')), ' অ্যাডমিন</h1>', $err ? '<p class="flash bad">' . h($err) . '</p>' : '', form('login'),
      input('email', 'ইমেইল', post('email'), 'type="email" required autocomplete="username"'), input('pass', 'পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'),
      '<button>লগইন</button></form></main></body></html>';
    exit;
  }

  $p = get('p') ?: 'home'; if (!isset(MENU[$p])) $p = 'home';
  $do = $isPost ? post('do') : '';
  if ($isPost) {
    check_csrf();
    if ($do !== 'logout') register_shutdown_function(function () { try { if (db()->inTransaction()) db()->rollBack(); bump(); push_later(); } catch (Throwable $e) { error_log((string)$e); } }); // কাজ শেষ হওয়ার পর খোলা অ্যাপগুলোকে জানায়
    if ($do === 'logout') { $_SESSION = []; session_destroy(); go(''); }
  }
  // পাতার নিজের ভ্যারিয়েবল যেন এখানকার কিছু বদলাতে না পারে, তাই আলাদা ফাংশনে চলে
  $file = __DIR__ . '/../inc/pages/' . $p . '.php';
  $show = function (string $file, string $do, array $old, bool $isPost, array $me): ?string { require $file; return $title ?? null; };
  ob_start();
  try { $title = $show($file, $do, [], $isPost, $me); }
  catch (UserError $e) { // ভুল হলে ফর্মের লেখা রেখে একই পাতা আবার দেখায়
    ob_end_clean(); if (!$isPost) throw $e;
    flash($e->getMessage(), true);
    ob_start(); $title = $show($file, '', array_filter($_POST, 'is_string'), false, $me);
  }
  $body = ob_get_clean();
  echo page_top($title ?? MENU[$p], $p), flash_html(), $body, '</main></body></html>';
} catch (UserError $e) { http_response_code(400); echo page_top('ভুল হয়েছে'), '<p class="flash bad">', h($e->getMessage()), '</p><a href="./">ফিরে যান</a></main></body></html>'; }
catch (PDOException $e) { error_log((string)$e); http_response_code(500); echo 'ডাটাবেজে সমস্যা হয়েছে। config.php-এর তথ্য আর schema.sql ইমপোর্ট হয়েছে কি না দেখুন।'; }
