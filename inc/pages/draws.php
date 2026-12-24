<?php
// একই নামের ড্রগুলো মিলে একটি র‍্যাফেল: "Bg", "Bg (২)", "Bg (৩)" মানে Bg র‍্যাফেলের ১, ২ ও ৩ নম্বর ড্র
if ($do === 'rules') {
  $new = []; $sum = 0; $alls = 0; $had = array_column(rows('SELECT * FROM draw_rules'), null, 'matches');
  foreach ((array)($_POST['m'] ?? []) as $i => $m) {
    $m = (int)digits($m); $t = text($_POST['t'][$i] ?? '', 80); if (!$m && $t === '') continue;
    if ($m < 1 || $m > 10) throw new UserError('মিল ১ থেকে ১০-এর মধ্যে দিন।');
    if (isset($new[$m])) throw new UserError(bn($m) . ' মিলের নিয়ম দুইবার দেওয়া হয়েছে।');
    if ($t === '') throw new UserError(bn($m) . ' মিলের পুরস্কারের নাম লিখুন।');
    $c = str_replace(['%', ',', ' '], '', en(trim((string)($_POST['c'][$i] ?? '')))); if ($c === '') $c = '0'; $every = 0; $plan = ''; $dates = [];
    $u = $_POST['u'][$i] ?? ''; if ($u === 'n' && $c === '1') $u = 'all'; // "১ ড্রতে একবার" মানে প্রতি ড্রতে
    if ($u === 'all') { $plan = 'all'; $c = '0'; if (++$alls > 1) throw new UserError('"প্রতি ড্রতে" শুধু একটা পুরস্কারে দেওয়া যায়, কারণ এক ড্রতে একটাই নম্বর ওঠে।'); }
    elseif ($u === 'date') {
      $plan = 'date'; $c = '0'; $was = isset($had[$m]) ? rule_dates($had[$m]) : [];
      foreach ((array)($_POST['d'][$i] ?? []) as $x) {
        if (!is_string($x) || ($x = trim($x)) === '') continue; $o = DateTime::createFromFormat('Y-m-d', $x);
        if (!$o || $o->format('Y-m-d') !== $x) throw new UserError(bn($m) . ' মিলের তারিখ ঠিক নেই।');
        if ($x < date('Y-m-d') && !in_array($x, $was, true)) throw new UserError(bn($m) . ' মিলের একটা তারিখ পেরিয়ে গেছে। আজ বা সামনের তারিখ দিন।');
        $dates[$x] = $x;
      }
      if (count($dates) > 60) throw new UserError('একটা পুরস্কারে সর্বোচ্চ ৬০টি তারিখ দেওয়া যায়।'); sort($dates);
    } elseif ($u === 'n') {
      if (!ctype_digit($c) || strlen($c) > 9 || $c < 1 || $c > 100000000) throw new UserError(bn($m) . ' মিলের ঘরে কত ড্রতে একবার হবে সেটা পূর্ণ সংখ্যায় লিখুন, যেমন 365।');
      $every = (int)$c; $c = 100 / $every;
    } elseif (!is_numeric($c) || $c < 0 || $c > 100) throw new UserError('শতাংশ ০ থেকে ১০০-এর মধ্যে দিন। ১-এর কম হলে 0.5 বা 0.01-এর মতো লিখুন।');
    elseif ($c > 0 && $c < 0.0000001) throw new UserError('শতাংশ এত ছোট হলে "কত ড্রতে একবার" বেছে সংখ্যায় লিখুন।');
    $new[$m] = $r = ['matches' => $m, 'title' => $t, 'prize' => text($_POST['z'][$i] ?? '', 150), 'chance' => number_format((float)$c, 7, '.', ''), 'every_n' => $every, 'plan' => $plan, 'dates' => implode(',', $dates)]; $sum += odds($r);
  }
  if (!$new) throw new UserError('অন্তত একটি নিয়ম রাখুন।');
  if ($sum > ODDS + 10) throw new UserError('সব সম্ভাবনার যোগফল ১০০%-এর বেশি হয়ে গেছে।');
  tx(function () use ($new) { q('DELETE FROM draw_rules'); foreach ($new as $r) q('INSERT INTO draw_rules (matches,title,prize,chance,every_n,plan,dates) VALUES (?,?,?,?,?,?,?)', array_values($r)); });
  krsort($new); logit('ড্রয়ের নিয়ম: ' . implode('; ', array_map(fn($r) => $r['matches'] . ' মিল ' . odds_text($r), $new))); flash('নিয়ম সেভ হয়েছে।'); go('?p=draws&v=rules');
}
if ($do === 'add') {
  $t = text(post('title'), 100, 'র‍্যাফেলের নাম লিখুন।'); $dt = post('draw_date'); $x = DateTime::createFromFormat('Y-m-d', $dt); if (!$x || $x->format('Y-m-d') !== $dt) throw new UserError('তারিখ দিন।');
  if (raffle_rows($t)) throw new UserError('এই নামে র‍্যাফেল আগেই আছে। অন্য নাম দিন, বা সেটাতেই আবার ড্র করুন।');
  q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$t, $dt]); logit("নতুন র‍্যাফেল: $t"); flash('র‍্যাফেল তৈরি হয়েছে। এবার ড্র মঞ্চ খুলুন।'); go('?p=draws');
}
if ($do === 'again') { $r = raffle_rows(post('base')); if (!$r) throw new UserError('র‍্যাফেল পাওয়া যায়নি।'); [$new] = next_round(post('base')); go('stage.php?id=' . $new); }
if ($do === 'rename') {
  $b = post('base'); $t = text(post('title'), 100, 'নতুন নাম লিখুন।'); $r = raffle_rows($b); if (!$r) throw new UserError('র‍্যাফেল পাওয়া যায়নি।'); $t = raffle_base($t);
  if ($t !== $b && raffle_rows($t)) throw new UserError('এই নামে আরেকটি র‍্যাফেল আছে।');
  tx(function () use ($r, $t) { foreach ($r as $x) { $no = raffle_no($x['title']); q('UPDATE draws SET title=? WHERE id=?', [$t . ($no > 1 ? ' (' . bn($no) . ')' : ''), $x['id']]); } });
  logit("র‍্যাফেলের নাম বদল: $b থেকে $t"); flash('নাম বদলেছে। অ্যাপেও নতুন নাম দেখাবে।'); go('?p=draws');
}
if ($do === 'del' || $do === 'delall') { // বিজয়ী থাকলে মোছা যায় না, পুরস্কারের প্রমাণ থেকে যায়
  $r = $do === 'delall' ? raffle_rows(post('base')) : rows('SELECT * FROM draws WHERE id=?', [(int)post('id')]); if (!$r) throw new UserError('ড্র পাওয়া যায়নি।'); $ids = array_column($r, 'id'); $in = implode(',', array_fill(0, count($ids), '?'));
  tx(function () use ($ids, $in) { if (val("SELECT COUNT(*) FROM draw_winners WHERE draw_id IN ($in)", $ids)) throw new UserError('এতে বিজয়ী আছে, তাই মোছা যায় না।'); q("DELETE FROM draws WHERE id IN ($in)", $ids); });
  logit('ড্র মুছেছে: ' . implode(', ', array_column($r, 'title'))); flash(count($ids) > 1 ? 'র‍্যাফেলটি মুছে গেছে।' : 'ড্র মুছে গেছে।'); go('?p=draws');
}
if ($do === 'given') { q('UPDATE draw_winners SET delivered=1-delivered WHERE id=?', [(int)post('id')]); go(post('back') === 'winners' ? '?p=draws&v=winners' : '?p=draws&id=' . (int)post('draw')); }


if ($id = (int)get('id')) {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]); if (!$d || $d['status'] !== 'done') go('?p=draws');
  $title = raffle_base($d['title']) . ', ড্র ' . bn(raffle_no($d['title']));
  echo '<p class="crumb"><a href="?p=draws">সব র‍্যাফেল</a></p>';
  $rules = json_decode($d['rules'], true); $l = rows('SELECT * FROM draw_winners WHERE draw_id=? ORDER BY matches DESC,id', [$id]);
  $top = rule_for($rules, (int)$d['best']);
  echo '<div class="card win"><span>ড্র নম্বর</span><strong>', h($d['winning_no']), '</strong><small>', bn($d['eligible']), 'টি কার্ডের মধ্যে, ', when($d['run_at']), '</small></div>';
  if ($top !== (int)$d['target']) echo '<p class="flash bad">কার্ড বেশি হওয়ায় কম মিলের পুরস্কার এড়ানো যায়নি, তাই এবার শতাংশ হুবহু মানা যায়নি। পরের ড্রয়ের আগে সবচেয়ে কম মিলের নিয়মটা বাড়ান।</p>';
  echo '<h2>বিজয়ী</h2>', $l ? '' : none('এই ড্রতে কারও নম্বর মেলেনি। সবচেয়ে বেশি মিল ছিল ' . bn($d['best']) . 'টি।');
  foreach ($l as $w) {
    echo '<div class="card"><p>', tag($w['title'], 'delivered'), ' ', bn($w['matches']), 'টি মিল</p><p class="no">'; foreach (match_cells($w['card_no'], $d['winning_no'], (int)$w['matches']) as $i => $hit) echo $hit ? '<b class="hit">' . $w['card_no'][$i] . '</b>' : '<span>' . $w['card_no'][$i] . '</span>';
    echo '</p><p>', h($w['name']), ', <a class="ph" href="tel:', h($w['phone']), '">', h($w['phone']), '</a>', $w['prize'] !== '' ? '<br>' . h($w['prize']) : '', '</p>', btn('given', ['id' => $w['id'], 'draw' => $id], $w['delivered'] ? 'পুরস্কার দেওয়া হয়েছে ✓' : 'পুরস্কার দেওয়া হয়েছে লিখুন', $w['delivered'] ? 'ghost' : ''), '</div>';
  }
  echo '<h2>এই ড্রয়ের নিয়ম</h2><div class="card"><table><tr><th>মিল</th><th>পুরস্কার</th><th>সম্ভাবনা</th></tr>'; foreach ($rules as $r) echo '<tr><td>', bn($r['matches']), '</td><td>', h($r['title']), '</td><td>', odds_text($r), '</td></tr>'; echo '</table></div>';
  return;
}

$v = get('v'); if (!in_array($v, ['winners', 'rules'], true)) $v = ''; $n = pool_count();
$all = rows('SELECT * FROM draws ORDER BY id'); $win = []; foreach (rows('SELECT draw_id,title,name,card_no,delivered FROM draw_winners ORDER BY matches DESC,id') as $x) $win[$x['draw_id']][] = $x; $wc = array_sum(array_map('count', $win));
$G = []; foreach ($all as $d) $G[raffle_base($d['title'])][] = $d; uasort($G, fn($x, $y) => end($y)['id'] <=> end($x)['id']); $doneN = count(array_filter($all, fn($d) => $d['status'] === 'done'));
echo tabs(['' => ['র‍্যাফেল ও ফল', count($G)], 'winners' => ['সব বিজয়ী', $wc], 'rules' => ['ড্রয়ের নিয়ম']], $v, 'v', ['p' => 'draws']);

if ($v === 'winners') {
  echo table(['বিজয়ী', 'পুরস্কার', 'কার্ড নম্বর', 'কোন ড্র', 'পুরস্কার দেওয়া', ''], array_map(fn($w) => ['<b class="main">' . h($w['name']) . '</b>' . phone_link($w['phone']), '<b>' . h($w['title']) . '</b><small>' . h($w['prize']) . ' ' . bn($w['matches']) . 'টি মিল</small>', '<span class="cn">' . h($w['card_no']) . '</span>', h(raffle_base($w['dt'])) . ', ড্র ' . bn(raffle_no($w['dt'])) . '<small>' . when($w['run_at'], false) . '</small>', $w['delivered'] ? tag('দেওয়া হয়েছে', 'delivered') : tag('বাকি', 'pending'),
    '<div class="ra">' . btn('given', ['id' => $w['id'], 'draw' => $w['draw_id'], 'back' => 'winners'], $w['delivered'] ? 'বাকি লিখুন' : 'দেওয়া হয়েছে লিখুন', $w['delivered'] ? 'ghost sm' : 'sm') . '</div>'], rows('SELECT w.*,d.title dt,d.run_at FROM draw_winners w JOIN draws d ON d.id=w.draw_id ORDER BY w.delivered,w.id DESC LIMIT 500')), 'এখনো কেউ জেতেনি।');
  return;
}
if ($v === 'rules') {
$rules = rows('SELECT * FROM draw_rules ORDER BY matches DESC'); $rest = max(0, 100 - array_sum(array_map('odds', $rules)) * 100 / ODDS); $daily = array_values(array_filter($rules, fn($r) => $r['plan'] === 'all'))[0] ?? null;
// স্বাভাবিকভাবেই কতজনের সবচেয়ে কম স্তরের মিল হয়ে যাবে তার হিসাব
$min = min(array_column($rules, 'matches') ?: [10]); $pr = 0.1 ** ($min - 1) / 9; // প্রথম সংখ্যা ১ থেকে ৯, বাকিগুলো ০ থেকে ৯
echo '<p class="help"><b>প্রথম সংখ্যা থেকে সিরিয়ালি মিলতে হবে।</b> যেখানে প্রথম অমিল, সেখানেই গোনা শেষ, পরে মিললেও ধরা হয় না। যেমন ড্র নম্বর 12345 হলে 12399 কার্ডের ৩ মিল, আর 92345 কার্ডের ০ মিল। ', $daily ? 'প্রতি ড্রতেই পুরস্কার উঠবে।' : 'তারিখ বসানো ড্র বাদে <b>' . pct($rest) . '</b> ড্রতে কেউ জিতবে না।', '</p><details class="card"><summary>কোন পুরস্কার কখন উঠবে, কীভাবে ঠিক করবেন</summary><p><b>প্রতি ড্রতে:</b> প্রতিদিনের পুরস্কার। অন্য কোনো বড় পুরস্কার না উঠলে প্রতি ড্রতে এটাই ওঠে।</p><p><b>আমার দেওয়া তারিখে:</b> শুধু ওই তারিখের ড্রতে উঠবে, আগে বা পরে নয়। বছরে একবার চাইলে একটা তারিখ দিন, কয়েকবার চাইলে কয়েকটা। ওই দিন ড্র না হলে পরের ড্রতে উঠবে। কাস্টমার অ্যাপে এই তারিখ দেখবে।</p><p><b>গড়ে কত ড্রতে একবার, বা % শতাংশ:</b> কখন উঠবে সেটা ভাগ্যের ওপর, প্রথম ড্রতেও উঠতে পারে।</p><p><small>সব ক্ষেত্রেই কোন কার্ড জিতবে সেটা মেশিন এলোমেলোভাবে বাছে।</small></p></details>';
if ($daily) echo '<p class="help">এখন ', bn(number_format($n)), 'টি চালু কার্ড আছে। ', bn($daily['matches']), ' মিলে প্রতি ড্রতে গড়ে প্রায় <b>', bn(number_format(1 + max(0, $n - 1) * 0.1 ** ($daily['matches'] - 1) / 9, $n * $pr > 0.05 ? 1 : 0)), ' জন</b> জিতবে। কার্ড বাড়লে একই শুরুর সংখ্যা অনেকের থাকে, তখন একজনে রাখতে মিল বাড়ান।</p>';
if (!$daily && $n * $pr > 0.5) echo '<p class="flash bad">এখন ', bn($n), 'টি কার্ড আছে, তাই ', bn($min), ' মিল এমনিতেই প্রায় প্রতি ড্রতে কয়েকজনের হয়ে যাবে। শতাংশ ঠিক রাখতে সবচেয়ে কম মিলের নিয়মটা বাড়ান।</p>';
echo form('rules', [], 'class="card rules"');
$rules[] = []; $rules[] = [];
foreach ($rules as $i => $r) {
  $u = !$r ? 'p' : ($r['plan'] ?: ($r['every_n'] > 0 ? 'n' : 'p'));
  echo '<fieldset>', input('m[]', 'কয়টি মিল', $r['matches'] ?? '', 'inputmode="numeric"'), select('u[]', 'কখন উঠবে', ['all' => 'প্রতি ড্রতে', 'date' => 'আমার দেওয়া তারিখে', 'n' => 'গড়ে কত ড্রতে একবার', 'p' => '% শতাংশ'], $u),
    input('c[]', 'কত', !$r || $r['plan'] !== '' ? '' : ($r['every_n'] > 0 ? $r['every_n'] : rtrim(rtrim(number_format((float)$r['chance'], 7, '.', ''), '0'), '.')), 'inputmode="decimal"'), input('t[]', 'পুরস্কারের নাম', $r['title'] ?? ''), input('z[]', 'কী দেওয়া হবে', $r['prize'] ?? '', 'placeholder="যেমন: মোটরসাইকেল"'), '<div class="dts"><span>কোন কোন তারিখের ড্রতে উঠবে</span>';
  foreach ([...($r ? rule_dates($r) : []), ''] as $x) echo '<input type="date" name="d[', $i, '][]" value="', h($x), '" aria-label="তারিখ">';
  echo '</div><p class="eq"></p></fieldset>';
}
echo '<small>কোনো নিয়ম মুছতে তার মিল আর নাম ফাঁকা করে সেভ করুন।</small><button>নিয়ম সেভ করুন</button></form>';
  return;
}
echo '<div class="stats"><div><span>মোট র‍্যাফেল</span><b>', bn(count($G)), '</b></div><div><span>মোট ড্র হয়েছে</span><b>', bn($doneN), '</b></div><a href="?p=draws&v=winners"><span>মোট বিজয়ী</span><b>', bn($wc), '</b></a><a class="pool" href="?p=cards&s=live"><span>পরের ড্রতে কার্ড থাকবে</span><b>', bn($n), '</b></a></div>';
foreach (rows('SELECT * FROM draw_rules ORDER BY matches DESC') as $r) if (rule_due($r)) { echo '<p class="flash">পরিকল্পনা অনুযায়ী <b>পরের ড্রতেই উঠবে: ', h($r['title']), '</b> (', bn($r['matches']), ' মিল)। এখন না চাইলে ড্রয়ের আগে <a href="?p=draws&v=rules">ড্রয়ের নিয়ম</a> থেকে তারিখ বদলান।</p>'; break; }
echo '<details class="card"', !$G || $old && ($old['do'] ?? '') === 'add' ? ' open' : '', '><summary>নতুন র‍্যাফেল তৈরি করুন</summary>', form('add'), '<div class="two">', input('title', 'র‍্যাফেলের নাম', $old['title'] ?? '', 'required placeholder="যেমন: জানুয়ারি মেগা র‍্যাফেল"', 'কাস্টমার অ্যাপে এই নাম দেখবে'), input('draw_date', 'তারিখ', $old['draw_date'] ?? date('Y-m-d'), 'type="date" required'), '</div><button>তৈরি করুন</button></form></details><p class="quick"><a target="_blank" href="stage.php">মহড়া দিয়ে নিন</a></p>';
$first = true;
foreach ($G as $base => $R) {
  $base = (string)$base; $done = array_values(array_filter($R, fn($d) => $d['status'] === 'done')); $ready = array_values(array_filter($R, fn($d) => $d['status'] === 'ready')); $w = 0; foreach ($R as $d) $w += count($win[$d['id']] ?? []);
  echo '<details class="card raf"', $first || $ready ? ' open' : '', '><summary><div><b>', h($base), '</b><small>', $done ? 'সর্বশেষ ড্র ' . when(end($done)['run_at']) : 'তারিখ ' . when($R[0]['draw_date'], false), '</small></div><span class="cnt"><b>', bn(count($done)), '</b>বার ড্র</span><span class="cnt', $w ? ' won' : '', '"><b>', bn($w), '</b>জন বিজয়ী</span></summary>'; $first = false;
  foreach ($ready as $d) echo '<div class="next"><div><b>ড্র ', bn(raffle_no($d['title'])), ' এখনো হয়নি</b><small>', when($d['draw_date'], false), ', এখন ', bn($n), 'টি কার্ড আছে</small></div><a class="b" target="_blank" href="stage.php?id=', $d['id'], '">ড্র মঞ্চ খুলুন</a>', btn('del', ['id' => $d['id']], 'মুছুন', 'danger', 'এই ড্রটি মুছবেন?'), '</div>';
  foreach (array_reverse($done) as $d) {
    $l = $win[$d['id']] ?? []; echo '<div class="rnd"><div class="rn"><b>ড্র ', bn(raffle_no($d['title'])), '</b><small>', when($d['run_at']), '</small></div><div class="rb">', balls($d['winning_no']), '<small>', bn($d['eligible']), 'টি কার্ডের মধ্যে</small></div><div class="rw">';
    if (!$l) echo '<b class="nowin">কেউ জেতেনি</b><small>সবচেয়ে বেশি মিলেছে ', bn($d['best']), 'টি সংখ্যা</small>';
    else { $by = []; foreach ($l as $x) $by[$x['title']][] = $x['name']; foreach ($by as $t => $ns) echo '<p>', tag((string)$t, 'delivered'), ' <b>', h(implode(', ', array_slice($ns, 0, 3))), '</b>', count($ns) > 3 ? ' ও আরও ' . bn(count($ns) - 3) . ' জন' : '', '</p>'; }
    echo '</div><div class="ra"><a class="ghost sm" href="?p=draws&id=', $d['id'], '">বিস্তারিত</a><a class="ghost sm" target="_blank" href="stage.php?id=', $d['id'], '">আবার দেখান</a>', $l ? '' : btn('del', ['id' => $d['id']], 'মুছুন', 'danger sm', 'ড্র ' . bn(raffle_no($d['title'])) . '-এর ফল মুছবেন? অ্যাপ থেকেও চলে যাবে, আর ফেরানো যাবে না।'), '</div></div>';
  }
  echo '<div class="rafoot">', !$ready ? form('again', ['base' => $base], 'class="inline" target="_blank"') . '<button>এই র‍্যাফেলে আরেকবার ড্র করুন</button></form>' : '', '<details class="more"><summary>নাম বদলান বা মুছুন</summary>', form('rename', ['base' => $base], 'class="find"'), input('title', 'নতুন নাম', $base, 'required'), '<button>নাম বদলান</button></form>', $w ? '<p><small>এই র‍্যাফেলে বিজয়ী আছে, তাই মোছা যায় না।</small></p>' : btn('delall', ['base' => $base], 'পুরো র‍্যাফেল মুছুন', 'danger', '"' . $base . '" র‍্যাফেল ও এর সব ড্রয়ের ফল মুছবেন? অ্যাপ থেকেও চলে যাবে, আর ফেরানো যাবে না।'), '</details></div></details>';
}
echo $G ? '' : none('এখনো কোনো র‍্যাফেল নেই। ওপরে একটা নাম দিয়ে শুরু করুন।');
