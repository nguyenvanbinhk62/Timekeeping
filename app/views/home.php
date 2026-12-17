<?php defined('APP') || exit;
$today = date('Y-m-d'); $ts = time();
$t = q('SELECT * FROM days WHERE user_id=? AND d=?', $me['id'], $today)->fetch_assoc();
$tl = solar2lunar((int)date('j'), (int)date('n'), (int)date('Y'));
$wdNames = [1 => 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'];
$hour = (int)date('G'); $greet = $hour < 11 ? 'Chào buổi sáng' : ($hour < 14 ? 'Chào buổi trưa' : ($hour < 18 ? 'Chào buổi chiều' : 'Chào buổi tối'));
$prevMonth = date('Y-m', strtotime('first day of last month'));
[$noticeD, $payD] = pay_dates($prevMonth);
$hist = q('SELECT status,net FROM salary_history WHERE user_id=? AND month=?', $me['id'], $prevMonth)->fetch_assoc();
$daysToPay = (int)round((strtotime($payD) - strtotime($today)) / 86400);
$cal = $calc['cal']; $rows = $calc['rows']; $todayInfo = null;
if ($month === date('Y-m')) $todayInfo = $cal[(int)date('j')];
$firstL = $cal[1]['lunar']; $lastL = $cal[$count]['lunar'];
$typeName = ['work' => 'Đi làm', 'holiday_work' => 'Đi làm ngày lễ', 'leave' => 'Nghỉ phép', 'holiday' => 'Nghỉ lễ', 'plan' => 'Dự kiến đi làm'];
$planned = $t && $t['type'] === 'plan';
?>
<section class="hero">
  <div class="hero-text">
    <p class="eyebrow"><?= $greet ?>, <?= h($me['full_name'] ?: $me['username']) ?></p>
    <h2><?= $wdNames[(int)date('N')] ?>, <?= date('d/m/Y') ?></h2>
    <p class="lunar"><?= icon('moon') ?><?= h(lunar_text($tl)) ?><?php if ($todayInfo && $todayInfo['off']): ?> · <b class="pill red"><?= h($todayInfo['off']) ?></b><?php endif ?></p>
    <p class="clock" id="clock">--:--:--</p>
  </div>
  <div class="hero-act">
    <?php if ($checkinMode): ?>
      <p class="mut-l">Vào <b><?= h(substr($t['t_in'] ?? '--:--', 0, 5)) ?></b> · Ra <b><?= h(substr($t['t_out'] ?? '--:--', 0, 5)) ?></b></p>
      <form method="post" class="row"><?= csrf() ?>
        <button class="btn white lg" name="a" value="in" <?= !empty($t['t_in']) ? 'disabled' : '' ?>><?= icon('clock') ?>Check-in</button>
        <button class="btn glass lg" name="a" value="out"><?= icon('logout') ?>Check-out</button>
      </form>
    <?php elseif ($t && !$planned): ?>
      <div class="done"><?= icon('check') ?><div><b>Đã check hôm nay</b><span><?= h($typeName[$t['type']] ?? 'Đi làm') ?><?= (float)$t['ot_hours'] ? ' · làm thêm ' . nice($t['ot_hours']) . ' giờ' : '' ?></span></div></div>
      <button type="button" class="btn glass" data-open-day="<?= $today ?>"><?= icon('edit') ?>Sửa / thêm giờ làm thêm</button>
    <?php else: ?>
      <form method="post"><?= csrf() ?><input type="hidden" name="d" value="<?= $today ?>">
        <button class="btn white lg" name="a" value="check"><?= icon('calcheck') ?>Check hôm nay đi làm</button></form>
      <p class="mut-l small"><?= $planned ? 'Hôm nay bạn đã đánh dấu dự kiến đi làm. ' : '' ?>Hoặc bấm vào một ngày bất kỳ trên lịch để check / sửa.</p>
    <?php endif ?>
  </div>
</section>

<div class="stats">
  <div class="stat teal"><span class="sic"><?= icon('calcheck') ?></span><p>Ngày đi làm</p>
    <b><?= $checkinMode ? nice($calc['cong']) . ' <small>/ ' . nice($calc['std']) . ' công</small>' : $calc['worked'] . ' <small>ngày</small>' ?></b>
    <span><?= implode(' · ', array_filter([$calc['leave'] ? $calc['leave'] . ' ngày nghỉ phép/lễ' : '', $calc['plan'] ? $calc['plan'] . ' ngày dự kiến' : ''])) ?: 'Tháng ' . date('m/Y', $first) ?></span></div>
  <div class="stat amber"><span class="sic"><?= icon('zap') ?></span><p>Làm thêm</p>
    <b><?= nice($calc['otHours']) ?> <small>giờ</small></b>
    <span>CN <?= nice($calc['sun']) ?> ngày · Lễ <?= nice($calc['hol']) ?> ngày<?= $calc['night'] ? ' · Đêm ' . nice($calc['night']) . 'h' : '' ?></span></div>
  <div class="stat indigo"><span class="sic"><?= icon('wallet') ?></span><p>Lương tạm tính</p>
    <b class="netline"><?= mnet($calc['total']) ?><?= eye() ?></b><span>Làm thêm: <?= vnd($calc['otPay']) ?></span></div>
  <div class="stat rose"><span class="sic"><?= icon('bell') ?></span><p>Lương tháng <?= date('m', strtotime("$prevMonth-01")) ?></p>
    <?php if ($hist && $hist['status'] === 'paid'): ?><b>Đã nhận</b><span><?= mnet($hist['net']) ?></span>
    <?php else: ?><b><?= $daysToPay > 0 ? 'Còn ' . $daysToPay . ' <small>ngày</small>' : ($daysToPay === 0 ? 'Hôm nay' : 'Đã đến hạn') ?></b>
    <span>Thông báo <?= date('d/m', strtotime($noticeD)) ?> · Chuyển <?= date('d/m', strtotime($payD)) ?></span><?php endif ?></div>
</div>

<section class="card calcard">
  <div class="cardhead">
    <div><h2><?= icon('calendar') ?>Lịch tháng <?= date('m/Y', $first) ?></h2>
      <p class="mut small">Âm lịch: <?= $firstL[0] ?>/<?= $firstL[1] ?> – <?= $lastL[0] ?>/<?= $lastL[1] ?> năm <?= h(can_chi($lastL[2])) ?></p></div>
    <div class="legend"><i class="lg-work"></i>Đi làm <i class="lg-ot"></i>Có làm thêm <i class="lg-plan"></i>Dự kiến <i class="lg-leave"></i>Nghỉ <i class="lg-off"></i>Ngày lễ <i class="lg-sun"></i>Chủ nhật</div>
  </div>
  <div class="cal">
    <?php foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $i => $x) echo '<div class="dow' . ($i == 6 ? ' sun' : ($i == 5 ? ' sat' : '')) . '">' . $x . '</div>'; ?>
    <?php for ($i = 1; $i < $cal[1]['w']; $i++) echo '<div class="cell blank"></div>'; ?>
    <?php foreach ($cal as $i => $c): $r = $rows[$c['d']] ?? null;
      $cls = ['cell']; if ($c['w'] == 7) $cls[] = 'sun'; if ($c['w'] == 6) $cls[] = 'sat'; if ($c['off']) $cls[] = 'off'; if ($c['events']) $cls[] = 'ev';
      if ($c['d'] === $today) $cls[] = 'today'; if ($c['d'] > $today) $cls[] = 'future'; if ($c['lunar'][0] == 1 || $c['lunar'][0] == 15) $cls[] = 'lmark';
      $badge = '';
      if ($r) {
        $cls[] = 'st-' . $r['type'];
        if (in_array($r['type'], ['work', 'holiday_work'], true)) {
          $extra = (float)$r['ot_hours'] + (float)$r['night_hours'];
          if ($checkinMode) $badge = $r['t_out'] ? nice(round($r['hrs'], 1)) . 'h' : ($r['t_in'] ? 'Đang làm' : 'Đi làm');
          else $badge = $c['off'] || $r['type'] === 'holiday_work' ? 'Lễ ×' . ((float)setting('rate_hol') / 100) : ($c['w'] == 7 ? 'CN ×' . ((float)setting('rate_sun') / 100) : 'Đi làm');
          if ($extra > 0 || ($checkinMode && $r['hrs'] > (float)setting('day_hours'))) $cls[] = 'has-ot';
          if (!$checkinMode && (float)$r['ot_hours']) $badge .= ' +' . nice($r['ot_hours']) . 'h';
        } else $badge = ['leave' => 'Phép', 'plan' => 'Dự kiến'][$r['type']] ?? 'Nghỉ lễ';
      }
      $tip = $c['off'] ? 'Nghỉ lễ: ' . $c['off'] : implode(' · ', $c['events']); ?>
    <button type="button" class="<?= implode(' ', $cls) ?>" title="<?= h($tip) ?>"
      data-d="<?= $c['d'] ?>" data-w="<?= $c['w'] ?>" data-has="<?= $r ? 1 : 0 ?>" data-type="<?= h($r['type'] ?? ($c['off'] ? 'holiday_work' : 'work')) ?>"
      data-in="<?= h(substr($r['t_in'] ?? '', 0, 5)) ?>" data-out="<?= h(substr($r['t_out'] ?? '', 0, 5)) ?>" data-note="<?= h($r['note'] ?? '') ?>"
      data-ot="<?= $r ? (float)$r['ot_hours'] : '' ?>" data-night="<?= $r ? (float)$r['night_hours'] : '' ?>"
      data-lunar="<?= h(lunar_text($c['lunar'])) ?>" data-off="<?= h($c['off'] ?? '') ?>" data-events="<?= h(implode(' · ', $c['events'])) ?>">
      <span class="sd"><?= $i ?></span><span class="ld"><?= h(lunar_label($c['lunar'])) ?></span>
      <?php if ($c['off'] || $c['events']): ?><span class="hname"><?= h($c['off'] ?: $c['events'][0]) ?></span><?php endif ?>
      <?php if ($badge): ?><span class="badge"><?= h($badge) ?></span><?php endif ?>
    </button>
    <?php endforeach ?>
  </div>
  <p class="mut small hint"><?= icon('sparkle') ?><?= $checkinMode ? 'Bấm vào một ngày để sửa giờ vào/ra, loại ngày hoặc giờ làm thêm.' : 'Bấm vào một ngày để xác nhận đi làm. Ngày đã check vẫn bấm vào để sửa hoặc bỏ check.' ?></p>
</section>

<?php $evs = array_filter($cal, fn($c) => $c['off'] || $c['events']); if ($evs): ?>
<section class="card">
  <h2><?= icon('flag') ?>Ngày lễ &amp; sự kiện trong tháng</h2>
  <ul class="events">
    <?php foreach ($evs as $i => $c): ?>
    <li class="<?= $c['off'] ? 'is-off' : '' ?>">
      <span class="edate"><b><?= $i ?></b><small><?= ['', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'][$c['w']] ?></small></span>
      <span class="ebody"><b><?= h($c['off'] ?: $c['events'][0]) ?></b>
        <small><?= $c['lunar'][0] ?>/<?= $c['lunar'][1] ?> âm lịch<?= $c['off'] ? ' · Nghỉ hưởng lương, đi làm tính ' . h(setting('rate_hol')) . '%' : '' ?><?= $c['off'] && $c['events'] ? ' · ' . h(implode(', ', $c['events'])) : (!$c['off'] && count($c['events']) > 1 ? ' · ' . h(implode(', ', array_slice($c['events'], 1))) : '') ?></small></span>
      <span class="pill <?= $c['off'] ? 'red' : 'violet' ?>"><?= $c['off'] ? 'Nghỉ lễ' : 'Sự kiện' ?></span>
    </li>
    <?php endforeach ?>
  </ul>
</section>
<?php endif ?>

<dialog id="dayDlg" class="dlg" data-mode="<?= $checkinMode ? 'checkin' : 'fixed' ?>">
  <form method="post"><?= csrf() ?><input type="hidden" name="d">
    <header class="dlg-head">
      <div class="dlg-date"><b data-f="day">1</b><span data-f="wd">Thứ</span></div>
      <div class="dlg-info"><h3 data-f="title">Ngày</h3><p data-f="lunar"></p><p class="tags" data-f="tags"></p></div>
      <button type="button" class="iconbtn" data-close aria-label="Đóng"><?= icon('x') ?></button>
    </header>
    <div class="dlg-confirm" data-part="confirm">
      <div class="qicon"><?= icon('calcheck') ?></div>
      <p class="q">Có muốn check ngày này đi làm không?</p>
      <p class="mut small" data-f="rate"></p>
      <div class="row center wr"><button class="btn primary lg" name="a" value="check"><?= icon('check') ?>Có, đi làm</button>
        <button class="btn plan lg" name="a" value="plan" data-f="planbtn"><?= icon('calendar') ?>Dự kiến đi làm</button>
        <button class="btn danger-ghost lg" name="a" value="del_day" data-f="unplan" formnovalidate><?= icon('x') ?>Bỏ dự kiến</button>
        <button type="button" class="btn ghost lg" data-close>Không</button></div>
      <p class="mut small">“Dự kiến” chỉ để đánh dấu kế hoạch (tô màu tím trên lịch), chưa tính vào lương cho tới khi bấm “Có, đi làm”.</p>
      <button type="button" class="linkbtn" data-more>Thêm chi tiết: giờ làm thêm, làm đêm, nghỉ phép…</button>
    </div>
    <div class="dlg-detail" data-part="detail">
      <div class="grid2">
        <label>Loại ngày<select name="type"><option value="work">Đi làm</option><option value="holiday_work">Đi làm ngày lễ</option><option value="leave">Nghỉ phép có lương</option><option value="holiday">Nghỉ lễ</option><option value="plan">Dự kiến đi làm (chưa tính lương)</option></select></label>
        <?php if ($checkinMode): ?><label>Giờ vào<input type="time" name="in"></label><label>Giờ ra<input type="time" name="out"></label><?php endif ?>
        <label>Làm thêm (giờ)<input type="number" name="ot" min="0" max="24" step="0.5" placeholder="0"><small>Ngoài <?= nice(setting('day_hours')) ?> giờ chuẩn</small></label>
        <label>Làm đêm (giờ)<input type="number" name="night" min="0" max="24" step="0.5" placeholder="0"><small>Phụ cấp +<?= h(setting('rate_night')) ?>%</small></label>
        <label class="full">Ghi chú<input name="note" maxlength="200" placeholder="VD: đăng ký làm thêm, đổi ca…"></label>
      </div>
      <div class="row between">
        <button class="btn danger-ghost" name="a" value="del_day" data-f="del" formnovalidate><?= icon('trash') ?>Bỏ check ngày này</button>
        <button class="btn primary" name="a" value="day"><?= icon('check') ?>Lưu</button>
      </div>
    </div>
  </form>
</dialog>
