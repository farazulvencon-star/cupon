<?php
if ($do === 'save') {
  $v = [text(post('name'), 80, 'ক্যাটাগরির নাম লিখুন।'), min((int)digits(post('sort')), 999999), post('active') ? 1 : 0]; $id = (int)post('id');
  $id ? q('UPDATE categories SET name=?,sort=?,active=? WHERE id=?', [...$v, $id]) : q('INSERT INTO categories (name,sort,active) VALUES (?,?,?)', $v);
  flash('ক্যাটাগরি সেভ হয়েছে।'); go('?p=categories');
}
if ($do === 'del') { q('DELETE FROM categories WHERE id=?', [(int)post('id')]); flash('ক্যাটাগরি মুছে গেছে।'); go('?p=categories'); }
$row = fn($c) => form('save', ['id' => $c['id'] ?? 0]) . input('name', 'নাম', $c['name'] ?? '', 'required') . '<div class="two">' . input('sort', 'ক্রম', $c['sort'] ?? '', 'inputmode="numeric"') . check('active', 'অ্যাপে দেখাও', (bool)($c['active'] ?? 1)) . '</div><button>সেভ করুন</button></form>';
echo '<div class="card"><h3>নতুন ক্যাটাগরি</h3>', $row([]), '</div>';
foreach (rows('SELECT c.*,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) n FROM categories c ORDER BY sort,id') as $c)
  echo '<details class="card"><summary><b>', h($c['name']), '</b> <small>', bn($c['n']), 'টি প্রোডাক্ট', $c['active'] ? '' : ', লুকানো', '</small></summary>', $row($c), btn('del', ['id' => $c['id']], 'মুছুন', 'danger', 'ক্যাটাগরি মুছবেন? প্রোডাক্টগুলো থেকে যাবে, শুধু ক্যাটাগরি ছাড়া।'), '</details>';
