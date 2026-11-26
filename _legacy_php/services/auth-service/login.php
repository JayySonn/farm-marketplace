<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// GỌI FILE CẤU HÌNH GOOGLE VÀO ĐÂY
require_once GOOGLE_CONFIG_PATH;

// Nếu đã đăng nhập thì đẩy thẳng về trang chủ
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$thong_bao = "";
$is_locked = false;

// KIỂM TRA TRẠNG THÁI KHÓA TÀI KHOẢN TRƯỚC KHI XỬ LÝ (5 lần sai -> Khóa 5 phút = 300 giây)
if (isset($_SESSION['login_lockout_time'])) {
    if (time() < $_SESSION['login_lockout_time']) {
        $remaining = $_SESSION['login_lockout_time'] - time();
        $min = floor($remaining / 60);
        $sec = $remaining % 60;
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='lock' class='d-inline' style='width: 16px;'></i> Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau <b>{$min}p {$sec}s</b>.</div>";
        $is_locked = true;
    } else {
        // Hết thời gian phạt -> Mở khóa và reset lại bộ đếm
        unset($_SESSION['login_attempts']);
        unset($_SESSION['login_lockout_time']);
        $is_locked = false;
    }
}

// XỬ LÝ ĐĂNG NHẬP (Chỉ chạy khi không bị khóa)
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$is_locked) {
    $tai_khoan = trim($_POST['tai_khoan']);
    $mat_khau = $_POST['mat_khau'];

    if (empty($tai_khoan) or empty($mat_khau)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-warning border-0 rounded-4 text-center small'><i data-lucide='alert-circle' class='d-inline' style='width: 16px;'></i> Vui lòng nhập đầy đủ thông tin!</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // SỬA TÊN BẢNG VỀ CHỮ THƯỜNG "nguoidung"
            $query = "SELECT MaND, HoTen, MatKhau, VaiTro FROM nguoidung WHERE Email = :email_tk OR SoDienThoai = :sdt_tk LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':email_tk' => $tai_khoan,
                ':sdt_tk' => $tai_khoan
            ]);
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($mat_khau, $row['MatKhau'])) { 
                    // NHẬP ĐÚNG MẬT KHẨU: Xóa lịch sử nhập sai
                    unset($_SESSION['login_attempts']);
                    unset($_SESSION['login_lockout_time']);
                    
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
                    // NHẬP SAI MẬT KHẨU: Tăng bộ đếm
                    if (!isset($_SESSION['login_attempts'])) {
                        $_SESSION['login_attempts'] = 0;
                    }
                    $_SESSION['login_attempts']++;

                    if ($_SESSION['login_attempts'] >= 5) {
                        // Đạt mốc 5 lần -> Bắt đầu khóa 300 giây (5 phút)
                        $_SESSION['login_lockout_time'] = time() + 300;
                        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='lock' class='d-inline' style='width: 16px;'></i> Sai 5 lần liên tiếp! Tạm khóa chức năng đăng nhập 5 phút.</div>";
                        $is_locked = true;
                    } else {
                        // Chưa đến 5 lần -> Cảnh báo số lần còn lại
                        $attempts_left = 5 - $_SESSION['login_attempts'];
                        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'><i data-lucide='alert-triangle' class='d-inline' style='width: 16px;'></i> Sai mật khẩu! Bạn còn <b>{$attempts_left}</b> lần thử.</div>";
                    }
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
include LAYOUTS_PATH . '/header.php'; 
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

    /* Không gian cho con mắt */
    .glass-input-pw { padding-right: 2.5rem !important; }

    .input-icon-wrapper { position: relative; }
    .input-icon {
        position: absolute; left: 15px; top: 50%;
        transform: translateY(-50%);
        color: rgba(255, 255, 255, 0.6); pointer-events: none;
    }

    /* Nút con mắt mật khẩu */
    .toggle-password { 
        position: absolute; right: 15px; top: 50%; 
        transform: translateY(-50%); 
        color: rgba(255, 255, 255, 0.6); 
        cursor: pointer; z-index: 10; 
        display: flex; align-items: center; justify-content: center; 
        transition: color 0.3s; 
    }
    .toggle-password:hover { color: #10b981; }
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
                <input type="text" name="tai_khoan" class="form-control glass-input py-3 rounded-pill" placeholder="Số điện thoại hoặc Email..." required <?= $is_locked ? 'disabled' : '' ?>>
            </div>
            
            <!-- Ô NHẬP MẬT KHẨU CÓ ICON CON MẮT -->
            <div class="mb-4 input-icon-wrapper">
                <i data-lucide="lock" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="mat_khau" id="mat_khau_login" class="form-control glass-input glass-input-pw py-3 rounded-pill" placeholder="Mật khẩu..." required <?= $is_locked ? 'disabled' : '' ?>>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (!$is_locked): ?>
                <div class="toggle-password" onclick="togglePass('mat_khau_login', 'eye-login', 'eye-off-login')">
                    <i data-lucide="eye" id="eye-login" style="width: 18px;"></i>
                    <i data-lucide="eye-off" id="eye-off-login" style="width: 18px; display: none;"></i>
                </div>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-4 px-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="rememberMe" <?= $is_locked ? 'disabled' : '' ?>>
                    <label class="form-check-label text-light small" for="rememberMe">Nhớ mật khẩu</label>
                </div>
                <a href="quen_mat_khau.php" class="text-success text-decoration-none small fw-medium">Quên mật khẩu?</a>
            </div>

            <!-- Nếu bị khóa, làm mờ nút đăng nhập -->
            <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg mb-3" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; opacity: <?= $is_locked ? '0.5' : '1' ?>;" <?= $is_locked ? 'disabled' : '' ?>>
                Đăng Nhập
            </button>
        </form>

        <!-- KHU VỰC ĐĂNG NHẬP GOOGLE -->
        <div class="text-center my-3 position-relative">
            <hr class="border-light border-opacity-25">
            <span class="bg-transparent text-light opacity-75 small px-3 position-absolute top-50 start-50 translate-middle" style="background: rgba(15, 35, 25, 0.65) !important;">Hoặc đăng nhập nhanh bằng</span>
        </div>

        <a href="<?= isset($google_login_url) && !$is_locked ? $google_login_url : '#' ?>" class="btn w-100 rounded-pill py-2 fw-bold d-flex align-items-center justify-content-center gap-2 mb-4" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; transition: all 0.3s; opacity: <?= $is_locked ? '0.5' : '1' ?>;" <?= $is_locked ? 'style="pointer-events: none;"' : '' ?>>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="18px" height="18px">
                <path fill="#FFC107" d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z"/>
                <path fill="#FF3D00" d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z"/>
                <path fill="#4CAF50" d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z"/>
                <path fill="#1976D2" d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z"/>
            </svg>
            Đăng nhập bằng Google
        </a>

        <div class="text-center">
            <span class="text-light small">Chưa có tài khoản?</span> 
            <a href="dang_ky.php" class="text-white fw-bold text-decoration-none border-bottom border-white pb-1 ms-1" <?= $is_locked ? 'style="pointer-events: none; opacity: 0.5;"' : '' ?>>Đăng ký ngay</a>
        </div>
    </div>
</div>

<script>
    // Hàm xử lý Bật/Tắt con mắt mật khẩu (Dùng chung)
    function togglePass(inputId, eyeId, eyeOffId) {
        const input = document.getElementById(inputId);
        const eye = document.getElementById(eyeId);
        const eyeOff = document.getElementById(eyeOffId);
        
        if (input.type === "password") {
            input.type = "text";
            eye.style.display = 'none';
            eyeOff.style.display = 'inline-block';
        } else {
            input.type = "password";
            eye.style.display = 'inline-block';
            eyeOff.style.display = 'none';
        }
    }
</script>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>