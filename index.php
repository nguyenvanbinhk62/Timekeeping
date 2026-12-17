<?php
define('APP', true);
require __DIR__ . '/app/core.php';
require __DIR__ . '/app/salary.php';
// Danh sách trắng trang: không bao giờ include theo chuỗi người dùng gửi lên (chống LFI)
$pages = ['home' => ['Chấm công', 'calcheck'], 'salary' => ['Lương tháng', 'wallet'], 'history' => ['Lịch sử lương', 'history']];
if ($admin) { $pages['slips'] = ['Phiếu lương', 'files']; $pages['admin'] = ['Quản trị', 'settings']; }
$pages['account'] = ['Tài khoản', 'user'];
$p = $_GET['page'] ?? 'home'; $page = is_string($p) && isset($pages[$p]) ? $p : 'home';
$m = $_GET['m'] ?? ''; $month = is_string($m) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D', $m) ? $m : date('Y-m');
if ($_SERVER['REQUEST_METHOD'] === 'POST') require __DIR__ . '/app/actions.php';
if ($me && isset($_GET['dl'])) { require __DIR__ . '/app/download.php'; exit; }
if ($me) { hol_net_auto(); $calc = salary_calc($me, $month); $first = $calc['first']; $count = $calc['count']; }
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
require __DIR__ . '/app/views/layout.php';
