<?php
if ($do === 'pass') {
  if (!password_verify(post('now'), val('SELECT pass FROM admins WHERE id=?', [$me['id']]))) throw new UserError('এখনকার পাসওয়ার্ড ঠিক নেই।');
  if (strlen(post('new')) < 10) throw new UserError('নতুন পাসওয়ার্ড অন্তত ১০ অক্ষরের দিন।');
  $np = password_hash(post('new'), PASSWORD_DEFAULT); q('UPDATE admins SET pass=? WHERE id=?', [$np, $me['id']]); $_SESSION['mark'] = pass_mark($np); session_regenerate_id(true); logit('নিজের পাসওয়ার্ড বদল'); flash('পাসওয়ার্ড বদলেছে। অন্য কোথাও এই অ্যাকাউন্টে লগইন করা থাকলে সেটা বের হয়ে গেছে।'); go('?p=admins');
}
if ($do === 'add') {
  $m = strtolower(text(post('email'), 120)); if (!filter_var($m, FILTER_VALIDATE_EMAIL)) throw new UserError('সঠিক ইমেইল দিন।'); if (strlen(post('new')) < 10) throw new UserError('পাসওয়ার্ড অন্তত ১০ অক্ষরের দিন।');
  try { q('INSERT INTO admins (name,email,pass,created_at) VALUES (?,?,?,?)', [text(post('name'), 80, 'নাম লিখুন।'), $m, password_hash(post('new'), PASSWORD_DEFAULT), now()]); } catch (PDOException $e) { if (dup($e)) throw new UserError('এই ইমেইলে আগেই অ্যাডমিন আছে।'); throw $e; }
  logit("নতুন অ্যাডমিন: $m"); flash('অ্যাডমিন যোগ হয়েছে।'); go('?p=admins');
}
if ($do === 'del') { if ((int)post('id') === (int)$me['id']) throw new UserError('নিজেকে মোছা যায় না।'); logit('অ্যাডমিন মুছেছে: ' . val('SELECT email FROM admins WHERE id=?', [(int)post('id')])); q('DELETE FROM admins WHERE id=?', [(int)post('id')]); flash('অ্যাডমিন মুছে গেছে।'); go('?p=admins'); }
echo '<p class="help">সব অ্যাডমিন প্যানেলের সবকিছু বদলাতে পারে। শুধু বিশ্বস্ত মানুষকে যোগ করুন।</p>';
foreach (rows('SELECT * FROM admins ORDER BY id') as $a) echo '<div class="card line"><div><b>', h($a['name']), '</b><small>', h($a['email']), '</small></div>', $a['id'] == $me['id'] ? tag('আপনি') : btn('del', ['id' => $a['id']], 'মুছুন', 'danger', 'এই অ্যাডমিনকে মুছবেন?'), '</div>';
echo '<details class="card"><summary><b>নতুন অ্যাডমিন</b></summary>', form('add'), input('name', 'নাম', '', 'required'), input('email', 'ইমেইল', '', 'type="email" required'), input('new', 'পাসওয়ার্ড', '', 'type="password" required autocomplete="new-password"', 'অন্তত ১০ অক্ষর'), '<button>যোগ করুন</button></form></details><details class="card"><summary><b>নিজের পাসওয়ার্ড বদলান</b></summary>', form('pass'), input('now', 'এখনকার পাসওয়ার্ড', '', 'type="password" required autocomplete="current-password"'), input('new', 'নতুন পাসওয়ার্ড', '', 'type="password" required autocomplete="new-password"', 'অন্তত ১০ অক্ষর'), '<button>বদলান</button></form></details>';
