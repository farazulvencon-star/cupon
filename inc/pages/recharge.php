<?php
if ($do === 'set') {
  $id = (int)post('id'); $to = post('to'); $why = text(post('why'), 160); if ($to === 'rejected' && $why === '') throw new UserError('কেন বাতিল করছেন লিখুন। কাস্টমার এটা দেখতে পাবে।');
  set_recharge($id, $to, $why); logit("রিচার্জ $id: " . RECHARGE_STATUS[$to]); flash('রিচার্জ ' . bn($id) . ': ' . RECHARGE_STATUS[$to] . '।'); go('?p=recharge');
}
$s = get('s') ?: 'pending'; $T0 = ['pending' => 'অপেক্ষমাণ', 'done' => 'রিচার্জ হয়েছে', 'rejected' => 'বাতিল', 'all' => 'সব']; if (!isset($T0[$s])) $s = 'pending';
$f = trim(get('q')); $w = '1=1'; $a = [];
if ($f !== '') { $w = '(r.id=? OR r.phone LIKE ? OR r.trx LIKE ?)'; $d = digits($f); $a = [preg_match('/[a-z]/i', $f) ? 0 : (int)substr($d, 0, 9), $d !== '' ? "%$d%" : '-', '%' . strtoupper(en($f)) . '%']; }
$n = array_column(rows("SELECT status,COUNT(*) n,SUM(price) t FROM recharges r WHERE $w GROUP BY status", $a), null, 'status'); $T = []; foreach ($T0 as $k => $v) $T[$k] = [$v, $k === 'all' ? array_sum(array_column($n, 'n')) : ($n[$k]['n'] ?? 0)];
if (setting('bkash_number') === '' || !val('SELECT COUNT(*) FROM recharge_offers')) echo '<p class="flash bad">অ্যাপে রিচার্জ দেখাতে <a href="?p=offers">বিকাশ নম্বর আর অফার</a> দিন।</p>';
echo '<p class="help">আগে বিকাশে TrxID আর টাকা মিলিয়ে দেখুন, তারপর রিচার্জ পাঠিয়ে "রিচার্জ দিয়েছি" চাপুন। তখনই কাস্টমার খবর ও পয়েন্ট পাবে।</p>', tabs($T, $s, 's', array_filter(['p' => 'recharge', 'q' => $f])), '<form class="find"><input type="hidden" name="p" value="recharge"><input type="hidden" name="s" value="all">', input('q', 'খুঁজুন', $f, 'type="search" placeholder="মোবাইল বা TrxID"'), '<button>দেখুন</button></form>';
if ($s !== 'all') { $w .= ' AND r.status=?'; $a[] = $s; } [$lim, $pg] = pager((int)val("SELECT COUNT(*) FROM recharges r WHERE $w", $a), array_filter(['p' => 'recharge', 's' => $s, 'q' => $f]), 30);
$l = rows("SELECT r.*,u.name uname FROM recharges r LEFT JOIN users u ON u.id=r.user_id WHERE $w ORDER BY " . ($s === 'pending' ? 'r.id' : 'r.id DESC') . $lim, $a); if (!$l) echo none($f !== '' ? 'এই খোঁজে কিছু পাওয়া যায়নি।' : ($s === 'pending' ? 'এখন কোনো রিচার্জ বাকি নেই।' : 'এখানে কিছু নেই।'));
echo '<div class="rcs"', $s === 'pending' && $f === '' && get('n') === '' ? ' data-auto="' . (int)val('SELECT COALESCE(MAX(id),0) FROM recharges') . '"' : '', '>';
foreach ($l as $x) {
  $min = (int)((time() - strtotime($x['created_at'])) / 60); $st = $x['status'];
  echo '<div class="card rc"><div class="rch"><b>', h($x['title']), '</b>', $st === 'pending' ? tag($min < 60 ? bn(max(0, $min)) . ' মিনিট আগে' : bn(intdiv($min, 60)) . ' ঘণ্টা আগে', $min >= 25 ? 'cancelled' : 'pending') : tag(RECHARGE_STATUS[$st], $st === 'done' ? 'delivered' : 'cancelled'), '</div><dl><div><dt>রিচার্জ হবে</dt><dd><b class="no">', h($x['phone']), '</b> ', h(OPERATORS[$x['operator']] ?? ''), '</dd></div><div><dt>টাকা পাওয়ার কথা</dt><dd><b>', tk($x['price']), '</b></dd></div><div><dt>TrxID</dt><dd><b class="no">', h($x['trx']), '</b></dd></div><div><dt>পয়েন্ট</dt><dd>', bn($x['points']), '</dd></div><div><dt>অনুরোধ</dt><dd>', bn($x['id']), ', ', when($x['created_at']), $x['uname'] !== null ? '<br><a href="?p=users&id=' . $x['user_id'] . '">' . h($x['uname']) . '</a>' : '', '</dd></div>', $x['done_at'] ? '<div><dt>' . ($st === 'done' ? 'দেওয়া হয়েছে' : 'বাতিল হয়েছে') . '</dt><dd>' . when($x['done_at']) . '</dd></div>' : '', $x['why'] !== '' ? '<div><dt>কারণ</dt><dd>' . h($x['why']) . '</dd></div>' : '', '</dl>', $x['note'] !== '' ? '<p class="help"><b>' . h($x['note']) . '</b></p>' : '';
  if ($st === 'pending') echo '<div class="acts">', btn('set', ['id' => $x['id'], 'to' => 'done'], 'রিচার্জ দিয়েছি', '', 'বিকাশে টাকা মিলেছে আর রিচার্জ পাঠানো হয়েছে?'), '</div><details><summary>বাতিল করুন</summary>', form('set', ['id' => $x['id'], 'to' => 'rejected']), input('why', 'কেন বাতিল', '', 'required placeholder="যেমন: এই TrxID-তে টাকা আসেনি"', 'কাস্টমার এটা দেখতে পাবে'), '<button class="danger">বাতিল করুন</button></form></details>';
  else echo '<details><summary>ভুল হয়েছে?</summary>', btn('set', ['id' => $x['id'], 'to' => 'pending'], 'আবার অপেক্ষমাণ করুন', 'ghost', $st === 'done' ? 'পয়েন্ট ফেরত নেওয়া হবে। আবার অপেক্ষমাণ করবেন?' : 'আবার অপেক্ষমাণ করবেন?'), '</details>';
  echo '</div>';
}
echo '</div>', $pg;
