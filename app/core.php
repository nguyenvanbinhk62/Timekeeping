<?php defined('APP') || exit;
const VERSION = '3.3';
ini_set('display_errors', '0'); ini_set('log_errors', '1');
set_exception_handler(function ($e) { error_log((string)$e); http_response_code(500); exit('Có lỗi hệ thống. Xem log của Apache/PHP.'); });
date_default_timezone_set('Asia/Ho_Chi_Minh');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: no-referrer'); header('Cache-Control: no-store');
session_name('SOCONG'); ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => $https]);
session_start();
if (time() - ($_SESSION['seen'] ?? time()) > 1800) { $_SESSION = []; session_regenerate_id(true); }
$_SESSION['seen'] = time(); $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

require __DIR__ . '/lunar.php';

/* ---------- Kết nối CSDL: "local" (config.php) hoặc "cloud" (storage.php do trang Quản trị ghi) ---------- */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$config = require __DIR__ . '/config.php';
$storageFile = __DIR__ . '/storage.php';
$storage = is_file($storageFile) ? (require $storageFile) : [];
$storage += ['active' => 'local', 'cloud' => []];
$profile = ($storage['active'] === 'cloud' && !empty($storage['cloud']['host'])) ? 'cloud' : 'local';

function db_connect(array $c): mysqli {
  $m = mysqli_init();
  $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
  $flags = 0;
  if (!empty($c['ssl'])) {
    $ca = trim($c['ca'] ?? '');
    $m->ssl_set(null, null, $ca !== '' && is_file($ca) ? $ca : null, null, null);
    $flags = MYSQLI_CLIENT_SSL | ($ca !== '' && is_file($ca) ? 0 : MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
  }
  $m->real_connect($c['host'], $c['user'], $c['pass'], null, (int)($c['port'] ?? 3306) ?: 3306, null, $flags);
  $m->set_charset('utf8mb4');
  try { $m->query('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $c['name']) . '` CHARACTER SET utf8mb4'); } catch (mysqli_sql_exception $e) { /* cloud thường không cho tạo DB: bỏ qua */ }
  $m->select_db($c['name']);
  return $m;
}

$local = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);
// Đi qua proxy/tunnel (Cloudflare Tunnel, ngrok…) thì địa chỉ 127.0.0.1 không còn đáng tin: coi như truy cập từ xa
$proxied = false;
foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED'] as $hdr) if (!empty($_SERVER[$hdr])) $proxied = true;
if ($proxied) $local = false;

try {
  $db = db_connect($profile === 'cloud' ? $storage['cloud'] : $config);
} catch (mysqli_sql_exception $e) {
  error_log((string)$e);
  if ($profile === 'cloud' && $local) {
    if (($_POST['a'] ?? '') === 'storage_local' && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
      $storage['active'] = 'local'; write_storage($storage); header('Location: ./'); exit;
    }
    exit('<meta charset="utf-8"><p>Không kết nối được CSDL cloud (' . htmlspecialchars($e->getMessage()) . ').</p><form method="post"><input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION['csrf']) . '"><button name="a" value="storage_local">Quay về dùng dữ liệu trên máy này</button></form>');
  }
  http_response_code(500); exit('Không kết nối được CSDL. Hãy bật MySQL trong XAMPP hoặc kiểm tra app/config.php.');
}

function write_storage(array $s): void {
  file_put_contents(__DIR__ . '/storage.php', "<?php defined('APP') || exit;\n// File do trang Quản trị tạo. Xoá file này để quay về CSDL local.\nreturn " . var_export($s, true) . ";\n", LOCK_EX);
  if (function_exists('opcache_invalidate')) opcache_invalidate(__DIR__ . '/storage.php', true);
}

/* ---------- Cấu trúc bảng (chạy được cả MariaDB/XAMPP lẫn MySQL 8/TiDB trên cloud) ---------- */
const SCHEMA = 4;
const TABLES = ['users', 'days', 'bonuses', 'settings', 'salary_history', 'holidays', 'holidays_net', 'slip_batches', 'slip_rows'];
function ensure_schema(mysqli $d): void {
  foreach ([
    "CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE, pass VARCHAR(255), role VARCHAR(10), base BIGINT DEFAULT 0, allowance BIGINT DEFAULT 0, std DECIMAL(4,1) DEFAULT 0, lunch INT DEFAULT 60) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS days(user_id INT, d DATE, type VARCHAR(12) DEFAULT 'work', t_in TIME NULL, t_out TIME NULL, note VARCHAR(200) DEFAULT '', PRIMARY KEY(user_id,d)) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS bonuses(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, month CHAR(7), title VARCHAR(100), amount BIGINT, KEY(user_id,month)) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS attempts(k CHAR(64), at INT, KEY(k))",
    "CREATE TABLE IF NOT EXISTS settings(k VARCHAR(40) PRIMARY KEY, v TEXT) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS salary_history(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, month CHAR(7), net BIGINT DEFAULT 0, base BIGINT DEFAULT 0, hourly DECIMAL(12,2) DEFAULT 0, attendance BIGINT DEFAULT 0, allowance BIGINT DEFAULT 0, ot_weekday DECIMAL(6,2) DEFAULT 0, ot_sunday DECIMAL(6,2) DEFAULT 0, ot_holiday DECIMAL(6,2) DEFAULT 0, ot_night DECIMAL(6,2) DEFAULT 0, bonus BIGINT DEFAULT 0, other BIGINT DEFAULT 0, insurance BIGINT DEFAULT 0, status VARCHAR(10) DEFAULT 'draft', notice_date DATE NULL, paid_date DATE NULL, note VARCHAR(255) DEFAULT '', updated_at DATETIME NULL, UNIQUE KEY um(user_id,month)) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS holidays(d DATE PRIMARY KEY, name VARCHAR(100), kind VARCHAR(10) DEFAULT 'off') CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS holidays_net(d DATE PRIMARY KEY, name VARCHAR(150), kind VARCHAR(10) DEFAULT 'off') CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS slip_batches(id INT AUTO_INCREMENT PRIMARY KEY, month CHAR(7), title VARCHAR(150), headers TEXT, created_at DATETIME, created_by INT) CHARACTER SET utf8mb4",
    "CREATE TABLE IF NOT EXISTS slip_rows(id INT AUTO_INCREMENT PRIMARY KEY, batch_id INT, msnv VARCHAR(30), name VARCHAR(150), email VARCHAR(150), data MEDIUMTEXT, sent_at DATETIME NULL, error VARCHAR(255) DEFAULT '', KEY(batch_id)) CHARACTER SET utf8mb4",
  ] as $sql) $d->query($sql);
  $cols = function ($t) use ($d) { $r = []; foreach ($d->query("SHOW COLUMNS FROM `$t`") as $x) $r[$x['Field']] = $x; return $r; };
  $add = ['users' => ['subsidy' => 'BIGINT DEFAULT 0', 'ins_rate' => 'DECIMAL(4,1) DEFAULT 11', 'saturdays' => 'INT DEFAULT 2', 'std_hours' => 'DECIMAL(5,1) DEFAULT 192',
            'msnv' => "VARCHAR(30) DEFAULT ''", 'full_name' => "VARCHAR(100) DEFAULT ''", 'email' => "VARCHAR(150) DEFAULT ''"],
          'days' => ['ot_hours' => 'DECIMAL(4,1) DEFAULT 0', 'night_hours' => 'DECIMAL(4,1) DEFAULT 0'],
          'slip_rows' => ['via' => "VARCHAR(10) DEFAULT ''"]];
  foreach ($add as $t => $list) { $have = $cols($t); foreach ($list as $c => $def) if (!isset($have[$c])) $d->query("ALTER TABLE `$t` ADD COLUMN `$c` $def"); }
  $s = $cols('settings');
  if (stripos($s['v']['Type'], 'text') === false || $s['k']['Type'] !== 'varchar(40)') $d->query('ALTER TABLE settings MODIFY k VARCHAR(40), MODIFY v TEXT');
  $d->query("REPLACE INTO settings VALUES('schema','" . SCHEMA . "')");
}
$d0 = $db->query("SHOW TABLES LIKE 'settings'")->num_rows ? $db->query("SELECT v FROM settings WHERE k='schema'")->fetch_row() : null;
if ((int)($d0[0] ?? 0) < SCHEMA) ensure_schema($db);

/* ---------- Tiện ích ---------- */
function q($sql, ...$p) { global $db; $s = $db->prepare($sql); if ($p) $s->bind_param(str_repeat('s', count($p)), ...array_map(fn($x) => $x === null ? null : (string)$x, $p)); $s->execute(); return $s->get_result(); }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vnd($n) { return number_format(round((float)$n), 0, ',', '.') . ' ₫'; }
function num($n, $dec = 0) { return number_format((float)$n, $dec, ',', '.'); }
function nice($n) { return rtrim(rtrim(number_format((float)$n, 2, ',', '.'), '0'), ','); }
function csrf() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function post($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function go($msg = '', array $extra = []) { global $page, $month; $_SESSION['msg'] = $msg; header('Location: ?' . http_build_query(['page' => $page, 'm' => $month] + $extra)); exit; }
/** Số tiền lương mặc định bị che; chỉ hiện sau khi nhập lại mật khẩu (trong REVEAL_TTL giây). */
const REVEAL_TTL = 600;
function revealed() { return ($_SESSION['reveal_until'] ?? 0) > time(); }
function mvnd($n) { return revealed() ? vnd($n) : '•••••• ₫'; }
/** Số Thực nhận: bị che thì bấm vào để nhập mật khẩu. */
function mnet($n) { return revealed() ? vnd($n) : '<span class="masked" data-reveal title="Nhập mật khẩu để xem thực nhận">•••••• ₫</span>'; }
/** Nút con mắt ẩn/hiện Thực nhận. $inForm = đang nằm trong 1 form khác (không lồng form). */
function eye($inForm = false) {
  if (!revealed()) return '<button type="button" class="eye" data-reveal title="Hiện thực nhận (cần mật khẩu)" aria-label="Hiện thực nhận">' . icon('eye') . '</button>';
  $b = '<button class="eye" name="a" value="hide" formnovalidate title="Ẩn thực nhận" aria-label="Ẩn thực nhận">' . icon('eyeoff') . '</button>';
  return $inForm ? $b : '<form method="post" class="eyef">' . csrf() . $b . '</form>';
}
function valid_date($d) { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }

$S = []; foreach (q('SELECT k,v FROM settings') as $r) $S[$r['k']] = $r['v'];
const MAIL_BODY_DEFAULT = "Kính gửi: Anh / Chị {ten}\nCông ty xin chân thành cảm ơn sự nỗ lực của Anh / Chị.\nSau đây, xin gửi tới Anh / Chị phiếu lương tháng {thang}\nChi tiết xin tham khảo file đính kèm.\n\n"
  . "Lưu ý:\n\nAnh/chị kiểm tra thông tin trên phiếu. Trong trường hợp chưa đủ lương có thể do bản thân thiếu phép, thiếu chấm công, thiếu đăng ký tăng ca, ... , anh/chị chủ động kiểm tra dữ liệu tại màn hình tra cứu thông tin cá nhân để bổ sung.\n"
  . "Các trường hợp thắc mắc khác, đề nghị anh/chị nhập chính xác và đầy đủ thông tin theo đường dẫn {link} trước {han}.\nTrân trọng,\n\n"
  . "Ghi chú: Vui lòng không trả lời lại email này\n(Note: Please do not reply this email)\n\n"
  . "{cong_ty} lưu ý:\n\nNội dung của email này chỉ được gửi và chỉ nhằm mục đích sử dụng cho đúng người nhận. Nếu bạn không đúng là người nhận liên quan thì email này đã được gửi tới bạn do sai sót. Trong trường hợp này, xin vui lòng xóa email trên máy tính của bạn.\n\n"
  . "{cong_ty_en} important notice:\n\nThe contents of this e-mail are confidential to the addressee and are intended solely for recipients use. If you are not the addressee, you have received this email in error. In this case, please delete the material from any computer.";
const DEFAULTS = ['lan' => '0', 'remote' => '0', 'checkin' => '0', 'rate_wd' => '150', 'rate_sun' => '200', 'rate_hol' => '300', 'rate_night' => '30', 'day_hours' => '8',
  'notice_day' => '3', 'pay_day' => '10', 'company' => 'Công ty của bạn', 'slip_title' => 'PHIẾU LƯƠNG', 'slip_color' => '#0d9488', 'slip_footer' => 'Phiếu lương được tạo tự động. Mọi thắc mắc vui lòng liên hệ phòng Nhân sự.',
  'mail_via' => 'outlook', 'web_provider' => 'gmail', 'hol_net_at' => '', 'hol_net_try' => '0',
  'smtp_host' => '', 'smtp_port' => '587', 'smtp_secure' => 'tls', 'smtp_user' => '', 'smtp_pass' => '', 'smtp_from' => '', 'smtp_name' => 'Phòng Nhân sự',
  'company_en' => '', 'mail_deadline_day' => '12', 'mail_deadline_time' => '12h', 'mail_link' => '',
  'mail_subject' => 'Phiếu lương tháng {thang} - {ten}', 'mail_body' => MAIL_BODY_DEFAULT];
function setting($k) { global $S; return $S[$k] ?? DEFAULTS[$k] ?? ''; }
function set_setting($k, $v) { global $S; q('REPLACE INTO settings(k,v) VALUES(?,?)', $k, (string)$v); $S[$k] = (string)$v; }

// Mã hoá mật khẩu SMTP lưu trong CSDL (khoá nằm ở app/secret.php, không nằm trong CSDL)
function secret_key() {
  $f = __DIR__ . '/secret.php';
  if (!is_file($f)) file_put_contents($f, "<?php defined('APP') || exit;\nreturn '" . bin2hex(random_bytes(32)) . "';\n", LOCK_EX);
  return hex2bin(require $f);
}
function encrypt_str($s) { if ($s === '') return ''; $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES); return base64_encode($n . sodium_crypto_secretbox($s, $n, secret_key())); }
function decrypt_str($s) { $b = base64_decode($s, true); if (!$b || strlen($b) < 25) return ''; $r = sodium_crypto_secretbox_open(substr($b, 24), substr($b, 0, 24), secret_key()); return $r === false ? '' : $r; }

/* ---------- Quyền truy cập ---------- */
$lan = setting('lan') === '1';
$remote = setting('remote') === '1' || !empty($config['remote']);
$ip = $_SERVER['REMOTE_ADDR'];
$private = !$local && !$proxied && filter_var($ip, FILTER_VALIDATE_IP) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE);
if (!$local && !($lan && $private) && !$remote) { http_response_code(403); exit('Ứng dụng này chỉ chạy trên máy chủ. (Bật "Truy cập từ Internet" trong Quản trị nếu cần.)'); }
if (!$local && !$private && !$https) { http_response_code(403); exit('Truy cập qua Internet bắt buộc dùng HTTPS.'); }
$setup = !q('SELECT COUNT(*) FROM users')->fetch_row()[0];
if ($setup && !$local && empty($config['remote'])) exit('Hãy tạo admin trên máy chủ trước.');
$me = isset($_SESSION['uid']) ? q('SELECT * FROM users WHERE id=?', $_SESSION['uid'])->fetch_assoc() : null;
$admin = $me && $me['role'] === 'admin';
$checkinMode = setting('checkin') === '1';

function icon($n, $cls = '') {
  static $p = [
    'calendar' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'calcheck' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/>',
    'wallet' => '<path d="M20 7H5a2 2 0 0 1 0-4h13v4"/><path d="M3 5v14a2 2 0 0 0 2 2h15V7"/><circle cx="16" cy="14" r="1.5"/>',
    'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
    'settings' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
    'files' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'cloud' => '<path d="M17.5 19H7a5 5 0 1 1 1.1-9.9A6 6 0 0 1 19.6 11 4 4 0 0 1 17.5 19z"/>',
    'server' => '<rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.01M7 17.5h.01"/>',
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'eyeoff' => '<path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 5.1-5.9M9.9 5.2A9.1 9.1 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2M2 2l20 20"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>', 'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>', 'left' => '<path d="m15 18-6-6 6-6"/>', 'right' => '<path d="m9 18 6-6-6-6"/>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>',
    'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M19 12v9H5v-9M7.5 8a2.5 2.5 0 0 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
    'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>', 'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'zap' => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>', 'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    'star' => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
    'trend' => '<path d="m23 6-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
    'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
    'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/>',
    'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>',
    'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'flag' => '<path d="M4 22V4M4 4h13l-2 4 2 4H4"/>', 'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 17l.8 2.2L22 20l-2.2.8L19 23l-.8-2.2L16 20l2.2-.8z"/>',
  ];
  return '<svg class="ic ' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
