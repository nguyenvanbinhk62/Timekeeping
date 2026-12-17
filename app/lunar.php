<?php defined('APP') || exit;
/* Âm lịch Việt Nam (múi giờ +7) theo thuật toán của Hồ Ngọc Đức, kèm ngày lễ. */

function lunar_jd($d, $m, $y) {
  $a = intdiv(14 - $m, 12); $y2 = $y + 4800 - $a; $m2 = $m + 12 * $a - 3;
  return $d + intdiv(153 * $m2 + 2, 5) + 365 * $y2 + intdiv($y2, 4) - intdiv($y2, 100) + intdiv($y2, 400) - 32045;
}
function lunar_new_moon($k, $tz = 7) {
  $T = $k / 1236.85; $T2 = $T * $T; $T3 = $T2 * $T; $dr = M_PI / 180;
  $Jd1 = 2415020.75933 + 29.53058868 * $k + 0.0001178 * $T2 - 0.000000155 * $T3;
  $Jd1 += 0.00033 * sin((166.56 + 132.87 * $T - 0.009173 * $T2) * $dr);
  $M = 359.2242 + 29.10535608 * $k - 0.0000333 * $T2 - 0.00000347 * $T3;
  $Mpr = 306.0253 + 385.81691806 * $k + 0.0107306 * $T2 + 0.00001236 * $T3;
  $F = 21.2964 + 390.67050646 * $k - 0.0016528 * $T2 - 0.00000239 * $T3;
  $C1 = (0.1734 - 0.000393 * $T) * sin($M * $dr) + 0.0021 * sin(2 * $dr * $M);
  $C1 = $C1 - 0.4068 * sin($Mpr * $dr) + 0.0161 * sin($dr * 2 * $Mpr);
  $C1 = $C1 - 0.0004 * sin($dr * 3 * $Mpr);
  $C1 = $C1 + 0.0104 * sin($dr * 2 * $F) - 0.0051 * sin($dr * ($M + $Mpr));
  $C1 = $C1 - 0.0074 * sin($dr * ($M - $Mpr)) + 0.0004 * sin($dr * (2 * $F + $M));
  $C1 = $C1 - 0.0004 * sin($dr * (2 * $F - $M)) - 0.0006 * sin($dr * (2 * $F + $Mpr));
  $C1 = $C1 + 0.0010 * sin($dr * (2 * $F - $Mpr)) + 0.0005 * sin($dr * (2 * $Mpr + $M));
  $dt = $T < -11 ? 0.001 + 0.000839 * $T + 0.0002261 * $T2 - 0.00000845 * $T3 - 0.000000081 * $T * $T3 : -0.000278 + 0.000265 * $T + 0.000262 * $T2;
  return (int)floor($Jd1 + $C1 - $dt + 0.5 + $tz / 24);
}
function lunar_sun_long($jdn, $tz = 7) {
  $T = ($jdn - 2451545.5 - $tz / 24) / 36525; $T2 = $T * $T; $dr = M_PI / 180;
  $M = 357.52910 + 35999.05030 * $T - 0.0001559 * $T2 - 0.00000048 * $T * $T2;
  $L0 = 280.46645 + 36000.76983 * $T + 0.0003032 * $T2;
  $DL = (1.914600 - 0.004817 * $T - 0.000014 * $T2) * sin($dr * $M) + (0.019993 - 0.000101 * $T) * sin($dr * 2 * $M) + 0.000290 * sin($dr * 3 * $M);
  $L = ($L0 + $DL) * $dr; $L -= M_PI * 2 * floor($L / (M_PI * 2));
  return (int)floor($L / M_PI * 6);
}
function lunar_month11($y) {
  static $c = []; if (isset($c[$y])) return $c[$y];
  $k = (int)floor((lunar_jd(31, 12, $y) - 2415021) / 29.530588853);
  $nm = lunar_new_moon($k);
  if (lunar_sun_long($nm) >= 9) $nm = lunar_new_moon($k - 1);
  return $c[$y] = $nm;
}
function lunar_leap_offset($a11) {
  $k = (int)floor(($a11 - 2415021.076998695) / 29.530588853 + 0.5);
  $i = 1; $arc = lunar_sun_long(lunar_new_moon($k + $i));
  do { $last = $arc; $i++; $arc = lunar_sun_long(lunar_new_moon($k + $i)); } while ($arc != $last && $i < 14);
  return $i - 1;
}
/** @return array [ngày, tháng, năm, nhuận(0|1)] âm lịch */
function solar2lunar($d, $m, $y) {
  $day = lunar_jd($d, $m, $y);
  $k = (int)floor(($day - 2415021.076998695) / 29.530588853);
  $start = lunar_new_moon($k + 1); if ($start > $day) $start = lunar_new_moon($k);
  $a11 = lunar_month11($y); $b11 = $a11;
  if ($a11 >= $start) { $ly = $y; $a11 = lunar_month11($y - 1); } else { $ly = $y + 1; $b11 = lunar_month11($y + 1); }
  $ld = $day - $start + 1; $diff = (int)floor(($start - $a11) / 29); $leap = 0; $lm = $diff + 11;
  if ($b11 - $a11 > 365) { $lo = lunar_leap_offset($a11); if ($diff >= $lo) { $lm = $diff + 10; if ($diff == $lo) $leap = 1; } }
  if ($lm > 12) $lm -= 12;
  if ($lm >= 11 && $diff < 4) $ly -= 1;
  return [$ld, $lm, $ly, $leap];
}
function can_chi($y) {
  return ['Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ', 'Canh', 'Tân', 'Nhâm', 'Quý'][($y + 6) % 10] . ' ' . ['Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi', 'Thân', 'Dậu', 'Tuất', 'Hợi'][($y + 8) % 12];
}

/* ---------- Lịch nghỉ lễ thực tế lấy từ Internet (lịch công khai "Ngày lễ ở Việt Nam" của Google) ---------- */
const HOL_ICS = 'https://calendar.google.com/calendar/ical/vi.vietnamese%23holiday%40group.v.calendar.google.com/public/basic.ics';

/** Tải lịch, lưu vào bảng holidays_net. Trả về số ngày đã lưu; lỗi thì ném RuntimeException. */
function hol_net_update($timeout = 15) {
  set_setting('hol_net_try', (string)time());
  if (function_exists('curl_init')) {
    $ch = curl_init(HOL_ICS);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => min(8, $timeout), CURLOPT_USERAGENT => 'SoCong']);
    $txt = curl_exec($ch); $err = curl_error($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($txt === false || $code !== 200) throw new RuntimeException('Không tải được lịch ngày lễ' . ($err ? ': ' . $err : " (HTTP $code)") . '. Kiểm tra kết nối Internet.');
  } else {
    $txt = @file_get_contents(HOL_ICS, false, stream_context_create(['http' => ['timeout' => $timeout, 'user_agent' => 'SoCong']]));
    if ($txt === false) throw new RuntimeException('Không tải được lịch ngày lễ. Kiểm tra kết nối Internet (hoặc bật extension=curl trong php.ini).');
  }
  if (!str_contains($txt, 'BEGIN:VCALENDAR')) throw new RuntimeException('Dữ liệu lịch ngày lễ không hợp lệ.');
  $txt = preg_replace("/\r?\n[ \t]/", '', $txt); // gộp dòng bị ngắt theo chuẩn iCalendar
  $unesc = fn($s) => trim(str_replace(['\\n', '\\N', '\\,', '\\;', '\\\\'], ["\n", "\n", ',', ';', '\\'], $s));
  $days = [];
  foreach (array_slice(explode('BEGIN:VEVENT', $txt), 1) as $ev) {
    if (!preg_match('/^DTSTART[^:\r\n]*:(\d{8})/m', $ev, $s)) continue;
    $e = preg_match('/^DTEND[^:\r\n]*:(\d{8})/m', $ev, $x) ? $x[1] : null;
    $sum = preg_match('/^SUMMARY[^:\r\n]*:(.*)$/m', $ev, $x) ? $unesc($x[1]) : '';
    $desc = preg_match('/^DESCRIPTION[^:\r\n]*:(.*)$/m', $ev, $x) ? $unesc($x[1]) : '';
    // "Ngày lễ" = nghỉ hưởng lương; "Ngày làm việc ..." = ngày đi làm bù; các ngày kỷ niệm khác bỏ qua
    if (preg_match('/^ngày làm việc/iu', $sum)) $kind = 'work';
    elseif (preg_match('/^ngày lễ(?! kỷ niệm)/iu', $desc)) $kind = 'off';
    else continue;
    $ts = strtotime($s[1]); $end = $e ? strtotime($e) : $ts + 86400;
    for ($t = $ts; $t < $end && $t < $ts + 40 * 86400; $t += 86400) {
      $d = date('Y-m-d', $t); $cur = $days[$d] ?? null;
      if ($cur && $cur['kind'] === 'off' && $kind === 'work') continue;
      $days[$d] = ['kind' => $kind, 'name' => $cur && $cur['kind'] === $kind && $cur['name'] !== $sum ? $cur['name'] . ' · ' . $sum : $sum];
    }
  }
  if (count(array_filter($days, fn($x) => $x['kind'] === 'off')) < 5) throw new RuntimeException('Lịch tải về không có đủ ngày lễ, giữ nguyên dữ liệu cũ.');
  ksort($days); $from = substr(array_key_first($days), 0, 4) . '-01-01'; $to = substr(array_key_last($days), 0, 4) . '-12-31';
  q('DELETE FROM holidays_net WHERE d BETWEEN ? AND ?', $from, $to);
  foreach ($days as $d => $x) q('INSERT INTO holidays_net(d,name,kind) VALUES(?,?,?)', $d, mb_substr($x['name'], 0, 150), $x['kind']);
  set_setting('hol_net_at', date('Y-m-d H:i:s'));
  return count($days);
}
/** Tự cập nhật lịch lễ mỗi 30 ngày (thử lại tối đa 1 lần/ngày nếu mất mạng). Lỗi thì bỏ qua: lịch vẫn dùng quy tắc tự tính. */
function hol_net_auto() {
  $at = setting('hol_net_at');
  if (($at !== '' && strtotime($at) > time() - 30 * 86400) || (int)setting('hol_net_try') > time() - 86400) return;
  try { hol_net_update(5); } catch (Throwable $e) { error_log('hol_net_auto: ' . $e->getMessage()); }
}
/** Năm $y đã có lịch nghỉ lễ đầy đủ từ Internet chưa. */
function hol_net_has($y) {
  static $c = []; return $c[$y] ??= q("SELECT COUNT(*) FROM holidays_net WHERE kind='off' AND d BETWEEN ? AND ?", "$y-01-01", "$y-12-31")->fetch_row()[0] >= 5;
}

/**
 * Thông tin từng ngày trong tháng: âm lịch, ngày lễ nghỉ hưởng lương (off), sự kiện (events).
 * Ngày nghỉ lễ: nếu đã có lịch từ Internet cho năm đó (gồm nghỉ bù, đổi ngày làm việc theo thông báo hằng năm) thì dùng lịch đó,
 * nếu chưa thì tự tính theo Bộ luật Lao động. Ngày tuỳ chỉnh trong Quản trị (bảng holidays) luôn được ưu tiên cuối cùng:
 * kind=off thêm ngày nghỉ, kind=work bỏ ngày nghỉ.
 */
function cal_month($y, $m) {
  $count = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
  $custom = []; $net = []; $useNet = hol_net_has($y);
  $range = [sprintf('%04d-%02d-01', $y, $m), sprintf('%04d-%02d-%02d', $y, $m, $count)];
  foreach (q('SELECT * FROM holidays WHERE d BETWEEN ? AND ?', ...$range) as $r) $custom[$r['d']] = $r;
  if ($useNet) foreach (q('SELECT * FROM holidays_net WHERE d BETWEEN ? AND ?', ...$range) as $r) $net[$r['d']] = $r;
  $solarOff = ['01-01' => 'Tết Dương lịch', '04-30' => 'Ngày Giải phóng miền Nam', '05-01' => 'Quốc tế Lao động', '09-02' => 'Quốc khánh'];
  if ($y >= 2026) $solarOff['11-24'] = 'Ngày Văn hóa Việt Nam';
  if ($y >= 2027) $solarOff['07-27'] = 'Ngày Tổ quốc tri ân';
  $solarEv = ['02-03' => 'Thành lập Đảng', '02-14' => 'Lễ Tình nhân', '03-08' => 'Quốc tế Phụ nữ', '05-19' => 'Sinh nhật Bác Hồ', '06-01' => 'Quốc tế Thiếu nhi',
    '10-20' => 'Phụ nữ Việt Nam', '11-20' => 'Nhà giáo Việt Nam', '12-22' => 'Quân đội Nhân dân', '12-24' => 'Lễ Giáng sinh'];
  if ($y < 2027) $solarEv['07-27'] = 'Thương binh Liệt sĩ';
  // khoá = 'ngày-tháng' âm lịch
  $lunarOff = ['1-1' => 'Tết Nguyên Đán', '2-1' => 'Mùng 2 Tết', '3-1' => 'Mùng 3 Tết', '4-1' => 'Mùng 4 Tết', '10-3' => 'Giỗ Tổ Hùng Vương'];
  $lunarEv = ['15-1' => 'Rằm tháng Giêng', '3-3' => 'Tết Hàn thực', '15-4' => 'Lễ Phật đản', '5-5' => 'Tết Đoan Ngọ', '15-7' => 'Lễ Vu Lan', '15-8' => 'Tết Trung thu', '23-12' => 'Ông Công ông Táo'];
  $out = [];
  for ($i = 1; $i <= $count; $i++) {
    $ts = mktime(0, 0, 0, $m, $i, $y); $d = date('Y-m-d', $ts); $md = date('m-d', $ts);
    $l = solar2lunar($i, $m, $y); $next = solar2lunar((int)date('j', $ts + 86400), (int)date('n', $ts + 86400), (int)date('Y', $ts + 86400));
    $lk = $l[0] . '-' . $l[1]; $off = null; $ev = [];
    if (isset($solarOff[$md])) $off = $solarOff[$md];
    if (!$l[3] && isset($lunarOff[$lk])) $off = $lunarOff[$lk];
    if ($next[0] == 1 && $next[1] == 1 && !$next[3]) $off = 'Giao thừa (nghỉ Tết)';
    if ($useNet) {
      $off = null;
      if (isset($net[$d])) { if ($net[$d]['kind'] === 'off') $off = $net[$d]['name'] ?: 'Ngày nghỉ lễ'; else $ev[] = $net[$d]['name'] ?: 'Ngày làm việc'; }
    }
    if (isset($solarEv[$md])) $ev[] = $solarEv[$md];
    if (!$l[3] && isset($lunarEv[$lk])) $ev[] = $lunarEv[$lk];
    if (isset($custom[$d])) {
      if ($custom[$d]['kind'] === 'work') { if ($off) $ev[] = $off . ' (đi làm)'; $off = null; $ev[] = $custom[$d]['name'] ?: 'Ngày làm việc'; }
      else $off = $custom[$d]['name'] ?: 'Ngày nghỉ lễ';
    }
    $out[$i] = ['d' => $d, 'w' => (int)date('N', $ts), 'lunar' => $l, 'off' => $off, 'events' => $ev];
  }
  return $out;
}
function lunar_label(array $l) { return $l[0] == 1 ? $l[0] . '/' . $l[1] . ($l[3] ? 'N' : '') : ($l[0] == 15 ? 'Rằm' : (string)$l[0]); }
function lunar_text(array $l) { return 'Ngày ' . $l[0] . ' tháng ' . $l[1] . ($l[3] ? ' (nhuận)' : '') . ' năm ' . can_chi($l[2]); }
