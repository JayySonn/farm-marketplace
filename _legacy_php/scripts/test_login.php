<?php
require_once __DIR__ . '/../libs/common-lib/bootstrap.php';
// Nhúng file cấu hình Database
require_once DB_PATH;

// 1. Khởi tạo kết nối
$database = new Database();
$db = $database->getConnection();

// Giả sử lấy dữ liệu từ form người dùng gửi lên
$input_sdt = "0901234567"; // Dữ liệu người dùng nhập
$input_password = "matkhaubian123";

try {
    // 2. Viết câu truy vấn có THAM SỐ (dấu :sdt thay cho giá trị thật)
    // KHÔNG BAO GIỜ nối chuỗi trực tiếp kiểu: WHERE SoDienThoai = '$input_sdt'
    $query = "SELECT MaND, HoTen, MatKhau FROM NguoiDung WHERE SoDienThoai = :sdt LIMIT 1";

    // 3. Chuẩn bị truy vấn (Prepare)
    $stmt = $db->prepare($query);

    // 4. Gắn giá trị thật vào tham số (Bind Param)
    // Hàm này sẽ tự động vô hiệu hóa các ký tự đặc biệt, biến mã độc thành chuỗi chữ thông thường
    $stmt->bindParam(':sdt', $input_sdt, PDO::PARAM_STR);

    // 5. Thực thi câu lệnh
    $stmt->execute();

    // Lấy kết quả
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch();
        
        // KIỂM TRA MẬT KHẨU
        // Giả sử trong database, mật khẩu đã được băm bằng hàm password_hash() của PHP
        // Không dùng phép == để so sánh mật khẩu, phải dùng password_verify()
        if (password_verify($input_password, $row['MatKhau'])) {
            echo "Đăng nhập thành công! Chào " . $row['HoTen'];
        } else {
            echo "Sai mật khẩu!";
        }
    } else {
        echo "Tài khoản không tồn tại!";
    }

} catch (PDOException $e) {
    echo "Lỗi hệ thống: " . $e->getMessage();
}
?>