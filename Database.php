<?php
class Database {
    // Thông tin cấu hình CSDL
    private $host = "localhost";
    private $db_name = "web_nongsan";
    private $username = "root"; // Tài khoản mặc định của XAMPP
    private $password = ""; // XAMPP mặc định không có pass root
    public $conn;

    // Phương thức kết nối CSDL
    public function getConnection() {
        $this->conn = null;

        try {
            // Tạo chuỗi DSN kết nối
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            // Khởi tạo đối tượng PDO
            $this->conn = new PDO($dsn, $this->username, $this->password);
            
            // Cấu hình các thuộc tính bảo mật và xử lý lỗi
            // 1. Chuyển chế độ báo lỗi sang Exception để dễ dàng bắt lỗi (try-catch)
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // 2. Tắt chế độ mô phỏng Prepare Statement (RẤT QUAN TRỌNG ĐỂ CHỐNG SQL INJECTION)
            // Bắt buộc MySQL Server phải tự thực hiện prepare statement chứ không để PHP làm giả
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // 3. Trả về dữ liệu mặc định dưới dạng Mảng kết hợp (Associative Array)
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch(PDOException $exception) {
            // Hiển thị lỗi nếu không kết nối được
            echo "Lỗi kết nối CSDL: " . $exception->getMessage();
            // Trong môi trường thực tế (production), bạn nên ghi log (ghi vào file)
            // thay vì in trực tiếp lỗi ra màn hình để tránh lộ thông tin server.
        }

        return $this->conn;
    }
}
?>