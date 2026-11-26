<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Bắt buộc set múi giờ để kiểm tra giờ Flash Sale chính xác
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 3) {
    echo "<script>alert('Vui lòng đăng nhập với tài khoản Khách hàng!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();
$khach_hang_id = $_SESSION['user_id'];
$thong_bao = "";

// --- 1. LẤY THÔNG TIN NGƯỜI DÙNG TỰ ĐỘNG ĐIỀN VÀO FORM ---
$ten_mac_dinh = $_SESSION['user_name'] ?? '';
$sdt_mac_dinh = "";
$diachi_mac_dinh = "";
try {
    $stmt_user = $db->prepare("SELECT HoTen, SoDienThoai, DiaChi FROM nguoidung WHERE MaND = ? LIMIT 1");
    $stmt_user->execute([$khach_hang_id]);
    if ($user_info = $stmt_user->fetch(PDO::FETCH_ASSOC)) {
        $ten_mac_dinh = !empty($user_info['HoTen']) ? $user_info['HoTen'] : $ten_mac_dinh;
        $sdt_mac_dinh = $user_info['SoDienThoai'] ?? '';
        $diachi_mac_dinh = $user_info['DiaChi'] ?? '';
    }
} catch (PDOException $e) { }


// --- 2. XỬ LÝ CÁC THAO TÁC TRONG GIỎ HÀNG (Thêm, Sửa, Xóa) ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if ($action == 'add' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $_SESSION['cart'][$id] = isset($_SESSION['cart'][$id]) ? $_SESSION['cart'][$id] + 1 : 1;
        header("Location: gio_hang.php"); exit();
    } elseif ($action == 'remove' && isset($_GET['id'])) {
        unset($_SESSION['cart'][$_GET['id']]);
        header("Location: gio_hang.php"); exit();
    } elseif ($action == 'clear') {
        unset($_SESSION['cart']);
        header("Location: gio_hang.php"); exit();
    } elseif ($action == 'update' && isset($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $id => $qty) {
            if ($qty <= 0) unset($_SESSION['cart'][$id]);
            else $_SESSION['cart'][$id] = floatval($qty); // Chấp nhận số lẻ
        }
        header("Location: gio_hang.php"); exit();
    }
}


// --- 3. XỬ LÝ THANH TOÁN KHI BẤM NÚT "XÁC NHẬN ĐẶT HÀNG" ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_thanh_toan'])) {
    if (empty($_SESSION['cart'])) {
        $thong_bao = "<div class='alert alert-warning'>Giỏ hàng trống!</div>";
    } else {
        $ten_nguoi_nhan = trim($_POST['ten_nguoi_nhan']); 
        $sdt_nguoi_nhan = trim($_POST['sdt_nguoi_nhan']); 
        $dia_chi_giao = trim($_POST['dia_chi']);
        $pttt = $_POST['pttt'];
        $ma_giam_gia = isset($_POST['ma_giam_gia_hidden']) ? strtoupper(trim($_POST['ma_giam_gia_hidden'])) : null;

        if (empty($ten_nguoi_nhan) || empty($sdt_nguoi_nhan) || empty($dia_chi_giao)) {
            $thong_bao = "<div class='alert alert-warning'>Vui lòng nhập đủ thông tin giao hàng!</div>";
        } else {
            try {
                $db->beginTransaction();
                
                // 3.1 Tính toán lại tổng tiền từ DB ngay lúc này (Tránh hack đổi giá html hoặc Hết Flash Sale)
                $tong_tien_goc = 0;
                $chi_tiet_don = []; // Mảng tạm lưu chi tiết để chèn sau
                
                $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
                $query_check = "SELECT ns.MaNS, ns.GiaBan, ns.SoLuongTon, ctfs.MaFS, ctfs.GiaFlashSale,
                                       IF(fs.TrangThai = 1 AND NOW() BETWEEN fs.ThoiGianBatDau AND fs.ThoiGianKetThuc, 1, 0) as DangFlashSale
                                FROM nongsan ns
                                LEFT JOIN chitietflashsale ctfs ON ns.MaNS = ctfs.MaNS
                                LEFT JOIN flashsale fs ON ctfs.MaFS = fs.MaFS
                                WHERE ns.MaNS IN ($ids)";
                $stmt_check = $db->query($query_check);
                $san_pham_db = [];
                while ($row = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                    $san_pham_db[$row['MaNS']] = $row;
                }

                foreach ($_SESSION['cart'] as $ma_ns => $so_luong) {
                    if (!isset($san_pham_db[$ma_ns]) || $san_pham_db[$ma_ns]['SoLuongTon'] < $so_luong) {
                        throw new Exception("Sản phẩm mã $ma_ns không tồn tại hoặc không đủ số lượng tồn kho!");
                    }
                    
                    // Quyết định giá thực tế: Nếu ngay thời điểm bấm Đặt hàng mà FlashSale còn sống -> lấy giá FS
                    $sp = $san_pham_db[$ma_ns];
                    $gia_thuc_te = ($sp['DangFlashSale'] == 1) ? $sp['GiaFlashSale'] : $sp['GiaBan'];
                    $tien_san_bu = ($sp['DangFlashSale'] == 1) ? ($sp['GiaBan'] - $sp['GiaFlashSale']) * $so_luong : 0;
                    
                    $tong_tien_goc += ($gia_thuc_te * $so_luong);
                    
                    $chi_tiet_don[] = [
                        'ma_ns' => $ma_ns, 'so_luong' => $so_luong, 'don_gia' => $gia_thuc_te,
                        'tien_san_bu' => $tien_san_bu, 'ma_fs' => $sp['MaFS'], 'is_fs' => $sp['DangFlashSale']
                    ];
                }

                // 3.2 Tính toán Voucher
                $so_tien_giam = 0;
                if (!empty($ma_giam_gia)) {
                    $stmt_vc = $db->prepare("SELECT * FROM magiamgia WHERE MaCode = ? AND TrangThai = 1 AND SoLuong > 0 AND NgayHetHan >= NOW()");
                    $stmt_vc->execute([$ma_giam_gia]);
                    $voucher = $stmt_vc->fetch();
                    
                    if ($voucher && $tong_tien_goc >= $voucher['DonToiThieu']) {
                        $so_tien_giam = ($voucher['PhanTramGiam'] > 0) ? $tong_tien_goc * ($voucher['PhanTramGiam'] / 100) : $voucher['TienGiamTrucTiep'];
                        if ($so_tien_giam > $tong_tien_goc) $so_tien_giam = $tong_tien_goc;
                    } else { $ma_giam_gia = null; }
                }

                $tong_tien_thanh_toan = $tong_tien_goc - $so_tien_giam;
                $dia_chi_gop = "Người nhận: $ten_nguoi_nhan | SĐT: $sdt_nguoi_nhan | ĐC: $dia_chi_giao";

                // 3.3 Chèn vào bảng donhang
                $stmt_dh = $db->prepare("INSERT INTO donhang (MaNguoiMua, TongTien, PhuongThucThanhToan, DiaChiGiaoHang, TrangThai, CodeGiamGia, SoTienDuocGiam) VALUES (?, ?, ?, ?, 0, ?, ?)");
                $stmt_dh->execute([$khach_hang_id, $tong_tien_thanh_toan, $pttt, $dia_chi_gop, $ma_giam_gia, $so_tien_giam]);
                $ma_dh = $db->lastInsertId();

                // 3.4 Chèn chi tiết, trừ tồn kho, tăng số lượng bán Flash Sale
                $stmt_ct = $db->prepare("INSERT INTO chitietdonhang (MaDH, MaNS, SoLuong, DonGia, `TienSànBù`) VALUES (?, ?, ?, ?, ?)");
                $stmt_tru_ton =$db->prepare("UPDATE nongsan SET SoLuongTon = SoLuongTon - ? WHERE MaNS = ?");
                $stmt_tang_fs =$db->prepare("UPDATE chitietflashsale SET DaBan = DaBan + ? WHERE MaNS = ? AND MaFS = ?");

                foreach ($chi_tiet_don as $ct) {
                    $stmt_ct->execute([$ma_dh,$ct['ma_ns'], $ct['so_luong'],$ct['don_gia'], $ct['tien_san_bu']]);
                    $stmt_tru_ton->execute([$ct['so_luong'],$ct['ma_ns']]);
                    if ($ct['is_fs'] == 1) {
                        $stmt_tang_fs->execute([$ct['so_luong'], $ct['ma_ns'],$ct['ma_fs']]);
                    }
                }

                // Trừ lượt Voucher
                if ($ma_giam_gia) {
                    $db->prepare("UPDATE magiamgia SET SoLuong = SoLuong - 1 WHERE MaCode = ?")->execute([$ma_giam_gia]);
                }

                // Lưu địa chỉ mặc định
                if (isset($_POST['luu_dia_chi']) && $_POST['luu_dia_chi'] == 1) {
                    $db->prepare("UPDATE nguoidung SET HoTen = ?, SoDienThoai = ?, DiaChi = ? WHERE MaND = ?")->execute([$ten_nguoi_nhan,$sdt_nguoi_nhan, $dia_chi_giao,$khach_hang_id]);
                }

                $db->commit();
                unset($_SESSION['cart']);
                echo "<script>alert('Đặt hàng thành công!'); window.location.href='lich_su_mua_hang.php';</script>";
                exit();

            } catch (Exception $e) {
                $db->rollBack();$thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>";
            }
        }
    }
}


// --- 4. LẤY DỮ LIỆU ĐỂ HIỂN THỊ GIỎ HÀNG (SỬ DỤNG SQL ĐỂ KIỂM TRA FLASH SALE THÔNG MINH) ---
$cart_items = [];$tong_cong = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
    
    /* 
       CÂU LỆNH SQL THẦN THÁNH: 
       IF(fs.TrangThai = 1 AND NOW() BETWEEN fs.ThoiGianBatDau AND fs.ThoiGianKetThuc...
       Nghĩa là: Nếu lúc tải trang giỏ hàng mà thời gian thực (NOW) vẫn đang nằm trong khung giờ Sale, 
       thì cột GiaThucTe sẽ lấy giá FlashSale. Nếu đã qua giờ (Hết Sale), nó tự động lấy lại GiaBan (giá gốc)!
    */
    $query = "SELECT ns.MaNS, ns.TenNS, ns.HinhAnh, ns.DonViTinh, ns.GiaBan, ns.SoLuongTon,
                     ctfs.GiaFlashSale, fs.ThoiGianKetThuc,
                     IF(fs.TrangThai = 1 AND NOW() BETWEEN fs.ThoiGianBatDau AND fs.ThoiGianKetThuc, 1, 0) as DangFlashSale,
                     IF(fs.TrangThai = 1 AND NOW() BETWEEN fs.ThoiGianBatDau AND fs.ThoiGianKetThuc, ctfs.GiaFlashSale, ns.GiaBan) as GiaThucTe
              FROM nongsan ns
              LEFT JOIN chitietflashsale ctfs ON ns.MaNS = ctfs.MaNS
              LEFT JOIN flashsale fs ON ctfs.MaFS = fs.MaFS
              WHERE ns.MaNS IN ($ids)";
              
    $stmt = $db->query($query);
    
    while ($row =$stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['SoLuongMua'] =$_SESSION['cart'][$row['MaNS']];
        $row['ThanhTien'] = $row['GiaThucTe'] *$row['SoLuongMua'];
        $tong_cong +=$row['ThanhTien'];
        $cart_items[] =$row;
    }
}

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .glass-panel { background: rgba(255, 255, 255, 0.95); border-radius: 1.5rem; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    .cart-img { width: 70px; height: 70px; object-fit: cover; border-radius: 0.8rem; }
    .glass-input { background: #f8fafc; border: 1px solid #e2e8f0; }
    .fs-badge-cart { background: linear-gradient(90deg, #ef4444 0%, #f97316 100%); color: white; font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; font-weight: bold; margin-left: 5px;}
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <?= $thong_bao ?>

    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (empty($cart_items)): ?>
        <div class="glass-panel text-center py-5">
            <i data-lucide="shopping-cart" class="text-muted opacity-25 mb-4" style="width: 80px; height: 80px;"></i>
            <h3 class="fw-bold text-dark">Giỏ hàng của bạn đang trống</h3>
            <p class="text-muted">Hãy quay lại trang chủ để chọn mua những nông sản tươi ngon nhé!</p>
            <a href="index.php" class="btn btn-success rounded-pill px-5 mt-3 fw-bold">Tiếp tục mua sắm</a>
        </div>
    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
        <form action="gio_hang.php?action=update" method="POST" id="formCapNhat"></form>
        <form action="gio_hang.php" method="POST" id="formThanhToan">
            
            <div class="row g-4">
                <!-- CỘT TRÁI: DANH SÁCH SẢN PHẨM -->
                <div class="col-lg-8">
                    <div class="glass-panel h-100">
                        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                            <h4 class="fw-bold text-dark mb-0">Giỏ Hàng</h4>
                            <span class="text-muted"><?= count($cart_items) ?> Sản phẩm</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-borderless align-middle">
                                <thead class="text-muted small text-uppercase border-bottom">
                                    <tr>
                                        <th style="width: 45%;">Sản phẩm</th>
                                        <th style="width: 20%;">Đơn giá</th>
                                        <th style="width: 15%;">Số lượng</th>
                                        <th style="width: 15%; text-align: right;">Thành tiền</th>
                                        <th style="width: 5%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($cart_items as$item): ?>
                                    <tr class="border-bottom">
                                        <td class="py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= htmlspecialchars($item['HinhAnh']) ?>" class="cart-img border">
                                                <div>
                                                    <h6 class="fw-bold text-dark mb-1 d-flex align-items-center flex-wrap">
                                                        <?= htmlspecialchars($item['TenNS']) ?>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($item['DangFlashSale']): ?>
                                                            <span class="fs-badge-cart"><i data-lucide="zap" style="width: 10px;"></i> SALE</span>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                    </h6>
                                                    <small class="text-muted">Đơn vị: <?= $item['DonViTinh'] ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td class="py-3">
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($item['DangFlashSale']): ?>
                                                <div class="fw-bold text-danger fs-6"><?= number_format($item['GiaThucTe'], 0, ',', '.') ?>đ</div>
                                                <div class="text-muted text-decoration-line-through small"><?= number_format($item['GiaBan'], 0, ',', '.') ?>đ</div>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                <div class="fw-bold text-dark fs-6"><?= number_format($item['GiaThucTe'], 0, ',', '.') ?>đ</div>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        </td>
                                        
                                        <td class="py-3">
                                            <input type="number" name="quantities[<?= $item['MaNS'] ?>]" value="<?= $item['SoLuongMua'] ?>" class="form-control text-center bg-light border-0 fw-bold" style="width: 70px;" form="formCapNhat" min="0.1" step="0.1" max="<?= $item['SoLuongTon'] ?>" onchange="document.getElementById('formCapNhat').submit()">
                                        </td>
                                        
                                        <td class="py-3 text-end fw-bold <?= $item['DangFlashSale'] ? 'text-danger' : 'text-success' ?>">
                                            <?= number_format($item['ThanhTien'], 0, ',', '.') ?>đ
                                        </td>
                                        
                                        <td class="py-3 text-end">
                                            <a href="?action=remove&id=<?= $item['MaNS'] ?>" class="text-danger opacity-50 hover-opacity-100"><i data-lucide="trash-2" style="width: 18px;"></i></a>
                                        </td>
                                    </tr>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4"><i data-lucide="arrow-left" style="width: 16px;" class="mb-1"></i> Mua thêm</a>
                            <a href="?action=clear" class="text-danger text-decoration-none fw-medium" onclick="return confirm('Bạn muốn xóa sạch giỏ hàng?');">Xóa sạch giỏ hàng</a>
                        </div>
                    </div>
                </div>

                <!-- CỘT PHẢI: THÔNG TIN THANH TOÁN VÀ VOUCHER -->
                <div class="col-lg-4">
                    <div class="glass-panel h-100" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                        <h4 class="fw-bold text-dark mb-4 border-bottom border-success border-opacity-25 pb-3">Tóm Tắt Đơn Hàng</h4>
                        
                        <div class="d-flex justify-content-between mb-3 text-muted">
                            <span>Tạm tính (<?= count($cart_items) ?> món):</span>
                            <span class="fw-bold text-dark" id="tam_tinh_hien_thi"><?= number_format($tong_cong, 0, ',', '.') ?>đ</span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3 text-muted">
                            <span>Phí vận chuyển:</span>
                            <span class="fw-bold text-success">Miễn phí</span>
                        </div>

                        <!-- KHU VỰC VOUCHER -->
                        <div class="d-flex justify-content-between mb-3 text-warning" id="box_giam_gia" style="display: none !important;">
                            <span class="fw-bold">Voucher Sàn:</span>
                            <span class="fw-bold" id="giam_gia_hien_thi">-0đ</span>
                        </div>
                        
                        <div class="mb-4 pt-3 border-top border-success border-opacity-25">
                            <label class="form-label text-dark fw-bold small text-uppercase mb-2"><i data-lucide="ticket" style="width: 16px;" class="me-1 mb-1 text-warning"></i> Mã Ưu Đãi</label>
                            <div class="input-group">
                                <input type="text" id="voucher_code" class="form-control glass-input border-end-0 text-uppercase fw-bold bg-white" placeholder="Mã giảm giá...">
                                <button type="button" class="btn btn-warning fw-bold px-3 shadow-sm" onclick="apDungMa()"><i data-lucide="check" style="width: 18px;" class="mb-1"></i> Áp Dụng</button>
                            </div>
                            <div id="voucher_message" class="small mt-2 fw-medium"></div>
                        </div>
                        <input type="hidden" name="ma_giam_gia_hidden" id="ma_giam_gia_hidden" value="" form="formThanhToan">

                        <div class="d-flex justify-content-between mb-4 pt-3 border-top border-success border-opacity-25">
                            <span class="fw-bold text-dark fs-5 mt-1">Tổng Cộng:</span>
                            <span class="fw-bold text-success fs-3" id="tong_tien_hien_thi"><?= number_format($tong_cong, 0, ',', '.') ?>đ</span>
                        </div>

                        <h6 class="fw-bold text-dark mt-4 mb-3">Thông Tin Giao Hàng</h6>
                        
                        <!-- ĐÃ FIX LỖI: Tự động đổ tên, sđt, địa chỉ từ DB vào Form -->
                        <div class="mb-3">
                            <input type="text" name="ten_nguoi_nhan" class="form-control glass-input bg-white rounded-3 py-2" placeholder="Họ và tên" value="<?= htmlspecialchars($ten_mac_dinh) ?>" required form="formThanhToan">
                        </div>
                        <div class="mb-3">
                            <input type="text" name="sdt_nguoi_nhan" class="form-control glass-input bg-white rounded-3 py-2" placeholder="Số điện thoại" value="<?= htmlspecialchars($sdt_mac_dinh) ?>" required form="formThanhToan">
                        </div>
                        <div class="mb-3">
                            <textarea name="dia_chi" class="form-control glass-input bg-white rounded-3 py-2" rows="2" placeholder="Địa chỉ chi tiết (Số nhà, đường, xã/phường...)" required form="formThanhToan"><?= htmlspecialchars($diachi_mac_dinh) ?></textarea>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input bg-success border-0" type="checkbox" name="luu_dia_chi" id="luuDiaChi" value="1" checked form="formThanhToan">
                            <label class="form-check-label text-muted small" for="luuDiaChi">Lưu làm thông tin mặc định</label>
                        </div>
                        <div class="mb-4">
                            <select name="pttt" class="form-select glass-input bg-white rounded-3 py-2 fw-medium" required form="formThanhToan">
                                <option value="COD">Thanh toán tiền mặt (COD)</option>
                                <option value="Chuyển khoản">Chuyển khoản ngân hàng</option>
                            </select>
                        </div>

                        <button type="submit" name="btn_thanh_toan" class="btn btn-success w-100 rounded-pill py-3 fw-bold fs-5 shadow" form="formThanhToan">TIẾN HÀNH ĐẶT HÀNG</button>
                    </div>
                </div>
            </div>
        </form>
    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>

<!-- SCRIPT GỌI API KIỂM TRA MÃ GIẢM GIÁ (DÙNG CHUNG API CỦA FILE DAT_HANG.PHP) -->
<script>
    let tienGiamGia = 0; 
    const tongTienGocBanDau = <?= $tong_cong ?>; 

    function capNhatHienThiTongTien() {
        let tongTienCuoi = tongTienGocBanDau - tienGiamGia;
        if (tongTienCuoi < 0) tongTienCuoi = 0;

        document.getElementById('tong_tien_hien_thi').innerText = new Intl.NumberFormat('vi-VN').format(tongTienCuoi) + 'đ';
        
        if (tienGiamGia > 0) {
            document.getElementById('box_giam_gia').style.setProperty('display', 'flex', 'important');
            document.getElementById('giam_gia_hien_thi').innerText = "-" + new Intl.NumberFormat('vi-VN').format(tienGiamGia) + 'đ';
        } else {
            document.getElementById('box_giam_gia').style.setProperty('display', 'none', 'important');
        }
    }

    async function apDungMa() {
        const code = document.getElementById('voucher_code').value;
        const msgDiv = document.getElementById('voucher_message');

        if(!code) {
            msgDiv.innerHTML = '<span class="text-warning"><i data-lucide="alert-circle" style="width:14px"></i> Vui lòng nhập mã!</span>';
            lucide.createIcons(); return;
        }

        try {
            const response = await fetch('api_voucher.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code: code, tong_tien: tongTienGocBanDau })
            });
            const data = await response.json();

            if(data.success) {
                msgDiv.innerHTML = `<span class="text-success fw-bold"><i data-lucide="check-circle-2" style="width:14px" class="mb-1"></i> ${data.thong_bao}</span>`;
                tienGiamGia = data.giam_gia; 
                document.getElementById('ma_giam_gia_hidden').value = code; 
            } else {
                msgDiv.innerHTML = `<span class="text-danger fw-bold"><i data-lucide="x-circle" style="width:14px" class="mb-1"></i> ${data.thong_bao}</span>`;
                tienGiamGia = 0;
                document.getElementById('ma_giam_gia_hidden').value = ""; 
            }
            capNhatHienThiTongTien(); 
            lucide.createIcons();
        } catch(e) {
            msgDiv.innerHTML = '<span class="text-danger">Lỗi hệ thống! Không thể kiểm tra mã.</span>';
        }
    }
    
    // Khởi tạo icon
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }
</script>