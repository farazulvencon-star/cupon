<?php
// প্রতিদিন তারিখের নামে একটা ড্র। draws.target = শুরু থেকে সর্বোচ্চ কয়টি সংখ্যা মিলবে; ড্রয়ের আগে শুধু এই প্যানেলেই দেখা যায়।
$TXT = ['draw_how_t' => 60, 'draw_how' => 1500, 'draw_prize_t' => 60, 'draw_prize' => 5000, 'draw_terms_t' => 60, 'draw_terms' => 5000];
if ($do === 'add') { $t = new_draw(post('draw_date'), draw_target(post('target'))); logit("নতুন ড্র: $t, " . bn(en(post('target'))) . ' মিল'); flash($t . ' তারিখের ড্র তৈরি হয়েছে।'); go('?p=draws'); }
if ($do === 'target') {
  $d = row('SELECT * FROM draws WHERE id=?', [(int)post('id')]); if (!$d) throw new UserError('ড্র পাওয়া যায়নি।'); $x = draw_target(post('target'));
  if ($d['status'] !== 'ready') throw new UserError('এই ড্র হয়ে গেছে, আর বদলানো যাবে না।'); q("UPDATE draws SET target=? WHERE id=? AND status='ready'", [$x, $d['id']]);
  logit('ড্রয়ের মিল বদল: ' . $d['title'] . ', ' . bn($x)); flash('সেভ হয়েছে।'); go('?p=draws');
}
if ($do === 'text') {
  $v = []; foreach ($TXT as $k => $max) $v[$k] = str_replace("\r", '', text(str_replace("\r\n", "\n", post($k)), $max));
  tx(function () use ($v) { foreach ($v as $k => $x) q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $x]); }); logit('লাকি ড্রয়ের লেখা বদলেছে'); flash('সেভ হয়েছে। অ্যাপেও বদলে গেছে।'); go('?p=draws&v=text');
}
if ($do === 'del') { // কারও মিলেছে এমন ড্র ভুলে মোছা যায় না
  $d = row('SELECT * FROM draws WHERE id=?', [(int)post('id')]); if (!$d) throw new UserError('ড্র পাওয়া যায়নি।');
  tx(function () use ($d) { if (val('SELECT COUNT(*) FROM draw_winners WHERE draw_id=?', [$d['id']])) throw new UserError('এই ড্রতে মিলের হিসাব আছে। মুছতে হলে পাতার নিচে "আগের লাকি ড্র মুছুন" ব্যবহার করুন।'); q('DELETE FROM draws WHERE id=?', [$d['id']]); });
  logit('ড্র মুছেছে: ' . $d['title']); flash('ড্র মুছে গেছে।'); go('?p=draws');
}
if ($do === 'reset') { // মিলের হিসাবসহ মোছা: পাসওয়ার্ড লাগে, আগে ব্যাকআপ থাকে
  $key = 'reset:' . $me['id']; throttle_check($key, 5, 30);
  if (!password_verify(post('pass'), (string)val('SELECT pass FROM admins WHERE id=?', [$me['id']]))) { throttle_hit($key); throw new UserError('পাসওয়ার্ড ঠিক নেই। কিছুই মোছা হয়নি।'); }
  $which = post('which'); if ($which !== 'all' && !str_starts_with($which, 'r:')) throw new UserError('কোনটা মুছবেন বেছে নিন।'); $b = $which === 'all' ? '' : substr($which, 2); if ($which !== 'all' && $b === '') throw new UserError('ড্র পাওয়া যায়নি।');
  $r = reset_draws($b, post('videos') === '1');
  logit('লাকি ড্র মুছে নতুন শুরু: ' . ($b === '' ? 'সব' : $b) . ", {$r['draws']}টি ড্র, {$r['winners']}টি মিলের হিসাব" . ($r['videos'] ? ", {$r['videos']}টি ভিডিও" : '') . ', ব্যাকআপ ' . $r['file']);
  flash(bn($r['draws']) . 'টি ড্র মুছে গেছে' . ($r['videos'] ? ', ' . bn($r['videos']) . 'টি ভিডিওও' : '') . '।'); go('?p=draws');
}
if ($do === 'open') { open_draw((int)post('id')); logit('ড্রয়ের ফল অ্যাপে দেখানো হয়েছে: #' . (int)post('id')); flash('ফল এখন অ্যাপে দেখা যাবে।'); go('?p=draws'); }

$name = fn(string $t) => raffle_no($t) > 1 ? raffle_base($t) . ', ড্র ' . bn(raffle_no($t)) : $t; // আগের "Bg (২)" ধরনের নাম
$list = fn(array $l) => table(['নাম', 'মিল', 'কার্ড নম্বর', 'কোন ড্র'], array_map(fn($w) => ['<b class="main">' . h($w['name']) . '</b>' . phone_link($w['phone']), '<b>' . bn($w['matches']) . 'টি</b>' . ($w['prize'] !== '' ? '<small>' . h($w['prize']) . '</small>' : ''), '<span class="cn">' . h($w['card_no']) . '</span>', '<a href="?p=draws&id=' . $w['draw_id'] . '">' . h($name($w['dt'])) . '</a><small>' . when($w['run_at'], false) . '</small>'], $l), 'এখনো কোনো ড্রতে কারও মেলেনি।');
$WQ = 'SELECT w.*,d.title dt,d.run_at FROM draw_winners w JOIN draws d ON d.id=w.draw_id ';
if ($id = (int)get('id')) {
  $d = row('SELECT * FROM draws WHERE id=?', [$id]); if (!$d || $d['status'] !== 'done') go('?p=draws');
  $title = $name($d['title']); $c = (int)val('SELECT COUNT(*) FROM draw_winners WHERE draw_id=?', [$id]);
  echo '<p class="crumb"><a href="?p=draws">সব ড্র</a></p><div class="card win"><span>ড্র নম্বর</span><strong>', h($d['winning_no']), '</strong><small>', bn($d['eligible']), 'টি কার্ডের মধ্যে, ', when($d['run_at']), '</small></div>';
  if (!$c) { echo none($d['best'] ? 'সবচেয়ে বেশি মিল ছিল ' . bn($d['best']) . 'টি।' : 'এই ড্রতে কারও প্রথম সংখ্যাও মেলেনি।'); return; }
  [$lim, $pg] = pager($c, ['p' => 'draws', 'id' => $id]); echo '<h2>সবচেয়ে বেশি মিলেছে: ', bn($c), 'টি কার্ড</h2>', $list(rows($WQ . "WHERE w.draw_id=? ORDER BY w.matches DESC,w.id$lim", [$id])), $pg;
  return;
}

$v = get('v'); if (!in_array($v, ['winners', 'text'], true)) $v = '';
$dn = (int)val("SELECT COUNT(*) FROM draws WHERE status='done'"); $rn = (int)val("SELECT COUNT(*) FROM draws WHERE status='ready'"); $wc = (int)val('SELECT COUNT(*) FROM draw_winners');
echo tabs(['' => ['ড্র', $dn + $rn], 'winners' => ['যাদের মিলেছে', $wc], 'text' => ['অ্যাপের লেখা']], $v, 'v', ['p' => 'draws']);

if ($v === 'winners') { [$lim, $pg] = pager($wc, ['p' => 'draws', 'v' => 'winners']); echo $list(rows($WQ . "ORDER BY w.id DESC$lim")), $pg; return; }
if ($v === 'text') {
  $g = fn($k) => $old && ($old['do'] ?? '') === 'text' ? (string)($old[$k] ?? '') : setting($k); $ar = fn($k, $l, $r, $h) => str_replace('rows="3"', 'rows="' . $r . '"', area($k, $l, $g($k), $h));
  echo '<p class="help">এই লেখাগুলো অ্যাপের লাকি ড্র পাতায় দেখা যায়। পুরস্কার কী, কয়জনের মিললে কে পাবে, সব এখানে নিজের মতো লিখুন।</p>', form('text', [], 'class="card"'),
    '<h3>পুরস্কার</h3>', input('draw_prize_t', 'শিরোনাম', $g('draw_prize_t'), 'maxlength="60"'), $ar('draw_prize', 'লেখা', 7, 'ফাঁকা রাখলে এই অংশ অ্যাপে দেখা যাবে না'), '<hr>',
    '<h3>কীভাবে মিলবে</h3>', input('draw_how_t', 'শিরোনাম', $g('draw_how_t'), 'maxlength="60"'), $ar('draw_how', 'ধাপগুলো', 6, 'প্রতি লাইনে একটা ধাপ। ":" চিহ্নের আগের অংশ মোটা অক্ষরে দেখাবে।'), '<hr>',
    '<h3>ড্রয়ের নিয়ম</h3>', input('draw_terms_t', 'শিরোনাম', $g('draw_terms_t'), 'maxlength="60"'), $ar('draw_terms', 'লেখা', 8, 'কে অংশ নিতে পারবে, একাধিক জনের মিললে কী হবে, পুরস্কার কবে ও কীভাবে নিতে হবে। ফাঁকা রাখলে দেখা যাবে না।'),
    '<button>সেভ করুন</button></form><div class="card"><h3>কাস্টমারকে যা জানানো দরকার</h3><p>কয়টি সংখ্যা মিলবে তা দোকান আগে ঠিক করে, কোন কার্ড মিলবে তা লটারিতে ঠিক হয়।</p><p class="mute">কথাটা অ্যাপে কোথাও লেখা না থাকলে ওপরের নিয়মে লিখে দিন। এর উল্টো কিছু লিখবেন না, যেমন "নম্বর পুরোপুরি মেশিন থেকে আসে"।</p></div>';
  return;
}

$n = pool_count(); $can = match_options(); $no = array_keys(array_filter($can, fn($x) => $x === null));
$pick = function ($cur) use ($can): string {
  $s = '<label class="f"><span>কয়টা সংখ্যা মিলবে</span><select name="target" required>' . ($cur === null || $cur === '' ? '<option value="">বেছে নিন</option>' : '');
  foreach ($can as $t => $out) { $ok = $out !== null; $s .= '<option value="' . $t . '"' . ($cur !== null && (string)$cur === (string)$t ? ' selected' : '') . ($ok ? '' : ' disabled') . '>' . bn($t) . ($t === 0 ? ' (কারও মিলবে না)' : ($t === 10 ? ' (সব সংখ্যা)' : '')) . ($ok ? ($out ? ' (' . bn($out) . 'টি কার্ড বাদ থাকবে)' : '') : ' (বাছা যাবে না)') . '</option>'; }
  return $s . '</select></label>';
};
echo '<div class="stats"><div><span>মোট ড্র হয়েছে</span><b>', bn($dn), '</b></div><a class="pool" href="?p=cards&s=live"><span>পরের ড্রতে কার্ড থাকবে</span><b>', bn($n), '</b></a></div>';
$isAdd = $old && ($old['do'] ?? '') === 'add'; $day = date('Y-m-d'); while (raffle_rows(draw_name($day))) $day = date('Y-m-d', strtotime($day . ' +1 day'));
echo '<div class="card"><h3>নতুন ড্র তৈরি করুন</h3>', form('add'), '<div class="two">', input('draw_date', 'তারিখ', $isAdd ? $old['draw_date'] ?? '' : $day, 'type="date" min="' . date('Y-m-d') . '" required', 'অ্যাপে এই তারিখটাই ড্রয়ের নাম। একদিনে একটা ড্র।'), $pick($isAdd ? $old['target'] ?? '' : null), '</div><button>তৈরি করুন</button></form>',
  '<p class="mute">যে সংখ্যাই বাছুন, শুধু একজনের ততটা মিলবে। কে, সেটা লটারিতে ঠিক হয়।', $no ? ' ' . implode(', ', array_map(fn($x) => bn($x), $no)) . ' বাছা যায় না, কারণ তাতে একাধিক জনের মিলতে পারে।' : '', array_filter($can) ? ' "বাদ থাকবে" মানে আগের নিয়মে দেওয়া কিছু কার্ডের শুরু অন্য কার্ডের সঙ্গে মিলে যায়, তাই ওই ড্রয়ের লটারিতে ওগুলো উঠবে না।' : '', '</p>', '</div><p class="quick"><a target="_blank" href="stage.php">মহড়া দিয়ে নিন</a></p>';

$ready = rows("SELECT * FROM draws WHERE status='ready' ORDER BY draw_date,id"); if ($ready) echo '<h2>সামনের ড্র</h2>';
foreach ($ready as $d) {
  $x = $d['target']; echo '<div class="card nxt"><div class="nh"><b>', h($name($d['title'])), '</b><small>', $x === null ? 'কয়টা মিলবে এখনো বাছা হয়নি' : ($x == 0 ? 'কারও মিলবে না' : 'একজনের ' . bn($x) . 'টা মিলবে'), $x !== null && $can[(int)$x] === null ? '<br><b class="badt">এখন আর সম্ভব নয়, অন্য সংখ্যা বাছুন</b>' : '', '</small></div>',
    form('target', ['id' => $d['id']], 'class="find"'), $pick($x), '<button class="ghost">বদলান</button></form><div class="ra">', $x !== null ? '<a class="b" target="_blank" href="stage.php?id=' . $d['id'] . '">ড্র মঞ্চ খুলুন</a>' : '', btn('del', ['id' => $d['id']], 'মুছুন', 'danger', 'এই ড্রটি মুছবেন?'), '</div></div>';
}
[$lim, $pg] = pager($dn, ['p' => 'draws'], 30); $done = rows("SELECT * FROM draws WHERE status='done' ORDER BY run_at DESC,id DESC$lim");
echo '<h2>হয়ে যাওয়া ড্র</h2>', $done ? '<div class="card raf dl">' : none('এখনো কোনো ড্র হয়নি।');
foreach ($done as $d) {
  $c = (int)val('SELECT COUNT(*) FROM draw_winners WHERE draw_id=?', [$d['id']]); $hold = $d['opens'] !== null && $d['opens'] > now();
  echo '<div class="rnd"><div class="rn"><b>', h($name($d['title'])), '</b><small>', when($d['run_at']), $hold ? '<br><b>ফল এখনো অ্যাপে যায়নি</b>' : '', '</small></div><div class="rb">', balls($d['winning_no']), '<small>', bn($d['eligible']), 'টি কার্ডের মধ্যে</small></div><div class="rw"><b', $c ? '' : ' class="nowin"', '>', $d['best'] ? 'সর্বোচ্চ ' . bn($d['best']) . 'টি মিলেছে' : 'কারও মেলেনি', '</b>', $c ? '<small>' . bn($c) . 'টি কার্ড</small>' : '',
    '</div><div class="ra"><a class="ghost sm" href="?p=draws&id=', $d['id'], '">বিস্তারিত</a><a class="ghost sm" target="_blank" href="stage.php?id=', $d['id'], '">আবার দেখান</a>', $hold ? btn('open', ['id' => $d['id']], 'এখনই অ্যাপে দেখান', 'ghost sm') : '', $c ? '' : btn('del', ['id' => $d['id']], 'মুছুন', 'danger sm', $name($d['title']) . ' ড্রয়ের ফল মুছবেন? অ্যাপ থেকেও চলে যাবে, আর ফেরানো যাবে না।'), '</div></div>';
}
echo $done ? '</div>' : '', $pg;

$lv = (int)val('SELECT COUNT(*) FROM lives'); $bad = $old && ($old['do'] ?? '') === 'reset';
if ($dn + $rn || $lv) {
  $o = $bad ? $old : ['which' => 'all', 'videos' => '1']; $opt = ['all' => 'সব ড্র']; foreach (rows('SELECT title FROM draws ORDER BY id DESC') as $d) $opt['r:' . raffle_base($d['title'])] = 'শুধু "' . raffle_base($d['title']) . '"';
  echo '<details class="card warn" style="margin-top:24px"', $bad ? ' open' : '', '><summary>আগের লাকি ড্র মুছুন</summary><p>ড্রয়ের ফল আর কাদের মিলেছিল সেই তালিকা প্যানেল ও অ্যাপ দুই জায়গা থেকেই মুছে যাবে। এখন আছে <b>', bn($dn + $rn), 'টি ড্র</b>।</p><p>কুপন, কাস্টমারের কার্ড, অর্ডার আর পয়েন্ট থেকে যাবে।</p>',
    form('reset', [], 'data-confirm="ড্রয়ের ফল মুছে যাবে। প্যানেল থেকে আর ফেরানো যাবে না। মুছবেন?"'), select('which', 'কোনটা মুছবেন', $opt, $o['which'] ?? 'all'),
    $lv ? '<label class="chk"><input type="checkbox" name="videos" value="1"' . (!empty($o['videos']) ? ' checked' : '') . '><span>লাইভ ভিডিওগুলোও মুছুন (' . bn($lv) . 'টি)। শুধু "সব ড্র" বাছলে মুছবে।</span></label>' : '',
    input('pass', 'আপনার অ্যাডমিন পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'), '<button class="danger">লাকি ড্র মুছুন</button></form></details>';
}
