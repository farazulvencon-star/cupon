<?php
if ($do === 'rules') {
  $new = []; $sum = 0;
  foreach ((array)($_POST['m'] ?? []) as $i => $m) {
    $m = (int)digits($m); $t = text($_POST['t'][$i] ?? '', 80); if (!$m && $t === '') continue;
    if ($m < 1 || $m > 10) throw new UserError('মিল ১ থেকে ১০-এর মধ্যে দিন।');
    if (isset($new[$m])) throw new UserError(bn($m) . ' মিলের নিয়ম দুইবার দেওয়া হয়েছে।');
    if ($t === '') throw new UserError(bn($m) . ' মিলের পুরস্কারের নাম লিখুন।');
    $c = str_replace('%', '', trim(en($_POST['c'][$i] ?? ''))); if ($c === '') $c = '0'; if (!is_numeric($c) || $c < 0 || $c > 100) throw new UserError('শতাংশ ০ থেকে ১০০-এর মধ্যে দিন।');
    $c = round((float)$c, 3); $sum += $c; $new[$m] = [$m, $t, text($_POST['z'][$i] ?? '', 150), $c];
  }
  if (!$new) throw new UserError('অন্তত একটি নিয়ম রাখুন।');
  if ($sum > 100.0001) throw new UserError('সব শতাংশের যোগফল ১০০-এর বেশি হয়ে গেছে।');
  tx(function () use ($new) { q('DELETE FROM draw_rules'); foreach ($new as $r) q('INSERT INTO draw_rules (matches,title,prize,chance) VALUES (?,?,?,?)', $r); });
  krsort($new); logit('ড্রয়ের নিয়ম: ' . implode('; ', array_map(fn($r) => "{$r[0]} মিল {$r[3]}%", $new))); flash('নিয়ম সেভ হয়েছে।'); go('?p=draws');
}
if ($do === 'add') {
  $t = text(post('title'), 120, 'ড্রয়ের নাম লিখুন।'); $dt = post('draw_date'); $x = DateTime::createFromFormat('Y-m-d', $dt); if (!$x || $x->format('Y-m-d') !== $dt) throw new UserError('তারিখ দিন।');
  q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$t, $dt]); logit("নতুন ড্র: $t"); flash('ড্র তৈরি হয়েছে।'); go('?p=draws');
}
if ($do === 'del') { q("DELETE FROM draws WHERE id=? AND status='ready'", [(int)post('id')]); flash('ড্র মুছে গেছে।'); go('?p=draws'); }
if ($do === 'given') { q('UPDATE draw_winners SET delivered=1-delivered WHERE id=?', [(int)post('id')]); go('?p=draws&id=' . (int)post('draw')); }

if ($id = (int)get('id')) {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]); if (!$d || $d['status'] !== 'done') go('?p=draws');
  $title = $d['title']; $rules = json_decode($d['rules'], true); $l = rows('SELECT * FROM draw_winners WHERE draw_id=? ORDER BY matches DESC,id', [$id]);
  $top = rule_for($rules, (int)$d['best']);
  echo '<div class="card win"><span>ড্র নম্বর</span><strong>', h($d['winning_no']), '</strong><small>', bn($d['eligible']), 'টি কার্ডের মধ্যে, ', when($d['run_at']), '</small></div>';
  if ($top !== (int)$d['target']) echo '<p class="flash bad">কার্ড বেশি হওয়ায় কম মিলের পুরস্কার এড়ানো যায়নি, তাই এবার শতাংশ হুবহু মানা যায়নি। পরের ড্রয়ের আগে সবচেয়ে কম মিলের নিয়মটা বাড়ান।</p>';
  echo '<h2>বিজয়ী</h2>', $l ? '' : none('এই ড্রতে কারও নম্বর মেলেনি। সবচেয়ে বেশি মিল ছিল ' . bn($d['best']) . 'টি।');
  foreach ($l as $w) {
    echo '<div class="card"><p>', tag($w['title'], 'delivered'), ' ', bn($w['matches']), 'টি মিল</p><p class="no">'; for ($i = 0; $i < 10; $i++) echo $w['card_no'][$i] === $d['winning_no'][$i] ? '<b class="hit">' . $w['card_no'][$i] . '</b>' : '<span>' . $w['card_no'][$i] . '</span>';
    echo '</p><p>', h($w['name']), ', <a class="ph" href="tel:', h($w['phone']), '">', h($w['phone']), '</a>', $w['prize'] !== '' ? '<br>' . h($w['prize']) : '', '</p>', btn('given', ['id' => $w['id'], 'draw' => $id], $w['delivered'] ? 'পুরস্কার দেওয়া হয়েছে ✓' : 'পুরস্কার দেওয়া হয়েছে লিখুন', $w['delivered'] ? 'ghost' : ''), '</div>';
  }
  echo '<h2>এই ড্রয়ের নিয়ম</h2><div class="card"><table><tr><th>মিল</th><th>পুরস্কার</th><th>শতাংশ</th></tr>'; foreach ($rules as $r) echo '<tr><td>', bn($r['matches']), '</td><td>', h($r['title']), '</td><td>', bn((float)$r['chance']), '%</td></tr>'; echo '</table></div><a href="?p=draws">সব ড্র</a>';
  return;
}
$n = pool_count();
echo '<p class="help">এখন ড্রতে থাকবে <b>', bn($n), 'টি</b> চালু কার্ড। <a href="?p=cards&s=live">দেখুন</a></p><p class="help">ড্র হয় আলাদা মঞ্চ পাতায়, টিভি বা প্রজেক্টরে দেখানোর জন্য। আগে <a target="_blank" href="stage.php">মহড়া দিয়ে নিন</a>, তাতে কিছু সেভ হয় না।</p>', form('add', [], 'class="card"'), '<h3>নতুন ড্র</h3>', input('title', 'ড্রয়ের নাম', $old['title'] ?? '', 'required placeholder="যেমন: জানুয়ারি মেগা ড্র"'), input('draw_date', 'তারিখ', $old['draw_date'] ?? date('Y-m-d'), 'type="date" required', 'অ্যাপে এই তারিখ দেখাবে'), '<button>ড্র তৈরি করুন</button></form>';
foreach (rows("SELECT d.*,(SELECT COUNT(*) FROM draw_winners w WHERE w.draw_id=d.id) w FROM draws d ORDER BY status='ready' DESC,id DESC LIMIT 60") as $d) {
  echo '<div class="card"><h3>', h($d['title']), '</h3><p>', when($d['draw_date'], false);
  if ($d['status'] === 'ready') echo '</p><div class="acts">', '<a class="b" target="_blank" href="stage.php?id=', $d['id'], '">ড্র মঞ্চ খুলুন</a>', btn('del', ['id' => $d['id']], 'মুছুন', 'danger', 'ড্রটি মুছবেন?'), '</div></div>';
  else echo ', ড্র নম্বর <b class="no">', h($d['winning_no']), '</b>, বিজয়ী ', bn($d['w']), ' জন</p><div class="acts"><a class="ghost" href="?p=draws&id=', $d['id'], '">ফল দেখুন</a><a class="ghost" target="_blank" href="stage.php?id=', $d['id'], '">মঞ্চে আবার দেখান</a></div></div>';
}
$rules = rows('SELECT * FROM draw_rules ORDER BY matches DESC'); $rest = 100 - array_sum(array_column($rules, 'chance'));
// স্বাভাবিকভাবেই কতজনের সবচেয়ে কম স্তরের মিল হয়ে যাবে তার হিসাব
$min = min(array_column($rules, 'matches') ?: [10]); $pr = 0; for ($k = $min; $k <= 10; $k++) { $comb = 1; for ($i = 0; $i < $k; $i++) $comb = $comb * (10 - $i) / ($i + 1); $pr += $comb * 0.1 ** $k * 0.9 ** (10 - $k); }
echo '<h2 id="rules">ড্রয়ের নিয়ম</h2><p class="help">মিল মানে কার্ড আর ড্র নম্বরের একই ঘরে একই সংখ্যা। শতাংশ মানে একটা ড্রতে সবচেয়ে বড় পুরস্কার হিসেবে ওই মিল হওয়ার সম্ভাবনা। এখনকার হিসাবে <b>', bn(round($rest, 3)), '%</b> ড্রতে কেউ জিতবে না।</p>';
if ($n * $pr > 0.5) echo '<p class="flash bad">এখন ', bn($n), 'টি কার্ড আছে, তাই ', bn($min), ' মিল এমনিতেই প্রায় প্রতি ড্রতে কয়েকজনের হয়ে যাবে। শতাংশ ঠিক রাখতে সবচেয়ে কম মিলের নিয়মটা বাড়ান।</p>';
echo form('rules', [], 'class="card rules"');
$rules[] = []; $rules[] = [];
foreach ($rules as $r) echo '<fieldset>', input('m[]', 'কয়টি মিল', $r['matches'] ?? '', 'inputmode="numeric"'), input('c[]', 'শতাংশ', isset($r['chance']) ? (float)$r['chance'] : '', 'inputmode="decimal"'), input('t[]', 'পুরস্কারের নাম', $r['title'] ?? ''), input('z[]', 'কী দেওয়া হবে', $r['prize'] ?? '', 'placeholder="যেমন: মোটরসাইকেল"'), '</fieldset>';
echo '<small>কোনো নিয়ম মুছতে তার মিল আর নাম ফাঁকা করে সেভ করুন।</small><button>নিয়ম সেভ করুন</button></form>';
