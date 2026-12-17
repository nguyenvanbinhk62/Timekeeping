<?php defined('APP') || exit;

/** Tỉ lệ làm thêm (Quản trị) dưới dạng hệ số. */
function ot_rates() {
  return ['wd' => (float)setting('rate_wd') / 100, 'sun' => (float)setting('rate_sun') / 100, 'hol' => (float)setting('rate_hol') / 100,
          'night' => (float)setting('rate_night') / 100, 'dh' => max(1, (float)setting('day_hours'))];
}
/** Tiền làm thêm: ngày thường & đêm tính theo giờ, Chủ nhật & lễ tính theo ngày (1 ngày = số giờ/ngày). */
function ot_pay($hourly, $wd, $sun, $hol, $night) {
  $r = ot_rates();
  return $hourly * ($wd * $r['wd'] + $sun * $r['dh'] * $r['sun'] + $hol * $r['dh'] * $r['hol'] + $night * $r['night']);
}
/** Ngày thông báo / ngày nhận lương dự kiến của lương tháng $month (vào tháng sau). */
function pay_dates($month) {
  $n = strtotime("$month-01 +1 month"); $last = (int)date('t', $n);
  return [date('Y-m-', $n) . sprintf('%02d', min($last, (int)setting('notice_day'))), date('Y-m-', $n) . sprintf('%02d', min($last, (int)setting('pay_day')))];
}

/**
 * Tính lương một tháng cho một người.
 *  - Chế độ cố định (mặc định): lương cơ bản + chuyên cần + phụ cấp + thưởng + làm thêm − bảo hiểm.
 *    Làm thêm lấy từ lịch: giờ thêm ngày thường, ngày Chủ nhật/lễ đã check, giờ làm đêm.
 *  - Chế độ check-in/check-out: lương theo công thực tế từ giờ vào/ra (như bản cũ).
 */
function salary_calc(array $u, string $month) {
  global $checkinMode;
  $first = strtotime("$month-01"); $count = (int)date('t', $first);
  $rows = [];
  foreach (q('SELECT * FROM days WHERE user_id=? AND d BETWEEN ? AND ? ORDER BY d', $u['id'], "$month-01", "$month-$count") as $r) $rows[$r['d']] = $r;
  $cal = cal_month((int)date('Y', $first), (int)date('n', $first));
  $bonuses = q('SELECT * FROM bonuses WHERE user_id=? AND month=? ORDER BY id', $u['id'], $month)->fetch_all(MYSQLI_ASSOC);
  $bonus = array_sum(array_column($bonuses, 'amount'));
  $r = ot_rates(); $dh = $r['dh'];
  $base = (float)$u['base']; $ins = $base * (float)$u['ins_rate'] / 100;
  $extra = (float)$u['allowance'] + (float)$u['subsidy'] + $bonus;
  $c = compact('rows', 'cal', 'bonuses', 'bonus', 'ins', 'base') + ['mode' => $checkinMode ? 'checkin' : 'fixed', 'first' => $first, 'count' => $count,
    'worked' => 0, 'leave' => 0, 'plan' => 0, 'wd' => 0, 'sun' => 0, 'hol' => 0, 'night' => 0, 'otHours' => 0];

  foreach ($rows as $d => &$row) {
    $i = (int)substr($d, 8); $info = $cal[$i]; $hrs = 0;
    if ($row['t_in'] && $row['t_out']) { $mm = (strtotime($row['t_out']) - strtotime($row['t_in'])) / 60; if ($mm < 0) $mm += 1440; if ($mm > 300) $mm -= $u['lunch']; $hrs = max(0, $mm / 60); }
    $row['hrs'] = $hrs;
    if ($row['type'] === 'plan') { $c['plan']++; continue; } // ngày dự kiến: chưa tính lương
    $c['night'] += (float)$row['night_hours'];
    if (in_array($row['type'], ['work', 'holiday_work'], true)) $c['worked']++; else $c['leave']++;
  }
  unset($row);

  if (!$checkinMode) {
    $hourly = (float)$u['std_hours'] > 0 ? $base / (float)$u['std_hours'] : 0;
    foreach ($rows as $d => $row) {
      if (!in_array($row['type'], ['work', 'holiday_work'], true)) continue;
      $info = $cal[(int)substr($d, 8)]; $x = (float)$row['ot_hours'];
      if ($info['off'] || $row['type'] === 'holiday_work') $c['hol'] += 1 + $x / $dh;
      elseif ($info['w'] == 7) $c['sun'] += 1 + $x / $dh;
      else $c['wd'] += $x;
    }
    $c['hourly'] = $hourly;
    $c['otPay'] = ot_pay($hourly, $c['wd'], $c['sun'], $c['hol'], $c['night']);
    $c['otHours'] = $c['wd'] + ($c['sun'] + $c['hol']) * $dh;
    $c['total'] = max(0, floor($base + $extra + $c['otPay'] - $ins));
    $c['full'] = max(0, floor($base + $extra - $ins));
    $c['lines'] = [
      ['Lương cơ bản', $base], ['Chuyên cần', $u['allowance']], ['Phụ cấp khác', $u['subsidy']],
      ['Làm thêm ngày thường (' . nice($c['wd']) . ' giờ × ' . setting('rate_wd') . '%)', ot_pay($hourly, $c['wd'], 0, 0, 0)],
      ['Làm Chủ nhật (' . nice($c['sun']) . ' ngày × ' . setting('rate_sun') . '%)', ot_pay($hourly, 0, $c['sun'], 0, 0)],
      ['Làm ngày lễ (' . nice($c['hol']) . ' ngày × ' . setting('rate_hol') . '%)', ot_pay($hourly, 0, 0, $c['hol'], 0)],
      ['Làm đêm (' . nice($c['night']) . ' giờ × ' . setting('rate_night') . '%)', ot_pay($hourly, 0, 0, 0, $c['night'])],
      ['Thưởng', $bonus], ['Công đoàn và Bảo hiểm (' . nice($u['ins_rate']) . '%)', -$ins]];
    return $c;
  }

  // Chế độ check-in / check-out
  $auto = (int)$u['saturdays']; for ($i = 1; $i <= $count; $i++) if ($cal[$i]['w'] < 6) $auto++;
  $std = $u['std'] > 0 ? (float)$u['std'] : $auto;
  $cong = $paid = $otw = $sat = 0;
  foreach ($rows as $d => $row) {
    $w = $cal[(int)substr($d, 8)]['w']; $hrs = $row['hrs'];
    if ($row['type'] === 'plan') continue;
    if ($row['type'] === 'leave' || $row['type'] === 'holiday') { $paid++; continue; }
    if ($row['type'] === 'holiday_work') { $paid++; $c['hol'] += $hrs / $dh; $otw += $hrs * $r['hol']; continue; }
    $normal = $w < 6 || ($w == 6 && $hrs > 0 && $sat++ < $u['saturdays']);
    if ($normal) { $cong += min(1, $hrs / $dh); $x = max(0, $hrs - $dh); $c['wd'] += $x; $otw += $x * $r['wd']; }
    else { $c['sun'] += $hrs / $dh; $otw += $hrs * $r['sun']; }
  }
  $dayPay = $std ? $base / $std : 0; $hourly = $dayPay / $dh;
  $payWork = $dayPay * ($cong + $paid); $payOt = $hourly * $otw + $hourly * $c['night'] * $r['night'];
  $c += ['hourly' => $hourly, 'std' => $std, 'cong' => $cong + $paid, 'otPay' => $payOt];
  $c['otHours'] = $c['wd'] + ($c['sun'] + $c['hol']) * $dh;
  $c['total'] = ($cong + $paid + $c['otHours']) > 0 ? max(0, floor($payWork + $payOt + $extra - $ins)) : 0;
  $c['full'] = max(0, floor($base + $extra - $ins));
  $c['lines'] = [['Lương theo công (' . nice($cong + $paid) . '/' . nice($std) . ')', $payWork], ['Làm thêm & làm đêm (' . nice($c['otHours']) . ' giờ)', $payOt],
    ['Chuyên cần', $u['allowance']], ['Phụ cấp khác', $u['subsidy']], ['Thưởng', $bonus], ['Công đoàn và Bảo hiểm (' . nice($u['ins_rate']) . '%)', -$ins]];
  return $c;
}

