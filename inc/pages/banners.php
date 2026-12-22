<?php
if ($do === 'add') {
  $t = text(post('title'), 120); $i = upload('image', 1200); if (!$i) throw new UserError('ব্যানারের ছবি দিন।');
  q('INSERT INTO banners (title,image,sort) VALUES (?,?,?)', [$t, $i, min((int)digits(post('sort')), 999999)]); flash('ব্যানার যোগ হয়েছে।'); go('?p=banners');
}
if ($do === 'toggle') { q('UPDATE banners SET active=1-active WHERE id=?', [(int)post('id')]); go('?p=banners'); }
if ($do === 'del') { $b = row('SELECT * FROM banners WHERE id=?', [(int)post('id')]); if ($b) { q('DELETE FROM banners WHERE id=?', [$b['id']]); drop_image($b['image']); } flash('ব্যানার মুছে গেছে।'); go('?p=banners'); }
echo form('add', [], 'enctype="multipart/form-data" class="card"'), '<h3>নতুন ব্যানার</h3><label class="f"><span>ছবি</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><small>চওড়া ছবি দিন, যেমন ১২০০ × ৪০০</small></label>', input('title', 'ছবির বর্ণনা', $old['title'] ?? '', '', 'ছবি না দেখা গেলে এটা দেখাবে'), input('sort', 'ক্রম', '', 'inputmode="numeric"'), '<button>যোগ করুন</button></form>';
$l = rows('SELECT * FROM banners ORDER BY sort,id'); echo $l ? '' : none('এখনো কোনো ব্যানার নেই।');
foreach ($l as $b) echo '<div class="card"><img class="wide" src="../media.php?f=', h($b['image']), '" alt="', h($b['title']), '"><div class="acts">', btn('toggle', ['id' => $b['id']], $b['active'] ? 'লুকান' : 'দেখান'), btn('del', ['id' => $b['id']], 'মুছুন', 'danger', 'ব্যানারটি মুছবেন?'), '</div></div>';
