<?php defined('APP') || exit; if (!$admin) exit;
require_once __DIR__ . '/../slips.php';
$batches = q('SELECT b.*, (SELECT COUNT(*) FROM slip_rows r WHERE r.batch_id=b.id) n, (SELECT COUNT(*) FROM slip_rows r WHERE r.batch_id=b.id AND r.sent_at IS NOT NULL) sent FROM slip_batches b ORDER BY id DESC LIMIT 30')->fetch_all(MYSQLI_ASSOC);
$bid = (int)($_GET['batch'] ?? ($batches[0]['id'] ?? 0));
$batch = null; foreach ($batches as $b) if ($b['id'] == $bid) $batch = $b;
$rows = $batch ? q('SELECT * FROM slip_rows WHERE batch_id=? ORDER BY id', $batch['id'])->fetch_all(MYSQLI_ASSOC) : [];
$det = $batch ? slip_detect(json_decode($batch['headers'], true)) : null;
$smtpOk = setting('smtp_host') !== '';
$via = setting('mail_via'); $wp = setting('web_provider');
$canSend = $via !== 'smtp' || $smtpOk;
$sendAllLabel = ['outlook' => 'Tạo thư Outlook cho tất cả chưa gửi', 'web' => 'Mở thư tiếp theo chưa gửi', 'smtp' => 'Gửi mail tất cả chưa gửi'][$via];
$sendTitle = ['outlook' => 'Mở thư trong Outlook (đã đính kèm PDF)', 'web' => 'Mở thư trên trình duyệt + tải PDF để đính kèm', 'smtp' => 'Gửi mail qua SMTP'][$via];
$sentLabel = ['outlook' => 'Đã tạo thư', 'web' => 'Đã mở thư', 'smtp' => 'Đã gửi', '' => 'Đã gửi'];
?>
<div class="split">
<section class="card">
  <h2><?= icon('upload') ?>Import bảng lương</h2>
  <ol class="steps">
    <li>Tải <a href="?dl=template"><b>file mẫu (CSV)</b></a>, mở bằng Excel và điền. Bạn có thể thêm / bớt / đổi tên cột tuỳ ý.</li>
    <li>Bắt buộc có cột <b>MSNV</b>. Có cột <b>Email</b> thì gửi được mail (phiếu lương đính kèm dạng <b>PDF</b>, mở đọc ngay trong mail); cột <b>Thực nhận</b> sẽ được làm nổi bật.</li>
    <li>Lưu dạng <b>.xlsx</b> hoặc <b>CSV UTF-8</b> rồi tải lên. Mỗi dòng = 1 phiếu lương.</li>
  </ol>
  <form method="post" enctype="multipart/form-data"><?= csrf() ?>
    <div class="grid2 tight">
      <label class="full drop"><?= icon('files') ?><span>Chọn file .xlsx / .csv</span><input type="file" name="file" accept=".xlsx,.csv,.txt" required></label>
      <label>Tháng lương<input type="month" name="month" value="<?= date('Y-m', strtotime('first day of last month')) ?>" required></label>
      <label>Tên đợt (tuỳ chọn)<input name="title" maxlength="150" placeholder="VD: Lương T11 - Xưởng A"></label>
    </div>
    <button class="btn primary" name="a" value="slip_upload"><?= icon('upload') ?>Tải lên &amp; xem trước</button>
  </form>
</section>

<section class="card">
  <h2><?= icon('history') ?>Các đợt đã import</h2>
  <?php if (!$batches): ?><p class="empty">Chưa có đợt nào.</p><?php endif ?>
  <div class="blist">
  <?php foreach ($batches as $b): ?>
    <a class="bitem <?= $batch && $b['id'] == $batch['id'] ? 'on' : '' ?>" href="?page=slips&amp;batch=<?= (int)$b['id'] ?>">
      <span class="hmonth"><b>T<?= (int)substr($b['month'], 5) ?></b><small><?= substr($b['month'], 0, 4) ?></small></span>
      <span><b><?= h($b['title']) ?></b><small><?= (int)$b['n'] ?> phiếu · đã gửi <?= (int)$b['sent'] ?> · <?= date('d/m H:i', strtotime($b['created_at'])) ?></small></span>
    </a>
  <?php endforeach ?>
  </div>
</section>
</div>

<?php if ($batch): ?>
<section class="card">
  <div class="cardhead">
    <div><h2><?= icon('files') ?><?= h($batch['title']) ?></h2><p class="mut small">Tháng <?= date('m/Y', strtotime($batch['month'] . '-01')) ?> · <?= count($rows) ?> phiếu · Cột nhận diện: MSNV<?= $det['name'] !== null ? ', Họ tên' : '' ?><?= $det['email'] !== null ? ', Email' : ' (không có cột Email)' ?><?= $det['net'] !== null ? ', Thực nhận' : '' ?></p></div>
    <div class="row wr">
      <button type="button" class="btn soft" id="pdfAll"><?= icon('download') ?>Tải PDF từng người (<?= count($rows) ?> file)</button>
      <a class="btn soft" href="?dl=merged&amp;batch=<?= (int)$batch['id'] ?>"><?= icon('files') ?>1 file PDF gộp</a>
      <?php if ($det['email'] !== null): ?><button type="button" class="btn primary" id="sendAll" <?= $canSend ? '' : 'disabled title="Cấu hình SMTP trước"' ?>><?= icon('mail') ?><span><?= $sendAllLabel ?></span></button><?php endif ?>
      <form method="post" data-confirm="Xoá đợt import này?"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$batch['id'] ?>"><button class="iconbtn danger" name="a" value="slip_delbatch" title="Xoá đợt"><?= icon('trash') ?></button></form>
    </div>
  </div>
  <form method="post" class="row wr monthfix"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$batch['id'] ?>">
    <label class="inl">Tháng lương của đợt này<input type="month" name="month" value="<?= h($batch['month']) ?>" required></label>
    <button class="btn soft sm" name="a" value="slip_month"><?= icon('check') ?>Đổi tháng</button>
    <span class="mut small">Email sẽ ghi: phiếu lương tháng <b><?= date('n/Y', strtotime($batch['month'] . '-01')) ?></b> · hạn thắc mắc <b><?= h(slip_deadline($batch['month'])) ?></b> · công ty <b><?= h(setting('company')) ?></b></span>
  </form>
  <div class="progress" id="sendProg" hidden><span></span><b></b></div>
  <div class="tablewrap">
  <table class="data" id="slipTable" data-csrf="<?= h($_SESSION['csrf']) ?>" data-via="<?= h($via) ?>" data-wp="<?= h($wp) ?>">
    <thead><tr><th>MSNV</th><th>Họ tên</th><th>Email</th><?php if ($det['net'] !== null): ?><th class="r">Thực nhận</th><?php endif ?><th>Trạng thái</th><th class="r">Thao tác</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $data = json_decode($r['data'], true); [$subj, $mbody] = slip_message($batch, $r); ?>
      <tr data-id="<?= (int)$r['id'] ?>" data-email="<?= $r['email'] ? 1 : 0 ?>" data-sent="<?= $r['sent_at'] ? 1 : 0 ?>"
        data-to="<?= h($r['email']) ?>" data-subj="<?= h($subj) ?>" data-body="<?= h($mbody) ?>">
        <td><b><?= h($r['msnv']) ?></b></td><td><?= h($r['name']) ?></td><td class="mut"><?= h($r['email'] ?: '—') ?></td>
        <?php if ($det['net'] !== null): ?><td class="r"><b><?= h(slip_fmt($data[$det['net']] ?? '')) ?></b></td><?php endif ?>
        <td class="st"><?php if ($r['sent_at']): ?><span class="pill green"><?= $sentLabel[$r['via']] ?? 'Đã gửi' ?> <?= date('d/m H:i', strtotime($r['sent_at'])) ?></span><?php elseif ($r['error']): ?><span class="pill red" title="<?= h($r['error']) ?>">Lỗi gửi</span><?php elseif ($r['email']): ?><span class="pill gray">Chưa gửi</span><?php else: ?><span class="pill gray">Chỉ PDF</span><?php endif ?></td>
        <td class="r nowrap"><a class="iconbtn sm" href="?dl=pdf&amp;row=<?= (int)$r['id'] ?>" title="Tải PDF"><?= icon('download') ?></a><?php if ($r['email']): ?><button type="button" class="iconbtn sm send" title="<?= h($sendTitle) ?>" <?= $canSend ? '' : 'disabled' ?>><?= icon('mail') ?></button><?php endif ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif ?>

<div class="split">
<form method="post" class="card"><?= csrf() ?><input type="hidden" name="batch" value="<?= $bid ?>">
  <h2><?= icon('edit') ?>Mẫu phiếu lương &amp; nội dung email</h2>
  <div class="grid2 tight">
    <label>Tên công ty (tiếng Việt)<input name="company" maxlength="100" value="<?= h(setting('company')) ?>" placeholder="Công ty TNHH Nissei Electric Hà Nội"><small>Biến {cong_ty} · in trên phiếu PDF</small></label>
    <label>Tên công ty (tiếng Anh)<input name="company_en" maxlength="100" value="<?= h(setting('company_en')) ?>" placeholder="Nissei Electric Hanoi"><small>Biến {cong_ty_en}</small></label>
    <label>Tiêu đề phiếu<input name="slip_title" maxlength="60" value="<?= h(setting('slip_title')) ?>"></label>
    <label>Màu chủ đạo<input type="color" name="slip_color" value="<?= h(setting('slip_color')) ?>"></label>
    <label class="full">Chân trang<input name="slip_footer" maxlength="300" value="<?= h(setting('slip_footer')) ?>"></label>
    <label class="full">Tiêu đề email<input name="mail_subject" maxlength="200" value="<?= h(setting('mail_subject')) ?>"></label>
    <label>Hạn thắc mắc: ngày (của tháng sau)<input type="number" min="1" max="31" name="mail_deadline_day" value="<?= h(setting('mail_deadline_day')) ?>"><small>VD lương 1/2026, ngày 12 → 12/02/2026</small></label>
    <label>Giờ hạn<input name="mail_deadline_time" maxlength="20" value="<?= h(setting('mail_deadline_time')) ?>" placeholder="12h"></label>
    <label class="full">Đường dẫn “TẠI ĐÂY” (form thắc mắc)<input type="url" name="mail_link" maxlength="500" value="<?= h(setting('mail_link')) ?>" placeholder="https://forms.office.com/…"><small>Biến {link}: hiện chữ <b>TẠI ĐÂY</b> gắn đường dẫn này</small></label>
    <label class="full">Nội dung email<textarea name="mail_body" rows="14"><?= h(setting('mail_body')) ?></textarea>
      <small>Biến: {ten} họ tên · {msnv} · {thang} tháng lương (VD 1/2026) · {han} hạn thắc mắc (VD <?= h(slip_deadline($batch['month'] ?? date('Y-m', strtotime('first day of last month')))) ?>) · {link} · {cong_ty} · {cong_ty_en}</small></label>
  </div>
  <div class="row wr">
    <button class="btn primary" name="a" value="slip_settings"><?= icon('check') ?>Lưu mẫu</button>
    <button class="btn ghost" name="a" value="mail_reset" formnovalidate data-confirm-btn="Thay nội dung email hiện tại bằng mẫu chuẩn?"><?= icon('history') ?>Khôi phục nội dung mẫu</button>
  </div>
  <?php if ($rows): [$ps, $pt] = slip_message($batch, $rows[0]); ?>
  <details class="smtpbox"><summary>Xem trước email gửi cho <?= h($rows[0]['name'] ?: $rows[0]['msnv']) ?></summary>
    <p class="small"><b>Tiêu đề:</b> <?= h($ps) ?></p><pre class="mailprev"><?= h($pt) ?></pre></details>
  <?php endif ?>
</form>
<section class="card">
<form method="post" id="viaForm" data-smtpok="<?= $smtpOk ? 1 : 0 ?>"
  data-labels="<?= h(json_encode(['all' => ['outlook' => 'Tạo thư Outlook cho tất cả chưa gửi', 'web' => 'Mở thư tiếp theo chưa gửi', 'smtp' => 'Gửi mail tất cả chưa gửi'],
    'one' => ['outlook' => 'Mở thư trong Outlook (đã đính kèm PDF)', 'web' => 'Mở thư trên trình duyệt + tải PDF để đính kèm', 'smtp' => 'Gửi mail qua SMTP']], JSON_UNESCAPED_UNICODE)) ?>"><?= csrf() ?><input type="hidden" name="batch" value="<?= $bid ?>">
  <h2><?= icon('mail') ?>Cách gửi mail <small class="saved" id="viaSaved" hidden>✓ Đã lưu</small></h2>
  <p class="mut small">Thư được gửi bằng <b>tài khoản mail đang đăng nhập trên máy tính / trình duyệt của bạn</b>. Hãy đăng nhập Outlook hoặc webmail trước khi gửi.</p>
  <div class="viaopts">
    <label class="viaopt"><input type="radio" name="mail_via" value="outlook" <?= $via === 'outlook' ? 'checked' : '' ?>>
      <span><b>Outlook (ứng dụng trên máy)</b><small>Bấm gửi → tải file thư nháp .eml, mở ra là cửa sổ soạn thư Outlook có sẵn người nhận, nội dung và <b>PDF đính kèm</b>. Chỉ việc bấm <b>Send</b>.</small></span></label>
    <label class="viaopt"><input type="radio" name="mail_via" value="web" <?= $via === 'web' ? 'checked' : '' ?>>
      <span><b>Email trên trình duyệt</b><small>Mở thư soạn sẵn trên webmail và tự tải PDF về; kéo file PDF vào thư rồi bấm Gửi (webmail không cho đính kèm tự động).</small>
        <select name="web_provider"><?php foreach (['gmail' => 'Gmail', 'office' => 'Outlook web (Office 365 công ty)', 'outlookcom' => 'Outlook.com (cá nhân)', 'mailto' => 'Ứng dụng mail mặc định của máy'] as $k => $v): ?><option value="<?= $k ?>" <?= $wp === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></span></label>
    <label class="viaopt"><input type="radio" name="mail_via" value="smtp" <?= $via === 'smtp' ? 'checked' : '' ?>>
      <span><b>Tự động qua SMTP (nâng cao)</b><small>Gửi hàng loạt không cần bấm từng thư. Cần cấu hình máy chủ SMTP bên dưới<?= $smtpOk ? '' : ' (chưa cấu hình)' ?>.</small></span></label>
  </div>
  <button class="btn primary" name="a" value="mail_via"><?= icon('check') ?>Lưu cách gửi</button>
</form>
<details class="smtpbox" <?= $via === 'smtp' ? 'open' : '' ?>><summary>Cấu hình máy chủ SMTP (chỉ dùng cho cách “Tự động qua SMTP”)</summary>
<form method="post"><?= csrf() ?><input type="hidden" name="batch" value="<?= $bid ?>">
  <p class="mut small">Gmail: host <code>smtp.gmail.com</code>, cổng 587, TLS, mật khẩu là <b>Mật khẩu ứng dụng</b> (App password) chứ không phải mật khẩu Gmail. Outlook/Office 365: <code>smtp.office365.com</code>, 587, TLS.</p>
  <div class="grid2 tight">
    <label class="full">Máy chủ SMTP<input name="smtp_host" value="<?= h(setting('smtp_host')) ?>" placeholder="smtp.gmail.com"></label>
    <label>Cổng<input type="number" name="smtp_port" value="<?= h(setting('smtp_port')) ?>"></label>
    <label>Bảo mật<select name="smtp_secure"><?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'Không'] as $k => $v): ?><option value="<?= $k ?>" <?= setting('smtp_secure') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></label>
    <label>Tài khoản<input name="smtp_user" value="<?= h(setting('smtp_user')) ?>" autocomplete="off"></label>
    <label>Mật khẩu<input type="password" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••• (để trống = giữ nguyên)' : '' ?>" autocomplete="new-password"></label>
    <label>Email người gửi<input type="email" name="smtp_from" value="<?= h(setting('smtp_from')) ?>" placeholder="Để trống = dùng tài khoản"></label>
    <label>Tên người gửi<input name="smtp_name" value="<?= h(setting('smtp_name')) ?>"></label>
  </div>
  <div class="row wr">
    <button class="btn primary" name="a" value="smtp_save"><?= icon('check') ?>Lưu</button>
    <button class="btn soft" name="a" value="smtp_test" <?= $smtpOk ? '' : 'disabled' ?>><?= icon('mail') ?>Gửi thử tới <?= h($me['email'] ?: 'email của tôi') ?></button>
  </div>
</form>
</details>
</section>
</div>
