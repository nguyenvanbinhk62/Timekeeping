-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 09:41 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `chamcong`
--

-- --------------------------------------------------------

--
-- Table structure for table `attempts`
--

CREATE TABLE `attempts` (
  `k` char(64) DEFAULT NULL,
  `at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bonuses`
--

CREATE TABLE `bonuses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `month` char(7) DEFAULT NULL,
  `title` varchar(100) DEFAULT NULL,
  `amount` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `days`
--

CREATE TABLE `days` (
  `user_id` int(11) NOT NULL,
  `d` date NOT NULL,
  `type` varchar(12) DEFAULT 'work',
  `t_in` time DEFAULT NULL,
  `t_out` time DEFAULT NULL,
  `note` varchar(200) DEFAULT '',
  `ot_hours` decimal(4,1) DEFAULT 0.0,
  `night_hours` decimal(4,1) DEFAULT 0.0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `days`
--

INSERT INTO `days` (`user_id`, `d`, `type`, `t_in`, `t_out`, `note`, `ot_hours`, `night_hours`) VALUES
(1, '2026-12-05', 'work', NULL, NULL, '', 0.0, 0.0),
(1, '2026-12-17', 'work', '13:52:58', '13:53:39', '', 0.0, 0.0),
(1, '2026-12-19', 'plan', NULL, NULL, '', 0.0, 0.0);

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `d` date NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `kind` varchar(10) DEFAULT 'off'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `holidays_net`
--

CREATE TABLE `holidays_net` (
  `d` date NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `kind` varchar(10) DEFAULT 'off'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays_net`
--

INSERT INTO `holidays_net` (`d`, `name`, `kind`) VALUES
('2021-01-01', 'Tết dương lịch', 'off'),
('2021-02-10', 'Tết', 'off'),
('2021-02-11', 'Tết đêm giao thừa', 'off'),
('2021-02-12', 'Tết Nguyên Đán', 'off'),
('2021-02-13', 'Tết Nguyên Đán', 'off'),
('2021-02-14', 'Tết Nguyên Đán', 'off'),
('2021-02-15', 'Tết Nguyên Đán', 'off'),
('2021-02-16', 'Tết Nguyên Đán', 'off'),
('2021-04-21', 'Giỗ tổ Hùng Vương', 'off'),
('2021-04-30', 'Ngày giải phóng', 'off'),
('2021-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2021-05-03', 'ngày nghỉ Ngày Quốc tế Lao động', 'off'),
('2021-09-02', 'Quốc khánh', 'off'),
('2021-09-03', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2022-01-01', 'Tết dương lịch', 'off'),
('2022-01-02', 'Tết dương lịch', 'off'),
('2022-01-03', 'ngày nghỉ Tết dương lịch', 'off'),
('2022-01-31', 'Tết đêm giao thừa', 'off'),
('2022-02-01', 'Tết Nguyên Đán', 'off'),
('2022-02-02', 'Tết Nguyên Đán', 'off'),
('2022-02-03', 'Tết Nguyên Đán', 'off'),
('2022-02-04', 'Tết Nguyên Đán', 'off'),
('2022-02-05', 'Tết Nguyên Đán', 'off'),
('2022-04-10', 'Giỗ tổ Hùng Vương', 'off'),
('2022-04-11', 'ngày nghỉ Giỗ tổ Hùng Vương', 'off'),
('2022-04-30', 'Ngày giải phóng', 'off'),
('2022-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2022-05-02', 'ngày nghỉ Ngày giải phóng', 'off'),
('2022-05-03', 'ngày nghỉ Ngày Quốc tế Lao động', 'off'),
('2022-09-01', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2022-09-02', 'Quốc khánh', 'off'),
('2023-01-01', 'Tết dương lịch', 'off'),
('2023-01-02', 'ngày nghỉ Tết dương lịch', 'off'),
('2023-01-20', 'Tết', 'off'),
('2023-01-21', 'Tết đêm giao thừa', 'off'),
('2023-01-22', 'Tết Nguyên Đán', 'off'),
('2023-01-23', 'Tết Nguyên Đán', 'off'),
('2023-01-24', 'Tết Nguyên Đán', 'off'),
('2023-01-25', 'Tết Nguyên Đán', 'off'),
('2023-01-26', 'Tết Nguyên Đán', 'off'),
('2023-04-29', 'Giỗ tổ Hùng Vương', 'off'),
('2023-04-30', 'Ngày giải phóng', 'off'),
('2023-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2023-05-02', 'ngày nghỉ Giỗ tổ Hùng Vương', 'off'),
('2023-05-03', 'ngày nghỉ Ngày giải phóng', 'off'),
('2023-09-01', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2023-09-02', 'Quốc khánh', 'off'),
('2023-09-03', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2023-09-04', 'Quốc khánh quan sát', 'off'),
('2024-01-01', 'Tết dương lịch', 'off'),
('2024-02-08', 'Tết Nguyên Đán', 'off'),
('2024-02-09', 'Tết đêm giao thừa', 'off'),
('2024-02-10', 'Tết Nguyên Đán', 'off'),
('2024-02-11', 'Tết Nguyên Đán', 'off'),
('2024-02-12', 'Tết Nguyên Đán', 'off'),
('2024-02-13', 'Tết Nguyên Đán', 'off'),
('2024-02-14', 'Tết Nguyên Đán', 'off'),
('2024-04-18', 'Giỗ tổ Hùng Vương', 'off'),
('2024-04-29', 'Ngày giải phóng', 'off'),
('2024-04-30', 'Ngày giải phóng', 'off'),
('2024-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2024-05-04', 'Ngày làm việc (Ngày giải phóng)', 'work'),
('2024-08-31', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2024-09-01', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2024-09-02', 'Quốc khánh', 'off'),
('2024-09-03', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2025-01-01', 'Tết dương lịch', 'off'),
('2025-01-25', 'Tết', 'off'),
('2025-01-26', 'Tết Nguyên Đán', 'off'),
('2025-01-27', 'Tết Nguyên Đán', 'off'),
('2025-01-28', 'Tết đêm giao thừa', 'off'),
('2025-01-29', 'Tết Nguyên Đán', 'off'),
('2025-01-30', 'Tết Nguyên Đán', 'off'),
('2025-01-31', 'Tết Nguyên Đán', 'off'),
('2025-02-01', 'Tết Nguyên Đán', 'off'),
('2025-02-02', 'Tết Nguyên Đán', 'off'),
('2025-04-07', 'Giỗ tổ Hùng Vương', 'off'),
('2025-04-26', 'Ngày làm việc (Ngày Quốc tế Lao động)', 'work'),
('2025-04-30', 'Ngày giải phóng', 'off'),
('2025-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2025-05-02', 'Ngày Quốc tế Lao động', 'off'),
('2025-09-01', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2025-09-02', 'Quốc khánh', 'off'),
('2026-01-01', 'Tết dương lịch', 'off'),
('2026-01-02', 'Tết dương lịch', 'off'),
('2026-01-10', 'Ngày làm việc (Tết Nguyên Đán)', 'work'),
('2026-02-16', 'Tết đêm giao thừa', 'off'),
('2026-02-17', 'Tết Nguyên Đán', 'off'),
('2026-02-18', 'Tết Nguyên Đán', 'off'),
('2026-02-19', 'Tết Nguyên Đán', 'off'),
('2026-02-20', 'Tết Nguyên Đán', 'off'),
('2026-02-21', 'Tết Nguyên Đán', 'off'),
('2026-04-26', 'Giỗ tổ Hùng Vương', 'off'),
('2026-04-27', 'ngày nghỉ Giỗ tổ Hùng Vương', 'off'),
('2026-04-30', 'Ngày giải phóng', 'off'),
('2026-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2026-08-22', 'Ngày làm việc', 'work'),
('2026-08-31', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2026-09-01', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2026-09-02', 'Quốc khánh', 'off'),
('2026-11-24', 'Ngày Văn hoá Việt Nam', 'off'),
('2027-01-01', 'Tết dương lịch', 'off'),
('2027-02-04', 'Tết', 'off'),
('2027-02-05', 'Tết đêm giao thừa', 'off'),
('2027-02-06', 'Tết Nguyên Đán', 'off'),
('2027-02-07', 'Tết Nguyên Đán', 'off'),
('2027-02-08', 'Tết Nguyên Đán', 'off'),
('2027-02-09', 'Tết Nguyên Đán', 'off'),
('2027-02-10', 'Tết Nguyên Đán', 'off'),
('2027-04-16', 'Giỗ tổ Hùng Vương', 'off'),
('2027-04-30', 'Ngày giải phóng', 'off'),
('2027-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2027-05-03', 'ngày nghỉ Ngày Quốc tế Lao động', 'off'),
('2027-07-27', 'War Invalids and Martyrs’ Day', 'off'),
('2027-09-02', 'Quốc khánh', 'off'),
('2027-09-03', 'Quốc khánh (ngày lễ bổ sung)', 'off'),
('2027-11-24', 'Ngày Văn hoá Việt Nam', 'off'),
('2028-01-01', 'Tết dương lịch', 'off'),
('2028-01-03', 'ngày nghỉ Tết dương lịch', 'off'),
('2028-01-25', 'Tết đêm giao thừa', 'off'),
('2028-01-26', 'Tết Nguyên Đán', 'off'),
('2028-01-27', 'Tết Nguyên Đán', 'off'),
('2028-01-28', 'Tết Nguyên Đán', 'off'),
('2028-01-29', 'Tết Nguyên Đán', 'off'),
('2028-01-30', 'Tết Nguyên Đán', 'off'),
('2028-04-04', 'Giỗ tổ Hùng Vương', 'off'),
('2028-04-30', 'Ngày giải phóng', 'off'),
('2028-05-01', 'Ngày Quốc tế Lao động · ngày nghỉ Ngày giải phóng', 'off'),
('2028-05-02', 'ngày nghỉ Ngày Quốc tế Lao động', 'off'),
('2028-07-27', 'War Invalids and Martyrs’ Day', 'off'),
('2028-09-02', 'Quốc khánh', 'off'),
('2028-09-04', 'Quốc khánh quan sát', 'off'),
('2028-11-24', 'Ngày Văn hoá Việt Nam', 'off'),
('2029-01-01', 'Tết dương lịch', 'off'),
('2029-02-12', 'Tết đêm giao thừa', 'off'),
('2029-02-13', 'Tết Nguyên Đán', 'off'),
('2029-02-14', 'Tết Nguyên Đán', 'off'),
('2029-02-15', 'Tết Nguyên Đán', 'off'),
('2029-02-16', 'Tết Nguyên Đán', 'off'),
('2029-02-17', 'Tết Nguyên Đán', 'off'),
('2029-04-23', 'Giỗ tổ Hùng Vương', 'off'),
('2029-04-30', 'Ngày giải phóng', 'off'),
('2029-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2029-07-27', 'War Invalids and Martyrs’ Day', 'off'),
('2029-09-02', 'Quốc khánh', 'off'),
('2029-09-03', 'Quốc khánh quan sát', 'off'),
('2029-11-24', 'Ngày Văn hoá Việt Nam', 'off'),
('2030-01-01', 'Tết dương lịch', 'off'),
('2030-02-02', 'Tết đêm giao thừa', 'off'),
('2030-02-03', 'Tết Nguyên Đán', 'off'),
('2030-02-04', 'Tết Nguyên Đán', 'off'),
('2030-02-05', 'Tết Nguyên Đán', 'off'),
('2030-02-06', 'Tết Nguyên Đán', 'off'),
('2030-02-07', 'Tết Nguyên Đán', 'off'),
('2030-04-12', 'Giỗ tổ Hùng Vương', 'off'),
('2030-04-30', 'Ngày giải phóng', 'off'),
('2030-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2030-07-27', 'War Invalids and Martyrs’ Day', 'off'),
('2030-07-29', 'Day off for War Invalids and Martyrs’ Day', 'off'),
('2030-09-02', 'Quốc khánh', 'off'),
('2030-11-24', 'Ngày Văn hoá Việt Nam', 'off'),
('2031-01-01', 'Tết dương lịch', 'off'),
('2031-01-22', 'Tết đêm giao thừa', 'off'),
('2031-01-23', 'Tết Nguyên Đán', 'off'),
('2031-01-24', 'Tết Nguyên Đán', 'off'),
('2031-01-25', 'Tết Nguyên Đán', 'off'),
('2031-01-26', 'Tết Nguyên Đán', 'off'),
('2031-01-27', 'Tết Nguyên Đán', 'off'),
('2031-04-01', 'Giỗ tổ Hùng Vương', 'off'),
('2031-04-30', 'Ngày giải phóng', 'off'),
('2031-05-01', 'Ngày Quốc tế Lao động', 'off'),
('2031-07-27', 'War Invalids and Martyrs’ Day', 'off'),
('2031-07-28', 'Day off for War Invalids and Martyrs’ Day', 'off'),
('2031-09-02', 'Quốc khánh', 'off'),
('2031-11-24', 'Ngày Văn hoá Việt Nam', 'off');

-- --------------------------------------------------------

--
-- Table structure for table `salary_history`
--

CREATE TABLE `salary_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `month` char(7) DEFAULT NULL,
  `net` bigint(20) DEFAULT 0,
  `base` bigint(20) DEFAULT 0,
  `hourly` decimal(12,2) DEFAULT 0.00,
  `attendance` bigint(20) DEFAULT 0,
  `allowance` bigint(20) DEFAULT 0,
  `ot_weekday` decimal(6,2) DEFAULT 0.00,
  `ot_sunday` decimal(6,2) DEFAULT 0.00,
  `ot_holiday` decimal(6,2) DEFAULT 0.00,
  `ot_night` decimal(6,2) DEFAULT 0.00,
  `bonus` bigint(20) DEFAULT 0,
  `other` bigint(20) DEFAULT 0,
  `insurance` bigint(20) DEFAULT 0,
  `status` varchar(10) DEFAULT 'draft',
  `notice_date` date DEFAULT NULL,
  `paid_date` date DEFAULT NULL,
  `note` varchar(255) DEFAULT '',
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `k` varchar(40) NOT NULL,
  `v` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`k`, `v`) VALUES
('company', 'Công ty TNHH ABC'),
('company_en', 'Công ty TNHH ABC'),
('hol_net_at', '2026-12-17 15:37:43'),
('hol_net_try', '1797496663'),
('mail_body', 'Kính gửi: Anh / Chị {ten}\r\nCông ty xin chân thành cảm ơn sự nỗ lực của Anh / Chị.\r\nSau đây, xin gửi tới Anh / Chị phiếu lương tháng {thang}\r\nChi tiết xin tham khảo file đính kèm.\r\n\r\nLưu ý:\r\n\r\nAnh/chị kiểm tra thông tin trên phiếu. Trong trường hợp chưa đủ lương có thể do bản thân thiếu phép, thiếu chấm công, thiếu đăng ký tăng ca, ... , anh/chị chủ động kiểm tra dữ liệu tại màn hình tra cứu thông tin cá nhân để bổ sung.\r\nCác trường hợp thắc mắc khác, đề nghị anh/chị nhập chính xác và đầy đủ thông tin theo đường dẫn {link} trước {han}.\r\nTrân trọng,\r\n\r\nGhi chú: Vui lòng không trả lời lại email này\r\n(Note: Please do not reply this email)\r\n\r\n{cong_ty} lưu ý:\r\n\r\nNội dung của email này chỉ được gửi và chỉ nhằm mục đích sử dụng cho đúng người nhận. Nếu bạn không đúng là người nhận liên quan thì email này đã được gửi tới bạn do sai sót. Trong trường hợp này, xin vui lòng xóa email trên máy tính của bạn.\r\n\r\n{cong_ty_en} important notice:\r\n\r\nThe contents of this e-mail are confidential to the addressee and are intended solely for recipients use. If you are not the addressee, you have received this email in error. In this case, please delete the material from any computer.'),
('mail_deadline_day', '12'),
('mail_deadline_time', '12h'),
('mail_link', ''),
('mail_subject', 'Phiếu lương tháng {thang} - {ten}'),
('mail_via', 'web'),
('schema', '4'),
('slip_color', '#0d9488'),
('slip_footer', 'Phiếu lương được tạo tự động. Mọi thắc mắc vui lòng liên hệ phòng Nhân sự.'),
('slip_title', 'PHIẾU LƯƠNG'),
('web_provider', 'gmail');

-- --------------------------------------------------------

--
-- Table structure for table `slip_batches`
--

CREATE TABLE `slip_batches` (
  `id` int(11) NOT NULL,
  `month` char(7) DEFAULT NULL,
  `title` varchar(150) DEFAULT NULL,
  `headers` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `slip_batches`
--

INSERT INTO `slip_batches` (`id`, `month`, `title`, `headers`, `created_at`, `created_by`) VALUES
(1, '2026-11', 'Lương T11', '[\"MSNV\",\"Họ tên\",\"Email\",\"Phòng ban\",\"Lương cơ bản\",\"Lương giờ\",\"Chuyên cần\",\"Phụ cấp khác\",\"Làm thêm ngày thường (giờ)\",\"Chủ nhật (ngày)\",\"Ngày lễ (ngày)\",\"Làm đêm (giờ)\",\"Thưởng\",\"Công đoàn và Bảo hiểm\",\"Thực nhận\",\"Ghi chú\"]', '2026-12-17 14:46:45', 1);

-- --------------------------------------------------------

--
-- Table structure for table `slip_rows`
--

CREATE TABLE `slip_rows` (
  `id` int(11) NOT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `msnv` varchar(30) DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `data` mediumtext DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `error` varchar(255) DEFAULT '',
  `via` varchar(10) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `slip_rows`
--

INSERT INTO `slip_rows` (`id`, `batch_id`, `msnv`, `name`, `email`, `data`, `sent_at`, `error`, `via`) VALUES
(1, 1, 'NV001', 'Nguyễn Văn A', 'nguyenvana@congty.vn', '[\"NV001\",\"Nguyễn Văn A\",\"nguyenvana@congty.vn\",\"Sản xuất\",\"13000000\",\"67708.33\",\"2357000\",\"1960000\",\"0\",\"2\",\"1\",\"0\",\"900000\",\"1430000\",\"20578666\",\"\"]', NULL, '', ''),
(2, 1, 'NV002', 'Trần Thị B', '', '[\"NV002\",\"Trần Thị B\",\"\",\"Kho\",\"9000000\",\"46875\",\"1500000\",\"800000\",\"6\",\"0\",\"0\",\"4\",\"0\",\"990000\",\"10794063\",\"Không có email: chỉ xuất PDF\"]', NULL, '', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `pass` varchar(255) DEFAULT NULL,
  `role` varchar(10) DEFAULT NULL,
  `base` bigint(20) DEFAULT 0,
  `allowance` bigint(20) DEFAULT 0,
  `deduct` bigint(20) DEFAULT 0,
  `std` decimal(4,1) DEFAULT 0.0,
  `sat_off` tinyint(4) DEFAULT 0,
  `lunch` int(11) DEFAULT 60,
  `subsidy` bigint(20) DEFAULT 0,
  `ins_rate` decimal(4,1) DEFAULT 11.0,
  `saturdays` int(11) DEFAULT 2,
  `std_hours` decimal(5,1) DEFAULT 192.0,
  `msnv` varchar(30) DEFAULT '',
  `full_name` varchar(100) DEFAULT '',
  `email` varchar(150) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `pass`, `role`, `base`, `allowance`, `deduct`, `std`, `sat_off`, `lunch`, `subsidy`, `ins_rate`, `saturdays`, `std_hours`, `msnv`, `full_name`, `email`) VALUES
(1, 'admin', '$2y$12$EETyoXkxlEOo.oB8OWQINu4dpQfh/UxBbu27qeyjeLPD4PXdNN.4S', 'admin', 11000000, 1000000, 1000000, 0.0, 0, 60, 0, 11.0, 2, 192.0, '', '', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attempts`
--
ALTER TABLE `attempts`
  ADD KEY `k` (`k`);

--
-- Indexes for table `bonuses`
--
ALTER TABLE `bonuses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`month`);

--
-- Indexes for table `days`
--
ALTER TABLE `days`
  ADD PRIMARY KEY (`user_id`,`d`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`d`);

--
-- Indexes for table `holidays_net`
--
ALTER TABLE `holidays_net`
  ADD PRIMARY KEY (`d`);

--
-- Indexes for table `salary_history`
--
ALTER TABLE `salary_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `um` (`user_id`,`month`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `slip_batches`
--
ALTER TABLE `slip_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `slip_rows`
--
ALTER TABLE `slip_rows`
  ADD PRIMARY KEY (`id`),
  ADD KEY `batch_id` (`batch_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bonuses`
--
ALTER TABLE `bonuses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `salary_history`
--
ALTER TABLE `salary_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `slip_batches`
--
ALTER TABLE `slip_batches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `slip_rows`
--
ALTER TABLE `slip_rows`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
