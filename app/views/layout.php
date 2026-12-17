<?php defined('APP') || exit;
$title = $me ? $pages[$page][0] : 'Đăng nhập';
$initial = $me ? mb_strtoupper(mb_substr($me['full_name'] ?: $me['username'], 0, 1)) : '';
$monthNav = in_array($page, ['home', 'salary'], true);
$moneyPage = in_array($page, ['home', 'salary', 'history'], true);
?><!doctype html>
<html lang="vi" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f766e">
<title><?= h($title) ?> · Sổ Công</title>
<link rel="icon" href="assets/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="assets/style.css?v=<?= VERSION ?>" rel="stylesheet">
<script src="assets/theme.js?v=<?= VERSION ?>"></script>
</head>
<body class="<?= $me ? 'app' : 'guest' ?> page-<?= h($page) ?>">
<?php if (!$me): ?>
<div class="auth">
  <section class="auth-art">
    <div class="brand big"><img src="assets/logo.svg" alt=""><span>Sổ Công</span></div>
    <h1>Chấm công &amp; quản lý lương<br><em>gọn gàng, rõ ràng.</em></h1>
    <ul class="feat">
      <li><?= icon('calcheck') ?> Lịch tháng có âm lịch, ngày lễ Việt Nam</li>
      <li><?= icon('wallet') ?> Tính lương cố định + làm thêm + thưởng</li>
      <li><?= icon('history') ?> Lưu lịch sử lương, đối chiếu thông báo</li>
      <li><?= icon('files') ?> Xuất phiếu lương PDF hàng loạt, gửi email</li>
    </ul>
    <div class="blob b1"></div><div class="blob b2"></div>
  </section>
  <main class="auth-main">
    <?php if ($msg): ?><p class="toast" role="status"><?= icon('bell') ?><?= h($msg) ?></p><?php endif ?>
    <form method="post" class="card login"><?= csrf() ?>
      <h2><?= $setup ? 'Bắt đầu sử dụng' : 'Chào mừng trở lại 👋' ?></h2>
      <p class="mut"><?= $setup ? 'Tạo tài khoản quản trị đầu tiên' : 'Đăng nhập để chấm công và xem lương' ?></p>
      <label>Tên đăng nhập<input name="u" required autocomplete="username" autofocus></label>
      <label>Mật khẩu<input type="password" name="p" required autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>"></label>
      <button class="btn primary lg" name="a" value="<?= $setup ? 'setup' : 'login' ?>"><?= $setup ? 'Tạo tài khoản' : 'Đăng nhập' ?></button>
      <p class="mut small center"><?= icon('shield') ?> Dữ liệu đang lưu <?= $profile === 'cloud' ? 'trên cloud' : 'trên máy chủ nội bộ' ?></p>
    </form>
  </main>
</div>
<?php else: ?>
<header class="topbar">
  <div class="wrap bar">
    <a class="brand" href="?page=home"><img src="assets/logo.svg" alt=""><span>Sổ Công<small>Chấm công &amp; lương</small></span></a>
    <nav class="mainnav" aria-label="Điều hướng chính">
      <?php foreach ($pages as $k => [$label, $ic]): if ($k === 'account') continue; ?>
      <a href="?page=<?= $k ?>&amp;m=<?= $month ?>" class="<?= $k === $page ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $label ?></span></a>
      <?php endforeach ?>
    </nav>
    <div class="tools">
      <span class="chip <?= $profile ?>" title="Nơi lưu dữ liệu"><?= icon($profile === 'cloud' ? 'cloud' : 'server') ?><span><?= $profile === 'cloud' ? 'Cloud' : 'Local' ?></span></span>
      <button type="button" class="iconbtn" id="themeBtn" title="Đổi giao diện sáng/tối"><?= icon('moon', 'i-moon') ?><?= icon('sun', 'i-sun') ?></button>
      <details class="usermenu">
        <summary><span class="avatar"><?= h($initial) ?></span><span class="uname"><?= h($me['full_name'] ?: $me['username']) ?><small><?= $admin ? 'Quản trị viên' : 'Nhân viên' ?></small></span></summary>
        <div class="menu">
          <a href="?page=account"><?= icon('user') ?>Tài khoản của tôi</a>
          <?php if ($admin): ?><a href="?page=admin"><?= icon('settings') ?>Quản trị</a><?php endif ?>
          <form method="post"><?= csrf() ?><button name="a" value="logout"><?= icon('logout') ?>Đăng xuất</button></form>
        </div>
      </details>
    </div>
  </div>
</header>
<div class="pagehead">
  <div class="wrap">
    <div>
      <p class="crumb"><?= $checkinMode ? icon('clock') . 'Chế độ check-in/check-out' : icon('zap') . 'Chế độ lương cố định' ?></p>
      <h1><?= h($pages[$page][0]) ?></h1>
    </div>
    <div class="headact">
    <?php if ($moneyPage && revealed()): ?><span hidden data-left="<?= max(0, $_SESSION['reveal_until'] - time()) ?>"></span><?php endif ?>
    <?php if ($monthNav): ?>
    <div class="monthnav">
      <a class="iconbtn" href="?page=<?= $page ?>&amp;m=<?= date('Y-m', strtotime('-1 month', $first)) ?>" aria-label="Tháng trước"><?= icon('left') ?></a>
      <b>Tháng <?= date('m/Y', $first) ?></b>
      <a class="iconbtn" href="?page=<?= $page ?>&amp;m=<?= date('Y-m', strtotime('+1 month', $first)) ?>" aria-label="Tháng sau"><?= icon('right') ?></a>
      <?php if ($month !== date('Y-m')): ?><a class="btn ghost sm" href="?page=<?= $page ?>">Hôm nay</a><?php endif ?>
    </div>
    <?php endif ?>
    </div>
  </div>
</div>
<main class="wrap content">
  <?php if ($msg): ?><p class="toast" role="status"><?= icon('bell') ?><?= h($msg) ?></p><?php endif ?>
  <?php require __DIR__ . "/$page.php"; // $page đã qua danh sách trắng ?>
</main>
<footer class="foot">
  <div class="wrap cols">
    <div>
      <a class="brand" href="?page=home"><img src="assets/logo.svg" alt=""><span>Sổ Công</span></a>
      <p>Ứng dụng chấm công và theo dõi lương cá nhân. Dữ liệu thuộc về bạn, chạy trên máy của bạn hoặc cloud do bạn chọn.</p>
    </div>
    <div>
      <h4>Truy cập nhanh</h4>
      <?php foreach ($pages as $k => [$label]): ?><a href="?page=<?= $k ?>"><?= $label ?></a><?php endforeach ?>
    </div>
    <div>
      <h4>Hệ thống</h4>
      <p><?= icon($profile === 'cloud' ? 'cloud' : 'database') ?> CSDL: <?= $profile === 'cloud' ? 'Cloud' : 'Local' ?> (<?= h($db->server_info) ?>)</p>
      <p><?= icon('globe') ?> Truy cập: <?= $remote ? 'Internet (HTTPS)' : ($lan ? 'Mạng LAN' : 'Chỉ máy chủ') ?></p>
      <p><?= icon('sparkle') ?> Phiên bản <?= VERSION ?></p>
    </div>
  </div>
  <div class="wrap copy">© <?= date('Y') ?> Sổ Công · Lịch âm theo thuật toán Nguyễn Văn Bình · Ngày lễ theo Bộ luật Lao động</div>
</footer>
<?php if ($moneyPage && !revealed()): ?>
<dialog id="revealDlg" class="dlg sm">
  <form method="post"><?= csrf() ?>
    <div class="dlg-confirm">
      <div class="qicon"><?= icon('lock') ?></div>
      <p class="q">Nhập mật khẩu để xem thực nhận</p>
      <p class="mut small">Mật khẩu đăng nhập của tài khoản <b><?= h($me['username']) ?></b>. Thực nhận tự ẩn lại sau <?= REVEAL_TTL / 60 ?> phút.</p>
      <input type="password" name="p" required autocomplete="current-password" class="revealpw" aria-label="Mật khẩu">
      <div class="row center"><button class="btn primary" name="a" value="reveal"><?= icon('eye') ?>Hiện thực nhận</button><button type="button" class="btn ghost" data-close>Huỷ</button></div>
    </div>
  </form>
</dialog>
<?php endif ?>
<nav class="tabbar" aria-label="Điều hướng">
  <?php foreach ($pages as $k => [$label, $ic]): if (in_array($k, ['admin', 'slips'], true)) continue; ?>
  <a href="?page=<?= $k ?>&amp;m=<?= $month ?>" class="<?= $k === $page ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $label ?></span></a>
  <?php endforeach ?>
  <?php if ($admin): ?><a href="?page=admin" class="<?= in_array($page, ['admin', 'slips'], true) ? 'on' : '' ?>"><?= icon('settings') ?><span>Quản trị</span></a><?php endif ?>
</nav>
<?php endif ?>
<script src="assets/app.js?v=<?= VERSION ?>"></script>
</body></html>
