<?php
session_start();
require_once 'Database.php';

// Chỉ cho phép Khách hàng (VaiTro = 3) đặt hàng
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 3) {
    echo "<script>alert('Vui lòng đăng nhập với tài khoản Khách hàng để mua nông sản!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();
$thong_bao = "";
$dat_hang_thanh_cong = false;
$ma_nguoi_mua = $_SESSION['user_id'];

// 1. LẤY THÔNG TIN SẢN PHẨM & KIỂM TRA XEM CÓ ĐANG FLASH SALE KHÔNG
$ma_ns = isset($_GET['id']) ? $_GET['id'] : die('Thiếu mã sản phẩm.');
$query_sp = "SELECT ns.*, ctfs.GiaFlashSale, ctfs.MaFS, fs.TenChuongTrinh
             FROM NongSan ns 
             LEFT JOIN ChiTietFlashSale ctfs ON ns.MaNS = ctfs.MaNS
             LEFT JOIN FlashSale fs ON ctfs.MaFS = fs.MaFS AND fs.TrangThai = 1 AND NOW() >= fs.ThoiGianBatDau AND NOW() <= fs.ThoiGianKetThuc
             WHERE ns.MaNS = :id LIMIT 1";
$stmt_sp = $db->prepare($query_sp);
$stmt_sp->bindParam(':id', $ma_ns);
$stmt_sp->execute();
$san_pham = $stmt_sp->fetch();

if (!$san_pham || $san_pham['SoLuongTon'] <= 0) {
    die("<script>alert('Sản phẩm không tồn tại hoặc đã hết hàng!'); window.location.href='index.php';</script>");
}

// Chốt giá thực tế (Nếu có Flash sale thì lấy giá FS, không thì lấy giá gốc)
$is_flash_sale = (!empty($san_pham['MaFS']) && !empty($san_pham['GiaFlashSale']));
$gia_thuc_te = $is_flash_sale ? $san_pham['GiaFlashSale'] : $san_pham['GiaBan'];

// Logic kiểm tra đơn vị tính (Số lẻ / Số nguyên)
$don_vi = mb_strtoupper(trim($san_pham['DonViTinh']), 'UTF-8');
$cho_phep_le = in_array($don_vi, ['KG', 'KÝ', 'KILOGRAM', 'LÍT', 'LIT']); 
$step_input = $cho_phep_le ? "0.1" : "1";
$min_input = $cho_phep_le ? "0.1" : "1";

// 2. Lấy địa chỉ mặc định
$sdt_mac_dinh = "";
$diachi_mac_dinh = "";
try {
    $stmt_user = $db->prepare("SELECT SoDienThoai, DiaChi FROM NguoiDung WHERE MaND = ? LIMIT 1");
    $stmt_user->execute([$ma_nguoi_mua]);
    if ($user_info = $stmt_user->fetch(PDO::FETCH_ASSOC)) {
        $sdt_mac_dinh = $user_info['SoDienThoai'] ?? '';
        $diachi_mac_dinh = $user_info['DiaChi'] ?? '';
    }
} catch (PDOException $e) { }

// 3. XỬ LÝ KHI BẤM NÚT ĐẶT HÀNG
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $so_luong_mua = (float)$_POST['so_luong']; 
    $ten_nguoi_nhan = trim($_POST['ten_nguoi_nhan']); 
    $sdt_nguoi_nhan = trim($_POST['sdt_nguoi_nhan']); 
    $dia_chi_giao = trim($_POST['dia_chi']);
    // Đổi value select cho chuẩn mô hình VNPay
    $pttt = $_POST['pttt']; 
    
    // Tính tổng tiền gốc (Dựa trên giá thực tế)
    $tong_tien_goc = $so_luong_mua * $gia_thuc_te;

    // --- KIỂM TRA MÃ GIẢM GIÁ ---
    $ma_giam_gia = isset($_POST['ma_giam_gia_hidden']) ? strtoupper(trim($_POST['ma_giam_gia_hidden'])) : null;
    $so_tien_giam = 0;

    if (!empty($ma_giam_gia)) {
        $stmt_vc = $db->prepare("SELECT * FROM MaGiamGia WHERE MaCode = ? AND TrangThai = 1 AND SoLuong > 0 AND NgayHetHan >= NOW()");
        $stmt_vc->execute([$ma_giam_gia]);
        $voucher = $stmt_vc->fetch();
        
        if ($voucher && $tong_tien_goc >= $voucher['DonToiThieu']) {
            if ($voucher['PhanTramGiam'] > 0) {
                $so_tien_giam = $tong_tien_goc * ($voucher['PhanTramGiam'] / 100);
            } else {
                $so_tien_giam = $voucher['TienGiamTrucTiep'];
            }
            if ($so_tien_giam > $tong_tien_goc) $so_tien_giam = $tong_tien_goc; // Tránh giảm lố
        } else {
            $ma_giam_gia = null; 
        }
    }
    
    $tong_tien_thanh_toan = $tong_tien_goc - $so_tien_giam;

    if (!$cho_phep_le && floor($so_luong_mua) != $so_luong_mua) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Sản phẩm tính theo '{$san_pham['DonViTinh']}' không thể mua số lượng lẻ!</div>";
    } elseif ($so_luong_mua > $san_pham['SoLuongTon']) {
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-circle' class='me-2 d-inline'></i> Vượt quá tồn kho!</div>";
    } elseif (empty($ten_nguoi_nhan) || empty($sdt_nguoi_nhan) || empty($dia_chi_giao)) {
        $thong_bao = "<div class='alert alert-warning bg-warning bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Vui lòng nhập đủ thông tin!</div>";
    } else {
        try {
            $db->beginTransaction();

            // 3.1 LƯU ĐƠN HÀNG (Lưu ý cột TrangThaiThanhToan mặc định là 0 - Chưa thanh toán)
            // Nếu là VNPay, trạng thái sẽ được update sau ở file return
            $query_dh = "INSERT INTO DonHang (MaNguoiMua, TongTien, PhuongThucThanhToan, DiaChiGiaoHang, TrangThai, TrangThaiThanhToan, CodeGiamGia, SoTienDuocGiam) 
                         VALUES (:ma_nguoi_mua, :tong_tien, :pttt, :dia_chi, 0, 0, :code, :tien_giam)";
            $stmt_dh = $db->prepare($query_dh);
            $dia_chi_gop = "Người nhận: " . $ten_nguoi_nhan . " | SĐT: " . $sdt_nguoi_nhan . " | ĐC: " . $dia_chi_giao;
            
            $stmt_dh->execute([
                ':ma_nguoi_mua' => $ma_nguoi_mua,
                ':tong_tien' => $tong_tien_thanh_toan,
                ':pttt' => ($pttt == 'VNPAY' ? 'Thanh toán VNPay' : 'Thanh toán khi nhận hàng (COD)'),
                ':dia_chi' => $dia_chi_gop,
                ':code' => $ma_giam_gia,
                ':tien_giam' => $so_tien_giam
            ]);
            $ma_dh =$db->lastInsertId();

            // 3.2 LƯU CHI TIẾT ĐƠN HÀNG
            $tien_san_bu_1_sp =$is_flash_sale ? ($san_pham['GiaBan'] -$san_pham['GiaFlashSale']) : 0;
            $tong_tien_san_bu = $tien_san_bu_1_sp * $so_luong_mua;
            
            $query_ct = "INSERT INTO ChiTietDonHang (MaDH, MaNS, SoLuong, DonGia, `TienSànBù`) VALUES (:ma_dh, :ma_ns, :so_luong, :don_gia, :tien_san_bu)";
            $stmt_ct =$db->prepare($query_ct);
            $stmt_ct->execute([
                ':ma_dh' => $ma_dh, 
                ':ma_ns' => $ma_ns, 
                ':so_luong' => $so_luong_mua, 
                ':don_gia' => $gia_thuc_te,
                ':tien_san_bu' => $tong_tien_san_bu
            ]);

            // 3.3 Trừ tồn kho & Voucher
            $db->prepare("UPDATE NongSan SET SoLuongTon = SoLuongTon - ? WHERE MaNS = ?")->execute([$so_luong_mua,$ma_ns]);
            if ($ma_giam_gia) {
                $db->prepare("UPDATE MaGiamGia SET SoLuong = SoLuong - 1 WHERE MaCode = ?")->execute([$ma_giam_gia]);
            }
            if ($is_flash_sale) {
                $db->prepare("UPDATE ChiTietFlashSale SET DaBan = DaBan + ? WHERE MaNS = ? AND MaFS = ?")->execute([$so_luong_mua, $ma_ns,$san_pham['MaFS']]);
            }
            if (isset($_POST['luu_dia_chi']) && $_POST['luu_dia_chi'] == 1) {
                try {
                    $db->prepare("UPDATE NguoiDung SET SoDienThoai = ?, DiaChi = ? WHERE MaND = ?")->execute([$sdt_nguoi_nhan, $dia_chi_giao,$ma_nguoi_mua]);
                } catch (PDOException $e) { } 
            }

            $db->commit();
            $san_pham['SoLuongTon'] -=$so_luong_mua;

            // ==========================================
            // LOGIC CHUYỂN HƯỚNG DỰA THEO PHƯƠNG THỨC TT
            // ==========================================
            if ($pttt == 'VNPAY') {
                // Nếu chọn VNPay -> Chuyển hướng tới cổng VNPay (vnpay_create_payment.php)
                // Cần truyền qua biến GET mã đơn hàng và tổng tiền
                echo "<script>window.location.href='vnpay_create_payment.php?order_id={$ma_dh}&amount={$tong_tien_thanh_toan}';</script>";
                exit();
            } else {
                // Nếu COD -> Hiển thị thành công như cũ
                $dat_hang_thanh_cong = true;
                $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4 p-4 text-center'>
                                <i data-lucide='check-circle-2' class='text-success mb-3' style='width: 48px; height: 48px;'></i>
                                <h4 class='fw-bold'>Đặt Hàng COD Thành Công!</h4>
                                <p class='mb-4 text-light'>Đơn hàng của bạn đã được gửi đến nhà vườn. Hãy chuẩn bị tiền mặt khi nhận hàng nhé.</p>
                                <a href='lich_su_mua_hang.php' class='btn btn-success rounded-pill px-4 fw-bold'>Xem đơn mua</a>
                              </div>";
            }

        } catch (Exception $e) {
            $db->rollBack();$thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='alert-triangle' class='me-2 d-inline'></i> Lỗi xử lý: " . $e->getMessage() . "</div>";
        }
    }
}

include 'header.php'; 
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

                <?php if(!$dat_hang_thanh_cong): ?>
                <div class="row g-5">
                    
                    <div class="col-md-5">
                        <div class="product-preview">
                            <?php if($is_flash_sale): ?>
                                <div class="fs-ribbon-order"><i data-lucide="zap" style="width: 16px; fill: white; margin-bottom: 2px;"></i> FLASH SALE</div>
                            <?php endif; ?>

                            <?php if(!empty($san_pham['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($san_pham['HinhAnh']) ?>" class="product-img" alt="Sản phẩm">
                            <?php else: ?>
                                <div class="product-img bg-light bg-opacity-25 d-flex align-items-center justify-content-center"><i data-lucide="image" class="text-white opacity-50" style="width: 48px; height: 48px;"></i></div>
                            <?php endif; ?>
                            
                            <h4 class="fw-bold text-white mb-2"><?= htmlspecialchars($san_pham['TenNS']) ?></h4>
                            
                            <div class="mb-2">
                                <?php if($is_flash_sale): ?>
                                    <div class="fs-3 fw-bold text-danger"><?= number_format($gia_thuc_te, 0, ',', '.') ?>đ <span class="fs-6 text-light fw-normal">/ <?= htmlspecialchars($san_pham['DonViTinh']) ?></span></div>
                                    <div class="text-white-50 text-decoration-line-through mt-1">Giá gốc: <?= number_format($san_pham['GiaBan'], 0, ',', '.') ?>đ</div>
                                <?php else: ?>
                                    <div class="fs-3 fw-bold text-success"><?= number_format($gia_thuc_te, 0, ',', '.') ?>đ <span class="fs-6 text-light fw-normal">/ <?= htmlspecialchars($san_pham['DonViTinh']) ?></span></div>
                                <?php endif; ?>
                            </div>

                            <div class="badge bg-light bg-opacity-10 text-white border border-light border-opacity-25 px-3 py-2 rounded-pill mt-2">
                                <i data-lucide="box" class="d-inline" style="width: 14px; margin-right: 4px;"></i> Tồn kho: <?= $san_pham['SoLuongTon'] ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <?php if($san_pham['SoLuongTon'] > 0): ?>
                        <form action="dat_hang.php?id=<?= $ma_ns ?>" method="POST" class="d-flex flex-column h-100">
                            
                            <div class="row g-3 mb-4">
                                <div class="col-sm-5">
                                    <label class="form-label text-light fw-medium small text-uppercase">Số lượng mua</label>
                                    <input type="number" step="<?= $step_input ?>" name="so_luong" id="so_luong_input" class="form-control glass-input py-2 rounded-pill fs-5 fw-bold" required min="<?= $min_input ?>" max="<?= $san_pham['SoLuongTon'] ?>" value="<?= $min_input ?>" oninput="tinhTongTien(this)">
                                </div>
                                <div class="col-sm-7 text-sm-end d-flex flex-column justify-content-end">
                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mb-1">
                                        <span class="text-light small text-uppercase">Tạm tính:</span>
                                        <span class="fw-bold text-white" id="tam_tinh_hien_thi"><?= number_format($gia_thuc_te * $min_input, 0, ',', '.') ?>đ</span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mb-1" id="box_giam_gia" style="display: none !important;">
                                        <span class="text-warning small text-uppercase">Voucher Sàn:</span>
                                        <span class="fw-bold text-warning" id="giam_gia_hien_thi">-0đ</span>
                                    </div>

                                    <div class="d-flex justify-content-between justify-content-sm-end gap-3 mt-2 border-top border-light border-opacity-25 pt-2">
                                        <span class="text-light fw-bold text-uppercase mt-1">Tổng cộng:</span>
                                        <span class="fs-3 fw-bold text-success" id="tong_tien_hien_thi"><?= number_format($gia_thuc_te * $min_input, 0, ',', '.') ?>đ</span>
                                    </div>
                                </div>
                            </div>

                            <!-- KHUNG NHẬP MÃ GIẢM GIÁ -->
                            <div class="mb-4 bg-light bg-opacity-10 p-3 rounded-4 border border-light border-opacity-25 shadow-sm">
                                <label class="form-label text-white fw-bold small text-uppercase mb-2"><i data-lucide="ticket" style="width: 16px;" class="me-1 mb-1 text-warning"></i> Mã Khuyến Mãi (Nếu có)</label>
                                <div class="input-group">
                                    <input type="text" id="voucher_code" class="form-control glass-input border-end-0 text-uppercase fw-bold" placeholder="Nhập mã ưu đãi (VD: TRAICAYHU)...">
                                    <button type="button" class="btn btn-warning fw-bold px-4 shadow" onclick="apDungMa()"><i data-lucide="check" style="width: 18px;" class="mb-1"></i> Áp Dụng</button>
                                </div>
                                <div id="voucher_message" class="small mt-2 fw-medium"></div>
                            </div>
                            
                            <input type="hidden" name="ma_giam_gia_hidden" id="ma_giam_gia_hidden" value="">

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <label class="form-label text-light fw-medium small text-uppercase">Họ tên người nhận</label>
                                    <input type="text" name="ten_nguoi_nhan" class="form-control glass-input py-2 rounded-pill" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label text-light fw-medium small text-uppercase">Số điện thoại</label>
                                    <input type="text" name="sdt_nguoi_nhan" class="form-control glass-input py-2 rounded-pill" value="<?= htmlspecialchars($sdt_mac_dinh) ?>" required>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label text-light fw-medium small text-uppercase">Địa chỉ chi tiết</label>
                                <textarea name="dia_chi" class="form-control glass-input py-3 rounded-4" rows="2" required><?= htmlspecialchars($diachi_mac_dinh) ?></textarea>
                            </div>
                            
                            <div class="form-check mb-4 ms-2">
                                <input class="form-check-input bg-success border-0" type="checkbox" name="luu_dia_chi" id="luuDiaChi" value="1" checked>
                                <label class="form-check-label text-light small opacity-75" for="luuDiaChi">Lưu làm địa chỉ mặc định</label>
                            </div>

                            <!-- ĐÃ NÂNG CẤP CHỌN PHƯƠNG THỨC THANH TOÁN (COD HOẶC VNPAY) -->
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
                        <?php else: ?>
                            <div class="h-100 d-flex flex-column align-items-center justify-content-center text-center">
                                <i data-lucide="x-circle" class="text-danger mb-3" style="width: 64px; height: 64px;"></i>
                                <h4 class="text-white fw-bold mb-3">Tạm thời hết hàng</h4>
                                <a href="index.php" class="btn btn-outline-light rounded-pill px-4">Quay về trang chủ</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<!-- SCRIPT GỌI API KIỂM TRA MÃ VÀ TÍNH TOÁN GIÁ -->
<script>
    let tienGiamGia = 0; 
    const giaThucTe = <?= $gia_thuc_te ?>; 
    const choPhepLe = <?= $cho_phep_le ? 'true' : 'false' ?>;

    function tinhTongTien() {
        let inputElement = document.getElementById('so_luong_input');
        let soLuong = parseFloat(inputElement.value);
        if (isNaN(soLuong)) soLuong = 0;
        
        if (!choPhepLe && soLuong > 0 && !Number.isInteger(soLuong)) {
            soLuong = Math.floor(soLuong);
            inputElement.value = soLuong;
        }

        let tongTienGoc = giaThucTe * soLuong;
        let tongTienCuoi = tongTienGoc - tienGiamGia;
        if (tongTienCuoi < 0) tongTienCuoi = 0;

        document.getElementById('tam_tinh_hien_thi').innerText = new Intl.NumberFormat('vi-VN').format(tongTienGoc) + 'đ';
        document.getElementById('tong_tien_hien_thi').innerText = new Intl.NumberFormat('vi-VN').format(tongTienCuoi) + 'đ';
        
        if (tienGiamGia > 0) {
            document.getElementById('box_giam_gia').style.setProperty('display', 'flex', 'important');
            document.getElementById('giam_gia_hien_thi').innerText = "-" + new Intl.NumberFormat('vi-VN').format(tienGiamGia) + 'đ';
        } else {
            document.getElementById('box_giam_gia').style.setProperty('display', 'none', 'important');
        }
    }

    document.getElementById('so_luong_input').addEventListener('input', function() {
        tinhTongTien();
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
                tienGiamGia = data.giam_gia; 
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