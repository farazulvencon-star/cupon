<?php
// একই নামের ড্রগুলো মিলে একটি র‍্যাফেল: "Bg", "Bg (২)", "Bg (৩)" মানে Bg র‍্যাফেলের ১, ২ ও ৩ নম্বর ড্র
if ($do === 'rules') {
  $new = [];
  for ($m = 10; $m >= 1; $m--) {
    $t = text($_POST['t'][$m] ?? '', 80); $z = text($_POST['z'][$m] ?? '', 150); if ($t === '' && $z === '') continue;
    $new[$m] = [$m, $t !== '' ? $t : bn($m) . ' মিলের পুরস্কার', $z];
  }
  tx(function () use ($new) { q('DELETE FROM draw_rules'); foreach ($new as $r) q('INSERT INTO draw_rules (matches,title,prize) VALUES (?,?,?)', $r); });
  logit('ড্রয়ের পুরস্কার: ' . implode('; ', array_map(fn($r) => $r[0] . ' মিল ' . $r[1], $new))); flash('পুরস্কার সেভ হয়েছে।'); go('?p=draws&v=rules');
}
if ($do === 'add') {
  $t = raffle_base(text(post('title'), 100, 'র‍্যাফেলের নাম লিখুন।')); $dt = post('draw_date'); $x = DateTime::createFromFormat('Y-m-d', $dt); if (!$x || $x->format('Y-m-d') !== $dt) throw new UserError('তারিখ দিন।');
  if (raffle_rows($t)) throw new UserError('এই নামে র‍্যাফেল আগেই আছে। অন্য নাম দিন, বা সেটাতেই আবার ড্র করুন।');
  $p = tx(function () use ($t, $dt) { $p = save_plan($t, post('total'), (array)($_POST['w'] ?? [])); q('INSERT INTO draws (title,draw_date) VALUES (?,?)', [$t, $dt]); return $p; }); logit("নতুন র‍্যাফেল: $t, " . plan_text($p)); flash('র‍্যাফেল তৈরি হয়েছে। এবার ড্র মঞ্চ খুলুন।'); go('?p=draws');
}
if ($do === 'plan') { $b = post('base'); if (!raffle_rows($b)) throw new UserError('র‍্যাফেল পাওয়া যায়নি।'); $p = tx(fn() => save_plan($b, post('total'), (array)($_POST['w'] ?? []))); logit("ছক বদল: $b, " . plan_text($p)); flash('ছক সেভ হয়েছে।'); go('?p=draws'); }
if ($do === 'again') { $r = raffle_rows(post('base')); if (!$r) throw new UserError('র‍্যাফেল পাওয়া যায়নি।'); [$new] = next_round(post('base')); go('stage.php?id=' . $new); }
if ($do === 'rename') {
  $b = post('base'); $t = text(post('title'), 100, 'নতুন নাম লিখুন।'); $r = raffle_rows($b); if (!$r) throw new UserError('র‍্যাফেল পাওয়া যায়নি।'); $t = raffle_base($t);
  if ($t !== $b && raffle_rows($t)) throw new UserError('এই নামে আরেকটি র‍্যাফেল আছে।');
  tx(function () use ($r, $t, $b) { foreach ($r as $x) { $no = raffle_no($x['title']); q('UPDATE draws SET title=? WHERE id=?', [$t . ($no > 1 ? ' (' . bn($no) . ')' : ''), $x['id']]); } if ($t !== $b) { q('DELETE FROM raffle_plans WHERE base=?', [$t]); q('UPDATE raffle_plans SET base=? WHERE base=?', [$t, $b]); } });
  logit("র‍্যাফেলের নাম বদল: $b থেকে $t"); flash('নাম বদলেছে। অ্যাপেও নতুন নাম দেখাবে।'); go('?p=draws');
}
if ($do === 'del' || $do === 'delall') { // বিজয়ী থাকলে মোছা যায় না, পুরস্কারের প্রমাণ থেকে যায়
  $r = $do === 'delall' ? raffle_rows(post('base')) : rows('SELECT * FROM draws WHERE id=?', [(int)post('id')]); if (!$r) throw new UserError('ড্র পাওয়া যায়নি।'); $ids = array_column($r, 'id'); $in = implode(',', array_fill(0, count($ids), '?'));
  tx(function () use ($ids, $in) { if (val("SELECT COUNT(*) FROM draw_winners WHERE draw_id IN ($in)", $ids)) throw new UserError('এতে বিজয়ী আছে। মুছতে হলে পাতার নিচে "আগের লাকি ড্র মুছে শুরু থেকে শুরু করুন" ব্যবহার করুন।'); q("DELETE FROM draws WHERE id IN ($in)", $ids); });
  $b = raffle_base($r[0]['title']); if (!raffle_rows($b)) q('DELETE FROM raffle_plans WHERE base=?', [$b]);
  logit('ড্র মুছেছে: ' . implode(', ', array_column($r, 'title'))); flash(count($ids) > 1 ? 'র‍্যাফেলটি মুছে গেছে।' : 'ড্র মুছে গেছে।'); go('?p=draws');
}
if ($do === 'reset') { // বিজয়ীসহ মোছা: পাসওয়ার্ড লাগে, আগে ব্যাকআপ থাকে
  $key = 'reset:' . $me['id']; throttle_check($key, 5, 30);
  if (!password_verify(post('pass'), (string)val('SELECT pass FROM admins WHERE id=?', [$me['id']]))) { throttle_hit($key); throw new UserError('পাসওয়ার্ড ঠিক নেই। কিছুই মোছা হয়নি।'); }
  $which = post('which'); if ($which !== 'all' && !str_starts_with($which, 'r:')) throw new UserError('কোনটা মুছবেন বেছে নিন।'); $b = $which === 'all' ? '' : substr($which, 2); if ($which !== 'all' && $b === '') throw new UserError('র‍্যাফেল পাওয়া যায়নি।');
  $keep = post('keep') === '1'; $r = reset_draws($b, $keep, post('videos') === '1');
  logit('লাকি ড্র মুছে নতুন শুরু: ' . ($b === '' ? 'সব' : $b) . ", {$r['draws']}টি ড্র, {$r['winners']} জন বিজয়ী" . ($r['videos'] ? ", {$r['videos']}টি ভিডিও" : '') . ($keep ? ', ছক রেখে' : '') . ', ব্যাকআপ ' . $r['file']);
  flash(bn($r['draws']) . 'টি ড্র আর ' . bn($r['winners']) . ' জন বিজয়ী মুছে গেছে' . ($r['videos'] ? ', ' . bn($r['videos']) . 'টি ভিডিওও' : '') . '। ' . ($keep ? 'নাম আর ছক আছে, আবার ড্র ১ থেকে শুরু হবে।' : 'এখন নতুন র‍্যাফেল তৈরি করে শুরু করতে পারেন।')); go('?p=draws');
}
if ($do === 'open') { open_draw((int)post('id')); logit('ড্রয়ের ফল অ্যাপে দেখানো হয়েছে: #' . (int)post('id')); flash('ফল এখন অ্যাপে দেখা যাবে।'); go('?p=draws'); }
if ($do === 'given') { q('UPDATE draw_winners SET delivered=1-delivered WHERE id=?', [(int)post('id')]); go(post('back') === 'winners' ? '?p=draws&v=winners' : '?p=draws&id=' . (int)post('draw')); }


if ($id = (int)get('id')) {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]); if (!$d || $d['status'] !== 'done') go('?p=draws');
  $title = raffle_base($d['title']) . ', ড্র ' . bn(raffle_no($d['title']));
  echo '<p class="crumb"><a href="?p=draws">সব র‍্যাফেল</a></p>';
  $rules = json_decode($d['rules'], true); $l = rows('SELECT * FROM draw_winners WHERE draw_id=? ORDER BY matches DESC,id', [$id]);
  echo '<div class="card win"><span>ড্র নম্বর</span><strong>', h($d['winning_no']), '</strong><small>', bn($d['eligible']), 'টি কার্ডের মধ্যে, ', when($d['run_at']), '</small></div>';
  echo '<h2>বিজয়ী</h2>', $l ? '' : none('এই ড্রতে কারও নম্বর মেলেনি। সবচেয়ে বেশি মিল ছিল ' . bn($d['best']) . 'টি।');
  foreach ($l as $w) {
    echo '<div class="card"><p>', tag($w['title'], 'delivered'), ' ', bn($w['matches']), 'টি মিল</p><p class="no">'; foreach (match_cells($w['card_no'], $d['winning_no'], (int)$w['matches']) as $i => $hit) echo $hit ? '<b class="hit">' . $w['card_no'][$i] . '</b>' : '<span>' . $w['card_no'][$i] . '</span>';
    echo '</p><p>', h($w['name']), ', <a class="ph" href="tel:', h($w['phone']), '">', h($w['phone']), '</a>', $w['prize'] !== '' ? '<br>' . h($w['prize']) : '', '</p>', btn('given', ['id' => $w['id'], 'draw' => $id], $w['delivered'] ? 'পুরস্কার দেওয়া হয়েছে ✓' : 'পুরস্কার দেওয়া হয়েছে লিখুন', $w['delivered'] ? 'ghost' : ''), '</div>';
  }
  echo '<h2>তখনকার পুরস্কার</h2><div class="card"><table><tr><th>মিল</th><th>পুরস্কার</th></tr>'; foreach ($rules as $r) echo '<tr><td>', bn($r['matches']), '</td><td>', h($r['title']), '</td></tr>'; echo '</table></div>';
  return;
}

$v = get('v'); if (!in_array($v, ['winners', 'rules'], true)) $v = ''; $n = pool_count();
$all = rows('SELECT * FROM draws ORDER BY id'); $win = []; foreach (rows('SELECT draw_id,title,name,card_no,delivered FROM draw_winners ORDER BY matches DESC,id') as $x) $win[$x['draw_id']][] = $x; $wc = array_sum(array_map('count', $win));
$G = []; foreach ($all as $d) $G[raffle_base($d['title'])][] = $d; uasort($G, fn($x, $y) => end($y)['id'] <=> end($x)['id']); $doneN = count(array_filter($all, fn($d) => $d['status'] === 'done'));
echo tabs(['' => ['র‍্যাফেল ও ফল', count($G)], 'winners' => ['সব বিজয়ী', $wc], 'rules' => ['পুরস্কার']], $v, 'v', ['p' => 'draws']);

$PR = prizes();
// ছকের ঘরগুলো: মোট ড্র, আর ১০ থেকে ১ মিল পর্যন্ত কোনটা কত নম্বর ড্রতে
$fields = function (?array $p, array $o, int $total) use ($PR, $n): string {
  if ($o) $o['w'] = array_filter((array)($_POST['w'] ?? []), 'is_string'); // ভুল হলে লেখা যেন মুছে না যায়
  $s = '<label class="tot"><b>মোট কয়টা ড্র</b><input name="total" value="' . h($o['total'] ?? $p['total'] ?? $total) . '" inputmode="numeric" required></label><p class="ph">কোন মিল কত নম্বর ড্রতে উঠবে</p><div class="cells">';
  foreach ($PR as $m => $r) { $x = crowd($m, $n); $s .= '<label data-t="' . h($r['title']) . '" data-x="' . round($x, 1) . '"><b>' . bn($m) . ' মিল</b><input name="w[' . $m . ']" autocomplete="off" placeholder="ড্র নং" value="' . h($o['w'][$m] ?? implode(', ', $p['wins'][$m] ?? [])) . '"></label>'; }
  return '<div class="plan">' . $s . '</div><p class="sum" role="status"></p><small>একই মিল কয়েকবার চাইলে কমা দিন, যেমন 5, 14। ফাঁকা রাখলে সেটা উঠবে না।</small></div>';
};

if ($v === 'winners') {
  echo table(['বিজয়ী', 'পুরস্কার', 'কার্ড নম্বর', 'কোন ড্র', 'পুরস্কার দেওয়া', ''], array_map(fn($w) => ['<b class="main">' . h($w['name']) . '</b>' . phone_link($w['phone']), '<b>' . h($w['title']) . '</b><small>' . h($w['prize']) . ' ' . bn($w['matches']) . 'টি মিল</small>', '<span class="cn">' . h($w['card_no']) . '</span>', h(raffle_base($w['dt'])) . ', ড্র ' . bn(raffle_no($w['dt'])) . '<small>' . when($w['run_at'], false) . '</small>', $w['delivered'] ? tag('দেওয়া হয়েছে', 'delivered') : tag('বাকি', 'pending'),
    '<div class="ra">' . btn('given', ['id' => $w['id'], 'draw' => $w['draw_id'], 'back' => 'winners'], $w['delivered'] ? 'বাকি লিখুন' : 'দেওয়া হয়েছে লিখুন', $w['delivered'] ? 'ghost sm' : 'sm') . '</div>'], rows('SELECT w.*,d.title dt,d.run_at FROM draw_winners w JOIN draws d ON d.id=w.draw_id ORDER BY w.delivered,w.id DESC LIMIT 500')), 'এখনো কেউ জেতেনি।');
  return;
}
if ($v === 'rules') {
$has = array_column(rows('SELECT matches,title,prize FROM draw_rules'), null, 'matches');
echo '<p class="help">এখানে শুধু পুরস্কারের নাম আর কী দেওয়া হবে সেটা লিখুন। কোন ড্রতে কোনটা উঠবে সেটা প্রতিটি র‍্যাফেলের ছকে বসাবেন। যেগুলোতে নাম আছে সেগুলো কাস্টমার অ্যাপে দেখবে।</p><p class="help"><b>মিল গোনা হয় প্রথম সংখ্যা থেকে সিরিয়ালি।</b> যেমন ড্র নম্বর 12345 হলে 12399 কার্ডের ৩ মিল, আর 92345 কার্ডের ০ মিল।</p>';
echo form('rules', [], 'class="card prz"'), '<div class="pz hd"><b>মিল</b><b>পুরস্কারের নাম</b><b>কী দেওয়া হবে</b></div>';
for ($m = 10; $m >= 1; $m--) echo '<div class="pz"><b>', bn($m), '</b><input name="t[', $m, ']" value="', h($has[$m]['title'] ?? ''), '" aria-label="', bn($m), ' মিলের পুরস্কারের নাম" placeholder="নাম"><input name="z[', $m, ']" value="', h($has[$m]['prize'] ?? ''), '" aria-label="', bn($m), ' মিলে কী দেওয়া হবে" placeholder="কী দেবেন"></div>';
echo '<button>পুরস্কার সেভ করুন</button></form>';
  return;
}
echo '<div class="stats"><div><span>মোট র‍্যাফেল</span><b>', bn(count($G)), '</b></div><div><span>মোট ড্র হয়েছে</span><b>', bn($doneN), '</b></div><a href="?p=draws&v=winners"><span>মোট বিজয়ী</span><b>', bn($wc), '</b></a><a class="pool" href="?p=cards&s=live"><span>পরের ড্রতে কার্ড থাকবে</span><b>', bn($n), '</b></a></div>';
$isAdd = $old && ($old['do'] ?? '') === 'add'; $first1 = array_key_first($G); $lastTotal = $first1 !== null ? raffle_plan((string)$first1)['total'] ?? 20 : 20;
$today = bn(date('j')) . ' ' . ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][date('n') - 1] . ' ' . bn(date('Y')); if (isset($G[$today])) $today = '';
echo '<details class="card"', !$G || $isAdd ? ' open' : '', '><summary>নতুন র‍্যাফেল তৈরি করুন</summary>', form('add'), '<div class="two">', input('title', 'র‍্যাফেলের নাম', $isAdd ? $old['title'] ?? '' : $today, 'required placeholder="যেমন: জানুয়ারি মেগা র‍্যাফেল"', 'কাস্টমার অ্যাপে এই নাম দেখবে'), input('draw_date', 'তারিখ', $isAdd ? $old['draw_date'] ?? '' : date('Y-m-d'), 'type="date" required'), '</div>', $fields(null, $isAdd ? $old : [], $lastTotal), '<button>তৈরি করুন</button></form></details><p class="quick"><a target="_blank" href="stage.php">মহড়া দিয়ে নিন</a></p>';
$first = true;
foreach ($G as $base => $R) {
  $base = (string)$base; $plan = raffle_plan($base); $dn = raffle_done($base); $done = array_values(array_filter($R, fn($d) => $d['status'] === 'done')); $ready = array_values(array_filter($R, fn($d) => $d['status'] === 'ready')); $w = 0; foreach ($R as $d) $w += count($win[$d['id']] ?? []);
  echo '<details class="card raf"', $first || $ready ? ' open' : '', '><summary><div><b>', h($base), '</b><small>', $done ? 'সর্বশেষ ড্র ' . when(end($done)['run_at']) : 'তারিখ ' . when($R[0]['draw_date'], false), '</small></div><span class="cnt"><b>', bn(count($done)), '</b>বার ড্র</span><span class="cnt', $w ? ' won' : '', '"><b>', bn($w), '</b>জন বিজয়ী</span></summary>'; $first = false;
  if ($plan) {
    echo '<div class="pl"><b>ছক: মোট ', bn($plan['total']), 'টা ড্র, ', bn($dn), 'টা হয়েছে</b>'; $any = false;
    foreach ($plan['wins'] as $m => $l) if ($l) { $any = true; echo '<p>', tag(bn($m) . ' মিল'), ' ', implode(', ', array_map(fn($x) => 'ড্র ' . bn($x) . ($x <= $dn ? ' ✓' : ' (বাকি)'), $l)), '</p>'; }
    echo $any ? '' : '<p>এই র‍্যাফেলে কোনো পুরস্কার উঠবে না।</p>', '</div>';
  }
  $what = function (int $no) use ($plan) { if (!$plan) return ''; $m = plan_target($plan, $no); return $m ? 'এতে উঠবে ' . bn($m) . ' মিলের পুরস্কার' : 'এতে কেউ জিতবে না'; };
  foreach ($ready as $d) echo '<div class="next"><div><b>ড্র ', bn(raffle_no($d['title'])), ' এখনো হয়নি</b><small>', $plan ? $what(raffle_no($d['title'])) : 'আগে নিচে ছক বসান', '</small></div><a class="b" target="_blank" href="stage.php?id=', $d['id'], '">ড্র মঞ্চ খুলুন</a>', btn('del', ['id' => $d['id']], 'মুছুন', 'danger', 'এই ড্রটি মুছবেন?'), '</div>';
  foreach (array_reverse($done) as $d) {
    $l = $win[$d['id']] ?? []; echo '<div class="rnd"><div class="rn"><b>ড্র ', bn(raffle_no($d['title'])), '</b><small>', when($d['run_at']), $d['opens'] !== null && $d['opens'] > now() ? '<br><b>ফল এখনো অ্যাপে যায়নি</b>' : '', '</small></div><div class="rb">', balls($d['winning_no']), '<small>', bn($d['eligible']), 'টি কার্ডের মধ্যে</small></div><div class="rw">';
    if (!$l) echo '<b class="nowin">কেউ জেতেনি</b><small>সবচেয়ে বেশি মিলেছে ', bn($d['best']), 'টি সংখ্যা</small>';
    else { $by = []; foreach ($l as $x) $by[$x['title']][] = $x['name']; foreach ($by as $t => $ns) echo '<p>', tag((string)$t, 'delivered'), ' <b>', h(implode(', ', array_slice($ns, 0, 3))), '</b>', count($ns) > 3 ? ' ও আরও ' . bn(count($ns) - 3) . ' জন' : '', '</p>'; }
    echo '</div><div class="ra"><a class="ghost sm" href="?p=draws&id=', $d['id'], '">বিস্তারিত</a><a class="ghost sm" target="_blank" href="stage.php?id=', $d['id'], '">আবার দেখান</a>', $d['opens'] !== null && $d['opens'] > now() ? btn('open', ['id' => $d['id']], 'এখনই অ্যাপে দেখান', 'ghost sm') : '', $l ? '' : btn('del', ['id' => $d['id']], 'মুছুন', 'danger sm', 'ড্র ' . bn(raffle_no($d['title'])) . '-এর ফল মুছবেন? অ্যাপ থেকেও চলে যাবে, আর ফেরানো যাবে না।'), '</div></div>';
  }
  echo '<div class="rafoot">', !$ready && $plan && $dn < $plan['total'] ? form('again', ['base' => $base], 'class="inline" target="_blank"') . '<button>ড্র ' . bn($dn + 1) . ' করুন</button><small>' . $what($dn + 1) . '</small></form>' : (!$ready && $plan ? '<p>সব ড্র শেষ।</p>' : ''),
    '<details class="edit"', $plan ? '' : ' open', '><summary>', $plan ? 'ছক বদলান' : 'ছক বসান', '</summary>', form('plan', ['base' => $base]), $fields($plan, $old && ($old['do'] ?? '') === 'plan' && ($old['base'] ?? '') === $base ? $old : [], max(20, $dn)), '<button>ছক সেভ করুন</button></form></details>', '<details class="more"><summary>নাম বদলান বা মুছুন</summary>', form('rename', ['base' => $base], 'class="find"'), input('title', 'নতুন নাম', $base, 'required'), '<button>নাম বদলান</button></form>', $w ? '<p><small>এই র‍্যাফেলে বিজয়ী আছে। মুছতে হলে পাতার একদম নিচে যান।</small></p>' : btn('delall', ['base' => $base], 'পুরো র‍্যাফেল মুছুন', 'danger', '"' . $base . '" র‍্যাফেল ও এর সব ড্রয়ের ফল মুছবেন? অ্যাপ থেকেও চলে যাবে, আর ফেরানো যাবে না।'), '</details></div></details>';
}
echo $G ? '' : none('এখনো কোনো র‍্যাফেল নেই। ওপরে একটা নাম দিয়ে শুরু করুন।');
$lv = (int)val('SELECT COUNT(*) FROM lives'); $due = (int)val('SELECT COUNT(*) FROM draw_winners WHERE delivered=0'); $bad = $old && ($old['do'] ?? '') === 'reset';
if ($all || $lv) {
  $o = $bad ? $old : ['which' => 'all', 'videos' => '1']; $opt = ['all' => 'সব র‍্যাফেল']; foreach ($G as $base => $R) $opt['r:' . $base] = 'শুধু "' . $base . '"';
  echo '<details class="card warn" style="margin-top:24px"', $bad ? ' open' : '', '><summary>আগের লাকি ড্র মুছে শুরু থেকে শুরু করুন</summary><p>মুছে যাবে ড্রয়ের ফল আর বিজয়ীর তালিকা, প্যানেল ও অ্যাপ দুই জায়গা থেকেই। এখন আছে <b>', bn(count($all)), 'টি ড্র আর ', bn($wc), ' জন বিজয়ী</b>।</p>',
    $due ? '<p><b>' . bn($due) . ' জনের পুরস্কার দেওয়া এখনো বাকি লেখা আছে।</b> মুছলে তাদের নাম আর নম্বর এখানে পাবেন না।</p>' : '', '<p>কুপন, কাস্টমারের কার্ড, অর্ডার আর পয়েন্ট থেকে যাবে। আগে জেতা কার্ডগুলো আবার ড্রতে অংশ নিতে পারবে।</p>',
    form('reset', [], 'data-confirm="ড্রয়ের ফল ও বিজয়ীর তালিকা মুছে যাবে। প্যানেল থেকে আর ফেরানো যাবে না। মুছবেন?"'), select('which', 'কোনটা মুছবেন', $opt, $o['which'] ?? 'all'),
    '<label class="chk"><input type="checkbox" name="keep" value="1"', !empty($o['keep']) ? ' checked' : '', '><span>র‍্যাফেলের নাম আর ছক রেখে দিন, শুধু আবার ড্র ১ থেকে শুরু হোক</span></label>',
    $lv ? '<label class="chk"><input type="checkbox" name="videos" value="1"' . (!empty($o['videos']) ? ' checked' : '') . '><span>লাইভ ভিডিওগুলোও মুছুন (' . bn($lv) . 'টি)। শুধু "সব র‍্যাফেল" বাছলে মুছবে।</span></label>' : '',
    input('pass', 'আপনার অ্যাডমিন পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'), '<button class="danger">লাকি ড্র মুছুন</button></form></details>';
}
