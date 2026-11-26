<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Bảo mật: Chỉ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$thong_bao = "";

// ========================================================
// TÍNH TOÁN SỐ LƯỢNG THÔNG BÁO MÀU ĐỎ (CHỜ XỬ LÝ)
// ========================================================
$count_rut_tien = 0;
$count_duyet_bai = 0;
$count_ho_tro = 0;

try {
    // 1. Đếm Nông sản chờ duyệt (Trạng thái = 0)
    $stmt_ns = $db->query("SELECT COUNT(*) FROM NongSan WHERE TrangThaiDuyet = 0");
    if($stmt_ns) $count_duyet_bai = $stmt_ns->fetchColumn();
} catch(Exception $e) {}

try {
    // 2. Đếm Liên hệ / Hỗ trợ chờ xử lý (Trạng thái = 0)
    $stmt_lh = $db->query("SELECT COUNT(*) FROM LienHe WHERE TrangThai = 0");
    if($stmt_lh) $count_ho_tro = $stmt_lh->fetchColumn();
} catch(Exception $e) {}

try {
    // 3. Đếm Yêu cầu Rút tiền chờ xử lý 
    // ĐÃ SỬA: Tên bảng đúng là YeuCauRutTien
    $stmt_rt = $db->query("SELECT COUNT(*) FROM YeuCauRutTien WHERE TrangThai = 0");
    if($stmt_rt) $count_rut_tien = $stmt_rt->fetchColumn();
} catch(Exception $e) {}
// ========================================================


// --- XỬ LÝ CÁC HÀNH ĐỘNG (Thêm, Sửa, Cập nhật...) TRƯỚC KHI TẢI TRANG CON ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] == 'add_category') {
        $ten_dm = trim($_POST['ten_dm']);
        $hoa_hong = isset($_POST['hoa_hong']) ? floatval($_POST['hoa_hong']) : 3.0; 
        
        if (!empty($ten_dm)) {
            $db->prepare("INSERT INTO DanhMuc (TenDM, HoaHong) VALUES (?, ?)")->execute([$ten_dm, $hoa_hong]);
            $thong_bao = "<div class='alert alert-success'><i data-lucide='check' class='d-inline me-2'></i> Thêm danh mục và phí sàn thành công!</div>";
        }
        
    } elseif ($_POST['action'] == 'edit_category') {
        $ma_dm = $_POST['ma_dm'];
        $ten_dm = trim($_POST['ten_dm']);
        $hoa_hong = isset($_POST['hoa_hong']) ? floatval($_POST['hoa_hong']) : 3.0;
        
        if (!empty($ten_dm)) {
            $db->prepare("UPDATE DanhMuc SET TenDM = ?, HoaHong = ? WHERE MaDM = ?")->execute([$ten_dm, $hoa_hong, $ma_dm]);
            $thong_bao = "<div class='alert alert-success'><i data-lucide='check' class='d-inline me-2'></i> Đã cập nhật danh mục và mức phí hoa hồng!</div>";
        }
    }
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action']; $id = $_GET['id'];
    try {
        if ($action == 'approve_product') {
            $db->prepare("UPDATE NongSan SET TrangThaiDuyet = 1 WHERE MaNS = ?")->execute([$id]);
            $thong_bao = "<div class='alert alert-success'>Đã duyệt hiển thị sản phẩm!</div>";
            // Cập nhật lại số lượng duyệt bài
            $count_duyet_bai = max(0, $count_duyet_bai - 1); 
        } elseif ($action == 'reject_product') {
            $db->prepare("UPDATE NongSan SET TrangThaiDuyet = 2 WHERE MaNS = ?")->execute([$id]);
            $thong_bao = "<div class='alert alert-warning'>Đã từ chối sản phẩm!</div>";
            $count_duyet_bai = max(0, $count_duyet_bai - 1);
        } elseif ($action == 'delete_product') {
            $db->prepare("DELETE FROM NongSan WHERE MaNS = ?")->execute([$id]);
            $thong_bao = "<div class='alert alert-success'>Đã xóa sản phẩm khỏi hệ thống!</div>";
        } elseif ($action == 'delete_category') {
            $db->prepare("DELETE FROM DanhMuc WHERE MaDM = ?")->execute([$id]);
            $thong_bao = "<div class='alert alert-success'>Đã xóa danh mục!</div>";
        } elseif ($action == 'delete_user') {
            $db->prepare("DELETE FROM NguoiDung WHERE MaND = ? AND VaiTro != 1")->execute([$id]);
            $thong_bao = "<div class='alert alert-success'>Đã xóa tài khoản!</div>";
        }
    } catch (PDOException $e) { 
        $thong_bao = "<div class='alert alert-danger'>Lỗi: Dữ liệu đang bị ràng buộc, không thể xóa!</div>"; 
    }
}

// Lấy tham số trang, mặc định là overview
$page = isset($_GET['page']) ? $_GET['page'] : 'overview';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #334155; margin: 0; }
        .sidebar { width: 260px; height: 100vh; background-color: #1e293b; color: white; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; overflow-y: auto;}
        .sidebar::-webkit-scrollbar { width: 5px; } .sidebar::-webkit-scrollbar-thumb { background: #334155; }
        .sidebar-header { padding: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 10px; font-size: 1.25rem; font-weight: 700; color: #10b981; }
        .sidebar-menu { list-style: none; padding: 1rem 0; margin: 0; flex-grow: 1; }
        .menu-title { padding: 0.5rem 1.5rem; font-size: 0.75rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; margin-top: 1rem;}
        
        /* Chỉnh lại để các Badge đỏ nhảy sang phải */
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 0.8rem 1.5rem; color: #cbd5e1; text-decoration: none; font-weight: 500; transition: all 0.3s; border-left: 4px solid transparent; }
        .sidebar-menu li a:hover { background-color: rgba(255,255,255,0.05); color: white; }
        .sidebar-menu li a.active { background-color: rgba(16, 185, 129, 0.1); color: #10b981; border-left-color: #10b981; }
        .sidebar-footer { padding: 1.5rem; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 260px; padding: 2rem 3rem; min-height: 100vh; }
        .table-container { background: white; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow-x: auto;}
        
        .submenu-list { background: rgba(0, 0, 0, 0.15); margin: 0; padding-left: 0; }
        .submenu-list a { padding: 0.6rem 1.5rem 0.6rem 3.5rem !important; font-size: 0.9rem; border-left: none !important; }
        .submenu-list a.active-sub { color: #10b981 !important; font-weight: 600; }
    </style>
</head>
<body>

    <div class="sidebar" id="adminSidebar">
        <div class="sidebar-header"><i data-lucide="shield-check"></i><span>Admin Panel</span></div>
        <ul class="sidebar-menu">
            <div class="menu-title" style="margin-top:0;">Bảng Điều Khiển</div>
            <li><a href="?page=overview" class="<?= $page == 'overview' ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard"></i> <span class="flex-grow-1">Tổng quan</span>
            </a></li>
            
            <div class="menu-title">Tài Chính</div>
            <li><a href="?page=doi_soat" class="<?= $page == 'doi_soat' ? 'active' : '' ?>">
                <i data-lucide="wallet"></i> <span class="flex-grow-1">Đối soát & Dòng tiền</span>
            </a></li>
            <li><a href="?page=rut_tien" class="<?= $page == 'rut_tien' ? 'active' : '' ?>">
                <i data-lucide="landmark"></i> 
                <span class="flex-grow-1">Yêu cầu Rút tiền</span>
                <!-- BADGE RÚT TIỀN -->
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($count_rut_tien > 0): ?>
                    <span class="badge bg-danger rounded-pill"><?= $count_rut_tien ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </a></li>
            
            <div class="menu-title">Quản Lý Sản Phẩm</div>
            <li><a href="?page=categories" class="<?= $page == 'categories' ? 'active' : '' ?>">
                <i data-lucide="layers"></i> <span class="flex-grow-1">Quản lý Danh mục</span>
            </a></li>
            <li><a href="?page=approve" class="<?= $page == 'approve' ? 'active' : '' ?>">
                <i data-lucide="clipboard-check"></i> 
                <span class="flex-grow-1">Duyệt bài đăng</span>
                <!-- BADGE DUYỆT BÀI -->
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($count_duyet_bai > 0): ?>
                    <span class="badge bg-danger rounded-pill"><?= $count_duyet_bai ?></span>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </a></li>
            <li><a href="?page=all_products" class="<?= $page == 'all_products' ? 'active' : '' ?>">
                <i data-lucide="package"></i> <span class="flex-grow-1">Tất cả Nông sản</span>
            </a></li>

            <div class="menu-title">Quản Lý Giao Dịch</div>
            <li><a href="?page=all_orders" class="<?= $page == 'all_orders' ? 'active' : '' ?>">
                <i data-lucide="shopping-cart"></i> <span class="flex-grow-1">Theo dõi Đơn hàng</span>
            </a></li>
            <li><a href="?page=vouchers" class="<?= $page == 'vouchers' ? 'active' : '' ?>">
                <i data-lucide="ticket"></i> <span class="flex-grow-1">Mã Trợ Giá / Sale</span>
            </a></li>
            <li><a href="?page=flashsale" class="<?= $page == 'flashsale' ? 'active' : '' ?>">
                <i data-lucide="zap"></i> <span class="flex-grow-1">Quản lý Flash Sale</span>
            </a></li>
            <li><a href="?page=users" class="<?= $page == 'users' ? 'active' : '' ?>">
                <i data-lucide="users"></i> <span class="flex-grow-1">Quản lý Người dùng</span>
            </a></li>
            
            <div class="menu-title">Hệ Thống</div>
            
            <li>
                <!-- Đã cập nhật class mảng in_array để giữ mở tab dropdown cho tin_hot -->
                <a href="#menuGiaoTiep" data-bs-toggle="collapse" style="justify-content: space-between; padding-right: 1.5rem;" class="prevent-jump <?= in_array($page, ['thong_bao', 'ho_tro', 'tin_hot']) ? 'active' : '' ?>" aria-expanded="<?= in_array($page, ['thong_bao', 'ho_tro', 'tin_hot']) ? 'true' : 'false' ?>">
                    <div style="display: flex; align-items: center; gap: 12px; flex-grow: 1;">
                        <i data-lucide="message-square-more"></i> 
                        <span>Giao Tiếp & Hỗ Trợ</span>
                        <!-- BADGE MENU CHA -->
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($count_ho_tro > 0): ?>
                            <span class="badge bg-danger rounded-pill ms-2" style="font-size: 0.7rem; padding: 0.25em 0.5em;"><?= $count_ho_tro ?></span>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    </div>
                    <i data-lucide="chevron-down" style="width: 16px;"></i>
                </a>
                <div class="collapse <?= in_array($page, ['thong_bao', 'ho_tro', 'tin_hot']) ? 'show' : '' ?>" id="menuGiaoTiep">
                    <ul class="list-unstyled submenu-list">
                        <li>
                            <a href="?page=thong_bao" class="<?= $page == 'thong_bao' ? 'active-sub' : '' ?>">
                                <i data-lucide="bell-ring" style="width: 16px;"></i> <span class="flex-grow-1">Phát Thông Báo</span>
                            </a>
                        </li>
                        <li>
                            <a href="?page=ho_tro" class="<?= $page == 'ho_tro' ? 'active-sub' : '' ?> d-flex pe-4">
                                <i data-lucide="inbox" style="width: 16px;"></i> 
                                <span class="flex-grow-1">Hộp Thư Hỗ Trợ</span>
                                <!-- BADGE MENU CON -->
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($count_ho_tro > 0): ?>
                                    <span class="badge bg-danger rounded-pill"><?= $count_ho_tro ?></span>
                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                            </a>
                        </li>
                        <!-- ĐÃ THÊM: TIN HOT VÀO DROPDOWN NÀY -->
                        <li>
                            <a href="?page=tin_hot" class="<?= $page == 'tin_hot' ? 'active-sub' : '' ?>">
                                <i data-lucide="megaphone" style="width: 16px;"></i> <span class="flex-grow-1">Tin Hot Trang Chủ</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <li><a href="index.php" target="_blank"><i data-lucide="external-link"></i> <span class="flex-grow-1">Xem Website</span></a></li>
        </ul>
        <div class="sidebar-footer"><a href="header.php?logout=1" class="btn btn-outline-danger w-100 rounded-2 py-2 fw-semibold">Đăng xuất</a></div>
    </div>

    <div class="main-content">
        <?= $thong_bao ?>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
        // ĐÃ THÊM tin_hot VÀO DANH SÁCH CHO PHÉP TRUY CẬP
        $allowed_pages = ['overview', 'doi_soat', 'rut_tien', 'categories', 'approve', 'all_products', 'all_orders', 'users', 'vouchers', 'flashsale', 'thong_bao', 'ho_tro', 'tin_hot'];
        
        if (in_array($page, $allowed_pages)) {
            // Tìm file admin_{$page}.php trong tất cả services
$page_file = null;
$search_dirs = [
    SERVICES_PATH . '/product-service',
    SERVICES_PATH . '/order-service',
    SERVICES_PATH . '/payment-service',
    SERVICES_PATH . '/pricing-service',
    SERVICES_PATH . '/user-service',
    SERVICES_PATH . '/admin-service',
];
foreach ($search_dirs as $dir) {
    $candidate = $dir . "/admin_{$page}.php";
    if (file_exists($candidate)) { $page_file = $candidate; break; }
}
if ($page_file) { include $page_file; } else { echo "<p>Trang không tìm thấy: admin_{$page}.php</p>"; } 
        } else {
            echo "<div class='alert alert-danger rounded-4 border-0 shadow-sm'>Trang quản trị này không tồn tại hoặc đã được di dời!</div>";
        }
        ?>
    </div>

    <script>
        lucide.createIcons();

        document.addEventListener("DOMContentLoaded", function() {
            const sidebar = document.getElementById('adminSidebar');
            
            const scrollPos = localStorage.getItem('sidebarScrollPos');
            if (scrollPos) {
                sidebar.scrollTop = scrollPos; 
            }

            sidebar.addEventListener('scroll', function() {
                localStorage.setItem('sidebarScrollPos', sidebar.scrollTop);
            });
            
            const preventJumpLinks = document.querySelectorAll('.prevent-jump');
            preventJumpLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if(this.getAttribute('href').startsWith('#')) {
                        e.preventDefault(); 
                    }
                });
            });
        });
    </script>
</body>
</html>