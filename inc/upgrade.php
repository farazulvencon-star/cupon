<?php
declare(strict_types=1);
// পুরোনো ডাটাবেজকে নতুন কোডের সঙ্গে মেলায়। একবারই চলে, মাঝপথে থামলে আবার চালালেও সমস্যা নেই।
const SCHEMA = 25;
function upgrade_db(): void {
  if ((int)setting('schema') >= SCHEMA) return;
  try { val("SELECT GET_LOCK('cupon_schema',30)"); } catch (PDOException $e) {}
  $v = (int)(settings(true)['schema'] ?? 0);
  if ($v < 2) upgrade_2();
  if ($v < 3) {
    try { q('SELECT link FROM banners LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE banners ADD COLUMN link VARCHAR(20) NOT NULL DEFAULT ''"); }
    q("INSERT INTO settings (k,v) VALUES ('schema','3') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 4) { // ড্রয়ের সম্ভাবনা: ছোট দশমিক আর "কত ড্রতে একবার"
    try { q('SELECT every_n FROM draw_rules LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec('ALTER TABLE draw_rules ADD COLUMN every_n INT UNSIGNED NOT NULL DEFAULT 0'); }
    if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') db()->exec('ALTER TABLE draw_rules MODIFY chance DECIMAL(10,7) NOT NULL DEFAULT 0');
    q("INSERT INTO settings (k,v) VALUES ('schema','4') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 5) { // মেয়াদ কতবার বেড়েছে, আর মোবাইল দিয়ে দ্রুত খোঁজা
    try { q('SELECT renewed FROM coupons LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec('ALTER TABLE coupons ADD COLUMN renewed SMALLINT NOT NULL DEFAULT 0'); }
    try { db()->exec('CREATE INDEX k_phone ON coupons (holder_phone)'); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
    q("INSERT INTO settings (k,v) VALUES ('schema','5') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 6) { // পুরস্কার কবে উঠবে তার পরিকল্পনা
    foreach (["plan VARCHAR(4) NOT NULL DEFAULT ''", "dates VARCHAR(1000) NOT NULL DEFAULT ''"] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM draw_rules LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE draw_rules ADD COLUMN $c"); }
    q("INSERT INTO settings (k,v) VALUES ('schema','6') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 7) { // প্রতিটি র‍্যাফেলের ছক
    db()->exec('CREATE TABLE IF NOT EXISTS raffle_plans ( base VARCHAR(120) NOT NULL PRIMARY KEY, total SMALLINT UNSIGNED NOT NULL, wins TEXT NOT NULL ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin');
    q("INSERT INTO settings (k,v) VALUES ('schema','7') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 8) { // ছবি ছাড়া শুধু লেখা দিয়ে ব্যানার; আগে কোনো ব্যানার না থাকলে কয়েকটা তৈরি ব্যানার
    foreach (["sub VARCHAR(160) NOT NULL DEFAULT ''", "color VARCHAR(7) NOT NULL DEFAULT '#4A1D52'", "art VARCHAR(10) NOT NULL DEFAULT ''"] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM banners LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE banners ADD COLUMN $c"); }
    tx(function () {
      $ok = fn(string $t, int $id, string $l) => val("SELECT COUNT(*) FROM $t WHERE id=?", [$id]) ? $l : '';
      if (!val('SELECT COUNT(*) FROM banners')) foreach ([
        ['লাকি ড্রতে অংশ নিন', 'কুপন অ্যাক্টিভ করলেই কার্ড নম্বর পাবেন', '#0B6E5F', 'gift', 'draws'],
        ['মাসিক কম্বো প্যাক', 'সারা মাসের দরকারি পণ্য একসঙ্গে', '#FFC94D', 'combo', $ok('products', 1, 'pro:1')],
        ['রান্নাঘরের বাজার', 'মসলা, তেল আর চা পাতা ঘরে বসেই অর্ডার করুন', '#B8321F', 'kitchen', $ok('categories', 3, 'cat:3')],
        ['পণ্য হাতে পেয়ে টাকা দিন', 'সব অর্ডারে ক্যাশ অন ডেলিভারি', '#1F4F9C', 'cash', ''],
      ] as $i => $b) q('INSERT INTO banners (title,sub,color,art,link,image,sort) VALUES (?,?,?,?,?,?,?)', [...$b, '', ($i + 1) * 10]);
      q("INSERT INTO settings (k,v) VALUES ('schema','8') ON DUPLICATE KEY UPDATE v=VALUES(v)");
    });
  }
  if ($v < 9) { // প্রোডাক্টের বাড়তি ছবি ও বিস্তারিত তথ্য
    foreach (["images VARCHAR(200) NOT NULL DEFAULT ''", "specs VARCHAR(2000) NOT NULL DEFAULT ''"] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM products LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE products ADD COLUMN $c"); }
    // নমুনার কম্বো প্যাকের বিবরণ কেউ না বদলে থাকলে সেটাই তালিকা করে সাজানো
    q('UPDATE products SET description=?,specs=? WHERE id=1 AND description=?', ['সারা মাসের ঘর পরিষ্কার, নিজের যত্ন আর রান্নার দরকারি ৮টি পণ্য একসঙ্গে, এক প্যাকে।', "ডিটারজেন্ট: ২টি\nডিশওয়াশ: ২টি\nসাবান: ২টি\nমরিচের গুঁড়া: ১টি\nহলুদের গুঁড়া: ১টি", 'ডিটারজেন্ট ২টি, ডিশওয়াশ ২টি, সাবান ২টি, মরিচের গুঁড়া ১টি ও হলুদের গুঁড়া ১টি।']);
    q("INSERT INTO settings (k,v) VALUES ('schema','9') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 10) { // অ্যাকাউন্ট ছাড়া অর্ডার ও নোটিফিকেশন
    foreach (['orders' => '(guest,id)', 'coupons' => '', 'notifications' => '(guest,user_id,id)'] as $t => $k) {
      try { q("SELECT guest FROM $t LIMIT 1")->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE $t ADD COLUMN guest CHAR(64) NULL"); }
      if ($k) try { db()->exec("CREATE INDEX k_guest_$t ON $t $k"); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
    }
    q("INSERT INTO settings (k,v) VALUES ('schema','10') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 11) { // পয়েন্ট ও রেফার
    foreach (['products' => ['points INT UNSIGNED NOT NULL DEFAULT 0', 'ref_points INT UNSIGNED NOT NULL DEFAULT 0'], 'order_items' => ['points INT UNSIGNED NOT NULL DEFAULT 0', 'ref_points INT UNSIGNED NOT NULL DEFAULT 0'], 'orders' => ['ref_user_id INT UNSIGNED NULL'], 'users' => ['ref_code VARCHAR(8) NULL']] as $t => $cs)
      foreach ($cs as $c) try { q('SELECT ' . strtok($c, ' ') . " FROM $t LIMIT 1")->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE $t ADD COLUMN $c"); }
    try { db()->exec('CREATE UNIQUE INDEX u_ref ON users (ref_code)'); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
    db()->exec("CREATE TABLE IF NOT EXISTS points ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, amount INT NOT NULL, kind VARCHAR(8) NOT NULL, order_id INT UNSIGNED NULL, note VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY k_pt_user (user_id, id), KEY k_pt_guest (guest, id), KEY k_pt_order (order_id, kind) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (setting('on_points') === '') q("INSERT INTO settings (k,v) VALUES ('on_points','1') ON DUPLICATE KEY UPDATE v=VALUES(v)");
    q("INSERT INTO settings (k,v) VALUES ('schema','11') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 12) { // কোড দিয়ে কেনা ও কুপন অ্যাক্টিভের সাধারণ পয়েন্ট
    foreach (['orders' => 'ref_points INT UNSIGNED NOT NULL DEFAULT 0', 'coupons' => 'ref_user_id INT UNSIGNED NULL'] as $t => $c)
      try { q('SELECT ' . strtok($c, ' ') . " FROM $t LIMIT 1")->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE $t ADD COLUMN $c"); }
    q('UPDATE orders SET ref_points=(SELECT COALESCE(SUM(i.ref_points*i.qty),0) FROM order_items i WHERE i.order_id=orders.id) WHERE ref_user_id IS NOT NULL AND ref_points=0');
    if (setting('ref_buy') === '') q("INSERT INTO settings (k,v) VALUES ('ref_buy','1') ON DUPLICATE KEY UPDATE v=VALUES(v)");
    q("INSERT INTO settings (k,v) VALUES ('schema','12') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 13) { // রিচার্জ
    db()->exec("CREATE TABLE IF NOT EXISTS recharge_offers ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, operator VARCHAR(8) NOT NULL DEFAULT '', details VARCHAR(250) NOT NULL DEFAULT '', price INT UNSIGNED NOT NULL, points INT UNSIGNED NOT NULL DEFAULT 0, sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS recharges ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, offer_id INT UNSIGNED NULL, title VARCHAR(120) NOT NULL, operator VARCHAR(8) NOT NULL, phone CHAR(11) NOT NULL, price INT UNSIGNED NOT NULL, points INT UNSIGNED NOT NULL DEFAULT 0, trx VARCHAR(20) NOT NULL, trx_key VARCHAR(20) NULL UNIQUE, status VARCHAR(10) NOT NULL DEFAULT 'pending', note VARCHAR(160) NOT NULL DEFAULT '', why VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, done_at DATETIME NULL, KEY k_rc_status (status, id), KEY k_rc_user (user_id, id), KEY k_rc_guest (guest, id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach (['on_recharge' => '1', 'bkash_how' => 'সেন্ড মানি', 'recharge_note' => 'টাকা মিলে গেলে ৩০ মিনিটের মধ্যে রিচার্জ পাবেন।'] as $k => $x) if (setting($k) === '') q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $x]);
    q("INSERT INTO settings (k,v) VALUES ('schema','13') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 14) { // ড্রয়ের লাইভ ভিডিও
    db()->exec("CREATE TABLE IF NOT EXISTS lives ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, yt VARCHAR(11) NOT NULL, title VARCHAR(120) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY k_live_day (day) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    q("INSERT INTO settings (k,v) VALUES ('schema','14') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 15) { // লোগোর রঙে সাজানো; প্যানেল থেকে কেউ রং বদলে থাকলে সেটা থাকে
    foreach ([['color_main', '#4A1D52', '#D80100'], ['color_accent', '#FFB31A', '#151313']] as [$k, $old, $new]) q('UPDATE settings SET v=? WHERE k=? AND v=?', [$new, $k, $old]);
    foreach ([['লাকি ড্রতে অংশ নিন', '#0B6E5F', '#D80100'], ['মাসিক কম্বো প্যাক', '#FFC94D', '#151313'], ['রান্নাঘরের বাজার', '#B8321F', '#D80100'], ['পণ্য হাতে পেয়ে টাকা দিন', '#1F4F9C', '#151313']] as [$t, $old, $new]) q('UPDATE banners SET color=? WHERE title=? AND color=?', [$new, $t, $old]);
    q("INSERT INTO settings (k,v) VALUES ('schema','15') ON DUPLICATE KEY UPDATE v=VALUES(v)"); bump();
  }
  if ($v < 16) { // গুগল দিয়ে লগইন
    foreach (['google_sub VARCHAR(40) NULL', "email VARCHAR(190) NOT NULL DEFAULT ''"] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM users LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE users ADD COLUMN $c"); }
    try { db()->exec('CREATE UNIQUE INDEX k_google ON users (google_sub)'); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
    q("INSERT INTO settings (k,v) VALUES ('schema','16') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 17) { // গুগল দিয়ে ঢুকলে মোবাইল নম্বর লাগে না
    if (db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') db()->exec('ALTER TABLE users MODIFY phone CHAR(11) NULL');
    q("INSERT INTO settings (k,v) VALUES ('schema','17') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 18) { // টিউটোরিয়াল ভিডিও
    db()->exec("CREATE TABLE IF NOT EXISTS tutorials ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, yt VARCHAR(11) NOT NULL, title VARCHAR(120) NOT NULL, about VARCHAR(300) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (setting('on_tutorial') === '') q("INSERT INTO settings (k,v) VALUES ('on_tutorial','1') ON DUPLICATE KEY UPDATE v=VALUES(v)");
    q("INSERT INTO settings (k,v) VALUES ('schema','18') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 19) { // ছবিসহ পপ আপ নোটিফিকেশন
    foreach (["image VARCHAR(40) NOT NULL DEFAULT ''", 'pop TINYINT(1) NOT NULL DEFAULT 0', 'pop_until DATETIME NULL'] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM notifications LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE notifications ADD COLUMN $c"); }
    q("INSERT INTO settings (k,v) VALUES ('schema','19') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 20) { // অ্যাপ বন্ধ থাকলেও নোটিফিকেশন
    db()->exec("CREATE TABLE IF NOT EXISTS push_tokens ( hash CHAR(64) NOT NULL PRIMARY KEY, token VARCHAR(512) NOT NULL, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, seen_at DATETIME NOT NULL, KEY k_push_user (user_id), KEY k_push_guest (guest) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    try { q('SELECT pushed FROM notifications LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec('ALTER TABLE notifications ADD COLUMN pushed TINYINT(1) NOT NULL DEFAULT 0'); }
    try { db()->exec('CREATE INDEX k_pushed ON notifications (pushed, id)'); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
    q('UPDATE notifications SET pushed=1'); q("INSERT INTO settings (k,v) VALUES ('schema','20') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 21) { // মঞ্চে এক চাপে এক নম্বর: কে কতদূর টিকল, আর দেখানো শেষ না হওয়া পর্যন্ত অ্যাপে ফল বন্ধ
    foreach (['steps MEDIUMTEXT NULL', 'opens DATETIME NULL'] as $c)
      try { q('SELECT ' . strtok($c, ' ') . ' FROM draws LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec("ALTER TABLE draws ADD COLUMN $c"); }
    q("INSERT INTO settings (k,v) VALUES ('schema','21') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 22) { // পণ্যের নিজের ডেলিভারি চার্জ
    try { q('SELECT fee FROM products LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec('ALTER TABLE products ADD COLUMN fee INT UNSIGNED NULL'); }
    q("INSERT INTO settings (k,v) VALUES ('schema','22') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 23) { // ডেলিভারি চার্জ একবার নাকি আলাদা
    try { q('SELECT fee_each FROM products LIMIT 1')->fetchAll(); } catch (PDOException $e) { db()->exec('ALTER TABLE products ADD COLUMN fee_each TINYINT(1) NOT NULL DEFAULT 0'); }
    q("INSERT INTO settings (k,v) VALUES ('schema','23') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 24) { // প্রতিদিনের ড্র: লেখাগুলো প্যানেল থেকে বদলানো যায়; আগে মিলেছে এমন কার্ডও পরের ড্রতে থাকে
    $has = settings(true); foreach (['draw_how_t' => "কীভাবে মিলবে", 'draw_how' => "কুপন অ্যাক্টিভ করুন: ১০ সংখ্যার একটি কার্ড নম্বর পাবেন।\nড্রয়ের দিন: ১০ সংখ্যার ড্র নম্বর একটা একটা করে উঠবে।\nমিলিয়ে দেখুন: প্রথম সংখ্যা থেকে সিরিয়ালি মিলতে হবে। যেখানে মিলবে না, গোনা সেখানেই শেষ।", 'draw_prize_t' => "পুরস্কার", 'draw_prize' => "", 'draw_terms_t' => "ড্রয়ের নিয়ম", 'draw_terms' => ""] as $k => $x) if (!isset($has[$k])) q('INSERT INTO settings (k,v) VALUES (?,?)', [$k, $x]);
    q("DELETE FROM settings WHERE k='exclude_winners'"); q("INSERT INTO settings (k,v) VALUES ('schema','24') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  if ($v < 25) { // কার্ড নম্বর ক্রমিক দিয়ে শুরু, তাই ক্রমিক দিয়ে খোঁজা হয়
    try { db()->exec('CREATE INDEX k_serial ON coupons (serial)'); } catch (PDOException $e) {}
    q("INSERT INTO settings (k,v) VALUES ('schema','25') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  }
  settings(true);
  try { val("SELECT RELEASE_LOCK('cupon_schema')"); } catch (PDOException $e) {}
}
// সেলারের খাতা, কুপনের ক্রমিক ও ধারকের তথ্য
function upgrade_2(): void {
  $has = function (string $col): bool { try { q("SELECT $col FROM coupons LIMIT 1")->fetchAll(); return true; } catch (PDOException $e) { return false; } };
  foreach (["serial INT NOT NULL DEFAULT 0", "holder_name VARCHAR(80) NOT NULL DEFAULT ''", "holder_phone VARCHAR(11) NOT NULL DEFAULT ''", "seller_id INT NULL"] as $c)
    if (!$has(strtok($c, ' '))) db()->exec("ALTER TABLE coupons ADD COLUMN $c");
  db()->exec("CREATE TABLE IF NOT EXISTS seller_entries ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, seller_id INT UNSIGNED NOT NULL, kind VARCHAR(8) NOT NULL, amount INT UNSIGNED NOT NULL DEFAULT 0, cards INT UNSIGNED NOT NULL DEFAULT 0, card_price INT UNSIGNED NOT NULL DEFAULT 0, card_info VARCHAR(160) NOT NULL DEFAULT '', note VARCHAR(200) NOT NULL DEFAULT '', admin VARCHAR(120) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, CONSTRAINT fk_se_sel FOREIGN KEY (seller_id) REFERENCES sellers(id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  db()->exec("CREATE TABLE IF NOT EXISTS seller_items ( id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entry_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NULL, name VARCHAR(190) NOT NULL, qty INT UNSIGNED NOT NULL, price INT UNSIGNED NOT NULL, CONSTRAINT fk_si_ent FOREIGN KEY (entry_id) REFERENCES seller_entries(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  try { db()->exec('CREATE INDEX k_seller ON coupons (seller_id)'); } catch (PDOException $e) {} // আগেই থাকলে সমস্যা নেই
  tx(function () {
    q("UPDATE coupons SET holder_name=COALESCE((SELECT name FROM users WHERE users.id=coupons.user_id),''),holder_phone=COALESCE((SELECT phone FROM users WHERE users.id=coupons.user_id),'') WHERE user_id IS NOT NULL AND holder_phone=''");
    $up = db()->prepare('UPDATE coupons SET serial=? WHERE id=?');
    foreach (rows('SELECT id FROM coupon_batches') as $b) foreach (rows('SELECT id FROM coupons WHERE batch_id=? ORDER BY id', [$b['id']]) as $i => $c) $up->execute([$i + 1, $c['id']]);
    q("INSERT INTO settings (k,v) VALUES ('schema','2') ON DUPLICATE KEY UPDATE v=VALUES(v)");
  });
}
