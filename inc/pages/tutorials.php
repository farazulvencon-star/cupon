<?php
if ($do === 'save') {
  $id = (int)post('id'); $yt = youtube_id(post('link')); if ($yt === '') throw new UserError('ইউটিউব ভিডিওর লিংক দিন। যেমন: https://youtu.be/...');
  $v = [$yt, text(post('title'), 120, 'টিউটোরিয়ালের নাম লিখুন।'), text(post('about'), 300), min((int)digits(post('sort')), 999999), post('active') ? 1 : 0];
  if ($id) q('UPDATE tutorials SET yt=?,title=?,about=?,sort=?,active=? WHERE id=?', [...$v, $id]);
  else { if (post('sort') === '') $v[3] = 1 + (int)val('SELECT COALESCE(MAX(sort),0) FROM tutorials'); q('INSERT INTO tutorials (yt,title,about,sort,active,created_at) VALUES (?,?,?,?,?,?)', [...$v, now()]); }
  if (!$id && $v[4] && post('tell') && setting('on_tutorial') === '1') notify(null, 'নতুন টিউটোরিয়াল', $v[1] . '। ভিডিও দেখতে চাপুন।', 'tutorials');
  logit('টিউটোরিয়াল: ' . $v[1]); flash('টিউটোরিয়াল সেভ হয়েছে।'); go('?p=tutorials');
}
if ($do === 'del') { $t = row('SELECT * FROM tutorials WHERE id=?', [(int)post('id')]); if ($t) { q('DELETE FROM tutorials WHERE id=?', [$t['id']]); logit('টিউটোরিয়াল মুছেছে: ' . $t['title']); flash('টিউটোরিয়াল মুছে গেছে। ইউটিউবে থেকে যাবে।'); } go('?p=tutorials'); }
$oid = isset($old['link']) ? (int)($old['id'] ?? 0) : -1;
$f = function (array $c) use ($old, $oid): string {
  $id = (int)($c['id'] ?? 0); $c += ['link' => isset($c['yt']) ? 'https://youtu.be/' . $c['yt'] : '', 'active' => 1]; if ($oid === $id) { $c = $old + $c; $c['active'] = isset($old['active']); }
  return form('save', ['id' => $id]) . input('title', 'টিউটোরিয়ালের নাম', $c['title'] ?? '', 'required placeholder="যেমন: কীভাবে কুপন অ্যাক্টিভ করবেন"') . input('link', 'ইউটিউব লিংক', $c['link'], 'required placeholder="https://youtu.be/..." inputmode="url"') . input('about', 'ছোট করে কিছু লেখা', $c['about'] ?? '', '', 'না দিলেও চলবে')
    . '<div class="two">' . input('sort', 'ক্রম (ছোট সংখ্যা আগে)', $c['sort'] ?? '', 'inputmode="numeric"', $id ? '' : 'ফাঁকা রাখলে সবার শেষে বসবে') . check('active', 'অ্যাপে দেখাও', (bool)$c['active']) . '</div>' . ($id ? '' : check('tell', 'সবাইকে নোটিফিকেশন পাঠাও', false)) . '<button>' . ($id ? 'সেভ করুন' : 'টিউটোরিয়াল যোগ করুন') . '</button></form>';
};
if (setting('on_tutorial') !== '1') echo '<p class="flash bad">অ্যাপ কন্ট্রোলে টিউটোরিয়াল বন্ধ আছে, তাই অ্যাপে দেখাচ্ছে না।</p>';
echo '<p class="help">এখানে যত খুশি ভিডিও দিন। অ্যাপের হোম পাতায় <b>টিউটোরিয়াল</b> বাটনে চাপলে সব ভিডিও একসঙ্গে দেখা যাবে, অ্যাপের ভেতরেই চলবে।</p><div class="card"><h3>নতুন টিউটোরিয়াল</h3>', $f([]), '<small style="margin-top:8px">ইউটিউবে ভিডিওটা পাবলিক বা আনলিস্টেড রাখুন, আর "Allow embedding" চালু রাখুন।</small></div>';
$l = rows('SELECT * FROM tutorials ORDER BY sort,id'); echo '<h2>সব টিউটোরিয়াল (', bn(count($l)), ')</h2>', $l ? '' : none('এখনো কোনো টিউটোরিয়াল দেওয়া হয়নি।');
foreach ($l as $c) echo '<details class="card"', $oid === (int)$c['id'] ? ' open' : '', '><summary><b>', h($c['title']), '</b> <small>', $c['active'] ? 'ক্রম ' . bn($c['sort']) : 'লুকানো আছে', '</small></summary><p><a target="_blank" rel="noopener" href="https://youtu.be/', h($c['yt']), '">ইউটিউবে দেখুন</a></p>', $f($c), btn('del', ['id' => $c['id']], 'মুছুন', 'danger', 'টিউটোরিয়ালটি মুছবেন?'), '</details>';
