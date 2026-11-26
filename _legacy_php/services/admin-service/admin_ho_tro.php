<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// --- TỰ ĐỘNG ĐỒNG BỘ TÊN BẢNG VỀ CHỮ THƯỜNG HOẶC TẠO MỚI ---
try {
    // 1. Cố gắng đổi tên bảng nếu nó đang viết hoa
    $db->exec("RENAME TABLE LienHe TO lienhe");
} catch(PDOException $e) {}

try {
    // 2. Tự động tạo bảng nếu database hoàn toàn chưa có
    $db->exec("CREATE TABLE IF NOT EXISTS lienhe (
        MaLH INT AUTO_INCREMENT PRIMARY KEY,
        MaND INT NULL,
        HoTen VARCHAR(100) NOT NULL,
        Email VARCHAR(100) NOT NULL,
        ChuDe VARCHAR(255) NOT NULL,
        NoiDung TEXT NOT NULL,
        TrangThai TINYINT(1) DEFAULT 0,
        NgayGui DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch(PDOException $e) {}


// Xử lý Cập nhật trạng thái và Xóa tin nhắn
$msg_hotro = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['btn_capnhat_tt'])) {
        $ma_lh = $_POST['ma_lh'];
        $trang_thai = $_POST['trang_thai'];
        $db->prepare("UPDATE lienhe SET TrangThai = ? WHERE MaLH = ?")->execute([$trang_thai, $ma_lh]);
        $msg_hotro = "<div class='alert alert-success py-2 rounded-3 border-0 shadow-sm mb-3'><i data-lucide='check-circle' class='d-inline me-1' style='width:18px;'></i> Đã cập nhật trạng thái yêu cầu #$ma_lh</div>";
    }
    if (isset($_POST['btn_xoa_lh'])) {
        $ma_lh = $_POST['ma_lh'];
        $db->prepare("DELETE FROM lienhe WHERE MaLH = ?")->execute([$ma_lh]);
        $msg_hotro = "<div class='alert alert-success py-2 rounded-3 border-0 shadow-sm mb-3'><i data-lucide='trash-2' class='d-inline me-1' style='width:18px;'></i> Đã xóa tin nhắn #$ma_lh</div>";
    }
}

// Truy vấn lấy dữ liệu 
$sql = "SELECT lh.*, nd.VaiTro, nd.TenVuon 
        FROM lienhe lh 
        LEFT JOIN nguoidung nd ON lh.MaND = nd.MaND 
        ORDER BY lh.TrangThai ASC, lh.NgayGui DESC";
$all_lh = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Phân loại mảng dữ liệu và đếm số lượng Chờ xử lý
$lh_chu_vuon = [];
$lh_khach_hang = [];
$cho_xu_ly_cv = 0;
$cho_xu_ly_kh = 0;

foreach($all_lh as $lh) {
    if($lh['VaiTro'] == 2) {
        $lh_chu_vuon[] = $lh;
        if($lh['TrangThai'] == 0) $cho_xu_ly_cv++;
    } else {
        $lh_khach_hang[] = $lh;
        if($lh['TrangThai'] == 0) $cho_xu_ly_kh++;
    }
}
?>

<!-- HEADER TRANG -->
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h3 class="fw-bold text-dark m-0">Hộp Thư Hỗ Trợ & Yêu Cầu</h3>
        <p class="text-muted small mt-1 mb-0">Quản lý tin nhắn liên hệ từ Khách hàng và Đối tác Chủ vườn</p>
    </div>
</div>

<?= $msg_hotro ?>

<!-- MENU TAB ĐIỀU HƯỚNG -->
<ul class="nav nav-pills mb-4 gap-2" id="hoTroTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-bold d-flex align-items-center gap-2" id="tab-chuvuon" data-bs-toggle="tab" data-bs-target="#content-chuvuon" type="button" role="tab" style="transition: all 0.3s;">
            <i data-lucide="tractor" style="width:18px;" class="mb-1"></i> Ưu Tiên Chủ Vườn
            <?php
if($cho_xu_ly_cv > 0): ?>
                <span class="badge bg-danger rounded-pill ms-1"><?= $cho_xu_ly_cv ?> Mới</span>
            <?php
endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-bold d-flex align-items-center gap-2" id="tab-khachhang" data-bs-toggle="tab" data-bs-target="#content-khachhang" type="button" role="tab" style="transition: all 0.3s; color: #334155;">
            <i data-lucide="users" style="width:18px;" class="mb-1"></i> Khách Hàng / Vãng Lai
            <?php
if($cho_xu_ly_kh > 0): ?>
                <span class="badge bg-danger rounded-pill ms-1"><?= $cho_xu_ly_kh ?> Mới</span>
            <?php
endif; ?>
        </button>
    </li>
</ul>

<!-- KHU VỰC NỘI DUNG TABS -->
<div class="tab-content" id="hoTroTabsContent">
    
    <!-- ============================================== -->
    <!-- TAB 1: DANH SÁCH YÊU CẦU CỦA CHỦ VƯỜN -->
    <!-- ============================================== -->
    <div class="tab-pane fade show active" id="content-chuvuon" role="tabpanel">
        <div class="table-container p-0 overflow-hidden shadow-sm" style="border-top: 4px solid #f59e0b;">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <tr>
                            <th class="px-4 py-3 text-muted small text-uppercase" style="width: 25%;">Đối Tác</th>
                            <th class="py-3 text-muted small text-uppercase" style="width: 35%;">Chuyên Mục & Nội Dung</th>
                            <th class="py-3 text-muted small text-uppercase text-center" style="width: 15%;">Trạng Thái</th>
                            <th class="py-3 text-muted small text-uppercase text-center" style="width: 15%;">Thời Gian</th>
                            <th class="px-4 py-3 text-muted small text-uppercase text-end" style="width: 10%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if(count($lh_chu_vuon) > 0): foreach($lh_chu_vuon as $row): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td class="px-4 py-3">
                                <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($row['HoTen']) ?></div>
                                <div class="small text-muted mb-1"><?= htmlspecialchars($row['Email']) ?></div>
                                <span class="badge bg-warning text-dark border border-warning" style="font-size: 0.7rem;">
                                    <i data-lucide="star" style="width:10px; margin-top:-2px" class="me-1 d-inline"></i><?= htmlspecialchars($row['TenVuon'] ?: 'Chủ vườn') ?>
                                </span>
                            </td>
                            <td class="py-3">
                                <span class="fw-bold text-warning d-block mb-1">
                                    <?= htmlspecialchars($row['ChuDe']) ?>
                                </span>
                                <div class="small text-secondary text-truncate" style="max-width: 300px;">
                                    <?= htmlspecialchars($row['NoiDung']) ?>
                                </div>
                            </td>
                            <td class="py-3 text-center">
                                <form method="POST" class="m-0">
                                    <input type="hidden" name="ma_lh" value="<?= $row['MaLH'] ?>">
                                    <input type="hidden" name="btn_capnhat_tt" value="1">
                                    <select name="trang_thai" class="form-select form-select-sm fw-bold border-0 shadow-sm text-center
                                        <?= $row['TrangThai'] == 0 ? 'bg-danger text-white' : ($row['TrangThai'] == 1 ? 'bg-info text-dark' : 'bg-success text-white') ?>" 
                                        onchange="this.form.submit()" style="border-radius: 50px;">
                                        <option value="0" class="bg-white text-dark" <?= $row['TrangThai'] == 0 ? 'selected' : '' ?>>Chờ xử lý</option>
                                        <option value="1" class="bg-white text-dark" <?= $row['TrangThai'] == 1 ? 'selected' : '' ?>>Đang xử lý</option>
                                        <option value="2" class="bg-white text-dark" <?= $row['TrangThai'] == 2 ? 'selected' : '' ?>>Đã hoàn tất</option>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3 text-center">
                                <div class="small fw-medium text-dark"><?= date('d/m/Y', strtotime($row['NgayGui'])) ?></div>
                                <div class="small text-muted"><?= date('H:i', strtotime($row['NgayGui'])) ?></div>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <button class="btn btn-sm btn-light border text-primary rounded-pill px-3 fw-medium" data-bs-toggle="modal" data-bs-target="#modalLH<?= $row['MaLH'] ?>">Đọc</button>
                            </td>
                        </tr>
                        <?php
endforeach; else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="text-muted mb-2"><i data-lucide="inbox" style="width: 40px; height: 40px; opacity: 0.5;"></i></div>
                                <div class="text-muted fw-medium">Không có yêu cầu nào từ Chủ vườn.</div>
                            </td>
                        </tr>
                        <?php
endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================== -->
    <!-- TAB 2: DANH SÁCH YÊU CẦU CỦA KHÁCH HÀNG -->
    <!-- ============================================== -->
    <div class="tab-pane fade" id="content-khachhang" role="tabpanel">
        <div class="table-container p-0 overflow-hidden shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <tr>
                            <th class="px-4 py-3 text-muted small text-uppercase" style="width: 25%;">Khách Hàng</th>
                            <th class="py-3 text-muted small text-uppercase" style="width: 35%;">Chuyên Mục & Nội Dung</th>
                            <th class="py-3 text-muted small text-uppercase text-center" style="width: 15%;">Trạng Thái</th>
                            <th class="py-3 text-muted small text-uppercase text-center" style="width: 15%;">Thời Gian</th>
                            <th class="px-4 py-3 text-muted small text-uppercase text-end" style="width: 10%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if(count($lh_khach_hang) > 0): foreach($lh_khach_hang as $row): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td class="px-4 py-3">
                                <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($row['HoTen']) ?></div>
                                <div class="small text-muted mb-1"><?= htmlspecialchars($row['Email']) ?></div>
                                <?php
if($row['VaiTro'] == 3): ?>
                                    <span class="badge bg-light text-primary border" style="font-size: 0.7rem;">Thành viên</span>
                                <?php
else: ?>
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">Khách vãng lai</span>
                                <?php
endif; ?>
                            </td>
                            <td class="py-3">
                                <span class="fw-bold text-primary d-block mb-1">
                                    <?= htmlspecialchars($row['ChuDe']) ?>
                                </span>
                                <div class="small text-secondary text-truncate" style="max-width: 300px;">
                                    <?= htmlspecialchars($row['NoiDung']) ?>
                                </div>
                            </td>
                            <td class="py-3 text-center">
                                <form method="POST" class="m-0">
                                    <input type="hidden" name="ma_lh" value="<?= $row['MaLH'] ?>">
                                    <input type="hidden" name="btn_capnhat_tt" value="1">
                                    <select name="trang_thai" class="form-select form-select-sm fw-bold border-0 shadow-sm text-center
                                        <?= $row['TrangThai'] == 0 ? 'bg-danger text-white' : ($row['TrangThai'] == 1 ? 'bg-info text-dark' : 'bg-success text-white') ?>" 
                                        onchange="this.form.submit()" style="border-radius: 50px;">
                                        <option value="0" class="bg-white text-dark" <?= $row['TrangThai'] == 0 ? 'selected' : '' ?>>Chờ xử lý</option>
                                        <option value="1" class="bg-white text-dark" <?= $row['TrangThai'] == 1 ? 'selected' : '' ?>>Đang xử lý</option>
                                        <option value="2" class="bg-white text-dark" <?= $row['TrangThai'] == 2 ? 'selected' : '' ?>>Đã hoàn tất</option>
                                    </select>
                                </form>
                            </td>
                            <td class="py-3 text-center">
                                <div class="small fw-medium text-dark"><?= date('d/m/Y', strtotime($row['NgayGui'])) ?></div>
                                <div class="small text-muted"><?= date('H:i', strtotime($row['NgayGui'])) ?></div>
                            </td>
                            <td class="px-4 py-3 text-end">
                                <button class="btn btn-sm btn-light border text-primary rounded-pill px-3 fw-medium" data-bs-toggle="modal" data-bs-target="#modalLH<?= $row['MaLH'] ?>">Đọc</button>
                            </td>
                        </tr>
                        <?php
endforeach; else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="text-muted mb-2"><i data-lucide="inbox" style="width: 40px; height: 40px; opacity: 0.5;"></i></div>
                                <div class="text-muted fw-medium">Không có yêu cầu nào từ Khách hàng.</div>
                            </td>
                        </tr>
                        <?php
endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- VÒNG LẶP MODAL CHI TIẾT (DÙNG CHUNG CHO CẢ 2) -->
<!-- ============================================== -->
<?php
foreach($all_lh as $row): $is_chuvuon = ($row['VaiTro'] == 2); ?>
<div class="modal fade" id="modalLH<?= $row['MaLH'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom px-4 pt-4 pb-3 bg-light rounded-top-4">
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i data-lucide="mail-open" class="<?= $is_chuvuon ? 'text-warning' : 'text-primary' ?>"></i> Chi tiết Yêu cầu #<?= $row['MaLH'] ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="bg-white border rounded-3 p-3 mb-3 shadow-sm">
                    <div class="text-muted small fw-bold mb-1">THÔNG TIN NGƯỜI GỬI:</div>
                    <div class="fw-bold fs-5 text-dark"><?= htmlspecialchars($row['HoTen']) ?></div>
                    <div class="text-primary fw-medium"><?= htmlspecialchars($row['Email']) ?></div>
                    <?php
if($is_chuvuon && !empty($row['TenVuon'])): ?>
                        <div class="text-success small mt-1 fw-bold"><i data-lucide="tractor" style="width:14px" class="me-1 d-inline"></i> <?= htmlspecialchars($row['TenVuon']) ?></div>
                    <?php
endif; ?>
                </div>
                
                <div class="mb-3">
                    <div class="text-muted small fw-bold mb-1">CHUYÊN MỤC YÊU CẦU:</div>
                    <div class="fw-bold fs-6 text-dark border-start border-4 <?= $is_chuvuon ? 'border-warning' : 'border-primary' ?> ps-2"><?= htmlspecialchars($row['ChuDe']) ?></div>
                </div>
                
                <div class="mb-2">
                    <div class="text-muted small fw-bold mb-2">NỘI DUNG CHI TIẾT:</div>
                    <div class="bg-light p-3 rounded-3 border text-dark" style="min-height: 100px; white-space: pre-wrap; line-height: 1.6;"><?= htmlspecialchars($row['NoiDung']) ?></div>
                </div>
            </div>
            <div class="modal-footer px-4 pb-4 pt-3 border-0 bg-light rounded-bottom-4 justify-content-between">
                <form method="POST" class="m-0" onsubmit="return confirm('Bạn có chắc chắn muốn xóa vĩnh viễn tin nhắn này không?');">
                    <input type="hidden" name="ma_lh" value="<?= $row['MaLH'] ?>">
                    <button type="submit" name="btn_xoa_lh" class="btn btn-outline-danger rounded-pill px-4 fw-medium">
                        <i data-lucide="trash" style="width: 16px;" class="mb-1"></i> Xóa tin nhắn
                    </button>
                </form>
                <button type="button" class="btn btn-secondary rounded-pill px-4 fw-medium" data-bs-dismiss="modal">Đóng cửa sổ</button>
            </div>
        </div>
    </div>
</div>
<?php
endforeach; ?>

<!-- SCRIPT XỬ LÝ STYLE CHO TABS -->
<script>
    document.querySelectorAll('#hoTroTabs .nav-link').forEach(tab => {
        tab.addEventListener('click', function() {
            // Xóa màu active của cả 2 tab
            document.getElementById('tab-chuvuon').classList.remove('bg-warning', 'text-dark');
            document.getElementById('tab-khachhang').classList.remove('bg-primary', 'text-white');
            document.getElementById('tab-chuvuon').style.color = '#334155';
            document.getElementById('tab-khachhang').style.color = '#334155';

            // Nếu click tab Chủ Vườn -> tô màu Vàng
            if(this.id === 'tab-chuvuon') {
                this.classList.add('bg-warning', 'text-dark');
            } 
            // Nếu click tab Khách hàng -> tô màu Xanh
            else {
                this.classList.add('bg-primary', 'text-white');
            }
        });
    });
    // Set màu mặc định lúc load trang (Tab Chủ vườn)
    document.getElementById('tab-chuvuon').classList.add('bg-warning', 'text-dark');
</script>
