<?php
session_start();
require_once 'Database.php';

// Chỉ Chủ vườn mới được phép vào trang này
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 2) {
    echo "<script>alert('Vui lòng đăng nhập bằng tài khoản Chủ vườn!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$thong_bao = "";

// 1. TỰ ĐỘNG TẠO BẢNG YÊU CẦU RÚT TIỀN (CHỐNG LỖI SQL)
try {
    $db->exec("CREATE TABLE IF NOT EXISTS YeuCauRutTien (
        MaYC INT AUTO_INCREMENT PRIMARY KEY,
        MaND INT NOT NULL,
        SoTien INT NOT NULL,
        TrangThai INT DEFAULT 0 COMMENT '0: Chờ duyệt, 1: Thành công, 2: Từ chối',
        NgayYeuCau DATETIME DEFAULT CURRENT_TIMESTAMP,
        NgayXuLy DATETIME NULL,
        GhiChu TEXT
    )");
} catch (PDOException $e) {}

// 2. LẤY THÔNG TIN NGÂN HÀNG
$stmt_nd = $db->prepare("SELECT NganHang, SoTaiKhoan FROM NguoiDung WHERE MaND = ?");
$stmt_nd->execute([$user_id]);
$info_nd = $stmt_nd->fetch(PDO::FETCH_ASSOC);
$co_stk = (!empty(trim($info_nd['NganHang'] ?? '')) && !empty(trim($info_nd['SoTaiKhoan'] ?? '')));

// --- LẤY DANH SÁCH THÁNG/NĂM ĐỂ LÀM BỘ LỌC KẾ TOÁN ---
$stmt_thang = $db->prepare("
    SELECT ThangNam FROM (
        SELECT DATE_FORMAT(dh.NgayDat, '%Y-%m') as ThangNam FROM DonHang dh JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS WHERE ns.MaNongDan = ?
        UNION
        SELECT DATE_FORMAT(NgayYeuCau, '%Y-%m') as ThangNam FROM YeuCauRutTien WHERE MaND = ?
    ) AS BangThang WHERE ThangNam IS NOT NULL ORDER BY ThangNam DESC
");
$stmt_thang->execute([$user_id, $user_id]);
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);

// Mặc định chọn Tháng hiện tại, đảm bảo tháng hiện tại luôn có trong danh sách
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) { array_unshift($danh_sach_thang, $current_m); }
$thang_loc = isset($_GET['month']) ? $_GET['month'] : $current_m; 


// ============================================================================
// PHẦN A: TÍNH TOÁN "SỐ DƯ KHẢ DỤNG" (LUÔN LÀ TỔNG CỦA TẤT CẢ THỜI GIAN)
// ============================================================================
$stmt_dt_all = $db->prepare("SELECT SUM(ctdh.SoLuong * ctdh.DonGia) as TienKhachTra, SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhi, SUM(ctdh.TienSànBù) as TongBuFlashSale FROM ChiTietDonHang ctdh JOIN DonHang dh ON ctdh.MaDH = dh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS LEFT JOIN DanhMuc dm ON ns.MaDM = dm.MaDM WHERE dh.TrangThai = 3 AND ns.MaNongDan = ?");
$stmt_dt_all->execute([$user_id]);
$row_dt_all = $stmt_dt_all->fetch(PDO::FETCH_ASSOC);

$stmt_vc_all = $db->prepare("SELECT dh.MaDH, dh.SoTienDuocGiam FROM DonHang dh JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS WHERE dh.TrangThai = 3 AND ns.MaNongDan = ? AND dh.SoTienDuocGiam > 0 GROUP BY dh.MaDH, dh.SoTienDuocGiam");
$stmt_vc_all->execute([$user_id]);
$tong_bu_voucher_all = 0; while($vc = $stmt_vc_all->fetch(PDO::FETCH_ASSOC)){ $tong_bu_voucher_all += $vc['SoTienDuocGiam']; }

$stmt_rut_all = $db->prepare("SELECT TrangThai, SUM(SoTien) as TongTien FROM YeuCauRutTien WHERE MaND = ? GROUP BY TrangThai");
$stmt_rut_all->execute([$user_id]);
$tong_dang_cho_all = 0; $tong_da_rut_all = 0;
while($row = $stmt_rut_all->fetch(PDO::FETCH_ASSOC)) {
    if($row['TrangThai'] == 0) $tong_dang_cho_all = $row['TongTien'];
    elseif($row['TrangThai'] == 1) $tong_da_rut_all = $row['TongTien'];
}

$tien_khach_thuc_tra_all = ($row_dt_all['TienKhachTra'] ?? 0) - $tong_bu_voucher_all;
$tong_san_bu_all = ($row_dt_all['TongBuFlashSale'] ?? 0) + $tong_bu_voucher_all;
$tong_thu_nhap_all = ($tien_khach_thuc_tra_all + $tong_san_bu_all) - ($row_dt_all['TongPhi'] ?? 0);

// ĐÂY LÀ SỐ TIỀN THẬT TRONG VÍ CỦA CHỦ VƯỜN (KHÔNG BAO GIỜ BỊ LỌC THEO THÁNG)
$so_du_kha_dung = $tong_thu_nhap_all - $tong_da_rut_all - $tong_dang_cho_all;


// ============================================================================
// XỬ LÝ LỆNH RÚT TIỀN (SỬ DỤNG SỐ DƯ TẤT CẢ THỜI GIAN ĐỂ XÁC NHẬN)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['rut_tien'])) {
    $so_tien_rut = isset($_POST['so_tien_rut']) ? (int)str_replace(['.', ','], '', $_POST['so_tien_rut']) : 0;
    
    if (!$co_stk) {
        $thong_bao = "<div class='alert alert-danger'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Vui lòng cập nhật số tài khoản ngân hàng trong Hồ sơ trước khi rút tiền!</div>";
    } elseif ($so_tien_rut < 50000) {
        $thong_bao = "<div class='alert alert-warning'><i data-lucide='info' class='me-2 d-inline'></i> Số tiền rút tối thiểu là 50.000đ!</div>";
    } elseif ($so_tien_rut > $so_du_kha_dung) {
        $thong_bao = "<div class='alert alert-danger'><i data-lucide='x-circle' class='me-2 d-inline'></i> Số dư khả dụng không đủ!</div>";
    } else {
        try {
            $stmt_insert = $db->prepare("INSERT INTO YeuCauRutTien (MaND, SoTien, TrangThai) VALUES (?, ?, 0)");
            $stmt_insert->execute([$user_id, $so_tien_rut]);
            $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Đã gửi yêu cầu rút <b>".number_format($so_tien_rut, 0, ',', '.')."đ</b> thành công! Vui lòng chờ Admin xử lý.</div>";
            $so_du_kha_dung -= $so_tien_rut; // Trừ hiển thị Số dư khả dụng ngay lập tức
        } catch (PDOException $e) { $thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>"; }
    }
}


// ============================================================================
// PHẦN B: TÍNH TOÁN CÁC CON SỐ THỐNG KÊ (BỊ LỌC THEO THÁNG ĐỂ BÁO CÁO)
// ============================================================================
$sql_time_dh = ""; $sql_time_yc = "";
if ($thang_loc != 'all') {
    $sql_time_dh = " AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang_loc";
    $sql_time_yc = " AND DATE_FORMAT(NgayYeuCau, '%Y-%m') = :thang_loc";
}

// Doanh thu (Đã lọc)
$q_dt_loc = "SELECT SUM(ctdh.SoLuong * ctdh.DonGia) as TienKhachTra, SUM(((ctdh.SoLuong * ctdh.DonGia) + ctdh.TienSànBù) * (IFNULL(dm.HoaHong, 0) / 100)) as TongPhi, SUM(ctdh.TienSànBù) as TongBuFlashSale FROM ChiTietDonHang ctdh JOIN DonHang dh ON ctdh.MaDH = dh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS LEFT JOIN DanhMuc dm ON ns.MaDM = dm.MaDM WHERE dh.TrangThai = 3 AND ns.MaNongDan = :user_id" . $sql_time_dh;
$stmt_dt_loc = $db->prepare($q_dt_loc);
$stmt_dt_loc->bindValue(':user_id', $user_id, PDO::PARAM_INT);
if($thang_loc != 'all') $stmt_dt_loc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_dt_loc->execute();
$row_dt_loc = $stmt_dt_loc->fetch(PDO::FETCH_ASSOC);

// Voucher (Đã lọc)
$q_vc_loc = "SELECT dh.MaDH, dh.SoTienDuocGiam FROM DonHang dh JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH JOIN NongSan ns ON ctdh.MaNS = ns.MaNS WHERE dh.TrangThai = 3 AND ns.MaNongDan = :user_id AND dh.SoTienDuocGiam > 0" . $sql_time_dh . " GROUP BY dh.MaDH, dh.SoTienDuocGiam";
$stmt_vc_loc = $db->prepare($q_vc_loc);
$stmt_vc_loc->bindValue(':user_id', $user_id, PDO::PARAM_INT);
if($thang_loc != 'all') $stmt_vc_loc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_vc_loc->execute();
$tong_bu_voucher_loc = 0; while($vc = $stmt_vc_loc->fetch(PDO::FETCH_ASSOC)){ $tong_bu_voucher_loc += $vc['SoTienDuocGiam']; }

// Rút tiền (Đã lọc)
$q_rut_loc = "SELECT TrangThai, SUM(SoTien) as TongTien FROM YeuCauRutTien WHERE MaND = :user_id" . $sql_time_yc . " GROUP BY TrangThai";
$stmt_rut_loc = $db->prepare($q_rut_loc);
$stmt_rut_loc->bindValue(':user_id', $user_id, PDO::PARAM_INT);
if($thang_loc != 'all') $stmt_rut_loc->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_rut_loc->execute();
$tong_dang_cho_loc = 0; $tong_da_rut_loc = 0;
while($row = $stmt_rut_loc->fetch(PDO::FETCH_ASSOC)) {
    if($row['TrangThai'] == 0) $tong_dang_cho_loc = $row['TongTien'];
    elseif($row['TrangThai'] == 1) $tong_da_rut_loc = $row['TongTien'];
}

$tien_khach_thuc_tra_loc = ($row_dt_loc['TienKhachTra'] ?? 0) - $tong_bu_voucher_loc;
$tong_san_bu_loc = ($row_dt_loc['TongBuFlashSale'] ?? 0) + $tong_bu_voucher_loc;
$tong_thu_nhap_loc = ($tien_khach_thuc_tra_loc + $tong_san_bu_loc) - ($row_dt_loc['TongPhi'] ?? 0);

// Lấy danh sách lịch sử (Đã lọc theo tháng)
$q_ls = "SELECT * FROM YeuCauRutTien WHERE MaND = :user_id" . $sql_time_yc . " ORDER BY MaYC DESC";
$stmt_ls = $db->prepare($q_ls);
$stmt_ls->bindValue(':user_id', $user_id, PDO::PARAM_INT);
if($thang_loc != 'all') $stmt_ls->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_ls->execute();
$lich_su = $stmt_ls->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<style>
    .seller-panel { background: rgba(255, 255, 255, 0.95); border-radius: 1.5rem; padding: 2.5rem; box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
    .wallet-card { background: linear-gradient(135deg, #10b981 0%, #047857 100%); color: white; border-radius: 1.5rem; padding: 2rem; position: relative; overflow: hidden; box-shadow: 0 15px 30px rgba(16, 185, 129, 0.3); }
    .wallet-card::after { content: ''; position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .wallet-card::before { content: ''; position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .stat-box { border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1.5rem; text-align: center; }
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <div class="seller-panel">
        
        <!-- HEADER CỦA VÍ & BỘ LỌC KẾ TOÁN -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom gap-3">
            <h2 class="fw-bold text-dark mb-0 d-flex align-items-center gap-3">
                <div class="bg-success rounded-circle p-2 shadow-sm d-flex align-items-center justify-content-center"><i data-lucide="wallet" class="text-white" style="width: 24px; height: 24px;"></i></div>
                Ví Doanh Thu Chủ Vườn
            </h2>
            
            <form method="GET" class="d-flex align-items-center gap-2 m-0 bg-light px-3 py-1 rounded-pill border">
                <span class="text-muted small fw-bold text-nowrap"><i data-lucide="calendar" style="width: 14px;" class="mb-1 me-1 text-success"></i>Kế toán:</span>
                <select name="month" class="form-select form-select-sm border-0 bg-transparent fw-bold text-success shadow-none cursor-pointer" onchange="this.form.submit()" style="min-width: 130px;">
                    <option value="all" <?= $thang_loc == 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
                    <?php foreach($danh_sach_thang as $thang): ?>
                        <?php 
                            $parts = explode('-', $thang); 
                            $label = "Tháng " . $parts[1] . " / " . $parts[0];
                            $hien_thi = ($thang == date('Y-m')) ? $label . " (Hiện tại)" : $label;
                        ?>
                        <option value="<?= $thang ?>" <?= $thang_loc == $thang ? 'selected' : '' ?>><?= $hien_thi ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?= $thong_bao ?>

        <div class="row g-4 mb-5">
            <!-- THẺ VÍ CHÍNH (KHÔNG BỊ LỌC THEO THÁNG) -->
            <div class="col-lg-5">
                <div class="wallet-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="text-white text-opacity-75 fw-bold text-uppercase small"><i data-lucide="coins" style="width: 16px;" class="me-1 mb-1"></i> Số dư khả dụng</span>
                            <i data-lucide="badge-check" style="width: 24px; color: #fbbf24;"></i>
                        </div>
                        <h1 class="fw-bold text-white mb-0" style="font-size: 2.5rem;"><?= number_format($so_du_kha_dung, 0, ',', '.') ?>đ</h1>
                    </div>
                    
                    <div class="mt-4 pt-4 border-top border-light border-opacity-25 d-flex justify-content-between align-items-center relative z-1">
                        <div>
                            <?php if ($co_stk): ?>
                                <span class="d-block small text-white text-opacity-75">Tài khoản nhận:</span>
                                <span class="fw-bold fs-6"><?= htmlspecialchars($info_nd['NganHang']) ?> (<?= htmlspecialchars($info_nd['SoTaiKhoan']) ?>)</span>
                            <?php else: ?>
                                <span class="badge bg-danger text-white">Chưa cập nhật tài khoản</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($co_stk): ?>
                            <button class="btn btn-light rounded-pill px-4 fw-bold text-success shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRutTien">Rút Tiền</button>
                        <?php else: ?>
                            <a href="cap_nhat_ho_so.php" class="btn btn-warning rounded-pill px-4 fw-bold text-dark shadow-sm">Cập nhật ngay</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- THỐNG KÊ PHỤ (SẼ TỰ ĐỘNG CẬP NHẬT KHI CHỦ VƯỜN ĐỔI THÁNG LỌC) -->
            <div class="col-lg-7">
                <div class="row g-3 h-100">
                    <div class="col-sm-6">
                        <div class="stat-box h-100 d-flex flex-column justify-content-center">
                            <div class="text-muted small fw-bold text-uppercase mb-2"><i data-lucide="hourglass" style="width:14px;"></i> <?= $thang_loc == 'all' ? 'Tổng Đang chờ duyệt' : 'Yêu cầu rút tháng này' ?></div>
                            <h3 class="fw-bold text-warning mb-0"><?= number_format($tong_dang_cho_loc, 0, ',', '.') ?>đ</h3>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="stat-box h-100 d-flex flex-column justify-content-center">
                            <div class="text-muted small fw-bold text-uppercase mb-2"><i data-lucide="check-circle-2" style="width:14px;"></i> <?= $thang_loc == 'all' ? 'Tổng Đã rút thành công' : 'Đã chuyển khoản kỳ này' ?></div>
                            <h3 class="fw-bold text-primary mb-0"><?= number_format($tong_da_rut_loc, 0, ',', '.') ?>đ</h3>
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <div class="stat-box d-flex justify-content-between align-items-center bg-light">
                            <span class="text-muted fw-bold"><?= $thang_loc == 'all' ? 'Tổng doanh thu lũy kế (Đã trừ phí):' : 'Doanh thu trong kỳ (Đã trừ phí):' ?></span>
                            <span class="fs-4 fw-bold text-dark"><?= number_format($tong_thu_nhap_loc, 0, ',', '.') ?>đ</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BẢNG LỊCH SỬ (SẼ TỰ ĐỘNG CẬP NHẬT KHI ĐỔI THÁNG) -->
        <h4 class="fw-bold text-dark mb-3"><i data-lucide="history" class="me-2 text-success"></i> Lịch Sử Lệnh Rút Tiền</h4>
        
        <div class="table-responsive bg-white border rounded-4 overflow-hidden shadow-sm">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="py-3 ps-4 text-muted small fw-bold">Mã GD</th>
                        <th class="py-3 text-muted small fw-bold">Thời Gian</th>
                        <th class="py-3 text-muted small fw-bold text-end">Số Tiền Rút</th>
                        <th class="py-3 text-muted small fw-bold text-center">Trạng Thái</th>
                        <th class="py-3 text-muted small fw-bold pe-4">Ghi Chú từ Sàn</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($lich_su) > 0): ?>
                        <?php foreach($lich_su as $ls): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-secondary">#RT<?= $ls['MaYC'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($ls['NgayYeuCau'])) ?></td>
                            <td class="text-end fw-bold text-dark fs-5"><?= number_format($ls['SoTien'], 0, ',', '.') ?>đ</td>
                            <td class="text-center">
                                <?php if($ls['TrangThai'] == 0): ?><span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Đang chờ xử lý</span>
                                <?php elseif($ls['TrangThai'] == 1): ?><span class="badge bg-success px-3 py-2 rounded-pill">Đã chuyển khoản</span>
                                <?php else: ?><span class="badge bg-danger px-3 py-2 rounded-pill">Bị từ chối</span><?php endif; ?>
                            </td>
                            <td class="pe-4 text-muted small"><?= htmlspecialchars($ls['GhiChu'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted"><i data-lucide="inbox" style="width: 48px; height: 48px;" class="opacity-25 mb-3 d-block mx-auto"></i>Chưa có giao dịch rút tiền nào trong kỳ này.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL YÊU CẦU RÚT TIỀN -->
<div class="modal fade" id="modalRutTien" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0 mt-3 px-4 text-center d-block">
                <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex p-3 mb-3"><i data-lucide="landmark" style="width: 32px; height: 32px;"></i></div>
                <h4 class="fw-bold text-dark mb-1">Tạo Yêu Cầu Rút Tiền</h4>
                <p class="text-muted small">Tiền sẽ được chuyển về tài khoản <b><?= htmlspecialchars($info_nd['NganHang'] ?? '') ?></b> của bạn trong 24h.</p>
            </div>
            <form action="" method="POST">
                <div class="modal-body px-4 py-2">
                    <label class="form-label fw-bold text-dark">Số tiền muốn rút (VNĐ)</label>
                    <div class="input-group mb-3">
                        <input type="number" name="so_tien_rut" class="form-control bg-light border-0 rounded-start-3 p-3 fs-4 fw-bold text-success" min="50000" max="<?= $so_du_kha_dung ?>" step="1" value="<?= $so_du_kha_dung ?>" required>
                        <span class="input-group-text bg-light border-0 rounded-end-3 fw-bold text-muted">đ</span>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Tối thiểu: 50.000đ</span>
                        <span class="text-success fw-bold">Tối đa: <?= number_format($so_du_kha_dung, 0, ',', '.') ?>đ</span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-3 pb-4 px-4">
                    <input type="hidden" name="rut_tien" value="1">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">Xác Nhận Rút Tiền</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script>lucide.createIcons();</script>