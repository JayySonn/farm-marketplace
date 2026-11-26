<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// Tạo bảng tinhot tự động nếu chưa có
try {
    // Đã sửa: TinHot -> tinhot
    $db->exec("CREATE TABLE IF NOT EXISTS tinhot (
        MaTin INT PRIMARY KEY DEFAULT 1,
        NoiDung TEXT,
        TrangThai INT DEFAULT 1
    )");
    
    // Khởi tạo dòng dữ liệu mặc định nếu bảng trống
    // Đã sửa: TinHot -> tinhot
    $check = $db->query("SELECT * FROM tinhot WHERE MaTin = 1");
    if ($check->rowCount() == 0) {
        // Đã sửa: TinHot -> tinhot
        $db->exec("INSERT INTO tinhot (MaTin, NoiDung, TrangThai) VALUES (1, '🔥 SIÊU SALE NÔNG SẢN CUỐI TUẦN - Giảm giá lên tới 50%!', 1)");
    }
} catch (Exception $e) {}

$msg_thong_bao = "";

// Xử lý khi Admin bấm Lưu thông báo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_tinhot'])) {
    $noi_dung = trim($_POST['noi_dung_tin']);
    $trang_thai = isset($_POST['trang_thai_tin']) ? 1 : 0; // 1 là Bật, 0 là Tắt

    try {
        // Đã sửa: TinHot -> tinhot
        $stmt = $db->prepare("UPDATE tinhot SET NoiDung = ?, TrangThai = ? WHERE MaTin = 1");
        $stmt->execute([$noi_dung, $trang_thai]);
        $msg_thong_bao = "<div class='alert alert-success py-2 rounded-3 border-0 shadow-sm mb-4'><i data-lucide='check-circle' class='d-inline me-1' style='width:18px;'></i> Đã cập nhật Dải băng Tin Hot trên trang chủ!</div>";
    } catch (Exception $e) {
        $msg_thong_bao = "<div class='alert alert-danger py-2'>Lỗi cập nhật: " . $e->getMessage() . "</div>";
    }
}

// Lấy dữ liệu hiện tại để hiển thị ra form
// Đã sửa: TinHot -> tinhot
$tin_hien_tai = $db->query("SELECT * FROM tinhot WHERE MaTin = 1")->fetch(PDO::FETCH_ASSOC);
?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h3 class="fw-bold text-dark m-0">Quản Lý Tin Hot Trang Chủ</h3>
        <p class="text-muted small mt-1 mb-0">Thay đổi nội dung dải băng tin tức chạy ngang trên cùng của Website</p>
    </div>
</div>

<?= $msg_thong_bao ?>

<div class="row g-4">
    <!-- KHU VỰC FORM CÀI ĐẶT -->
    <div class="col-lg-6">
        <div class="bg-white border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold text-dark border-bottom pb-3 mb-4 d-flex align-items-center gap-2">
                <i data-lucide="megaphone" class="text-danger"></i> Cài Đặt Tin Hot (Ticker)
            </h5>
            
            <form action="?page=tin_hot" method="POST">
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">Nội dung thông báo</label>
                    <textarea name="noi_dung_tin" class="form-control bg-light border-secondary" rows="4" placeholder="VD: 🔥 MIỄN PHÍ VẬN CHUYỂN cho đơn hàng từ 500K..." required><?= htmlspecialchars($tin_hien_tai['NoiDung'] ?? '') ?></textarea>
                    
                </div>
                
                <div class="mb-4 d-flex align-items-center justify-content-between bg-light p-3 rounded-3 border">
                    <div>
                        <div class="fw-bold text-dark mb-1">Trạng thái Hiển thị</div>
                        <div class="small text-muted">Bật để dải băng màu đỏ xuất hiện và chạy ngang màn hình trang chủ.</div>
                    </div>
                    <div class="form-check form-switch fs-4 m-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="trang_thai_tin" value="1" <?= ($tin_hien_tai['TrangThai'] == 1) ? 'checked' : '' ?>>
                    </div>
                </div>

                <button type="submit" name="save_tinhot" class="btn btn-danger w-100 rounded-pill py-3 fw-bold shadow-sm">
                    <i data-lucide="save" style="width:18px;" class="mb-1 me-1 d-inline"></i> Lưu Cài Đặt
                </button>
            </form>
        </div>
    </div>

    <!-- KHU VỰC MÀN HÌNH XEM TRƯỚC -->
    <div class="col-lg-6">
        <div class="bg-light border-0 rounded-4 p-4 h-100 d-flex flex-column justify-content-center align-items-center text-center border-dashed" style="border: 2px dashed #cbd5e1;">
            <i data-lucide="monitor-play" class="text-muted opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
            <h5 class="fw-bold text-muted">Bản xem trước</h5>
            <p class="text-muted small mb-4">Dải băng sẽ hiển thị màu đỏ ở ngay phía trên thanh Menu chính của Website.</p>
            
            <?php
if($tin_hien_tai['TrangThai'] == 1): ?>
                <div class="w-100 bg-danger text-white py-3 px-4 rounded-pill fw-bold text-truncate shadow-sm position-relative overflow-hidden">
                    <div class="position-absolute top-0 bottom-0 start-0 bg-dark bg-opacity-25 px-3 d-flex align-items-center" style="z-index: 2;">
                        <i data-lucide="megaphone" style="width: 18px;"></i> <span class="ms-2">TIN HOT</span>
                    </div>
                    <div class="ps-5 ms-5 text-start">
                        <?= htmlspecialchars($tin_hien_tai['NoiDung'] ?? '') ?>
                    </div>
                </div>
            <?php
else: ?>
                <div class="w-100 bg-secondary text-white py-3 px-4 rounded-pill fw-bold text-truncate opacity-50 d-flex justify-content-center gap-2">
                    <i data-lucide="eye-off" style="width: 18px;" class="mt-1"></i> Đang tắt hiển thị trên Trang Chủ
                </div>
            <?php
endif; ?>
        </div>
    </div>
</div>
