<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$thong_bao = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ho_ten = trim($_POST['ho_ten']);
    // Đã tách riêng 2 biến email và sdt
    $email = trim($_POST['email_dk']); 
    $sdt = trim($_POST['sdt_dk']); 
    $mat_khau = $_POST['mat_khau'];
    $xac_nhan_mk = $_POST['xac_nhan_mk'];
    $vai_tro = $_POST['vai_tro']; 

    if (empty($ho_ten) or empty($email) or empty($sdt) or empty($mat_khau) or empty($vai_tro)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-warning border-0 rounded-4 text-center small'>Vui lòng nhập đầy đủ thông tin cơ bản!</div>";
    } elseif ($mat_khau !== $xac_nhan_mk) {
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'>Mật khẩu xác nhận không khớp!</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        // Các biến mở rộng cho Chủ Vườn
        $ten_vuon = null; $dia_chi = null; $cccd = null; $anh_mat = null;

        if ($vai_tro == 2) { // NẾU LÀ CHỦ VƯỜN
            $ten_vuon = trim($_POST['ten_vuon']);
            $dia_chi = trim($_POST['dia_chi']);
            $cccd = trim($_POST['cccd']);
            // SĐT và Email đã được lấy ở phần chung nên không cần lấy lại ở đây nữa

            // Xử lý upload ảnh mặt / CCCD
            if (isset($_FILES['anh_mat']) && $_FILES['anh_mat']['error'] == 0) {
                $upload_dir = UPLOADS_PATH . '/users/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $file_ext = strtolower(pathinfo($_FILES['anh_mat']['name'], PATHINFO_EXTENSION));
                if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $file_name = 'cv_' . time() . '.' . $file_ext;
                    $target_file = $upload_dir . $file_name;
                    if (move_uploaded_file($_FILES['anh_mat']['tmp_name'], $target_file)) {
                        $anh_mat = $target_file;
                    }
                } else {
                    $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'>Ảnh mặt chỉ chấp nhận đuôi JPG, PNG, WEBP.</div>";
                }
            }
        }

        if (empty($thong_bao)) {
            try {
                // Sửa tên bảng thành "nguoidung" chữ thường
                $check_stmt = $db->prepare("SELECT MaND FROM nguoidung WHERE Email = ? OR SoDienThoai = ? LIMIT 1");
                $check_stmt->execute([$email, $sdt]);
                
                if ($check_stmt->rowCount() > 0) {
                    $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4 text-center small'>Số điện thoại hoặc Email này đã được đăng ký trên hệ thống!</div>";
                } else {
                    // Mã hóa mật khẩu
                    $mat_khau_hashed = password_hash($mat_khau, PASSWORD_DEFAULT);

                    // Insert dữ liệu - Sửa tên bảng thành "nguoidung"
                    $insert_query = "INSERT INTO nguoidung (HoTen, Email, SoDienThoai, MatKhau, VaiTro, DiaChi, TenVuon, CCCD, AnhMat) 
                                     VALUES (:hoten, :email, :sdt, :mk, :vaitro, :diachi, :tenvuon, :cccd, :anhmat)";
                    $insert_stmt = $db->prepare($insert_query);
                    $insert_stmt->execute([
                        ':hoten' => $ho_ten, ':email' => $email, ':sdt' => $sdt,
                        ':mk' => $mat_khau_hashed, ':vaitro' => $vai_tro,
                        ':diachi' => $dia_chi, ':tenvuon' => $ten_vuon,
                        ':cccd' => $cccd, ':anhmat' => $anh_mat
                    ]);
                    
                    if ($vai_tro == 2) {
                        $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4 text-center small'>Đăng ký Nhà Vườn thành công! Đang chờ Admin duyệt...</div>";
                    } else {
                        $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4 text-center small'>Đăng ký thành công! Đang chuyển hướng...</div>";
                    }
                    echo "<script>setTimeout(function(){ window.location.href = 'login.php'; }, 2500);</script>";
                }
            } catch (PDOException $e) {
                $thong_bao = "<div class='alert alert-danger'>Lỗi hệ thống: " . $e->getMessage() . "</div>";
            }
        }
    }
}

include LAYOUTS_PATH . '/header.php'; 
?>

<style>
    .register-container { min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 3rem 0; }
    .glass-register-panel { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 2rem; padding: 3rem; box-shadow: 0 25px 50px rgba(0,0,0,0.5); width: 100%; max-width: 550px; transition: all 0.5s ease; }
    .glass-input { background: rgba(255, 255, 255, 0.1) !important; border: 1px solid rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; transition: all 0.3s; padding-left: 2.8rem !important; }
    .glass-input:focus { background: rgba(255, 255, 255, 0.2) !important; border-color: #10b981 !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.6); }
    .glass-input-pw { padding-right: 2.5rem !important; } /* Chừa chỗ cho con mắt */
    
    .input-icon-wrapper { position: relative; }
    .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.6); pointer-events: none; }
    
    /* Nút con mắt mật khẩu */
    .toggle-password { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.6); cursor: pointer; z-index: 10; display: flex; align-items: center; justify-content: center; transition: color 0.3s; }
    .toggle-password:hover { color: #10b981; }

    .btn-outline-glass { color: rgba(255, 255, 255, 0.7); border: 1px solid rgba(255, 255, 255, 0.3); transition: all 0.3s ease; }
    .btn-check:checked + .btn-outline-glass { background: rgba(16, 185, 129, 0.8); color: white; border-color: #10b981; box-shadow: 0 0 15px rgba(16, 185, 129, 0.4); }

    /* CSS cho khu vực Chủ Vườn */
    #chuVuonFields { display: none; overflow: hidden; }
    .glass-input-sm { padding-left: 1rem !important; font-size: 0.9rem; }
    .cv-label { color: #34d399; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.3rem; text-transform: uppercase; letter-spacing: 0.5px; }
</style>

<div class="container register-container animate-fade-up">
    <div class="glass-register-panel" id="mainPanel">
        <div class="text-center mb-4">
            <img src="logo.png" alt="Nông Sản Việt" class="custom-brand-logo animated-logo-wrapper mb-3" style="height: 75px;">
            <h3 class="fw-bold text-white mb-1" style="text-shadow: 0 2px 10px rgba(0,0,0,0.5);">Tạo Tài Khoản</h3>
            <p class="text-light small">Tham gia cùng Nông Sản Việt ngay hôm nay</p>
        </div>

        <?= $thong_bao ?>

        <form action="dang_ky.php" method="POST" enctype="multipart/form-data">
            
            <label class="text-light small fw-medium mb-2 d-block text-center">Bạn muốn tham gia với vai trò gì?</label>
            <div class="d-flex gap-3 mb-4">
                <input type="radio" class="btn-check" name="vai_tro" id="roleKhachHang" value="3" checked onchange="toggleChuVuonFields()">
                <label class="btn btn-outline-glass w-50 rounded-pill py-2 small fw-bold" for="roleKhachHang">
                    <i data-lucide="shopping-bag" class="d-inline mb-1" style="width: 16px;"></i> Khách Hàng
                </label>

                <input type="radio" class="btn-check" name="vai_tro" id="roleChuVuon" value="2" onchange="toggleChuVuonFields()">
                <label class="btn btn-outline-glass w-50 rounded-pill py-2 small fw-bold" for="roleChuVuon">
                    <i data-lucide="tractor" class="d-inline mb-1" style="width: 16px;"></i> Chủ Vườn
                </label>
            </div>

            <div class="mb-3 input-icon-wrapper">
                <i data-lucide="user" class="input-icon" style="width: 18px;"></i>
                <input type="text" name="ho_ten" class="form-control glass-input py-2 rounded-pill" placeholder="Họ và tên của bạn..." required>
            </div>
            
            <!-- ĐÃ TÁCH RIÊNG 2 Ô EMAIL VÀ SỐ ĐIỆN THOẠI -->
            <div class="mb-3 input-icon-wrapper">
                <i data-lucide="mail" class="input-icon" style="width: 18px;"></i>
                <input type="email" name="email_dk" class="form-control glass-input py-2 rounded-pill" placeholder="Địa chỉ Email..." required>
            </div>

            <div class="mb-3 input-icon-wrapper">
                <i data-lucide="phone" class="input-icon" style="width: 18px;"></i>
                <input type="text" name="sdt_dk" class="form-control glass-input py-2 rounded-pill" placeholder="Số điện thoại..." required>
            </div>
            
            <!-- Ô NHẬP MẬT KHẨU CÓ ICON CON MẮT -->
            <div class="mb-3 input-icon-wrapper">
                <i data-lucide="lock" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="mat_khau" id="input_mk1" class="form-control glass-input glass-input-pw py-2 rounded-pill" placeholder="Mật khẩu..." required>
                <div class="toggle-password" onclick="togglePass('input_mk1', 'eye1', 'eye-off1')">
                    <i data-lucide="eye" id="eye1" style="width: 18px;"></i>
                    <i data-lucide="eye-off" id="eye-off1" style="width: 18px; display: none;"></i>
                </div>
            </div>

            <div class="mb-3 input-icon-wrapper">
                <i data-lucide="check-circle" class="input-icon" style="width: 18px;"></i>
                <input type="password" name="xac_nhan_mk" id="input_mk2" class="form-control glass-input glass-input-pw py-2 rounded-pill" placeholder="Xác nhận lại mật khẩu..." required>
                <div class="toggle-password" onclick="togglePass('input_mk2', 'eye2', 'eye-off2')">
                    <i data-lucide="eye" id="eye2" style="width: 18px;"></i>
                    <i data-lucide="eye-off" id="eye-off2" style="width: 18px; display: none;"></i>
                </div>
            </div>

            <!-- ===== KHU VỰC THÔNG TIN DÀNH RIÊNG CHO CHỦ VƯỜN ===== -->
            <div id="chuVuonFields" class="mt-4 pt-4 border-top border-light border-opacity-25">
                <div class="text-center mb-3">
                    <span class="badge bg-success bg-opacity-25 text-success border border-success px-3 py-1 rounded-pill">Hồ Sơ Xác Minh Nhà Vườn</span>
                </div>
                
                <div class="row g-3">
                    <div class="col-12">
                        <div class="cv-label">Tên Nhà Vườn / Hợp Tác Xã</div>
                        <input type="text" name="ten_vuon" id="cv_ten" class="form-control glass-input glass-input-sm py-2 rounded-3" placeholder="VD: Nông trại Dâu Tây Chú Năm">
                    </div>
                    <div class="col-12">
                        <div class="cv-label">Địa chỉ vườn (Tỉnh, Huyện, Xã)</div>
                        <input type="text" name="dia_chi" id="cv_dc" class="form-control glass-input glass-input-sm py-2 rounded-3" placeholder="VD: Thôn 1, Xã Tà Nung, TP Đà Lạt, Lâm Đồng">
                    </div>
                    <!-- Đã lược bỏ 2 ô cv_sdt và cv_email vì đã thu thập ở trên -->
                    <div class="col-md-6">
                        <div class="cv-label">Số CCCD / CMND</div>
                        <input type="text" name="cccd" id="cv_cccd" class="form-control glass-input glass-input-sm py-2 rounded-3" placeholder="Nhập số CCCD">
                    </div>
                    <div class="col-md-6">
                        <div class="cv-label">Ảnh mặt / CCCD</div>
                        <input type="file" name="anh_mat" id="cv_anh" class="form-control glass-input glass-input-sm py-2 rounded-3" accept="image/png, image/jpeg">
                    </div>
                </div>
                <div class="mt-3 text-light small opacity-75 text-center">
                    <i data-lucide="shield-check" class="d-inline mb-1" style="width: 14px;"></i> Thông tin pháp lý được bảo mật tuyệt đối.
                </div>
            </div>
            <!-- =================================================== -->

            <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg mt-4" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                Đăng Ký Ngay
            </button>
        </form>

        <div class="text-center mt-4">
            <span class="text-light small">Đã có tài khoản?</span> 
            <a href="login.php" class="text-white fw-bold text-decoration-none border-bottom border-white pb-1 ms-1">Đăng nhập ngay</a>
        </div>
    </div>
</div>

<script>
    // Hàm xử lý Bật/Tắt con mắt mật khẩu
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

    // Hàm Ẩn/Hiện form Chủ Vườn
    function toggleChuVuonFields() {
        var isChuVuon = document.getElementById('roleChuVuon').checked;
        var chuVuonFields = document.getElementById('chuVuonFields');
        var mainPanel = document.getElementById('mainPanel');
        
        // Mảng các ô input bắt buộc nhập khi là Chủ vườn (đã lược bỏ email/sdt)
        var requiredInputs = ['cv_ten', 'cv_dc', 'cv_cccd', 'cv_anh'];

        if (isChuVuon) {
            chuVuonFields.style.display = 'block';
            mainPanel.style.maxWidth = '650px'; 
            requiredInputs.forEach(id => document.getElementById(id).required = true);
        } else {
            chuVuonFields.style.display = 'none';
            mainPanel.style.maxWidth = '550px'; 
            requiredInputs.forEach(id => document.getElementById(id).required = false);
        }
    }
</script>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>