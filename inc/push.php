<?php
declare(strict_types=1);
// অ্যাপ বন্ধ থাকলেও ফোনে নোটিফিকেশন: গুগলের Firebase Cloud Messaging (HTTP v1)।
// notifications টেবিলে যা বসে সেটাই পাঠানো হয়। সবার খবর যায় "all" টপিকে, একজনেরটা তার ফোনের টোকেনে।
// গোপন চাবি থাকে cupon-data/firebase-key.json-এ; ওয়েব থেকে দেখা যায় না, প্যানেলও আর দেখায় না।
function push_file(): string { return data_dir() . '/firebase-key.json'; }
// অ্যাপের জন্য খোলা তথ্য (গোপন না): project, sender, apps[package] = [app, key]
function push_conf(): ?array { $c = json_decode(setting('fcm'), true); return is_array($c) && is_file(push_file()) ? $c : null; }
function push_http(string $url, array $head, string $body): array {
  $h = curl_init($url);
  curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $head, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4]);
  $r = curl_exec($h); return [(int)curl_getinfo($h, CURLINFO_RESPONSE_CODE), json_decode((string)$r, true) ?: []];
}
function push_url(string $u): string { $t = cfg('push_test'); return $t !== '' ? $t . parse_url($u, PHP_URL_PATH) : $u; } // push_test শুধু পরীক্ষার কম্পিউটারে
// গুগলের এক ঘণ্টার পাস; $key দিলে সেই চাবি যাচাই করে, জমা রাখে না
function push_pass(?array $key = null): ?string {
  $f = data_dir() . '/firebase-pass.json';
  if (!$key) { $c = json_decode((string)@file_get_contents($f), true); if (is_array($c) && ($c['until'] ?? 0) > time() + 120) return $c['pass']; $key = json_decode((string)@file_get_contents(push_file()), true); if (!is_array($key)) return null; $keep = true; }
  $b = fn(string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '='); $n = time();
  $m = $b('{"alg":"RS256","typ":"JWT"}') . '.' . $b(json_encode(['iss' => $key['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging', 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $n, 'exp' => $n + 3600]));
  if (!openssl_sign($m, $sig, $key['private_key'], OPENSSL_ALGO_SHA256)) return null;
  [$code, $r] = push_http(push_url('https://oauth2.googleapis.com/token'), ['Content-Type: application/x-www-form-urlencoded'], http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $m . '.' . $b($sig)]));
  if ($code !== 200 || !is_string($r['access_token'] ?? null)) { error_log("Firebase pass $code " . json_encode($r)); return null; }
  if (isset($keep)) { $t = $f . '.' . bin2hex(random_bytes(4)); if (@file_put_contents($t, json_encode(['pass' => $r['access_token'], 'until' => $n + (int)($r['expires_in'] ?? 3600)])) !== false) { @chmod($t, 0600); @rename($t, $f); } }
  return $r['access_token'];
}
// ড্রয়ের ফল অ্যাপে যখন দেখানো হয়, ফোনেও তখনই যায়
function push_wait(): array { return ["pushed=0 AND (link<>'draws' OR created_at<=?)", [date('Y-m-d H:i:s', time() - DRAW_DELAY)]]; }
// কাজ শেষে, পাতা দেখিয়ে দেওয়ার পর পাঠায়, যাতে কাউকে অপেক্ষা করতে না হয়
function push_later(): void {
  if (!push_conf()) return; [$w, $a] = push_wait(); if (!val("SELECT id FROM notifications WHERE $w LIMIT 1", $a)) return;
  ignore_user_abort(true); if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
  if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
  push_run();
}
function push_run(): void {
  $c = push_conf(); $hold = data_dir() . '/firebase-hold'; if (!$c || (int)@filemtime($hold) > time() - 60) return; // গুগলে সমস্যা হলে এক মিনিট থামে
  $pass = push_pass(); if (!$pass) { @touch($hold); return; }
  q('UPDATE notifications SET pushed=1 WHERE pushed=0 AND created_at<?', [date('Y-m-d H:i:s', time() - 6 * 3600)]); // অনেক পুরোনো খবর আর পাঠায় না
  [$w, $a] = push_wait(); $url = push_url('https://fcm.googleapis.com/v1/projects/' . $c['project'] . '/messages:send');
  foreach (rows("SELECT * FROM notifications WHERE $w ORDER BY id LIMIT 40", $a) as $n) {
    if (!q('UPDATE notifications SET pushed=1 WHERE id=? AND pushed=0', [$n['id']])->rowCount()) continue; // অন্য কেউ পাঠাচ্ছে
    $all = !$n['user_id'] && !$n['guest']; $to = $all ? [['topic' => 'all']] : array_map(fn($r) => ['token' => $r['token']], $n['user_id'] ? rows('SELECT token FROM push_tokens WHERE user_id=? ORDER BY seen_at DESC LIMIT 10', [$n['user_id']]) : rows('SELECT token FROM push_tokens WHERE guest=? ORDER BY seen_at DESC LIMIT 10', [$n['guest']]));
    $note = ['title' => $n['title'], 'body' => $n['body']]; if ($n['image'] !== '') $note['image'] = setting('site_url') . 'media.php?f=' . $n['image'];
    foreach ($to as $t) {
      [$code, $r] = push_http($url, ['Authorization: Bearer ' . $pass, 'Content-Type: application/json'], json_encode(['message' => $t + ['notification' => $note, 'data' => ['nid' => (string)$n['id'], 'link' => (string)$n['link']], 'android' => ['priority' => 'HIGH', 'ttl' => '86400s', 'notification' => ['channel_id' => 'main', 'tag' => 'n' . $n['id']]]]], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
      if ($code === 200) continue;
      error_log("Firebase send $code " . json_encode($r)); $err = ''; foreach ($r['error']['details'] ?? [] as $d) $err = $d['errorCode'] ?? $err;
      if (isset($t['token']) && ($code === 404 || $err === 'UNREGISTERED' || $err === 'SENDER_ID_MISMATCH')) { q('DELETE FROM push_tokens WHERE hash=?', [hash('sha256', $t['token'])]); continue; } // অ্যাপ মুছে ফেলেছে
      if ($code === 0 || $code === 401 || $code === 429 || $code >= 500) { q('UPDATE notifications SET pushed=0 WHERE id=?', [$n['id']]); if ($code === 401) @unlink(data_dir() . '/firebase-pass.json'); @touch($hold); return; } // পরে আবার চেষ্টা; একই tag, তাই ফোনে দুবার দেখায় না
    }
  }
}
// প্যানেল থেকে দুটো ফাইল বসানো
function push_setup(string $gs, string $sa, string $site): void {
  $g = json_decode($gs, true); $k = json_decode($sa, true);
  if (($g['type'] ?? '') === 'service_account' && isset($k['project_info'])) [$g, $k] = [$k, $g]; // উল্টো দিলে নিজেই ঠিক করে নেয়
  if (!isset($g['project_info']['project_id'], $g['project_info']['project_number'], $g['client'])) throw new UserError('প্রথম ফাইলটা google-services.json না। Firebase-এর Project settings, General পাতা থেকে নামান।');
  if (($k['type'] ?? '') !== 'service_account' || !is_string($k['client_email'] ?? null) || !is_string($k['private_key'] ?? null) || !@openssl_pkey_get_private($k['private_key'])) throw new UserError('দ্বিতীয় ফাইলটা ঠিক চাবির ফাইল না। Project settings, Service accounts, Generate new private key থেকে নামান।');
  $p = (string)$g['project_info']['project_id']; if (($k['project_id'] ?? '') !== $p || !preg_match('/^[a-z0-9-]{4,40}$/D', $p)) throw new UserError('দুটো ফাইল আলাদা প্রজেক্টের। একই Firebase প্রজেক্ট থেকে নামান।');
  $apps = []; foreach ($g['client'] as $c) { $pk = $c['client_info']['android_client_info']['package_name'] ?? ''; if (is_string($pk) && str_starts_with($pk, 'com.vencon.lucky') && isset($c['client_info']['mobilesdk_app_id'], $c['api_key'][0]['current_key'])) $apps[$pk] = ['app' => $c['client_info']['mobilesdk_app_id'], 'key' => $c['api_key'][0]['current_key']]; }
  if (!$apps) throw new UserError('google-services.json-এ Lucky অ্যাপ নেই। Firebase-এ Android অ্যাপ যোগ করার সময় package name দিন com.vencon.lucky.test, আর আসল অ্যাপের জন্য com.vencon.lucky।');
  if (!push_pass($k)) throw new UserError('গুগল এই চাবি নেয়নি। নতুন চাবি নামিয়ে আবার দিন, বা একটু পরে চেষ্টা করুন।');
  $f = push_file(); $t = $f . '.' . bin2hex(random_bytes(4)); $u = umask(0077); $ok = @file_put_contents($t, json_encode(array_intersect_key($k, array_flip(['type', 'project_id', 'client_email', 'private_key'])))); umask($u);
  if (!$ok || !@rename($t, $f)) { @unlink($t); throw new UserError('ফাইল রাখা যায়নি। cupon-data ফোল্ডারের অনুমতি দেখুন।'); }
  @unlink(data_dir() . '/firebase-pass.json'); @unlink(data_dir() . '/firebase-hold');
  foreach (['fcm' => json_encode(['project' => $p, 'sender' => (string)$g['project_info']['project_number'], 'apps' => $apps]), 'site_url' => $site] as $a => $b) q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$a, $b]);
  settings(true); q('UPDATE notifications SET pushed=1 WHERE pushed=0'); // আগের খবর একসঙ্গে গিয়ে বিরক্ত করে না
}
