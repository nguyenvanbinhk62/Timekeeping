<?php defined('APP') || exit;
$inHist = q('SELECT id,status FROM salary_history WHERE user_id=? AND month=?', $me['id'], $month)->fetch_assoc();
[$noticeD, $payD] = pay_dates($month);
?>
<div class="split">
<section class="card payslip">
  <div class="pay-top">
    <div><p class="eyebrow netline"><?= icon('wallet') ?>Thực nhận tạm tính · tháng <?= date('m/Y', $first) ?><?= eye() ?></p>
      <p class="big"><?= mnet($calc['total']) ?></p>
      <p class="mut small">Mã: <?= date('m.Y', $first) ?>-<?= revealed() ? (int)$calc['total'] : '••••••' ?> · Thông báo ~<?= date('d/m', strtotime($noticeD)) ?>, chuyển khoản ~<?= date('d/m', strtotime($payD)) ?></p></div>
    <form method="post" <?= $inHist && $inHist['status'] !== 'draft' ? 'data-confirm="Tháng này đã có số liệu chính thức trong lịch sử. Ghi đè bằng số tạm tính?"' : '' ?>><?= csrf() ?>
      <button class="btn primary" name="a" value="hist_snapshot"><?= icon('history') ?><?= $inHist ? 'Cập nhật vào lịch sử' : 'Lưu vào lịch sử lương' ?></button></form>
  </div>
  <div class="kv">
    <div><span>Lương giờ</span><b><?= num($calc['hourly'], 2) ?></b></div>
    <div><span>Ngày đi làm</span><b><?= $calc['mode'] === 'checkin' ? nice($calc['cong']) . '/' . nice($calc['std']) : $calc['worked'] ?></b></div>
    <div><span>Làm thêm ngày thường</span><b><?= nice($calc['wd']) ?> giờ</b></div>
    <div><span>Chủ nhật</span><b><?= nice($calc['sun']) ?> ngày</b></div>
    <div><span>Ngày lễ</span><b><?= nice($calc['hol']) ?> ngày</b></div>
    <div><span>Làm đêm</span><b><?= nice($calc['night']) ?> giờ</b></div>
  </div>
  <table class="lines">
    <?php foreach ($calc['lines'] as [$k, $v]): if ((float)$v == 0 && str_starts_with($k, 'Làm')) continue; ?>
    <tr><th><?= h($k) ?></th><td class="<?= $v < 0 ? 'neg' : '' ?>"><?= $v < 0 ? '− ' . vnd(-$v) : vnd($v) ?></td></tr>
    <?php endforeach ?>
    <tr class="sum"><th>Thực nhận</th><td><?= mnet($calc['total']) ?></td></tr>
  </table>
  <p class="mut small"><?= icon('sparkle') ?><?= $calc['mode'] === 'fixed'
    ? 'Lương cố định: không trừ ngày nghỉ. Làm thêm lấy từ lịch: Chủ nhật/ngày lễ đã check tính cả ngày (' . nice(setting('day_hours')) . ' giờ) theo tỉ lệ ở Quản trị.'
    : 'Lương theo công thực tế từ giờ check-in/check-out. Dự kiến đủ công, không làm thêm: ' . mvnd($calc['full']) . '.' ?></p>
</section>

<div class="stack">
<section class="card">
  <h2><?= icon('gift') ?>Thưởng tháng <?= date('m/Y', $first) ?></h2>
  <?php foreach ($calc['bonuses'] as $b): ?>
  <form method="post" class="line"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><span><?= h($b['title']) ?></span><b><?= vnd($b['amount']) ?></b><button class="iconbtn sm" name="a" value="delbonus" title="Xoá"><?= icon('trash') ?></button></form>
  <?php endforeach ?>
  <?php if (!$calc['bonuses']): ?><p class="empty">Tháng này chưa có khoản thưởng nào.</p><?php endif ?>
  <form method="post" class="grid2 tight"><?= csrf() ?><label>Tên khoản<input name="title" maxlength="100" required placeholder="VD: Thưởng KPI"></label><label>Số tiền<input name="amount" inputmode="numeric" data-money required placeholder="900.000"></label>
    <button class="btn soft full" name="a" value="bonus"><?= icon('plus') ?>Thêm thưởng</button></form>
</section>

<form method="post" class="card"><?= csrf() ?>
  <h2><?= icon('settings') ?>Khoản cố định hằng tháng</h2>
  <div class="grid2 tight">
    <label>Lương cơ bản<input name="base" inputmode="numeric" data-money value="<?= num($me['base']) ?>"></label>
    <label>Chuyên cần<input name="allowance" inputmode="numeric" data-money value="<?= num($me['allowance']) ?>"></label>
    <label>Phụ cấp khác<input name="subsidy" inputmode="numeric" data-money value="<?= num($me['subsidy']) ?>"></label>
    <label>Công đoàn &amp; BH (% lương CB)<input type="number" step="0.1" min="0" name="ins_rate" value="<?= (float)$me['ins_rate'] ?>"></label>
    <label>Giờ chuẩn/tháng (tính lương giờ)<input type="number" step="0.5" min="0" name="std_hours" value="<?= (float)$me['std_hours'] ?>"><small>VD 24 ngày × 8 giờ = 192</small></label>
    <?php if ($checkinMode): ?>
    <label>Số thứ Bảy làm/tháng<input type="number" min="0" max="5" name="saturdays" value="<?= (int)$me['saturdays'] ?>"></label>
    <label>Công chuẩn (0 = tự tính)<input type="number" step="0.1" min="0" name="std" value="<?= (float)$me['std'] ?>"></label>
    <label>Nghỉ trưa (phút)<input type="number" min="0" name="lunch" value="<?= (int)$me['lunch'] ?>"></label>
    <?php else: ?>
    <input type="hidden" name="saturdays" value="<?= (int)$me['saturdays'] ?>"><input type="hidden" name="std" value="<?= (float)$me['std'] ?>"><input type="hidden" name="lunch" value="<?= (int)$me['lunch'] ?>">
    <?php endif ?>
  </div>
  <button class="btn primary" name="a" value="salary"><?= icon('check') ?>Lưu thiết lập</button>
</form>
</div>
</div>
