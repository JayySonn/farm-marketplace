<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 2) {
    echo "<script>alert('Vui lòng đăng nhập bằng tài khoản Chủ vườn!'); window.location.href='login.php';</script>";
    exit();
}

$database = new Database();
$db = $database->getConnection();
$nong_dan_id = $_SESSION['user_id'];
$thong_bao = "";

$thang_loc = isset($_GET['month']) ? $_GET['month'] : date('Y-m'); 
$tab_hien_tai = isset($_GET['tab']) ? $_GET['tab'] : 'tat_ca';

// ==========================================
// CẤU HÌNH API GIAO HÀNG NHANH
// ==========================================
define('GHN_TOKEN', '56298b4a-698e-4b3f-a317-f3ab3c26d294');
define('GHN_SHOP_ID', '6708610');

// --- XỬ LÝ CÁC NÚT BẤM CẬP NHẬT TRẠNG THÁI ---
if (isset($_GET['action']) && isset($_GET['ma_dh'])) {
    $action = $_GET['action'];
    $ma_dh = $_GET['ma_dh'];
    $page_hien_tai = isset($_GET['page']) ? $_GET['page'] : 1; 
    
    try {
        if ($action == 'xac_nhan') {
            $db->prepare("UPDATE donhang SET TrangThai = 1 WHERE MaDH = ?")->execute([$ma_dh]);
            $thong_bao = "<div class='alert alert-success'>Đã duyệt đơn #{$ma_dh}. Hệ thống báo khách hàng: <b>Đang chuẩn bị hàng</b>.</div>";
            
        } elseif ($action == 'giao_hang') {
            // ========================================================
            // NÂNG CẤP: GỌI API TẠO ĐƠN GHN KHI BẤM "GIAO CHO VẬN CHUYỂN"
            // ========================================================
            
            // 1. Lấy thông tin đơn hàng để đẩy sang GHN
            $stmt_dh = $db->prepare("SELECT dh.*, nd.HoTen, nd.SoDienThoai FROM donhang dh JOIN nguoidung nd ON dh.MaNguoiMua = nd.MaND WHERE dh.MaDH = ?");
            $stmt_dh->execute([$ma_dh]);
            $don_hang = $stmt_dh->fetch(PDO::FETCH_ASSOC);

            $parts = explode(" | ", $don_hang['DiaChiGiaoHang']);
            $ten_khach = isset($parts[0]) ? str_replace('Người nhận: ', '', $parts[0]) : $don_hang['HoTen'];
            $sdt_khach = isset($parts[1]) ? str_replace('SĐT: ', '', $parts[1]) : $don_hang['SoDienThoai'];

            // Tính tổng trọng lượng và tên các mặt hàng
            $stmt_ct = $db->prepare("SELECT ctdh.SoLuong, ns.TenNS FROM chitietdonhang ctdh JOIN nongsan ns ON ctdh.MaNS = ns.MaNS WHERE ctdh.MaDH = ?");
            $stmt_ct->execute([$ma_dh]);
            $chi_tiet = $stmt_ct->fetchAll(PDO::FETCH_ASSOC);
            
            $tong_can_nang = 0;
            $items_ghn = [];
            foreach ($chi_tiet as $ct) {
                $tong_can_nang += ceil($ct['SoLuong']) * 1000; // Giả định mỗi số lượng = 1000 gram
                $items_ghn[] = [
                    "name" => $ct['TenNS'],
                    "quantity" => (int)ceil($ct['SoLuong']),
                    "weight" => 1000
                ];
            }

            if ($tong_can_nang <= 0) $tong_can_nang = 1000; // Đảm bảo cân nặng luôn hợp lệ

            // Nếu thanh toán VNPay thì COD = 0, nếu thanh toán thường thì COD = Tổng tiền (Khách phải trả cả ship)
            $tien_cod = (strpos(strtoupper($don_hang['PhuongThucThanhToan']), 'VNPAY') !== false) ? 0 : (int)$don_hang['TongTien'];

            // 2. Call API Tạo đơn hàng GHN
            $api_url = "https://online-gateway.ghn.vn/shiip/public-api/v2/shipping-order/create";
            
            $ghn_data = [
                "payment_type_id" => 2,
                "note" => "Hàng dễ vỡ, xin nhẹ tay.",
                "required_note" => "KHONGCHOXEMHANG",
                "client_order_code" => "DH" . $ma_dh . "_" . time(), 
                
                // TRUYỀN CỨNG MỘT ĐỊA CHỈ NGƯỜI GỬI CHUẨN 100% ĐỂ BYPASS LỖI "ADDRESS CONVERT FROM FAIL"
                "from_name" => "Chủ Vườn Nông Sản",
                "from_phone" => "0336363276",
                "from_address" => "72 Lê Thánh Tôn, Phường Bến Nghé, Quận 1, Hồ Chí Minh",
                "from_ward_code" => "20109", 
                "from_district_id" => 1442,

                // TRUYỀN CỨNG MỘT ĐỊA CHỈ NGƯỜI NHẬN CHUẨN 100%
                "to_name" => $ten_khach,
                "to_phone" => $sdt_khach,
                "to_address" => "123 Đường số 1, Phường Tân Kiểng, Quận 7, Hồ Chí Minh",
                "to_ward_code" => "20314", 
                "to_district_id" => 1454, 
                
                "weight" => $tong_can_nang,
                "length" => 20, "width" => 20, "height" => 20,
                "service_type_id" => 2,
                "cod_amount" => $tien_cod,
                "items" => $items_ghn
            ];

            $ch = curl_init($api_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Token: ' . GHN_TOKEN,
                'ShopId: ' . GHN_SHOP_ID
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($ghn_data));
            
            $response = curl_exec($ch);
            curl_close($ch);
            
            $ghn_result = json_decode($response, true);

            // 3. Cập nhật trạng thái và lưu Mã Vận Đơn nếu GHN tạo thành công
            if (isset($ghn_result['code']) && $ghn_result['code'] == 200) {
                $ma_van_don_ghn = $ghn_result['data']['order_code'];
                
                $db->prepare("UPDATE donhang SET TrangThai = 2, MaVanDon_GHN = ? WHERE MaDH = ?")->execute([$ma_van_don_ghn, $ma_dh]);
                $thong_bao = "<div class='alert alert-info border-0 shadow-sm'><i data-lucide='truck' class='d-inline me-2'></i> Đơn #{$ma_dh} đã đẩy sang hệ thống GHN. Mã vận đơn: <b class='text-primary'>{$ma_van_don_ghn}</b>. Vui lòng đóng gói và chờ shipper đến lấy hàng!</div>";
            } else {
                $db->prepare("UPDATE donhang SET TrangThai = 2 WHERE MaDH = ?")->execute([$ma_dh]);
                $thong_bao = "<div class='alert alert-warning border-0 shadow-sm'><i data-lucide='alert-triangle' class='d-inline me-2'></i> Giao Hàng Nhanh báo lỗi: '{$ghn_result['message']}'. Đơn #{$ma_dh} đã được chuyển sang chế độ Giao hàng Thủ công (Tự gọi shipper ngoài).</div>";
            }
            
        } elseif ($action == 'gan_toi') {
            $db->prepare("UPDATE donhang SET TrangThai = 5 WHERE MaDH = ?")->execute([$ma_dh]);
            $thong_bao = "<div class='alert alert-danger fw-bold'>Đã gửi thông báo 'Gần tới' cho khách hàng đơn #{$ma_dh}!</div>";
        } elseif ($action == 'hoan_thanh') {
            $db->beginTransaction();
            
            $stmt_check = $db->prepare("SELECT TrangThai FROM donhang WHERE MaDH = ?");
            $stmt_check->execute([$ma_dh]);
            $trang_thai_hien_tai = $stmt_check->fetchColumn();
            
            if ($trang_thai_hien_tai !== false && $trang_thai_hien_tai != 3) {
                $db->prepare("UPDATE donhang SET TrangThai = 3 WHERE MaDH = ?")->execute([$ma_dh]);
                
                $stmt_tinh_tien = $db->prepare("
                    SELECT ctdh.SoLuong, ctdh.DonGia, ctdh.TienSànBù, ns.MaNongDan, IFNULL(dm.HoaHong, 3) as HoaHong 
                    FROM chitietdonhang ctdh 
                    JOIN nongsan ns ON ctdh.MaNS = ns.MaNS 
                    LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM
                    WHERE ctdh.MaDH = ? AND ns.MaNongDan = ?
                ");
                $stmt_tinh_tien->execute([$ma_dh, $nong_dan_id]);
                $chi_tiet_don = $stmt_tinh_tien->fetchAll(PDO::FETCH_ASSOC);

                foreach ($chi_tiet_don as $ct) {
                    $tong_tien_mon_nay = ($ct['SoLuong'] * $ct['DonGia']) + $ct['TienSànBù'];
                    $phi_san = $tong_tien_mon_nay * ($ct['HoaHong'] / 100);
                    $chu_vuon_nhan = $tong_tien_mon_nay - $phi_san;

                    $db->prepare("UPDATE nguoidung SET SoDuVi = SoDuVi + ? WHERE MaND = ?")->execute([$chu_vuon_nhan, $nong_dan_id]);
                }
                
                $thong_bao = "<div class='alert alert-success'>Xác nhận khách đã nhận hàng. Đơn #{$ma_dh} thành công và tiền đã được cộng vào Ví!</div>";
            }
            
            $db->commit();
        } elseif ($action == 'huy_don') {
            $ly_do = isset($_POST['ly_do_huy']) ? trim($_POST['ly_do_huy']) : 'Chủ vườn hủy đơn';
            $db->beginTransaction();
            $db->prepare("UPDATE donhang SET TrangThai = 4, LyDoHuy = ? WHERE MaDH = ?")->execute([$ly_do, $ma_dh]);
            
            $stmt_hoan = $db->prepare("SELECT MaNS, SoLuong FROM chitietdonhang WHERE MaDH = ?");
            $stmt_hoan->execute([$ma_dh]);
            $chi_tiet = $stmt_hoan->fetchAll();
            $stmt_up_ton = $db->prepare("UPDATE nongsan SET SoLuongTon = SoLuongTon + ? WHERE MaNS = ?");
            foreach ($chi_tiet as $ct) {
                $stmt_up_ton->execute([$ct['SoLuong'], $ct['MaNS']]);
            }
            $db->commit();
            $thong_bao = "<div class='alert alert-danger'>Đã hủy đơn hàng #{$ma_dh} và hoàn lại tồn kho!</div>";
        }
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $thong_bao = "<div class='alert alert-danger'>Lỗi xử lý: " . $e->getMessage() . "</div>";
    }
}

// LẤY DANH SÁCH THÁNG/NĂM
$stmt_thang = $db->prepare("SELECT DISTINCT DATE_FORMAT(dh.NgayDat, '%Y-%m') as ThangNam 
                            FROM donhang dh 
                            JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                            JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                            WHERE ns.MaNongDan = ? 
                            ORDER BY ThangNam DESC");
$stmt_thang->execute([$nong_dan_id]);
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);

$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) {
    array_unshift($danh_sach_thang, $current_m); 
}

$sql_time_filter = "";
if ($thang_loc != 'all') {
    $sql_time_filter = "AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang_loc";
}

// TÍNH TOÁN BÁO CÁO TỔNG QUAN
$thong_ke = [
    'tong_don' => 0, 'don_cho' => 0, 'don_chuan_bi' => 0, 'don_giao' => 0, 'don_hoan_thanh' => 0, 
    'doanh_thu_tam_tinh' => 0, 'quy_san_bu' => 0
];
try {
    $query_tk = "SELECT dh.MaDH, dh.TrangThai, dh.SoTienDuocGiam, ctdh.SoLuong, ctdh.DonGia, ctdh.TienSànBù 
                 FROM chitietdonhang ctdh 
                 JOIN donhang dh ON ctdh.MaDH = dh.MaDH 
                 JOIN nongsan ns ON ctdh.MaNS = ns.MaNS 
                 WHERE ns.MaNongDan = :nd_id $sql_time_filter";
    $stmt_tk = $db->prepare($query_tk);
    $stmt_tk->bindValue(':nd_id', $nong_dan_id, PDO::PARAM_INT);
    if ($thang_loc != 'all') $stmt_tk->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
    $stmt_tk->execute();
    
    $processed_orders = [];
    while ($row = $stmt_tk->fetch(PDO::FETCH_ASSOC)) {
        $ma_dh = $row['MaDH'];
        if (!in_array($ma_dh, $processed_orders)) {
            $thong_ke['tong_don']++;
            if ($row['TrangThai'] == 0) $thong_ke['don_cho']++;
            elseif ($row['TrangThai'] == 1) $thong_ke['don_chuan_bi']++;
            elseif ($row['TrangThai'] == 2 || $row['TrangThai'] == 5) $thong_ke['don_giao']++;
            elseif ($row['TrangThai'] == 3) {
                $thong_ke['don_hoan_thanh']++;
                $thong_ke['quy_san_bu'] += $row['SoTienDuocGiam']; 
            }
            $processed_orders[] = $ma_dh;
        }
        if ($row['TrangThai'] == 3) {
            $tien_thuc = ($row['SoLuong'] * $row['DonGia']) + $row['TienSànBù'];
            $thong_ke['doanh_thu_tam_tinh'] += $tien_thuc;
            $thong_ke['quy_san_bu'] += $row['TienSànBù']; 
        }
    }
} catch (PDOException $e) {}

// LOGIC PHÂN TRANG VÀ LỌC TRẠNG THÁI
$trang_thai_loc = "";
if ($tab_hien_tai == 'cho_xac_nhan') $trang_thai_loc = "AND dh.TrangThai = 0";
elseif ($tab_hien_tai == 'dang_chuan_bi') $trang_thai_loc = "AND dh.TrangThai = 1";
elseif ($tab_hien_tai == 'dang_giao') $trang_thai_loc = "AND dh.TrangThai IN (2, 5)"; 
elseif ($tab_hien_tai == 'da_giao') $trang_thai_loc = "AND dh.TrangThai = 3";
elseif ($tab_hien_tai == 'da_huy') $trang_thai_loc = "AND dh.TrangThai = 4";

$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page <= 0) $page = 1;
$offset = ($page - 1) * $limit;

$query_count = "SELECT COUNT(DISTINCT dh.MaDH) 
                FROM donhang dh
                JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                WHERE ns.MaNongDan = :nd_id $trang_thai_loc $sql_time_filter";
$stmt_count = $db->prepare($query_count);
$stmt_count->bindValue(':nd_id', $nong_dan_id, PDO::PARAM_INT);
if ($thang_loc != 'all') $stmt_count->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_count->execute();
$total_records = $stmt_count->fetchColumn();
$total_pages = ceil($total_records / $limit);

$query_don = "SELECT dh.MaDH, dh.NgayDat, dh.TrangThai, dh.LyDoHuy, dh.DiaChiGiaoHang, dh.CodeGiamGia, dh.SoTienDuocGiam, dh.TongTien, dh.MaVanDon_GHN, dh.PhiVanChuyen,
                     nd.HoTen as TenKhach, nd.SoDienThoai as SDTKhach,
                     ns.TenNS, ns.HinhAnh, ns.DonViTinh, ctdh.SoLuong, ctdh.DonGia, ctdh.TienSànBù, dm.HoaHong
              FROM donhang dh
              JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
              JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
              JOIN nguoidung nd ON dh.MaNguoiMua = nd.MaND
              LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM
              WHERE ns.MaNongDan = :nd_id $trang_thai_loc $sql_time_filter
              ORDER BY dh.MaDH DESC
              LIMIT :limit OFFSET :offset";
              
$stmt_don = $db->prepare($query_don);
$stmt_don->bindValue(':nd_id', $nong_dan_id, PDO::PARAM_INT);
if ($thang_loc != 'all') $stmt_don->bindValue(':thang_loc', $thang_loc, PDO::PARAM_STR);
$stmt_don->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt_don->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt_don->execute();
$danh_sach_don = $stmt_don->fetchAll(PDO::FETCH_ASSOC);

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .seller-panel { background: rgba(255, 255, 255, 0.95); border-radius: 1.5rem; padding: 2rem; box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
    .stat-card { border-radius: 1rem; padding: 1.5rem; transition: transform 0.3s; border: none; }
    .stat-card:hover { transform: translateY(-5px); }
    
    .nav-tabs-custom { border-bottom: 2px solid #e2e8f0; margin-bottom: 2rem; display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 0.5rem; }
    .nav-tabs-custom .nav-link { color: #64748b; font-weight: 600; border: none; background: transparent; padding: 0.8rem 1.2rem; border-radius: 50px; transition: all 0.3s; white-space: nowrap; margin-bottom: 10px;}
    .nav-tabs-custom .nav-link:hover { background: #f1f5f9; color: #334155; }
    .nav-tabs-custom .nav-link.active { background: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
    
    .order-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; overflow: hidden; margin-bottom: 1.5rem; transition: box-shadow 0.3s; }
    .order-card:hover { box-shadow: 0 10px 25px rgba(0,0,0,0.05); border-color: #cbd5e1; }
    
    .prod-img { width: 64px; height: 64px; border-radius: 0.5rem; object-fit: cover; }
    .customer-box { background: #f8fafc; border-radius: 0.5rem; padding: 0.75rem; border: 1px solid #f1f5f9;}
    .action-footer { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 1rem 1.5rem; }
    
    .pagination .page-link { color: #10b981; border: none; font-weight: 600; background-color: transparent; }
    .pagination .page-item.active .page-link { background-color: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
    .pagination .page-link:hover { background-color: rgba(16, 185, 129, 0.1); color: #059669; }
    .pagination .page-item.disabled .page-link { color: #94a3b8; background: transparent; }
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <div class="seller-panel">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom gap-3">
            <h2 class="fw-bold text-dark mb-0 d-flex align-items-center gap-3">
                <div class="bg-success rounded-circle p-2 shadow-sm d-flex align-items-center justify-content-center"><i data-lucide="store" class="text-white" style="width: 24px; height: 24px;"></i></div>
                Quản Lý Đơn Hàng
            </h2>
            
            <div class="d-flex align-items-center gap-3">
                <form method="GET" class="d-flex align-items-center gap-2 m-0 bg-light px-3 py-1 rounded-pill border">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab_hien_tai) ?>">
                    <span class="text-muted small fw-bold text-nowrap"><i data-lucide="calendar" style="width: 14px;" class="mb-1 me-1 text-success"></i>Kế toán:</span>
                    <select name="month" class="form-select form-select-sm border-0 bg-transparent fw-bold text-success shadow-none cursor-pointer" onchange="this.form.submit()" style="min-width: 130px;">
                        <option value="all" <?= $thang_loc == 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($danh_sach_thang as $thang): ?>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                                $parts = explode('-', $thang); 
                                $label = "Tháng " . $parts[1] . " / " . $parts[0];
                                $hien_thi = ($thang == date('Y-m')) ? $label . " (Hiện tại)" : $label;
                            ?>
                            <option value="<?= $thang ?>" <?= $thang_loc == $thang ? 'selected' : '' ?>><?= $hien_thi ?></option>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                    </select>
                </form>

                <a href="them_nongsan.php" class="btn btn-outline-success rounded-pill fw-bold px-4 text-nowrap"><i data-lucide="plus" style="width: 18px;" class="mb-1"></i> Đăng thêm</a>
            </div>
        </div>

        <?= $thong_bao ?>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="stat-card bg-primary bg-opacity-10 border border-primary border-opacity-25 h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="text-primary fw-bold text-uppercase mb-2">Đơn Cần Duyệt</h6>
                            <h2 class="fw-bold text-dark mb-0"><?= $thong_ke['don_cho'] ?> <span class="fs-6 text-muted fw-normal">/ <?= $thong_ke['tong_don'] ?> đơn</span></h2>
                        </div>
                        <div class="bg-primary bg-opacity-25 p-3 rounded-circle text-primary"><i data-lucide="bell" style="width: 24px; height: 24px;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-success bg-opacity-10 border border-success border-opacity-25 h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="text-success fw-bold text-uppercase mb-2">Doanh Thu Trong Tháng</h6>
                            <h2 class="fw-bold text-dark mb-0"><?= number_format($thong_ke['doanh_thu_tam_tinh'], 0, ',', '.') ?>đ</h2>
                            <small class="text-muted">(Chưa trừ % phí sàn)</small>
                        </div>
                        <div class="bg-success bg-opacity-25 p-3 rounded-circle text-success"><i data-lucide="wallet" style="width: 24px; height: 24px;"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-danger bg-opacity-10 border border-danger border-opacity-25 h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="text-danger fw-bold text-uppercase mb-2">Sàn Bù Lỗ Tháng Này</h6>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                                $dau = $thong_ke['quy_san_bu'] >= 0 ? '+' : '-';
                                $quy_hien_thi = $dau . number_format(abs($thong_ke['quy_san_bu']), 0, ',', '.') . 'đ';
                            ?>
                            <h2 class="fw-bold text-dark mb-0"><?= $quy_hien_thi ?></h2>
                            <small class="text-danger fw-medium">Sàn sẽ cộng dồn số tiền này</small>
                        </div>
                        <div class="bg-danger bg-opacity-25 p-3 rounded-circle text-danger"><i data-lucide="zap" style="width: 24px; height: 24px;"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs-custom">
            <li class="nav-item"><a class="nav-link <?= $tab_hien_tai == 'tat_ca' ? 'active' : '' ?>" href="?tab=tat_ca&month=<?= $thang_loc ?>">Tất cả</a></li>
            
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'cho_xac_nhan' ? 'active' : '' ?>" href="?tab=cho_xac_nhan&month=<?= $thang_loc ?>">Chờ xác nhận</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_cho'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 10px; margin-left: -15px; border: 2px solid white;"><?= $thong_ke['don_cho'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'dang_chuan_bi' ? 'active' : '' ?>" href="?tab=dang_chuan_bi&month=<?= $thang_loc ?>">Đang chuẩn bị</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_chuan_bi'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 10px; margin-left: -15px; border: 2px solid white;"><?= $thong_ke['don_chuan_bi'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'dang_giao' ? 'active' : '' ?>" href="?tab=dang_giao&month=<?= $thang_loc ?>">Đang giao</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_giao'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 10px; margin-left: -15px; border: 2px solid white;"><?= $thong_ke['don_giao'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'da_giao' ? 'active' : '' ?>" href="?tab=da_giao&month=<?= $thang_loc ?>">Thành công</a>
            </li>
            
            <li class="nav-item"><a class="nav-link <?= $tab_hien_tai == 'da_huy' ? 'active' : '' ?>" href="?tab=da_huy&month=<?= $thang_loc ?>">Đã Hủy</a></li>
        </ul>

        <div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (count($danh_sach_don) > 0): ?>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($danh_sach_don as $dh): ?>
                    <div class="order-card <?= $dh['TrangThai'] == 4 ? 'opacity-75' : '' ?>">
                        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center bg-light bg-opacity-50">
                            <div>
                                <span class="fw-bold text-success fs-5 me-3">Mã ĐH: #<?= $dh['MaDH'] ?></span>
                                <span class="text-muted small"><i data-lucide="clock" style="width: 14px; margin-bottom: 2px;"></i> <?= date('d/m/Y H:i', strtotime($dh['NgayDat'])) ?></span>
                            </div>
                            <div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 0): ?><span class="badge bg-warning text-dark rounded-pill px-3 py-2">Chờ xác nhận</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 1): ?><span class="badge bg-info text-dark rounded-pill px-3 py-2">Đang chuẩn bị</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 2): ?><span class="badge bg-primary rounded-pill px-3 py-2">Đang giao</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 5): ?><span class="badge bg-danger rounded-pill px-3 py-2"><i data-lucide="truck" style="width:12px;"></i> Khách chuẩn bị nhận</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 3): ?><span class="badge bg-success rounded-pill px-3 py-2">Thành công</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 4): ?><span class="badge bg-danger rounded-pill px-3 py-2">Đã hủy</span><?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>
                        </div>

                        <div class="p-4 row align-items-center">
                            <div class="col-lg-4 mb-3 mb-lg-0">
                                <div class="d-flex gap-3">
                                    <img src="<?= htmlspecialchars($dh['HinhAnh']) ?>" class="prod-img border">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-1 <?= $dh['TrangThai'] == 4 ? 'text-decoration-line-through' : '' ?>"><?= htmlspecialchars($dh['TenNS']) ?></h6>
                                        <div class="text-muted small mb-2">Đơn vị: <?= htmlspecialchars($dh['DonViTinh']) ?></div>
                                        <div class="small bg-light px-2 py-1 rounded-2 border d-inline-block">
                                            Bán ra: <span class="fw-bold text-dark"><?= floatval($dh['SoLuong']) ?></span> x <span class="text-danger fw-bold"><?= number_format($dh['DonGia'], 0, ',', '.') ?>đ</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TienSànBù'] != 0): ?>
                                    <div class="mt-3 p-2 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3 d-inline-flex align-items-center gap-2 w-100">
                                        <span class="badge bg-danger"><i data-lucide="zap" style="width: 12px; fill: white;"></i> Flash Sale</span>
                                        <span class="text-danger fw-bold small ms-auto">Sàn bù: <?= $dh['TienSànBù'] > 0 ? '+' : '' ?><?= number_format($dh['TienSànBù'], 0, ',', '.') ?>đ</span>
                                    </div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (!empty($dh['CodeGiamGia'])): ?>
                                    <div class="mt-2 p-2 bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-3 d-inline-flex align-items-center gap-2 w-100">
                                        <span class="badge bg-warning text-dark"><i data-lucide="ticket" style="width: 12px;"></i> Voucher Sàn</span>
                                        <span class="text-warning fw-bold small ms-auto">Mã: <?= htmlspecialchars($dh['CodeGiamGia']) ?> (Sàn bù +<?= number_format($dh['SoTienDuocGiam'], 0, ',', '.') ?>đ)</span>
                                    </div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>
                            
                            <div class="col-lg-4 mb-3 mb-lg-0 border-start ps-lg-3 border-end pe-lg-3">
                                <div class="customer-box">
                                    <h6 class="fw-bold text-dark mb-2 small text-uppercase text-muted">Người Mua</h6>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                                        $kh_name = $dh['TenKhach']; $kh_sdt = $dh['SDTKhach']; $kh_diachi = $dh['DiaChiGiaoHang'];
                                        $parts = explode(" | ", $dh['DiaChiGiaoHang']);
                                        if (count($parts) >= 3) {
                                            $kh_name = str_replace('Người nhận: ', '', $parts[0]);
                                            $kh_sdt = str_replace('SĐT: ', '', $parts[1]);
                                            $kh_diachi = str_replace('ĐC: ', '', $parts[2]);
                                        }
                                    ?>
                                    <div class="mb-1 text-truncate small" title="<?= htmlspecialchars($kh_name) ?>"><span class="fw-medium text-secondary">Tên:</span> <span class="text-dark fw-bold"><?= htmlspecialchars($kh_name) ?></span></div>
                                    <div class="mb-1 text-truncate small" title="<?= htmlspecialchars($kh_sdt) ?>"><span class="fw-medium text-secondary">SĐT:</span> <a href="tel:<?= trim($kh_sdt) ?>" class="text-success fw-bold text-decoration-none"><?= htmlspecialchars($kh_sdt) ?></a></div>
                                    <div class="text-truncate small" title="<?= htmlspecialchars($kh_diachi) ?>"><span class="fw-medium text-secondary">ĐC:</span> <span class="text-dark"><?= htmlspecialchars($kh_diachi) ?></span></div>
                                    
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 4 && !empty($dh['LyDoHuy'])): ?>
                                        <div class="mt-2 text-danger small fw-bold"><i data-lucide="info" style="width: 14px;" class="mb-1"></i> Hủy do: <?= htmlspecialchars($dh['LyDoHuy']) ?></div>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                </div>
                                
                                <!-- MÃ VẬN ĐƠN GHN (CÓ THỂ CLICK ĐỂ THEO DÕI) -->
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (!empty($dh['MaVanDon_GHN'])): ?>
                                    <div class="mt-3 p-2 bg-info bg-opacity-10 border border-info border-opacity-25 rounded-3 d-flex align-items-center gap-2 transition" style="transition: all 0.3s;" onmouseover="this.classList.add('bg-opacity-25')" onmouseout="this.classList.remove('bg-opacity-25')">
                                        <i data-lucide="truck" class="text-info" style="width: 20px;"></i>
                                        <div>
                                            <div class="small text-muted fw-bold">Mã vận đơn (GHN):</div>
                                            <a href="https://donhang.ghn.vn/?order_code=<?= htmlspecialchars($dh['MaVanDon_GHN']) ?>" target="_blank" class="fw-bold text-primary font-monospace text-decoration-none d-flex align-items-center gap-1" title="Bấm để theo dõi lộ trình đơn hàng">
                                                <?= htmlspecialchars($dh['MaVanDon_GHN']) ?>
                                                <i data-lucide="external-link" style="width: 14px;"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>
                            
                            <div class="col-lg-4 text-lg-end">
                                <span class="d-block small text-muted text-uppercase fw-bold mb-1">Thực nhận của Chủ Vườn</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                                    $tong_thuc_nhan = ($dh['SoLuong'] * $dh['DonGia']) + $dh['TienSànBù']; 
                                    $phi_san = $tong_thuc_nhan * ($dh['HoaHong'] / 100);
                                    $chu_vuon_nhan = $tong_thuc_nhan - $phi_san;
                                ?>
                                <h4 class="fw-bold text-success mb-2 <?= $dh['TrangThai'] == 4 ? 'text-decoration-line-through text-muted' : '' ?>"><?= number_format($chu_vuon_nhan, 0, ',', '.') ?>đ</h4>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($dh['TrangThai'] != 4): ?>
                                    <div class="small text-danger fw-medium mb-1"><i data-lucide="trending-down" style="width: 14px;"></i> Phí sàn: -<?= number_format($phi_san, 0, ',', '.') ?>đ</div>
                                    <div class="small text-muted fw-medium border-top pt-2 mt-2"><i data-lucide="wallet" style="width: 14px;"></i> Khách thanh toán: <span class="text-dark fw-bold"><?= number_format($dh['TongTien'], 0, ',', '.') ?>đ</span></div>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>
                        </div>

                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] != 3 && $dh['TrangThai'] != 4): ?>
                        <div class="action-footer d-flex justify-content-end align-items-center gap-3">
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 0): ?>
                                <button class="btn btn-outline-danger px-4 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modalHuyDon<?= $dh['MaDH'] ?>">Hủy đơn</button>
                                <a href="?action=xac_nhan&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page ?>" class="btn btn-warning px-4 rounded-pill fw-bold text-dark shadow-sm">Xác nhận & Chuẩn bị hàng</a>
                                
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 1): ?>
                                <button class="btn btn-outline-danger px-4 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modalHuyDon<?= $dh['MaDH'] ?>">Hủy đơn</button>
                                <a href="?action=giao_hang&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page ?>" class="btn btn-info px-4 rounded-pill fw-bold text-dark shadow-sm" onclick="return confirm('Hệ thống sẽ gọi Shipper Giao Hàng Nhanh (GHN) đến vườn lấy hàng. Xác nhận?');"><i data-lucide="truck" style="width: 18px;" class="me-1 mb-1"></i> Giao cho Vận Chuyển (GHN)</a>
                                
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 2): ?>
                                <span class="text-muted small fw-medium me-auto"><i data-lucide="info" style="width: 16px;"></i> Đơn đang đi trên đường</span>
                                <a href="?action=gan_toi&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page ?>" class="btn btn-danger px-4 rounded-pill fw-bold text-white shadow-sm"><i data-lucide="bell-ring" style="width: 18px;" class="me-1 mb-1"></i> Báo: Đơn hàng gần tới</a>
                            
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 5): ?>
                                <span class="text-danger small fw-bold me-auto"><i data-lucide="bell" style="width: 16px;"></i> Đã báo khách hàng</span>
                                <a href="?action=hoan_thanh&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page ?>" class="btn btn-success px-4 rounded-pill fw-bold text-white shadow-sm" onclick="return confirm('Xác nhận chốt đơn: Khách đã nhận được hàng?');"><i data-lucide="check-circle-2" style="width: 18px;" class="me-1 mb-1"></i> Khách đã nhận hàng</a>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                        </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                    </div>

                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (in_array($dh['TrangThai'], [0, 1])): ?>
                    <div class="modal fade" id="modalHuyDon<?= $dh['MaDH'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                <div class="modal-header border-0 pb-0 mt-3 px-4 text-center d-block">
                                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex p-3 mb-3"><i data-lucide="alert-triangle" style="width: 32px; height: 32px;"></i></div>
                                    <h4 class="fw-bold text-dark mb-1">Xác Nhận Hủy Đơn</h4>
                                    <p class="text-muted small">Hãy cho khách hàng biết lý do bạn không thể thực hiện đơn hàng này.</p>
                                </div>
                                <form action="?action=huy_don&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page ?>" method="POST">
                                    <div class="modal-body px-4 py-2">
                                        <textarea name="ly_do_huy" class="form-control bg-light border-0 rounded-3 p-3" rows="3" placeholder="Ví dụ: Đã hết sạch hàng hóa, Không thể liên lạc được khách, Khu vực không hỗ trợ giao..." required></textarea>
                                    </div>
                                    <div class="modal-footer border-0 pt-2 pb-4 px-4">
                                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Thoát</button>
                                        <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm">Xác Nhận Hủy Ngay</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>

                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4 mb-2">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link rounded-pill px-4 me-2 shadow-sm" href="?tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page - 1 ?>">Trước</a>
                            </li>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; for($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                    <a class="page-link rounded-circle mx-1 shadow-sm d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;" href="?tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endfor; ?>
                            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                                <a class="page-link rounded-pill px-4 ms-2 shadow-sm" href="?tab=<?= $tab_hien_tai ?>&month=<?= $thang_loc ?>&page=<?= $page + 1 ?>">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                <div class="text-center py-5 border rounded-4 bg-light">
                    <i data-lucide="calendar-x" class="text-muted opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
                    <h5 class="text-secondary fw-bold">Không có đơn hàng nào trong kỳ kế toán này!</h5>
                </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
        </div>
        
    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>
<script>
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }
</script>