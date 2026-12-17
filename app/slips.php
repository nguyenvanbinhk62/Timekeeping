<?php defined('APP') || exit;
/* Phiếu lương hàng loạt: đọc file import (CSV/XLSX), dựng PDF theo mẫu, gửi email. */

function slip_norm($s) {
  $s = mb_strtolower(trim((string)$s), 'UTF-8');
  foreach (['a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ', 'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ'] as $k => $chars)
    $s = preg_replace('/[' . $chars . ']/u', $k, $s);
  return preg_replace('/[^a-z0-9]/', '', $s);
}
/** Tìm cột đặc biệt theo tên tiêu đề (không phân biệt dấu, hoa thường, khoảng trắng). */
function slip_detect(array $headers) {
  $find = function (array $names, $contains = null) use ($headers) {
    foreach ($headers as $i => $h) { $n = slip_norm($h); if (in_array($n, $names, true) || ($contains && str_contains($n, $contains))) return $i; }
    return null;
  };
  return ['msnv' => $find(['msnv', 'manv', 'mnv', 'manhanvien', 'masonhanvien', 'employeeid', 'empid', 'mathe', 'sothe']),
          'name' => $find(['hoten', 'hovaten', 'ten', 'tennhanvien', 'name', 'fullname']),
          'email' => $find(['email', 'mail', 'email1', 'thudientu'], 'mail'),
          'net' => $find(['thucnhan', 'thuclinh', 'thuclanh', 'luongthucnhan', 'tongthucnhan', 'net', 'netpay']),
          'note' => $find(['ghichu', 'note', 'notes'])];
}
/** "13,000,000" | "13.000.000" | "67,708.33" | "1430000" → số; chuỗi khác → null */
function slip_num($v) {
  $v = trim(str_replace([' ', "\u{00A0}", '₫', 'đ', 'VND', 'vnd'], '', (string)$v));
  if ($v === '' || !preg_match('/^-?[\d.,]+$/', $v) || !preg_match('/\d/', $v)) return null;
  $c = strrpos($v, ','); $d = strrpos($v, '.');
  if ($c !== false && $d !== false) { $dec = $c > $d ? ',' : '.'; $v = str_replace($dec === ',' ? '.' : ',', '', $v); $v = str_replace(',', '.', $v); }
  elseif ($c !== false || $d !== false) {
    $sep = $c !== false ? ',' : '.'; $parts = explode($sep, $v);
    $v = (count($parts) > 2 || strlen(end($parts)) === 3) ? str_replace($sep, '', $v) : str_replace(',', '.', $v);
  }
  return is_numeric($v) ? (float)$v : null;
}
function slip_fmt($v) {
  $n = slip_num($v); if ($n === null) return (string)$v;
  return number_format($n, fmod($n, 1) == 0 ? 0 : 2, ',', '.');
}

/** @return array [headers[], rows[][]] */
function slip_read($path, $name) {
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if ($ext === 'xlsx') return slip_read_xlsx($path);
  if (!in_array($ext, ['csv', 'txt'], true)) throw new RuntimeException('Chỉ nhận file .csv hoặc .xlsx.');
  $raw = file_get_contents($path);
  if (str_starts_with($raw, "\xEF\xBB\xBF")) $raw = substr($raw, 3);
  elseif (str_starts_with($raw, "\xFF\xFE")) $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
  if (!mb_check_encoding($raw, 'UTF-8')) throw new RuntimeException('File CSV chưa ở dạng UTF-8. Trong Excel chọn Lưu thành "CSV UTF-8 (Comma delimited)".');
  $line = strtok($raw, "\n");
  $del = ','; $best = 0; foreach ([',', ';', "\t"] as $x) if (substr_count($line, $x) > $best) { $best = substr_count($line, $x); $del = $x; }
  $fh = fopen('php://temp', 'r+'); fwrite($fh, $raw); rewind($fh);
  $all = []; while (($r = fgetcsv($fh, 0, $del, '"', '')) !== false) $all[] = $r;
  return slip_split($all);
}
function slip_read_xlsx($path) {
  if (!class_exists('ZipArchive')) throw new RuntimeException('PHP chưa bật extension zip. Mở C:\\xampp\\php\\php.ini, bỏ dấu ; trước "extension=zip" rồi khởi động lại Apache, hoặc lưu file dạng CSV UTF-8.');
  $z = new ZipArchive(); if ($z->open($path) !== true) throw new RuntimeException('Không mở được file Excel.');
  $strings = [];
  if (($x = $z->getFromName('xl/sharedStrings.xml')) !== false) {
    $sx = simplexml_load_string($x, 'SimpleXMLElement', LIBXML_NONET);
    foreach ($sx->si as $si) { $t = ''; if (isset($si->t)) $t = (string)$si->t; foreach ($si->r as $run) $t .= (string)$run->t; $strings[] = $t; }
  }
  // sheet đầu tiên theo workbook.xml + rels
  $sheet = 'xl/worksheets/sheet1.xml';
  $wb = simplexml_load_string((string)$z->getFromName('xl/workbook.xml'), 'SimpleXMLElement', LIBXML_NONET);
  $rels = simplexml_load_string((string)$z->getFromName('xl/_rels/workbook.xml.rels'), 'SimpleXMLElement', LIBXML_NONET);
  if ($wb && $rels && isset($wb->sheets->sheet[0])) {
    $rid = (string)$wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
    foreach ($rels->Relationship as $rel) if ((string)$rel['Id'] === $rid) { $t = ltrim((string)$rel['Target'], '/'); $sheet = str_starts_with($t, 'xl/') ? $t : 'xl/' . $t; }
  }
  $xml = $z->getFromName($sheet); $z->close();
  if ($xml === false) throw new RuntimeException('Không đọc được sheet đầu tiên.');
  $sx = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
  $all = [];
  foreach ($sx->sheetData->row as $row) {
    $r = [];
    foreach ($row->c as $c) {
      $ref = preg_replace('/\d+/', '', (string)$c['r']); $col = 0;
      foreach (str_split($ref) as $ch) $col = $col * 26 + (ord($ch) - 64);
      $t = (string)$c['t'];
      $v = $t === 's' ? ($strings[(int)$c->v] ?? '') : ($t === 'inlineStr' ? (string)$c->is->t : (string)$c->v);
      $r[$col - 1] = $v;
    }
    if ($r) { $max = max(array_keys($r)); $all[] = array_replace(array_fill(0, $max + 1, ''), $r); }
  }
  return slip_split($all);
}
function slip_split(array $all) {
  while ($all && !array_filter($all[0], fn($v) => trim((string)$v) !== '')) array_shift($all);
  if (!$all) throw new RuntimeException('File trống.');
  $headers = array_map(fn($h) => trim((string)$h), array_shift($all));
  while ($headers && end($headers) === '') array_pop($headers);
  $rows = [];
  foreach ($all as $r) {
    $r = array_slice(array_pad(array_map(fn($v) => trim((string)$v), $r), count($headers), ''), 0, count($headers));
    if (array_filter($r, fn($v) => $v !== '')) $rows[] = $r;
  }
  return [$headers, $rows];
}

function slip_template_csv() {
  $h = ['MSNV', 'Họ tên', 'Email', 'Phòng ban', 'Lương cơ bản', 'Lương giờ', 'Chuyên cần', 'Phụ cấp khác', 'Làm thêm ngày thường (giờ)', 'Chủ nhật (ngày)', 'Ngày lễ (ngày)', 'Làm đêm (giờ)', 'Thưởng', 'Công đoàn và Bảo hiểm', 'Thực nhận', 'Ghi chú'];
  $rows = [['NV001', 'Nguyễn Văn A', 'nguyenvana@congty.vn', 'Sản xuất', '13000000', '67708.33', '2357000', '1960000', '0', '2', '1', '0', '900000', '1430000', '20578666', ''],
           ['NV002', 'Trần Thị B', '', 'Kho', '9000000', '46875', '1500000', '800000', '6', '0', '0', '4', '0', '990000', '10794063', 'Không có email: chỉ xuất PDF']];
  $fh = fopen('php://temp', 'r+'); fwrite($fh, "\xEF\xBB\xBF"); fputcsv($fh, $h, ',', '"', ''); foreach ($rows as $r) fputcsv($fh, $r, ',', '"', '');
  rewind($fh); return stream_get_contents($fh);
}

/* ---------- PDF ---------- */
function slip_pdf_new() {
  if (!defined('FPDF_FONTPATH')) define('FPDF_FONTPATH', __DIR__ . '/lib/tfpdf/font/');
  require_once __DIR__ . '/lib/tfpdf/tfpdf.php'; require_once __DIR__ . '/lib/tfpdf/font/unifont/ttfonts.php';
  $pdf = new tFPDF('P', 'mm', 'A4');
  $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
  $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
  $pdf->SetAutoPageBreak(true, 18); $pdf->SetMargins(16, 16, 16);
  $pdf->SetTitle('Phiếu lương', true); $pdf->SetCreator('Sổ công', true);
  return $pdf;
}
function slip_rgb($hex) { $hex = ltrim(preg_match('/^#[0-9a-f]{6}$/i', $hex) ? $hex : '#0d9488', '#'); return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))]; }

/** Thêm 1 trang phiếu lương. $headers/$values: các cột của file import (hoặc của lịch sử lương). */
function slip_page(tFPDF $pdf, string $month, array $headers, array $values) {
  $det = slip_detect($headers); [$R, $G, $B] = slip_rgb(setting('slip_color'));
  $get = fn($k) => $det[$k] !== null ? trim((string)($values[$det[$k]] ?? '')) : '';
  $pdf->AddPage();
  // dải tiêu đề
  $pdf->SetFillColor($R, $G, $B); $pdf->Rect(0, 0, 210, 38, 'F');
  $pdf->SetFillColor(min(255, $R + 40), min(255, $G + 40), min(255, $B + 40)); $pdf->Rect(0, 38, 210, 2.2, 'F');
  $pdf->SetTextColor(255, 255, 255);
  $pdf->SetXY(16, 9); $pdf->SetFont('DejaVu', '', 10); $pdf->Cell(120, 5, mb_strtoupper(setting('company'), 'UTF-8'));
  $pdf->SetXY(16, 16); $pdf->SetFont('DejaVu', 'B', 20); $pdf->Cell(120, 10, setting('slip_title'));
  $pdf->SetXY(16, 27); $pdf->SetFont('DejaVu', '', 10); $pdf->Cell(120, 5, 'Kỳ lương: tháng ' . date('m/Y', strtotime("$month-01")));
  $pdf->SetXY(130, 12); $pdf->SetFont('DejaVu', '', 9); $pdf->Cell(64, 5, 'MSNV', 0, 2, 'R');
  $pdf->SetFont('DejaVu', 'B', 16); $pdf->Cell(64, 9, $get('msnv') ?: '—', 0, 2, 'R');

  // thông tin nhân viên + các cột chữ
  $info = []; $money = []; $note = $get('note');
  if ($get('name') !== '') $info[] = ['Họ và tên', $get('name')];
  if ($get('email') !== '') $info[] = ['Email', $get('email')];
  foreach ($headers as $i => $h) {
    if (in_array($i, [$det['msnv'], $det['name'], $det['email'], $det['note']], true)) continue;
    $v = trim((string)($values[$i] ?? '')); if ($v === '' || $h === '') continue;
    if ($i === $det['net']) continue;
    if (slip_num($v) === null) $info[] = [$h, $v]; else $money[] = [$h, $v];
  }
  $pdf->SetTextColor(30, 41, 59); $y = 48;
  $pdf->SetDrawColor(226, 232, 240); $pdf->SetFillColor(248, 250, 252);
  $rowsN = (int)ceil(count($info) / 2); $boxH = max(1, $rowsN) * 11 + 6;
  $pdf->Rect(16, $y, 178, $boxH, 'DF');
  foreach ($info as $k => [$label, $val]) {
    $cx = 21 + ($k % 2) * 89; $cy = $y + 4 + intdiv($k, 2) * 11;
    $pdf->SetXY($cx, $cy); $pdf->SetFont('DejaVu', '', 8); $pdf->SetTextColor(100, 116, 139); $pdf->Cell(84, 4, mb_strtoupper($label, 'UTF-8'));
    $pdf->SetXY($cx, $cy + 4); $pdf->SetFont('DejaVu', 'B', 11); $pdf->SetTextColor(15, 23, 42); $pdf->Cell(84, 5.5, mb_strimwidth($val, 0, 60, '…', 'UTF-8'));
  }
  $y += $boxH + 8;

  // bảng các khoản
  $pdf->SetXY(16, $y); $pdf->SetFillColor($R, $G, $B); $pdf->SetTextColor(255, 255, 255); $pdf->SetFont('DejaVu', 'B', 10);
  $pdf->Cell(118, 9, '  Khoản mục', 0, 0, 'L', true); $pdf->Cell(60, 9, 'Giá trị  ', 0, 1, 'R', true);
  $pdf->SetFont('DejaVu', '', 10.5);
  foreach ($money as $k => [$label, $val]) {
    $n = slip_num($val); $neg = preg_match('/bảo hiểm|bao hiem|công đoàn|cong doan|khấu trừ|khau tru|thuế|thue|tạm ứng|tam ung|phạt|phat/iu', $label);
    $pdf->SetX(16); $pdf->SetFillColor($k % 2 ? 255 : 248, $k % 2 ? 255 : 250, $k % 2 ? 255 : 252);
    $pdf->SetTextColor(51, 65, 85); $pdf->Cell(118, 8.5, '  ' . $label, 0, 0, 'L', true);
    $pdf->SetTextColor($neg ? 190 : 15, $neg ? 18 : 23, $neg ? 60 : 42);
    $pdf->Cell(60, 8.5, ($neg && $n > 0 ? '− ' : '') . slip_fmt($val) . '  ', 0, 1, 'R', true);
  }
  $pdf->SetDrawColor($R, $G, $B); $pdf->Line(16, $pdf->GetY(), 194, $pdf->GetY());

  // thực nhận
  if ($det['net'] !== null && trim((string)$values[$det['net']]) !== '') {
    $y = $pdf->GetY() + 6;
    $pdf->SetFillColor(intdiv(255 * 9 + $R, 10), intdiv(255 * 9 + $G, 10), intdiv(255 * 9 + $B, 10)); $pdf->SetDrawColor($R, $G, $B); $pdf->Rect(16, $y, 178, 20, 'DF');
    $pdf->SetXY(22, $y + 4); $pdf->SetFont('DejaVu', '', 9); $pdf->SetTextColor(71, 85, 105); $pdf->Cell(80, 4, mb_strtoupper($headers[$det['net']], 'UTF-8'));
    $pdf->SetXY(22, $y + 9); $pdf->SetFont('DejaVu', '', 8.5); $pdf->Cell(80, 6, 'Số tiền chuyển khoản');
    $pdf->SetXY(96, $y + 4); $pdf->SetFont('DejaVu', 'B', 20); $pdf->SetTextColor($R, $G, $B); $pdf->Cell(92, 12, slip_fmt($values[$det['net']]) . ' ₫', 0, 0, 'R');
    $pdf->SetY($y + 20);
  }
  if ($note !== '') {
    $pdf->Ln(6); $pdf->SetX(16); $pdf->SetFont('DejaVu', 'B', 9.5); $pdf->SetTextColor(30, 41, 59); $pdf->Cell(0, 5, 'Ghi chú', 0, 1);
    $pdf->SetX(16); $pdf->SetFont('DejaVu', '', 9.5); $pdf->MultiCell(178, 5, $note);
  }
  // chân trang
  $pdf->SetY(-26); $pdf->SetDrawColor(226, 232, 240); $pdf->Line(16, $pdf->GetY(), 194, $pdf->GetY());
  $pdf->SetFont('DejaVu', '', 8); $pdf->SetTextColor(100, 116, 139);
  $pdf->SetX(16); $pdf->MultiCell(130, 4, setting('slip_footer'));
  $pdf->SetXY(146, -24); $pdf->Cell(48, 4, 'Ngày tạo ' . date('d/m/Y H:i'), 0, 0, 'R');
}
function slip_filename($msnv, $month) { return 'Phieu-luong_' . (preg_replace('/[^\w.-]+/', '_', $msnv) ?: 'NV') . '_' . $month . '.pdf'; }
function slip_row_pdf(array $batch, array $row) {
  $pdf = slip_pdf_new(); slip_page($pdf, $batch['month'], json_decode($batch['headers'], true), json_decode($row['data'], true));
  return $pdf->Output('S');
}

/* ---------- Email ---------- */
function slip_mailer() {
  require_once __DIR__ . '/lib/PHPMailer/Exception.php'; require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php'; require_once __DIR__ . '/lib/PHPMailer/SMTP.php';
  if (setting('smtp_host') === '') throw new RuntimeException('Chưa cấu hình máy chủ gửi mail (SMTP).');
  $m = new PHPMailer\PHPMailer\PHPMailer(true);
  $m->isSMTP(); $m->Host = setting('smtp_host'); $m->Port = (int)setting('smtp_port'); $m->CharSet = 'UTF-8'; $m->Timeout = 20;
  $sec = setting('smtp_secure'); $m->SMTPSecure = $sec === 'ssl' ? 'ssl' : ($sec === 'tls' ? 'tls' : ''); $m->SMTPAutoTLS = $sec !== 'none';
  if (setting('smtp_user') !== '') { $m->SMTPAuth = true; $m->Username = setting('smtp_user'); $m->Password = decrypt_str(setting('smtp_pass')); }
  $m->setFrom(setting('smtp_from') ?: setting('smtp_user'), setting('smtp_name'));
  return $m;
}
function slip_fill($tpl, array $vars) { return strtr($tpl, $vars); }
/** Hạn phản hồi thắc mắc: giờ + ngày X của tháng sau kỳ lương. VD lương 1/2026 → "12h ngày 12/02/2026". */
function slip_deadline($month) {
  $n = strtotime("$month-01 +1 month"); $day = min((int)date('t', $n), max(1, (int)setting('mail_deadline_day')));
  return trim(setting('mail_deadline_time') . ' ngày ' . sprintf('%02d', $day) . date('/m/Y', $n));
}
/** Biến dùng trong tiêu đề / nội dung email. */
function slip_vars(array $batch, array $row) {
  return ['{ten}' => $row['name'] ?: $row['msnv'], '{msnv}' => $row['msnv'], '{thang}' => date('n/Y', strtotime($batch['month'] . '-01')),
          '{cong_ty}' => setting('company'), '{cong_ty_en}' => setting('company_en') ?: setting('company'), '{han}' => slip_deadline($batch['month'])];
}
/** [tiêu đề, nội dung chữ thường, nội dung HTML] đã điền biến. {link} = chữ "TẠI ĐÂY" gắn đường dẫn. */
function slip_message(array $batch, array $row) {
  $vars = slip_vars($batch, $row); $url = setting('mail_link'); $tpl = setting('mail_body');
  $text = slip_fill($tpl, $vars + ['{link}' => $url !== '' ? "TẠI ĐÂY ($url)" : 'TẠI ĐÂY']);
  $html = nl2br(h(slip_fill($tpl, $vars + ['{link}' => "\x01"])), false);
  $html = str_replace("\x01", $url !== '' ? '<a href="' . h($url) . '"><b>TẠI ĐÂY</b></a>' : '<b>TẠI ĐÂY</b>', $html);
  $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1e293b">' . $html . '</div>';
  return [slip_fill(setting('mail_subject'), $vars), $text, $html];
}
/**
 * Thư nháp .eml (X-Unsent: 1) có sẵn người nhận, tiêu đề, nội dung và PDF đính kèm.
 * Mở file bằng Outlook (hoặc ứng dụng mail mặc định) sẽ ra cửa sổ soạn thư dùng chính tài khoản đang đăng nhập trên máy: chỉ việc bấm Gửi.
 */
function slip_eml(array $batch, array $row) {
  [$subject, $text, $html] = slip_message($batch, $row);
  $hdr = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
  $file = slip_filename($row['msnv'], $batch['month']); $b = 'socong_' . bin2hex(random_bytes(8)); $alt = $b . '_alt';
  return "X-Unsent: 1\r\n"
    . 'To: ' . ($row['name'] !== '' ? $hdr($row['name']) . ' ' : '') . '<' . $row['email'] . ">\r\n"
    . 'Subject: ' . $hdr($subject) . "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"$b\"\r\n\r\n"
    . "--$b\r\nContent-Type: multipart/alternative; boundary=\"$alt\"\r\n\r\n"
    . "--$alt\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode(str_replace(["\r\n", "\n"], ["\n", "\r\n"], $text))) . "\r\n"
    . "--$alt\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n--$alt--\r\n\r\n"
    . "--$b\r\nContent-Type: application/pdf; name=\"$file\"\r\nContent-Disposition: attachment; filename=\"$file\"\r\nContent-Transfer-Encoding: base64\r\n\r\n"
    . chunk_split(base64_encode(slip_row_pdf($batch, $row))) . "\r\n--$b--\r\n";
}
