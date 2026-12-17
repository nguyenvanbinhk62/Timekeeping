<?php defined('APP') || exit;
// Được gọi từ actions.php (đã kiểm tra CSRF + quyền admin)
$page = 'slips';
switch ($a) {
  case 'slip_upload':
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) go('Chưa chọn file import.');
    if ($f['size'] > 5 * 1048576) go('File quá lớn (tối đa 5 MB).');
    $sm = post('month'); if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $sm)) go('Chọn tháng của phiếu lương.');
    try { [$headers, $rows] = slip_read($f['tmp_name'], $f['name']); } catch (Throwable $e) { go($e->getMessage()); }
    $det = slip_detect($headers);
    if ($det['msnv'] === null) go('Không thấy cột MSNV trong file. Tiêu đề cột cần có chữ "MSNV" (hoặc "Mã NV").');
    if (count($rows) > 3000) go('Tối đa 3000 dòng mỗi lần import.');
    q('INSERT INTO slip_batches(month,title,headers,created_at,created_by) VALUES(?,?,?,NOW(),?)', $sm, mb_substr(post('title') ?: $f['name'], 0, 150), json_encode($headers, JSON_UNESCAPED_UNICODE), $id);
    $bid = $db->insert_id; $n = 0; $skip = 0;
    foreach ($rows as $r) {
      $ms = trim($r[$det['msnv']] ?? ''); if ($ms === '') { $skip++; continue; }
      $em = $det['email'] !== null ? trim($r[$det['email']]) : '';
      q('INSERT INTO slip_rows(batch_id,msnv,name,email,data) VALUES(?,?,?,?,?)', $bid, mb_substr($ms, 0, 30), mb_substr($det['name'] !== null ? $r[$det['name']] : '', 0, 150),
        filter_var($em, FILTER_VALIDATE_EMAIL) ? $em : '', json_encode($r, JSON_UNESCAPED_UNICODE));
      $n++;
    }
    go("Đã import $n nhân viên" . ($skip ? " (bỏ qua $skip dòng thiếu MSNV)" : '') . '.', ['batch' => $bid]);
  case 'slip_delbatch':
    q('DELETE FROM slip_rows WHERE batch_id=?', $target); q('DELETE FROM slip_batches WHERE id=?', $target); go('Đã xoá đợt import.');
  case 'slip_settings':
    foreach (['company' => 100, 'company_en' => 100, 'slip_title' => 60, 'slip_footer' => 300, 'mail_subject' => 200, 'mail_body' => 6000, 'mail_deadline_time' => 20] as $k => $max) set_setting($k, mb_substr(post($k), 0, $max));
    set_setting('mail_deadline_day', (string)min(31, max(1, (int)post('mail_deadline_day') ?: 12)));
    $link = post('mail_link'); if ($link !== '' && !preg_match('#^https?://#i', $link)) go('Đường dẫn "TẠI ĐÂY" phải bắt đầu bằng http:// hoặc https://', ['batch' => (int)post('batch')]);
    set_setting('mail_link', mb_substr($link, 0, 500));
    if (preg_match('/^#[0-9a-f]{6}$/i', post('slip_color'))) set_setting('slip_color', post('slip_color'));
    go('Đã lưu mẫu phiếu lương và nội dung email.', ['batch' => (int)post('batch')]);
  case 'mail_reset':
    set_setting('mail_body', MAIL_BODY_DEFAULT); set_setting('mail_subject', DEFAULTS['mail_subject']);
    go('Đã khôi phục nội dung email mẫu.', ['batch' => (int)post('batch')]);
  case 'slip_month': // sửa tháng của đợt import: đổi cả kỳ lương trên PDF, {thang} và {han} trong email
    $sm = post('month'); if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $sm)) go('Tháng không hợp lệ.', ['batch' => $target]);
    q('UPDATE slip_batches SET month=? WHERE id=?', $sm, $target); go('Đã đổi tháng lương của đợt thành ' . date('n/Y', strtotime("$sm-01")) . '.', ['batch' => $target]);
  case 'mail_via':
    set_setting('mail_via', in_array(post('mail_via'), ['outlook', 'web', 'smtp'], true) ? post('mail_via') : 'outlook');
    set_setting('web_provider', in_array(post('web_provider'), ['gmail', 'office', 'outlookcom', 'mailto'], true) ? post('web_provider') : 'gmail');
    if ($isApi) { header('Content-Type: application/json'); exit('{"ok":true}'); } // lưu ngay khi chọn (JS)
    go('Đã lưu cách gửi mail.', ['batch' => (int)post('batch')]);
  case 'smtp_save':
    set_setting('smtp_host', post('smtp_host')); set_setting('smtp_port', (string)((int)post('smtp_port') ?: 587));
    set_setting('smtp_secure', in_array(post('smtp_secure'), ['tls', 'ssl', 'none'], true) ? post('smtp_secure') : 'tls');
    set_setting('smtp_user', post('smtp_user')); set_setting('smtp_from', post('smtp_from')); set_setting('smtp_name', mb_substr(post('smtp_name'), 0, 100));
    if (post('smtp_pass') !== '') set_setting('smtp_pass', encrypt_str(post('smtp_pass')));
    go('Đã lưu cấu hình gửi mail.', ['batch' => (int)post('batch')]);
  case 'smtp_test':
    $to = $me['email'] ?: post('to');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) go('Hãy nhập email của bạn ở trang Tài khoản trước.');
    try { $m = slip_mailer(); $m->addAddress($to); $m->Subject = 'Thử gửi mail từ Sổ công'; $m->Body = 'Cấu hình SMTP hoạt động tốt. ' . date('d/m/Y H:i'); $m->send(); }
    catch (Throwable $e) { go('Gửi thử thất bại: ' . $e->getMessage(), ['batch' => (int)post('batch')]); }
    go('Đã gửi mail thử tới ' . $to . '.', ['batch' => (int)post('batch')]);
  case 'send_slip':
    header('Content-Type: application/json; charset=utf-8');
    $row = q('SELECT * FROM slip_rows WHERE id=?', $target)->fetch_assoc();
    $batch = $row ? q('SELECT * FROM slip_batches WHERE id=?', $row['batch_id'])->fetch_assoc() : null;
    if (!$row || !$batch) exit(json_encode(['ok' => false, 'error' => 'Không tìm thấy dòng.']));
    if (!$row['email']) exit(json_encode(['ok' => false, 'error' => 'Không có email.']));
    try {
      $m = slip_mailer(); $m->addAddress($row['email'], $row['name']);
      [$m->Subject, $m->AltBody, $m->Body] = slip_message($batch, $row); $m->isHTML(true);
      $m->addStringAttachment(slip_row_pdf($batch, $row), slip_filename($row['msnv'], $batch['month']), 'base64', 'application/pdf');
      $m->send();
      q("UPDATE slip_rows SET sent_at=NOW(), error='', via='smtp' WHERE id=?", $row['id']);
      exit(json_encode(['ok' => true, 'at' => date('d/m H:i')]));
    } catch (Throwable $e) {
      q('UPDATE slip_rows SET error=? WHERE id=?', mb_substr($e->getMessage(), 0, 250), $row['id']);
      exit(json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE));
    }
}
