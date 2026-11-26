<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Chỉ Chủ vườn mới được phép vào trang này
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 2) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$thong_bao = "";

// Lấy thông tin hiện tại của Chủ Vườn
$stmt = $db->prepare("SELECT * FROM nguoidung WHERE MaND = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch(PDO::FETCH_ASSOC);

// XỬ LÝ CẬP NHẬT
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ho_ten = trim($_POST['ho_ten']);
    $sdt = trim($_POST['sdt']);
    $email = trim($_POST['email']);
    $dia_chi = trim($_POST['dia_chi']);
    $ten_vuon = trim($_POST['ten_vuon']);
    $cccd = trim($_POST['cccd']);
    
    // --- LẤY THÊM THÔNG TIN NGÂN HÀNG VÀ STK ---
    $ngan_hang = trim($_POST['ngan_hang'] ?? '');
    $so_tai_khoan = trim($_POST['so_tai_khoan'] ?? '');
    
    // Xử lý upload ảnh nếu có chọn ảnh mới
    $anh_mat = $user_info['AnhMat']; // Giữ nguyên ảnh cũ mặc định
    if (isset($_FILES['anh_mat']) && $_FILES['anh_mat']['error'] == 0) {
        $upload_dir = UPLOADS_PATH . '/users/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_ext = strtolower(pathinfo($_FILES['anh_mat']['name'], PATHINFO_EXTENSION));
        if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $file_name = 'cv_' . time() . '.' . $file_ext;
            $target_file = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['anh_mat']['tmp_name'], $target_file)) {
                $anh_mat = $target_file; // Cập nhật đường dẫn ảnh mới
            }
        } else {
            $thong_bao = "<div class='alert alert-danger border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Chỉ chấp nhận ảnh JPG, PNG, WEBP.</div>";
        }
    }

    if (empty($thong_bao)) {
        try {
            // ĐÃ THÊM NganHang = :nganhang, SoTaiKhoan = :stk VÀO LỆNH SQL VÀ SỬA TÊN BẢNG THÀNH CHỮ THƯỜNG
            $update_query = "UPDATE nguoidung SET 
                             HoTen = :hoten, SoDienThoai = :sdt, Email = :email, 
                             DiaChi = :diachi, TenVuon = :tenvuon, CCCD = :cccd, AnhMat = :anhmat,
                             NganHang = :nganhang, SoTaiKhoan = :stk
                             WHERE MaND = :id";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([
                ':hoten' => $ho_ten, ':sdt' => $sdt, ':email' => $email, 
                ':diachi' => $dia_chi, ':tenvuon' => $ten_vuon, 
                ':cccd' => $cccd, ':anhmat' => $anh_mat, 
                ':nganhang' => $ngan_hang, ':stk' => $so_tai_khoan,
                ':id' => $user_id
            ]);
            
            $_SESSION['user_name'] = $ho_ten; // Cập nhật lại session tên
            
            // Xóa session báo lỗi STK (để header biết là đã nhập rồi)
            if (!empty($ngan_hang) && !empty($so_tai_khoan)) {
                $_SESSION['thieu_stk'] = false;
            }

            $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Cập nhật hồ sơ thành công!</div>";
            
            // Tải lại dữ liệu mới nhất
            $stmt->execute([$user_id]);
            $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $thong_bao = "<div class='alert alert-danger border-0 rounded-4'>Lỗi: " . $e->getMessage() . "</div>";
        }
    }
}

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .glass-card { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 2rem; padding: 2.5rem; box-shadow: 0 25px 50px rgba(0,0,0,0.5); }
    .glass-input { background: rgba(255, 255, 255, 0.05) !important; border: 1px solid rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; transition: all 0.3s; }
    .glass-input:focus { background: rgba(255, 255, 255, 0.1) !important; border-color: #10b981 !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
</style>

<div class="container my-5 animate-fade-up">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass-card">
                <div class="text-center border-bottom border-light border-opacity-25 pb-4 mb-4">
                    <div class="bg-success bg-opacity-25 rounded-circle d-inline-flex p-3 mb-3 border border-success border-opacity-50">
                        <i data-lucide="shield-check" class="text-success" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h2 class="fw-bold text-white mb-1">Hồ Sơ Nhà Vườn</h2>
                    <p class="text-light small mb-0 opacity-75">Cập nhật đầy đủ thông tin để tăng mức độ uy tín với khách hàng</p>
                </div>

                <?= $thong_bao ?>

                <form action="cap_nhat_ho_so.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-4">
                        <!-- Thông tin cá nhân cơ bản -->
                        <div class="col-12"><h6 class="text-success fw-bold border-bottom border-success border-opacity-25 pb-2 mb-0">THÔNG TIN CÁ NHÂN</h6></div>
                        
                        <div class="col-md-12">
                            <label class="text-light fw-medium small mb-2">Họ và Tên</label>
                            <input type="text" name="ho_ten" class="form-control glass-input py-2 rounded-3" value="<?= htmlspecialchars($user_info['HoTen']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Số điện thoại liên hệ</label>
                            <input type="text" name="sdt" class="form-control glass-input py-2 rounded-3" value="<?= htmlspecialchars($user_info['SoDienThoai'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Email</label>
                            <input type="email" name="email" class="form-control glass-input py-2 rounded-3" value="<?= htmlspecialchars($user_info['Email'] ?? '') ?>">
                        </div>

                        <!-- Thông tin pháp lý & Nhà vườn -->
                        <div class="col-12 mt-5"><h6 class="text-success fw-bold border-bottom border-success border-opacity-25 pb-2 mb-0">HỒ SƠ NHÀ VƯỜN</h6></div>
                        
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Tên Vườn / Hợp Tác Xã</label>
                            <input type="text" name="ten_vuon" class="form-control glass-input py-2 rounded-3" placeholder="VD: Nông trại Dâu Tây Chú Năm" value="<?= htmlspecialchars($user_info['TenVuon'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Số CCCD / CMND</label>
                            <input type="text" name="cccd" class="form-control glass-input py-2 rounded-3" value="<?= htmlspecialchars($user_info['CCCD'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="text-light fw-medium small mb-2">Địa chỉ vườn (Tỉnh, Huyện, Xã)</label>
                            <input type="text" name="dia_chi" class="form-control glass-input py-2 rounded-3" value="<?= htmlspecialchars($user_info['DiaChi'] ?? '') ?>">
                        </div>
                        
                        <!-- ĐÃ THÊM: THÔNG TIN TÀI KHOẢN NGÂN HÀNG -->
                        <div class="col-12 mt-5">
                            <h6 class="text-warning fw-bold border-bottom border-warning border-opacity-25 pb-2 mb-0">THÔNG TIN NHẬN TIỀN (SÀN ĐỐI SOÁT)</h6>
                            <small class="text-light opacity-75 d-block mt-1">Cần nhập chính xác để Admin có thể chuyển khoản thanh toán Doanh thu cho bạn.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Tên Ngân Hàng</label>
                            <input type="text" name="ngan_hang" class="form-control glass-input py-2 rounded-3 text-uppercase" placeholder="VD: MB BANK, VIETCOMBANK..." value="<?= htmlspecialchars($user_info['NganHang'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="text-light fw-medium small mb-2">Số Tài Khoản</label>
                            <input type="text" name="so_tai_khoan" class="form-control glass-input py-2 rounded-3" placeholder="Nhập số tài khoản..." value="<?= htmlspecialchars($user_info['SoTaiKhoan'] ?? '') ?>">
                        </div>

                        <!-- Cập nhật ảnh -->
                        <div class="col-12 mt-4">
                            <label class="text-light fw-medium small mb-2">Ảnh Xác Minh (Mặt / CCCD)</label>
                            <div class="d-flex align-items-center gap-3">
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($user_info['AnhMat'])): ?>
                                    <img src="<?= htmlspecialchars($user_info['AnhMat']) ?>" alt="Ảnh hiện tại" class="rounded-3 border border-light border-opacity-25" style="width: 80px; height: 80px; object-fit: cover;">
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                    <div class="bg-light bg-opacity-10 rounded-3 d-flex justify-content-center align-items-center border border-light border-opacity-25" style="width: 80px; height: 80px;">
                                        <i data-lucide="image" class="text-muted opacity-50"></i>
                                    </div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                <input type="file" name="anh_mat" class="form-control glass-input py-2 rounded-3 flex-grow-1" accept="image/png, image/jpeg, image/webp">
                            </div>
                            <small class="text-muted d-block mt-2">Bỏ trống nếu không muốn thay đổi ảnh hiện tại.</small>
                        </div>

                        <!-- Nút Lưu -->
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                                <i data-lucide="save" class="d-inline mb-1 me-2" style="width: 20px;"></i> Lưu Cập Nhật
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>