<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 3) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$khach_hang_id = $_SESSION['user_id'];
$thong_bao = "";

$tab_hien_tai = isset($_GET['tab']) ? $_GET['tab'] : 'tat_ca';

// --- XỬ LÝ KHÁCH HÀNG XÁC NHẬN ĐÃ NHẬN HÀNG (CỘNG TIỀN VÀO VÍ CHỦ VƯỜN) ---
if (isset($_GET['action']) && $_GET['action'] == 'khach_xac_nhan_nhan_hang' && isset($_GET['ma_dh'])) {
    $ma_dh = $_GET['ma_dh'];
    try {
        $db->beginTransaction();

        $stmt_check = $db->prepare("SELECT TrangThai FROM donhang WHERE MaDH = ? AND MaNguoiMua = ?");
        $stmt_check->execute([$ma_dh, $khach_hang_id]);
        $trang_thai_hien_tai = $stmt_check->fetchColumn();

        if ($trang_thai_hien_tai !== false && $trang_thai_hien_tai != 3) {
            
            $db->prepare("UPDATE donhang SET TrangThai = 3 WHERE MaDH = ?")->execute([$ma_dh]);
            
            $stmt_tinh_tien = $db->prepare("
                SELECT ctdh.SoLuong, ctdh.DonGia, ctdh.TienSànBù, ns.MaNongDan, IFNULL(dm.HoaHong, 3) as HoaHong 
                FROM chitietdonhang ctdh 
                JOIN nongsan ns ON ctdh.MaNS = ns.MaNS 
                LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM
                WHERE ctdh.MaDH = ?
            ");
            $stmt_tinh_tien->execute([$ma_dh]);
            $chi_tiet_don = $stmt_tinh_tien->fetchAll(PDO::FETCH_ASSOC);

            foreach ($chi_tiet_don as $ct) {
                $tong_tien_mon_nay = ($ct['SoLuong'] * $ct['DonGia']) + $ct['TienSànBù'];
                $phi_san = $tong_tien_mon_nay * ($ct['HoaHong'] / 100);
                $chu_vuon_nhan = $tong_tien_mon_nay - $phi_san;

                $db->prepare("UPDATE nguoidung SET SoDuVi = SoDuVi + ? WHERE MaND = ?")->execute([$chu_vuon_nhan, $ct['MaNongDan']]);
            }

            $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Tuyệt vời! Bạn đã xác nhận nhận hàng cho đơn #{$ma_dh}.</div>";
        }

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        $thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>";
    }
}

// --- XỬ LÝ LƯU ĐÁNH GIÁ VÀO DATABASE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'danh_gia') {
    $ma_dh = $_POST['ma_dh'];
    $ma_ns = $_POST['ma_ns'];
    $so_sao = $_POST['so_sao'];
    $noi_dung = trim($_POST['noi_dung']);
    
    try {
        $stmt_dg = $db->prepare("INSERT INTO danhgia (MaDH, MaNS, MaNguoiMua, SoSao, NoiDung) VALUES (?, ?, ?, ?, ?)");
        $stmt_dg->execute([$ma_dh, $ma_ns, $khach_hang_id, $so_sao, $noi_dung]);
        $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Cảm ơn bạn đã đánh giá sản phẩm!</div>";
    } catch (PDOException $e) {
        $thong_bao = "<div class='alert alert-danger'>Lỗi: " . $e->getMessage() . "</div>";
    }
}

// --- THỐNG KÊ SỐ LƯỢNG ĐƠN HÀNG ĐỂ HIỆN SỐ ĐỎ TRÊN TAB ---
$thong_ke = ['don_cho' => 0, 'don_chuan_bi' => 0, 'don_giao' => 0];
try {
    $query_tk = "SELECT TrangThai, COUNT(MaDH) as SoLuong FROM donhang WHERE MaNguoiMua = ? AND TrangThai IN (0, 1, 2, 5) GROUP BY TrangThai";
    $stmt_tk = $db->prepare($query_tk);
    $stmt_tk->execute([$khach_hang_id]);
    while($row = $stmt_tk->fetch(PDO::FETCH_ASSOC)) {
        if($row['TrangThai'] == 0) $thong_ke['don_cho'] += $row['SoLuong'];
        elseif($row['TrangThai'] == 1) $thong_ke['don_chuan_bi'] += $row['SoLuong'];
        elseif($row['TrangThai'] == 2 || $row['TrangThai'] == 5) $thong_ke['don_giao'] += $row['SoLuong'];
    }
} catch (PDOException $e) {}

// --- LOGIC LỌC TRẠNG THÁI VÀ PHÂN TRANG (PAGINATION) ---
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

$query_count = "SELECT COUNT(*) 
                FROM donhang dh
                JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                WHERE dh.MaNguoiMua = :kh_id $trang_thai_loc";
$stmt_count = $db->prepare($query_count);
$stmt_count->bindValue(':kh_id', $khach_hang_id, PDO::PARAM_INT);
$stmt_count->execute();
$total_records = $stmt_count->fetchColumn();
$total_pages = ceil($total_records / $limit);

// NÂNG CẤP: Lấy thêm cột MaVanDon_GHN để hiển thị cho Khách hàng
$query = "SELECT dh.*, ns.MaNS, ns.TenNS, ns.HinhAnh, ns.GiaBan as GiaGocNongSan,
                 nd_ban.HoTen as TenChuVuon, ctdh.SoLuong, ctdh.TienSànBù, dg.MaDG as DaDanhGia
          FROM donhang dh
          JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
          JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
          JOIN nguoidung nd_ban ON ns.MaNongDan = nd_ban.MaND
          LEFT JOIN danhgia dg ON dh.MaDH = dg.MaDH 
          WHERE dh.MaNguoiMua = :kh_id $trang_thai_loc
          ORDER BY dh.MaDH DESC
          LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
$stmt->bindValue(':kh_id', $khach_hang_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$danh_sach_hien_thi = $stmt->fetchAll(PDO::FETCH_ASSOC);

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .order-card { background: #ffffff; border-radius: 1.5rem; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border: none; }
    .product-img { width: 80px; height: 80px; object-fit: cover; border-radius: 1rem; }
    .bg-history { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(20px); border-radius: 2rem; padding: 2.5rem; border: 1px solid rgba(255, 255, 255, 0.15); }
    
    .modal-content-glass { background: #ffffff; border-radius: 1.5rem; }
    .glass-input { background: #f8fafc; border: 1px solid #e2e8f0; }

    .nav-tabs-custom { border-bottom: 1px solid rgba(255, 255, 255, 0.15); margin-bottom: 2rem; display: flex; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 10px;}
    .nav-tabs-custom .nav-item { margin-bottom: -1px; }
    .nav-tabs-custom .nav-link { color: rgba(255, 255, 255, 0.6); border: none; padding: 1rem 1.5rem; font-weight: 600; white-space: nowrap; background: transparent; border-bottom: 3px solid transparent; transition: all 0.3s ease; }
    .nav-tabs-custom .nav-link:hover { color: #ffffff; }
    .nav-tabs-custom .nav-link.active { color: #10b981; border-bottom: 3px solid #10b981; }
    
    .voucher-box { background: #fffbeb; border: 1px dashed #fcd34d; border-radius: 0.75rem; padding: 0.6rem 1rem; margin-bottom: 1rem; }
    .flashsale-box { background: #fef2f2; border: 1px dashed #fca5a5; border-radius: 0.75rem; padding: 0.6rem 1rem; margin-bottom: 1rem; }
    
    /* Giao diện nút Tracking GHN */
    .tracking-box { background: #fff1f2; border: 1px solid #fda4af; border-radius: 0.75rem; padding: 0.75rem 1rem; margin-bottom: 1rem; transition: all 0.3s ease; text-decoration: none !important; display: flex; justify-content: space-between; align-items: center;}
    .tracking-box:hover { background: #ffe4e6; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(225, 29, 72, 0.15); }

    /* TIẾN ĐỘ ĐƠN HÀNG */
    .stepper-wrapper { font-family: Arial, Helvetica, sans-serif; display: flex; justify-content: space-between; margin-bottom: 20px; position: relative;}
    .stepper-item { position: relative; display: flex; flex-direction: column; align-items: center; flex: 1; transition: all 0.3s; }
    .stepper-item::before { position: absolute; content: ""; border-bottom: 2px solid #ccc; width: 100%; top: 12px; left: -50%; z-index: 2; transition: border-color 0.4s ease; }
    .stepper-item::after { position: absolute; content: ""; border-bottom: 2px solid #ccc; width: 100%; top: 12px; left: 50%; z-index: 2; transition: border-color 0.4s ease; }
    .stepper-item .step-counter { position: relative; z-index: 5; display: flex; justify-content: center; align-items: center; width: 24px; height: 24px; border-radius: 50%; background: #ccc; margin-bottom: 6px; transition: all 0.4s ease; }
    
    .stepper-item.completed .step-counter { background-color: #10b981; color: white; box-shadow: 0 0 10px rgba(16, 185, 129, 0.4); }
    .stepper-item.completed::after { border-color: #10b981; }
    .stepper-item.completed::before { border-color: #10b981; }
    
    .stepper-item.active .step-counter { background-color: #f59e0b; color: white; box-shadow: 0 0 10px rgba(245, 158, 11, 0.6); }
    .stepper-item.active::before { border-color: #10b981; }

    .stepper-item.near .step-counter { background-color: #e11d48; color: white; box-shadow: 0 0 15px rgba(225, 29, 72, 0.6); animation: pulseDanger 1.5s infinite; }
    .stepper-item.near .step-name { color: #e11d48 !important; font-weight: 800; }
    .stepper-item.near::before { border-color: #10b981; }

    @keyframes pulseDanger { 0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(225, 29, 72, 0); } 100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); } }

    .stepper-item:first-child::before { content: none; }
    .stepper-item:last-child::after { content: none; }
    
    .step-name { color: #ccc; font-size: 0.75rem; font-weight: 600; text-align: center; }
    .stepper-item.completed .step-name { color: #10b981; }
    .stepper-item.active .step-name { color: #f59e0b; }

    /* CSS PHÂN TRANG */
    .pagination .page-link { color: #10b981; border: none; font-weight: 600; background-color: rgba(255,255,255,0.9); }
    .pagination .page-item.active .page-link { background-color: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
    .pagination .page-link:hover { background-color: #059669; color: white; }
    .pagination .page-item.disabled .page-link { color: #94a3b8; background: rgba(255,255,255,0.5); }
</style>

<div class="container my-5 animate-fade-up">
    <div class="bg-history shadow-lg">
        
        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-light border-opacity-25 pb-3">
            <h2 class="fw-bold text-white mb-0 d-flex align-items-center gap-3">
                <i data-lucide="clipboard-list" style="width: 32px; height: 32px;"></i> Lịch Sử Đơn Hàng
            </h2>
            <a href="index.php" class="btn btn-outline-light rounded-pill px-4">Tiếp tục mua sắm</a>
        </div>

        <?= $thong_bao ?>

        <!-- TABS LỌC TRẠNG THÁI -->
        <ul class="nav nav-tabs-custom">
            <li class="nav-item"><a class="nav-link <?= $tab_hien_tai == 'tat_ca' ? 'active' : '' ?>" href="?tab=tat_ca">Tất cả</a></li>
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'cho_xac_nhan' ? 'active' : '' ?>" href="?tab=cho_xac_nhan">Chờ xác nhận</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_cho'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 15px; margin-left: -20px; border: 2px solid #0f2319;"><?= $thong_ke['don_cho'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'dang_chuan_bi' ? 'active' : '' ?>" href="?tab=dang_chuan_bi">Đang chuẩn bị</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_chuan_bi'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 15px; margin-left: -20px; border: 2px solid #0f2319;"><?= $thong_ke['don_chuan_bi'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            <li class="nav-item position-relative">
                <a class="nav-link <?= $tab_hien_tai == 'dang_giao' ? 'active' : '' ?>" href="?tab=dang_giao">Đang giao</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($thong_ke['don_giao'] > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="margin-top: 15px; margin-left: -20px; border: 2px solid #0f2319;"><?= $thong_ke['don_giao'] ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </li>
            <li class="nav-item"><a class="nav-link <?= $tab_hien_tai == 'da_giao' ? 'active' : '' ?>" href="?tab=da_giao">Đã giao</a></li>
            <li class="nav-item"><a class="nav-link <?= $tab_hien_tai == 'da_huy' ? 'active' : '' ?>" href="?tab=da_huy">Đã hủy</a></li>
        </ul>

        <div class="row">
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (count($danh_sach_hien_thi) > 0): ?>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($danh_sach_hien_thi as $dh): ?>
                <div class="col-md-6">
                    <div class="order-card d-flex flex-column h-100 <?= $dh['TrangThai'] == 4 ? 'bg-light' : '' ?>" style="<?= $dh['TrangThai'] == 5 ? 'border: 2px solid #e11d48; box-shadow: 0 0 15px rgba(225, 29, 72, 0.2);' : '' ?>">
                        <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                            <span class="fw-bold text-success">#<?= $dh['MaDH'] ?> <span class="text-muted small ms-2 fw-normal"><i data-lucide="calendar" style="width:12px;"></i> <?= date('d/m/Y H:i', strtotime($dh['NgayDat'])) ?></span></span>
                            
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 0): ?><span class="badge bg-warning text-dark rounded-pill px-3 py-1">Chờ xác nhận</span>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 1): ?><span class="badge bg-info text-dark rounded-pill px-3 py-1">Đang chuẩn bị</span>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 2): ?><span class="badge bg-primary rounded-pill px-3 py-1">Đang giao</span>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 5): ?><span class="badge bg-danger rounded-pill px-3 py-1"><i data-lucide="truck" style="width:12px;"></i> Gần tới bạn</span>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($dh['TrangThai'] == 3): ?><span class="badge bg-success rounded-pill px-3 py-1">Hoàn thành</span>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?><span class="badge bg-danger rounded-pill px-3 py-1">Đã hủy</span><?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                        </div>
                        
                        <!-- THANH TIẾN ĐỘ ĐƠN HÀNG -->
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] != 4): ?>
                        <div class="stepper-wrapper px-2">
                            <div class="stepper-item <?= $dh['TrangThai'] >= 0 ? ($dh['TrangThai'] == 0 ? 'active' : 'completed') : '' ?>">
                                <div class="step-counter"><i data-lucide="clock" style="width: 12px; color: white;"></i></div>
                                <div class="step-name">Chờ xác nhận</div>
                            </div>
                            <div class="stepper-item <?= $dh['TrangThai'] >= 1 ? ($dh['TrangThai'] == 1 ? 'active' : 'completed') : '' ?>">
                                <div class="step-counter"><i data-lucide="package" style="width: 12px; color: white;"></i></div>
                                <div class="step-name">Chuẩn bị hàng</div>
                            </div>
                            <div class="stepper-item <?= $dh['TrangThai'] >= 2 ? ($dh['TrangThai'] == 2 ? 'active' : ($dh['TrangThai'] == 5 ? 'near' : 'completed')) : '' ?>">
                                <div class="step-counter"><i data-lucide="truck" style="width: 12px; color: white;"></i></div>
                                <div class="step-name"><?= $dh['TrangThai'] == 5 ? 'Gần tới bạn!' : 'Đang giao' ?></div>
                            </div>
                            <div class="stepper-item <?= $dh['TrangThai'] == 3 ? 'completed' : '' ?>">
                                <div class="step-counter"><i data-lucide="check" style="width: 12px; color: white;"></i></div>
                                <div class="step-name">Đã nhận</div>
                            </div>
                        </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                        <!-- NÂNG CẤP: KHUNG TRA CỨU MÃ VẬN ĐƠN GHN DÀNH CHO KHÁCH HÀNG -->
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (!empty($dh['MaVanDon_GHN'])): ?>
                            <a href="https://donhang.ghn.vn/?order_code=<?= $dh['MaVanDon_GHN'] ?>" target="_blank" class="tracking-box">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-danger rounded-circle p-2 d-flex align-items-center justify-content-center text-white"><i data-lucide="map" style="width: 16px; height: 16px;"></i></div>
                                    <div>
                                        <div class="small text-danger fw-bold lh-1 mb-1">Tra cứu hành trình đơn hàng</div>
                                        <div class="small text-muted fw-medium lh-1">Mã GHN: <span class="text-dark font-monospace fw-bold"><?= $dh['MaVanDon_GHN'] ?></span></div>
                                    </div>
                                </div>
                                <div class="btn btn-sm btn-outline-danger rounded-pill fw-bold" style="font-size: 0.75rem;">Theo dõi ngay <i data-lucide="arrow-right" style="width: 12px;" class="ms-1"></i></div>
                            </a>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                        <div class="d-flex gap-3 mb-3">
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($dh['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($dh['HinhAnh']) ?>" class="product-img border <?= $dh['TrangThai'] == 4 ? 'opacity-50' : '' ?>">
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                <div class="product-img bg-light border d-flex align-items-center justify-content-center <?= $dh['TrangThai'] == 4 ? 'opacity-50' : '' ?>"><i data-lucide="image" class="text-muted opacity-50"></i></div>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <h5 class="fw-bold <?= $dh['TrangThai'] == 4 ? 'text-muted text-decoration-line-through' : 'text-dark' ?> mb-1"><?= htmlspecialchars($dh['TenNS']) ?></h5>
                                    <span class="text-muted">x<?= floatval($dh['SoLuong']) ?></span>
                                </div>
                                <div class="small text-muted mb-1">Vườn: <span class="text-dark fw-medium"><?= htmlspecialchars($dh['TenChuVuon']) ?></span></div>
                                <div class="small text-muted">TT: <?= htmlspecialchars($dh['PhuongThucThanhToan']) ?></div>
                            </div>
                        </div>

                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (!empty($dh['CodeGiamGia'])): ?>
                            <div class="voucher-box d-flex justify-content-between align-items-center <?= $dh['TrangThai'] == 4 ? 'opacity-50' : '' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i data-lucide="ticket" style="width: 18px;" class="text-warning mb-1"></i>
                                    <span class="small text-warning fw-bold">Mã đã dùng:</span>
                                    <span class="badge bg-warning text-dark border border-warning border-opacity-50 rounded-2"><?= htmlspecialchars($dh['CodeGiamGia']) ?></span>
                                </div>
                                <span class="small text-danger fw-bold">-<?= number_format($dh['SoTienDuocGiam'], 0, ',', '.') ?>đ</span>
                            </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (isset($dh['TienSànBù']) && $dh['TienSànBù'] > 0): ?>
                            <div class="flashsale-box d-flex justify-content-between align-items-center <?= $dh['TrangThai'] == 4 ? 'opacity-50' : '' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i data-lucide="zap" style="width: 18px;" class="text-danger mb-1"></i>
                                    <span class="small text-danger fw-bold">Flash Sale (Trợ giá):</span>
                                </div>
                                <span class="small text-danger fw-bold">-<?= number_format($dh['TienSànBù'], 0, ',', '.') ?>đ</span>
                            </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 4 && !empty($dh['LyDoHuy'])): ?>
                            <div class="alert alert-danger py-2 px-3 small border-0 mb-3" style="background-color: #fef2f2;">
                                <i data-lucide="info" style="width: 14px;" class="mb-1 me-1 text-danger"></i> 
                                <span class="text-danger fw-bold">Lý do:</span> <span class="text-dark"><?= htmlspecialchars($dh['LyDoHuy']) ?></span>
                            </div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                        <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
                            <div>
                                <h4 class="fw-bold <?= $dh['TrangThai'] == 4 ? 'text-muted' : 'text-danger' ?> mb-0 d-inline-block"><?= number_format($dh['TongTien'], 0, ',', '.') ?>đ</h4>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                                    $tong_gia_goc = $dh['TongTien'] + $dh['SoTienDuocGiam'] + (isset($dh['TienSànBù']) ? $dh['TienSànBù'] : 0);
                                    if (($dh['SoTienDuocGiam'] > 0 || (isset($dh['TienSànBù']) && $dh['TienSànBù'] > 0)) && $dh['TrangThai'] != 4): 
                                ?>
                                    <span class="small text-muted text-decoration-line-through ms-2">Gốc: <?= number_format($tong_gia_goc, 0, ',', '.') ?>đ</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </div>
                            
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 5 || $dh['TrangThai'] == 2): ?>
                                <a href="?action=khach_xac_nhan_nhan_hang&ma_dh=<?= $dh['MaDH'] ?>&tab=<?= $tab_hien_tai ?>&page=<?= $page ?>" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm <?= $dh['TrangThai'] == 5 ? 'animation-pulse' : '' ?>" onclick="return confirm('Bạn xác nhận đã nhận được hàng nguyên vẹn chứ?');">
                                    <i data-lucide="check-circle" style="width: 16px;" class="d-inline mb-1 me-1"></i> Đã nhận được hàng
                                </a>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 3): ?>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['DaDanhGia']): ?>
                                    <span class="badge bg-light text-success border border-success px-3 py-2 rounded-pill"><i data-lucide="check-circle-2" style="width: 14px;" class="d-inline mb-1"></i> Đã đánh giá</span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                    <button class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDanhGia<?= $dh['MaDH'] ?>">
                                        <i data-lucide="star" style="width: 16px;" class="d-inline mb-1 me-1"></i> Đánh giá ngay
                                    </button>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                        </div>
                    </div>
                </div>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>

                <!-- THANH ĐIỀU HƯỚNG PHÂN TRANG -->
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4 w-100">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link rounded-pill px-4 me-2 shadow-sm" href="?tab=<?= $tab_hien_tai ?>&page=<?= $page - 1 ?>">Trước</a>
                            </li>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; for($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                    <a class="page-link rounded-circle mx-1 shadow-sm d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;" href="?tab=<?= $tab_hien_tai ?>&page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endfor; ?>
                            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                                <a class="page-link rounded-pill px-4 ms-2 shadow-sm" href="?tab=<?= $tab_hien_tai ?>&page=<?= $page + 1 ?>">Sau</a>
                            </li>
                        </ul>
                    </nav>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                <div class="col-12 text-center py-5">
                    <i data-lucide="shopping-bag" class="text-white opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
                    <h5 class="text-white fw-bold">Không có đơn hàng nào trong mục này!</h5>
                </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
        </div>
    </div>
</div>

<!-- CÁC MODAL ĐÁNH GIÁ -->
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($danh_sach_hien_thi as $dh): ?>
    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($dh['TrangThai'] == 3 && !$dh['DaDanhGia']): ?>
        <div class="modal fade" id="modalDanhGia<?= $dh['MaDH'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content modal-content-glass shadow-lg border-0">
                    <div class="modal-header border-0 pb-0 pt-4 px-4 text-center d-block">
                        <h4 class="fw-bold text-dark mb-1">Đánh Giá Sản Phẩm</h4>
                        <p class="text-muted small">Chia sẻ trải nghiệm của bạn về <?= htmlspecialchars($dh['TenNS']) ?></p>
                    </div>
                    <form action="" method="POST">
                        <div class="modal-body px-4 py-3">
                            <input type="hidden" name="action" value="danh_gia">
                            <input type="hidden" name="ma_dh" value="<?= $dh['MaDH'] ?>">
                            <input type="hidden" name="ma_ns" value="<?= $dh['MaNS'] ?>">
                            <input type="hidden" name="tab" value="<?= $tab_hien_tai ?>"> 
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark">Chất lượng sản phẩm</label>
                                <select name="so_sao" class="form-select glass-input fw-bold text-warning fs-5 text-center" required>
                                    <option value="5">⭐⭐⭐⭐⭐ Tuyệt vời</option>
                                    <option value="4">⭐⭐⭐⭐ Rất tốt</option>
                                    <option value="3">⭐⭐⭐ Bình thường</option>
                                    <option value="2">⭐⭐ Tệ</option>
                                    <option value="1">⭐ Rất tệ</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-bold text-dark">Nhận xét chi tiết</label>
                                <textarea name="noi_dung" class="form-control glass-input" rows="4" placeholder="Sản phẩm có tươi không? Đóng gói thế nào? Giao hàng nhanh không?..." required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pb-4 px-4 pt-0">
                            <button type="button" class="btn btn-light rounded-pill px-4 fw-medium" data-bs-dismiss="modal">Hủy</button>
                            <button type="submit" class="btn btn-warning rounded-pill px-5 fw-bold shadow-sm">Gửi Đánh Giá</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>

<script>lucide.createIcons();</script>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>