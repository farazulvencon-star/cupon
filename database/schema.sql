-- আমার শপ: ডাটাবেজ (MySQL 5.7+/8, MariaDB 10.4+)
-- Hostinger > phpMyAdmin > আপনার ডাটাবেজ > Import থেকে একবার চালান।
SET NAMES utf8mb4;

CREATE TABLE settings (k VARCHAR(50) NOT NULL PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL, email VARCHAR(120) NOT NULL UNIQUE, pass VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL, phone CHAR(11) NULL UNIQUE, pass VARCHAR(255) NOT NULL,
  addr VARCHAR(255) NOT NULL DEFAULT '', blocked TINYINT NOT NULL DEFAULT 0,
  notes_seen INT UNSIGNED NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, ref_code VARCHAR(8) NULL UNIQUE,
  google_sub VARCHAR(40) NULL, email VARCHAR(190) NOT NULL DEFAULT '', UNIQUE KEY k_google (google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tokens (
  hash CHAR(64) NOT NULL PRIMARY KEY, user_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
  KEY k_user (user_id), CONSTRAINT fk_tok_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, k VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, KEY k_k (k, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sellers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL,
  shop VARCHAR(100) NOT NULL, owner VARCHAR(80) NOT NULL, phone CHAR(11) NOT NULL UNIQUE, addr VARCHAR(255) NOT NULL,
  category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(12) NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL,
  KEY k_user (user_id), CONSTRAINT fk_sel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- stock NULL মানে সীমাহীন; art হলো ছবি না থাকলে দেখানোর আঁকা প্যাকেট
CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, category_id INT UNSIGNED NULL, seller_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL, unit VARCHAR(60) NOT NULL DEFAULT '', price INT UNSIGNED NOT NULL, old_price INT UNSIGNED NULL,
  stock INT NULL, description TEXT NOT NULL, image VARCHAR(120) NOT NULL DEFAULT '', art VARCHAR(40) NOT NULL DEFAULT '',
  sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
  images VARCHAR(200) NOT NULL DEFAULT '', specs VARCHAR(2000) NOT NULL DEFAULT '', points INT UNSIGNED NOT NULL DEFAULT 0, ref_points INT UNSIGNED NOT NULL DEFAULT 0, fee INT UNSIGNED NULL, fee_each TINYINT(1) NOT NULL DEFAULT 0, -- fee: এই পণ্যের ডেলিভারি চার্জ, NULL হলে সাধারণটা; fee_each: ১ হলে অন্য পণ্যের সঙ্গে নিলেও আলাদা যোগ হয়; বাড়তি ছবি (কমা দিয়ে), আর "নাম: তথ্য" লাইন
  CONSTRAINT fk_pro_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_pro_sel FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE banners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL DEFAULT '', image VARCHAR(120) NOT NULL,
  sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1, link VARCHAR(20) NOT NULL DEFAULT '',
  sub VARCHAR(160) NOT NULL DEFAULT '', color VARCHAR(7) NOT NULL DEFAULT '#D80100', art VARCHAR(10) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, ref_user_id INT UNSIGNED NULL, ref_points INT UNSIGNED NOT NULL DEFAULT 0,
  name VARCHAR(80) NOT NULL, phone CHAR(11) NOT NULL, addr VARCHAR(255) NOT NULL,
  subtotal INT UNSIGNED NOT NULL, delivery INT UNSIGNED NOT NULL DEFAULT 0, total INT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL, KEY k_status (status, id), KEY k_guest_orders (guest, id),
  CONSTRAINT fk_ord_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1001 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NULL,
  name VARCHAR(190) NOT NULL, price INT UNSIGNED NOT NULL, qty INT UNSIGNED NOT NULL, points INT UNSIGNED NOT NULL DEFAULT 0, ref_points INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_oi_ord FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_pro FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupon_batches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, qty INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code = ছাপানো ১২ ঘরের কুপন নম্বর (অক্ষর ও সংখ্যা); card_no = অ্যাক্টিভ করলে পাওয়া ১০ সংখ্যার কার্ড নম্বর, শুরুটা serial
-- status: unused, active, blocked (আবার চালু করা যায়), void (চিরতরে নষ্ট, serial আবার দেওয়া যায়)
CREATE TABLE coupons (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, batch_id INT UNSIGNED NOT NULL,
  code CHAR(12) NOT NULL UNIQUE, status VARCHAR(10) NOT NULL DEFAULT 'unused', user_id INT UNSIGNED NULL,
  card_no CHAR(10) NULL UNIQUE, activated_at DATETIME NULL, expires_at DATETIME NULL,
  serial INT NOT NULL DEFAULT 0, seller_id INT NULL, holder_name VARCHAR(80) NOT NULL DEFAULT '', holder_phone VARCHAR(11) NOT NULL DEFAULT '', renewed SMALLINT NOT NULL DEFAULT 0, guest CHAR(64) NULL, ref_user_id INT UNSIGNED NULL,
  KEY k_phone (holder_phone), KEY k_draw (status, expires_at), KEY k_user (user_id), KEY k_seller (seller_id), KEY k_serial (serial),
  CONSTRAINT fk_cou_batch FOREIGN KEY (batch_id) REFERENCES coupon_batches(id),
  CONSTRAINT fk_cou_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- সেলারের খাতা: give = মাল দেওয়া, return = ফেরত, pay = টাকা পাওয়া
CREATE TABLE seller_entries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, seller_id INT UNSIGNED NOT NULL, kind VARCHAR(8) NOT NULL,
  amount INT UNSIGNED NOT NULL DEFAULT 0, cards INT UNSIGNED NOT NULL DEFAULT 0, card_price INT UNSIGNED NOT NULL DEFAULT 0, card_info VARCHAR(160) NOT NULL DEFAULT '',
  note VARCHAR(200) NOT NULL DEFAULT '', admin VARCHAR(120) NOT NULL DEFAULT '', created_at DATETIME NOT NULL,
  CONSTRAINT fk_se_sel FOREIGN KEY (seller_id) REFERENCES sellers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seller_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, entry_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NULL,
  name VARCHAR(190) NOT NULL, qty INT UNSIGNED NOT NULL, price INT UNSIGNED NOT NULL,
  CONSTRAINT fk_si_ent FOREIGN KEY (entry_id) REFERENCES seller_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- matches = শুরু থেকে সিরিয়ালি কয়টি সংখ্যা মিললে; chance = একটি ড্রতে এই মিল হওয়ার শতাংশ; every_n > 0 হলে শতাংশের বদলে গড়ে এত ড্রতে একবার
-- draw_rules আর raffle_plans আগের পদ্ধতির, এখন আর ব্যবহার হয় না। এখন draws.target-এ থাকে কয়টি সংখ্যা মিলবে
CREATE TABLE draw_rules (
  matches TINYINT UNSIGNED NOT NULL PRIMARY KEY, title VARCHAR(80) NOT NULL, prize VARCHAR(150) NOT NULL DEFAULT '', chance DECIMAL(10,7) NOT NULL DEFAULT 0, every_n INT UNSIGNED NOT NULL DEFAULT 0,
  plan VARCHAR(4) NOT NULL DEFAULT '', dates VARCHAR(1000) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- র‍্যাফেলের ছক: মোট কয়টি ড্র, আর কোন মিল কত নম্বর ড্রতে উঠবে, যেমন {"4":[14],"10":[]}
CREATE TABLE raffle_plans (
  base VARCHAR(120) NOT NULL PRIMARY KEY, total SMALLINT UNSIGNED NOT NULL, wins TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE draws (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, draw_date DATE NOT NULL,
  status VARCHAR(8) NOT NULL DEFAULT 'ready', winning_no CHAR(10) NULL, target TINYINT UNSIGNED NULL, best TINYINT UNSIGNED NULL,
  eligible INT UNSIGNED NULL, rules TEXT NULL, admin_id INT UNSIGNED NULL, run_at DATETIME NULL, steps MEDIUMTEXT NULL, opens DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE draw_winners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, draw_id INT UNSIGNED NOT NULL, coupon_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NULL,
  card_no CHAR(10) NOT NULL, name VARCHAR(80) NOT NULL, phone CHAR(11) NOT NULL, matches TINYINT UNSIGNED NOT NULL,
  title VARCHAR(80) NOT NULL, prize VARCHAR(150) NOT NULL, delivered TINYINT NOT NULL DEFAULT 0, KEY k_draw (draw_id), KEY k_coupon (coupon_id),
  CONSTRAINT fk_win_draw FOREIGN KEY (draw_id) REFERENCES draws(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- user_id NULL মানে সবাই
CREATE TABLE notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL,
  title VARCHAR(120) NOT NULL, body VARCHAR(400) NOT NULL, link VARCHAR(12) NOT NULL DEFAULT '', image VARCHAR(40) NOT NULL DEFAULT '', pop TINYINT(1) NOT NULL DEFAULT 0, pop_until DATETIME NULL, pushed TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, KEY k_user (user_id, id), KEY k_guest_notifications (guest, user_id, id), KEY k_pushed (pushed, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- পয়েন্টের খাতা: buy = কেনাকাটা, ref = কোড দিয়ে কেনা, coupon = কুপন নেওয়া (বিয়োগ), rech = রিচার্জ (order_id = রিচার্জের নম্বর), admin = দোকান থেকে
CREATE TABLE points (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, amount INT NOT NULL, kind VARCHAR(8) NOT NULL,
  order_id INT UNSIGNED NULL, note VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY k_pt_user (user_id, id), KEY k_pt_guest (guest, id), KEY k_pt_order (order_id, kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recharge_offers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, title VARCHAR(120) NOT NULL, operator VARCHAR(8) NOT NULL DEFAULT '', details VARCHAR(250) NOT NULL DEFAULT '',
  price INT UNSIGNED NOT NULL, points INT UNSIGNED NOT NULL DEFAULT 0, sort INT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- trx_key = চালু অনুরোধের TrxID (একবারই চলে); বাতিল হলে ফাঁকা হয়
CREATE TABLE recharges (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, offer_id INT UNSIGNED NULL, title VARCHAR(120) NOT NULL, operator VARCHAR(8) NOT NULL,
  phone CHAR(11) NOT NULL, price INT UNSIGNED NOT NULL, points INT UNSIGNED NOT NULL DEFAULT 0, trx VARCHAR(20) NOT NULL, trx_key VARCHAR(20) NULL UNIQUE, status VARCHAR(10) NOT NULL DEFAULT 'pending',
  note VARCHAR(160) NOT NULL DEFAULT '', why VARCHAR(160) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, done_at DATETIME NULL, KEY k_rc_status (status, id), KEY k_rc_user (user_id, id), KEY k_rc_guest (guest, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- প্রতিদিনের ড্রয়ের ইউটিউব লাইভ; yt = ভিডিওর আইডি
CREATE TABLE lives (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, day DATE NOT NULL, yt VARCHAR(11) NOT NULL, title VARCHAR(120) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, KEY k_live_day (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tutorials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, yt VARCHAR(11) NOT NULL, title VARCHAR(120) NOT NULL, about VARCHAR(300) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE push_tokens (
  hash CHAR(64) NOT NULL PRIMARY KEY, token VARCHAR(512) NOT NULL, user_id INT UNSIGNED NULL, guest CHAR(64) NULL, seen_at DATETIME NOT NULL, KEY k_push_user (user_id), KEY k_push_guest (guest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, admin VARCHAR(120) NOT NULL, action VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (k,v) VALUES
('schema','25'),('shop_name','আমার শপ'),('logo',''),('phone',''),('facebook_url',''),('notice',''),('color_main','#D80100'),('color_accent','#151313'),
('delivery_fee','0'),('coupon_days','90'),('coupon_title','কুপন কার্ড আছে?'),('coupon_text','কুপন নম্বর দিয়ে লাকি ড্রয়ের ১০ সংখ্যার কার্ড নম্বর নিন।'),
('on_shop','1'),('on_coupon','1'),('on_draw','1'),('on_seller','1'),('on_points','1'),('ref_buy','1'),('on_recharge','1'),('on_tutorial','1'),('bkash_how','সেন্ড মানি'),('recharge_note','টাকা মিলে গেলে ৩০ মিনিটের মধ্যে রিচার্জ পাবেন।'),
('draw_how_t','কীভাবে মিলবে'),('draw_how','কুপন অ্যাক্টিভ করুন: ১০ সংখ্যার একটি কার্ড নম্বর পাবেন।
ড্রয়ের দিন: ১০ সংখ্যার ড্র নম্বর একটা একটা করে উঠবে।
মিলিয়ে দেখুন: প্রথম সংখ্যা থেকে সিরিয়ালি মিলতে হবে। যেখানে মিলবে না, গোনা সেখানেই শেষ।'),('draw_prize_t','পুরস্কার'),('draw_prize',''),('draw_terms_t','ড্রয়ের নিয়ম'),('draw_terms','');
INSERT INTO categories (id,name,sort) VALUES (1,'ঘর পরিষ্কার',1),(2,'ব্যক্তিগত যত্ন',2),(3,'রান্নাঘর',3),(4,'কম্বো',4);
-- নমুনা প্রোডাক্ট: প্যানেল থেকে বদলে নিন
INSERT INTO products (category_id,name,unit,price,old_price,description,art,sort,created_at) VALUES
(4,'মাসিক কম্বো প্যাক','৮টি পণ্য',690,740,'ডিটারজেন্ট ২টি, ডিশওয়াশ ২টি, সাবান ২টি, মরিচের গুঁড়া ১টি ও হলুদের গুঁড়া ১টি।','bundle,#6B2E75,#FFB31A',1,'2026-01-01 00:00:00'),
(1,'ডিটারজেন্ট পাউডার','৫০০ গ্রাম',95,NULL,'প্রতিদিনের কাপড় ধোয়ার জন্য গুঁড়া সাবান।','pouch,#2457A6,#8FD0F5',2,'2026-01-01 00:00:00'),
(1,'ডিশওয়াশ লিকুইড','৫০০ মিলি',110,NULL,'থালা-বাসনের তেল-চর্বি পরিষ্কারের লিকুইড।','bottle,#2F8F4E,#D9F27C',3,'2026-01-01 00:00:00'),
(3,'চা পাতা','২০০ গ্রাম',120,NULL,'কড়া লিকারের দানাদার চা।','pouch,#A3271F,#F5C04A',4,'2026-01-01 00:00:00'),
(2,'অ্যাভোকাডো সাবান','১০০ গ্রাম',45,NULL,'গোসলের সুগন্ধি সাবান।','box,#7C9A3B,#EDF3C9',5,'2026-01-01 00:00:00'),
(3,'মরিচের গুঁড়া','২০০ গ্রাম',130,NULL,'শুকনা মরিচের গুঁড়া মসলা।','jar,#C2341D,#FFD9C7',6,'2026-01-01 00:00:00'),
(3,'হলুদের গুঁড়া','২০০ গ্রাম',110,NULL,'রান্নার হলুদের গুঁড়া।','jar,#D98E04,#FFF0C2',7,'2026-01-01 00:00:00'),
(3,'সরিষার তেল','১ লিটার',240,NULL,'রান্না ও ভর্তার জন্য সরিষার তেল।','bottle,#C98A00,#FFE28A',8,'2026-01-01 00:00:00');
