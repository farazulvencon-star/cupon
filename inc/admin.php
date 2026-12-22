<?php
declare(strict_types=1);
// প্যানেলের সেশন, নিরাপত্তা ও সাধারণ HTML অংশ
session_name('shopadmin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
  'secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
session_start();
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function check_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) throw new UserError('পাতাটা পুরোনো হয়ে গেছে। আবার চেষ্টা করুন।'); }
function me(): ?array { return isset($_SESSION['admin']) ? row('SELECT id,name,email FROM admins WHERE id=?', [$_SESSION['admin']]) : null; }
function me_mail(): string { return me()['email'] ?? ''; }
function flash(string $m, bool $bad = false): void { $_SESSION['flash'] = [$m, $bad]; }
function go(string $to): never { header('Location: ./' . $to); exit; }
function logit(string $a): void { q('INSERT INTO audit (admin,action,created_at) VALUES (?,?,?)', [me()['email'] ?? '?', mb_substr($a, 0, 250), now()]); }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_scalar($v) ? (string)$v : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_scalar($v) ? (string)$v : ''; }
function money(string $k, string $err): int { $d = digits(post($k)); if ($d === '' || strlen($d) > 8) throw new UserError($err); return (int)$d; }
function when(?string $t, bool $time = true): string { return $t ? bn(date($time ? 'd/m/Y, h:i' : 'd/m/Y', strtotime($t))) . ($time ? (date('A', strtotime($t)) === 'AM' ? ' এএম' : ' পিএম') : '') : ''; }

function form(string $do, array $hidden = [], string $attr = ''): string {
  $s = '<form method="post" ' . $attr . '><input type="hidden" name="csrf" value="' . csrf() . '"><input type="hidden" name="do" value="' . h($do) . '">';
  foreach ($hidden as $k => $v) $s .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
  return $s;
}
function btn(string $do, array $hidden, string $label, string $class = 'ghost', string $confirm = ''): string {
  return form($do, $hidden, 'class="inline"' . ($confirm ? ' data-confirm="' . h($confirm) . '"' : '')) . '<button class="' . $class . '">' . h($label) . '</button></form>';
}
function input(string $name, string $label, $value = '', string $extra = '', string $hint = ''): string {
  return '<label class="f"><span>' . h($label) . '</span><input name="' . $name . '" value="' . h($value) . '" ' . $extra . '>' . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</label>';
}
function area(string $name, string $label, $value = '', string $hint = ''): string {
  return '<label class="f"><span>' . h($label) . '</span><textarea name="' . $name . '" rows="3">' . h($value) . '</textarea>' . ($hint ? '<small>' . h($hint) . '</small>' : '') . '</label>';
}
function select(string $name, string $label, array $opts, $cur = ''): string {
  $s = '<label class="f"><span>' . h($label) . '</span><select name="' . $name . '">';
  foreach ($opts as $k => $v) $s .= '<option value="' . h($k) . '"' . ((string)$k === (string)$cur ? ' selected' : '') . '>' . h($v) . '</option>';
  return $s . '</select></label>';
}
function check(string $name, string $label, bool $on): string { return '<label class="chk"><input type="checkbox" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '><span>' . h($label) . '</span></label>'; }
function tag(string $t, string $c = ''): string { return '<span class="tag ' . $c . '">' . h($t) . '</span>'; }
function none(string $t): string { return '<p class="none">' . h($t) . '</p>'; }
// সারি-প্রতি পাতা: [LIMIT অংশ, পাতা বদলের HTML]
function pager(int $total, array $keep, int $per = 50): array {
  $n = max(1, (int)digits(get('n')) ?: 1); $last = max(1, (int)ceil($total / $per)); $n = min($n, $last);
  $l = fn($i, $t) => '<a class="ghost" href="?' . h(http_build_query($keep + ['n' => $i])) . '">' . $t . '</a>';
  $html = $last > 1 ? '<div class="pager">' . ($n > 1 ? $l($n - 1, 'আগের পাতা') : '<i></i>') . '<span>' . bn($n) . ' / ' . bn($last) . '</span>' . ($n < $last ? $l($n + 1, 'পরের পাতা') : '<i></i>') . '</div>' : '';
  return [' LIMIT ' . $per . ' OFFSET ' . ($n - 1) * $per, $html];
}
// আপলোড করা ছবি নতুন করে এঁকে সেভ করে, যাতে ছবির ভেতরে অন্য কিছু না ঢোকে
function upload(string $field, int $maxw, bool $png = false): string {
  $f = $_FILES[$field] ?? null;
  if (!$f || !is_string($f['tmp_name']) || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 6 * 1024 * 1024) throw new UserError('ছবি আপলোড হয়নি। ৬ মেগাবাইটের ছোট ছবি দিন।');
  $i = @getimagesize($f['tmp_name']);
  if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new UserError('JPG, PNG বা WEBP ছবি দিন।');
  if ($i[0] * $i[1] > 40000000) throw new UserError('ছবির মাপ বেশি বড়। ছোট করে দিন।');
  $src = @imagecreatefromstring(file_get_contents($f['tmp_name'])); if (!$src) throw new UserError('ছবিটা খোলা যায়নি।');
  $w = min($maxw, $i[0]); $hh = max(1, (int)round($i[1] * $w / $i[0]));
  $im = imagecreatetruecolor($w, $hh);
  if ($png) { imagealphablending($im, false); imagesavealpha($im, true); } // লোগোর স্বচ্ছ অংশ ঠিক রাখে
  else imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
  imagecopyresampled($im, $src, 0, 0, 0, 0, $w, $hh, $i[0], $i[1]);
  $name = bin2hex(random_bytes(10)) . ($png ? '.png' : '.jpg'); $to = upload_dir() . '/' . $name;
  if (!($png ? @imagepng($im, $to) : @imagejpeg($im, $to, 84))) throw new UserError('ছবি সেভ হয়নি। cupon-data ফোল্ডারের অনুমতি দেখুন।');
  return $name;
}
function drop_image(string $n): void { if (preg_match('/^[a-f0-9]{20}\.(jpg|png)$/', $n)) @unlink(upload_dir() . '/' . $n); }

const MENU = ['home'=>'ড্যাশবোর্ড','orders'=>'অর্ডার','products'=>'প্রোডাক্ট','categories'=>'ক্যাটাগরি','banners'=>'ব্যানার','sellers'=>'সেলার','coupons'=>'কুপন শিট','cards'=>'কার্ড নম্বর','draws'=>'লাকি ড্র','users'=>'ইউজার','notify'=>'নোটিফিকেশন','settings'=>'অ্যাপ সেটিংস','admins'=>'অ্যাডমিন'];
function logo_html(): string { return setting('logo') !== '' ? '<img class="logo" src="../media.php?f=' . h(setting('logo')) . '" alt="">' : ''; }
function page_top(string $title, string $on = ''): string {
  $s = '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . h($title) . '</title><meta name="theme-color" content="#0274B3">' . (setting('logo') !== '' ? '<link rel="icon" href="../media.php?f=' . h(setting('logo')) . '">' : '') . '<link rel="stylesheet" href="../assets/admin.css"><script src="../assets/admin.js" defer></script></head><body>';
  if ($on === '') return $s . '<main class="solo">' . logo_html();
  $wait = ['orders' => (int)val("SELECT COUNT(*) FROM orders WHERE status='pending'"), 'sellers' => (int)val("SELECT COUNT(*) FROM sellers WHERE status='pending'")];
  $s .= '<header class="bar"><button class="burger" type="button" aria-label="মেনু" aria-expanded="false">☰</button>' . logo_html() . '<b>' . h(setting('shop_name')) . '</b></header><nav class="side">' . logo_html() . '<b class="brand">' . h(setting('shop_name')) . '</b>';
  foreach (MENU as $k => $v) $s .= '<a href="?p=' . $k . '"' . ($k === $on ? ' class="on" aria-current="page"' : '') . '>' . $v . (!empty($wait[$k]) ? '<em>' . bn($wait[$k]) . '</em>' : '') . '</a>';
  return $s . form('logout') . '<button class="out">লগআউট</button></form></nav><main><h1>' . h($title) . '</h1>';
}
function flash_html(): string { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f ? '<p class="flash' . ($f[1] ? ' bad' : '') . '" role="status">' . h($f[0]) . '</p>' : ''; }
