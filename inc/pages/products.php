<?php
if ($do === 'save') {
  $id = (int)post('id'); $cur = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : null; if ($id && !$cur) throw new UserError('প্রোডাক্ট পাওয়া যায়নি।');
  $price = money('price', 'দাম লিখুন।'); $op = digits(post('old_price')); $st = digits(post('stock'));
  $v = ['category_id' => (int)post('category_id') ?: null, 'name' => text(post('name'), 120, 'প্রোডাক্টের নাম লিখুন।'), 'unit' => text(post('unit'), 60),
    'price' => $price, 'old_price' => $op !== '' && (int)$op > $price ? min((int)$op, 99999999) : null, 'stock' => $st === '' ? null : min((int)$st, 9999999), 'description' => text(post('description'), 3000), 'specs' => text(post('specs'), 2000), 'points' => point_num(post('points')), 'ref_points' => point_num(post('ref_points')), 'fee' => digits(post('fee')) === '' ? null : small_int(post('fee'), 'ডেলিভারি চার্জ'), 'fee_each' => post('fee_each') === '1' ? 1 : 0, 'sort' => min((int)digits(post('sort')), 999999), 'active' => post('active') ? 1 : 0];
  $img = upload('image', 900); if ($img) { $v['image'] = $img; if ($cur) drop_image($cur['image']); }
  $more = $cur && $cur['images'] !== '' ? explode(',', $cur['images']) : []; $keep = [];
  for ($i = 0; $i < 4; $i++) {
    $o = $more[$i] ?? ''; $n = upload('more' . $i, 900); if ($o !== '' && ($n || post('rm' . $i))) { drop_image($o); $o = ''; }
    if ($n || $o !== '') $keep[] = $n ?: $o;
  }
  $v['images'] = implode(',', $keep);
  if ($cur) q('UPDATE products SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($v))) . ' WHERE id=?', [...array_values($v), $id]);
  else { $v['created_at'] = now(); q('INSERT INTO products (' . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v)); }
  logit(($cur ? 'প্রোডাক্ট বদল: ' : 'নতুন প্রোডাক্ট: ') . $v['name'] . ', ' . $price . ' টাকা'); flash('প্রোডাক্ট সেভ হয়েছে।'); go('?p=products');
}
if ($do === 'del') { $c = row('SELECT * FROM products WHERE id=?', [(int)post('id')]); if ($c) { q('DELETE FROM products WHERE id=?', [$c['id']]); foreach (array_filter([$c['image'], ...explode(',', $c['images'])]) as $o) drop_image($o); logit('প্রোডাক্ট মুছেছে: ' . $c['name']); } flash('প্রোডাক্ট মুছে গেছে।'); go('?p=products'); }

if (isset($_GET['id'])) {
  $id = (int)get('id'); $x = $id ? row('SELECT * FROM products WHERE id=?', [$id]) : null;
  $r = $old + ($x ?? ['active' => 1]); if ($old) $r['active'] = isset($old['active']);
  $title = $x ? 'প্রোডাক্ট বদলান' : 'নতুন প্রোডাক্ট'; $g = fn($k) => $r[$k] ?? '';
  $slots = function (?array $x): string { // আরও ৪টা পর্যন্ত ছবি
    $m = $x && $x['images'] !== '' ? explode(',', $x['images']) : []; $o = '<div class="f"><span>আরও ছবি (সর্বোচ্চ ৪টা)</span><div class="slots">';
    for ($i = 0; $i < 4; $i++) $o .= '<div>' . (isset($m[$i]) ? '<img src="../media.php?f=' . h($m[$i]) . '" alt=""><label class="chk"><input type="checkbox" name="rm' . $i . '" value="1"> সরান</label>' : '<i></i>') . '<input type="file" name="more' . $i . '" accept="image/jpeg,image/png,image/webp" aria-label="বাড়তি ছবি ' . bn($i + 1) . '"></div>';
    return $o . '</div></div>';
  };
  echo form('save', ['id' => $id], 'enctype="multipart/form-data" class="card"'), input('name', 'নাম', $g('name'), 'required'), input('unit', 'পরিমাণ', $g('unit'), 'placeholder="যেমন: ৫০০ গ্রাম"'),
    '<div class="two">', input('price', 'দাম (টাকা)', $g('price'), 'inputmode="numeric" required'), input('old_price', 'আগের দাম', $g('old_price'), 'inputmode="numeric"', 'ছাড় দেখাতে চাইলে'), '</div>',
    '<div class="two">', input('fee', 'ডেলিভারি চার্জ (টাকা)', $g('fee'), 'inputmode="numeric" placeholder="' . ((int)setting('delivery_fee') ? bn(setting('delivery_fee')) : 'ফ্রি') . '"', 'ফ্রি দিলে ০। ফাঁকা রাখলে সাধারণ চার্জ: ' . ((int)setting('delivery_fee') ? tk(setting('delivery_fee')) : 'ফ্রি')), select('fee_each', 'অন্য পণ্যের সঙ্গে একসঙ্গে নিলে চার্জ', FEE_WAY, $g('fee_each') ?: '0'), '</div><p class="help"><small><b>একবারই:</b> এমন কয়েকটা পণ্য একসঙ্গে নিলে সবচেয়ে বেশি চার্জটা একবার লাগে। <b>আলাদা:</b> এই পণ্যের চার্জ সবসময় বাড়তি যোগ হয়। একই পণ্য কয়েকটা নিলেও তার চার্জ একবারই।</small></p>',
    '<div class="two">', input('stock', 'স্টক', $g('stock'), 'inputmode="numeric"', 'ফাঁকা রাখলে সীমাহীন'), input('sort', 'ক্রম', $g('sort'), 'inputmode="numeric"', 'ছোট সংখ্যা আগে দেখায়'), '</div>',
    '<div class="two">', input('points', 'কিনলে কত পয়েন্ট', $g('points') ?: '', 'inputmode="numeric" placeholder="০"', 'প্রতিটি পণ্যে, ডেলিভারির পর'), input('ref_points', 'রেফার করলে কত পয়েন্ট', $g('ref_points') ?: '', 'inputmode="numeric" placeholder="০"', 'ফাঁকা রাখলে অ্যাপ কন্ট্রোলের সাধারণ পয়েন্ট'), '</div>',
    select('category_id', 'ক্যাটাগরি', ['' => 'কোনোটি না'] + array_column(rows('SELECT id,name FROM categories ORDER BY sort,id'), 'name', 'id'), $g('category_id')),
    area('description', 'বিবরণ', $g('description')), area('specs', 'বিস্তারিত তথ্য (প্রতি লাইনে একটা, মাঝে : চিহ্ন)', $g('specs')), '<p class="help"><small>যেমন<br>ওজন: ৫০০ গ্রাম<br>মেয়াদ: ২ বছর<br>তৈরি: বাংলাদেশ</small></p>', !empty($x['image']) ? '<img class="prev" src="../media.php?f=' . h($x['image']) . '" alt="এখনকার ছবি">' : '', '<label class="f"><span>প্রধান ছবি</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>', $slots($x), check('active', 'অ্যাপে দেখাও', (bool)$g('active')), '<button>সেভ করুন</button></form>';
  if ($x) echo btn('del', ['id' => $id], 'প্রোডাক্ট মুছুন', 'danger', 'প্রোডাক্টটি মুছবেন? আগের অর্ডারে এর নাম থেকে যাবে।');
  return;
}
if ($do === 'toggle') { q('UPDATE products SET active=1-active WHERE id=?', [(int)post('id')]); logit('প্রোডাক্ট দেখানো/লুকানো: ' . val('SELECT name FROM products WHERE id=?', [(int)post('id')])); go(str_starts_with(post('back'), '?p=products') ? post('back') : '?p=products'); }
if ($do === 'quick') { // এক পাতায় সবগুলোর দাম ও স্টক
  tx(function () { foreach ((array)($_POST['price'] ?? []) as $id => $p) { $p = small_int($p, 'দাম'); if (!$p) throw new UserError('দাম ফাঁকা রাখা যাবে না।'); $st = digits($_POST['stock'][$id] ?? ''); $fe = digits($_POST['fee'][$id] ?? ''); q('UPDATE products SET fee=?,fee_each=?,points=?,ref_points=?,price=?,stock=?,old_price=CASE WHEN old_price>? THEN old_price ELSE NULL END WHERE id=?', [$fe === '' ? null : small_int($fe, 'ডেলিভারি চার্জ'), ($_POST['each'][$id] ?? '') === '1' ? 1 : 0, point_num($_POST['points'][$id] ?? ''), point_num($_POST['ref_points'][$id] ?? ''), $p, $st === '' ? null : small_int($st, 'স্টক'), $p, (int)$id]); } });
  logit('দাম, ডেলিভারি, স্টক ও পয়েন্ট একসঙ্গে বদল'); flash('সব প্রোডাক্ট সেভ হয়েছে।'); go('?p=products');
}
$f = trim(get('q')); $s = get('s'); $cat = (int)get('c'); $w = 'p.name LIKE ?'; $a = ['%' . $f . '%']; if ($cat) { $w .= ' AND p.category_id=?'; $a[] = $cat; }
$W = ['' => '', 'on' => ' AND p.active=1', 'off' => ' AND p.active=0', 'low' => ' AND p.stock IS NOT NULL AND p.stock<5']; if (!isset($W[$s])) $s = '';
$c = row("SELECT COUNT(*) al,COALESCE(SUM(active=1),0) ac,COALESCE(SUM(active=0),0) hi,COALESCE(SUM(stock IS NOT NULL AND stock<5),0) lo FROM products p WHERE $w", $a); $w .= $W[$s];
$keep = array_filter(['p' => 'products', 'q' => $f, 'c' => $cat]); [$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM products p WHERE $w", $a), $keep + ['s' => $s]);
$l = rows("SELECT p.*,c.name cat FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY p.sort,p.id$lim", $a); $quick = get('quick') === '1';
$pic = fn($x) => $x['image'] ? '<img src="../media.php?f=' . h($x['image']) . '" alt="">' : '<i class="ph0"></i>'; $nm = fn($x) => $pic($x) . '<span><b>' . h($x['name']) . '</b><small>' . h(implode(', ', array_filter([$x['unit'], $x['cat']]))) . '</small></span>';
if ($quick) {
  echo '<p class="crumb"><a href="?p=products">সব প্রোডাক্ট</a></p>', form('quick'), table(['প্রোডাক্ট', 'দাম (টাকা)', 'ডেলিভারি (টাকা)', 'স্টক', 'কিনলে পয়েন্ট', 'রেফারে পয়েন্ট'], array_map(fn($x) => ['<div class="main pr">' . $nm($x) . '</div>', '<input name="price[' . $x['id'] . ']" value="' . h($x['price']) . '" inputmode="numeric" aria-label="দাম">', '<input name="fee[' . $x['id'] . ']" value="' . h($x['fee']) . '" inputmode="numeric" placeholder="' . ((int)setting('delivery_fee') ? bn(setting('delivery_fee')) : 'ফ্রি') . '" aria-label="ডেলিভারি চার্জ"><select name="each[' . $x['id'] . ']" aria-label="একসঙ্গে নিলে চার্জ" style="margin-top:6px"><option value="0">একবারই</option><option value="1"' . ($x['fee_each'] ? ' selected' : '') . '>আলাদা</option></select>', '<input name="stock[' . $x['id'] . ']" value="' . h($x['stock']) . '" inputmode="numeric" placeholder="সীমাহীন" aria-label="স্টক">', '<input name="points[' . $x['id'] . ']" value="' . ($x['points'] ?: '') . '" inputmode="numeric" placeholder="০" aria-label="কিনলে পয়েন্ট">', '<input name="ref_points[' . $x['id'] . ']" value="' . ($x['ref_points'] ?: '') . '" inputmode="numeric" placeholder="০" aria-label="রেফারে পয়েন্ট">'], $l), 'কোনো প্রোডাক্ট নেই।'), '<div class="savebar"><button>সব সেভ করুন</button></div></form>'; return;
}
echo '<div class="acts" style="margin:0 0 16px"><a class="b" href="?p=products&id=0">নতুন প্রোডাক্ট</a><a class="ghost" href="?', h(http_build_query($keep + ['s' => $s, 'n' => get('n') ?: 1, 'quick' => 1])), '">দাম, ডেলিভারি, স্টক ও পয়েন্ট একসঙ্গে বদলান</a></div>', tabs(['' => ['সব', $c['al']], 'on' => ['অ্যাপে আছে', $c['ac']], 'off' => ['লুকানো', $c['hi']], 'low' => ['স্টক কম', $c['lo']]], $s, 's', $keep),
  '<form class="find"><input type="hidden" name="p" value="products"><input type="hidden" name="s" value="', h($s), '">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="প্রোডাক্টের নাম"'), select('c', 'ক্যাটাগরি', ['' => 'সব'] + array_column(rows('SELECT id,name FROM categories ORDER BY sort,id'), 'name', 'id'), $cat ?: ''), '<button>দেখুন</button></form>';
$back = '?' . http_build_query($keep + ['s' => $s, 'n' => get('n') ?: 1]);
echo table(['প্রোডাক্ট', 'দাম', 'স্টক', 'পয়েন্ট', 'অ্যাপে', ''], array_map(fn($x) => ['<a class="main pr" href="?p=products&id=' . $x['id'] . '">' . $nm($x) . '</a>', '<b class="amt">' . tk($x['price']) . '</b>' . ($x['old_price'] ? '<small><s>' . tk($x['old_price']) . '</s></small>' : '') . '<small>ডেলিভারি ' . (fee_of($x) ? tk(fee_of($x)) . ($x['fee_each'] ? ', আলাদা' : '') : 'ফ্রি') . '</small>', $x['stock'] === null ? 'সীমাহীন' : ((int)$x['stock'] < 5 ? tag((int)$x['stock'] ? 'মাত্র ' . bn($x['stock']) : 'শেষ', 'cancelled') : bn($x['stock'])), $x['points'] || $x['ref_points'] ? 'কিনলে ' . bn($x['points']) . '<small>রেফারে ' . bn($x['ref_points']) . '</small>' : '<small>নেই</small>', $x['active'] ? tag('দেখাচ্ছে', 'delivered') : tag('লুকানো'),
  '<div class="ra">' . btn('toggle', ['id' => $x['id'], 'back' => $back], $x['active'] ? 'লুকান' : 'দেখান', 'ghost sm') . '<a class="b sm" href="?p=products&id=' . $x['id'] . '">বদলান</a></div>'], $l), 'কোনো প্রোডাক্ট নেই।'), $pg;
