<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// 1. Logic đếm Giỏ Hàng (Khách hàng)
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart_count = is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

// 2. Logic dành riêng cho Chủ Vườn & Khách hàng đã đăng nhập
$so_don_moi = 0;
$thieu_stk = false; // Mặc định
$so_thong_bao_moi = 0;
$danh_sach_thong_bao = [];

if (isset($_SESSION['user_id'])) {
    require_once 'Database.php';
    $db_header = (new Database())->getConnection();
    $user_id_hien_tai = $_SESSION['user_id'];
    
    // TỰ ĐỘNG TẠO BẢNG THÔNG BÁO (NẾU CHƯA CÓ)
    try {
        $db_header->exec("CREATE TABLE IF NOT EXISTS ThongBao (
            MaTB INT AUTO_INCREMENT PRIMARY KEY,
            MaND INT NOT NULL,
            TieuDe VARCHAR(255) NOT NULL,
            NoiDung TEXT NOT NULL,
            LoaiTB VARCHAR(50) DEFAULT 'info', /* success, warning, danger, info */
            TrangThaiDoc INT DEFAULT 0, /* 0: Chưa đọc, 1: Đã đọc */
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            LienKet VARCHAR(255) NULL
        )");
    } catch (Exception $e) {} 

    // --- CẢI TIẾN: XỬ LÝ ĐÁNH DẤU ĐÃ ĐỌC THÔNG BÁO (VÀ CHUYỂN HƯỚNG NẾU CÓ LINK ĐÍNH KÈM) ---
    if(isset($_GET['doc_tb']) && is_numeric($_GET['doc_tb'])) {
        $ma_tb_can_doc = $_GET['doc_tb'];
        
        // Cập nhật trạng thái thành Đã đọc
        $db_header->prepare("UPDATE ThongBao SET TrangThaiDoc = 1 WHERE MaTB = ? AND MaND = ?")->execute([$ma_tb_can_doc, $user_id_hien_tai]);
        
        // Kiểm tra xem thông báo này có link đính kèm không
        $stmt_check_link = $db_header->prepare("SELECT LienKet FROM ThongBao WHERE MaTB = ?");
        $stmt_check_link->execute([$ma_tb_can_doc]);
        $link_dinh_kem = $stmt_check_link->fetchColumn();
        
        // Nếu CÓ LINK ĐÍNH KÈM do Admin gài vào -> Chuyển hướng thẳng đến trang đó
        if (!empty(trim($link_dinh_kem))) {
            header("Location: " . trim($link_dinh_kem));
            exit;
        } else {
            // Nếu KHÔNG có link đính kèm -> Tải lại trang hiện tại (xóa tham số doc_tb đi để không bị lặp vô tận)
            $current_url = strtok($_SERVER["REQUEST_URI"], '?');
            $query_string = $_SERVER['QUERY_STRING'];
            $query_string = preg_replace('/&?doc_tb=[^&]*/', '', $query_string);
            header("Location: " . $current_url . ($query_string ? "?$query_string" : ""));
            exit;
        }
    }

    // LẤY DANH SÁCH THÔNG BÁO CỦA NGƯỜI DÙNG NÀY ĐỂ HIỂN THỊ LÊN CHUÔNG
    try {
        $stmt_tb = $db_header->prepare("SELECT * FROM ThongBao WHERE MaND = ? ORDER BY MaTB DESC LIMIT 10");
        $stmt_tb->execute([$user_id_hien_tai]);
        $danh_sach_thong_bao = $stmt_tb->fetchAll(PDO::FETCH_ASSOC);
        
        // Đếm số thông báo chưa đọc
        foreach($danh_sach_thong_bao as $tb) {
            if($tb['TrangThaiDoc'] == 0) $so_thong_bao_moi++;
        }
    } catch (Exception $e) {}


    // LOGIC DÀNH RIÊNG CHO CHỦ VƯỜN (VaiTro = 2)
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2) {
        
        // TỰ ĐỘNG THÊM CỘT NGÂN HÀNG VÀO DATABASE NẾU CHƯA CÓ
        try {
            $db_header->exec("ALTER TABLE NguoiDung ADD COLUMN NganHang VARCHAR(100) NULL");
            $db_header->exec("ALTER TABLE NguoiDung ADD COLUMN SoTaiKhoan VARCHAR(50) NULL");
        } catch (Exception $e) {}
        
        // KIỂM TRA THIẾU THÔNG TIN NGÂN HÀNG
        $thieu_stk = true;
        try {
            $stmt_check_stk = $db_header->prepare("SELECT NganHang, SoTaiKhoan FROM NguoiDung WHERE MaND = ?");
            $stmt_check_stk->execute([$user_id_hien_tai]);
            $info_stk = $stmt_check_stk->fetch(PDO::FETCH_ASSOC);
            if ($info_stk && !empty(trim($info_stk['NganHang'] ?? '')) && !empty(trim($info_stk['SoTaiKhoan'] ?? ''))) {
                $thieu_stk = false; 
            }
        } catch (Exception $e) { }
        
        // ĐẾM SỐ LƯỢNG ĐƠN HÀNG MỚI CHỜ XÁC NHẬN
        try {
            $query_count = "SELECT COUNT(DISTINCT dh.MaDH) as SoDon
                            FROM DonHang dh
                            JOIN ChiTietDonHang ct ON dh.MaDH = ct.MaDH
                            JOIN NongSan ns ON ct.MaNS = ns.MaNS
                            WHERE dh.TrangThai = 0 AND ns.MaNongDan = :ma_chu_vuon";
            $stmt_count = $db_header->prepare($query_count);
            $stmt_count->execute([':ma_chu_vuon' => $user_id_hien_tai]);
            $row_count = $stmt_count->fetch(PDO::FETCH_ASSOC);
            if ($row_count) {
                $so_don_moi = $row_count['SoDon'];
            }
        } catch (Exception $e) { }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nông Sản Việt - Trực tiếp từ vườn</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- THÊM BOOTSTRAP JS ĐỂ MENU XỔ XUỐNG HOẠT ĐỘNG -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: linear-gradient(rgba(15, 35, 25, 0.75), rgba(5, 120, 80, 0.65)), 
                        url('https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=1974&auto=format&fit=crop') center/cover fixed no-repeat;
            color: #ffffff; 
            display: flex; flex-direction: column; min-height: 100vh; 
            overflow-y: scroll; 
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-up { animation: fadeUp 0.4s ease-out forwards; }
        
        .glass-nav { 
            background: rgba(10, 30, 20, 0.5) !important; 
            backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); 
            border-bottom: 1px solid rgba(255,255,255,0.08); z-index: 1000; 
        }
        
        .custom-brand-logo {
            height: 85px;
            width: auto;
            object-fit: contain;
            filter: brightness(0) invert(1) drop-shadow(0 2px 4px rgba(0,0,0,0.5));
            transition: transform 0.3s ease;
        }
        
        @keyframes subtlePulse {
            0% { transform: scale(1); filter: brightness(0) invert(1) drop-shadow(0 2px 4px rgba(0,0,0,0.5)); }
            50% { transform: scale(1.04); filter: brightness(0) invert(1) drop-shadow(0 0 15px rgba(52, 211, 153, 0.8)); }
            100% { transform: scale(1); filter: brightness(0) invert(1) drop-shadow(0 2px 4px rgba(0,0,0,0.5)); }
        }
        .animated-logo-wrapper { animation: subtlePulse 3s infinite ease-in-out; display: inline-block; cursor: pointer; }

        .nav-pill-center {
            background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); color: rgba(255, 255, 255, 0.95);
            font-weight: 500; text-decoration: none; display: flex; align-items: center; gap: 0.5rem;
            padding: 0.5rem 1.2rem; border-radius: 50px; transition: all 0.3s ease; font-size: 0.95rem;
            backdrop-filter: blur(4px); white-space: nowrap; 
        }
        .nav-pill-center:hover { color: #ffffff; background: rgba(255, 255, 255, 0.25); border-color: rgba(255, 255, 255, 0.4); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }

        .action-pill {
            background: rgba(255, 255, 255, 0.95); color: #064e3b; font-weight: 600; text-decoration: none;
            display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.2rem; border-radius: 50px;
            transition: all 0.2s ease; font-size: 0.95rem; box-shadow: 0 4px 10px rgba(0,0,0,0.15); white-space: nowrap;
        }
        .action-pill:hover { transform: translateY(-2px); background: #ffffff; color: #047857; box-shadow: 0 6px 15px rgba(0,0,0,0.25); }

        .btn-success-modern { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; padding: 0.55rem 1.2rem; border-radius: 50px; font-weight: 600; display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.95rem; white-space: nowrap; }
        .btn-success-modern:hover { transform: translateY(-2px); background: linear-gradient(135deg, #059669 0%, #047857 100%); color: white; }
        
        .user-pill {
            background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); backdrop-filter: blur(4px); border-radius: 50px;
            display: flex; align-items: center; gap: 0.5rem; padding: 0.3rem 1rem 0.3rem 0.3rem; white-space: nowrap;
        }
        .user-pill .icon-box { width: 32px; height: 32px; background: #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .user-pill .user-name { font-size: 0.95rem; font-weight: 600; color: #ffffff; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        @keyframes pulseAlert {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.8); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        .pulse-dot { animation: pulseAlert 1.5s infinite; }

        .dropdown-toggle::after { display: none; }
        
        .notification-dropdown { width: 350px; max-height: 450px; overflow-y: auto; padding: 0;}
        .notification-dropdown::-webkit-scrollbar { width: 5px; } 
        .notification-dropdown::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px;}
        .noti-item { border-bottom: 1px solid rgba(255,255,255,0.05); padding: 14px 16px; display: block; text-decoration: none; transition: background 0.2s;}
        .noti-item:hover { background: rgba(255,255,255,0.08); }
        .noti-item.border-transparent { border-left-color: transparent !important; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg glass-nav py-3 position-sticky top-0">
        <div class="container-fluid px-4 px-xl-5 d-flex align-items-center gap-3 gap-xl-4">
            
            <div class="d-flex align-items-center" style="flex: 1;">
                <a class="navbar-brand m-0 p-0" href="index.php" style="white-space: nowrap;">
                    <img src="logo.png" alt="Nông Sản Việt" class="custom-brand-logo animated-logo-wrapper">
                </a>
            </div>
            
            <div class="d-none d-lg-flex justify-content-center gap-2" style="flex: 1.5;">
                <a href="index.php" class="nav-pill-center"><i data-lucide="home" style="width: 18px; height: 18px;"></i> Trang chủ</a>
                <a href="gioi_thieu.php" class="nav-pill-center"><i data-lucide="info" style="width: 18px; height: 18px;"></i> Giới thiệu</a>
                <a href="danh_gia.php" class="nav-pill-center"><i data-lucide="star" style="width: 18px; height: 18px;"></i> Đánh giá</a>
                <a href="lien_he.php" class="nav-pill-center"><i data-lucide="phone" style="width: 18px; height: 18px;"></i> Liên hệ</a>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-2 gap-md-3" style="flex: 1;">
                <?php if(isset($_SESSION['user_id'])): ?>
                    
                    <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                        <div class="dropdown">
                            <button class="btn btn-success rounded-pill px-4 py-2 fw-semibold dropdown-toggle shadow-sm d-flex align-items-center gap-2 position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background: rgba(16, 185, 129, 0.2); border: 1px solid rgba(16, 185, 129, 0.5); backdrop-filter: blur(10px);">
                                <i data-lucide="store" style="width: 18px; height: 18px;"></i> Kênh Chủ Vườn
                                
                                <?php if ($so_don_moi > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm" style="font-size: 0.75rem; padding: 0.35em 0.6em; border: 2px solid #0f2319;">
                                        <?= $so_don_moi > 99 ? '99+' : $so_don_moi ?>
                                    </span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark border border-success border-opacity-25 shadow-lg mt-2" style="background: rgba(15, 35, 25, 0.95); backdrop-filter: blur(20px); border-radius: 1rem; min-width: 220px;">
                                <li><a class="dropdown-item py-2 text-light d-flex align-items-center" href="them_nongsan.php"><i data-lucide="plus-circle" style="width: 16px; height: 16px;" class="me-2"></i> Đăng Bán Nông Sản</a></li>
                                <li><a class="dropdown-item py-2 text-light d-flex align-items-center" href="quan_ly_san_pham.php"><i data-lucide="box" style="width: 16px; height: 16px;" class="me-2"></i> Sản Phẩm Của Tôi</a></li>
                                <li><hr class="dropdown-divider border-success border-opacity-25"></li>
                                
                                <li>
                                    <a class="dropdown-item py-2 text-light d-flex justify-content-between align-items-center" href="quan_ly_don_hang.php">
                                        <span><i data-lucide="clipboard-list" style="width: 16px; height: 16px;" class="me-2"></i> Quản Lý Đơn Hàng</span>
                                        <?php if ($so_don_moi > 0): ?>
                                            <span class="badge bg-danger rounded-pill"><?= $so_don_moi ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li><a class="dropdown-item py-2 text-light d-flex align-items-center text-warning fw-bold" href="vi_chu_vuon.php"><i data-lucide="wallet" style="width: 16px; height: 16px;" class="me-2 text-warning"></i> Ví Doanh Thu</a></li>
                            </ul>
                        </div>
                        
                    <?php elseif(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 3): ?>
                        <a href="lich_su_mua_hang.php" class="action-pill"><i data-lucide="clipboard-list" style="width: 18px; height: 18px;"></i> <span class="d-none d-md-inline">Đơn mua</span></a>
                        <a href="gio_hang.php" class="action-pill position-relative">
                            <i data-lucide="shopping-cart" style="width: 18px; height: 18px;"></i> <span class="d-none d-md-inline">Giỏ hàng</span>
                            <?php if ($cart_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light"><?= $cart_count ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <!-- QUẢ CHUÔNG THÔNG BÁO -->
                    <div class="dropdown mx-1">
                        <div class="position-relative cursor-pointer d-flex align-items-center justify-content-center p-2 rounded-circle" data-bs-toggle="dropdown" aria-expanded="false" style="background: rgba(255,255,255,0.1); transition: background 0.2s; cursor: pointer;">
                            <i data-lucide="bell" style="width: 20px; height: 20px; color: white;"></i>
                            <?php if($so_thong_bao_moi > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm pulse-dot" style="font-size: 0.65rem; border: 2px solid #0f2319;">
                                    <?= $so_thong_bao_moi > 9 ? '9+' : $so_thong_bao_moi ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="dropdown-menu dropdown-menu-dark dropdown-menu-end notification-dropdown shadow-lg mt-2 border border-light border-opacity-25" style="background: rgba(15, 35, 25, 0.98); backdrop-filter: blur(25px); border-radius: 1rem;">
                            <div class="p-3 border-bottom border-light border-opacity-10 d-flex justify-content-between align-items-center sticky-top" style="background: rgba(15, 35, 25, 0.98);">
                                <h6 class="mb-0 fw-bold text-white">Thông Báo Của Bạn</h6>
                                <?php if($so_thong_bao_moi > 0): ?>
                                    <span class="badge bg-success bg-opacity-25 text-success rounded-pill"><?= $so_thong_bao_moi ?> mới</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="noti-list">
                                <?php if(count($danh_sach_thong_bao) > 0): ?>
                                    <?php foreach($danh_sach_thong_bao as $tb): 
                                        $icon = 'bell'; $color = 'text-info'; $bg_op = 'bg-info'; $border = 'border-info';
                                        if($tb['LoaiTB'] == 'success') { $icon = 'check-circle-2'; $color = 'text-success'; $bg_op = 'bg-success'; $border = 'border-success'; }
                                        elseif($tb['LoaiTB'] == 'warning') { $icon = 'alert-triangle'; $color = 'text-warning'; $bg_op = 'bg-warning'; $border = 'border-warning'; }
                                        elseif($tb['LoaiTB'] == 'danger') { $icon = 'x-circle'; $color = 'text-danger'; $bg_op = 'bg-danger'; $border = 'border-danger'; }
                                        
                                        $unread_class = ($tb['TrangThaiDoc'] == 0) ? "{$bg_op} bg-opacity-10 border-start border-3 {$border}" : "border-start border-3 border-transparent";
                                        
                                        // ĐÂY LÀ CHỖ CHUYỀN THAM SỐ LÊN URL ĐỂ KÍCH HOẠT HÀNH ĐỘNG "ĐỌC & CHUYỂN HƯỚNG"
                                        $current_url = strtok($_SERVER["REQUEST_URI"], '?');
                                        $query_string = $_SERVER['QUERY_STRING'];
                                        $query_string = preg_replace('/&?doc_tb=[^&]*/', '', $query_string);
                                        $final_link = $current_url . "?" . ($query_string ? $query_string . "&" : "") . "doc_tb=" . $tb['MaTB'];
                                    ?>
                                        <!-- Thẻ a chứa final_link -->
                                        <a href="<?= $final_link ?>" class="noti-item <?= $unread_class ?>">
                                            <div class="d-flex gap-3">
                                                <div class="mt-1"><i data-lucide="<?= $icon ?>" class="<?= $color ?>" style="width: 20px; height: 20px;"></i></div>
                                                <div>
                                                    <div class="fw-bold <?= $tb['TrangThaiDoc'] == 0 ? 'text-white' : 'text-light opacity-75' ?> mb-1" style="font-size: 0.95rem; line-height: 1.3;">
                                                        <?= htmlspecialchars($tb['TieuDe']) ?>
                                                    </div>
                                                    <div class="<?= $tb['TrangThaiDoc'] == 0 ? 'text-light opacity-100' : 'text-light opacity-50' ?>" style="font-size: 0.85rem;">
                                                        <?= htmlspecialchars($tb['NoiDung']) ?>
                                                    </div>
                                                    <div class="small <?= $color ?> mt-2 <?= $tb['TrangThaiDoc'] == 0 ? '' : 'opacity-75' ?>" style="font-size: 0.75rem;">
                                                        <i data-lucide="clock" style="width: 10px; margin-bottom: 2px;" class="me-1"></i><?= date('H:i d/m/Y', strtotime($tb['NgayTao'])) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="p-4 text-center text-muted">
                                        <i data-lucide="bell-off" class="opacity-25 mb-2" style="width: 40px; height: 40px;"></i>
                                        <div class="small fw-medium">Bạn chưa có thông báo nào</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="vr bg-white mx-1 d-none d-md-block" style="opacity: 0.3; width: 1.5px; min-height: 28px;"></div>

                   <div class="dropdown d-none d-md-flex">
                        <div class="user-pill shadow-sm dropdown-toggle position-relative" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
                            <div class="icon-box shadow-sm"><i data-lucide="user" class="text-white" style="width: 16px; height: 16px;"></i></div>
                            <span class="user-name pe-2" title="<?= htmlspecialchars($_SESSION['user_name']) ?>"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                            
                            <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2 && $thieu_stk): ?>
                                <span class="position-absolute top-0 start-100 translate-middle p-2 bg-danger border border-light rounded-circle pulse-dot" title="Chưa cập nhật tài khoản ngân hàng nhận tiền!"></span>
                            <?php endif; ?>
                        </div>
                        
                        <ul class="dropdown-menu dropdown-menu-dark border border-light border-opacity-25 shadow-lg mt-2" style="background: rgba(15, 35, 25, 0.95); backdrop-filter: blur(20px); border-radius: 1rem; min-width: 200px;">
                            <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                                <li>
                                    <a class="dropdown-item py-2 text-light d-flex align-items-center justify-content-between" href="cap_nhat_ho_so.php">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-success bg-opacity-25 p-1 rounded-circle me-2 d-flex"><i data-lucide="shield-check" style="width: 16px; height: 16px;" class="text-success"></i></div> 
                                            Hồ sơ Nhà vườn
                                        </div>
                                        <?php if($thieu_stk): ?>
                                            <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;">Thiếu STK</span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider border-light border-opacity-25"></li>
                            <?php endif; ?>
                            
                            <li>
                                <a class="dropdown-item py-2 text-danger d-flex align-items-center fw-medium" href="?logout=1">
                                    <i data-lucide="log-out" style="width: 16px; height: 16px;" class="me-2"></i> Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn-success-modern shadow-sm px-4">Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>