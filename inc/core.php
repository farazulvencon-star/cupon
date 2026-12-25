<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Dhaka');
mb_internal_encoding('UTF-8');
class UserError extends Exception {}
const DRAW_DELAY = 100; // ড্রয়ের খবর এত সেকেন্ড পুরোনো হলে তবেই অ্যাপে যায়
const DRAW_HOLD = 3600; // মঞ্চে দেখানো শেষ হলেই ফল অ্যাপে যায়; মাঝপথে বন্ধ হলে এত সেকেন্ড পর নিজে যায়

// config.php ও আপলোড করা ছবি থাকে public_html-এর পাশে "cupon-data" ফোল্ডারে।
// কারণ Hostinger-এর Git আপডেট public_html থেকে রিপোজিটরির বাইরের সব ফাইল মুছে দেয়।
function data_dir(): string { return dirname(__DIR__, 2) . '/cupon-data'; }
function upload_dir(): string { $d = data_dir() . '/uploads'; if (!is_dir($d)) @mkdir($d, 0755, true); return $d; }
function cfg(string $k): string {
  static $c;
  if ($c === null) {
    $f = data_dir() . '/config.php';
    if (!is_file($f)) { http_response_code(503); header('Content-Type: text/plain; charset=utf-8'); exit('config.php পাওয়া যায়নি। public_html-এর পাশে (ভেতরে নয়) cupon-data ফোল্ডার বানিয়ে তাতে config.php রাখুন।'); }
    $c = require $f;
  }
  return (string)($c[$k] ?? '');
}
function db(): PDO {
  static $p;
  if (!$p) $p = new PDO('mysql:host=' . cfg('db_host') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4', cfg('db_user'), cfg('db_pass'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function val(string $sql, array $a = []) { $v = q($sql, $a)->fetchColumn(); return $v === false ? null : $v; }
function tx(callable $f) {
  if (db()->inTransaction()) return $f(); // ভেতরের কাজ বাইরেরটার সঙ্গেই সফল বা বাতিল হয়
  for ($i = 1; ; $i++) {
    db()->beginTransaction();
    try { $r = $f(); db()->commit(); return $r; }
    catch (Throwable $e) {
      if (db()->inTransaction()) db()->rollBack();
      // একসঙ্গে অনেকে চাপলে MySQL কখনো একজনকে থামিয়ে দেয় (1213); সব বাতিল হয়ে গেছে, তাই নিরাপদে আবার চেষ্টা
      if ($i > 4 || !($e instanceof PDOException) || ($e->errorInfo[1] ?? 0) != 1213) throw $e;
      usleep(random_int(10, 60) * 1000 * $i);
    }
  }
}
function dup(PDOException $e): bool { return ($e->errorInfo[1] ?? 0) == 1062; }
function now(int $addDays = 0): string { return date('Y-m-d H:i:s', $addDays ? strtotime("+$addDays days") : time()); }

function settings(bool $fresh = false): array {
  static $s;
  if ($s === null || $fresh) $s = array_column(rows('SELECT k,v FROM settings'), 'v', 'k');
  return $s;
}
function setting(string $k): string { return settings()[$k] ?? ''; }

const BN = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function bn($s): string { return strtr((string)$s, BN); }
function en($s): string { return strtr(is_scalar($s) ? (string)$s : '', array_flip(BN)); }
function digits($s): string { return preg_replace('/[^0-9]/', '', en($s)); }
function g4(string $s): string { return trim(chunk_split($s, 4, ' ')); }
function tk($n): string { return '৳ ' . bn(number_format((int)$n)); }
function text($v, int $max, string $err = ''): string {
  $v = trim(is_scalar($v) ? (string)$v : '');
  if ($v === '' && $err) throw new UserError($err);
  if (mb_strlen($v) > $max) throw new UserError('লেখা বেশি বড়, সর্বোচ্চ ' . bn($max) . ' অক্ষর।');
  return $v;
}
function phone($v): string {
  $p = digits($v);
  if (strlen($p) === 13 && str_starts_with($p, '880')) $p = substr($p, 2);
  if (!preg_match('/^01[3-9]\d{8}$/', $p)) throw new UserError('১১ সংখ্যার সঠিক মোবাইল নম্বর লিখুন।');
  return $p;
}
// $min মিনিটে $max বারের বেশি চেষ্টা আটকায়
function throttle_check(string $key, int $max, int $min): void {
  if ((int)val('SELECT COUNT(*) FROM attempts WHERE k=? AND created_at>?', [$key, date('Y-m-d H:i:s', time() - $min * 60)]) >= $max)
    throw new UserError('অনেকবার চেষ্টা হয়েছে। ' . bn($min) . ' মিনিট পর আবার চেষ্টা করুন।');
}
function throttle_hit(string $key): void {
  q('INSERT INTO attempts (k,created_at) VALUES (?,?)', [$key, now()]);
  if (random_int(1, 100) === 1) q('DELETE FROM attempts WHERE created_at<?', [date('Y-m-d H:i:s', time() - 86400)]);
}
function throttle(string $key, int $max, int $min): void { throttle_check($key, $max, $min); throttle_hit($key); }
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '?'; }
// প্যানেলে বা অর্ডারে কিছু বদলালে নতুন চিহ্ন বসে; খোলা অ্যাপগুলো এটা দেখে নিজে নিজে নতুন তথ্য আনে
function bump(): void { q("INSERT INTO settings (k,v) VALUES ('rev',?) ON DUPLICATE KEY UPDATE v=VALUES(v)", [bin2hex(random_bytes(5))]); }
// $user ও $guest দুটোই ফাঁকা থাকলে সবার জন্য। $guest = অ্যাকাউন্ট ছাড়া ফোনের গোপন চাবির হ্যাশ।
function notify(?int $user, string $title, string $body, string $link = '', ?string $guest = null): void {
  q('INSERT INTO notifications (user_id,guest,title,body,link,created_at) VALUES (?,?,?,?,?,?)', [$user, $user ? null : $guest, $title, $body, $link, now()]);
}
const POINT_KIND = ['buy'=>'কেনাকাটা','ref'=>'কোড দিয়ে কেনা','refc'=>'কোড দিয়ে কুপন','coupon'=>'কুপন নেওয়া','rech'=>'রিচার্জ','admin'=>'দোকান থেকে'];
const RECHARGE_STATUS = ['pending'=>'অপেক্ষমাণ','done'=>'রিচার্জ হয়েছে','rejected'=>'বাতিল'];
const OPERATORS = ['gp'=>'গ্রামীণফোন','robi'=>'রবি','airtel'=>'এয়ারটেল','bl'=>'বাংলালিংক','tt'=>'টেলিটক'];
const ORDER_STATUS = ['pending'=>'অপেক্ষমাণ','confirmed'=>'নিশ্চিত','shipped'=>'পাঠানো হয়েছে','delivered'=>'ডেলিভারি হয়েছে','cancelled'=>'বাতিল'];
const SELLER_STATUS = ['pending'=>'অনুমোদন বাকি','approved'=>'অনুমোদিত','rejected'=>'বাতিল'];
