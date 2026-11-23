<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// (Lưu ý: Không cần session_start() và require 'Database.php' vì file admin_dashboard.php đã gọi rồi)

// --- LẤY DANH SÁCH THÁNG CHO BỘ LỌC TỪ BẢNG RÚT TIỀN ---
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayYeuCau, '%Y-%m') FROM yeucauruttien ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) { array_unshift($danh_sach_thang, $current_m); }

// Tham số tháng hiện tại đang được lọc
$thang_loc = isset($_GET['month']) ? $_GET['month'] : $current_m; 

$sql_time_filter = "";
if ($thang_loc != 'all') {
    $sql_time_filter = " AND DATE_FORMAT(yc.NgayYeuCau, '%Y-%m') = :thang_loc";
}

// --- XỬ LÝ CÁC HÀNH ĐỘNG DUYỆT / TỪ CHỐI ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action']; 
    $ma_yc = $_GET['id'];
    
    try {
        if ($action == 'duyet_rut_tien') {
            // Xử lý upload ảnh minh chứng
            $hinh_anh_path = null;
            if (isset($_FILES['anh_minh_chung']) && $_FILES['anh_minh_chung']['error'] == 0) {
                $upload_dir = UPLOADS_PATH . '/bien_lai/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $file_extension = pathinfo($_FILES['anh_minh_chung']['name'], PATHINFO_EXTENSION);
                $new_filename = 'bienlai_RT' . $ma_yc . '_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['anh_minh_chung']['tmp_name'], $target_path)) {
                    $hinh_anh_path = $target_path;
                }
            }

            $ma_giao_dich = isset($_POST['ma_giao_dich']) ? trim($_POST['ma_giao_dich']) : null;

            if ($hinh_anh_path && $ma_giao_dich) {
                // Cập nhật trạng thái = 1, lưu ảnh minh chứng và mã giao dịch
                $db->prepare("UPDATE yeucauruttien SET TrangThai = 1, NgayXuLy = NOW(), GhiChu = 'Đã chuyển khoản thành công', HinhAnhMinhChung = ?, MaGiaoDich = ? WHERE MaYC = ?")->execute([$hinh_anh_path, $ma_giao_dich, $ma_yc]);
                $thong_bao = "<div class='alert alert-success'>Đã duyệt yêu cầu rút tiền #RT{$ma_yc} thành công và lưu minh chứng!</div>";
            } else {
                 $thong_bao = "<div class='alert alert-danger'>Vui lòng cung cấp đầy đủ Mã giao dịch và Ảnh biên lai chuyển tiền!</div>";
            }

        } elseif ($action == 'tu_choi_rut_tien') {
            // Chuyển trạng thái sang 2 (Từ chối)
            $ly_do = isset($_POST['ly_do_tu_choi']) ? trim($_POST['ly_do_tu_choi']) : 'Thông tin tài khoản không hợp lệ';
            $db->prepare("UPDATE yeucauruttien SET TrangThai = 2, NgayXuLy = NOW(), GhiChu = ? WHERE MaYC = ?")->execute([$ly_do, $ma_yc]);
            $thong_bao = "<div class='alert alert-warning'>Đã từ chối yêu cầu rút tiền #RT{$ma_yc}! Tiền đã được hoàn lại vào số dư khả dụng của Chủ vườn.</div>";
        }
    } catch (PDOException $e) { 
        $thong_bao = "<div class='alert alert-danger'>Lỗi hệ thống: " . $e->getMessage() . "</div>"; 
    }
}

// --- LẤY DANH SÁCH YÊU CẦU RÚT TIỀN (ĐÃ ÁP DỤNG BỘ LỌC THÁNG) ---
$query_rut_tien = "SELECT yc.*, nd.HoTen, nd.SoDienThoai, nd.NganHang, nd.SoTaiKhoan 
                   FROM yeucauruttien yc
                   JOIN nguoidung nd ON yc.MaND = nd.MaND
                   WHERE 1=1 " . $sql_time_filter . "
                   ORDER BY 
                      CASE WHEN yc.TrangThai = 0 THEN 1 ELSE 2 END, 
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

// Hàm hỗ trợ format ngân hàng cho VietQR
function formatBankNameForVietQR($bankName) {
    $bankName = strtoupper($bankName);
    // Ánh xạ một số tên ngân hàng phổ biến (Bạn có thể mở rộng danh sách này)
    if (strpos($bankName, 'VIETCOMBANK') !== false || strpos($bankName, 'VCB') !== false) return 'VCB';
    if (strpos($bankName, 'VIETINBANK') !== false) return 'ICB';
    if (strpos($bankName, 'TECHCOMBANK') !== false) return 'TCB';
    if (strpos($bankName, 'MBBANK') !== false || strpos($bankName, 'MB') !== false) return 'MB';
    if (strpos($bankName, 'AGRIBANK') !== false) return 'VBA';
    if (strpos($bankName, 'BIDV') !== false) return 'BIDV';
    // Trả về tên gốc nếu không có trong danh sách ánh xạ, VietQR API sẽ tự cố gắng xử lý
    return $bankName; 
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
    <?php
if (count($danh_sach_yeu_cau) > 0): ?>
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
            <?php
foreach ($danh_sach_yeu_cau as $yc): ?>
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
                    <?php
if ($yc['TrangThai'] == 0): ?>
                        <div class="d-flex justify-content-center gap-2">
                            <button class="btn btn-sm btn-outline-danger rounded-pill fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTuChoi<?= $yc['MaYC'] ?>">Từ chối</button>
                            <!-- NÚT MỚI: MỞ MODAL XỬ LÝ THANH TOÁN QR -->
                            <button class="btn btn-sm btn-success rounded-pill fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalThanhToanQR<?= $yc['MaYC'] ?>"><i data-lucide="qr-code" style="width: 14px; margin-bottom: 2px;" class="me-1"></i> Xử lý & Thanh toán</button>
                        </div>
                        
                        <!-- MODAL TỪ CHỐI -->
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

                        <!-- MODAL THANH TOÁN QR VÀ UPLOAD BIÊN LAI -->
                        <div class="modal fade text-start" id="modalThanhToanQR<?= $yc['MaYC'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow-lg">
                                    <div class="modal-header border-bottom pb-3 pt-4 px-4">
                                        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center"><i data-lucide="qr-code" class="text-success me-2"></i> Thanh Toán Yêu Cầu #RT<?= $yc['MaYC'] ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="?page=rut_tien&action=duyet_rut_tien&id=<?= $yc['MaYC'] ?>&month=<?= $thang_loc ?>" method="POST" enctype="multipart/form-data">
                                        <div class="modal-body p-4">
                                            <div class="row g-4">
                                                <!-- CỘT 1: HIỂN THỊ MÃ QR -->
                                                <div class="col-md-6 text-center border-end">
                                                    <h6 class="fw-bold text-primary mb-3">1. Quét mã thanh toán</h6>
                                                    <p class="small text-muted mb-3">Sử dụng ứng dụng ngân hàng để quét mã QR bên dưới. Số tiền và nội dung sẽ được nhập tự động.</p>
                                                    
                                                    <?php
                                                        $bankCodeQR = formatBankNameForVietQR($yc['NganHang']);
                                                        $accountNumberQR = $yc['SoTaiKhoan'];
                                                        $amountQR = $yc['SoTien'];
                                                        $descriptionQR = "Thanh toan doanh thu yeu cau RT" . $yc['MaYC'];
                                                        // Sử dụng API của VietQR để sinh mã
                                                        $qrUrl = "https://img.vietqr.io/image/{$bankCodeQR}-{$accountNumberQR}-compact2.png?amount={$amountQR}&addInfo=" . urlencode($descriptionQR);
                                                    ?>
                                                    <img src="<?= $qrUrl ?>" alt="Mã VietQR" class="img-fluid rounded-3 border p-2 shadow-sm mb-3" style="max-width: 250px;">
                                                    
                                                    <div class="bg-light p-3 rounded-3 text-start small">
                                                        <div><span class="fw-bold">Ngân hàng:</span> <?= htmlspecialchars($yc['NganHang']) ?></div>
                                                        <div><span class="fw-bold">Số tài khoản:</span> <span class="text-primary fw-bold"><?= htmlspecialchars($yc['SoTaiKhoan']) ?></span></div>
                                                        <div><span class="fw-bold">Số tiền:</span> <span class="text-danger fw-bold fs-6"><?= number_format($yc['SoTien'], 0, ',', '.') ?>đ</span></div>
                                                    </div>
                                                </div>

                                                <!-- CỘT 2: UPLOAD BIÊN LAI VÀ XÁC NHẬN -->
                                                <div class="col-md-6">
                                                    <h6 class="fw-bold text-success mb-3">2. Xác nhận & Lưu biên lai</h6>
                                                    <p class="small text-muted mb-4">Sau khi chuyển khoản thành công, vui lòng nhập mã giao dịch và tải lên hình ảnh biên lai để làm bằng chứng đối soát.</p>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small text-dark">Mã giao dịch (Bắt buộc) <span class="text-danger">*</span></label>
                                                        <input type="text" name="ma_giao_dich" class="form-control fw-bold" placeholder="VD: FT260... hoặc VCB..." required>
                                                    </div>

                                                    <div class="mb-4">
                                                        <label class="form-label fw-bold small text-dark">Hình ảnh Biên lai chuyển tiền <span class="text-danger">*</span></label>
                                                        <input type="file" name="anh_minh_chung" class="form-control" accept="image/*" required>
                                                        <div class="form-text small mt-1">Chấp nhận JPG, PNG. Khuyên dùng ảnh chụp màn hình điện thoại giao dịch thành công.</div>
                                                    </div>
                                                    
                                                    <div class="alert alert-warning py-2 small border-0 bg-warning bg-opacity-10 d-flex align-items-center">
                                                        <i data-lucide="info" style="width: 18px;" class="me-2 text-warning flex-shrink-0"></i>
                                                        Hành động này không thể hoàn tác. Tiền sẽ được trừ vào tài khoản ngân hàng của bạn.
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top p-3 bg-light">
                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Đóng</button>
                                            <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm"><i data-lucide="check" style="width: 18px;" class="me-1"></i> Hoàn Tất Thanh Toán</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php
elseif ($yc['TrangThai'] == 1): ?>
                        <span class="badge bg-success px-3 py-2 rounded-pill"><i data-lucide="check-circle-2" style="width: 14px;" class="mb-1 me-1"></i> Đã thanh toán</span>
                        <div class="small text-muted mt-1 mb-2"><?= date('d/m/Y H:i', strtotime($yc['NgayXuLy'])) ?></div>
                        
                        <!-- HIỂN THỊ THÔNG TIN BIÊN LAI NẾU ĐÃ THANH TOÁN -->
                        <?php
if(!empty($yc['MaGiaoDich'])): ?>
                            <div class="small text-dark font-monospace mb-1">Mã GD: <b><?= htmlspecialchars($yc['MaGiaoDich']) ?></b></div>
                        <?php
endif; ?>
                        
                        <?php
if(!empty($yc['HinhAnhMinhChung'])): ?>
                            <a href="<?= htmlspecialchars($yc['HinhAnhMinhChung']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill mt-1" style="font-size: 0.75rem;">
                                <i data-lucide="file-image" style="width: 12px; margin-bottom: 2px;" class="me-1"></i> Xem biên lai
                            </a>
                        <?php
endif; ?>

                    <?php
elseif ($yc['TrangThai'] == 2): ?>
                        <span class="badge bg-danger px-3 py-2 rounded-pill"><i data-lucide="x-circle" style="width: 14px;" class="mb-1 me-1"></i> Bị từ chối</span>
                        <div class="small text-danger fw-medium mt-1" title="<?= htmlspecialchars($yc['GhiChu']) ?>">Xem lý do</div>
                    <?php
endif; ?>
                </td>
            </tr>
            <?php
endforeach; ?>
        </tbody>
    </table>
    <?php
else: ?>
        <div class="text-center py-5">
            <i data-lucide="landmark" class="text-muted opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
            <h5 class="text-muted fw-bold">Chưa có yêu cầu rút tiền nào trong kỳ kế toán này.</h5>
        </div>
    <?php
endif; ?>
</div>
