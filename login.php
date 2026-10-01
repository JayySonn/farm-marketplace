<?php
session_start();
require_once 'Database.php';

// GỌI FILE CẤU HÌNH GOOGLE VÀO ĐÂY
require_once 'google_config.php';

// Nếu đã đăng nhập thì đẩy thẳng về trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$thong_bao = "";

// XỬ LÝ ĐĂNG NHẬP
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tai_khoan = trim($_POST['tai_khoan']);
    $mat_khau = $_POST['mat_khau'];

    if (empty($tai_khoan) or empty($mat_khau)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-warning border-0 rounded-4 text-center small'><i data-lucide='alert-circle' class='d-inline' style='width: 16px;'></i> Vui lòng nhập đầy đủ thông tin!</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        try {
            $query = "SELECT MaND, HoTen, MatKhau, VaiTro FROM NguoiDung WHERE Email = :email_tk OR SoDienThoai = :sdt_tk LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':email_tk' => $tai_khoan,
                ':sdt_tk' => $tai_khoan
            ]);
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // --- CẬP NHẬT BẢO MẬT: Kiểm tra mật khẩu đã mã hóa ---
                if (password_verify($mat_khau, $row['MatKhau'])) { 
                    
                    // --- CHẶN ADMIN ---
                    if ($row['VaiTro'] == 1) {
                        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='shield-alert' class='d-inline' style='width: 16px;'></i> Tài khoản Quản trị viên vui lòng đăng nhập qua Cổng Admin riêng!</div>";
                    } 
                    else {
                        $_SESSION['user_id'] = $row['MaND'];
                        $_SESSION['user_name'] = $row['HoTen'];
                        $_SESSION['user_role'] = $row['VaiTro'];
                        
                        header("Location: index.php");
                        exit();
                    }
                } else {
                    $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='alert-triangle' class='d-inline' style='width: 16px;'></i> Sai mật khẩu! Vui lòng thử lại.</div>";
                }
            } else {
                $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='user-x' class='d-inline' style='width: 16px;'></i> Tài khoản không tồn tại!</div>";
            }
        } catch (PDOException $e) {
            $thong_bao = "<div class='alert alert-danger'>Lỗi kết nối: " . $e->getMessage() . "</div>";
        }
    }
}

// Gọi header
include 'header.php'; 
?>

<!-- STYLE RIÊNG CHO FORM ĐĂNG NHẬP -->
<style>
    .login-container {
        min-height: 75vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .glass-login-panel {
        background: rgba(15, 35, 25, 0.65);
        backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 2rem;
        padding: 3rem;
        box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        width: 100%;
        max-width: 420px;
    }
    
    .glass-input {
        background: rgba(255, 255, 255, 0.1) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
        transition: all 0.3s;
        padding-left: 2.8rem !important; 
    }
    .glass-input:focus {
        background: rgba(255, 255, 255, 0.2) !important;
        border-color: #10b981 !important;
        box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important;
    }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.6); }

    .input-icon-wrapper { position: relative; }
    .input-icon {
        position: absolute; left: 15px; top: 50%;
        transform: translateY(-50%);
        color: rgba(255, 255, 255, 0.6); pointer-events: none;
    }
</style>

<div class="container login-container animate-fade-up">
    <div class="glass-login-panel">
        <div class="text-center mb-4">
            <img src="logo.png" alt="Nông Sản Việt" class="custom-brand-logo animated-logo-wrapper mb-3" style="height: 75px;">
            <h3 class="fw-bold text-white mb-1" style="text-shadow: 0 2px 10px rgba(0,0,0,0.5);">Đăng Nhập</h3>
            <p class="text-light small">Chào mừng bạn trở lại Nông Sản Việt</p>
        </div>

        <?= $thong_bao ?>

        <form action="login.php" method="POST">
            <div class="mb-4 input-icon-wrapper">
                <i data-lucide="mail" class="input-icon" style="width: 18px;"></i>
                <input type="text" name="tai_khoan" class="form-control glass-input py-3 rounded-pill" placeholder="Số điện thoại hoặc Email..." required>
            </div>
            
            <div class="mb-4 input-icon-wrapper">
                <i data-lucide="lock" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="mat_khau" class="form-control glass-input py-3 rounded-pill" placeholder="Mật khẩu..." required>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-4 px-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="rememberMe">
                    <label class="form-check-label text-light small" for="rememberMe">Nhớ mật khẩu</label>
                </div>
                <a href="quen_mat_khau.php" class="text-success text-decoration-none small fw-medium">Quên mật khẩu?</a>
            </div>

            <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg mb-3" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                Đăng Nhập
            </button>
        </form>

        <!-- KHU VỰC ĐĂNG NHẬP GOOGLE MỚI THÊM -->
        <div class="text-center my-3 position-relative">
            <hr class="border-light border-opacity-25">
            <span class="bg-transparent text-light opacity-75 small px-3 position-absolute top-50 start-50 translate-middle" style="background: rgba(15, 35, 25, 0.65) !important;">Hoặc đăng nhập nhanh bằng</span>
        </div>

        <!-- 1 NÚT DUY NHẤT -->
        <a href="<?= isset($google_login_url) ? $google_login_url : '#' ?>" class="btn w-100 rounded-pill py-2 fw-bold d-flex align-items-center justify-content-center gap-2 mb-4" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; transition: all 0.3s;">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="18px" height="18px">
                <path fill="#FFC107" d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z"/>
                <path fill="#FF3D00" d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z"/>
                <path fill="#4CAF50" d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z"/>
                <path fill="#1976D2" d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z"/>
            </svg>
            Đăng nhập bằng Google
        </a>
        <!-- KẾT THÚC KHU VỰC ĐĂNG NHẬP GOOGLE -->

        <div class="text-center">
            <span class="text-light small">Chưa có tài khoản?</span> 
            <a href="dang_ky.php" class="text-white fw-bold text-decoration-none border-bottom border-white pb-1 ms-1">Đăng ký ngay</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>