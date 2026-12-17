<?php defined('APP') || exit;
$list = q('SELECT * FROM salary_history WHERE user_id=? ORDER BY month DESC', $me['id'])->fetch_all(MYSQLI_ASSOC);
$today = date('Y-m-d');
$edit = null;
if (!empty($_GET['edit'])) foreach ($list as $r) if ($r['id'] == (int)$_GET['edit']) $edit = $r;
$nm = is_string($_GET['new'] ?? null) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $_GET['new']) ? $_GET['new'] : date('Y-m', strtotime('first day of last month'));
if (!$edit && !isset($_GET['edit'])) foreach ($list as $r) if ($r['month'] === $nm) $edit = $r; // tháng đã có: mở để sửa
if ($edit) $f = $edit;
else { // dòng mới: điền sẵn từ dữ liệu chấm công của tháng đó
  $c = salary_calc($me, $nm); [$nd, $pd] = pay_dates($nm);
  $f = ['id' => 0, 'month' => $nm, 'net' => $c['total'], 'base' => $me['base'], 'hourly' => round($c['hourly'], 2), 'attendance' => $me['allowance'], 'allowance' => $me['subsidy'],
        'ot_weekday' => round($c['wd'], 2), 'ot_sunday' => round($c['sun'], 2), 'ot_holiday' => round($c['hol'], 2), 'ot_night' => round($c['night'], 2), 'bonus' => $c['bonus'], 'other' => 0,
        'insurance' => round($c['ins']), 'status' => 'draft', 'notice_date' => $nd, 'paid_date' => $pd, 'note' => ''];
}
$year = (int)($_GET['y'] ?? date('Y'));
$yearRows = array_filter($list, fn($r) => (int)substr($r['month'], 0, 4) === $year);
$sum = array_sum(array_column($yearRows, 'net')); $cnt = count($yearRows);
$chart = array_reverse(array_slice($list, 0, 12)); $max = max(1, ...array_map(fn($r) => (int)$r['net'], $chart ?: [['net' => 1]]));
$stName = ['draft' => ['Tạm tính', 'gray'], 'noticed' => ['Đã thông báo', 'blue'], 'paid' => ['Đã nhận', 'green']];
$r8 = ot_rates();
?>
<div class="stats">
  <div class="stat teal"><span class="sic"><?= icon('trend') ?></span><p class="netline">Tổng thực nhận <?= $year ?><?= eye() ?></p><b><?= mnet($sum) ?></b><span><?= $cnt ?> tháng đã ghi</span></div>
  <div class="stat indigo"><span class="sic"><?= icon('wallet') ?></span><p>Trung bình / tháng</p><b><?= mnet($cnt ? $sum / $cnt : 0) ?></b><span>Năm <?= $year ?></span></div>
  <div class="stat amber"><span class="sic"><?= icon('star') ?></span><p>Cao nhất</p><b><?= mnet($yearRows ? max(array_column($yearRows, 'net')) : 0) ?></b><span><?php $top = $yearRows ? array_reduce($yearRows, fn($a, $b) => !$a || $b['net'] > $a['net'] ? $b : $a) : null; echo $top ? 'Tháng ' . date('m/Y', strtotime($top['month'] . '-01')) : '—'; ?></span></div>
  <div class="stat rose"><span class="sic"><?= icon('bell') ?></span><p>Chưa nhận</p><b><?= count(array_filter($list, fn($r) => $r['status'] !== 'paid')) ?> <small>tháng</small></b><span>Thông báo ngày <?= h(setting('notice_day')) ?>, chuyển ngày <?= h(setting('pay_day')) ?></span></div>
</div>

<?php if ($chart): ?>
<section class="card">
  <div class="cardhead"><h2><?= icon('trend') ?>Thực nhận 12 tháng gần nhất</h2></div>
  <div class="bars">
    <?php foreach ($chart as $r): ?>
    <a class="hbar <?= $r['status'] ?>" href="?page=history&amp;edit=<?= (int)$r['id'] ?>#form" title="<?= h(date('m/Y', strtotime($r['month'] . '-01')) . ': ' . mvnd($r['net'])) ?>">
      <span class="val"><?= revealed() ? num($r['net'] / 1e6, 1) . 'tr' : '•••' ?></span><span class="fill" data-h="<?= round($r['net'] / $max * 100) ?>"></span><span class="lab">T<?= (int)substr($r['month'], 5) ?><small>/<?= substr($r['month'], 2, 2) ?></small></span>
    </a>
    <?php endforeach ?>
  </div>
</section>
<?php endif ?>

<div class="split rev">
<section class="card">
  <div class="cardhead"><h2 class="netline"><?= icon('history') ?>Danh sách lịch sử lương<?= eye() ?></h2><a class="btn soft sm" href="?page=history&amp;new=<?= date('Y-m', strtotime('first day of last month')) ?>#form"><?= icon('plus') ?>Thêm tháng</a></div>
  <?php if (!$list): ?><p class="empty">Chưa có tháng nào. Vào <a href="?page=salary">Lương tháng</a> bấm “Lưu vào lịch sử lương”, hoặc nhập trực tiếp ở form bên cạnh.</p><?php endif ?>
  <div class="hist">
  <?php foreach ($list as $r): [$sn, $sc] = $stName[$r['status']] ?? $stName['draft']; $due = $r['status'] !== 'paid' && $r['paid_date'] && $r['paid_date'] <= $today; ?>
    <article class="hrow <?= $edit && $edit['id'] == $r['id'] ? 'on' : '' ?>">
      <div class="hmonth"><b>T<?= (int)substr($r['month'], 5) ?></b><small><?= substr($r['month'], 0, 4) ?></small></div>
      <div class="hmain">
        <b><?= mnet($r['net']) ?></b>
        <small><?= date('m.Y', strtotime($r['month'] . '-01')) ?>-<?= revealed() ? (int)$r['net'] : '••••••' ?> · CN <?= nice($r['ot_sunday']) ?> · Lễ <?= nice($r['ot_holiday']) ?> · Thường <?= nice($r['ot_weekday']) ?>h<?= $r['bonus'] ? ' · Thưởng ' . num($r['bonus']) : '' ?></small>
        <small><?= $r['notice_date'] ? 'Thông báo ' . date('d/m', strtotime($r['notice_date'])) : '' ?><?= $r['paid_date'] ? ' · Nhận ' . date('d/m', strtotime($r['paid_date'])) : '' ?></small>
      </div>
      <span class="pill <?= $due ? 'amber' : $sc ?>"><?= $due ? 'Đến hạn nhận' : $sn ?></span>
      <div class="hact">
        <a class="iconbtn sm" href="?page=history&amp;edit=<?= (int)$r['id'] ?>#form" title="Sửa"><?= icon('edit') ?></a>
        <a class="iconbtn sm" href="?dl=hist&amp;id=<?= (int)$r['id'] ?>" title="Tải phiếu lương PDF"><?= icon('download') ?></a>
        <?php if ($r['status'] !== 'paid'): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="iconbtn sm ok" name="a" value="hist_paid" title="Đánh dấu đã nhận lương"><?= icon('check') ?></button></form><?php endif ?>
        <form method="post" data-confirm="Xoá lịch sử lương tháng <?= h($r['month']) ?>?"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="iconbtn sm danger" name="a" value="hist_del" title="Xoá"><?= icon('trash') ?></button></form>
      </div>
    </article>
  <?php endforeach ?>
  </div>
</section>

<?php $sec = revealed() ? '' : ' secret'; // chưa nhập mật khẩu: che ô Thực nhận & Mã ?>
<form method="post" class="card histform" id="form" data-rates="<?= h(json_encode($r8)) ?>" data-std="<?= (float)$me['std_hours'] ?>"><?= csrf() ?>
  <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <div class="cardhead"><h2><?= icon($f['id'] ? 'edit' : 'plus') ?><?= $f['id'] ? 'Sửa lương tháng ' . date('m/Y', strtotime($f['month'] . '-01')) : 'Thêm tháng lương' ?></h2>
    <?php if ($f['id']): ?><a class="btn ghost sm" href="?page=history#form">Huỷ sửa</a><?php endif ?></div>
  <label class="ro">Mã<input data-code readonly class="<?= $sec ?>" value="<?= date('m.Y', strtotime($f['month'] . '-01')) ?>-<?= (int)$f['net'] ?>"></label>
  <div class="grid2 tight">
    <label>Tháng<input type="month" name="month" value="<?= h($f['month']) ?>" required></label>
    <label class="hl">Thực nhận<input name="net" inputmode="numeric" data-money data-auto="net" class="<?= $sec ?>" autocomplete="off" value="<?= num($f['net']) ?>"><small>Tự tính · sửa tay nếu thông báo khác <button type="button" class="linkbtn" data-recalc>↺ tính lại</button><?= eye(true) ?></small></label>
    <label>Lương cơ bản<input name="base" inputmode="numeric" data-money value="<?= num($f['base']) ?>"></label>
    <label>Lương giờ<input name="hourly" inputmode="decimal" data-auto="hourly" value="<?= h(rtrim(rtrim((string)$f['hourly'], '0'), '.')) ?>"><small>= lương CB / <?= nice($me['std_hours']) ?> giờ</small></label>
    <label>Chuyên cần<input name="attendance" inputmode="numeric" data-money value="<?= num($f['attendance']) ?>"></label>
    <label>Phụ cấp khác<input name="allowance" inputmode="numeric" data-money value="<?= num($f['allowance']) ?>"></label>
    <label>Ngày thường (giờ)<input type="number" step="0.5" min="0" name="ot_weekday" value="<?= (float)$f['ot_weekday'] ?>"><small>× <?= h(setting('rate_wd')) ?>%</small></label>
    <label>Chủ nhật (ngày)<input type="number" step="0.25" min="0" name="ot_sunday" value="<?= (float)$f['ot_sunday'] ?>"><small>× <?= h(setting('rate_sun')) ?>%</small></label>
    <label>Ngày lễ (ngày)<input type="number" step="0.25" min="0" name="ot_holiday" value="<?= (float)$f['ot_holiday'] ?>"><small>× <?= h(setting('rate_hol')) ?>%</small></label>
    <label>Làm đêm (giờ)<input type="number" step="0.5" min="0" name="ot_night" value="<?= (float)$f['ot_night'] ?>"><small>+ <?= h(setting('rate_night')) ?>%</small></label>
    <label>Thưởng<input name="bonus" inputmode="numeric" data-money value="<?= num($f['bonus']) ?>"></label>
    <label>Khoản khác (+/−)<input name="other" inputmode="numeric" data-money data-signed value="<?= num($f['other']) ?>"><small>Truy lĩnh, tạm ứng…</small></label>
    <label>Công đoàn và Bảo hiểm<input name="insurance" inputmode="numeric" data-money value="<?= num($f['insurance']) ?>"></label>
    <label>Trạng thái<select name="status"><?php foreach ($stName as $k => [$n]): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></label>
    <label>Ngày thông báo<input type="date" name="notice_date" value="<?= h($f['notice_date']) ?>"></label>
    <label>Ngày nhận lương<input type="date" name="paid_date" value="<?= h($f['paid_date']) ?>"></label>
    <label class="full">Ghi chú<input name="note" maxlength="255" value="<?= h($f['note']) ?>" placeholder="VD: lệch 1.000đ do làm tròn"></label>
  </div>
  <button class="btn primary lg" name="a" value="hist_save"><?= icon('check') ?>Lưu lịch sử</button>
</form>
</div>
