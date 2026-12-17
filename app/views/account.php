<?php defined('APP') || exit; ?>
<div class="split">
<form method="post" class="card"><?= csrf() ?>
  <h2><?= icon('user') ?>Thông tin cá nhân</h2>
  <p class="mut small">MSNV và email dùng cho phiếu lương PDF và gửi mail thử.</p>
  <div class="grid2 tight">
    <label>Họ và tên<input name="full_name" maxlength="100" value="<?= h($me['full_name']) ?>"></label>
    <label>MSNV<input name="msnv" maxlength="30" value="<?= h($me['msnv']) ?>"></label>
    <label class="full">Email<input type="email" name="email" maxlength="150" value="<?= h($me['email']) ?>"></label>
  </div>
  <button class="btn primary" name="a" value="profile"><?= icon('check') ?>Lưu thông tin</button>
</form>
<form method="post" class="card"><?= csrf() ?>
  <h2><?= icon('lock') ?>Đổi mật khẩu</h2>
  <div class="grid2 tight">
    <label class="full">Mật khẩu hiện tại<input type="password" name="old" required autocomplete="current-password"></label>
    <label class="full">Mật khẩu mới<input type="password" name="p" minlength="8" required autocomplete="new-password"></label>
  </div>
  <button class="btn primary" name="a" value="password"><?= icon('check') ?>Đổi mật khẩu</button>
</form>
</div>
