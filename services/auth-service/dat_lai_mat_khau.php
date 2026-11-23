<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once DB_PATH;

$thong_bao = "";
$hien_form = false;
$email = isset($_GET['email']) ? $_GET['email'] : '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

$database = new Database();
$db = $database->getConnection();

// KIỂM TRA LINK CÓ HỢP LỆ KHÔNG
if (empty($email) || empty($token)) {
    $thong_bao = "<div class='alert alert-danger text-center'>Đường link không hợp lệ hoặc bị thiếu thông tin!</div>";
} else {
    // Kiểm tra trong DB xem có token này không và còn hạn không
    $stmt = $db->prepare("SELECT MaND FROM NguoiDung WHERE Email = ? AND TokenKhoiPhuc = ? AND HanToken > NOW()");
    $stmt->execute([$email, $token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $thong_bao = "<div class='alert alert-danger text-center'>Đường link này đã hết hạn hoặc không tồn tại. Vui lòng yêu cầu cấp lại link mới!</div>";
    } else {
        $hien_form = true; // Hợp lệ thì cho hiện form đổi pass
    }
}

// XỬ LÝ KHI NGƯỜI DÙNG BẤM LƯU MẬT KHẨU MỚI
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mat_khau_moi'])) {
    $mk_moi = $_POST['mat_khau_moi'];
    $mk_xac_nhan = $_POST['mat_khau_xac_nhan'];

    if (strlen($mk_moi) < 6) {
        $thong_bao = "<div class='alert alert-warning text-center small'>Mật khẩu phải có ít nhất 6 ký tự.</div>";
    } elseif ($mk_moi !== $mk_xac_nhan) {
        $thong_bao = "<div class='alert alert-warning text-center small'>Mật khẩu xác nhận không khớp!</div>";
    } else {
        // Mã hóa mật khẩu mới
        $mk_hash = password_hash($mk_moi, PASSWORD_DEFAULT);
        
        // Cập nhật mật khẩu và XÓA TOKEN để link không dùng lại được nữa
        $update_stmt = $db->prepare("UPDATE NguoiDung SET MatKhau = ?, TokenKhoiPhuc = NULL, HanToken = NULL WHERE Email = ?");
        $update_stmt->execute([$mk_hash, $email]);
        
        $hien_form = false;
        $thong_bao = "<div class='alert alert-success text-center border-0 p-4'>
                        <div class='mb-3'><i data-lucide='check-circle-2' class='text-success' style='width: 48px; height: 48px;'></i></div>
                        <h5 class='fw-bold text-success'>Đổi Mật Khẩu Thành Công!</h5>
                        <p class='small text-dark mt-2 mb-4'>Tài khoản của bạn đã được bảo mật. Bạn có thể đăng nhập bằng mật khẩu mới ngay bây giờ.</p>
                        <a href='login.php' class='btn btn-success rounded-pill px-5'>Đến trang Đăng Nhập</a>
                      </div>";
    }
}

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .reset-container { min-height: 75vh; display: flex; align-items: center; justify-content: center; }
    .glass-panel { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(25px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 2rem; padding: 3rem; width: 100%; max-width: 450px; }
    .glass-input { background: rgba(255, 255, 255, 0.1) !important; border: 1px solid rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; padding-left: 2.8rem !important; }
    .glass-input:focus { border-color: #10b981 !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.6); }
    .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.6); }
</style>

<div class="container reset-container animate-fade-up">
    <div class="glass-panel">
        
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($hien_form): ?>
            <div class="text-center mb-4">
                <div class="bg-success rounded-circle d-inline-flex p-3 mb-3 shadow"><i data-lucide="key" class="text-white"></i></div>
                <h3 class="fw-bold text-white mb-2">Tạo Mật Khẩu Mới</h3>
                <p class="text-light small">Cho tài khoản: <b><?= htmlspecialchars($email) ?></b></p>
            </div>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

        <?= $thong_bao ?>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($hien_form): ?>
        <form action="" method="POST">
            <div class="mb-3 position-relative">
                <i data-lucide="lock" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="mat_khau_moi" class="form-control glass-input py-3 rounded-pill" placeholder="Nhập mật khẩu mới..." required>
            </div>
            
            <div class="mb-4 position-relative">
                <i data-lucide="shield-check" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="mat_khau_xac_nhan" class="form-control glass-input py-3 rounded-pill" placeholder="Nhập lại mật khẩu mới..." required>
            </div>
            
            <button type="submit" class="btn btn-warning w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg mb-3">
                Xác Nhận Đổi Mật Khẩu
            </button>
        </form>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>