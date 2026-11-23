<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// Nhúng file cấu hình Database
require_once DB_PATH;

$database = new Database();
$db = $database->getConnection();

// 1. Thông tin tài khoản mẫu cần tạo (Khớp với thông tin trong test_login.php)
$hoten = "Nguyễn Văn Chủ Vườn";
$sdt = "0901234567"; 
$matkhau_goc = "matkhaubian123"; 

// 2. BĂM MẬT KHẨU (Bước bắt buộc trước khi lưu vào CSDL)
// PASSWORD_BCRYPT là thuật toán băm an toàn mặc định của PHP
$matkhau_bam = password_hash($matkhau_goc, PASSWORD_BCRYPT);

try {
    // 3. Viết câu truy vấn thêm người dùng (Dùng Parameterized Query)
    $query = "INSERT INTO NguoiDung (HoTen, SoDienThoai, MatKhau, VaiTro, TrangThai) 
              VALUES (:hoten, :sdt, :matkhau, 2, 1)";
              // VaiTro = 2 (Nông dân), TrangThai = 1 (Hoạt động)
              
    $stmt = $db->prepare($query);

    // 4. Gắn dữ liệu
    $stmt->bindParam(':hoten', $hoten);
    $stmt->bindParam(':sdt', $sdt);
    $stmt->bindParam(':matkhau', $matkhau_bam);

    // 5. Thực thi
    if($stmt->execute()) {
        echo "<h3>Đã tạo tài khoản thành công!</h3>";
        echo "<p>Mật khẩu sau khi băm lưu trong CSDL có dạng: <br><b>" . $matkhau_bam . "</b></p>";
        echo "<p>Bây giờ bạn hãy chạy file <b>test_login.php</b> để thử đăng nhập nhé!</p>";
    }

} catch (PDOException $e) {
    // Bắt lỗi nếu số điện thoại bị trùng (do ràng buộc UNIQUE)
    if ($e->getCode() == 23000) {
        echo "Lỗi: Số điện thoại này đã được đăng ký trong hệ thống!";
    } else {
        echo "Lỗi hệ thống: " . $e->getMessage();
    }
}
?>