<?php defined('APP') || exit; if (!$admin) exit;
$cloud = $storage['cloud'] + ['host' => '', 'port' => 3306, 'user' => '', 'pass' => '', 'name' => 'chamcong', 'ssl' => true, 'ca' => ''];
$y = (int)date('Y');
$offYears = [];
foreach ([$y, $y + 1] as $yy) { if ($yy > $y && !hol_net_has($yy)) continue; for ($mm = 1; $mm <= 12; $mm++) foreach (cal_month($yy, $mm) as $c) if ($c['off']) $offYears[$yy][] = $c; }
$netAt = setting('hol_net_at');
$custom = q('SELECT * FROM holidays WHERE d >= ? ORDER BY d', ($y - 1) . '-01-01')->fetch_all(MYSQLI_ASSOC);
?>
<nav class="subnav"><a href="#mode">Chế độ lương</a><a href="#holidays">Ngày lễ</a><a href="#storage">Truy cập &amp; lưu trữ</a><a href="#users">Tài khoản</a><a href="?page=slips">Phiếu lương hàng loạt →</a></nav>

<section class="card" id="mode">
  <div class="cardhead"><h2><?= icon('zap') ?>Chế độ tính lương</h2></div>
  <form method="post" class="switchrow"><?= csrf() ?><input type="hidden" name="on" value="<?= $checkinMode ? 0 : 1 ?>">
    <div><b>Tính lương theo check-in / check-out</b>
      <p class="mut small"><?= $checkinMode ? 'Đang BẬT: lương tính theo công thực tế từ giờ vào/ra.' : 'Đang TẮT: lương = khoản cố định hằng tháng + thưởng + làm thêm. Bấm vào ngày trên lịch để xác nhận đi làm.' ?></p></div>
    <button class="switch <?= $checkinMode ? 'on' : '' ?>" name="a" value="mode" aria-label="Bật/tắt"><span></span></button>
  </form>
  <form method="post"><?= csrf() ?>
    <h3>Tỉ lệ làm thêm &amp; lịch trả lương</h3>
    <div class="grid4">
      <label>Ngày thường (%)<input type="number" step="1" min="0" name="rate_wd" value="<?= h(setting('rate_wd')) ?>"></label>
      <label>Chủ nhật (%)<input type="number" step="1" min="0" name="rate_sun" value="<?= h(setting('rate_sun')) ?>"></label>
      <label>Ngày lễ (%)<input type="number" step="1" min="0" name="rate_hol" value="<?= h(setting('rate_hol')) ?>"></label>
      <label>Phụ cấp đêm (%)<input type="number" step="1" min="0" name="rate_night" value="<?= h(setting('rate_night')) ?>"></label>
      <label>Giờ / 1 ngày công<input type="number" step="0.5" min="1" name="day_hours" value="<?= h(setting('day_hours')) ?>"></label>
      <label>Ngày có thông báo lương<input type="number" min="1" max="28" name="notice_day" value="<?= h(setting('notice_day')) ?>"><small>của tháng sau</small></label>
      <label>Ngày chuyển lương<input type="number" min="1" max="28" name="pay_day" value="<?= h(setting('pay_day')) ?>"><small>của tháng sau</small></label>
    </div>
    <p class="mut small">Công thức: tiền làm thêm = lương giờ × (giờ ngày thường × % + ngày CN × <?= nice(setting('day_hours')) ?>h × % + ngày lễ × <?= nice(setting('day_hours')) ?>h × % + giờ đêm × %).</p>
    <button class="btn primary" name="a" value="rates"><?= icon('check') ?>Lưu tỉ lệ</button>
  </form>
</section>

<section class="card" id="holidays">
  <div class="cardhead"><h2><?= icon('flag') ?>Ngày lễ</h2>
    <form method="post"><?= csrf() ?><button class="btn soft sm" name="a" value="hol_sync"><?= icon('globe') ?>Cập nhật từ Internet</button></form></div>
  <p class="mut small">Ngày nghỉ lễ (cả nghỉ bù Tết, ngày đi làm bù) được tự cập nhật từ lịch công khai "Ngày lễ ở Việt Nam" của Google mỗi 30 ngày<?= $netAt ? ' · lần cập nhật gần nhất: <b>' . date('d/m/Y H:i', strtotime($netAt)) . '</b>' : ' · <b>chưa cập nhật được lần nào</b>' ?>.
    Năm chưa có dữ liệu trên mạng thì lịch tự tính theo Bộ luật Lao động (Tết: Giao thừa → Mùng 4). Chỉ cần thêm tay <b>ngày nghỉ riêng của công ty</b> ở bên phải.</p>
  <div class="split">
    <div>
      <?php foreach ($offYears as $yy => $list): ?>
      <h3>Ngày nghỉ lễ năm <?= $yy ?> <span class="pill <?= hol_net_has($yy) ? 'green' : 'gray' ?>"><?= hol_net_has($yy) ? 'Theo lịch Internet' : 'Tự tính' ?></span></h3>
      <ul class="chips"><?php foreach ($list as $c): ?><li><b><?= date('d/m', strtotime($c['d'])) ?></b> <?= h($c['off']) ?></li><?php endforeach ?></ul>
      <?php endforeach ?>
    </div>
    <div>
      <h3>Ngày nghỉ riêng của công ty (thêm tay)</h3>
      <form method="post" class="grid3 tight"><?= csrf() ?>
        <label>Ngày<input type="date" name="d" required></label>
        <label>Tên<input name="name" maxlength="100" placeholder="VD: Nghỉ bù Tết"></label>
        <label>Loại<select name="kind"><option value="off">Ngày nghỉ lễ</option><option value="work">Ngày đi làm (bỏ lễ)</option></select></label>
        <button class="btn soft full" name="a" value="hol_add"><?= icon('plus') ?>Thêm</button>
      </form>
      <?php foreach ($custom as $c): ?>
      <form method="post" class="line"><?= csrf() ?><input type="hidden" name="d" value="<?= h($c['d']) ?>"><span><b><?= date('d/m/Y', strtotime($c['d'])) ?></b> · <?= h($c['name']) ?></span>
        <span class="pill <?= $c['kind'] === 'work' ? 'gray' : 'red' ?>"><?= $c['kind'] === 'work' ? 'Đi làm' : 'Nghỉ lễ' ?></span><button class="iconbtn sm" name="a" value="hol_del" title="Xoá"><?= icon('trash') ?></button></form>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="card" id="storage">
  <div class="cardhead"><h2><?= icon('cloud') ?>Truy cập &amp; lưu trữ</h2><span class="chip <?= $profile ?>"><?= icon($profile === 'cloud' ? 'cloud' : 'server') ?>Đang dùng: <?= $profile === 'cloud' ? 'CSDL cloud' : 'CSDL local' ?></span></div>
  <?php if (!$local): ?><p class="toast warn"><?= icon('lock') ?>Các thiết lập trong mục này chỉ đổi được khi mở trên chính máy chủ (localhost).</p><?php endif ?>
  <form method="post" class="switchrow"><?= csrf() ?><input type="hidden" name="on" value="<?= $lan ? 0 : 1 ?>">
    <div><b>Chia sẻ trong mạng LAN</b><p class="mut small">Máy khác cùng mạng mở bằng http://&lt;IP máy này&gt;/chamcong. HTTP không mã hoá: chỉ bật ở mạng tin cậy.</p></div>
    <button class="switch <?= $lan ? 'on' : '' ?>" name="a" value="lan" <?= $local ? '' : 'disabled' ?>><span></span></button></form>
  <form method="post" class="switchrow"><?= csrf() ?><input type="hidden" name="on" value="<?= setting('remote') === '1' ? 0 : 1 ?>">
    <div><b>Cho phép truy cập từ Internet</b><p class="mut small">Dùng khi đặt ứng dụng lên hosting hoặc mở qua Cloudflare Tunnel. Bắt buộc HTTPS; truy cập qua proxy/tunnel luôn bị coi là từ xa.</p></div>
    <button class="switch <?= setting('remote') === '1' ? 'on' : '' ?>" name="a" value="remote" <?= $local ? '' : 'disabled' ?>><span></span></button></form>

  <div class="split">
    <form method="post"><?= csrf() ?>
      <h3>CSDL cloud (MySQL)</h3>
      <p class="mut small">Ví dụ: TiDB Cloud Serverless, Aiven for MySQL, hoặc MySQL của hosting (bật Remote MySQL). Thông tin lưu trong app/storage.php.</p>
      <div class="grid2 tight">
        <label class="full">Máy chủ (host)<input name="host" value="<?= h($cloud['host']) ?>" placeholder="gateway01.ap-southeast-1.prod.aws.tidbcloud.com" <?= $local ? '' : 'disabled' ?>></label>
        <label>Cổng<input type="number" name="port" value="<?= (int)$cloud['port'] ?>" <?= $local ? '' : 'disabled' ?>></label>
        <label>Tên CSDL<input name="name" value="<?= h($cloud['name']) ?>" <?= $local ? '' : 'disabled' ?>></label>
        <label>Tài khoản<input name="user" value="<?= h($cloud['user']) ?>" autocomplete="off" <?= $local ? '' : 'disabled' ?>></label>
        <label>Mật khẩu<input type="password" name="pass" placeholder="<?= $cloud['pass'] ? '•••••• (để trống = giữ nguyên)' : '' ?>" autocomplete="new-password" <?= $local ? '' : 'disabled' ?>></label>
        <label class="check"><input type="checkbox" name="ssl" value="1" <?= $cloud['ssl'] ? 'checked' : '' ?>> Kết nối mã hoá SSL/TLS</label>
        <label>File CA (tuỳ chọn)<input name="ca" value="<?= h($cloud['ca']) ?>" placeholder="C:\xampp\apache\bin\curl-ca-bundle.crt" <?= $local ? '' : 'disabled' ?>></label>
      </div>
      <div class="row wr">
        <button class="btn primary" name="a" value="storage_save" <?= $local ? '' : 'disabled' ?>><?= icon('check') ?>Lưu</button>
        <button class="btn soft" name="a" value="storage_test" <?= $local ? '' : 'disabled' ?>><?= icon('zap') ?>Kiểm tra kết nối</button>
      </div>
    </form>
    <div>
      <h3>Chuyển dữ liệu</h3>
      <ol class="steps">
        <li>Nhập thông tin CSDL cloud → <b>Lưu</b> → <b>Kiểm tra kết nối</b>.</li>
        <li><b>Sao chép dữ liệu</b> từ CSDL đang dùng sang bên kia (ghi đè bên kia).</li>
        <li><b>Chuyển sang dùng</b> bên kia. Muốn quay lại thì làm ngược lại.</li>
      </ol>
      <form method="post" class="row wr" data-confirm="Toàn bộ dữ liệu ở <?= $profile === 'cloud' ? 'CSDL local' : 'CSDL cloud' ?> sẽ bị ghi đè. Tiếp tục?"><?= csrf() ?>
        <button class="btn soft" name="a" value="storage_copy" <?= $local ? '' : 'disabled' ?>><?= icon('upload') ?>Sao chép dữ liệu sang <?= $profile === 'cloud' ? 'local' : 'cloud' ?></button></form>
      <form method="post" class="row wr" data-confirm="Chuyển ứng dụng sang dùng <?= $profile === 'cloud' ? 'CSDL local' : 'CSDL cloud' ?>?"><?= csrf() ?>
        <button class="btn primary" name="a" value="storage_use" <?= $local ? '' : 'disabled' ?>><?= icon($profile === 'cloud' ? 'server' : 'cloud') ?>Chuyển sang dùng <?= $profile === 'cloud' ? 'local' : 'cloud' ?></button></form>
      <h3>Sao lưu / khôi phục</h3>
      <p class="mut small">File .sql này cũng nhập được bằng phpMyAdmin của hosting khi bạn đưa ứng dụng lên mạng.</p>
      <div class="row wr">
        <a class="btn soft" href="?dl=backup"><?= icon('download') ?>Tải bản sao lưu (.sql)</a>
        <form method="post" enctype="multipart/form-data" class="row" data-confirm="Khôi phục sẽ GHI ĐÈ toàn bộ dữ liệu hiện tại. Tiếp tục?"><?= csrf() ?>
          <input type="file" name="file" accept=".sql" required class="file"><button class="btn ghost" name="a" value="restore"><?= icon('upload') ?>Khôi phục</button></form>
      </div>
    </div>
  </div>
</section>

<section class="card" id="users">
  <div class="cardhead"><h2><?= icon('users') ?>Tài khoản</h2></div>
  <div class="split">
    <form method="post"><?= csrf() ?>
      <h3>Tạo tài khoản</h3>
      <div class="grid2 tight">
        <label>Tên đăng nhập<input name="u" required></label>
        <label>Mật khẩu<input type="password" name="p" minlength="8" required autocomplete="new-password"></label>
        <label>Họ tên<input name="full_name"></label>
        <label>MSNV<input name="msnv"></label>
        <label>Email<input type="email" name="email"></label>
        <label>Quyền<select name="role"><option value="user">Người dùng</option><option value="admin">Admin</option></select></label>
      </div>
      <button class="btn primary" name="a" value="adduser"><?= icon('plus') ?>Tạo tài khoản</button>
    </form>
    <div>
      <h3>Danh sách</h3>
      <?php foreach (q('SELECT id,username,role,full_name,msnv FROM users ORDER BY id') as $x): ?>
      <form method="post" class="line" data-confirm="Xoá tài khoản và toàn bộ dữ liệu?"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
        <span class="avatar sm"><?= h(mb_strtoupper(mb_substr($x['full_name'] ?: $x['username'], 0, 1))) ?></span>
        <span><b><?= h($x['full_name'] ?: $x['username']) ?></b><small class="mut"> @<?= h($x['username']) ?><?= $x['msnv'] ? ' · ' . h($x['msnv']) : '' ?></small></span>
        <span class="pill <?= $x['role'] === 'admin' ? 'violet' : 'gray' ?>"><?= $x['role'] === 'admin' ? 'Admin' : 'Người dùng' ?></span>
        <button class="iconbtn sm danger" name="a" value="deluser" <?= $x['id'] == $me['id'] ? 'disabled' : '' ?> title="Xoá"><?= icon('trash') ?></button></form>
      <?php endforeach ?>
    </div>
  </div>
</section>
