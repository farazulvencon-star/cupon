<?php
declare(strict_types=1);
// cupon-data/uploads থেকে শুধু প্যানেলে আপলোড করা ছবি দেখায়
$f = $_GET['f'] ?? '';
if (!is_string($f) || !preg_match('/^[a-f0-9]{20}\.(jpg|png)$/D', $f, $m)) { http_response_code(404); exit; }
$p = dirname(__DIR__) . '/cupon-data/uploads/' . $f;
if (!is_file($p)) { http_response_code(404); exit; }
header('Content-Type: image/' . ($m[1] === 'png' ? 'png' : 'jpeg'));
header('Content-Length: ' . filesize($p));
header('Cache-Control: public, max-age=31536000, immutable'); // প্রতিটি ছবির নাম আলাদা, তাই বদলায় না
header('X-Content-Type-Options: nosniff');
readfile($p);
