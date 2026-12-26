<?php
declare(strict_types=1);
// ড্র মঞ্চ: প্রজেক্টর বা টিভিতে দেখানোর পাতা। ফল সার্ভারে ঠিক হয়, এই পাতা সেটা অ্যানিমেশনে দেখায়।
require __DIR__ . '/../inc/core.php';
require __DIR__ . '/../inc/shop.php';
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/upgrade.php';
require __DIR__ . '/../inc/push.php';

// দর্শকের সামনে দেখানো হয়, তাই মোবাইল নম্বরের মাঝখান ঢাকা থাকে
function hide_phone(string $p): string { return substr($p, 0, 3) . '*****' . substr($p, -3); }
function stage_result(int $id): array {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]);
  $st = json_decode((string)$d['steps'], true) ?: []; $ids = array_values(array_unique(array_merge([], ...array_column($st, 2)))); $by = [];
  foreach (array_chunk($ids, 200) as $x) foreach (rows('SELECT id,card_no,holder_name,holder_phone FROM coupons WHERE id IN (' . implode(',', array_fill(0, count($x), '?')) . ')', $x) as $c) $by[$c['id']] = ['card' => $c['card_no'], 'name' => $c['holder_name'], 'phone' => hide_phone((string)$c['holder_phone'])];
  $st = array_map(fn($s) => ['p' => $s[0], 'c' => $s[1], 'l' => array_values(array_filter(array_map(fn($i) => $by[$i] ?? null, $s[2])))], $st);
  return ['steps' => $st, 'number' => $d['winning_no'], 'eligible' => (int)$d['eligible'], 'best' => (int)$d['best'], 'winners' => array_map(fn($w) => ['card' => $w['card_no'], 'name' => $w['name'],
    'phone' => hide_phone($w['phone']), 'm' => (int)$w['matches'], 'hit' => match_cells($w['card_no'], $d['winning_no'], (int)$w['matches']), 'title' => prize_label($w['title'], $w['prize'], (int)$w['matches'], true)[0], 'prize' => prize_label($w['title'], $w['prize'], (int)$w['matches'], true)[1]], rows('SELECT * FROM draw_winners WHERE draw_id=? ORDER BY matches DESC,id', [$id]))];
}
// মহড়া: বানানো নাম ও নম্বর, সর্বোচ্চ ৪টি মেলে; কিছু সেভ হয় না
function stage_demo(): array {
  $num = random_digits(10); $all = [];
  for ($i = 0; $i < 250; $i++) {
    for ($m = 0; $m < 4 && ($i < 3 || random_int(0, 99) < 45); $m++); $c = substr($num, 0, $m);
    do { $x = (string)random_int($m ? 0 : 1, 9); } while ($x === $num[$m]); for ($c .= $x; strlen($c) < 10;) $c .= random_int(0, 9);
    $all[] = ['card' => $c, 'name' => 'নমুনা নাম ' . bn($i + 1), 'phone' => '017*****' . random_int(100, 999)];
  }
  shuffle($all); $st = []; for ($k = 0; $k <= 10; $k++) { $l = array_values(array_filter($all, fn($x) => match_run($x['card'], $num) >= $k)); $st[] = ['p' => count($l), 'c' => count($l), 'l' => $k ? $l : []]; }
  return ['steps' => $st, 'number' => $num, 'eligible' => 250, 'best' => 4, 'winners' => array_map(fn($x) => $x + ['m' => 4, 'hit' => match_cells($x['card'], $num, 0), 'title' => prize_label('', '', 4, true)[0], 'prize' => ''], $st[4]['l'])];
}

try {
  upgrade_db(); $me = me(); $post = $_SERVER['REQUEST_METHOD'] === 'POST';
  $out = function (array $d, int $c = 200): never { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
  if (!$me) { if ($post) $out(['error' => 'লগইন শেষ হয়ে গেছে। প্যানেলে আবার লগইন করুন।'], 401); go(''); }
  $id = (int)get('id'); $d = $id ? row('SELECT * FROM draws WHERE id=?', [$id]) : null;
  if ($post) try {
    check_csrf(); $do = post('do');
    if ($do === 'demo') $out(stage_demo());
    register_shutdown_function(function () { try { if (db()->inTransaction()) db()->rollBack(); bump(); push_later(); } catch (Throwable $e) { error_log((string)$e); } }); // কাজ শেষ হওয়ার পর খোলা অ্যাপগুলোকে জানায়
    if (!$d) throw new UserError('ড্র পাওয়া যায়নি।');
    if ($do === 'run') { run_draw($id, (int)$me['id']); logit('ড্র সম্পন্ন: ' . $d['title']); $out(stage_result($id)); }
    if ($do === 'shown') { open_draw($id); $out(['ok' => 1]); }
    throw new UserError('অজানা অনুরোধ।');
  } catch (UserError $e) { $out(['error' => $e->getMessage()], 422); }

  $demo = !$d; if ($id && !$d) go('?p=draws');
  $data = ['csrf' => csrf(), 'demo' => $demo, 'pool' => $demo ? 0 : pool_count(), 'set' => $demo || $d['target'] !== null || $d['status'] === 'done', 'held' => $d && $d['opens'] !== null && $d['opens'] > now(), 'result' => $d && $d['status'] === 'done' ? stage_result($id) : null];
} catch (PDOException $e) { error_log((string)$e); http_response_code(500); exit('ডাটাবেজে সমস্যা হয়েছে।'); }
?><!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= h($demo ? 'মহড়া' : $d['title']) ?></title>
<link rel="stylesheet" href="../assets/stage.css?v=<?= filemtime(__DIR__ . '/../assets/stage.css') ?>">
<script src="../assets/stage.js?v=<?= filemtime(__DIR__ . '/../assets/stage.js') ?>" defer></script>
</head>
<body data-stage="<?= h(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
<div class="fog" aria-hidden="true"></div><div class="beam" aria-hidden="true"></div><div class="beam" aria-hidden="true"></div><div id="shade"></div><div id="cands" aria-hidden="true"><?php for ($i = 0; $i < 10; $i++): ?><i><b><?= $i ?></b><small></small></i><?php endfor ?></div>
<div class="bulbs t" aria-hidden="true"></div><div class="bulbs b" aria-hidden="true"></div>
<canvas id="cv" aria-hidden="true"></canvas>
<main>
  <header>
    <img src="<?= h(logo_src()) ?>" alt="">
    <h1><?= h(setting('shop_name')) ?></h1>
  </header>
  <?php if ($demo): ?><p class="demo">মহড়া চলছে, এটা আসল ড্র নয়</p><?php endif ?>
  <section id="mid">
    <div id="machine"></div>
    <div id="count" aria-hidden="true"></div>
    <div id="live" aria-live="polite"></div>
    <div id="win" aria-live="polite"></div>
  </section>
  <div id="slots"><?php for ($i = 0; $i < 10; $i++): ?><i></i><?php endfor ?></div>
  <p id="say" role="status"></p>
  <nav>
    <button id="go" class="big">ড্র শুরু করুন</button>
    <button id="step" class="big" hidden></button>
    <button id="back" hidden>ড্রতে ফিরুন</button>
    <button id="again" hidden>আবার দেখান</button>
  </nav>
  <p class="keys"><kbd>Space</kbd> শুরু ও পরের নম্বর <kbd>F</kbd> ফুলস্ক্রিন <kbd>M</kbd> শব্দ <kbd>S</kbd> দ্রুত</p>
</main>
<div class="tools"><button id="skip" hidden>দ্রুত</button><button id="pace"></button><button id="mute" aria-pressed="false">শব্দ বন্ধ</button><button id="full">ফুলস্ক্রিন</button><a href="./?p=draws">প্যানেল</a></div>
</body>
</html>
