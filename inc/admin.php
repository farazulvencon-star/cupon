<?php
declare(strict_types=1);
// প্যানেলের সেশন, নিরাপত্তা ও সাধারণ HTML অংশ
session_name('shopadmin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict',
  'secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
session_start();
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function check_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) throw new UserError('পাতাটা পুরোনো হয়ে গেছে। আবার চেষ্টা করুন।'); }
// পাসওয়ার্ড বদলালে অন্য কম্পিউটারে খোলা থাকা লগইন আর চলে না
function pass_mark(string $hash): string { return substr(hash('sha256', $hash), 0, 24); }
function me(): ?array {
  if (!isset($_SESSION['admin']) || !($a = row('SELECT id,name,email,pass FROM admins WHERE id=?', [$_SESSION['admin']]))) return null;
  if (!hash_equals($_SESSION['mark'] ??= pass_mark($a['pass']), pass_mark($a['pass']))) { $_SESSION = []; return null; }
  unset($a['pass']); return $a;
}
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

const MENU = ['home'=>'ড্যাশবোর্ড','orders'=>'অর্ডার','products'=>'প্রোডাক্ট','categories'=>'ক্যাটাগরি','sellers'=>'সেলার','recharge'=>'রিচার্জ','offers'=>'রিচার্জ অফার','coupons'=>'কুপন শিট','cards'=>'কুপনের হিসাব','draws'=>'লাকি ড্র','lives'=>'লাইভ ভিডিও','points'=>'পয়েন্ট','settings'=>'অ্যাপ কন্ট্রোল','banners'=>'ব্যানার','tutorials'=>'টিউটোরিয়াল','notify'=>'নোটিফিকেশন','users'=>'ইউজার','admins'=>'অ্যাডমিন'];
const GROUPS = ['' => ['home'], 'বিক্রি' => ['orders','products','categories','sellers'], 'রিচার্জ' => ['recharge','offers'], 'কুপন ও ড্র' => ['coupons','cards','draws','lives','points'], 'অ্যাপ' => ['settings','banners','tutorials','notify'], 'মানুষ' => ['users','admins']];
const ICON = ['home'=>'M3 11l9-8 9 8M5 10v10h14V10','orders'=>'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6','products'=>'M5 8h14l1 13H4zM8.5 8a3.5 3.5 0 017 0','categories'=>'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z','sellers'=>'M4 10v10h16V10M3 9l2-5h14l2 5H3zM10 20v-5h4v5',
  'coupons'=>'M3 7h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4zM14 7v10','cards'=>'M4 20V10M10 20V4M16 20v-8M21 20H3','draws'=>'M12 3a9 9 0 100 18 9 9 0 000-18M12 8a4 4 0 100 8 4 4 0 000-8','recharge'=>'M7 2h10v20H7zM12.500 7l-2.500 5h4l-2.500 5','offers'=>'M3 12V4h8l10 10-8 8zM7.500 8v.1','lives'=>'M3 5h18v14H3zM10 9l5 3-5 3z','points'=>'M12 3l2.7 5.6 6.1.8-4.500 4.200 1.100 6.100L12 16.800 6.600 19.700l1.100-6.100L3.200 9.400l6.100-.8z','settings'=>'M7 2h10v20H7zM11 18h2','banners'=>'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 5','tutorials'=>'M12 3a9 9 0 100 18 9 9 0 000-18M10 8.500l5.500 3.500-5.500 3.500z','notify'=>'M6 16V10.5a6 6 0 0112 0V16l2 2.5H4zM10 21.5h4','users'=>'M12 4a4 4 0 100 8 4 4 0 000-8M4 21c0-4.5 3.5-7 8-7s8 2.5 8 7','admins'=>'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4'];
function icon(string $k): string { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . ICON[$k] . '"/></svg>'; }

// ভাগ করা ট্যাব: [মান => [নাম, সংখ্যা]]
function tabs(array $opts, string $cur, string $key, array $keep): string {
  $s = '<div class="tabs">'; foreach ($opts as $k => $o) $s .= '<a href="?' . h(http_build_query($keep + ($k === '' ? [] : [$key => $k]))) . '"' . ((string)$k === $cur ? ' class="on" aria-current="true"' : '') . '>' . h($o[0]) . (isset($o[1]) ? '<em>' . bn(number_format((int)$o[1])) . '</em>' : '') . '</a>';
  return $s . '</div>';
}
// তালিকা: বড় পর্দায় টেবিল, ফোনে কার্ড। $rows-এর ঘরগুলো HTML, তাই আগেই h() করা থাকতে হবে।
function table(array $heads, array $rows, string $empty): string {
  if (!$rows) return none($empty);
  $s = '<div class="tw"><table class="tb"><thead><tr>'; foreach ($heads as $x) $s .= '<th>' . $x . '</th>'; $s .= '</tr></thead><tbody>';
  foreach ($rows as $r) { $s .= '<tr>'; foreach (array_values($r) as $i => $c) $s .= '<td data-l="' . h($heads[$i]) . '"' . ($c === '' ? ' class="nil"' : '') . '><div>' . $c . '</div></td>'; $s .= '</tr>'; }
  return $s . '</tbody></table></div>';
}
function xlsx_out(string $file, string $title, array $heads, iterable $rows): never {
  require_once __DIR__ . '/xlsx.php'; @ini_set('memory_limit', '512M'); $x = xlsx_build($title, $heads, $rows); while (ob_get_level()) ob_end_clean();
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment; filename="' . $file . '-' . date('Y-m-d') . '.xlsx"'); header('Content-Length: ' . strlen($x)); echo $x; exit;
}
function user_tag(array $u): string { return $u['phone'] ?? ($u['email'] ?: $u['name']); }
// ব্যানার বা পপ আপে চাপলে অ্যাপের কোথায় যাবে
function link_options(): array {
  $l = ['' => 'কোথাও না', 'coupon' => 'কুপন পাতা', 'draws' => 'লাকি ড্র', 'sellers' => 'সেলার রেজিস্ট্রেশন', 'recharge' => 'মোবাইল রিচার্জ', 'tutorials' => 'টিউটোরিয়াল', 'fb' => 'ফেসবুক পেজ']; foreach (rows('SELECT id,name FROM categories ORDER BY sort,id') as $x) $l['cat:' . $x['id']] = 'ক্যাটাগরি: ' . $x['name']; foreach (rows('SELECT id,name FROM products ORDER BY sort,id LIMIT 300') as $x) $l['pro:' . $x['id']] = 'প্রোডাক্ট: ' . $x['name'];
  return $l;
}
function phone_link(string $p): string { return $p === '' ? '' : '<a class="ph" href="tel:' . h($p) . '">' . h($p) . '</a>'; }
// তারিখের সীমা: [শর্ত, মান]
function between(string $col, string $from, string $to): array {
  $w = ''; $a = []; $ok = fn($d) => preg_match('/^\d{4}-\d\d-\d\d$/D', $d);
  if ($ok($from)) { $w .= " AND $col>=?"; $a[] = "$from 00:00:00"; } if ($ok($to)) { $w .= " AND $col<=?"; $a[] = "$to 23:59:59"; } return [$w, $a];
}
// দ্রুত সময় বাছাই: [নাম, থেকে, পর্যন্ত]
function periods(): array {
  $d = fn($s) => date('Y-m-d', strtotime($s)); $t = date('Y-m-d');
  return ['today' => ['আজ', $t, $t], 'yday' => ['গতকাল', $d('-1 day'), $d('-1 day')], 'week' => ['৭ দিন', $d('-6 days'), $t], 'days30' => ['৩০ দিন', $d('-29 days'), $t], 'month' => ['এই মাস', date('Y-m-01'), $t], 'lmonth' => ['গত মাস', $d('first day of last month'), $d('last day of last month')], 'all' => ['সব সময়', '', '']];
}
// অর্ডারের পরের ধাপ
const NEXT = ['pending' => ['confirmed', 'নিশ্চিত করুন'], 'confirmed' => ['shipped', 'পাঠানো হয়েছে'], 'shipped' => ['delivered', 'ডেলিভারি হয়েছে']];
// ড্র নম্বর রঙিন বলে
function balls(string $no): string { $s = '<span class="balls" aria-label="' . h($no) . '">'; foreach (str_split($no) as $c) $s .= '<i class="d' . $c . '">' . $c . '</i>'; return $s . '</span>'; }
// প্যানেল থেকে লোগো না দিলে অ্যাপের নিজের লোগো
function logo_src(): string { return setting('logo') !== '' ? '../media.php?f=' . setting('logo') : '../assets/brand/icon.png'; }
function logo_html(): string { return '<img class="logo" src="' . h(logo_src()) . '" alt="">'; }
function page_top(string $title, string $on = ''): string {
  $s = '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . h($title) . '</title><meta name="theme-color" content="#0274B3">' . '<link rel="icon" href="' . h(logo_src()) . '">' . '<link rel="stylesheet" href="../assets/admin.css"><link rel="stylesheet" href="../assets/app/banner.css"><script src="../assets/app/art.js" defer></script><script src="../assets/admin.js" defer></script></head><body' . ($on !== '' && ($_COOKIE['navoff'] ?? '') === '1' ? ' class="navoff"' : '') . '>';
  if ($on === '') return $s . '<main class="solo">' . logo_html();
  $wait = ['orders' => (int)val("SELECT COUNT(*) FROM orders WHERE status='pending'"), 'sellers' => (int)val("SELECT COUNT(*) FROM sellers WHERE status='pending'"), 'recharge' => (int)val("SELECT COUNT(*) FROM recharges WHERE status='pending'")];
  $s .= '<header class="bar"><button class="burger" type="button" aria-label="মেনু দেখান বা লুকান" aria-controls="side"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2.2"/><circle cx="12" cy="12" r="2.2"/><circle cx="12" cy="19" r="2.2"/></svg></button><b>' . h($title) . '</b><a href="../" target="_blank">অ্যাপ দেখুন</a></header><nav class="side" id="side"><div class="brand">' . logo_html() . '<b>' . h(setting('shop_name')) . '</b></div>';
  foreach (GROUPS as $g => $ks) {
    if ($g !== '') $s .= '<p>' . $g . '</p>';
    foreach ($ks as $k) $s .= '<a href="?p=' . $k . '"' . ($k === $on ? ' class="on" aria-current="page"' : '') . '>' . icon($k) . '<span>' . MENU[$k] . '</span>' . (!empty($wait[$k]) ? '<em>' . bn($wait[$k]) . '</em>' : '') . '</a>';
  }
  return $s . form('logout') . '<button class="out">লগআউট</button></form></nav><main><h1>' . h($title) . '</h1>';
}
function flash_html(): string { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f ? '<p class="flash' . ($f[1] ? ' bad' : '') . '" role="status">' . h($f[0]) . '</p>' : ''; }
