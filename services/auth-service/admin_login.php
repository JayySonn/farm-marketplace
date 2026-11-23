<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Nếu đã đăng nhập Admin rồi thì vào thẳng Dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 1) {
    header("Location: admin_dashboard.php");
    exit();
}

$thong_bao = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $mat_khau = $_POST['mat_khau'];

    if (empty($email) || empty($mat_khau)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-warning border-0 rounded-4 text-center small'><i data-lucide='alert-circle' class='d-inline' style='width: 16px;'></i> Vui lòng nhập thông tin!</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // SỬA: Đổi NguoiDung thành nguoidung
            $query = "SELECT MaND, HoTen, MatKhau, VaiTro FROM nguoidung WHERE Email = :email AND VaiTro = 1 LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // --- CẬP NHẬT BẢO MẬT TẠI ĐÂY ---
                // Sử dụng password_verify để kiểm tra mật khẩu đã mã hóa Bcrypt
                if (password_verify($mat_khau, $row['MatKhau'])) { 
                    $_SESSION['user_id'] = $row['MaND'];
                    $_SESSION['user_name'] = $row['HoTen'];
                    $_SESSION['user_role'] = $row['VaiTro'];
                    
                    header("Location: admin_dashboard.php"); // Chuyển hướng tới trang quản lý của Admin
                    exit();
                } else {
                    $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='alert-triangle' class='d-inline' style='width: 16px;'></i> Sai mật khẩu Admin!</div>";
                }
            } else {
                $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='shield-alert' class='d-inline' style='width: 16px;'></i> Tài khoản không có quyền Quản trị!</div>";
            }
        } catch (PDOException $e) {
            $thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cổng Quản Trị - Nông Sản Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            /* Nền màu tối mạnh mẽ dành riêng cho Admin */
            background: linear-gradient(rgba(10, 15, 20, 0.85), rgba(5, 10, 15, 0.95)), 
                        url('https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=1974&auto=format&fit=crop') center/cover fixed;
            color: #ffffff; 
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .admin-glass-panel {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 2rem;
            padding: 3rem;
            box-shadow: 0 25px 50px rgba(0,0,0,0.8);
            width: 100%;
            max-width: 420px;
        }
        .glass-input {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            padding-left: 2.8rem !important; 
        }
        .glass-input:focus {
            background: rgba(0, 0, 0, 0.5) !important;
            border-color: #ef4444 !important; /* Viền đỏ khi focus */
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.3) !important;
        }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.5); }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center">
        <div class="admin-glass-panel">
            <div class="text-center mb-4">
                <div class="bg-danger bg-opacity-25 rounded-circle d-inline-flex p-3 mb-3 border border-danger border-opacity-50" style="box-shadow: 0 0 20px rgba(239, 68, 68, 0.4);">
                    <i data-lucide="shield" class="text-danger" style="width: 36px; height: 36px;"></i>
                </div>
                <h3 class="fw-bold text-white mb-1">Cổng Quản Trị</h3>
                <p class="text-secondary small">Hệ thống Nông Sản Việt</p>
            </div>

            <?= $thong_bao ?>

            <form action="admin_login.php" method="POST">
                <div class="mb-4 position-relative">
                    <i data-lucide="mail" class="input-icon" style="width: 18px;"></i>
                    <input type="email" name="email" class="form-control glass-input py-3 rounded-pill" placeholder="Email quản trị..." required>
                </div>
                
                <div class="mb-5 position-relative">
                    <i data-lucide="lock" class="input-icon" style="width: 18px;"></i>
                    <input type="password" name="mat_khau" class="form-control glass-input py-3 rounded-pill" placeholder="Mật khẩu..." required>
                </div>
                
                <button type="submit" class="btn btn-danger w-100 py-3 rounded-pill fw-bold fs-5 shadow" style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); border: none;">
                    Đăng Nhập Hệ Thống
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="index.php" class="text-secondary small text-decoration-none"><i data-lucide="arrow-left" style="width: 14px;" class="mb-1"></i> Quay về trang chủ</a>
            </div>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>