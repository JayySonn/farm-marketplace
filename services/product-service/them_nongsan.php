<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Chỉ cho phép Chủ vườn (VaiTro = 2) truy cập
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 2) {
    echo "<script>alert('Vui lòng đăng nhập tài khoản Chủ vườn!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();
$thong_bao = "";
$ma_nong_dan = $_SESSION['user_id']; // Dùng session user_id làm MaNongDan

// --- THAY THẾ CÂU TRUY VẤN LẤY DANH MỤC CŨ BẰNG ĐOẠN NÀY (ĐÃ SỬA THÀNH CHỮ THƯỜNG) ---
$query_dm = "SELECT MaDM, TenDM, HoaHong FROM danhmuc";
$stmt_dm = $db->prepare($query_dm);
$stmt_dm->execute();
$danh_muc_list = $stmt_dm->fetchAll(PDO::FETCH_ASSOC);

// XỬ LÝ KHI NGƯỜI DÙNG BẤM THÊM SẢN PHẨM
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ten_ns = trim($_POST['ten_ns']);
    $ma_dm = $_POST['ma_dm'];
    $gia_ban = $_POST['gia_ban'];
    $don_vi_tinh = trim($_POST['don_vi_tinh']);
    $so_luong_ton = $_POST['so_luong_ton'];
    $tieu_chuan = trim($_POST['tieu_chuan']);
    $mo_ta = trim($_POST['mo_ta']);
    
    // Xử lý upload hình ảnh
    $hinh_anh = "";
    if (isset($_FILES['hinh_anh']) && $_FILES['hinh_anh']['error'] == 0) {
        $upload_dir = UPLOADS_PATH . '/';
        // Tạo thư mục nếu chưa có
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['hinh_anh']['name']);
        $target_file = $upload_dir . $file_name;
        
        // Giới hạn định dạng ảnh
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = array("jpg", "png", "jpeg", "webp");
        
        if (in_array($imageFileType, $allowed_types)) {
            if (move_uploaded_file($_FILES['hinh_anh']['tmp_name'], $target_file)) {
                $hinh_anh = $target_file; // Lưu đường dẫn vào CSDL
            } else {
                $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Lỗi khi tải ảnh lên.</div>";
            }
        } else {
            $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Chỉ chấp nhận file JPG, JPEG, PNG, WEBP.</div>";
        }
    }

    if (empty($thong_bao)) {
        if (empty($ten_ns) || empty($ma_dm) || empty($gia_ban) || empty($hinh_anh)) {
            $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-warning border-0 rounded-4'><i data-lucide='alert-circle' class='me-2 d-inline'></i> Vui lòng nhập đủ các thông tin bắt buộc và chọn ảnh!</div>";
        } else {
            try {
                // ĐÃ CẬP NHẬT: Thêm cột TrangThaiDuyet = 0 (Chờ duyệt) & Sửa tên bảng thành "nongsan"
                $query = "INSERT INTO nongsan (MaNongDan, MaDM, TenNS, GiaBan, DonViTinh, SoLuongTon, MoTa, TieuChuan, HinhAnh, TrangThaiDuyet) 
                          VALUES (:ma_nong_dan, :ma_dm, :ten_ns, :gia_ban, :don_vi_tinh, :so_luong_ton, :mo_ta, :tieu_chuan, :hinh_anh, 0)";
                
                $stmt = $db->prepare($query);
                $stmt->execute([
                    ':ma_nong_dan' => $ma_nong_dan,
                    ':ma_dm' => $ma_dm,
                    ':ten_ns' => $ten_ns,
                    ':gia_ban' => $gia_ban,
                    ':don_vi_tinh' => $don_vi_tinh,
                    ':so_luong_ton' => $so_luong_ton,
                    ':mo_ta' => $mo_ta,
                    ':tieu_chuan' => $tieu_chuan,
                    ':hinh_anh' => $hinh_anh
                ]);
                
                // ĐÃ CẬP NHẬT THÔNG BÁO CHỜ DUYỆT
                $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Đăng bài thành công! Sản phẩm đang chờ Admin phê duyệt.</div>";
                
            } catch (PDOException $e) {
                $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Lỗi hệ thống: " . $e->getMessage() . "</div>";
            }
        }
    }
}

// Gọi header chung (Để lấy thanh menu, logo và màu nền đen mờ chuẩn)
include LAYOUTS_PATH . '/header.php';
?>

<!-- STYLE RIÊNG CHO TRANG THÊM NÔNG SẢN -->
<style>
    .glass-card {
        background: rgba(15, 35, 25, 0.65);
        backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 2rem;
        padding: 2.5rem;
        box-shadow: 0 25px 50px rgba(0,0,0,0.5);
    }
    .glass-input {
        background: rgba(255, 255, 255, 0.05) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
        transition: all 0.3s;
    }
    .glass-input:focus {
        background: rgba(255, 255, 255, 0.1) !important;
        border-color: #10b981 !important;
        box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important;
    }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.4); }
    
    /* Chỉnh màu chữ cho thẻ select */
    select.glass-input option {
        background: #0f2319;
        color: white;
    }
    
    .upload-box {
        border: 2px dashed rgba(255,255,255,0.3);
        border-radius: 1rem;
        padding: 3rem 2rem;
        text-align: center;
        background: rgba(255,255,255,0.02);
        transition: all 0.3s;
        cursor: pointer;
    }
    .upload-box:hover {
        border-color: #10b981;
        background: rgba(16, 185, 129, 0.05);
    }
</style>

<div class="container my-5 animate-fade-up">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-light border-opacity-25 pb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-success rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px;">
                            <i data-lucide="plus-circle" class="text-white"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold text-white mb-0">Đăng Bán Nông Sản Mới</h2>
                            <p class="text-light small mb-0">Sản phẩm của bạn sẽ được hiển thị ngay khi Admin phê duyệt</p>
                        </div>
                    </div>
                    <a href="quan_ly_san_pham.php" class="btn btn-outline-light rounded-pill px-4 py-2 small fw-semibold">
                        Sản phẩm của tôi
                    </a>
                </div>

                <?= $thong_bao ?>

                <form action="them_nongsan.php" method="POST" enctype="multipart/form-data">
                    
                    <div class="row g-4 mb-4">
                        <!-- Cột 1: Tên và Danh mục -->
                        <div class="col-md-7">
                            <label class="text-light fw-medium mb-2 small">Tên Nông Sản <span class="text-danger">*</span></label>
                            <input type="text" name="ten_ns" class="form-control glass-input py-2 rounded-3" placeholder="VD: Sầu Riêng Ri6 Hữu Cơ, Dâu Tây Mộc Châu..." required>
                        </div>
                        <div class="col-md-5">
                            <label class="text-light fw-medium mb-2 small">Danh mục <span class="text-danger">*</span></label>
                            <select name="ma_dm" class="form-select glass-input py-2 rounded-3" required>
                                <option value="" disabled selected>-- Chọn danh mục --</option>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($danh_muc_list as $dm): ?>
                                    <option value="<?= $dm['MaDM'] ?>">
                                        <?= htmlspecialchars($dm['TenDM']) ?> (Phí sàn: <?= floatval($dm['HoaHong'] ?? 3) ?>%)
                                    </option>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                            </select>
                        </div>

                        <!-- Cột 2: Giá, Đơn vị, Kho -->
                        <div class="col-md-4">
                            <label class="text-light fw-medium mb-2 small">Giá Bán (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" name="gia_ban" class="form-control glass-input py-2 rounded-3" placeholder="VD: 55000" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="text-light fw-medium mb-2 small">Đơn Vị Tính <span class="text-danger">*</span></label>
                            <input type="text" name="don_vi_tinh" class="form-control glass-input py-2 rounded-3" placeholder="VD: 1kg, Thùng 5kg, Bó..." required>
                        </div>
                        <div class="col-md-4">
                            <label class="text-light fw-medium mb-2 small">Số Lượng Trong Kho <span class="text-danger">*</span></label>
                            <input type="number" name="so_luong_ton" class="form-control glass-input py-2 rounded-3" placeholder="VD: 100" min="0" required>
                        </div>

                        <!-- Tiêu chuẩn -->
                        <div class="col-md-12">
                            <label class="text-light fw-medium mb-2 small">Tiêu Chuẩn / Chứng Nhận</label>
                            <select name="tieu_chuan" class="form-select glass-input py-2 rounded-3">
                                <option value="Nông sản sạch địa phương">Nông sản sạch địa phương</option>
                                <option value="Đạt chuẩn VietGAP">Đạt chuẩn VietGAP</option>
                                <option value="Đạt chuẩn GlobalGAP">Đạt chuẩn GlobalGAP</option>
                                <option value="Chứng nhận Hữu cơ (Organic)">Chứng nhận Hữu cơ (Organic)</option>
                                <option value="Sản phẩm OCOP">Sản phẩm OCOP</option>
                                <option value="Khác">Khác...</option>
                            </select>
                        </div>
                    </div>

                    <!-- Upload Ảnh -->
                    <div class="mb-4">
                        <label class="text-light fw-medium mb-2 small">Hình Ảnh Thực Tế <span class="text-danger">*</span></label>
                        <div class="upload-box position-relative" onclick="document.getElementById('hinh_anh').click()">
                            <i data-lucide="cloud-upload" class="text-success mb-2" style="width: 48px; height: 48px;"></i>
                            <h5 class="text-white fw-bold mb-1">Nhấn để chọn ảnh tải lên</h5>
                            <p class="text-light opacity-50 small mb-0">Hỗ trợ định dạng JPG, PNG, WEBP (Tối đa 5MB)</p>
                            <input type="file" name="hinh_anh" id="hinh_anh" class="d-none" accept="image/png, image/jpeg, image/webp" required>
                        </div>
                        <!-- Thẻ này để hiển thị tên file khi người dùng chọn xong -->
                        <div id="file-name-display" class="text-success small mt-2 fw-medium text-center"></div>
                    </div>

                    <!-- Mô tả chi tiết -->
                    <div class="mb-5">
                        <label class="text-light fw-medium mb-2 small">Mô Tả Chi Tiết Sản Phẩm</label>
                        <textarea name="mo_ta" class="form-control glass-input py-3 rounded-3" rows="5" placeholder="Nhập chi tiết về nguồn gốc, quy trình chăm sóc, cách bảo quản, hương vị, hạn sử dụng... để khách hàng hiểu rõ hơn về sản phẩm của bạn."></textarea>
                    </div>

                    <!-- Nút Submit -->
                    <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                        <i data-lucide="send" class="d-inline mb-1" style="width: 20px;"></i> Gửi Quản Trị Viên Duyệt
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Script nhỏ để hiển thị tên file khi người dùng chọn ảnh
    document.getElementById('hinh_anh').addEventListener('change', function(e) {
        var fileName = e.target.files[0].name;
        document.getElementById('file-name-display').innerHTML = '<i data-lucide="image" class="d-inline" style="width:14px;"></i> Đã chọn ảnh: ' + fileName;
        lucide.createIcons();
    });
</script>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>