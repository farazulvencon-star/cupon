<?php
declare(strict_types=1);
// গুগল দিয়ে লগইন: অ্যাপ থেকে আসা আইডি টোকেন সত্যিই গুগলের কি না, আর এই দোকানের জন্যই কি না যাচাই করে।
const GOOGLE_CERTS = 'https://www.googleapis.com/oauth2/v1/certs';
const GOOGLE_ID = '/^[0-9]+-[a-z0-9]+\.apps\.googleusercontent\.com$/D';
// গুগলের পাবলিক চাবি; cupon-data-তে রাখা থাকে, মেয়াদ শেষ হলে বা অচেনা চাবি এলে নতুন করে আনে
function google_key(string $kid): ?string {
  $f = data_dir() . '/google-certs.json'; $c = json_decode((string)@file_get_contents($f), true) ?: []; $old = $c['keys'] ?? []; $now = time();
  if (isset($old[$kid]) && ($c['until'] ?? 0) > $now) return $old[$kid];
  if (!isset($old[$kid]) && ($c['until'] ?? 0) > $now && ($c['at'] ?? 0) > $now - 60) return null; // ভুয়া টোকেন দিয়ে বারবার গুগলকে ডাকানো যায় না
  $age = 3600; $h = curl_init(GOOGLE_CERTS);
  curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_HEADERFUNCTION => function ($h, $l) use (&$age) { if (preg_match('/^cache-control:.*max-age=(\d+)/i', $l, $m)) $age = min(86400, max(300, (int)$m[1])); return strlen($l); }]);
  $b = curl_exec($h); $ok = curl_getinfo($h, CURLINFO_RESPONSE_CODE) === 200; $k = $ok ? json_decode((string)$b, true) : null;
  if (!is_array($k) || !$k) { error_log('Google certs: ' . curl_error($h)); throw new UserError('গুগলের সঙ্গে যোগাযোগ করা যাচ্ছে না। একটু পরে আবার চেষ্টা করুন, বা মোবাইল নম্বর দিয়ে ঢুকুন।'); }
  @file_put_contents($f, json_encode(['at' => $now, 'until' => $now + $age, 'keys' => $k]), LOCK_EX);
  return isset($k[$kid]) ? (string)$k[$kid] : null;
}
// ঠিক থাকলে গুগলের তথ্য (sub, email, name), নইলে ভুল দেখায়
function google_check(string $jwt, string $guestKey): array {
  $id = setting('google_id'); if ($id === '') throw new UserError('গুগল দিয়ে লগইন এখন বন্ধ আছে।');
  $bad = new UserError('গুগল লগইন যাচাই করা যায়নি। আবার চেষ্টা করুন।');
  $p = explode('.', $jwt); if (strlen($jwt) > 8000 || count($p) !== 3) throw $bad;
  $d = fn(string $s): string => (string)base64_decode(strtr($s, '-_', '+/'), true);
  $h = json_decode($d($p[0]), true); $c = json_decode($d($p[1]), true);
  if (!is_array($h) || !is_array($c) || ($h['alg'] ?? '') !== 'RS256' || !is_string($h['kid'] ?? null)) throw $bad;
  $key = google_key($h['kid']); if ($key === null || openssl_verify($p[0] . '.' . $p[1], $d($p[2]), $key, OPENSSL_ALGO_SHA256) !== 1) throw $bad;
  if (($c['aud'] ?? null) !== $id || !in_array($c['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) throw $bad;
  if ((int)($c['exp'] ?? 0) < time() - 30) throw new UserError('সময় পার হয়ে গেছে। আবার গুগল বাটনে চাপুন।');
  if (!is_string($c['nonce'] ?? null) || !hash_equals(hash('sha256', 'google:' . $guestKey), $c['nonce'])) throw $bad; // অন্য ফোনের টোকেন এখানে চলে না
  $sub = $c['sub'] ?? ''; if (!is_string($sub) || !preg_match('/^[0-9]{5,40}$/D', $sub)) throw $bad;
  return ['sub' => $sub, 'email' => mb_substr((string)($c['email'] ?? ''), 0, 190), 'name' => mb_substr(trim((string)($c['name'] ?? '')), 0, 80)];
}
