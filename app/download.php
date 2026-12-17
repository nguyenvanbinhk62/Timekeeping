<?php defined('APP') || exit;
// Tải file: mẫu import, PDF phiếu lương, thư nháp .eml, sao lưu CSDL. Đã đăng nhập ($me) khi tới đây.
$dl = is_string($_GET['dl']) ? $_GET['dl'] : '';
function send_file($name, $mime, $body) {
  header('Content-Type: ' . $mime); header('Content-Disposition: attachment; filename="' . $name . '"'); header('Content-Length: ' . strlen($body)); echo $body; exit;
}
require __DIR__ . '/slips.php';

if ($dl === 'hist') { // phiếu lương của chính mình từ lịch sử
  $r = q('SELECT * FROM salary_history WHERE id=? AND user_id=?', (int)($_GET['id'] ?? 0), $me['id'])->fetch_assoc();
  if (!$r) exit('Không tìm thấy.');
  $h = ['MSNV', 'Họ tên', 'Email', 'Lương cơ bản', 'Lương giờ', 'Chuyên cần', 'Phụ cấp khác', 'Làm thêm ngày thường (giờ)', 'Chủ nhật (ngày)', 'Ngày lễ (ngày)', 'Làm đêm (giờ)', 'Thưởng', 'Khoản khác', 'Công đoàn và Bảo hiểm', 'Thực nhận', 'Ghi chú'];
  $v = [$me['msnv'], $me['full_name'] ?: $me['username'], $me['email'], $r['base'], $r['hourly'], $r['attendance'], $r['allowance'], (float)$r['ot_weekday'], (float)$r['ot_sunday'], (float)$r['ot_holiday'], (float)$r['ot_night'], $r['bonus'], $r['other'] ?: '', $r['insurance'], $r['net'], $r['note']];
  $pdf = slip_pdf_new(); slip_page($pdf, $r['month'], $h, array_map('strval', $v));
  send_file(slip_filename($me['msnv'] ?: $me['username'], $r['month']), 'application/pdf', $pdf->Output('S'));
}
if (!$admin) { http_response_code(403); exit('Không có quyền.'); }

if ($dl === 'template') send_file('Mau-import-luong.csv', 'text/csv; charset=utf-8', slip_template_csv());

if ($dl === 'backup') {
  $out = "-- So cong backup " . date('Y-m-d H:i:s') . " (v" . VERSION . ")\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
  foreach (TABLES as $t) {
    $out .= "\nDROP TABLE IF EXISTS `$t`;\n" . $db->query("SHOW CREATE TABLE `$t`")->fetch_row()[1] . ";\n";
    $buf = [];
    foreach ($db->query("SELECT * FROM `$t`") as $row) {
      $buf[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : "'" . $db->real_escape_string($v) . "'", $row)) . ')';
      if (count($buf) >= 200) { $out .= "INSERT INTO `$t` VALUES " . implode(",\n", $buf) . ";\n"; $buf = []; }
    }
    if ($buf) $out .= "INSERT INTO `$t` VALUES " . implode(",\n", $buf) . ";\n";
  }
  send_file('socong-backup-' . date('Ymd-His') . '.sql', 'application/sql; charset=utf-8', $out);
}

$batch = q('SELECT * FROM slip_batches WHERE id=?', (int)($_GET['batch'] ?? 0))->fetch_assoc();
if ($dl === 'pdf' || $dl === 'eml') {
  $row = q('SELECT * FROM slip_rows WHERE id=?', (int)($_GET['row'] ?? 0))->fetch_assoc();
  $batch = $row ? q('SELECT * FROM slip_batches WHERE id=?', $row['batch_id'])->fetch_assoc() : null;
  if (!$batch) exit('Không tìm thấy.');
  if ($dl === 'eml') { // thư nháp cho Outlook / ứng dụng mail trên máy
    if (!$row['email']) exit('Dòng này không có email.');
    $body = slip_eml($batch, $row);
    q("UPDATE slip_rows SET sent_at=NOW(), error='', via='outlook' WHERE id=?", $row['id']);
    send_file(preg_replace('/\.pdf$/', '.eml', slip_filename($row['msnv'], $batch['month'])), 'message/rfc822', $body);
  }
  // mark=web: tải PDF kèm mở thư trên trình duyệt (Gmail / Outlook web) → ghi nhận đã mở thư
  if (($_GET['mark'] ?? '') === 'web' && $row['email']) q("UPDATE slip_rows SET sent_at=NOW(), error='', via='web' WHERE id=?", $row['id']);
  send_file(slip_filename($row['msnv'], $batch['month']), 'application/pdf', slip_row_pdf($batch, $row));
}
if (!$batch) exit('Không tìm thấy đợt import.');
@set_time_limit(300);
$rows = q('SELECT * FROM slip_rows WHERE batch_id=? ORDER BY id', $batch['id'])->fetch_all(MYSQLI_ASSOC);
$headers = json_decode($batch['headers'], true);
if ($dl === 'merged') {
  $pdf = slip_pdf_new(); foreach ($rows as $r) slip_page($pdf, $batch['month'], $headers, json_decode($r['data'], true));
  send_file('Phieu-luong_tat-ca_' . $batch['month'] . '.pdf', 'application/pdf', $pdf->Output('S'));
}
exit('Yêu cầu không hợp lệ.');
