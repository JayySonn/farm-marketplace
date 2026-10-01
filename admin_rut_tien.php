<?php
// (Lưu ý: Không cần session_start() và require 'Database.php' vì file admin_dashboard.php đã gọi rồi)

// --- LẤY DANH SÁCH THÁNG CHO BỘ LỌC TỪ BẢNG RÚT TIỀN ---
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayYeuCau, '%Y-%m') FROM YeuCauRutTien ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) { array_unshift($danh_sach_thang, $current_m); }

// Tham số tháng hiện tại đang được lọc
$thang_loc = isset($_GET['month']) ? $_GET['month'] : $current_m; 

$sql_time_filter = "";
if ($thang_loc != 'all') {
    $sql_time_filter = " AND DATE_FORMAT(yc.NgayYeuCau, '%Y-%m') = :thang_loc";
}

// --- XỬ LÝ CÁC HÀNH ĐỘNG DUYỆT / TỪ CHỐI (CÓ GIỮ LẠI THÁNG ĐANG LỌC TRÊN URL) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action']; 
    $ma_yc = $_GET['id'];
    
    try {
        if ($action == 'duyet_rut_tien') {
            // Chuyển trạng thái sang 1 (Thành công), ghi lại thời gian xử lý
            $db->prepare("UPDATE YeuCauRutTien SET TrangThai = 1, NgayXuLy = NOW(), GhiChu = 'Đã chuyển khoản thành công' WHERE MaYC = ?")->execute([$ma_yc]);
            $thong_bao = "<div class='alert alert-success'>Đã duyệt yêu cầu rút tiền #RT{$ma_yc}!</div>";
        } elseif ($action == 'tu_choi_rut_tien') {
            // Chuyển trạng thái sang 2 (Từ chối)
            $ly_do = isset($_POST['ly_do_tu_choi']) ? trim($_POST['ly_do_tu_choi']) : 'Thông tin tài khoản không hợp lệ';
            $db->prepare("UPDATE YeuCauRutTien SET TrangThai = 2, NgayXuLy = NOW(), GhiChu = ? WHERE MaYC = ?")->execute([$ly_do, $ma_yc]);
            $thong_bao = "<div class='alert alert-warning'>Đã từ chối yêu cầu rút tiền #RT{$ma_yc}! Tiền đã được hoàn lại vào số dư khả dụng của Chủ vườn.</div>";
        }
    } catch (PDOException $e) { 
        $thong_bao = "<div class='alert alert-danger'>Lỗi hệ thống: " . $e->getMessage() . "</div>"; 
    }
}

// --- LẤY DANH SÁCH YÊU CẦU RÚT TIỀN (ĐÃ ÁP DỤNG BỘ LỌC THÁNG) ---
$query_rut_tien = "SELECT yc.*, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan 
                   FROM YeuCauRutTien yc
                   JOIN NguoiDung nd ON yc.MaND = nd.MaND
                   WHERE 1=1 " . $sql_time_filter . "
                   ORDER BY 
                      CASE WHEN yc.TrangThai = 0 THEN 1 ELSE 2 END, -- Ưu tiên đưa các yêu cầu Đang chờ (0) lên đầu
                      yc.NgayYeuCau DESC";
$stmt_rut_tien = $db->prepare($query_rut_tien);
if ($thang_loc != 'all') {
    $stmt_rut_tien->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
}
$stmt_rut_tien->execute();
$danh_sach_yeu_cau = $stmt_rut_tien->fetchAll(PDO::FETCH_ASSOC);

// --- THỐNG KÊ NHANH (CHỈ TÍNH TRONG THÁNG ĐANG LỌC) ---
$tong_dang_cho = 0; $tong_da_duyet = 0;
foreach($danh_sach_yeu_cau as $yc) {
    if($yc['TrangThai'] == 0) $tong_dang_cho += $yc['SoTien'];
    if($yc['TrangThai'] == 1) $tong_da_duyet += $yc['SoTien'];
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h2 class="fw-bold text-dark mb-1">Quản Lý Yêu Cầu Rút Tiền</h2>
        <p class="text-muted mb-0">Xử lý các yêu cầu rút doanh thu từ Chủ Vườn.</p>
    </div>
    
    <!-- BỘ LỌC KẾ TOÁN -->
    <div class="d-flex align-items-center gap-2 m-0 bg-white px-3 py-2 rounded-pill border shadow-sm">
        <span class="text-muted small fw-bold text-nowrap"><i data-lucide="calendar" style="width: 14px;" class="mb-1 me-1 text-primary"></i>Kế toán:</span>
        <form method="GET" class="m-0">
            <input type="hidden" name="page" value="rut_tien">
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

<!-- THỐNG KÊ NHANH -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="stat-card border-bottom border-warning border-4 bg-warning bg-opacity-10 p-4 rounded-4 position-relative overflow-hidden">
            <div class="position-relative z-1">
                <span class="text-warning fw-bold text-uppercase small"><i data-lucide="hourglass" style="width: 16px;" class="me-1 mb-1"></i> Tổng Tiền Đang Chờ Duyệt</span>
                <h2 class="fw-bold text-dark my-2"><?= number_format($tong_dang_cho, 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Tổng cộng tất cả thời gian' : 'Phát sinh trong tháng lọc' ?></small>
            </div>
            <i data-lucide="clock" class="position-absolute text-warning opacity-25" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card border-bottom border-success border-4 bg-success bg-opacity-10 p-4 rounded-4 position-relative overflow-hidden">
            <div class="position-relative z-1">
                <span class="text-success fw-bold text-uppercase small"><i data-lucide="check-circle-2" style="width: 16px;" class="me-1 mb-1"></i> Tổng Tiền Đã Thanh Toán</span>
                <h2 class="fw-bold text-dark my-2"><?= number_format($tong_da_duyet, 0, ',', '.') ?>đ</h2>
                <small class="text-muted"><?= $thang_loc == 'all' ? 'Tổng cộng tất cả thời gian' : 'Đã duyệt trong tháng lọc' ?></small>
            </div>
            <i data-lucide="check-circle" class="position-absolute text-success opacity-10" style="width: 100px; height: 100px; right: -20px; bottom: -20px;"></i>
        </div>
    </div>
</div>

<!-- BẢNG DANH SÁCH YÊU CẦU RÚT TIỀN -->
<div class="table-container p-0">
    <?php if (count($danh_sach_yeu_cau) > 0): ?>
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th class="py-3 text-uppercase small fw-bold text-muted ps-4">Mã GD & Thời Gian</th>
                <th class="py-3 text-uppercase small fw-bold text-muted">Thông tin Nhà Vườn</th>
                <th class="py-3 text-uppercase small fw-bold text-muted">Tài Khoản Nhận</th>
                <th class="py-3 text-uppercase small fw-bold text-muted text-end">Số Tiền Rút</th>
                <th class="py-3 text-uppercase small fw-bold text-muted text-center pe-4">Trạng Thái / Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($danh_sach_yeu_cau as $yc): ?>
            <tr>
                <td class="ps-4 border-bottom">
                    <div class="fw-bold text-secondary">#RT<?= $yc['MaYC'] ?></div>
                    <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($yc['NgayYeuCau'])) ?></div>
                </td>
                
                <td class="border-bottom">
                    <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($yc['HoTen']) ?></h6>
                    <div class="small text-muted"><i data-lucide="phone" style="width: 12px;"></i> <?= htmlspecialchars($yc['SoDienThoai']) ?></div>
                </td>
                
                <td class="border-bottom">
                    <div class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 text-start">
                        <div class="fw-bold text-uppercase" style="font-size: 0.7rem;"><i data-lucide="landmark" style="width: 12px; margin-bottom: 2px;" class="me-1"></i> <?= htmlspecialchars($yc['NganHang']) ?></div>
                        <div class="fs-6 fw-bold text-dark"><?= htmlspecialchars($yc['SoTaiKhoan']) ?></div>
                    </div>
                </td>
                
                <td class="text-end border-bottom">
                    <h5 class="fw-bold text-success mb-0"><?= number_format($yc['SoTien'], 0, ',', '.') ?>đ</h5>
                </td>
                
                <td class="text-center pe-4 border-bottom">
                    <?php if ($yc['TrangThai'] == 0): ?>
                        <!-- NẾU ĐANG CHỜ DUYỆT -> HIỆN NÚT THAO TÁC (ĐÃ CHÈN THÊM THÁNG ĐANG LỌC VÀO NÚT BẤM) -->
                        <div class="d-flex justify-content-center gap-2">
                            <button class="btn btn-sm btn-outline-danger rounded-pill fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTuChoi<?= $yc['MaYC'] ?>">Từ chối</button>
                            <a href="?page=rut_tien&action=duyet_rut_tien&id=<?= $yc['MaYC'] ?>&month=<?= $thang_loc ?>" class="btn btn-sm btn-success rounded-pill fw-bold px-3 shadow-sm" onclick="return confirm('Xác nhận bạn ĐÃ CHUYỂN KHOẢN số tiền này cho Chủ vườn?');">Đã chuyển khoản</a>
                        </div>
                        
                        <!-- Modal Từ Chối -->
                        <div class="modal fade text-start" id="modalTuChoi<?= $yc['MaYC'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow-lg">
                                    <div class="modal-header border-0 pb-0 mt-3 px-4">
                                        <h5 class="fw-bold text-dark mb-0">Từ Chối Rút Tiền #RT<?= $yc['MaYC'] ?></h5>
                                    </div>
                                    <form action="?page=rut_tien&action=tu_choi_rut_tien&id=<?= $yc['MaYC'] ?>&month=<?= $thang_loc ?>" method="POST">
                                        <div class="modal-body px-4 py-3">
                                            <label class="form-label fw-bold text-dark small">Lý do từ chối (Chủ vườn sẽ nhìn thấy)</label>
                                            <textarea name="ly_do_tu_choi" class="form-control bg-light border-0 rounded-3 p-3" rows="3" placeholder="Ví dụ: Sai số tài khoản ngân hàng, nghi ngờ gian lận..." required></textarea>
                                        </div>
                                        <div class="modal-footer border-0 pt-0 pb-4 px-4">
                                            <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm">Xác Nhận Từ Chối</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($yc['TrangThai'] == 1): ?>
                        <span class="badge bg-success px-3 py-2 rounded-pill"><i data-lucide="check-circle-2" style="width: 14px;" class="mb-1 me-1"></i> Đã thanh toán</span>
                        <div class="small text-muted mt-1"><?= date('d/m/Y H:i', strtotime($yc['NgayXuLy'])) ?></div>
                    <?php elseif ($yc['TrangThai'] == 2): ?>
                        <span class="badge bg-danger px-3 py-2 rounded-pill"><i data-lucide="x-circle" style="width: 14px;" class="mb-1 me-1"></i> Bị từ chối</span>
                        <div class="small text-danger fw-medium mt-1" title="<?= htmlspecialchars($yc['GhiChu']) ?>">Xem lý do</div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="text-center py-5">
            <i data-lucide="landmark" class="text-muted opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
            <h5 class="text-muted fw-bold">Chưa có yêu cầu rút tiền nào trong kỳ kế toán này.</h5>
        </div>
    <?php endif; ?>
</div>