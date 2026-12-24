<?php
if ($do === 'save') {
  $id = (int)post('id'); $day = post('day'); if (!preg_match('/^\d{4}-\d\d-\d\d$/D', $day) || date('Y-m-d', (int)strtotime($day)) !== $day) throw new UserError('তারিখ দিন।');
  $yt = youtube_id(post('link')); if ($yt === '') throw new UserError('ইউটিউবের ভিডিও বা লাইভের লিংক দিন। যেমন: https://www.youtube.com/live/...');
  $t = text(post('title'), 120);
  $id ? q('UPDATE lives SET day=?,yt=?,title=? WHERE id=?', [$day, $yt, $t, $id]) : q('INSERT INTO lives (day,yt,title,created_at) VALUES (?,?,?,?)', [$day, $yt, $t, now()]);
  if (!$id && post('tell')) notify(null, 'ড্রয়ের লাইভ ভিডিও', ($t !== '' ? $t : bn(date('d/m/Y', strtotime($day))) . ' তারিখের ড্র') . ' দেখতে চাপুন।', 'winners');
  logit('লাইভ ভিডিও: ' . $day . ' ' . $yt); flash('ভিডিও সেভ হয়েছে। অ্যাপের উইনার লিস্টে দেখা যাবে।'); go('?p=lives');
}
if ($do === 'del') { q('DELETE FROM lives WHERE id=?', [(int)post('id')]); logit('লাইভ ভিডিও মুছেছে'); flash('ভিডিও অ্যাপ থেকে সরে গেছে। ইউটিউবে থেকে যাবে।'); go('?p=lives'); }
$oid = isset($old['link']) ? (int)($old['id'] ?? 0) : -1;
$f = function (array $c) use ($old, $oid): string {
  $id = (int)($c['id'] ?? 0); $c += ['link' => isset($c['yt']) ? 'https://youtu.be/' . $c['yt'] : '']; if ($oid === $id) $c = $old + $c;
  return form('save', ['id' => $id]) . input('link', 'ইউটিউব লিংক', $c['link'], 'required placeholder="https://www.youtube.com/live/..." inputmode="url"') . '<div class="two">' . input('day', 'কোন দিনের ড্র', $c['day'] ?? date('Y-m-d'), 'type="date" required') . input('title', 'ভিডিওর নাম', $c['title'] ?? '', '', 'না দিলেও চলবে') . '</div>' . ($id ? '' : check('tell', 'সবাইকে নোটিফিকেশন পাঠাও', false)) . '<button>' . ($id ? 'সেভ করুন' : 'ভিডিও যোগ করুন') . '</button></form>';
};
echo '<p class="help">প্রতিদিনের লাইভের লিংক এখানে দিন। অ্যাপের <b>উইনার লিস্টে</b> সেই দিনের বিজয়ীদের ওপরে ভিডিওটা বসবে, কাস্টমার অ্যাপের ভেতরেই দেখতে পারবে। লাইভ চলার সময়ও লিংক দেওয়া যায়।</p><div class="card"><h3>নতুন ভিডিও</h3>', $f([]), '<small style="margin-top:8px">ইউটিউবে ভিডিওটা পাবলিক বা আনলিস্টেড রাখুন, আর "Allow embedding" চালু রাখুন। নইলে অ্যাপের ভেতরে চলবে না।</small></div><h2>সব ভিডিও</h2>';
[$lim, $pg] = pager((int)val('SELECT COUNT(*) FROM lives'), ['p' => 'lives'], 30); $l = rows("SELECT * FROM lives ORDER BY day DESC,id DESC$lim"); if (!$l) echo none('এখনো কোনো ভিডিও দেওয়া হয়নি।');
foreach ($l as $c) echo '<details class="card"', $oid === (int)$c['id'] ? ' open' : '', '><summary><b>', when($c['day'], false), '</b> <small>', h($c['title'] !== '' ? $c['title'] : 'youtu.be/' . $c['yt']), '</small></summary><p><a target="_blank" rel="noopener" href="https://youtu.be/', h($c['yt']), '">ইউটিউবে দেখুন</a></p>', $f($c), btn('del', ['id' => $c['id']], 'অ্যাপ থেকে সরান', 'danger', 'ভিডিওটি অ্যাপ থেকে সরাবেন?'), '</details>';
echo $pg;
