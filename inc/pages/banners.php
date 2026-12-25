<?php
$LINKS = ['' => 'কোথাও না', 'coupon' => 'কুপন পাতা', 'draws' => 'লাকি ড্র', 'sellers' => 'সেলার রেজিস্ট্রেশন', 'tutorials' => 'টিউটোরিয়াল', 'fb' => 'ফেসবুক পেজ']; foreach (rows('SELECT id,name FROM categories ORDER BY sort,id') as $x) $LINKS['cat:' . $x['id']] = 'ক্যাটাগরি: ' . $x['name']; foreach (rows('SELECT id,name FROM products ORDER BY sort,id LIMIT 300') as $x) $LINKS['pro:' . $x['id']] = 'প্রোডাক্ট: ' . $x['name'];
$ARTS = ['gift' => 'উপহার ও কুপন', 'combo' => 'কম্বো প্যাক', 'kitchen' => 'মসলা ও তেল', 'clean' => 'ঘর পরিষ্কার', 'soap' => 'সাবান', 'cash' => 'টাকা ও পার্সেল', '' => 'আঁকা ছবি ছাড়া'];
if ($do === 'save') {
  $id = (int)post('id'); $b = $id ? row('SELECT * FROM banners WHERE id=?', [$id]) : null; if ($id && !$b) throw new UserError('ব্যানার পাওয়া যায়নি।');
  $t = text(post('title'), 120, 'ব্যানারের লেখা দিন।'); $c = post('color'); if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $c)) $c = '#D80100';
  $new = upload('image', 1200); $img = $new ?: (post('noimg') ? '' : ($b['image'] ?? ''));
  $v = [$t, text(post('sub'), 160), $c, isset($ARTS[post('art')]) ? post('art') : '', isset($LINKS[post('link')]) ? post('link') : '', $img, min((int)digits(post('sort')), 999999)];
  if ($b) { q('UPDATE banners SET title=?,sub=?,color=?,art=?,link=?,image=?,sort=? WHERE id=?', [...$v, $id]); if ($b['image'] !== '' && $b['image'] !== $img) drop_image($b['image']); }
  else q('INSERT INTO banners (title,sub,color,art,link,image,sort) VALUES (?,?,?,?,?,?,?)', $v);
  logit(($b ? 'ব্যানার বদল: ' : 'নতুন ব্যানার: ') . $t); flash($b ? 'ব্যানার সেভ হয়েছে।' : 'ব্যানার যোগ হয়েছে।'); go('?p=banners');
}
if ($do === 'toggle') { q('UPDATE banners SET active=1-active WHERE id=?', [(int)post('id')]); go('?p=banners'); }
if ($do === 'del') { $b = row('SELECT * FROM banners WHERE id=?', [(int)post('id')]); if ($b) { q('DELETE FROM banners WHERE id=?', [$b['id']]); if ($b['image'] !== '') drop_image($b['image']); } flash('ব্যানার মুছে গেছে।'); go('?p=banners'); }

$l = rows('SELECT * FROM banners ORDER BY sort,id');
$form = function (array $b) use ($LINKS, $ARTS, $old): string {
  $id = $b['id'] ?? 0; $o = $old && (int)($old['id'] ?? 0) === (int)$id && isset($old['title']) ? $old : $b; $img = $b['image'] ?? '';
  return form('save', ['id' => $id], 'enctype="multipart/form-data" class="bform" data-image="' . h($img) . '"')
    . '<div class="bprev" aria-hidden="true"></div>' . input('title', 'বড় লেখা', $o['title'] ?? '', 'maxlength="120" required') . input('sub', 'ছোট লেখা', $o['sub'] ?? '', 'maxlength="160"')
    . '<div class="two">' . input('color', 'রং', $o['color'] ?? '#D80100', 'type="color"') . select('art', 'আঁকা ছবি', $ARTS, $o['art'] ?? 'gift') . '</div>'
    . '<div class="two">' . select('link', 'চাপলে কোথায় যাবে', $LINKS, $o['link'] ?? '') . input('sort', 'ক্রম (ছোট সংখ্যা আগে)', $o['sort'] ?? '', 'inputmode="numeric"') . '</div>'
    . '<label class="f"><span>নিজের ছবি দিতে চাইলে</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>মাপ ১২০০ × ৬৪০। ছবি দিলে ওপরের লেখা আর রং দেখাবে না, শুধু ছবিটা দেখাবে।</small></label>'
    . ($img !== '' ? '<label class="chk"><input type="checkbox" name="noimg" value="1"> ছবি সরিয়ে লেখা দেখান</label>' : '') . '<button>' . ($id ? 'সেভ করুন' : 'যোগ করুন') . '</button></form>';
};
echo '<details class="card"', !$l || $old && !(int)($old['id'] ?? 0) && isset($old['title']) ? ' open' : '', '><summary>নতুন ব্যানার যোগ করুন</summary>', $form([]), '</details>', $l ? '' : none('এখনো কোনো ব্যানার নেই।');
foreach ($l as $b) echo '<div class="card ban', $b['active'] ? '' : ' off', '"><div class="bshow" data-b="', h(json_encode(array_intersect_key($b, array_flip(['title', 'sub', 'color', 'art', 'image', 'link'])), JSON_UNESCAPED_UNICODE)), '"></div><small>', $b['active'] ? '' : '<b>লুকানো আছে।</b> ', 'চাপলে যাবে: ', h($LINKS[$b['link']] ?? 'কোথাও না'), '</small>',
  '<details', $old && (int)($old['id'] ?? 0) === (int)$b['id'] && isset($old['title']) ? ' open' : '', '><summary>এডিট করুন</summary>', $form($b), '</details><div class="acts">', btn('toggle', ['id' => $b['id']], $b['active'] ? 'লুকান' : 'দেখান'), btn('del', ['id' => $b['id']], 'মুছুন', 'danger', 'ব্যানারটি মুছবেন?'), '</div></div>';
