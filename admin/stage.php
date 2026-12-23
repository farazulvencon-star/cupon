<?php
declare(strict_types=1);
// ড্র মঞ্চ: প্রজেক্টর বা টিভিতে দেখানোর পাতা। ফল সার্ভারে ঠিক হয়, এই পাতা সেটা অ্যানিমেশনে দেখায়।
require __DIR__ . '/../inc/core.php';
require __DIR__ . '/../inc/shop.php';
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/upgrade.php';

// দর্শকের সামনে দেখানো হয়, তাই মোবাইল নম্বরের মাঝখান ঢাকা থাকে
function stage_result(int $id): array {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]);
  return ['number' => $d['winning_no'], 'eligible' => (int)$d['eligible'], 'best' => (int)$d['best'], 'winners' => array_map(fn($w) => ['card' => $w['card_no'], 'name' => $w['name'],
    'phone' => substr($w['phone'], 0, 3) . '*****' . substr($w['phone'], -3), 'm' => (int)$w['matches'], 'title' => $w['title'], 'prize' => $w['prize']], rows('SELECT * FROM draw_winners WHERE draw_id=? ORDER BY matches DESC,id', [$id]))];
}
// মহড়া: বানানো নাম ও নম্বর, কিছু সেভ হয় না
function stage_demo(): array {
  $rules = rows('SELECT * FROM draw_rules ORDER BY matches DESC'); $num = random_digits(10); $w = [];
  foreach (array_slice($rules, 0, 3) as $i => $r) for ($k = 0; $k <= $i; $k++) {
    $c = $num; $pos = array_rand(array_flip(range(0, 9)), max(1, 10 - (int)$r['matches']));
    if ((int)$r['matches'] < 10) foreach ((array)$pos as $p) $c[$p] = (string)(((int)$c[$p] + random_int(1, 8)) % 9 + ($p === 0 ? 1 : 0));
    $w[] = ['card' => $c, 'name' => 'নমুনা নাম ' . bn(count($w) + 1), 'phone' => '017*****' . random_int(100, 999), 'm' => match_count($c, $num), 'title' => $r['title'], 'prize' => $r['prize']];
  }
  return ['number' => $num, 'eligible' => 250, 'best' => 10, 'winners' => $w];
}

try {
  upgrade_db(); $me = me(); $post = $_SERVER['REQUEST_METHOD'] === 'POST';
  $out = function (array $d, int $c = 200): never { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
  if (!$me) { if ($post) $out(['error' => 'লগইন শেষ হয়ে গেছে। প্যানেলে আবার লগইন করুন।'], 401); go(''); }
  $id = (int)get('id'); $d = $id ? row('SELECT * FROM draws WHERE id=?', [$id]) : null;
  if ($post) try {
    check_csrf(); $do = post('do');
    if ($do === 'demo') $out(stage_demo());
    if (!$d) throw new UserError('ড্র পাওয়া যায়নি।');
    if ($do === 'run') { run_draw($id, (int)$me['id']); logit('ড্র সম্পন্ন: ' . $d['title']); $out(stage_result($id)); }
    if ($do === 'next') { // একই নামে পরের ড্র: "মেগা ড্র" -> "মেগা ড্র (২)"
      $base = preg_replace('/ \([০-৯]+\)$/u', '', $d['title']); $n = 2; while (val('SELECT id FROM draws WHERE title=?', [$t = mb_substr($base, 0, 110) . ' (' . bn($n) . ')'])) $n++;
      q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$t, date('Y-m-d')]); $new = (int)db()->lastInsertId(); logit("নতুন ড্র: $t"); $out(['id' => $new, 'title' => $t, 'pool' => pool_count()]);
    }
    throw new UserError('অজানা অনুরোধ।');
  } catch (UserError $e) { $out(['error' => $e->getMessage()], 422); }

  $demo = !$d; if ($id && !$d) go('?p=draws');
  $rules = array_map(fn($r) => ['m' => (int)$r['matches'], 'title' => $r['title'], 'prize' => $r['prize']], $d && $d['rules'] ? json_decode($d['rules'], true) : rows('SELECT * FROM draw_rules ORDER BY matches DESC'));
  $data = ['csrf' => csrf(), 'demo' => $demo, 'pool' => $demo ? 0 : pool_count(), 'result' => $d && $d['status'] === 'done' ? stage_result($id) : null];
  $logo = setting('logo');
} catch (PDOException $e) { error_log((string)$e); http_response_code(500); exit('ডাটাবেজে সমস্যা হয়েছে।'); }
?><!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= h($demo ? 'মহড়া' : $d['title']) ?></title>
<link rel="stylesheet" href="../assets/stage.css">
<script src="../assets/stage.js" defer></script>
</head>
<body data-stage="<?= h(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
<div class="rays" aria-hidden="true"></div>
<div class="bulbs t" aria-hidden="true"></div><div class="bulbs b" aria-hidden="true"></div>
<canvas id="cv" aria-hidden="true"></canvas>
<main>
  <header>
    <?php if ($logo !== ''): ?><img src="../media.php?f=<?= h($logo) ?>" alt=""><?php endif ?>
    <h1><?= h(setting('shop_name')) ?></h1>
  </header>
  <?php if ($demo): ?><p class="demo">মহড়া চলছে, এটা আসল ড্র নয়</p><?php endif ?>
  <section id="mid">
    <div id="machine"></div>
    <ul id="prizes"><?php foreach ($rules as $r): ?><li><b><?= bn($r['m']) ?></b><span><?= h($r['title']) ?><?php if ($r['prize'] !== ''): ?><small><?= h($r['prize']) ?></small><?php endif ?></span></li><?php endforeach ?></ul>
    <div id="count" aria-hidden="true"></div>
    <div id="win" aria-live="polite"></div>
  </section>
  <div id="slots"><?php for ($i = 0; $i < 10; $i++): ?><i></i><?php endfor ?></div>
  <p id="say" role="status"></p>
  <nav>
    <button id="go" class="big">ড্র শুরু করুন</button>
    <button id="again" hidden>আবার দেখান</button>
    <button id="next" hidden>পরের ড্র</button>
  </nav>
  <p class="keys"><kbd>Space</kbd> শুরু বা আবার দেখান <kbd>N</kbd> পরের ড্র <kbd>F</kbd> ফুলস্ক্রিন <kbd>M</kbd> শব্দ <kbd>S</kbd> দ্রুত</p>
</main>
<div class="tools"><button id="skip" hidden>দ্রুত</button><button id="mute" aria-pressed="false">শব্দ বন্ধ</button><button id="full">ফুলস্ক্রিন</button><a href="./?p=draws">প্যানেল</a></div>
</body>
</html>
