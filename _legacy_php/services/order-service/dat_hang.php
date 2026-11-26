<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Chỉ cho phép Khách hàng (VaiTro = 3) đặt hàng
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 3) {
    echo "<script>alert('Vui lòng đăng nhập với tài khoản Khách hàng để mua nông sản!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Tự động thêm cột PhiVanChuyen vào Database nếu chưa có
try {
    $db->exec("ALTER TABLE donhang ADD COLUMN PhiVanChuyen INT DEFAULT 0");
} catch(PDOException $e) {}

$thong_bao = "";
$dat_hang_thanh_cong = false;
$ma_nguoi_mua = $_SESSION['user_id'];

// 1. LẤY THÔNG TIN SẢN PHẨM & KIỂM TRA XEM CÓ ĐANG FLASH SALE KHÔNG
$ma_ns = isset($_GET['id']) ? $_GET['id'] : die('Thiếu mã sản phẩm.');
// ĐÃ SỬA: Sửa lại điều kiện JOIN để chỉ lấy FlashSale ĐANG CHẠY (TrangThai = 1 và thời gian hợp lệ)
$query_sp = "SELECT ns.*, ctfs.GiaFlashSale, ctfs.MaFS, fs.TenChuongTrinh, fs.TrangThai as TrangThaiFS, fs.ThoiGianKetThuc
             FROM nongsan ns 
             LEFT JOIN chitietflashsale ctfs ON ns.MaNS = ctfs.MaNS
             LEFT JOIN flashsale fs ON ctfs.MaFS = fs.MaFS 
             WHERE ns.MaNS = :id LIMIT 1";
$stmt_sp = $db->prepare($query_sp);
$stmt_sp->bindParam(':id', $ma_ns);
$stmt_sp->execute();
$san_pham = $stmt_sp->fetch();

if (!$san_pham || $san_pham['SoLuongTon'] <= 0) {
    die("<script>alert('Sản phẩm không tồn tại hoặc đã hết hàng!'); window.location.href='index.php';</script>");
}

// Chốt giá thực tế: Chỉ áp dụng Flash Sale nếu CT đang Bật (TrangThaiFS = 1) và chưa hết hạn
$now = time();
$is_flash_sale = (!empty($san_pham['MaFS']) && !empty($san_pham['GiaFlashSale']) && $san_pham['TrangThaiFS'] == 1 && strtotime($san_pham['ThoiGianKetThuc']) >= $now);
$gia_thuc_te = $is_flash_sale ? $san_pham['GiaFlashSale'] : $san_pham['GiaBan'];

// Logic kiểm tra đơn vị tính
$don_vi = mb_strtoupper(trim($san_pham['DonViTinh']), 'UTF-8');
$cho_phep_le = in_array($don_vi, ['KG', 'KÝ', 'KILOGRAM', 'LÍT', 'LIT']); 
$step_input = $cho_phep_le ? "0.1" : "1";
$min_input = $cho_phep_le ? "0.1" : "1";

// 2. LẤY ĐỊA CHỈ MẶC ĐỊNH VÀ BÓC TÁCH TỰ ĐỘNG
$sdt_mac_dinh = "";
$diachi_mac_dinh = "";
$saved_tinh = ""; $saved_huyen = ""; $saved_xa = ""; $saved_chitiet = "";

try {
    $stmt_user = $db->prepare("SELECT SoDienThoai, DiaChi FROM nguoidung WHERE MaND = ? LIMIT 1");
    $stmt_user->execute([$ma_nguoi_mua]);
    if ($user_info = $stmt_user->fetch(PDO::FETCH_ASSOC)) {
        $sdt_mac_dinh = $user_info['SoDienThoai'] ?? '';
        $diachi_mac_dinh = $user_info['DiaChi'] ?? '';
        
        // Thuật toán tách chuỗi địa chỉ để auto-select cho GHN API
        if (!empty($diachi_mac_dinh)) {
            $parts = array_map('trim', explode(',', $diachi_mac_dinh));
            $count = count($parts);
            // Cập nhật lại logic lấy địa chỉ
            if ($count >= 4) {
                $saved_tinh = $parts[$count - 1];
                $saved_huyen = $parts[$count - 2];
                $saved_xa = $parts[$count - 3];
                $saved_chitiet = implode(", ", array_slice($parts, 0, $count - 3));
            } else {
                $saved_chitiet = $diachi_mac_dinh; // Nếu định dạng cũ, bỏ hết vào ô chi tiết
            }
        }
    }
} catch (PDOException $e) { }

// 3. XỬ LÝ KHI BẤM NÚT ĐẶT HÀNG
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $so_luong_mua = (float)$_POST['so_luong']; 
    $ten_nguoi_nhan = trim($_POST['ten_nguoi_nhan']); 
    $sdt_nguoi_nhan = trim($_POST['sdt_nguoi_nhan']); 
    $pttt = $_POST['pttt']; 
    
    // Lấy địa chỉ giao hàng 4 cấp độ và Phí vận chuyển GHN
    $dia_chi_chi_tiet = trim($_POST['dia_chi_chi_tiet'] ?? '');
    $tinh_thanh = trim($_POST['tinh_thanh_text'] ?? '');
    $quan_huyen = trim($_POST['quan_huyen_text'] ?? '');
    $phuong_xa = trim($_POST['phuong_xa_text'] ?? '');
    $phi_van_chuyen = isset($_POST['phi_van_chuyen']) ? (int)$_POST['phi_van_chuyen'] : 0;
    
    $dia_chi_day_du = $dia_chi_chi_tiet . ", " . $phuong_xa . ", " . $quan_huyen . ", " . $tinh_thanh;

    $tong_tien_goc = round($so_luong_mua * $gia_thuc_te); // Ép tròn số để không bị lẻ số tiền khi lưu db

    // --- KIỂM TRA MÃ GIẢM GIÁ ---
    $ma_giam_gia = isset($_POST['ma_giam_gia_hidden']) ? strtoupper(trim($_POST['ma_giam_gia_hidden'])) : null;
    $so_tien_giam = 0;

    if (!empty($ma_giam_gia)) {
        $stmt_vc = $db->prepare("SELECT * FROM magiamgia WHERE MaCode = ? AND TrangThai = 1 AND SoLuong > 0 AND NgayHetHan >= NOW()");
        $stmt_vc->execute([$ma_giam_gia]);
        $voucher = $stmt_vc->fetch();
        
        if ($voucher && $tong_tien_goc >= $voucher['DonToiThieu']) {
            if ($voucher['PhanTramGiam'] > 0) {
                // Ép làm tròn số giảm giá
                $so_tien_giam = round($tong_tien_goc * ($voucher['PhanTramGiam'] / 100));
            } else {
                $so_tien_giam = $voucher['TienGiamTrucTiep'];
            }
            if ($so_tien_giam > $tong_tien_goc) $so_tien_giam = $tong_tien_goc; 
        } else {
            $ma_giam_gia = null; 
        }
    }
    
    // Tổng thanh toán cộng thêm phí ship
    $tong_tien_thanh_toan = $tong_tien_goc - $so_tien_giam + $phi_van_chuyen;

    if (!$cho_phep_le && floor($so_luong_mua) != $so_luong_mua) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Sản phẩm tính theo '{$san_pham['DonViTinh']}' không thể mua số lượng lẻ!</div>";
    } elseif ($so_luong_mua > $san_pham['SoLuongTon']) {
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-circle' class='me-2 d-inline'></i> Vượt quá tồn kho!</div>";
    } elseif (empty($ten_nguoi_nhan) || empty($sdt_nguoi_nhan) || empty($dia_chi_chi_tiet) || empty($phuong_xa)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Vui lòng chọn đầy đủ Tỉnh/Huyện/Xã và nhập địa chỉ chi tiết!</div>";
    } else {
        try {
            $db->beginTransaction();

            // 3.1 LƯU ĐƠN HÀNG 
            $query_dh = "INSERT INTO donhang (MaNguoiMua, TongTien, PhuongThucThanhToan, DiaChiGiaoHang, TrangThai, TrangThaiThanhToan, CodeGiamGia, SoTienDuocGiam, PhiVanChuyen) 
                         VALUES (:ma_nguoi_mua, :tong_tien, :pttt, :dia_chi, 0, 0, :code, :tien_giam, :phi_ship)";
            $stmt_dh = $db->prepare($query_dh);
            $dia_chi_gop = "Người nhận: " . $ten_nguoi_nhan . " | SĐT: " . $sdt_nguoi_nhan . " | ĐC: " . $dia_chi_day_du;
            
            $stmt_dh->execute([
                ':ma_nguoi_mua' => $ma_nguoi_mua,
                ':tong_tien' => $tong_tien_thanh_toan,
                ':pttt' => ($pttt == 'VNPAY' ? 'Thanh toán VNPay' : 'Thanh toán khi nhận hàng (COD)'),
                ':dia_chi' => $dia_chi_gop,
                ':code' => $ma_giam_gia,
                ':tien_giam' => $so_tien_giam,
                ':phi_ship' => $phi_van_chuyen
            ]);
            $ma_dh = $db->lastInsertId();

            // 3.2 LƯU CHI TIẾT ĐƠN HÀNG
            $tien_san_bu_1_sp = $is_flash_sale ? ($san_pham['GiaBan'] - $san_pham['GiaFlashSale']) : 0;
            $tong_tien_san_bu = round($tien_san_bu_1_sp * $so_luong_mua);
            
            $query_ct = "INSERT INTO chitietdonhang (MaDH, MaNS, SoLuong, DonGia, `TienSànBù`) VALUES (:ma_dh, :ma_ns, :so_luong, :don_gia, :tien_san_bu)";
            $stmt_ct = $db->prepare($query_ct);
            $stmt_ct->execute([
                ':ma_dh' => $ma_dh, 
                ':ma_ns' => $ma_ns, 
                ':so_luong' => $so_luong_mua, 
                ':don_gia' => $gia_thuc_te,
                ':tien_san_bu' => $tong_tien_san_bu
            ]);

            // 3.3 Trừ tồn kho & Voucher & Lưu địa chỉ
            $db->prepare("UPDATE nongsan SET SoLuongTon = SoLuongTon - ? WHERE MaNS = ?")->execute([$so_luong_mua, $ma_ns]);
            if ($ma_giam_gia) {
                $db->prepare("UPDATE magiamgia SET SoLuong = SoLuong - 1 WHERE MaCode = ?")->execute([$ma_giam_gia]);
            }
            if ($is_flash_sale) {
                $db->prepare("UPDATE chitietflashsale SET DaBan = DaBan + ? WHERE MaNS = ? AND MaFS = ?")->execute([$so_luong_mua, $ma_ns, $san_pham['MaFS']]);
            }
            if (isset($_POST['luu_dia_chi']) && $_POST['luu_dia_chi'] == 1) {
                try {
                    $db->prepare("UPDATE nguoidung SET SoDienThoai = ?, DiaChi = ? WHERE MaND = ?")->execute([$sdt_nguoi_nhan, $dia_chi_day_du, $ma_nguoi_mua]);
                } catch (PDOException $e) { } 
            }

            $db->commit();
            $san_pham['SoLuongTon'] -= $so_luong_mua;

            // ==========================================
            if ($pttt == 'VNPAY') {
                echo "<script>window.location.href='vnpay_create_payment.php?order_id={$ma_dh}&amount={$tong_tien_thanh_toan}';</script>";
                exit();
            } else {
                $dat_hang_thanh_cong = true;
                $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4 p-4 text-center'>
                                <i data-lucide='check-circle-2' class='text-success mb-3' style='width: 48px; height: 48px;'></i>
                                <h4 class='fw-bold'>Đặt Hàng Thành Công!</h4>
                                <p class='mb-4 text-light'>Đơn hàng của bạn đã được ghi nhận. Hệ thống đang báo kho đóng gói.</p>
                                <a href='lich_su_mua_hang.php' class='btn btn-success rounded-pill px-4 fw-bold'>Xem đơn mua</a>
                              </div>";
            }

        } catch (Exception $e) {
            $db->rollBack();
            $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Lỗi xử lý: " . $e->getMessage() . "</div>";
        }
    }
}

include LAYOUTS_PATH . '/header.php'; 
?>

<style>
    .glass-checkout-panel { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: 2rem; padding: 3rem; box-shadow: 0 25px 50px rgba(0,0,0,0.5); }
    .product-preview { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 1.5rem; padding: 1.5rem; text-align: center; height: 100%; position: relative;}
    .product-img { width: 100%; height: 220px; object-fit: cover; border-radius: 1rem; margin-bottom: 1.5rem; box-shadow: 0 10px 20px rgba(0,0,0,0.3); }
    .glass-input { background: rgba(255, 255, 255, 0.1) !important; border: 1px solid rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; transition: all 0.3s; }
    .glass-input:focus { background: rgba(255, 255, 255, 0.2) !important; border-color: #10b981 !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.5); }
    .glass-input option { color: #334155; }
    .fs-ribbon-order { position: absolute; top: -10px; right: -10px; background: #ef4444; color: white; font-weight: bold; padding: 8px 15px; border-radius: 20px; box-shadow: 0 4px 10px rgba(239, 68, 68, 0.5); transform: rotate(10deg); z-index: 10;}
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="glass-checkout-panel">
                <div class="d-flex align-items-center gap-3 mb-5 border-bottom border-light border-opacity-25 pb-3">
                    <div class="bg-success rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px;"><i data-lucide="shopping-bag" class="text-white"></i></div>
                    <h2 class="fw-bold text-white mb-0 fs-2">Xác Nhận Đơn Hàng</h2>
                </div>

                <?= $thong_bao ?>

                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!$dat_hang_thanh_cong): ?>
                <div class="row g-5">
                    
                    <div class="col-md-5">
                        <div class="product-preview">
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($is_flash_sale): ?>
                                <div class="fs-ribbon-order"><i data-lucide="zap" style="width: 16px; fill: white; margin-bottom: 2px;"></i> FLASH SALE</div>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($san_pham['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($san_pham['HinhAnh']) ?>" class="product-img" alt="Sản phẩm">
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                <div class="product-img bg-light bg-opacity-25 d-flex align-items-center justify-content-center"><i data-lucide="image" class="text-white opacity-50" style="width: 48px; height: 48px;"></i></div>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            
                            <h4 class="fw-bold text-white mb-2"><?= htmlspecialchars($san_pham['TenNS']) ?></h4>
                            
                            <div class="mb-2">
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($is_flash_sale): ?>
                                    <div class="fs-3 fw-bold text-danger"><?= number_format($gia_thuc_te, 0, ',', '.') ?>đ <span class="fs-6 text-light fw-normal">/ <?= htmlspecialchars($san_pham['DonViTinh']) ?></span></div>
                                    <div class="text-white-50 text-decoration-line-through mt-1">Giá gốc: <?= number_format($san_pham['GiaBan'], 0, ',', '.') ?>đ</div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                    <div class="fs-3 fw-bold text-success"><?= number_format($gia_thuc_te, 0, ',', '.') ?>đ <span class="fs-6 text-light fw-normal">/ <?= htmlspecialchars($san_pham['DonViTinh']) ?></span></div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>

                            <div class="badge bg-light bg-opacity-10 text-white border border-light border-opacity-25 px-3 py-2 rounded-pill mt-2">
                                <i data-lucide="box" class="d-inline" style="width: 14px; margin-right: 4px;"></i> Tồn kho: <?= $san_pham['SoLuongTon'] ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($san_pham['SoLuongTon'] > 0): ?>
                        <form action="dat_hang.php?id=<?= $ma_ns ?>" method="POST" class="d-flex flex-column h-100" id="checkoutForm">
                            
                            <div class="row g-3 mb-4">
                                <div class="col-sm-5">
                                    <label class="form-label text-light fw-medium small text-uppercase">Số lượng mua (<?= $san_pham['DonViTinh'] ?>)</label>
                                    <input type="number" step="<?= $step_input ?>" name="so_luong" id="so_luong_input" class="form-control glass-input py-2 rounded-pill fs-5 fw-bold" required min="<?= $min_input ?>" max="<?= $san_pham['SoLuongTon'] ?>" value="<?= $min_input ?>" oninput="tinhTongTien(this)">
                                </div>
                                
                                <div class="col-sm-7 text-sm-end d-flex flex-column justify-content-end bg-light bg-opacity-10 rounded-4 p-3 border border-light border-opacity-25">
                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mb-1">
                                        <span class="text-light small text-uppercase">Tạm tính:</span>
                                        <span class="fw-bold text-white" id="tam_tinh_hien_thi"><?= number_format(round($gia_thuc_te * $min_input), 0, ',', '.') ?>đ</span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mb-1" id="box_giam_gia" style="display: none !important;">
                                        <span class="text-warning small text-uppercase">Voucher Sàn:</span>
                                        <span class="fw-bold text-warning" id="giam_gia_hien_thi">-0đ</span>
                                    </div>

                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mb-1">
                                        <span class="text-info small text-uppercase d-flex align-items-center"><i data-lucide="truck" style="width: 14px;" class="me-1"></i> Phí Giao Hàng:</span>
                                        <span class="fw-bold text-info" id="phiship_hien_thi">Chưa tính</span>
                                    </div>

                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mt-2 border-top border-light border-opacity-25 pt-2">
                                        <span class="text-light fw-bold text-uppercase mt-1">Thanh toán:</span>
                                        <span class="fs-3 fw-bold text-success" id="tong_tien_hien_thi"><?= number_format(round($gia_thuc_te * $min_input), 0, ',', '.') ?>đ</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4 bg-light bg-opacity-10 p-3 rounded-4 border border-light border-opacity-25 shadow-sm">
                                <label class="form-label text-white fw-bold small text-uppercase mb-2"><i data-lucide="ticket" style="width: 16px;" class="me-1 mb-1 text-warning"></i> Mã Khuyến Mãi (Nếu có)</label>
                                <div class="input-group">
                                    <input type="text" id="voucher_code" class="form-control glass-input border-end-0 text-uppercase fw-bold" placeholder="Nhập mã ưu đãi (VD: TRAICAYHU)...">
                                    <button type="button" class="btn btn-warning fw-bold px-4 shadow" onclick="apDungMa()"><i data-lucide="check" style="width: 18px;" class="mb-1"></i> Áp Dụng</button>
                                </div>
                                <div id="voucher_message" class="small mt-2 fw-medium"></div>
                            </div>
                            
                            <!-- BỘ INPUT ẨN -->
                            <input type="hidden" name="ma_giam_gia_hidden" id="ma_giam_gia_hidden" value="">
                            <input type="hidden" name="tinh_thanh_text" id="tinh_thanh_text" value="<?= htmlspecialchars($saved_tinh) ?>">
                            <input type="hidden" name="quan_huyen_text" id="quan_huyen_text" value="<?= htmlspecialchars($saved_huyen) ?>">
                            <input type="hidden" name="phuong_xa_text" id="phuong_xa_text" value="<?= htmlspecialchars($saved_xa) ?>">
                            <input type="hidden" name="phi_van_chuyen" id="phi_van_chuyen" value="0">

                            <!-- NGƯỜI NHẬN -->
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label text-light fw-medium small text-uppercase">Họ tên người nhận</label>
                                    <input type="text" name="ten_nguoi_nhan" class="form-control glass-input py-2 rounded-pill" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label text-light fw-medium small text-uppercase">Số điện thoại</label>
                                    <input type="text" name="sdt_nguoi_nhan" class="form-control glass-input py-2 rounded-pill" value="<?= htmlspecialchars($sdt_mac_dinh) ?>" required>
                                </div>
                            </div>

                            <!-- ĐỊA CHỈ GHN API -->
                            <label class="form-label text-light fw-bold small text-uppercase mt-2"><i data-lucide="map-pin" style="width:14px; margin-right:4px;"></i> Địa chỉ giao hàng</label>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-4">
                                    <select id="province" class="form-select glass-input py-2 rounded-3" required>
                                        <option value="">Chọn Tỉnh/Thành</option>
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <select id="district" class="form-select glass-input py-2 rounded-3" required disabled>
                                        <option value="">Chọn Quận/Huyện</option>
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <select id="ward" class="form-select glass-input py-2 rounded-3" required disabled>
                                        <option value="">Chọn Phường/Xã</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-2">
                                <!-- Đã gán sẵn Chi tiết địa chỉ để khách không bị mất -->
                                <input type="text" name="dia_chi_chi_tiet" class="form-control glass-input py-2 rounded-3" placeholder="Số nhà, tên đường, thôn xóm..." value="<?= htmlspecialchars($saved_chitiet) ?>" required>
                            </div>
                            
                            <div class="form-check mb-4 ms-2">
                                <input class="form-check-input bg-success border-0" type="checkbox" name="luu_dia_chi" id="luuDiaChi" value="1" checked>
                                <label class="form-check-label text-light small opacity-75" for="luuDiaChi">Lưu làm địa chỉ mặc định</label>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-light fw-medium small text-uppercase">Phương thức thanh toán</label>
                                <select name="pttt" class="form-select glass-input py-2 rounded-pill fw-bold text-success" required>
                                    <option value="COD" class="text-dark">Thanh toán khi nhận hàng (COD)</option>
                                    <option value="VNPAY" class="text-primary">💳 Thanh toán Online (VNPay / Thẻ ATM)</option>
                                </select>
                            </div>
                            
                            <div class="mt-auto d-flex justify-content-between align-items-center gap-3">
                                <a href="index.php" class="btn btn-outline-light rounded-pill px-4 py-3 fw-medium text-nowrap"><i data-lucide="arrow-left" style="width: 16px;" class="mb-1"></i> Quay lại</a>
                                <button type="submit" class="btn btn-success flex-grow-1 rounded-pill px-4 py-3 fw-bold fs-5 shadow" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">Xác Nhận Đặt Hàng</button>
                            </div>
                        </form>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                            <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <i data-lucide="x-circle" class="text-danger mb-3" style="width: 64px; height: 64px;"></i>
                                <h4 class="text-white fw-bold mb-3">Tạm thời hết hàng</h4>
                                <a href="index.php" class="btn btn-outline-light rounded-pill px-4">Quay về trang chủ</a>
                            </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    </div>
                </div>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>

<!-- ========================================================
    SCRIPT TÍCH HỢP GIAO HÀNG NHANH (GHN API) VÀ TÍNH TIỀN
========================================================= -->
<script>
    let tienGiamGia = 0; 
    let phiVanChuyen = 0;
    const giaThucTe = <?= $gia_thuc_te ?>; 
    const choPhepLe = <?= $cho_phep_le ? 'true' : 'false' ?>;
    
    const GHN_TOKEN = '56298b4a-698e-4b3f-a317-f3ab3c26d294';
    const GHN_SHOP_ID = '6708610';

    // NHẬN BIẾN LƯU ĐỊA CHỈ TỪ PHP
    const savedTinh = "<?= $saved_tinh ?>";
    const savedHuyen = "<?= $saved_huyen ?>";
    const savedXa = "<?= $saved_xa ?>";

    function tinhTongTien() {
        let inputElement = document.getElementById('so_luong_input');
        let soLuong = parseFloat(inputElement.value);
        if (isNaN(soLuong)) soLuong = 0;
        
        if (!choPhepLe && soLuong > 0 && !Number.isInteger(soLuong)) {
            soLuong = Math.floor(soLuong);
            inputElement.value = soLuong;
        }

        // Thêm hàm Math.round để ép kiểu làm tròn tiền, tránh hiện tượng số dư lẻ phẩy
        let tongTienGoc = Math.round(giaThucTe * soLuong);
        let tongTienCuoi = Math.round(tongTienGoc - tienGiamGia + phiVanChuyen);
        if (tongTienCuoi < 0) tongTienCuoi = 0;

        document.getElementById('tam_tinh_hien_thi').innerText = new Intl.NumberFormat('vi-VN').format(tongTienGoc) + 'đ';
        document.getElementById('tong_tien_hien_thi').innerText = new Intl.NumberFormat('vi-VN').format(tongTienCuoi) + 'đ';
        
        if (tienGiamGia > 0) {
            document.getElementById('box_giam_gia').style.setProperty('display', 'flex', 'important');
            document.getElementById('giam_gia_hien_thi').innerText = "-" + new Intl.NumberFormat('vi-VN').format(Math.round(tienGiamGia)) + 'đ';
        } else {
            document.getElementById('box_giam_gia').style.setProperty('display', 'none', 'important');
        }
    }

    document.addEventListener("DOMContentLoaded", async function() {
        lucide.createIcons();
        
        try {
            const response = await fetch('https://online-gateway.ghn.vn/shiip/public-api/master-data/province', {
                method: 'GET',
                headers: { 'token': GHN_TOKEN }
            });
            const data = await response.json();
            if (data.code === 200) {
                let provinceSelect = document.getElementById('province');
                data.data.forEach(province => {
                    let option = document.createElement('option');
                    option.value = province.ProvinceID;
                    option.text = province.ProvinceName;
                    provinceSelect.add(option);
                });

                // Auto Select Tỉnh
                if (savedTinh) {
                    for (let i = 0; i < provinceSelect.options.length; i++) {
                        if (provinceSelect.options[i].text === savedTinh) {
                            provinceSelect.selectedIndex = i;
                            provinceSelect.dispatchEvent(new Event('change'));
                            break;
                        }
                    }
                }
            }
        } catch (error) { console.error('Lỗi tải Tỉnh Thành:', error); }
    });

    document.getElementById('province').addEventListener('change', async function() {
        let provinceId = this.value;
        document.getElementById('tinh_thanh_text').value = this.options[this.selectedIndex].text;
        
        let districtSelect = document.getElementById('district');
        let wardSelect = document.getElementById('ward');
        
        districtSelect.innerHTML = '<option value="">Chọn Quận/Huyện</option>';
        wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
        wardSelect.disabled = true;
        resetShippingFee();

        if (provinceId) {
            districtSelect.disabled = false;
            try {
                const response = await fetch('https://online-gateway.ghn.vn/shiip/public-api/master-data/district?province_id=' + provinceId, {
                    method: 'GET',
                    headers: { 'token': GHN_TOKEN }
                });
                const data = await response.json();
                if (data.code === 200) {
                    data.data.forEach(district => {
                        let option = document.createElement('option');
                        option.value = district.DistrictID;
                        option.text = district.DistrictName;
                        districtSelect.add(option);
                    });

                    // Auto Select Huyện
                    if (savedHuyen) {
                        for (let i = 0; i < districtSelect.options.length; i++) {
                            if (districtSelect.options[i].text === savedHuyen) {
                                districtSelect.selectedIndex = i;
                                districtSelect.dispatchEvent(new Event('change'));
                                break;
                            }
                        }
                    }
                }
            } catch (error) {}
        } else {
            districtSelect.disabled = true;
        }
    });

    document.getElementById('district').addEventListener('change', async function() {
        let districtId = this.value;
        document.getElementById('quan_huyen_text').value = this.options[this.selectedIndex].text;
        
        let wardSelect = document.getElementById('ward');
        wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
        resetShippingFee();

        if (districtId) {
            wardSelect.disabled = false;
            try {
                const response = await fetch('https://online-gateway.ghn.vn/shiip/public-api/master-data/ward?district_id=' + districtId, {
                    method: 'GET',
                    headers: { 'token': GHN_TOKEN }
                });
                const data = await response.json();
                if (data.code === 200) {
                    data.data.forEach(ward => {
                        let option = document.createElement('option');
                        option.value = ward.WardCode;
                        option.text = ward.WardName;
                        wardSelect.add(option);
                    });

                    // Auto Select Xã
                    if (savedXa) {
                        for (let i = 0; i < wardSelect.options.length; i++) {
                            if (wardSelect.options[i].text === savedXa) {
                                wardSelect.selectedIndex = i;
                                wardSelect.dispatchEvent(new Event('change'));
                                break;
                            }
                        }
                    }
                }
            } catch (error) {}
        } else {
            wardSelect.disabled = true;
        }
    });

    document.getElementById('ward').addEventListener('change', function() {
        document.getElementById('phuong_xa_text').value = this.options[this.selectedIndex].text;
        let districtId = document.getElementById('district').value;
        let wardCode = this.value;

        if (districtId && wardCode) {
            calculateGHNShippingFee(districtId, wardCode);
        }
    });

    async function calculateGHNShippingFee(toDistrictId, toWardCode) {
        document.getElementById('phiship_hien_thi').innerText = 'Đang tính...';
        
        const fromDistrictId = 3195; 
        
        let soLuong = parseFloat(document.getElementById('so_luong_input').value) || 1;
        let totalWeight = Math.ceil(soLuong) * 1000; 

        try {
            const response = await fetch('https://online-gateway.ghn.vn/shiip/public-api/v2/shipping-order/fee', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'token': GHN_TOKEN,
                    'ShopId': GHN_SHOP_ID
                },
                body: JSON.stringify({
                    "service_type_id": 2, 
                    "from_district_id": fromDistrictId,
                    "to_district_id": parseInt(toDistrictId),
                    "to_ward_code": toWardCode,
                    "weight": totalWeight,
                    "insurance_value": Math.floor(giaThucTe * soLuong) 
                })
            });
            
            const data = await response.json();
            if (data.code === 200) {
                phiVanChuyen = data.data.total; 
                document.getElementById('phi_van_chuyen').value = phiVanChuyen;
                document.getElementById('phiship_hien_thi').innerText = "+" + new Intl.NumberFormat('vi-VN').format(phiVanChuyen) + 'đ';
                tinhTongTien(); 
            } else {
                document.getElementById('phiship_hien_thi').innerHTML = '<span class="text-danger small">Miễn PHí Giao Hàng </span>';
                phiVanChuyen = 0;
            }
        } catch (error) {
            document.getElementById('phiship_hien_thi').innerText = 'Lỗi tính phí';
            console.error('Lỗi tính phí GHN:', error);
        }
    }

    function resetShippingFee() {
        phiVanChuyen = 0;
        document.getElementById('phi_van_chuyen').value = 0;
        document.getElementById('phiship_hien_thi').innerText = 'Chưa tính';
        tinhTongTien();
    }

    document.getElementById('so_luong_input').addEventListener('input', function() {
        let districtId = document.getElementById('district').value;
        let wardCode = document.getElementById('ward').value;
        
        if (districtId && wardCode) {
            calculateGHNShippingFee(districtId, wardCode);
        } else {
            tinhTongTien();
        }

        let maDaLuu = document.getElementById('ma_giam_gia_hidden').value;
        if(maDaLuu !== '') apDungMa(true); 
    });

    async function apDungMa(isSilent = false) {
        const code = document.getElementById('voucher_code').value;
        const msgDiv = document.getElementById('voucher_message');
        const soLuong = parseFloat(document.getElementById('so_luong_input').value) || 0;
        const tongTienGoc = soLuong * giaThucTe;

        if(!code) {
            if(!isSilent) msgDiv.innerHTML = '<span class="text-warning"><i data-lucide="alert-circle" style="width:14px"></i> Vui lòng nhập mã!</span>';
            lucide.createIcons();
            return;
        }

        try {
            const response = await fetch('api_voucher.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code: code, tong_tien: tongTienGoc })
            });
            const data = await response.json();

            if(data.success) {
                msgDiv.innerHTML = `<span class="text-success fw-bold"><i data-lucide="check-circle-2" style="width:14px" class="mb-1"></i> ${data.thong_bao}</span>`;
                tienGiamGia = Math.round(data.giam_gia); 
                document.getElementById('ma_giam_gia_hidden').value = code; 
            } else {
                if(!isSilent) msgDiv.innerHTML = `<span class="text-danger fw-bold"><i data-lucide="x-circle" style="width:14px" class="mb-1"></i> ${data.thong_bao}</span>`;
                tienGiamGia = 0;
                document.getElementById('ma_giam_gia_hidden').value = ""; 
            }
            tinhTongTien(); 
            lucide.createIcons();
        } catch(e) {
            if(!isSilent) msgDiv.innerHTML = '<span class="text-danger">Lỗi hệ thống! Không thể kiểm tra mã.</span>';
        }
    }
</script>