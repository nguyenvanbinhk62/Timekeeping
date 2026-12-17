# Timekeeping-v3.3

## Nâng cấp từ bản cũ
1. Sao lưu database `chamcong` (phpMyAdmin > Export).
2. **Giữ lại file `app/config.php` cũ** nếu bạn đã đổi tài khoản MySQL.
3. Chép đè thư mục `chamcong` mới vào `C:\xampp\htdocs\` (dán lại config.php cũ nếu cần).
4. Bật Apache + MySQL, mở http://localhost/chamcong. Bảng mới được tự tạo, dữ liệu cũ giữ nguyên.

Lưu ý tên khoản: "Phụ cấp" cũ nay là **Chuyên cần**, "Trợ cấp" cũ nay là **Phụ cấp khác**.

## Có gì mới
- **Chế độ lương cố định** (mặc định): lương = lương cơ bản + chuyên cần + phụ cấp + thưởng + làm thêm − công đoàn/BH.
  Bấm một ngày trên lịch → "Có muốn check ngày này đi làm không?". Ngày đã check bấm lại để sửa/bỏ check, nhập giờ làm thêm, giờ làm đêm.
  Chủ nhật / ngày lễ đã check được tính cả ngày (8 giờ) × 200% / 300%. Tỉ lệ đổi được ở Quản trị.
  Muốn quay về tính theo check-in/check-out: Quản trị > Chế độ tính lương > bật công tắc.
- **Lịch âm + ngày lễ Việt Nam** trên lịch chấm công (Chủ nhật tô đỏ, có 24/11 Ngày Văn hóa VN và 27/7 từ 2027).
  Lịch nghỉ Tết / nghỉ bù của công ty khác mặc định thì thêm ở Quản trị > Ngày lễ.
- **Lịch sử lương**: Lương tháng > "Lưu vào lịch sử lương", khi có thông báo (mùng 2–3) thì bấm Sửa để chỉnh số chính thức,
  mùng 10 bấm ✓ "Đã nhận". Mỗi tháng tải được phiếu PDF.
- **Phiếu lương hàng loạt** (admin): tải file mẫu, điền (thêm/bớt cột tuỳ ý, bắt buộc cột MSNV), import .xlsx/.csv,
  tải PDF từng người (mỗi người 1 file PDF) hoặc 1 PDF gộp, gửi email nếu có cột Email (phiếu đính kèm dạng PDF).
  - **Cách gửi mail** (trang Phiếu lương > Cách gửi mail) — dùng tài khoản mail đang đăng nhập trên máy, cần đăng nhập trước:
    - **Outlook**: bấm gửi → tải file thư nháp `.eml` đã có người nhận, nội dung, PDF đính kèm. Mở file là ra cửa sổ soạn thư → bấm Send.
      Mẹo: trên Chrome/Edge bấm vào file vừa tải > "Luôn mở loại file này" để thư tự bật lên. File `.eml` phải được đặt mở bằng Outlook
      (chuột phải file .eml > Open with > Outlook > Always).
    - **Email trên trình duyệt** (Gmail / Outlook web / ứng dụng mặc định): mở thư soạn sẵn, PDF tự tải về → kéo vào thư rồi Gửi.
    - **SMTP (nâng cao)**: gửi tự động hàng loạt. Gmail: smtp.gmail.com, 587, STARTTLS, mật khẩu = **App password**.
- **Ngày lễ tự cập nhật từ Internet** (lịch công khai "Ngày lễ ở Việt Nam" của Google, 30 ngày/lần, hoặc Quản trị > Ngày lễ > Cập nhật từ Internet):
  có cả lịch nghỉ Tết, nghỉ bù, ngày đi làm bù theo thông báo hằng năm. Năm chưa có dữ liệu thì tự tính theo Bộ luật Lao động.
  Chỉ cần thêm tay ngày nghỉ riêng của công ty.
- **Ẩn Thực nhận**: số Thực nhận (Chấm công / Lương tháng / Lịch sử lương) mặc định hiện `•••••• ₫`, các khoản khác vẫn hiện. Bấm con mắt cạnh Thực nhận và nhập
  mật khẩu tài khoản đang đăng nhập; tự ẩn lại sau 10 phút hoặc bấm con mắt lần nữa. Sai mật khẩu 5 lần khoá 15 phút.
- **Nội dung email phiếu lương**: mẫu "Kính gửi: Anh / Chị …" có sẵn. Tháng ({thang}), hạn thắc mắc ({han} = giờ + ngày X tháng sau),
  tên công ty Việt/Anh ({cong_ty}, {cong_ty_en}) và link "TẠI ĐÂY" ({link}) nhập ở mục Mẫu phiếu lương & nội dung email.
  Tháng của từng đợt sửa được ngay trên đợt import ("Đổi tháng").
- **Ngày dự kiến đi làm**: bấm một ngày trên lịch > "Dự kiến đi làm" → ô tô tím viền nét đứt. Chưa tính lương cho tới khi bấm "Có, đi làm".
  - Đọc file .xlsx cần extension zip: mở `C:\xampp\php\php.ini`, bỏ dấu `;` trước `extension=zip`, khởi động lại Apache. Không thì lưu CSV UTF-8.
  - Thư mục `app/lib/tfpdf/font/unifont` cần cho phép ghi (để tạo cache font lần đầu).

## Xem dữ liệu khi ở nhà / lưu trên cloud
Không bắt buộc dùng MySQL local. Có 3 cách, từ dễ đến chắc chắn:

1. **CSDL cloud, ứng dụng vẫn chạy ở máy công ty** — Quản trị > Truy cập & lưu trữ: nhập MySQL cloud
   (TiDB Cloud Serverless / Aiven có gói miễn phí), Kiểm tra → Sao chép dữ liệu → Chuyển sang dùng cloud.
   Dữ liệu an toàn trên cloud, nhưng ở nhà vẫn cần một bản Sổ Công chạy ở máy nhà (cài XAMPP, chép thư mục,
   rồi trỏ cùng CSDL cloud đó bằng cách chép file `app/storage.php`).
2. **Đưa cả ứng dụng lên hosting PHP có MySQL** (khuyên dùng) — Quản trị > Tải bản sao lưu (.sql) → nhập vào phpMyAdmin của hosting,
   chép thư mục lên hosting, sửa `app/config.php` theo thông tin MySQL của hosting và đặt `'remote' => true`.
   Bắt buộc có HTTPS (hosting thường cấp miễn phí). Mở được ở mọi nơi.
3. **Cloudflare Tunnel** từ máy công ty: bật "Cho phép truy cập từ Internet". Máy công ty phải bật thì mới truy cập được.

Muốn quay về local: Quản trị > Chuyển sang dùng local, hoặc xoá file `app/storage.php`.
Mật khẩu CSDL cloud nằm trong `app/storage.php`, mật khẩu SMTP được mã hoá bằng khoá trong `app/secret.php`
(thư mục `app/` đã bị chặn truy cập qua web). Khi chuyển máy/hosting cần nhập lại mật khẩu SMTP.

## Bảo mật
Tạo tài khoản MySQL riêng thay cho root:

    CREATE USER 'chamcong'@'localhost' IDENTIFIED BY 'DoiMatKhauNay!';
    GRANT ALL PRIVILEGES ON chamcong.* TO 'chamcong'@'localhost';

Chia sẻ LAN dùng HTTP (không mã hoá): chỉ bật trên mạng tin cậy. Truy cập qua Internet luôn yêu cầu HTTPS.
