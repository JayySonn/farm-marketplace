<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// BẮT BUỘC ĐỂ KHÔNG BỊ SAI GIỜ HIỆN TẠI (MÚI GIỜ VIỆT NAM)
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Khởi tạo thông báo từ Session để chống lỗi F5 (Form Resubmission)
$thong_bao_voucher = "";
if (isset($_SESSION['flash_msg'])) {
    $thong_bao_voucher = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']); // Xóa ngay sau khi lấy ra để không hiện lại ở lần F5 sau
}

// 1. XỬ LÝ THÊM MÃ GIẢM GIÁ MỚI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_voucher') {
    $ma_code = strtoupper(trim($_POST['ma_code']));
    $loai_giam = $_POST['loai_giam']; 
    $muc_giam = intval($_POST['muc_giam']);
    $don_toi_thieu = intval($_POST['don_toi_thieu']);
    $so_luong = intval($_POST['so_luong']);
    $ngay_het_han = $_POST['ngay_het_han'];

    $phan_tram = ($loai_giam == 'percent') ? $muc_giam : 0;
    $tien_giam = ($loai_giam == 'money') ? $muc_giam : 0;

    if ($phan_tram > 100) $phan_tram = 100;
    
    if (empty($ma_code)) {
        $_SESSION['flash_msg'] = "<div class='alert alert-warning'>Vui lòng nhập Mã code!</div>";
    } else {
        try {
            // ĐÃ SỬA: MaGiamGia -> magiamgia
            $stmt = $db->prepare("INSERT INTO magiamgia (MaCode, PhanTramGiam, TienGiamTrucTiep, DonToiThieu, SoLuong, NgayHetHan, TrangThai) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$ma_code, $phan_tram, $tien_giam, $don_toi_thieu, $so_luong, $ngay_het_han]);
            $_SESSION['flash_msg'] = "<div class='alert alert-success'><i data-lucide='check-circle-2' class='d-inline me-2 mb-1' style='width: 18px;'></i> Đã phát hành mã trợ giá <b>{$ma_code}</b> thành công!</div>";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { 
                $_SESSION['flash_msg'] = "<div class='alert alert-danger'><i data-lucide='alert-triangle' class='d-inline me-2 mb-1' style='width: 18px;'></i> Lỗi: Mã Code này đã tồn tại!</div>";
            } else {
                $_SESSION['flash_msg'] = "<div class='alert alert-danger'>Lỗi CSDL: " . $e->getMessage() . "</div>";
            }
        }
    }
    // Tải lại trang bằng JavaScript để ngắt kết nối POST, xóa triệt để lỗi F5
    echo "<script>window.location.href='?page=vouchers';</script>";
    exit();
}

// 2. XỬ LÝ KHÓA / XÓA MÃ
if (isset($_GET['action']) && isset($_GET['code'])) {
    $code_action = $_GET['action'];
    $ma_code = $_GET['code'];
    
    try {
        if ($code_action == 'delete_voucher') {
            // ĐÃ SỬA: MaGiamGia -> magiamgia
            $db->prepare("DELETE FROM magiamgia WHERE MaCode = ?")->execute([$ma_code]);
            $_SESSION['flash_msg'] = "<div class='alert alert-success'>Đã xóa vĩnh viễn mã <b>{$ma_code}</b>!</div>";
        } elseif ($code_action == 'toggle_voucher') {
            // ĐÃ SỬA: MaGiamGia -> magiamgia
            $db->prepare("UPDATE magiamgia SET TrangThai = ABS(TrangThai - 1) WHERE MaCode = ?")->execute([$ma_code]);
            $_SESSION['flash_msg'] = "<div class='alert alert-success'>Đã cập nhật trạng thái mã <b>{$ma_code}</b>!</div>";
        }
    } catch (PDOException $e) {
        $_SESSION['flash_msg'] = "<div class='alert alert-danger'>Lỗi: Không thể thao tác do mã đang được sử dụng trong Đơn hàng. Thử Khóa mã thay vì Xóa.</div>";
    }
    echo "<script>window.location.href='?page=vouchers';</script>";
    exit();
}

// 3. LẤY DANH SÁCH MÃ ĐANG CÓ (Ưu tiên mã còn hạn và đang bật lên đầu)
// ĐÃ SỬA: MaGiamGia -> magiamgia
$stmt_vouchers = $db->query("SELECT *, (NgayHetHan < NOW() OR SoLuong <= 0) as IsDead FROM magiamgia ORDER BY IsDead ASC, TrangThai DESC, NgayHetHan ASC");
$danh_sach_ma = $stmt_vouchers->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    /* HIỆU ỨNG NHẤP NHÁY ĐỎ CHO MÃ HẾT HẠN HOẶC HẾT LƯỢT */
    @keyframes blinkRed {
        0% { background-color: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.5); color: #dc2626; box-shadow: 0 0 5px rgba(239, 68, 68, 0.5); }
        50% { background-color: transparent; border-color: transparent; color: #ef4444; box-shadow: none; }
        100% { background-color: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.5); color: #dc2626; box-shadow: 0 0 5px rgba(239, 68, 68, 0.5); }
    }
    .badge-blink-red {
        animation: blinkRed 1.5s infinite;
        font-weight: 700;
        border: 1px solid transparent;
    }
    /* Làm mờ nguyên dòng nếu mã đã chết (Hết hạn hoặc hết lượt) */
    .row-dead {
        opacity: 0.5;
        background-color: #f8fafc;
        transition: opacity 0.3s;
    }
    .row-dead:hover { opacity: 0.9; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0 text-dark">Quản Lý Trợ Giá / Khuyến Mãi</h2>
    <div class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill border border-primary border-opacity-25">
        Quỹ Khuyến Mãi: <b>Do Sàn Chi Trả</b>
    </div>
</div>

<?= $thong_bao_voucher ?>

<div class="row g-4">
    <!-- CỘT TRÁI: FORM TẠO MÃ -->
    <div class="col-xl-4 col-lg-5">
        <div class="bg-white border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 20px;">
            <h5 class="fw-bold text-dark border-bottom pb-3 mb-4"><i data-lucide="ticket" style="width: 20px;" class="me-2 mb-1 text-primary"></i>Tạo Mã Trợ Giá Mới</h5>
            
            <form action="?page=vouchers" method="POST">
                <input type="hidden" name="action" value="add_voucher">
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Mã Code (Chữ In Hoa)</label>
                    <input type="text" name="ma_code" class="form-control" placeholder="VD: FREESHIP, SALETET..." style="text-transform: uppercase;" required>
                </div>

                <div class="row mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Hình thức</label>
                        <select name="loai_giam" class="form-select" required>
                            <option value="money">Trừ Tiền Mặt (đ)</option>
                            <option value="percent">Giảm Phần Trăm (%)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Mức giảm</label>
                        <input type="number" name="muc_giam" class="form-control" placeholder="VD: 15000" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Đơn tối thiểu (đ)</label>
                    <input type="number" name="don_toi_thieu" class="form-control" placeholder="Để 0 nếu áp dụng mọi đơn" value="0">
                </div>

                <div class="row mb-4">
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Số lượt dùng</label>
                        <input type="number" name="so_luong" class="form-control" value="100" min="1" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted text-uppercase">Hạn sử dụng</label>
                        <input type="datetime-local" name="ngay_het_han" class="form-control" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill py-2 shadow-sm">
                    Phát Hành Mã Này
                </button>
            </form>
        </div>
    </div>

    <!-- CỘT PHẢI: DANH SÁCH MÃ -->
    <div class="col-xl-8 col-lg-7">
        <div class="bg-white border-0 shadow-sm rounded-4 p-4 h-100 table-responsive">
            <h5 class="fw-bold text-dark border-bottom pb-3 mb-4">Danh Sách Mã Giảm Giá Hệ Thống</h5>
            
            <?php
if (count($danh_sach_ma) > 0): ?>
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="small text-muted text-uppercase">Mã Code</th>
                        <th class="small text-muted text-uppercase">Mức Giảm</th>
                        <th class="small text-muted text-uppercase">Điều Kiện</th>
                        <th class="small text-muted text-uppercase text-center">Tồn</th>
                        <th class="small text-muted text-uppercase text-center">Trạng Thái</th>
                        <th class="small text-muted text-uppercase text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
foreach ($danh_sach_ma as $ma): 
                        // KIỂM TRA HẠN SỬ DỤNG HOẶC HẾT LƯỢT DÙNG ĐỂ ÁP DỤNG MỜ DÒNG VÀ NHẤP NHÁY
                        $is_expired = (strtotime($ma['NgayHetHan']) < time());
                        $is_out_of_stock = ($ma['SoLuong'] <= 0);
                        $is_dead = ($is_expired || $is_out_of_stock);
                        
                        $hien_thi_giam = $ma['PhanTramGiam'] > 0 ? "-{$ma['PhanTramGiam']}%" : "-" . number_format($ma['TienGiamTrucTiep'], 0, ',', '.') . "đ";
                    ?>
                    <!-- Nếu hết hạn hoặc hết số lượng thì làm mờ dòng bằng class 'row-dead' -->
                    <tr class="<?= $is_dead ? 'row-dead' : '' ?>">
                        <td class="fw-bold <?= $is_dead ? 'text-secondary' : 'text-primary' ?>"><?= htmlspecialchars($ma['MaCode']) ?></td>
                        <td class="fw-bold <?= $is_dead ? 'text-secondary' : 'text-danger' ?>"><?= $hien_thi_giam ?></td>
                        <td class="small">
                            Đơn từ: <?= number_format($ma['DonToiThieu'], 0, ',', '.') ?>đ<br>
                            <span class="<?= $is_expired ? 'text-danger fw-bold' : 'text-muted' ?>" style="font-size: 0.75rem;">HSD: <?= date('d/m/Y H:i', strtotime($ma['NgayHetHan'])) ?></span>
                        </td>
                        
                        <!-- Cột số lượng (Tồn) -->
                        <td class="text-center fw-medium <?= $is_out_of_stock ? 'text-danger fw-bold' : '' ?>"><?= $ma['SoLuong'] ?></td>
                        
                        <td class="text-center">
                            <!-- LOGIC HIỂN THỊ TRẠNG THÁI (ĐÃ CÓ XỬ LÝ HẾT LƯỢT DÙNG) -->
                            <?php
if ($is_expired): ?>
                                <span class="badge badge-blink-red px-3 py-2 rounded-pill">Đã Hết Hạn</span>
                            <?php
elseif ($is_out_of_stock): ?>
                                <!-- NẾU TỒN KHO VỀ 0: HIỆN NHẤP NHÁY ĐỎ -->
                                <span class="badge badge-blink-red px-3 py-2 rounded-pill">Hết Lượt Dùng</span>
                            <?php
elseif ($ma['TrangThai'] == 0): ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-3 py-1">Đã khóa tạm thời</span>
                            <?php
else: ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3 py-1">Đang chạy</span>
                            <?php
endif; ?>
                        </td>
                        
                        <td class="text-end">
                            <a href="?page=vouchers&action=toggle_voucher&code=<?= $ma['MaCode'] ?>" 
                               class="btn btn-sm <?= $ma['TrangThai'] == 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> rounded-3" 
                               title="<?= $ma['TrangThai'] == 1 ? 'Khóa mã' : 'Mở khóa' ?>">
                               <i data-lucide="<?= $ma['TrangThai'] == 1 ? 'lock' : 'unlock' ?>" style="width: 16px;"></i>
                            </a>
                            <a href="?page=vouchers&action=delete_voucher&code=<?= $ma['MaCode'] ?>" 
                               class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Bạn có chắc chắn muốn xóa vĩnh viễn mã <?= $ma['MaCode'] ?>?');">
                               <i data-lucide="trash-2" style="width: 16px;"></i>
                            </a>
                        </td>
                    </tr>
                    <?php
endforeach; ?>
                </tbody>
            </table>
            <?php
else: ?>
                <div class="text-center py-5">
                    <i data-lucide="ticket" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                    <h6 class="text-muted fw-bold">Chưa có mã giảm giá nào được tạo.</h6>
                </div>
            <?php
endif; ?>
        </div>
    </div>
</div>
