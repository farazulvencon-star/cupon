// অ্যাপ আর প্যানেল দুই জায়গাতেই লাগে: প্যাকেটের আঁকা ছবি, আর ব্যানার
function one(k, a, b) {
  if (k === 'pouch') return '<path d="M-30-42h60l-3 8 5 70 -2 8h-60l-2-8 5-70z" fill="' + a + '"/><path d="M-27-34h54" stroke="#fff" stroke-opacity=".5" stroke-width="2"/><circle cy="2" r="19" fill="' + b + '"/><path d="M-16 32h32" stroke="#fff" stroke-width="4" stroke-linecap="round"/>';
  if (k === 'bottle') return '<rect x="-8" y="-52" width="16" height="13" rx="3" fill="' + b + '"/><path d="M-9-38H9c0 10 14 12 14 27v45c0 6-4 10-10 10h-26c-6 0-10-4-10-10v-45c0-15 14-17 14-27z" fill="' + a + '"/><rect x="-23" y="-4" width="46" height="29" fill="' + b + '"/><path d="M-12 7h24M-8 15H8" stroke="' + a + '" stroke-width="3.5" stroke-linecap="round"/>';
  if (k === 'jar') return '<rect x="-25" y="-42" width="50" height="16" rx="4" fill="#3B2340"/><rect x="-30" y="-27" width="60" height="71" rx="10" fill="' + a + '"/><rect x="-30" y="-9" width="60" height="34" fill="' + b + '"/><path d="M-14 3h28M-9 13H9" stroke="' + a + '" stroke-width="4" stroke-linecap="round"/>';
  return '<path d="M-44-12l12-12h76l-12 12z" fill="' + b + '"/><path d="M32-12l12-12v38l-12 14z" fill="#3B2340" fill-opacity=".45"/><rect x="-44" y="-12" width="76" height="40" fill="' + a + '"/><path d="M-32 3H8M-32 14h24" stroke="' + b + '" stroke-width="5" stroke-linecap="round"/>';
}

var BANNER_ART = {
  gift: '<rect x="18" y="52" width="84" height="56" rx="5" fill="#fff"/><rect x="11" y="34" width="98" height="22" rx="5" fill="#FFB31A"/><path d="M53 34h14v74H53z" fill="#E8482F"/><path d="M60 34C42 34 34 25 38 17s18-5 22 17c4-22 18-25 22-17s-4 17-22 17z" fill="none" stroke="#E8482F" stroke-width="7" stroke-linejoin="round"/><g transform="rotate(-14 26 100)"><path d="M-8 84h62v9a7 7 0 000 14v9H-8v-9a7 7 0 000-14z" fill="#FFE39A"/><path d="M8 95h30M8 105h20" stroke="#8A5A00" stroke-width="4" stroke-linecap="round"/></g>',
  combo: '<g transform="translate(30 58) scale(.9)">' + one('bottle', '#2F8F4E', '#D9F27C') + '</g><g transform="translate(94 64) scale(.78)">' + one('jar', '#C2341D', '#FFD9C7') + '</g><g transform="translate(61 66)">' + one('pouch', '#2457A6', '#8FD0F5') + '</g>',
  kitchen: '<g transform="translate(34 58)">' + one('bottle', '#C98A00', '#FFE28A') + '</g><g transform="translate(83 66) scale(.95)">' + one('jar', '#D98E04', '#FFF0C2') + '</g>',
  clean: '<g transform="translate(38 66)">' + one('pouch', '#2457A6', '#8FD0F5') + '</g><g transform="translate(88 58)">' + one('bottle', '#2F8F4E', '#D9F27C') + '</g>',
  soap: '<g transform="translate(62 50)">' + one('box', '#7C9A3B', '#EDF3C9') + '</g><g transform="translate(54 92) scale(.9)">' + one('box', '#C95D86', '#FBE1EA') + '</g>',
  cash: '<g transform="rotate(-9 60 60)"><rect x="6" y="30" width="96" height="54" rx="7" fill="#BFE8C8"/><rect x="13" y="37" width="82" height="40" rx="4" fill="none" stroke="#2C7A45" stroke-width="3"/><circle cx="54" cy="57" r="13" fill="#2C7A45"/></g><path d="M34 74h62v36a5 5 0 01-5 5H39a5 5 0 01-5-5z" fill="#D9A066"/><path d="M34 74l8-12h46l8 12z" fill="#F0C08A"/><path d="M58 62h14v24l-7-5-7 5z" fill="#B87333"/>'
};
// ছবি থাকলে ছবি, নইলে রঙের ওপর লেখা ও আঁকা ছবি। লেখার রং পেছনের রং দেখে সাদা বা কালো হয়
function bannerHtml(b, server) {
  var e = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); };
  if (b.image) return '<img src="' + server + 'media.php?f=' + e(b.image) + '" alt="' + e(b.title) + '">';
  var c = /^#[0-9a-f]{6}$/i.test(b.color) ? b.color : '#4A1D52', l = [1, 3, 5].reduce(function (s, i, k) { var v = parseInt(c.substr(i, 2), 16) / 255; return s + [.2126, .7152, .0722][k] * (v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4)); }, 0);
  return '<span class="tban' + (l > .3 ? ' dark' : '') + '" style="background:' + c + '"><span class="tx"><b>' + e(b.title) + '</b>' + (b.sub ? '<span>' + e(b.sub) + '</span>' : '') + '</span>' + (BANNER_ART[b.art] ? '<svg viewBox="-6 0 126 120" aria-hidden="true">' + BANNER_ART[b.art] + '</svg>' : '') + '</span>';
}
