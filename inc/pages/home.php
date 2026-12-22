<?php
$d = date('Y-m-d 00:00:00');
$cells = [
  ['orders&s=pending', 'নতুন অর্ডার', bn(val("SELECT COUNT(*) FROM orders WHERE status='pending'"))],
  ['orders', 'আজকের বিক্রি', tk(val("SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at>=? AND status<>'cancelled'", [$d]))],
  ['sellers&s=pending', 'সেলার আবেদন', bn(val("SELECT COUNT(*) FROM sellers WHERE status='pending'"))],
  ['sellers', 'সেলারদের কাছে বাকি', tk(val('SELECT ' . DUE_SQL . ' FROM seller_entries'))],
  ['cards', 'ড্রয়ের জন্য চালু কার্ড', bn(pool_count())],
  ['users', 'মোট ইউজার', bn(val('SELECT COUNT(*) FROM users'))],
];
echo '<div class="stats">'; foreach ($cells as $c) echo '<a href="?p=', $c[0], '"><span>', $c[1], '</span><b>', $c[2], '</b></a>'; echo '</div>';
echo '<h2>সর্বশেষ অর্ডার</h2>';
$l = rows('SELECT * FROM orders ORDER BY id DESC LIMIT 8');
echo $l ? '' : none('এখনো কোনো অর্ডার আসেনি।');
foreach ($l as $o) echo '<a class="card line" href="?p=orders&id=', $o['id'], '"><div><b>', bn($o['id']), ' · ', h($o['name']), '</b><small>', when($o['created_at']), '</small></div><div class="r"><b>', tk($o['total']), '</b>', tag(ORDER_STATUS[$o['status']], $o['status']), '</div></a>';
echo '<h2>প্যানেলের কাজের তালিকা</h2><div class="card">';
$a = rows('SELECT * FROM audit ORDER BY id DESC LIMIT 12'); echo $a ? '' : none('এখনো কিছু নেই।');
foreach ($a as $x) echo '<p class="log">', h($x['action']), '<small>', h($x['admin']), ', ', when($x['created_at']), '</small></p>';
echo '</div>';
