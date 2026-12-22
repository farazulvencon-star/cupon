<?php
if ($do === 'extend') {
  $n = (int)digits(post('days')); if ($n < 1 || $n > 3650) throw new UserError('১ থেকে ৩৬৫০ দিনের মধ্যে দিন।');
  $c = row("SELECT * FROM coupons WHERE id=? AND card_no IS NOT NULL", [(int)post('id')]); if (!$c) throw new UserError('কার্ড পাওয়া যায়নি।');
  q('UPDATE coupons SET expires_at=? WHERE id=?', [date('Y-m-d H:i:s', strtotime("+$n days")), $c['id']]); logit("কার্ড {$c['card_no']}: মেয়াদ আজ থেকে $n দিন"); flash('মেয়াদ বদলেছে।'); go('?p=cards');
}
if ($do === 'toggle') {
  $c = row('SELECT * FROM coupons WHERE id=? AND card_no IS NOT NULL', [(int)post('id')]); if (!$c) throw new UserError('কার্ড পাওয়া যায়নি।');
  $to = $c['status'] === 'active' ? 'blocked' : 'active'; q('UPDATE coupons SET status=? WHERE id=?', [$to, $c['id']]); logit("কার্ড {$c['card_no']}: " . ($to === 'active' ? 'চালু' : 'বন্ধ')); flash('কার্ডের অবস্থা বদলেছে।'); go('?p=cards');
}
$s = get('s'); $f = trim(get('q')); $w = 'c.card_no IS NOT NULL'; $a = [];
if ($s === 'live') { $w .= " AND c.status='active' AND c.expires_at>?"; $a[] = now(); } elseif ($s === 'old') { $w .= ' AND c.expires_at<=?'; $a[] = now(); } elseif ($s === 'off') $w .= " AND c.status='blocked'";
if ($f !== '') { $d = digits($f); $w .= ' AND (c.holder_name LIKE ? OR c.card_no LIKE ? OR c.code LIKE ? OR c.holder_phone LIKE ?)'; $x = $d !== '' ? "%$d%" : '-'; array_push($a, "%$f%", $x, $x, $x); }
$from = "FROM coupons c LEFT JOIN sellers s ON s.id=c.seller_id LEFT JOIN coupon_batches b ON b.id=c.batch_id WHERE $w"; [$lim, $pg] = pager((int)val("SELECT COUNT(*) $from", $a), ['p' => 'cards', 's' => $s, 'q' => $f]);
echo '<p class="help">ইউজার কুপন অ্যাক্টিভ করে যেসব কার্ড নম্বর পেয়েছে। পরের ড্রতে থাকবে <b>', bn(pool_count()), 'টি</b> কার্ড।</p><form class="find"><input type="hidden" name="p" value="cards">', select('s', 'অবস্থা', ['' => 'সব', 'live' => 'চালু', 'old' => 'মেয়াদ শেষ', 'off' => 'বন্ধ'], $s), input('q', 'খুঁজুন', $f, 'type="search" placeholder="কার্ড, কুপন, মোবাইল বা নাম"'), '<button>দেখুন</button></form>';
$l = rows("SELECT c.*,s.shop,b.name batch $from ORDER BY c.activated_at DESC,c.id DESC$lim", $a); echo $l ? '' : none('কোনো কার্ড নেই।');
foreach ($l as $c) {
  $live = $c['status'] === 'active' && $c['expires_at'] > now();
  echo '<details class="card"><summary class="line"><div><b class="no">', h($c['card_no']), '</b><small>', h($c['holder_name']), ', ', h($c['holder_phone']), '</small></div>', $live ? tag('চালু', 'delivered') : ($c['status'] === 'blocked' ? tag('বন্ধ', 'cancelled') : tag('মেয়াদ শেষ', 'pending')), '</summary><p>কুপন ', g4($c['code']), '<br>শিট ', h($c['batch']), ', ক্রমিক ', bn($c['serial']), $c['shop'] !== null ? '<br>সেলার ' . h($c['shop']) : '', '<br>অ্যাক্টিভ ', when($c['activated_at']), '<br>মেয়াদ ', when($c['expires_at']), '</p>', form('extend', ['id' => $c['id']], 'class="find"'), input('days', 'আজ থেকে মেয়াদ (দিন)', '', 'inputmode="numeric" required'), '<button>মেয়াদ বদলান</button></form>', btn('toggle', ['id' => $c['id']], $c['status'] === 'active' ? 'কার্ড বন্ধ করুন' : 'কার্ড চালু করুন', $c['status'] === 'active' ? 'danger' : 'ghost'), '</details>';
}
echo $pg;
