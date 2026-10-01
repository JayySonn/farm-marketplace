<?php
session_start();
require_once 'Database.php';

// Bảo mật: Chỉ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$thong_bao = "";

// --- XỬ LÝ CÁC HÀNH ĐỘNG (Thêm, Sửa, Cập nhật...) TRƯỚC KHI TẢI TRANG CON ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // Xử lý Thêm danh mục & Phí hoa hồng
    if ($_POST['action'] == 'add_category') {
        $ten_dm = trim($_POST['ten_dm']);
        $hoa_hong = isset($_POST['hoa_hong']) ? floatval($_POST['hoa_hong']) : 3.0; // Mặc định 3% nếu không nhập
        
        if (!empty($ten_dm)) {
            $db->prepare("INSERT INTO DanhMuc (TenDM, HoaHong) VALUES (?, ?)")->execute([$ten_dm, $hoa_hong]);
            $thong_bao = "<div class='alert alert-success'><i data-lucide='check' class='d-inline me-2'></i> Thêm danh mục và phí sàn thành công!</div>";
        }
        
    // Xử lý Sửa tên danh mục & Phí hoa hồng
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
        } elseif ($action == 'reject_product') {
            $db->prepare("UPDATE NongSan SET TrangThaiDuyet = 2 WHERE MaNS = ?")->execute([$id]);
            $thong_bao = "<div class='alert alert-warning'>Đã từ chối sản phẩm!</div>";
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
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 0.8rem 1.5rem; color: #cbd5e1; text-decoration: none; font-weight: 500; transition: all 0.3s; border-left: 4px solid transparent; }
        .sidebar-menu li a:hover { background-color: rgba(255,255,255,0.05); color: white; }
        .sidebar-menu li a.active { background-color: rgba(16, 185, 129, 0.1); color: #10b981; border-left-color: #10b981; }
        .sidebar-footer { padding: 1.5rem; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 260px; padding: 2rem 3rem; min-height: 100vh; }
        .table-container { background: white; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow-x: auto;}
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header"><i data-lucide="shield-check"></i><span>Admin Panel</span></div>
        <ul class="sidebar-menu">
            <div class="menu-title" style="margin-top:0;">Bảng Điều Khiển</div>
            <li><a href="?page=overview" class="<?= $page == 'overview' ? 'active' : '' ?>"><i data-lucide="layout-dashboard"></i> Tổng quan</a></li>
            
            <div class="menu-title">Tài Chính</div>
            <li><a href="?page=doi_soat" class="<?= $page == 'doi_soat' ? 'active' : '' ?>"><i data-lucide="wallet"></i> Đối soát & Dòng tiền</a></li>
            <li><a href="?page=rut_tien" class="<?= $page == 'rut_tien' ? 'active' : '' ?>"><i data-lucide="landmark"></i> Yêu cầu Rút tiền</a></li>
            
            <div class="menu-title">Quản Lý Sản Phẩm</div>
            <li><a href="?page=categories" class="<?= $page == 'categories' ? 'active' : '' ?>"><i data-lucide="layers"></i> Quản lý Danh mục</a></li>
            <li><a href="?page=approve" class="<?= $page == 'approve' ? 'active' : '' ?>"><i data-lucide="clipboard-check"></i> Duyệt bài đăng</a></li>
            <li><a href="?page=all_products" class="<?= $page == 'all_products' ? 'active' : '' ?>"><i data-lucide="package"></i> Tất cả Nông sản</a></li>

            <div class="menu-title">Quản Lý Giao Dịch</div>
            <li><a href="?page=all_orders" class="<?= $page == 'all_orders' ? 'active' : '' ?>"><i data-lucide="shopping-cart"></i> Theo dõi Đơn hàng</a></li>
            <li><a href="?page=vouchers" class="<?= $page == 'vouchers' ? 'active' : '' ?>"><i data-lucide="ticket"></i> Mã Trợ Giá / Sale</a></li>
            <li><a href="?page=flashsale" class="<?= $page == 'flashsale' ? 'active' : '' ?>"><i data-lucide="zap"></i> Quản lý Flash Sale</a></li>
            <li><a href="?page=users" class="<?= $page == 'users' ? 'active' : '' ?>"><i data-lucide="users"></i> Quản lý Người dùng</a></li>
            
            <div class="menu-title">Hệ Thống</div>
            <!-- ĐÃ THÊM: HỆ THỐNG THÔNG BÁO -->
            <li><a href="?page=thong_bao" class="<?= $page == 'thong_bao' ? 'active' : '' ?>"><i data-lucide="bell-ring"></i> Thông báo Nhà vườn</a></li>
            <li><a href="index.php" target="_blank"><i data-lucide="external-link"></i> Xem Website</a></li>
        </ul>
        <div class="sidebar-footer"><a href="header.php?logout=1" class="btn btn-outline-danger w-100 rounded-2 py-2 fw-semibold">Đăng xuất</a></div>
    </div>

    <div class="main-content">
        <?= $thong_bao ?>

        <?php
        // ĐÃ BỔ SUNG 'thong_bao' VÀO MẢNG TRANG CHO PHÉP GỌI
        $allowed_pages = ['overview', 'doi_soat', 'rut_tien', 'categories', 'approve', 'all_products', 'all_orders', 'users', 'vouchers', 'flashsale', 'thong_bao'];
        
        if (in_array($page, $allowed_pages)) {
            // TỰ ĐỘNG GỌI FILE 'admin_thong_bao.php' KHI BẤM VÀO MENU
            include "admin_{$page}.php"; 
        } else {
            echo "<div class='alert alert-danger rounded-4 border-0 shadow-sm'>Trang quản trị này không tồn tại hoặc đã được di dời!</div>";
        }
        ?>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>