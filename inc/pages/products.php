<?php
if ($do === 'save') {
  $id = (int)post('id'); $cur = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : null; if ($id && !$cur) throw new UserError('প্রোডাক্ট পাওয়া যায়নি।');
  $price = money('price', 'দাম লিখুন।'); $op = digits(post('old_price')); $st = digits(post('stock'));
  $v = ['category_id' => (int)post('category_id') ?: null, 'seller_id' => (int)post('seller_id') ?: null, 'name' => text(post('name'), 120, 'প্রোডাক্টের নাম লিখুন।'), 'unit' => text(post('unit'), 60),
    'price' => $price, 'old_price' => $op !== '' && (int)$op > $price ? min((int)$op, 99999999) : null, 'stock' => $st === '' ? null : min((int)$st, 9999999), 'description' => text(post('description'), 3000), 'sort' => min((int)digits(post('sort')), 999999), 'active' => post('active') ? 1 : 0];
  $img = upload('image', 900); if ($img) { $v['image'] = $img; if ($cur) drop_image($cur['image']); }
  if ($cur) q('UPDATE products SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($v))) . ' WHERE id=?', [...array_values($v), $id]);
  else { $v['created_at'] = now(); q('INSERT INTO products (' . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v)); }
  logit(($cur ? 'প্রোডাক্ট বদল: ' : 'নতুন প্রোডাক্ট: ') . $v['name'] . ', ' . $price . ' টাকা'); flash('প্রোডাক্ট সেভ হয়েছে।'); go('?p=products');
}
if ($do === 'del') { $c = row('SELECT * FROM products WHERE id=?', [(int)post('id')]); if ($c) { q('DELETE FROM products WHERE id=?', [$c['id']]); drop_image($c['image']); logit('প্রোডাক্ট মুছেছে: ' . $c['name']); } flash('প্রোডাক্ট মুছে গেছে।'); go('?p=products'); }

if (isset($_GET['id'])) {
  $id = (int)get('id'); $x = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : null;
  $r = $old + ($x ?? ['active' => 1]); if ($old) $r['active'] = isset($old['active']);
  $title = $x ? 'প্রোডাক্ট বদলান' : 'নতুন প্রোডাক্ট'; $g = fn($k) => $r[$k] ?? '';
  echo form('save', ['id' => $id], 'enctype="multipart/form-data" class="card"'), input('name', 'নাম', $g('name'), 'required'), input('unit', 'পরিমাণ', $g('unit'), 'placeholder="যেমন: ৫০০ গ্রাম"'),
    '<div class="two">', input('price', 'দাম (টাকা)', $g('price'), 'inputmode="numeric" required'), input('old_price', 'আগের দাম', $g('old_price'), 'inputmode="numeric"', 'ছাড় দেখাতে চাইলে'), '</div>',
    '<div class="two">', input('stock', 'স্টক', $g('stock'), 'inputmode="numeric"', 'ফাঁকা রাখলে সীমাহীন'), input('sort', 'ক্রম', $g('sort'), 'inputmode="numeric"', 'ছোট সংখ্যা আগে দেখায়'), '</div>',
    select('category_id', 'ক্যাটাগরি', ['' => 'কোনোটি না'] + array_column(rows('SELECT id,name FROM categories ORDER BY sort,id'), 'name', 'id'), $g('category_id')),
    select('seller_id', 'সেলার', ['' => 'নিজের দোকান'] + array_column(rows("SELECT id,shop FROM sellers WHERE status='approved' OR id=? ORDER BY shop", [(int)$g('seller_id')]), 'shop', 'id'), $g('seller_id')),
    area('description', 'বিবরণ', $g('description')), !empty($x['image']) ? '<img class="prev" src="../media.php?f=' . h($x['image']) . '" alt="এখনকার ছবি">' : '', '<label class="f"><span>ছবি</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>', check('active', 'অ্যাপে দেখাও', (bool)$g('active')), '<button>সেভ করুন</button></form>';
  if ($x) echo btn('del', ['id' => $id], 'প্রোডাক্ট মুছুন', 'danger', 'প্রোডাক্টটি মুছবেন? আগের অর্ডারে এর নাম থেকে যাবে।');
  return;
}
$f = trim(get('q')); $a = ['%' . $f . '%'];
[$lim, $pg] = pager((int)val('SELECT COUNT(*) FROM products WHERE name LIKE ?', $a), ['p' => 'products', 'q' => $f]);
echo '<p><a class="b" href="?p=products&id=0">নতুন প্রোডাক্ট যোগ করুন</a></p><form class="find"><input type="hidden" name="p" value="products">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="প্রোডাক্টের নাম"'), '<button>দেখুন</button></form>';
$l = rows("SELECT p.*,c.name cat,s.shop FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN sellers s ON s.id=p.seller_id WHERE p.name LIKE ? ORDER BY p.sort,p.id$lim", $a); echo $l ? '' : none('কোনো প্রোডাক্ট নেই।');
foreach ($l as $x) echo '<a class="card line" href="?p=products&id=', $x['id'], '">', $x['image'] ? '<img src="../media.php?f=' . h($x['image']) . '" alt="">' : '<i class="ph"></i>', '<div><b>', h($x['name']), '</b><small>', h(implode(', ', array_filter([$x['unit'], $x['cat'], $x['shop']]))), '</small></div><div class="r"><b>', tk($x['price']), '</b>', !$x['active'] ? tag('লুকানো', 'cancelled') : ($x['stock'] === null ? '' : tag('স্টক ' . bn($x['stock']), (int)$x['stock'] < 5 ? 'pending' : '')), '</div></a>';
echo $pg;
