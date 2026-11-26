<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// Không cần session_start() hay check Admin vì đã chạy qua admin_dashboard.php

// 1. LẤY DANH SÁCH NHÀ VƯỜN ĐỂ HIỂN THỊ TRONG DROPDOWN GỬI THÔNG BÁO
// ĐÃ SỬA: NguoiDung -> nguoidung
$stmt_nv = $db->query("SELECT MaND, HoTen FROM nguoidung WHERE VaiTro = 2 ORDER BY HoTen ASC");
$danh_sach_nha_vuon = $stmt_nv->fetchAll(PDO::FETCH_ASSOC);

// 2. XỬ LÝ CÁC HÀNH ĐỘNG CỦA ADMIN (GỬI, XÓA)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // HÀNH ĐỘNG: GỬI THÔNG BÁO MỚI
    if ($action == 'gui_thong_bao') {
        $nguoi_nhan = $_POST['nguoi_nhan']; // 'all' hoặc MaND
        $tieu_de = trim($_POST['tieu_de']);
        $noi_dung = trim($_POST['noi_dung']);
        $loai_tb = $_POST['loai_tb']; // success, warning, danger, info
        $lien_ket = trim($_POST['lien_ket']);
        
        if (!empty($tieu_de) && !empty($noi_dung)) {
            try {
                if ($nguoi_nhan == 'all') {
                    // Gửi cho TẤT CẢ nhà vườn
                    // ĐÃ SỬA: ThongBao -> thongbao
                    $stmt_insert = $db->prepare("INSERT INTO thongbao (MaND, TieuDe, NoiDung, LoaiTB, LienKet) VALUES (?, ?, ?, ?, ?)");
                    foreach ($danh_sach_nha_vuon as $nv) {
                        $stmt_insert->execute([$nv['MaND'], $tieu_de, $noi_dung, $loai_tb, $lien_ket]);
                    }
                    $thong_bao = "<div class='alert alert-success'>Đã gửi thông báo đến <b>TẤT CẢ (".count($danh_sach_nha_vuon).")</b> Chủ vườn!</div>";
                } else {
                    // Gửi cho 1 người
                    // ĐÃ SỬA: ThongBao -> thongbao
                    $db->prepare("INSERT INTO thongbao (MaND, TieuDe, NoiDung, LoaiTB, LienKet) VALUES (?, ?, ?, ?, ?)")
                       ->execute([$nguoi_nhan, $tieu_de, $noi_dung, $loai_tb, $lien_ket]);
                    $thong_bao = "<div class='alert alert-success'>Gửi thông báo cá nhân thành công!</div>";
                }
            } catch(Exception $e) { $thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>"; }
        }
    }
}

// XỬ LÝ XÓA BẰNG NÚT BẤM (GET)
if (isset($_GET['action'])) {
    try {
        if ($_GET['action'] == 'xoa_mot' && isset($_GET['id'])) {
            // ĐÃ SỬA: ThongBao -> thongbao
            $db->prepare("DELETE FROM thongbao WHERE MaTB = ?")->execute([$_GET['id']]);
            $thong_bao = "<div class='alert alert-success'>Đã xóa 1 thông báo!</div>";
        } elseif ($_GET['action'] == 'xoa_cu') {
            // DỌN DẸP: Xóa các thông báo đã gửi cách đây HƠN 30 NGÀY
            // ĐÃ SỬA: ThongBao -> thongbao
            $stmt_del = $db->query("DELETE FROM thongbao WHERE NgayTao < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $count_del = $stmt_del->rowCount();
            $thong_bao = "<div class='alert alert-success'>Đã dọn dẹp sạch sẽ <b>{$count_del}</b> thông báo cũ hơn 30 ngày!</div>";
        } elseif ($_GET['action'] == 'xoa_tat_ca') {
            // ĐÃ SỬA: ThongBao -> thongbao
            $db->query("DELETE FROM thongbao");
            $thong_bao = "<div class='alert alert-warning'>Đã xóa TOÀN BỘ thông báo trong hệ thống!</div>";
        }
    } catch(Exception $e) {}
}

// 3. LẤY LỊCH SỬ THÔNG BÁO ĐỂ HIỂN THỊ LÊN BẢNG
// ĐÃ SỬA: ThongBao -> thongbao, NguoiDung -> nguoidung
$stmt_history = $db->query("
    SELECT tb.*, nd.HoTen as NguoiNhan 
    FROM thongbao tb 
    JOIN nguoidung nd ON tb.MaND = nd.MaND 
    ORDER BY tb.MaTB DESC LIMIT 50
");
$lich_su_tb = $stmt_history->fetchAll(PDO::FETCH_ASSOC);

// Đếm tổng số thông báo đang có
// ĐÃ SỬA: ThongBao -> thongbao
$tong_tb = $db->query("SELECT COUNT(*) FROM thongbao")->fetchColumn();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Hệ Thống Thông Báo</h2>
        <p class="text-muted mb-0">Quản lý và phát đi thông báo đến các Chủ vườn.</p>
    </div>
    
    <div class="d-flex gap-2">
        <a href="?page=thong_bao&action=xoa_cu" class="btn btn-outline-warning rounded-pill fw-bold bg-white text-warning shadow-sm" onclick="return confirm('Hệ thống sẽ xóa tất cả thông báo được tạo cách đây hơn 30 ngày. Tiếp tục?');">
            <i data-lucide="trash-2" style="width: 16px;" class="mb-1"></i> Dọn dẹp tin >30 ngày
        </a>
        <a href="?page=thong_bao&action=xoa_tat_ca" class="btn btn-outline-danger rounded-pill fw-bold bg-white text-danger shadow-sm" onclick="return confirm('CẢNH BÁO: Hành động này sẽ xóa SẠCH SẼ toàn bộ thông báo của tất cả nhà vườn. Bạn có chắc chắn?');">
            <i data-lucide="alert-octagon" style="width: 16px;" class="mb-1"></i> Xóa tất cả (<?= $tong_tb ?>)
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- CỘT TRÁI: FORM GỬI THÔNG BÁO -->
    <div class="col-lg-5">
        <div class="bg-white p-4 rounded-4 shadow-sm border border-light">
            <div class="d-flex align-items-center gap-2 mb-4 pb-3 border-bottom">
                <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle"><i data-lucide="send"></i></div>
                <h5 class="fw-bold text-dark mb-0">Soạn Thông Báo Mới</h5>
            </div>
            
            <form action="?page=thong_bao" method="POST">
                <input type="hidden" name="action" value="gui_thong_bao">
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Người nhận</label>
                    <select name="nguoi_nhan" class="form-select bg-light border-0 py-2">
                        <option value="all" class="fw-bold text-primary">📣 GỬI CHO TẤT CẢ CHỦ VƯỜN</option>
                        <optgroup label="Hoặc chọn 1 người cụ thể:">
                            <?php
foreach($danh_sach_nha_vuon as $nv): ?>
                                <option value="<?= $nv['MaND'] ?>"><?= htmlspecialchars($nv['HoTen']) ?></option>
                            <?php
endforeach; ?>
                        </optgroup>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Loại Thông Báo (Màu sắc)</label>
                    <div class="d-flex gap-3">
                        <div class="form-check border p-2 rounded-3 flex-fill text-center cursor-pointer bg-info bg-opacity-10 border-info text-info">
                            <input class="form-check-input float-none ms-0 me-1" type="radio" name="loai_tb" value="info" id="r_info" checked>
                            <label class="form-check-label fw-bold cursor-pointer" for="r_info">Bình thường</label>
                        </div>
                        <div class="form-check border p-2 rounded-3 flex-fill text-center cursor-pointer bg-warning bg-opacity-10 border-warning text-warning">
                            <input class="form-check-input float-none ms-0 me-1" type="radio" name="loai_tb" value="warning" id="r_warn">
                            <label class="form-check-label fw-bold cursor-pointer" for="r_warn">Cảnh báo</label>
                        </div>
                        <div class="form-check border p-2 rounded-3 flex-fill text-center cursor-pointer bg-danger bg-opacity-10 border-danger text-danger">
                            <input class="form-check-input float-none ms-0 me-1" type="radio" name="loai_tb" value="danger" id="r_dan">
                            <label class="form-check-label fw-bold cursor-pointer" for="r_dan">Quan trọng</label>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Tiêu đề</label>
                    <input type="text" name="tieu_de" class="form-control bg-light border-0 py-2 fw-bold" placeholder="VD: Nông Sản Việt chuẩn bị nghỉ Tết..." required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted text-uppercase">Nội dung chi tiết</label>
                    <textarea name="noi_dung" class="form-control bg-light border-0 py-2" rows="4" placeholder="Viết chi tiết thông báo vào đây..." required></textarea>
                </div>
                
                <!-- ĐÃ NÂNG CẤP: MENU XỔ XUỐNG DỄ HIỂU CHO ADMIN -->
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Điều hướng (Khi Chủ vườn bấm vào thông báo)</label>
                    <select name="lien_ket" class="form-select bg-light border-0 py-2 fw-medium text-dark">
                        <option value="">-- Chỉ đọc (Không chuyển trang) --</option>
                        <option value="vi_chu_vuon.php">🔗 Mở trang: Ví Doanh Thu</option>
                        <option value="quan_ly_don_hang.php">🔗 Mở trang: Quản Lý Đơn Hàng</option>
                        <option value="quan_ly_san_pham.php">🔗 Mở trang: Quản Lý Sản Phẩm của tôi</option>
                        <option value="cap_nhat_ho_so.php">🔗 Mở trang: Hồ Sơ Nhà Vườn (Cập nhật STK Ngân hàng)</option>
                        <option value="them_nongsan.php">🔗 Mở trang: Đăng Bán Nông Sản Mới</option>
                        <option value="index.php">🔗 Mở trang: Trang Chủ Sàn</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill py-2 shadow-sm d-flex align-items-center justify-content-center gap-2">
                    <i data-lucide="paperclip" style="width: 18px;"></i> Phát Thông Báo Ngay
                </button>
            </form>
        </div>
    </div>
    
    <!-- CỘT PHẢI: LỊCH SỬ THÔNG BÁO -->
    <div class="col-lg-7">
        <div class="bg-white p-0 rounded-4 shadow-sm border border-light overflow-hidden">
            <div class="p-4 border-bottom bg-light bg-opacity-50">
                <h5 class="fw-bold text-dark mb-0 d-flex justify-content-between">
                    <span>Lịch Sử Gửi (50 tin gần nhất)</span>
                    <span class="badge bg-secondary rounded-pill"><?= count($lich_su_tb) ?></span>
                </h5>
            </div>
            
            <div class="table-responsive" style="max-height: 600px;">
                <?php
if(count($lich_su_tb) > 0): ?>
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light sticky-top">
                        <tr>
                            <th class="ps-4">Nội Dung</th>
                            <th>Người Nhận</th>
                            <th class="text-center pe-4">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
foreach($lich_su_tb as $tb): 
                            $bg = 'bg-info'; if($tb['LoaiTB'] == 'warning') $bg = 'bg-warning'; elseif($tb['LoaiTB'] == 'danger') $bg = 'bg-danger';
                        ?>
                        <tr>
                            <td class="ps-4 py-3 border-bottom">
                                <div class="d-flex align-items-start gap-2">
                                    <div class="<?= $bg ?> rounded-circle mt-1" style="width: 8px; height: 8px; flex-shrink: 0;"></div>
                                    <div>
                                        <div class="fw-bold text-dark mb-1 lh-sm"><?= htmlspecialchars($tb['TieuDe']) ?></div>
                                        <div class="small text-muted mb-1 text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($tb['NoiDung']) ?>"><?= htmlspecialchars($tb['NoiDung']) ?></div>
                                        <div class="small text-muted" style="font-size: 0.7rem;"><i data-lucide="clock" style="width: 10px; margin-bottom: 2px;"></i> <?= date('H:i d/m/Y', strtotime($tb['NgayTao'])) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="border-bottom">
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($tb['NguoiNhan']) ?></span><br>
                                <?php
if($tb['TrangThaiDoc'] == 1): ?>
                                    <span class="small text-success fw-bold" style="font-size: 0.7rem;"><i data-lucide="check-check" style="width: 12px; margin-bottom: 2px;"></i> Đã xem</span>
                                <?php
else: ?>
                                    <span class="small text-secondary" style="font-size: 0.7rem;">Chưa xem</span>
                                <?php
endif; ?>
                            </td>
                            <td class="text-center pe-4 border-bottom">
                                <a href="?page=thong_bao&action=xoa_mot&id=<?= $tb['MaTB'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Xóa thông báo này khỏi hộp thư của người nhận?');">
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
                        <i data-lucide="inbox" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-muted mb-0">Chưa có thông báo nào được gửi.</p>
                    </div>
                <?php
endif; ?>
            </div>
        </div>
    </div>
</div>
