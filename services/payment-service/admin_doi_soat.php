<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// --- TỰ ĐỘNG THÊM CỘT VÀO DATABASE NẾU CHƯA CÓ ---
// ĐÃ SỬA: Tách riêng từng lệnh try-catch để không bị nhảy qua khi trùng cột
$alter_queries = [
    "ALTER TABLE nguoidung ADD COLUMN NganHang VARCHAR(100) NULL",
    "ALTER TABLE nguoidung ADD COLUMN SoTaiKhoan VARCHAR(50) NULL",
    "ALTER TABLE donhang ADD COLUMN MaGiaoDich_VNPay VARCHAR(100) DEFAULT NULL",
    "ALTER TABLE donhang ADD COLUMN NganHang_VNPay VARCHAR(50) DEFAULT NULL",
    "ALTER TABLE donhang ADD COLUMN TrangThaiThanhToan TINYINT(1) DEFAULT 0"
];
foreach ($alter_queries as $q) {
    try { $db->exec($q); } catch(PDOException $e) {}
}

// --- KHỞI TẠO CÁC BIẾN ĐIỀU HƯỚNG & PHÂN TRANG ---
$limit = 10; // Số dòng trên 1 trang
$p_vnpay = isset($_GET['p_vnpay']) ? max(1, intval($_GET['p_vnpay'])) : 1;
$p_vuon = isset($_GET['p_vuon']) ? max(1, intval($_GET['p_vuon'])) : 1;
$tab_active = isset($_GET['tab']) ? $_GET['tab'] : 'khach_hang'; // Mặc định mở tab Khách Hàng

// Lấy danh sách tháng
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayDat, '%Y-%m') FROM donhang WHERE TrangThai = 3 OR TrangThaiThanhToan = 1 ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) { array_unshift($danh_sach_thang, $current_m); }
$thang_loc = isset($_GET['month']) ? $_GET['month'] : $current_m; 

$sql_time_filter = "";
if ($thang_loc != 'all') {
    $sql_time_filter = " AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang_loc";
}

// ==========================================
// PHẦN 1: BÁO CÁO TỔNG QUAN THEO THÁNG ĐƯỢC CHỌN (CHỈ TÍNH ĐƠN HOÀN THÀNH)
// ==========================================
$tong_san_bu_trong_thang = 0;
$tong_hoa_hong_trong_thang = 0;

$q_bc = "SELECT SUM(ctdh.TienSànBù) as TongBuFlashSale, 
                SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhi 
         FROM chitietdonhang ctdh 
         JOIN donhang dh ON ctdh.MaDH = dh.MaDH 
         JOIN nongsan ns ON ctdh.MaNS = ns.MaNS 
         LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
         WHERE dh.TrangThai = 3" . $sql_time_filter;
$stmt_bc = $db->prepare($q_bc);
if ($thang_loc != 'all') $stmt_bc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_bc->execute();
$row_bc = $stmt_bc->fetch(PDO::FETCH_ASSOC);
$tong_san_bu_trong_thang += $row_bc['TongBuFlashSale'];
$tong_hoa_hong_trong_thang += $row_bc['TongPhi'];

$q_vc = "SELECT dh.MaDH, dh.SoTienDuocGiam FROM donhang dh WHERE dh.TrangThai = 3 AND dh.SoTienDuocGiam > 0" . $sql_time_filter . " GROUP BY dh.MaDH, dh.SoTienDuocGiam";
$stmt_vc = $db->prepare($q_vc);
if ($thang_loc != 'all') $stmt_vc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_vc->execute();
while($vc = $stmt_vc->fetch(PDO::FETCH_ASSOC)){ $tong_san_bu_trong_thang += $vc['SoTienDuocGiam']; }

// ==========================================
// PHẦN 2: TÍNH TOÁN CÔNG NỢ PHẢI TRẢ & PHÂN TRANG (MẢNG)
// ==========================================
$query_ds = "SELECT nd.MaND, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan,
                    SUM(ctdh.SoLuong * ctdh.DonGia) as TienKhachTra,
                    SUM(ctdh.TienSànBù) as TongTienSanBuFlashSale,
                    SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhiSan
             FROM chitietdonhang ctdh
             JOIN donhang dh ON ctdh.MaDH = dh.MaDH
             JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
             JOIN nguoidung nd ON ns.MaNongDan = nd.MaND
             LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM
             WHERE dh.TrangThai = 3 AND nd.VaiTro = 2
             GROUP BY nd.MaND, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan
             ORDER BY TienKhachTra DESC";
$stmt_ds = $db->query($query_ds);
$danh_sach_doi_soat = $stmt_ds->fetchAll(PDO::FETCH_ASSOC);

$danh_sach_hien_thi = [];
$tong_san_dang_no_tat_ca = 0;

foreach ($danh_sach_doi_soat as $cv) {
    $ma_nd = $cv['MaND'];
    $q_vc_all = "SELECT dh.MaDH, dh.SoTienDuocGiam FROM donhang dh JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH JOIN nongsan ns ON ctdh.MaNS = ns.MaNS WHERE dh.TrangThai = 3 AND ns.MaNongDan = ? AND dh.SoTienDuocGiam > 0 GROUP BY dh.MaDH, dh.SoTienDuocGiam";
    $stmt_vc_all = $db->prepare($q_vc_all);
    $stmt_vc_all->execute([$ma_nd]);
    $tong_bu_voucher_all = 0; while($vc = $stmt_vc_all->fetch(PDO::FETCH_ASSOC)){ $tong_bu_voucher_all += $vc['SoTienDuocGiam']; }
    
    $tien_khach_thuc_tra = $cv['TienKhachTra'] - $tong_bu_voucher_all; 
    $cv['TienKhachThucTra'] = $tien_khach_thuc_tra;
    $cv['TongTatCaSanBu'] = $cv['TongTienSanBuFlashSale'] + $tong_bu_voucher_all;
    
    $stmt_rut = $db->prepare("SELECT SUM(SoTien) FROM yeucauruttien WHERE MaND = ? AND TrangThai IN (0, 1)");
    $stmt_rut->execute([$ma_nd]);
    $tien_da_rut_va_cho = $stmt_rut->fetchColumn() ?: 0;
    
    $so_du_chua_thanh_toan = ($tien_khach_thuc_tra + $cv['TongTatCaSanBu']) - $cv['TongPhiSan'] - $tien_da_rut_va_cho;
    $cv['SoTienChuyenKhoan'] = $so_du_chua_thanh_toan;
    
    if ($so_du_chua_thanh_toan > 0) {
        $tong_san_dang_no_tat_ca += $so_du_chua_thanh_toan;
        $danh_sach_hien_thi[] = $cv;
    }
}
// Logic phân trang mảng Công Nợ
$total_vuon = count($danh_sach_hien_thi);
$total_pages_vuon = ceil($total_vuon / $limit);
$offset_vuon = ($p_vuon - 1) * $limit;
$danh_sach_hien_thi_paged = array_slice($danh_sach_hien_thi, $offset_vuon, $limit);

// ==========================================
// PHẦN 3: LẤY DỮ LIỆU ĐỐI SOÁT VNPAY & PHÂN TRANG (SQL)
// ==========================================
$stmt_tong_vnpay = $db->prepare("SELECT COUNT(MaDH) as SoDon, SUM(TongTien) as TongTien FROM donhang dh WHERE PhuongThucThanhToan LIKE '%VNPAY%' AND TrangThaiThanhToan = 1 $sql_time_filter");
if ($thang_loc != 'all') $stmt_tong_vnpay->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_tong_vnpay->execute();
$tong_quan_vnpay = $stmt_tong_vnpay->fetch(PDO::FETCH_ASSOC);

// Logic phân trang SQL VNPay
$total_vnpay = $tong_quan_vnpay['SoDon'] ?? 0;
$total_pages_vnpay = ceil($total_vnpay / $limit);
$offset_vnpay = ($p_vnpay - 1) * $limit;

$query_vnpay = "SELECT dh.MaDH, dh.TongTien, dh.NgayDat, dh.MaGiaoDich_VNPay, dh.NganHang_VNPay, 
                       nd_khach.HoTen as TenKhachHang, nd_khach.SoDienThoai,
                       GROUP_CONCAT(CONCAT(ns.TenNS, ' (x', ctdh.SoLuong, ')') SEPARATOR ', ') as ChiTietSanPham,
                       GROUP_CONCAT(DISTINCT nd_vuon.HoTen SEPARATOR ', ') as DanhSachChuVuon
                FROM donhang dh
                JOIN nguoidung nd_khach ON dh.MaNguoiMua = nd_khach.MaND
                JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                JOIN nguoidung nd_vuon ON ns.MaNongDan = nd_vuon.MaND
                WHERE dh.PhuongThucThanhToan LIKE '%VNPAY%' AND dh.TrangThaiThanhToan = 1 $sql_time_filter
                GROUP BY dh.MaDH, dh.TongTien, dh.NgayDat, dh.MaGiaoDich_VNPay, dh.NganHang_VNPay, nd_khach.HoTen, nd_khach.SoDienThoai
                ORDER BY dh.NgayDat DESC
                LIMIT :limit OFFSET :offset";
$stmt_vnpay = $db->prepare($query_vnpay);
if ($thang_loc != 'all') $stmt_vnpay->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_vnpay->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt_vnpay->bindValue(':offset', $offset_vnpay, PDO::PARAM_INT);
$stmt_vnpay->execute();
$danh_sach_vnpay = $stmt_vnpay->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .hover-translate-y { transition: transform 0.3s ease; }
    .hover-translate-y:hover { transform: translateY(-5px); }
    
    /* STYLE CHO TABS CHUYỂN ĐỔI */
    .custom-tabs { border-bottom: 2px solid #e2e8f0; margin-bottom: 1.5rem; gap: 1rem; }
    .custom-tabs .nav-item .nav-link { color: #64748b; font-weight: 700; border-radius: 0; padding: 1rem 1.5rem; border-bottom: 3px solid transparent; background: transparent; transition: all 0.3s; }
    .custom-tabs .nav-item .nav-link:hover { color: #10b981; background: #f8fafc; }
    .custom-tabs .nav-item .nav-link.active { color: #10b981; border-bottom: 3px solid #10b981; }
    
    /* STYLE CHO PHÂN TRANG */
    .pagination .page-link { color: #10b981; border: none; font-weight: 600; background-color: transparent; }
    .pagination .page-item.active .page-link { background-color: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; }
    .pagination .page-link:hover { background-color: rgba(16, 185, 129, 0.1); color: #059669; border-radius: 50%; }
    .pagination .page-item.disabled .page-link { color: #94a3b8; background: transparent; }
</style>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 animate-fade-up">
    <div>
        <h2 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
            <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle d-flex align-items-center justify-content-center">
                <i data-lucide="scale" style="width: 24px; height: 24px;"></i>
            </div>
            Đối Soát & Dòng Tiền Sàn
        </h2>
        <p class="text-muted mb-0 ms-1">Theo dõi doanh thu, dòng tiền VNPay đổ về Sàn và công nợ với Chủ Vườn.</p>
    </div>
    
    <div class="d-flex align-items-center gap-2 m-0 bg-white px-3 py-2 rounded-pill border shadow-sm">
        <span class="text-muted small fw-bold text-nowrap"><i data-lucide="calendar" style="width: 14px;" class="mb-1 me-1 text-primary"></i>Kế toán:</span>
        <form method="GET" class="m-0" id="filterForm">
            <input type="hidden" name="page" value="doi_soat">
            <input type="hidden" name="tab" id="current_tab_input" value="<?= $tab_active ?>">
            <select name="month" class="form-select form-select-sm border-0 bg-transparent fw-bold text-primary shadow-none cursor-pointer" onchange="document.getElementById('filterForm').submit()" style="min-width: 130px;">
                <option value="all" <?= $thang_loc == 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
                <?php
foreach($danh_sach_thang as $thang): ?>
                    <?php
                        $parts = explode('-', $thang); 
                        $hien_thi = "Tháng " . $parts[1] . " / " . $parts[0] . ($thang == date('Y-m') ? " (Hiện tại)" : "");
                    ?>
                    <option value="<?= $thang ?>" <?= $thang_loc == $thang ? 'selected' : '' ?>><?= $hien_thi ?></option>
                <?php
endforeach; ?>
            </select>
        </form>
    </div>
</div>

<!-- BÁO CÁO DOANH THU SÀN THEO THÁNG -->
<div class="row g-4 mb-4 animate-fade-up" style="animation-delay: 0.1s;">
    <div class="col-md-4">
        <div class="stat-card bg-primary bg-opacity-10 border border-primary border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden transition-all hover-translate-y">
            <div class="position-relative z-1">
                <span class="text-primary fw-bold text-uppercase small"><i data-lucide="banknote" style="width: 16px;" class="me-1"></i> Sàn Lãi (Phí Hoa Hồng)</span>
                <h2 class="fw-bold text-dark my-2">+<?= number_format(abs($tong_hoa_hong_trong_thang), 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Lợi nhuận tất cả thời gian' : 'Lợi nhuận phát sinh trong tháng' ?></small>
            </div>
            <i data-lucide="trending-up" class="position-absolute text-primary opacity-10" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card bg-danger bg-opacity-10 border border-danger border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden transition-all hover-translate-y">
            <div class="position-relative z-1">
                <span class="text-danger fw-bold text-uppercase small"><i data-lucide="zap" style="width: 16px;" class="me-1"></i> Sàn Bù Lỗ (Sale/Voucher)</span>
                <h2 class="fw-bold text-dark my-2">-<?= number_format(abs($tong_san_bu_trong_thang), 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Chi phí tất cả thời gian' : 'Chi phí trợ giá trong tháng' ?></small>
            </div>
            <i data-lucide="trending-down" class="position-absolute text-danger opacity-10" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card bg-success bg-opacity-10 border border-success border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden transition-all hover-translate-y">
            <div class="position-relative z-1">
                <span class="text-success fw-bold text-uppercase small"><i data-lucide="wallet" style="width: 16px;" class="me-1"></i> Tổng Sàn Đang Nợ Nhà Vườn</span>
                <h2 class="fw-bold text-dark my-2"><?= number_format($tong_san_dang_no_tat_ca, 0, ',', '.') ?>đ</h2>
                <small class="text-muted text-success fw-medium">Tiền thực tế Sàn đang nợ chưa trả (Chỉ hiển thị tất cả thời gian)</small>
            </div>
        </div>
    </div>
</div>

<!-- ================= TABS CHUYỂN ĐỔI ================= -->
<div class="bg-white rounded-4 shadow-sm p-4 animate-fade-up" style="animation-delay: 0.2s;">
    <ul class="nav nav-pills custom-tabs" id="doiSoatTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $tab_active == 'khach_hang' ? 'active' : '' ?>" id="tab-khachhang" data-bs-toggle="pill" data-bs-target="#content-khachhang" type="button" role="tab" onclick="updateTabUrl('khach_hang')">
                <i data-lucide="arrow-down-to-line" style="width: 18px;" class="me-2 mb-1"></i> Dòng Tiền VNPay (Khách Hàng)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $tab_active == 'chu_vuon' ? 'active' : '' ?>" id="tab-chuvuon" data-bs-toggle="pill" data-bs-target="#content-chuvuon" type="button" role="tab" onclick="updateTabUrl('chu_vuon')">
                <i data-lucide="arrow-up-from-line" style="width: 18px;" class="me-2 mb-1"></i> Công Nợ Cần Thanh Toán (Chủ Vườn)
            </button>
        </li>
    </ul>

    <div class="tab-content" id="doiSoatTabsContent">
        
        <!-- ================= TAB 1: KHÁCH HÀNG (VNPAY) ================= -->
        <div class="tab-pane fade <?= $tab_active == 'khach_hang' ? 'show active' : '' ?>" id="content-khachhang" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted fw-bold">Tổng cộng: <span class="text-info"><?= $tong_quan_vnpay['SoDon'] ?? 0 ?> giao dịch</span> (+<?= number_format($tong_quan_vnpay['TongTien'] ?? 0, 0, ',', '.') ?>đ)</span>
            </div>
            <div class="table-responsive border rounded-3 mb-3">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.95rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 text-muted fw-bold ps-4">Chi tiết giao dịch</th>
                            <th class="py-3 text-muted fw-bold text-end pe-4">Ngân hàng & Số tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if(count($danh_sach_vnpay) > 0): ?>
                            <?php
foreach($danh_sach_vnpay as $gd): ?>
                            <tr>
                                <td class="py-3 ps-4">
                                    <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($gd['TenKhachHang']) ?> <span class="text-muted fw-normal">(Đơn #<?= $gd['MaDH'] ?>)</span></div>
                                    <div class="small text-muted mb-1"><i data-lucide="shopping-bag" style="width: 14px; margin-bottom: 2px;" class="text-success"></i> <?= htmlspecialchars($gd['ChiTietSanPham']) ?></div>
                                    <div class="small text-muted mb-2"><i data-lucide="store" style="width: 14px; margin-bottom: 2px;" class="text-warning"></i> Vườn: <span class="fw-medium text-dark"><?= htmlspecialchars($gd['DanhSachChuVuon']) ?></span></div>
                                    
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="text-muted small"><i data-lucide="hash" style="width: 14px;"></i> GD: <span class="text-info fw-bold font-monospace"><?= htmlspecialchars($gd['MaGiaoDich_VNPay'] ?? 'N/A') ?></span></div>
                                        <div class="text-muted small"><i data-lucide="calendar" style="width: 14px;"></i> <?= date('d/m H:i', strtotime($gd['NgayDat'])) ?></div>
                                    </div>
                                </td>
                                <td class="text-end py-3 pe-4">
                                    <div class="fw-bold text-success fs-5 mb-2">+<?= number_format($gd['TongTien'], 0, ',', '.') ?>đ</div>
                                    <span class="badge bg-light text-dark border px-3 py-2 rounded-2 fw-bold shadow-sm"><?= htmlspecialchars($gd['NganHang_VNPay'] ?? 'VNPAY') ?></span>
                                </td>
                            </tr>
                            <?php
endforeach; ?>
                        <?php
else: ?>
                            <tr><td colspan="2" class="text-center py-5"><i data-lucide="search-x" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i><h6 class="text-muted fw-bold">Chưa có giao dịch VNPay nào trong tháng này.</h6></td></tr>
                        <?php
endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PHÂN TRANG VNPAY -->
            <?php
if ($total_pages_vnpay > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mb-0">
                        <li class="page-item <?= ($p_vnpay <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-4 me-2" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=khach_hang&p_vnpay=<?= $p_vnpay - 1 ?>&p_vuon=<?= $p_vuon ?>">Trước</a>
                        </li>
                        <?php
for($i = 1; $i <= $total_pages_vnpay; $i++): ?>
                            <li class="page-item <?= ($p_vnpay == $i) ? 'active' : '' ?>">
                                <a class="page-link mx-1" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=khach_hang&p_vnpay=<?= $i ?>&p_vuon=<?= $p_vuon ?>"><?= $i ?></a>
                            </li>
                        <?php
endfor; ?>
                        <li class="page-item <?= ($p_vnpay >= $total_pages_vnpay) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-4 ms-2" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=khach_hang&p_vnpay=<?= $p_vnpay + 1 ?>&p_vuon=<?= $p_vuon ?>">Sau</a>
                        </li>
                    </ul>
                </nav>
            <?php
endif; ?>
        </div>

        <!-- ================= TAB 2: CHỦ VƯỜN (CÔNG NỢ) ================= -->
        <div class="tab-pane fade <?= $tab_active == 'chu_vuon' ? 'show active' : '' ?>" id="content-chuvuon" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted fw-bold">Sàn đang nợ: <span class="text-success"><?= $total_vuon ?> nhà vườn</span></span>
            </div>
            <div class="table-responsive border rounded-3 mb-3">
                <?php
if (count($danh_sach_hien_thi_paged) > 0): ?>
                <table class="table table-hover align-middle mb-0" style="font-size: 0.95rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 text-muted fw-bold ps-4">Nhà Vườn</th>
                            <th class="py-3 text-muted fw-bold text-end">Chi tiết nợ</th>
                            <th class="py-3 text-success fw-bold text-end pe-4 bg-success bg-opacity-10">Cần trả</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
foreach ($danh_sach_hien_thi_paged as $ds): ?>
                        <tr>
                            <td class="py-3 ps-4 border-bottom">
                                <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($ds['HoTen']) ?></div>
                                <?php
if (!empty($ds['SoTaiKhoan']) && !empty($ds['NganHang'])): ?>
                                    <div class="text-primary small fw-medium"><?= htmlspecialchars($ds['NganHang']) ?>: <?= htmlspecialchars($ds['SoTaiKhoan']) ?></div>
                                <?php
else: ?>
                                    <div class="text-danger small fw-bold">Chưa cập nhật Số tài khoản</div>
                                <?php
endif; ?>
                            </td>
                            <td class="text-end py-3 border-bottom">
                                <div class="small mb-1"><span class="text-muted">Khách thanh toán & Sàn bù lỗ:</span> <span class="fw-bold text-dark"><?= number_format($ds['TienKhachThucTra'] + abs($ds['TongTatCaSanBu']), 0, ',', '.') ?>đ</span></div>
                                <div class="small"><span class="text-muted">Phí sàn:</span> <span class="fw-bold text-danger">-<?= number_format(abs($ds['TongPhiSan']), 0, ',', '.') ?>đ</span></div>
                            </td>
                            <td class="text-end py-3 fw-bold fs-5 text-success pe-4 bg-success bg-opacity-10 border-bottom border-success border-opacity-25">
                                <?= number_format($ds['SoTienChuyenKhoan'], 0, ',', '.') ?>đ
                            </td>
                        </tr>
                        <?php
endforeach; ?>
                    </tbody>
                </table>
                <?php
else: ?>
                    <div class="text-center py-5 h-100 d-flex flex-column justify-content-center">
                        <i data-lucide="check-circle" class="text-success opacity-50 mb-3 mx-auto" style="width: 48px; height: 48px;"></i>
                        <h6 class="text-muted fw-bold">Hiện tại Sàn không nợ bất kỳ Chủ vườn nào!</h6>
                    </div>
                <?php
endif; ?>
            </div>

            <!-- PHÂN TRANG CÔNG NỢ -->
            <?php
if ($total_pages_vuon > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mb-0">
                        <li class="page-item <?= ($p_vuon <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-4 me-2" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=chu_vuon&p_vnpay=<?= $p_vnpay ?>&p_vuon=<?= $p_vuon - 1 ?>">Trước</a>
                        </li>
                        <?php
for($i = 1; $i <= $total_pages_vuon; $i++): ?>
                            <li class="page-item <?= ($p_vuon == $i) ? 'active' : '' ?>">
                                <a class="page-link mx-1" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=chu_vuon&p_vnpay=<?= $p_vnpay ?>&p_vuon=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php
endfor; ?>
                        <li class="page-item <?= ($p_vuon >= $total_pages_vuon) ? 'disabled' : '' ?>">
                            <a class="page-link rounded-pill px-4 ms-2" href="?page=doi_soat&month=<?= $thang_loc ?>&tab=chu_vuon&p_vnpay=<?= $p_vnpay ?>&p_vuon=<?= $p_vuon + 1 ?>">Sau</a>
                        </li>
                    </ul>
                </nav>
            <?php
endif; ?>
        </div>
    </div>
</div>

<script>
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    
    // JS thay đổi URL ngầm khi bấm Tab để F5 không bị mất trang hiện tại
    function updateTabUrl(tabName) {
        document.getElementById('current_tab_input').value = tabName;
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }
</script>
