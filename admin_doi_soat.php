<?php
// (Lưu ý: Không cần session_start() và require 'Database.php' vì file admin_dashboard.php đã gọi rồi)

// --- TỰ ĐỘNG THÊM CỘT VÀO DATABASE NẾU CHƯA CÓ ---
try {
    $db->exec("ALTER TABLE NguoiDung ADD COLUMN NganHang VARCHAR(100) NULL");
    $db->exec("ALTER TABLE NguoiDung ADD COLUMN SoTaiKhoan VARCHAR(50) NULL");
} catch(PDOException $e) {} 

// LẤY DANH SÁCH THÁNG CHO BỘ LỌC
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayDat, '%Y-%m') FROM DonHang WHERE TrangThai = 3 ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) { array_unshift($danh_sach_thang, $current_m); }
$thang_loc = isset($_GET['month']) ? $_GET['month'] : $current_m; 

$sql_time_filter = "";
if ($thang_loc != 'all') {
    $sql_time_filter = " AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang_loc";
}

// ==========================================
// PHẦN 1: BÁO CÁO TỔNG QUAN THEO THÁNG ĐƯỢC CHỌN
// ==========================================
$tong_san_bu_trong_thang = 0;
$tong_hoa_hong_trong_thang = 0;

// Tính tiền bù Flash Sale & Hoa Hồng Sàn
$q_bc = "SELECT SUM(ctdh.TienSànBù) as TongBuFlashSale, 
                SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhi 
         FROM ChiTietDonHang ctdh 
         JOIN DonHang dh ON ctdh.MaDH = dh.MaDH 
         JOIN NongSan ns ON ctdh.MaNS = ns.MaNS 
         LEFT JOIN DanhMuc dm ON ns.MaDM = dm.MaDM 
         WHERE dh.TrangThai = 3" . $sql_time_filter;
$stmt_bc = $db->prepare($q_bc);
if ($thang_loc != 'all') $stmt_bc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_bc->execute();
$row_bc = $stmt_bc->fetch(PDO::FETCH_ASSOC);
$tong_san_bu_trong_thang += $row_bc['TongBuFlashSale'];
$tong_hoa_hong_trong_thang += $row_bc['TongPhi'];

// Tính tiền bù Voucher
$q_vc = "SELECT dh.MaDH, dh.SoTienDuocGiam FROM DonHang dh WHERE dh.TrangThai = 3 AND dh.SoTienDuocGiam > 0" . $sql_time_filter . " GROUP BY dh.MaDH, dh.SoTienDuocGiam";
$stmt_vc = $db->prepare($q_vc);
if ($thang_loc != 'all') $stmt_vc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_vc->execute();
while($vc = $stmt_vc->fetch(PDO::FETCH_ASSOC)){ $tong_san_bu_trong_thang += $vc['SoTienDuocGiam']; }


// ==========================================
// PHẦN 2: TÍNH TOÁN CÔNG NỢ PHẢI TRẢ (LUÔN LÀ TẤT CẢ THỜI GIAN ĐỂ CHỐT SỐ DƯ)
// ==========================================
$query_ds = "SELECT nd.MaND, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan,
                    SUM(ctdh.SoLuong * ctdh.DonGia) as TienKhachTra,
                    SUM(ctdh.TienSànBù) as TongTienSanBuFlashSale,
                    SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhiSan
             FROM ChiTietDonHang ctdh
             JOIN DonHang dh ON ctdh.MaDH = dh.MaDH
             JOIN NongSan ns ON ctdh.MaNS = ns.MaNS
             JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND
             LEFT JOIN DanhMuc dm ON ns.MaDM = dm.MaDM
             WHERE dh.TrangThai = 3 AND nd.VaiTro = 2
             GROUP BY nd.MaND, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan
             ORDER BY TienKhachTra DESC";
$stmt_ds = $db->query($query_ds);
$danh_sach_doi_soat = $stmt_ds->fetchAll(PDO::FETCH_ASSOC);

// Mảng lưu trữ kết quả cuối cùng để hiển thị (loại bỏ những người có số dư = 0)
$danh_sach_hien_thi = [];
$tong_san_dang_no_tat_ca = 0;

foreach ($danh_sach_doi_soat as $key => $cv) {
    $ma_nd = $cv['MaND'];
    $q_vc_all = "SELECT dh.MaDH, dh.SoTienDuocGiam FROM DonHang dh JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS WHERE dh.TrangThai = 3 AND ns.MaNongDan = ? AND dh.SoTienDuocGiam > 0 GROUP BY dh.MaDH, dh.SoTienDuocGiam";
    $stmt_vc_all = $db->prepare($q_vc_all);
    $stmt_vc_all->execute([$ma_nd]);
    $tong_bu_voucher_all = 0; while($vc = $stmt_vc_all->fetch(PDO::FETCH_ASSOC)){ $tong_bu_voucher_all += $vc['SoTienDuocGiam']; }
    
    // Tính tiền khách thực trả & Sàn bù lỗ
    $tien_khach_thuc_tra = $cv['TienKhachTra'] - $tong_bu_voucher_all; 
    $cv['TienKhachThucTra'] = $tien_khach_thuc_tra;
    $cv['TongTienSanBuVoucher'] = $tong_bu_voucher_all;
    $cv['TongTatCaSanBu'] = $cv['TongTienSanBuFlashSale'] + $tong_bu_voucher_all;
    
    // TÍNH TỔNG TIỀN CHỦ VƯỜN ĐÃ RÚT VÀ ĐANG CHỜ DUYỆT (Để trừ đi khỏi Công nợ)
    $stmt_rut = $db->prepare("SELECT SUM(SoTien) FROM YeuCauRutTien WHERE MaND = ? AND TrangThai IN (0, 1)");
    $stmt_rut->execute([$ma_nd]);
    $tien_da_rut_va_cho = $stmt_rut->fetchColumn() ?: 0;
    
    // CHỐT CÔNG NỢ PHẢI TRẢ (Số dư)
    $so_du_chua_thanh_toan = ($tien_khach_thuc_tra + $cv['TongTatCaSanBu']) - $cv['TongPhiSan'] - $tien_da_rut_va_cho;
    $cv['SoTienChuyenKhoan'] = $so_du_chua_thanh_toan;
    
    // Chỉ hiển thị những Nhà vườn Sàn CÒN NỢ TIỀN (Số dư > 0)
    if ($so_du_chua_thanh_toan > 0) {
        $tong_san_dang_no_tat_ca += $so_du_chua_thanh_toan;
        $danh_sach_hien_thi[] = $cv;
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold text-dark mb-1">Đối Soát & Dòng Tiền Sàn</h2>
        <p class="text-muted mb-0">Theo dõi doanh thu Sàn và số tiền cần thanh toán cho các Chủ Vườn.</p>
    </div>
    
    <div class="d-flex align-items-center gap-2 m-0 bg-white px-3 py-2 rounded-pill border shadow-sm">
        <span class="text-muted small fw-bold text-nowrap"><i data-lucide="calendar" style="width: 14px;" class="mb-1 me-1 text-primary"></i>Kế toán:</span>
        <form method="GET" class="m-0">
            <input type="hidden" name="page" value="doi_soat">
            <select name="month" class="form-select form-select-sm border-0 bg-transparent fw-bold text-primary shadow-none cursor-pointer" onchange="this.form.submit()" style="min-width: 130px;">
                <option value="all" <?= $thang_loc == 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
                <?php foreach($danh_sach_thang as $thang): ?>
                    <?php 
                        $parts = explode('-', $thang); 
                        $hien_thi = "Tháng " . $parts[1] . " / " . $parts[0] . ($thang == date('Y-m') ? " (Hiện tại)" : "");
                    ?>
                    <option value="<?= $thang ?>" <?= $thang_loc == $thang ? 'selected' : '' ?>><?= $hien_thi ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>

<!-- BÁO CÁO DOANH THU SÀN THEO THÁNG -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card bg-primary bg-opacity-10 border border-primary border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden">
            <div class="position-relative z-1">
                <span class="text-primary fw-bold text-uppercase small"><i data-lucide="banknote" style="width: 16px;" class="me-1"></i> Sàn Lãi (Phí Hoa Hồng)</span>
                <!-- ĐÃ FIX: Dùng abs() để loại bỏ dấu trừ dư thừa -->
                <h2 class="fw-bold text-dark my-2">+<?= number_format(abs($tong_hoa_hong_trong_thang), 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Lợi nhuận tất cả thời gian' : 'Lợi nhuận phát sinh trong tháng' ?></small>
            </div>
            <i data-lucide="trending-up" class="position-absolute text-primary opacity-10" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card bg-danger bg-opacity-10 border border-danger border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden">
            <div class="position-relative z-1">
                <span class="text-danger fw-bold text-uppercase small"><i data-lucide="zap" style="width: 16px;" class="me-1"></i> Sàn Bù Lỗ (Sale/Voucher)</span>
                <!-- ĐÃ FIX: Dùng abs() để loại bỏ dấu trừ dư thừa -->
                <h2 class="fw-bold text-dark my-2">-<?= number_format(abs($tong_san_bu_trong_thang), 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Chi phí tất cả thời gian' : 'Chi phí trợ giá trong tháng' ?></small>
            </div>
            <i data-lucide="trending-down" class="position-absolute text-danger opacity-10" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card bg-success bg-opacity-10 border border-success border-opacity-25 h-100 p-4 rounded-4 position-relative overflow-hidden">
            <div class="position-relative z-1">
                <span class="text-success fw-bold text-uppercase small"><i data-lucide="wallet" style="width: 16px;" class="me-1"></i> Tổng Sàn Đang Nợ Nhà Vườn</span>
                <h2 class="fw-bold text-dark my-2"><?= number_format($tong_san_dang_no_tat_ca, 0, ',', '.') ?>đ</h2>
                <small class="text-muted text-success fw-medium">Tiền thực tế Sàn đang nợ chưa trả (Chỉ hiển thị tất cả thời gian)</small>
            </div>
        </div>
    </div>
</div>

<h4 class="fw-bold text-dark mb-3"><i data-lucide="users" class="me-2 text-primary"></i> Công Nợ Cần Thanh Toán</h4>

<div class="table-container p-0">
    <?php if (count($danh_sach_hien_thi) > 0): ?>
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th class="py-3 text-uppercase small fw-bold text-muted ps-4">Thông tin Nhà Vườn</th>
                <th class="py-3 text-uppercase small fw-bold text-muted text-end">Khách Thực Trả (A)</th>
                <th class="py-3 text-uppercase small fw-bold text-muted text-end">Sàn Bù Lỗ (B)</th>
                <th class="py-3 text-uppercase small fw-bold text-muted text-end">Sàn Trừ Phí (C)</th>
                <th class="py-3 text-uppercase small fw-bold text-success text-end pe-4 bg-success bg-opacity-10">Sàn Còn Nợ (Chưa Rút)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($danh_sach_hien_thi as $ds): ?>
            <tr>
                <td class="ps-4 py-4 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 45px; height: 45px;"><i data-lucide="store" class="text-secondary"></i></div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($ds['HoTen']) ?></h6>
                            <div class="small text-muted mb-1"><i data-lucide="phone" style="width: 12px;"></i> <?= htmlspecialchars($ds['SoDienThoai']) ?></div>
                            
                            <?php if (!empty($ds['SoTaiKhoan']) && !empty($ds['NganHang'])): ?>
                                <div class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 mt-1 px-3 py-2">
                                    <i data-lucide="credit-card" style="width: 14px; margin-bottom: 2px;" class="me-1"></i> 
                                    <b><?= htmlspecialchars($ds['NganHang']) ?>:</b> <?= htmlspecialchars($ds['SoTaiKhoan']) ?>
                                </div>
                            <?php else: ?>
                                <div class="badge bg-light text-danger border border-danger border-opacity-25 mt-1">
                                    <i data-lucide="alert-circle" style="width: 12px; margin-bottom: 2px;"></i> Chưa cập nhật STK
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                
                <td class="text-end fw-bold text-dark border-bottom">
                    <?= number_format($ds['TienKhachThucTra'], 0, ',', '.') ?>đ
                    <div class="small text-muted fw-normal mt-1">(Tổng cộng)</div>
                </td>
                
                <td class="text-end border-bottom">
                    <!-- ĐÃ FIX: abs() để tránh lỗi dấu -->
                    <div class="text-warning fw-bold">+<?= number_format(abs($ds['TongTatCaSanBu']), 0, ',', '.') ?>đ</div>
                    <div class="small text-muted" style="font-size: 0.75rem; margin-top: 4px;">
                        FS: <span class="text-dark fw-medium"><?= number_format(abs($ds['TongTienSanBuFlashSale']), 0, ',', '.') ?>đ</span><br>
                        VC: <span class="text-dark fw-medium"><?= number_format(abs($ds['TongTienSanBuVoucher']), 0, ',', '.') ?>đ</span>
                    </div>
                </td>
                
                <td class="text-end text-danger fw-bold border-bottom">
                    <!-- ĐÃ FIX: abs() để tránh lỗi dấu -->
                    -<?= number_format(abs($ds['TongPhiSan']), 0, ',', '.') ?>đ
                </td>
                
                <td class="text-end fw-bold fs-5 text-success pe-4 bg-success bg-opacity-10 border-bottom border-success border-opacity-25">
                    <?= number_format($ds['SoTienChuyenKhoan'], 0, ',', '.') ?>đ
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="text-center py-5">
            <i data-lucide="check-circle" class="text-success opacity-50 mb-3" style="width: 64px; height: 64px;"></i>
            <h5 class="text-muted fw-bold">Hiện tại Sàn không nợ bất kỳ Chủ vườn nào!</h5>
        </div>
    <?php endif; ?>
</div>