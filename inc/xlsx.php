<?php
declare(strict_types=1);
// সাজানো Excel ফাইল: রঙিন শিরোনাম, টেবিল, ফিল্টার, মাপমতো কলাম। কোনো বাড়তি লাইব্রেরি বা zip এক্সটেনশন লাগে না।
// কোড ও কার্ড নম্বরের কলাম মোটা অক্ষরে, টাকার কলাম কমা দিয়ে, তারিখ আসল তারিখ হিসেবে বসে।
const XLSX_CODE = ['কুপন নম্বর', 'কার্ড নম্বর'];
const XLSX_MONEY = ['ডেলিভারি', 'মোট', 'দাম'];
function xlsx_text(string $s): string { return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($s)), ENT_XML1 | ENT_QUOTES); }
// লেখা কতটা চওড়া: বাংলা কার ও হসন্ত আলাদা জায়গা নেয় না, তাই গোনা হয় না
function xlsx_width(string $s): float { return mb_strlen(preg_replace('/\p{Mn}/u', '', $s)) * 1.15; }
function xlsx_col(int $i): string { return ($i > 25 ? chr(64 + intdiv($i, 26)) : '') . chr(65 + $i % 26); }
function xlsx_build(string $title, array $heads, iterable $rows): string {
  $n = count($heads); $last = xlsx_col($n - 1); $w = array_map(fn($x) => xlsx_width($x) + 6, $heads); $r = 1; // +6: ফিল্টারের তীরের জায়গা
  $body = '<row r="1" ht="30" customHeight="1">'; foreach ($heads as $i => $x) $body .= '<c r="' . xlsx_col($i) . '1" s="1" t="inlineStr"><is><t>' . xlsx_text($x) . '</t></is></c>'; $body .= '</row>';
  foreach ($rows as $row) {
    $r++; $row = array_values($row); $ln = max(1, ...array_map(fn($x) => (int)ceil(xlsx_width((string)$x) / 42), $row)); // লম্বা ঠিকানা বা পণ্যের তালিকায় সারি উঁচু হয়
    $body .= '<row r="' . $r . '" ht="' . (6 + 16 * min(20, $ln)) . '" customHeight="1">';
    foreach ($row as $i => $x) {
      $x = trim((string)$x); $at = '<c r="' . xlsx_col($i) . $r . '" s="'; $code = in_array($heads[$i], XLSX_CODE, true);
      if ($x === '') { $body .= $at . '2"/>'; continue; }
      if (!$code && preg_match('/^(0|[1-9]\d{0,8})$/', $x)) { $body .= $at . (in_array($heads[$i], XLSX_MONEY, true) ? 5 : 4) . '"><v>' . $x . '</v></c>'; $w[$i] = max($w[$i], strlen($x) + 4); continue; }
      if (preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $x)) { $body .= $at . '6"><v>' . round((strtotime($x . ' UTC') + 25569 * 86400) / 86400 + 0.000001, 8) . '</v></c>'; $w[$i] = max($w[$i], 22); continue; }
      $body .= $at . ($code ? 3 : 2) . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_text($x) . '</t></is></c>'; $w[$i] = max($w[$i], xlsx_width($x) * ($code ? 1.25 : 1) + 3);
    }
    $body .= '</row>';
  }
  if ($r === 1) { $r = 2; $body .= '<row r="2" ht="22" customHeight="1"/>'; } // Excel টেবিলে অন্তত একটা সারি লাগে
  $cols = ''; foreach ($w as $i => $x) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . round(min(48, max(11, $x)), 1) . '" customWidth="1"/>';
  $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'; $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'; $pr = 'http://schemas.openxmlformats.org/package/2006/relationships'; $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
  $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"; $ref = "A1:$last$r"; $foot = str_replace('&', '&&', $title);
  $font = fn($sz, $x = '', $name = 'Nirmala UI') => '<font>' . $x . '<sz val="' . $sz . '"/><color rgb="' . ($x === '<b/>' && $sz === 12 ? 'FFFFFFFF' : 'FF1B2B3A') . '"/><name val="' . $name . '"/><family val="2"/></font>';
  $xf = fn($f, $fill, $num, $al) => '<xf numFmtId="' . $num . '" fontId="' . $f . '" fillId="' . $fill . '" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" ' . $al . '/></xf>';
  $side = fn($s) => '<' . $s . ' style="thin"><color rgb="FFC9D8E4"/></' . $s . '>';
  $heads_xml = ''; foreach ($heads as $i => $x) $heads_xml .= '<tableColumn id="' . ($i + 1) . '" name="' . xlsx_text($x) . '"/>';
  return xlsx_zip([
    '[Content_Types].xml' => $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . $ct . 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $ct . 'worksheet+xml"/><Override PartName="/xl/tables/table1.xml" ContentType="' . $ct . 'table+xml"/><Override PartName="/xl/styles.xml" ContentType="' . $ct . 'styles+xml"/></Types>',
    '_rels/.rels' => $xml . '<Relationships xmlns="' . $pr . '"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
    'xl/workbook.xml' => $xml . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets><sheet name="' . xlsx_text(mb_substr(trim(preg_replace('/[\[\]:*?\/\\\\\']+/u', ' ', $title)) ?: 'তালিকা', 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">\'' . xlsx_text(mb_substr(trim(preg_replace('/[\[\]:*?\/\\\\\']+/u', ' ', $title)) ?: 'তালিকা', 0, 31)) . '\'!$1:$1</definedName></definedNames></workbook>',
    'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="' . $pr . '"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
    'xl/styles.xml' => $xml . '<styleSheet xmlns="' . $ns . '"><numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy\ hh:mm\ AM/PM"/></numFmts><fonts count="3">' . $font(11) . $font(12, '<b/>') . $font(13, '<b/>', 'Consolas') . '</fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0274B3"/></patternFill></fill></fills><borders count="2"><border/><border>' . $side('left') . $side('right') . $side('top') . $side('bottom') . '</border></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="7"><xf xfId="0"/>'
      . $xf(1, 2, 0, 'horizontal="center"') . $xf(0, 0, 49, 'horizontal="left" indent="1" wrapText="1"') . $xf(2, 0, 49, 'horizontal="center"') . $xf(0, 0, 1, 'horizontal="center"') . $xf(0, 0, 3, 'horizontal="right" indent="1"') . $xf(0, 0, 164, 'horizontal="center"') . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
    'xl/worksheets/sheet1.xml' => $xml . '<worksheet xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="' . $ref . '"/><sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="22"/><cols>' . $cols . '</cols><sheetData>' . $body . '</sheetData><printOptions horizontalCentered="1"/><pageMargins left="0.4" right="0.4" top="0.7" bottom="0.6" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="' . ($n > 5 ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="0"/><headerFooter><oddHeader>' . xlsx_text('&C&"Nirmala UI,Bold"&14' . (preg_match('/^\d/', $foot) ? ' ' : '') . $foot) . '</oddHeader><oddFooter>' . xlsx_text('&C&P / &N') . '</oddFooter></headerFooter><tableParts count="1"><tablePart r:id="rId1"/></tableParts></worksheet>',
    'xl/worksheets/_rels/sheet1.xml.rels' => $xml . '<Relationships xmlns="' . $pr . '"><Relationship Id="rId1" Type="' . $rel . '/table" Target="../tables/table1.xml"/></Relationships>',
    'xl/tables/table1.xml' => $xml . '<table xmlns="' . $ns . '" id="1" name="Table1" displayName="Table1" ref="' . $ref . '" totalsRowShown="0"><autoFilter ref="' . $ref . '"/><tableColumns count="' . $n . '">' . $heads_xml . '</tableColumns><tableStyleInfo name="TableStyleLight9" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/></table>',
  ]);
}
function xlsx_zip(array $files): string {
  $out = $dir = ''; $t = (date('G') << 11) | ((int)date('i') << 5) | ((int)date('s') >> 1); $d = ((date('Y') - 1980) << 9) | (date('n') << 5) | (int)date('j');
  foreach ($files as $name => $data) {
    $z = gzdeflate($data, 6); $h = pack('vvvvvVVVvv', 20, 0x800, 8, $t, $d, crc32($data), strlen($z), strlen($data), strlen($name), 0);
    $dir .= "PK\x01\x02" . pack('v', 20) . $h . pack('vvvVV', 0, 0, 0, 0, strlen($out)) . $name; $out .= "PK\x03\x04" . $h . $name . $z;
  }
  return $out . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($out), 0);
}
