<?php
if ($do === 'save') {
  $v = ['shop_name' => text(post('shop_name'), 40, 'দোকানের নাম লিখুন।'), 'phone' => text(post('phone'), 30), 'facebook_url' => text(post('facebook_url'), 250), 'notice' => text(post('notice'), 300),
    'coupon_title' => text(post('coupon_title'), 60, 'কুপন কার্ডের শিরোনাম লিখুন।'), 'coupon_text' => text(post('coupon_text'), 160)];
  if ($v['facebook_url'] !== '' && !preg_match('~^https://([a-z0-9-]+\.)?(facebook\.com|fb\.com|fb\.me)/\S+$~i', $v['facebook_url'])) throw new UserError('ফেসবুক লিংক https://www.facebook.com/ দিয়ে শুরু হতে হবে।');
  foreach (['color_main', 'color_accent'] as $k) { if (!preg_match('/^#[0-9a-f]{6}$/i', post($k))) throw new UserError('রং ঠিক নেই।'); $v[$k] = post($k); }
  $v['delivery_fee'] = (string)money('delivery_fee', 'ডেলিভারি চার্জ লিখুন। ফ্রি হলে ০ দিন।');
  $d = (int)digits(post('coupon_days')); if ($d < 1 || $d > 3650) throw new UserError('মেয়াদ ১ থেকে ৩৬৫০ দিনের মধ্যে দিন।'); $v['coupon_days'] = (string)$d;
  foreach (['on_shop', 'on_coupon', 'on_draw', 'on_seller', 'exclude_winners'] as $k) $v[$k] = post($k) ? '1' : '0';
  $oldLogo = setting('logo'); $img = upload('logo', 512, true);
  if ($img) $v['logo'] = $img; elseif (post('logo_off')) $v['logo'] = '';
  $ch = array_keys(array_diff_assoc($v, settings()));
  tx(function () use ($v) { foreach ($v as $k => $x) q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $x]); });
  if (isset($v['logo']) && $oldLogo !== '') drop_image($oldLogo);
  if ($ch) logit('সেটিংস বদল: ' . implode(', ', $ch)); flash('সেটিংস সেভ হয়েছে। অ্যাপ আবার খুললে নতুন সেটিংস দেখাবে।'); go('?p=settings');
}
$g = fn($k) => $old ? ($old[$k] ?? '') : setting($k);
$lg = setting('logo');
echo form('save', [], 'enctype="multipart/form-data"'), '<div class="card"><h3>দোকান</h3>', $lg !== '' ? '<img class="prev lg" src="../media.php?f=' . h($lg) . '" alt="এখনকার লোগো">' : '', '<label class="f"><span>সাইট লোগো</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><small>চারকোনা PNG সবচেয়ে ভালো। অ্যাপ, প্যানেল আর কুপন শিটে দেখাবে।</small></label>', $lg !== '' ? check('logo_off', 'লোগো সরিয়ে দাও', false) : '', input('shop_name', 'দোকানের নাম', $g('shop_name'), 'required', 'অ্যাপের ভেতরে ওপরে এই নাম দেখায়'), input('phone', 'যোগাযোগের নম্বর', $g('phone'), 'type="tel"'), input('facebook_url', 'ফেসবুক পেজের লিংক', $g('facebook_url'), 'type="url" placeholder="https://www.facebook.com/yourpage"'), area('notice', 'হোমের নোটিশ', $g('notice'), 'ফাঁকা রাখলে দেখাবে না'), input('delivery_fee', 'ডেলিভারি চার্জ (টাকা)', $g('delivery_fee'), 'inputmode="numeric" required', 'ফ্রি হলে ০'), '<div class="two">', input('color_main', 'মূল রং', $g('color_main'), 'type="color"', 'গাঢ় রং দিন'), input('color_accent', 'দ্বিতীয় রং', $g('color_accent'), 'type="color"', 'হালকা রং দিন'), '</div></div>',
  '<div class="card" id="coupon"><h3>কুপন ও ড্র</h3>', input('coupon_days', 'কুপনের মেয়াদ (দিন)', $g('coupon_days'), 'inputmode="numeric" required', 'অ্যাক্টিভ করার পর কত দিন চলবে। এরপর থেকে অ্যাক্টিভ হওয়া কুপনে প্রযোজ্য, আগেরগুলো "কার্ড নম্বর" পাতায় বদলানো যায়।'), input('coupon_title', 'হোমের কুপন শিরোনাম', $g('coupon_title'), 'required'), input('coupon_text', 'হোমের কুপন লেখা', $g('coupon_text')), check('exclude_winners', 'একবার জেতা কার্ড পরের ড্রতে বাদ দাও', $g('exclude_winners') === '1'), '</div>',
  '<div class="card"><h3>অ্যাপে কী কী চালু থাকবে</h3>', check('on_shop', 'অর্ডার নেওয়া', $g('on_shop') === '1'), check('on_coupon', 'কুপন অ্যাক্টিভেশন', $g('on_coupon') === '1'), check('on_draw', 'লাকি ড্র', $g('on_draw') === '1'), check('on_seller', 'সেলার রেজিস্ট্রেশন', $g('on_seller') === '1'), '</div><button>সব সেভ করুন</button></form>';
