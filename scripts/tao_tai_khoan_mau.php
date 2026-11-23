<?php
require_once __DIR__ . '/../libs/common-lib/bootstrap.php';
require_once DB_PATH;

$database = new Database();
$db = $database->getConnection();

// Đặt chung một mật khẩu cho dễ test
$mat_khau_chung = "123456";
$mat_khau_bam = password_hash($mat_khau_chung, PASSWORD_BCRYPT);

// Danh sách 3 tài khoản đại diện cho 3 quyền
$danh_sach_users = [
    ['Admin Hệ Thống', '0111111111', 1], // VaiTro = 1
    ['Trần Văn Nhà Vườn', '0222222222', 2], // VaiTro = 2
    ['Khách Hàng VIP', '0333333333', 3]  // VaiTro = 3
];

try {
    // Chạy vòng lặp để Insert 3 tài khoản vào DB
    // Dùng INSERT IGNORE để nếu lỡ chạy 2 lần cũng không bị lỗi trùng số điện thoại
    $query = "INSERT IGNORE INTO NguoiDung (HoTen, SoDienThoai, MatKhau, VaiTro, TrangThai) 
              VALUES (?, ?, ?, ?, 1)";
    $stmt = $db->prepare($query);

    foreach ($danh_sach_users as $user) {
        $stmt->execute([$user[0], $user[1], $mat_khau_bam, $user[2]]);
    }
    
    echo "<h3 style='color:green;'>Tạo 3 tài khoản phân quyền thành công!</h3>";
    echo "<b>Mật khẩu chung cho cả 3 là:</b> 123456 <br><br>";
    echo "1. Tài khoản Admin: 0111111111 <br>";
    echo "2. Tài khoản Chủ vườn: 0222222222 <br>";
    echo "3. Tài khoản Khách hàng: 0333333333 <br><br>";
    echo "<a href='login.php'>Bấm vào đây để tới trang Đăng nhập</a>";

} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage();
}
?>