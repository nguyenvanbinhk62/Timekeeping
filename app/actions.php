<?php defined('APP') || exit;
$isApi = isset($_GET['api']);
if (!hash_equals($_SESSION['csrf'], post('csrf'))) {
  http_response_code(400);
  if ($isApi) { header('Content-Type: application/json'); exit('{"ok":false,"error":"Phiên đã hết hạn, hãy tải lại trang."}'); }
  exit('Phiên đã hết hạn, hãy tải lại trang.');
}
$a = post('a'); $u = post('u'); $pw = is_string($_POST['p'] ?? null) ? $_POST['p'] : '';
$validNew = preg_match('/^[\p{L}\p{N}._-]{3,50}$/u', $u) && strlen($pw) >= 8;
$rule = 'Tên 3–50 ký tự (chữ, số, . _ -), mật khẩu từ 8 ký tự.';

if (!$me) {
  if ($a === 'setup' && $setup) {
    if (!$validNew) go($rule);
    q("INSERT INTO users(username,pass,role) VALUES(?,?,'admin')", $u, password_hash($pw, PASSWORD_DEFAULT));
  } elseif ($a !== 'login') go();
  $key = hash('sha256', mb_strtolower($u) . '|' . $_SERVER['REMOTE_ADDR']);
  q('DELETE FROM attempts WHERE at<?', time() - 900);
  if (q('SELECT COUNT(*) FROM attempts WHERE k=?', $key)->fetch_row()[0] >= 5) go('Sai quá nhiều lần. Thử lại sau 15 phút.');
  $r = q('SELECT * FROM users WHERE username=?', $u)->fetch_assoc();
  if (!$r || !password_verify($pw, $r['pass'])) { q('INSERT INTO attempts VALUES(?,?)', $key, time()); go('Sai tên đăng nhập hoặc mật khẩu.'); }
  q('DELETE FROM attempts WHERE k=?', $key);
  session_regenerate_id(true); $_SESSION['uid'] = $r['id']; $_SESSION['csrf'] = bin2hex(random_bytes(32)); go();
}

$id = $me['id']; $now = date('H:i:s'); $today = date('Y-m-d');
$money = fn($k) => min(10000000000, max(0, (int)preg_replace('/[^\d]/', '', post($k))));
$smoney = fn($k) => (str_starts_with(post($k), '-') ? -1 : 1) * $money($k);
$dec = fn($k, $max = 999) => min($max, max(0, round((float)str_replace(',', '.', post($k)), 2)));
$dateOrNull = fn($k) => valid_date(post($k)) ? post($k) : null;

switch ($a) {
  case 'logout': $_SESSION = []; session_destroy(); header('Location: ?'); exit;
  case 'in':
    q("INSERT INTO days(user_id,d,t_in) VALUES(?,?,?) ON DUPLICATE KEY UPDATE type=IF(type IN('holiday','holiday_work'),'holiday_work','work'), t_in=COALESCE(t_in,VALUES(t_in))", $id, $today, $now); go('Đã check-in lúc ' . date('H:i'));
  case 'out':
    q('UPDATE days SET t_out=? WHERE user_id=? AND t_in IS NOT NULL AND t_out IS NULL AND d>=? ORDER BY d DESC LIMIT 1', $now, $id, date('Y-m-d', strtotime('-1 day')));
    go($db->affected_rows ? 'Đã check-out lúc ' . date('H:i') : 'Chưa có ca nào đang mở.');
  case 'check': // chế độ cố định: xác nhận "ngày này đi làm"
    $d = post('d'); if (!valid_date($d)) go('Ngày không hợp lệ.');
    $info = cal_month((int)substr($d, 0, 4), (int)substr($d, 5, 2))[(int)substr($d, 8)];
    q('INSERT INTO days(user_id,d,type) VALUES(?,?,?) ON DUPLICATE KEY UPDATE type=VALUES(type)', $id, $d, $info['off'] ? 'holiday_work' : 'work');
    $month = substr($d, 0, 7); go('Đã check ngày ' . date('d/m', strtotime($d)) . ' đi làm' . ($info['off'] ? ' (ngày lễ)' : ($info['w'] == 7 ? ' (Chủ nhật)' : '')) . '.');
  case 'plan': // đánh dấu "dự kiến đi làm": chỉ để nhắc, chưa tính lương cho tới khi check đi làm
    $d = post('d'); if (!valid_date($d)) go('Ngày không hợp lệ.');
    q("INSERT INTO days(user_id,d,type) VALUES(?,?,'plan') ON DUPLICATE KEY UPDATE type='plan'", $id, $d);
    $month = substr($d, 0, 7); go('Đã đánh dấu ngày ' . date('d/m', strtotime($d)) . ' dự kiến đi làm.');
  case 'day': case 'del_day':
    $d = post('d'); $type = post('type'); $in = post('in') ?: null; $out = post('out') ?: null;
    if (!valid_date($d)) go('Ngày không hợp lệ.');
    $month = substr($d, 0, 7);
    foreach ([$in, $out] as $t) if ($t !== null && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t)) go('Giờ không hợp lệ.');
    if ($type === 'delete' || $a === 'del_day') { q('DELETE FROM days WHERE user_id=? AND d=?', $id, $d); go('Đã bỏ check ngày ' . date('d/m', strtotime($d)) . '.'); }
    if (!in_array($type, ['work', 'leave', 'holiday', 'holiday_work', 'plan'], true)) go();
    q('REPLACE INTO days(user_id,d,type,t_in,t_out,note,ot_hours,night_hours) VALUES(?,?,?,?,?,?,?,?)', $id, $d, $type, $in, $out, mb_substr(post('note'), 0, 200), $dec('ot', 24), $dec('night', 24));
    go('Đã lưu ngày ' . date('d/m', strtotime($d)) . '.');
  case 'reveal': // nhập lại mật khẩu tài khoản để xem số tiền lương
    $key = hash('sha256', 'reveal|' . $id);
    q('DELETE FROM attempts WHERE at<?', time() - 900);
    if (q('SELECT COUNT(*) FROM attempts WHERE k=?', $key)->fetch_row()[0] >= 5) go('Sai mật khẩu quá nhiều lần. Thử lại sau 15 phút.');
    if (!password_verify($pw, $me['pass'])) { q('INSERT INTO attempts VALUES(?,?)', $key, time()); go('Mật khẩu chưa đúng, số tiền vẫn được ẩn.'); }
    q('DELETE FROM attempts WHERE k=?', $key);
    $_SESSION['reveal_until'] = time() + REVEAL_TTL; go();
  case 'hide': unset($_SESSION['reveal_until']); go();
  case 'salary':
    q('UPDATE users SET base=?,allowance=?,subsidy=?,ins_rate=?,std_hours=?,saturdays=?,std=?,lunch=? WHERE id=?', $money('base'), $money('allowance'), $money('subsidy'),
      min(100, $dec('ins_rate')), min(744, $dec('std_hours')), min(5, max(0, (int)post('saturdays'))), min(31, $dec('std')), min(240, max(0, (int)post('lunch'))), $id);
    go('Đã lưu thiết lập lương.');
  case 'bonus':
    if (post('title') === '' || !$money('amount')) go('Nhập tên và số tiền thưởng.');
    q('INSERT INTO bonuses(user_id,month,title,amount) VALUES(?,?,?,?)', $id, $month, mb_substr(post('title'), 0, 100), $money('amount')); go('Đã thêm khoản thưởng.');
  case 'delbonus': q('DELETE FROM bonuses WHERE id=? AND user_id=?', (int)post('id'), $id); go('Đã xoá khoản thưởng.');
  case 'password':
    if (!password_verify(post('old'), $me['pass'])) go('Mật khẩu hiện tại chưa đúng.');
    if (strlen($pw) < 8) go('Mật khẩu mới từ 8 ký tự.');
    q('UPDATE users SET pass=? WHERE id=?', password_hash($pw, PASSWORD_DEFAULT), $id); session_regenerate_id(true); go('Đã đổi mật khẩu.');
  case 'profile':
    $email = post('email'); if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) go('Email không hợp lệ.');
    q('UPDATE users SET full_name=?,msnv=?,email=? WHERE id=?', mb_substr(post('full_name'), 0, 100), mb_substr(post('msnv'), 0, 30), $email, $id); go('Đã lưu thông tin cá nhân.');

  /* ----- Lịch sử lương ----- */
  case 'hist_snapshot': // lưu bảng lương tạm tính của tháng đang xem vào lịch sử
    $c = salary_calc($me, $month); [$nd, $pd] = pay_dates($month);
    $old = q('SELECT id,status FROM salary_history WHERE user_id=? AND month=?', $id, $month)->fetch_assoc();
    $vals = [$c['total'], $me['base'], round($c['hourly'], 2), $me['allowance'], $me['subsidy'], round($c['wd'], 2), round($c['sun'], 2), round($c['hol'], 2), round($c['night'], 2), $c['bonus'], round($c['ins'])];
    if ($old) q('UPDATE salary_history SET net=?,base=?,hourly=?,attendance=?,allowance=?,ot_weekday=?,ot_sunday=?,ot_holiday=?,ot_night=?,bonus=?,insurance=?,updated_at=NOW() WHERE id=?', ...[...$vals, $old['id']]);
    else q("INSERT INTO salary_history(user_id,month,net,base,hourly,attendance,allowance,ot_weekday,ot_sunday,ot_holiday,ot_night,bonus,insurance,status,notice_date,paid_date,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,'draft',?,?,NOW())", $id, $month, ...[...$vals, $nd, $pd]);
    $page = 'history'; go('Đã lưu lương tháng ' . date('m/Y', strtotime("$month-01")) . ' vào lịch sử. Khi có thông báo chính thức, bấm Sửa để cập nhật.');
  case 'hist_save':
    $hm = post('month'); if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $hm)) go('Tháng không hợp lệ.');
    $hid = (int)post('id'); $status = in_array(post('status'), ['draft', 'noticed', 'paid'], true) ? post('status') : 'draft';
    $dup = q('SELECT id FROM salary_history WHERE user_id=? AND month=?', $id, $hm)->fetch_row();
    if ($dup && (int)$dup[0] !== $hid) { if ($hid) go('Tháng ' . $hm . ' đã có trong lịch sử, hãy sửa dòng đó.'); $hid = (int)$dup[0]; }
    $vals = [$hm, $money('net'), $money('base'), min(99999999, $dec('hourly', 99999999)), $money('attendance'), $money('allowance'), $dec('ot_weekday', 9999), $dec('ot_sunday', 31), $dec('ot_holiday', 31), $dec('ot_night', 9999),
             $money('bonus'), $smoney('other'), $money('insurance'), $status, $dateOrNull('notice_date'), $dateOrNull('paid_date'), mb_substr(post('note'), 0, 255)];
    $cols = 'month=?,net=?,base=?,hourly=?,attendance=?,allowance=?,ot_weekday=?,ot_sunday=?,ot_holiday=?,ot_night=?,bonus=?,other=?,insurance=?,status=?,notice_date=?,paid_date=?,note=?,updated_at=NOW()';
    if ($hid) q("UPDATE salary_history SET $cols WHERE id=? AND user_id=?", ...[...$vals, $hid, $id]);
    else q("INSERT INTO salary_history SET user_id=?, $cols", $id, ...$vals);
    go('Đã lưu lịch sử lương tháng ' . date('m/Y', strtotime("$hm-01")) . '.');
  case 'hist_paid':
    q("UPDATE salary_history SET status='paid', paid_date=COALESCE(paid_date,?), updated_at=NOW() WHERE id=? AND user_id=?", $today, (int)post('id'), $id); go('Đã đánh dấu đã nhận lương.');
  case 'hist_del': q('DELETE FROM salary_history WHERE id=? AND user_id=?', (int)post('id'), $id); go('Đã xoá dòng lịch sử.');
}

if (!$admin) { http_response_code(403); exit('Không có quyền.'); }
$target = (int)post('id');
switch ($a) {
  case 'adduser':
    if (!$validNew) go($rule);
    if (q('SELECT 1 FROM users WHERE username=?', $u)->num_rows) go('Tên này đã có.');
    q('INSERT INTO users(username,pass,role,full_name,msnv,email) VALUES(?,?,?,?,?,?)', $u, password_hash($pw, PASSWORD_DEFAULT), post('role') === 'admin' ? 'admin' : 'user',
      mb_substr(post('full_name'), 0, 100), mb_substr(post('msnv'), 0, 30), filter_var(post('email'), FILTER_VALIDATE_EMAIL) ?: '');
    go('Đã tạo tài khoản.');
  case 'deluser':
    if ($target === (int)$id) go('Không thể xoá chính mình.');
    foreach (['days', 'bonuses', 'salary_history'] as $t) q("DELETE FROM $t WHERE user_id=?", $target);
    q('DELETE FROM users WHERE id=?', $target); go('Đã xoá tài khoản.');
  case 'mode': set_setting('checkin', post('on') === '1' ? '1' : '0'); go(post('on') === '1' ? 'Đã bật tính lương theo check-in/check-out.' : 'Đã chuyển sang lương cố định hằng tháng.');
  case 'rates':
    foreach (['rate_wd' => 1000, 'rate_sun' => 1000, 'rate_hol' => 1000, 'rate_night' => 1000, 'day_hours' => 24] as $k => $max) set_setting($k, (string)min($max, $dec($k, $max)));
    foreach (['notice_day', 'pay_day'] as $k) set_setting($k, (string)min(28, max(1, (int)post($k))));
    go('Đã lưu tỉ lệ làm thêm và lịch trả lương.');
  case 'hol_add':
    if (!valid_date(post('d'))) go('Ngày không hợp lệ.');
    q('REPLACE INTO holidays(d,name,kind) VALUES(?,?,?)', post('d'), mb_substr(post('name'), 0, 100), post('kind') === 'work' ? 'work' : 'off'); go('Đã lưu ngày lễ tuỳ chỉnh.');
  case 'hol_del': q('DELETE FROM holidays WHERE d=?', post('d')); go('Đã xoá ngày lễ tuỳ chỉnh.');
  case 'hol_sync':
    $page = 'admin';
    try { $n = hol_net_update(); } catch (Throwable $e) { go($e->getMessage()); }
    go("Đã cập nhật lịch nghỉ lễ từ Internet ($n ngày).");
  case 'lan':
    if (!$local) go('Chỉ đổi được khi mở trên máy chủ.');
    set_setting('lan', post('on') === '1' ? '1' : '0'); go('Đã cập nhật chia sẻ LAN.');
  case 'remote':
    if (!$local) go('Chỉ đổi được khi mở trên máy chủ.');
    set_setting('remote', post('on') === '1' ? '1' : '0'); go(post('on') === '1' ? 'Đã cho phép truy cập từ Internet (chỉ qua HTTPS).' : 'Đã tắt truy cập từ Internet.');

  /* ----- Lưu trữ cloud ----- */
  case 'storage_save': case 'storage_test': case 'storage_copy': case 'storage_use':
    if (!$local) go('Chỉ thao tác lưu trữ khi mở trên máy chủ.');
    if ($a === 'storage_save') {
      $old = $storage['cloud'];
      $storage['cloud'] = ['host' => post('host'), 'port' => (int)post('port') ?: 3306, 'user' => post('user'), 'pass' => post('pass') !== '' ? post('pass') : ($old['pass'] ?? ''),
                           'name' => preg_replace('/[^\w$-]/', '', post('name')) ?: 'chamcong', 'ssl' => post('ssl') === '1', 'ca' => post('ca')];
      write_storage($storage); go('Đã lưu thông tin CSDL cloud. Bấm "Kiểm tra kết nối".');
    }
    $other = $profile === 'cloud' ? $config : $storage['cloud'];
    if (empty($other['host'])) go('Chưa nhập thông tin CSDL cloud.');
    try { $o = db_connect($other); $ver = $o->server_info; } catch (mysqli_sql_exception $e) { go('Không kết nối được: ' . $e->getMessage()); }
    if ($a === 'storage_test') go('Kết nối thành công tới ' . ($profile === 'cloud' ? 'CSDL local' : 'CSDL cloud') . ' (MySQL ' . $ver . ').');
    if ($a === 'storage_copy') {
      ensure_schema($o);
      foreach (TABLES as $t) {
        $o->query("DELETE FROM `$t`"); $n = 0; $buf = [];
        foreach ($db->query("SELECT * FROM `$t`") as $row) {
          $buf[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : "'" . $o->real_escape_string($v) . "'", $row)) . ')';
          if (count($buf) >= 200) { $o->query("INSERT INTO `$t`(`" . implode('`,`', array_keys($row)) . '`) VALUES ' . implode(',', $buf)); $buf = []; }
          $keys = array_keys($row); $n++;
        }
        if ($buf) $o->query("INSERT INTO `$t`(`" . implode('`,`', $keys) . '`) VALUES ' . implode(',', $buf));
      }
      go('Đã sao chép toàn bộ dữ liệu sang ' . ($profile === 'cloud' ? 'CSDL local' : 'CSDL cloud') . '.');
    }
    // storage_use: chỉ chuyển khi bên kia đã có tài khoản (tránh khoá mình ở ngoài)
    if (!$o->query("SHOW TABLES LIKE 'users'")->num_rows || !$o->query('SELECT COUNT(*) FROM users')->fetch_row()[0]) go('Bên kia chưa có dữ liệu. Hãy bấm "Sao chép dữ liệu" trước.');
    $storage['active'] = $profile === 'cloud' ? 'local' : 'cloud'; write_storage($storage);
    $_SESSION['msg'] = 'Đã chuyển sang dùng CSDL ' . ($storage['active'] === 'cloud' ? 'cloud' : 'local') . '.'; header('Location: ?page=admin'); exit;
  case 'restore':
    $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 50 * 1048576) go('Chưa chọn file sao lưu hợp lệ.');
    $sql = file_get_contents($f['tmp_name']);
    if (!str_starts_with($sql, '-- So cong backup')) go('File không phải bản sao lưu của Sổ công.');
    $db->multi_query($sql); do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
    ensure_schema($db); $_SESSION = []; session_destroy(); session_start(); $_SESSION['msg'] = 'Đã khôi phục dữ liệu. Hãy đăng nhập lại.'; header('Location: ?'); exit;

  /* ----- Phiếu lương hàng loạt ----- */
  case 'slip_upload': case 'slip_delbatch': case 'slip_settings': case 'mail_reset': case 'slip_month': case 'mail_via': case 'smtp_save': case 'smtp_test': case 'send_slip':
    require __DIR__ . '/slips.php';
    require __DIR__ . '/slip_actions.php';
}
go();
