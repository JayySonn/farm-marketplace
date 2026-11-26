<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

$database = new Database();
$db = $database->getConnection();

// Lấy thông tin user hiện tại (nếu có)
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 0;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$ho_ten_mac_dinh = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '';
$email_mac_dinh = '';

// Nếu đã đăng nhập (Khách hàng hoặc Chủ vườn), lấy email từ CSDL để điền sẵn
if ($user_id && ($role == 3 || $role == 2)) {
    try {
        $stmt = $db->prepare("SELECT Email FROM NguoiDung WHERE MaND = ?");
        $stmt->execute([$user_id]);
        $email_mac_dinh = $stmt->fetchColumn() ?: '';
    } catch (Exception $e) {}
}

// TẠO BẢNG
try {
    $db->exec("CREATE TABLE IF NOT EXISTS LienHe (
        MaLH INT AUTO_INCREMENT PRIMARY KEY,
        MaND INT NULL, 
        HoTen VARCHAR(100) NOT NULL,
        Email VARCHAR(100) NOT NULL,
        ChuDe VARCHAR(255) NOT NULL,
        NoiDung TEXT NOT NULL,
        TrangThai INT DEFAULT 0, 
        NgayGui DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// XỬ LÝ LƯU FORM
$thong_bao = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['gui_lien_he'])) {
    $ho_ten = trim($_POST['ho_ten']);
    $email = trim($_POST['email']);
    $chu_de = trim($_POST['chu_de']);
    $noi_dung = trim($_POST['noi_dung']);

    if (!empty($ho_ten) && !empty($email) && !empty($noi_dung) && !empty($chu_de)) {
        try {
            $stmt = $db->prepare("INSERT INTO LienHe (MaND, HoTen, Email, ChuDe, NoiDung) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $ho_ten, $email, $chu_de, $noi_dung]);
            $thong_bao = "<div class='alert alert-success rounded-4 fw-bold text-center border-0 shadow-sm mt-3'><i data-lucide='check-circle' class='d-inline mb-1'></i> Cảm ơn bạn! Yêu cầu hỗ trợ đã được gửi thành công.</div>";
        } catch (Exception $e) {
            $thong_bao = "<div class='alert alert-danger rounded-4 fw-bold text-center border-0 shadow-sm mt-3'>Có lỗi xảy ra, vui lòng thử lại sau!</div>";
        }
    } else {
        $thong_bao = "<div class='alert alert-warning rounded-4 fw-bold text-center border-0 shadow-sm mt-3'>Vui lòng điền và chọn đầy đủ thông tin!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên Hệ - Nông Sản Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(rgba(10, 25, 18, 0.85), rgba(5, 15, 10, 0.9)), 
                        url('https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=1974&auto=format&fit=crop') center/cover fixed no-repeat;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .contact-glass-card {
            background: rgba(20, 40, 30, 0.4);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            padding: 3rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .dark-input {
            background: rgba(255, 255, 255, 0.08) !important; 
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            border-radius: 50px;
            padding: 1rem 1.5rem;
            font-weight: 500;
            backdrop-filter: blur(5px);
            transition: all 0.3s;
            box-shadow: none !important;
        }
        .dark-input:focus {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: #10b981 !important;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15) !important;
        }
        .dark-input[readonly] {
            background: rgba(0, 0, 0, 0.2) !important;
            opacity: 0.7;
            cursor: not-allowed;
        }
        .dark-input::placeholder { color: rgba(255, 255, 255, 0.65) !important; font-weight: 400 !important; }
        textarea.dark-input { border-radius: 1.5rem !important; resize: none; padding: 1.2rem 1.5rem; }

        .icon-circle {
            width: 50px; height: 50px;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #10b981;
            margin: 0 auto 1rem auto;
        }

        .btn-green-submit {
            background: #10b981; border: none; padding: 1.2rem;
            border-radius: 50px; font-weight: 700; color: #064e3b;
            transition: all 0.3s; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .btn-green-submit:hover {
            background: #34d399; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2); color: #022c22;
        }

        .dark-dropdown-menu {
            background: rgba(15, 35, 25, 0.95) !important; 
            backdrop-filter: blur(10px) !important;
            border: 1px solid rgba(16, 185, 129, 0.3) !important;
            border-radius: 1rem !important;
            padding: 0.5rem !important;
            display: none; 
            position: absolute;
            top: 100%;
            left: 0;
            z-index: 1000;
            margin-top: 5px;
        }
        .dark-dropdown-menu.show { display: block; animation: fadeInDown 0.2s ease; }
        @keyframes fadeInDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        
        .dark-dropdown-menu .dropdown-item {
            color: #ffffff !important; 
            border-radius: 0.5rem;
            padding: 0.8rem 1rem;
            font-weight: 500;
            transition: all 0.2s;
            cursor: pointer;
        }
        .dark-dropdown-menu .dropdown-item:hover { background: rgba(16, 185, 129, 0.2) !important; color: #10b981 !important; }
        
        /* Màu chữ khi hover cho menu Chủ Vườn (Màu vàng warning) */
        .dropdown-item-warning:hover { background: rgba(245, 158, 11, 0.2) !important; color: #f59e0b !important; }
    </style>
</head>
<body>

    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/header.php'; ?>

    <div class="container flex-grow-1 d-flex flex-column justify-content-center py-5">
        
        <?= $thong_bao ?>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
        // ==========================================
        // KHU VỰC 1: KHÁCH HÀNG & KHÁCH VÃNG LAI (Role = 3 hoặc 0)
        // ==========================================
        if ($role == 3 || $role == 0): 
        ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="contact-glass-card">
                    <div class="text-center mb-5">
                        <h2 class="fw-bold mb-2">Liên Hệ Với Chúng Tôi</h2>
                        <p class="text-light opacity-75">Nông Sản Việt luôn sẵn sàng lắng nghe và hỗ trợ bạn.</p>
                    </div>

                    <div class="row text-center mb-5 g-4">
                        <div class="col-sm-6">
                            <div class="icon-circle"><i data-lucide="phone-call" style="width: 24px;"></i></div>
                            <h4 class="fw-bold mb-1">1900 1234</h4>
                            <p class="small text-light opacity-50 mb-0">Hotline hỗ trợ 24/7</p>
                        </div>
                        <div class="col-sm-6">
                            <div class="icon-circle"><i data-lucide="mail" style="width: 24px;"></i></div>
                            <h4 class="fw-bold mb-1">hotro@nongsanviet.vn</h4>
                            <p class="small text-light opacity-50 mb-0">Email giải đáp thắc mắc</p>
                        </div>
                    </div>

                    <form action="" method="POST" id="formLienHe">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <input type="text" name="ho_ten" class="form-control dark-input" placeholder="Họ và tên của bạn" value="<?= htmlspecialchars($ho_ten_mac_dinh) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <input type="email" name="email" class="form-control dark-input" placeholder="Email liên hệ" value="<?= htmlspecialchars($email_mac_dinh) ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3 position-relative">
                            <button class="form-control dark-input d-flex justify-content-between align-items-center w-100 text-start" type="button" id="btnChuDe">
                                <span id="selectedText" style="color: rgba(255,255,255,0.65);">-- Chọn vấn đề bạn cần hỗ trợ --</span>
                                <i data-lucide="chevron-down" style="width: 18px; color: rgba(255,255,255,0.5);"></i>
                            </button>
                            
                            <ul class="dropdown-menu w-100 dark-dropdown-menu shadow-lg" id="dropdownMenuChuDe">
                                <li><a class="dropdown-item d-flex align-items-center gap-2" data-value="Tư vấn mua hàng"><i data-lucide="shopping-bag" style="width: 18px;"></i> Tư vấn đặt hàng & Mua sắm</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2" data-value="Khiếu nại sản phẩm"><i data-lucide="leaf" style="width: 18px;"></i> Phản ánh chất lượng Nông sản</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2" data-value="Báo cáo gian lận"><i data-lucide="shield-alert" style="width: 18px;"></i> Báo cáo Đối tác / Gian lận</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2" data-value="Hỗ trợ tài khoản"><i data-lucide="user-cog" style="width: 18px;"></i> Vấn đề tài khoản & Bảo mật</a></li>
                                <li><a class="dropdown-item d-flex align-items-center gap-2" data-value="Góp ý khác"><i data-lucide="message-square" style="width: 18px;"></i> Đóng góp ý kiến & Khác</a></li>
                            </ul>
                            
                            <input type="hidden" name="chu_de" id="inputChuDe" required>
                        </div>

                        <div class="mb-4">
                            <textarea name="noi_dung" class="form-control dark-input" rows="5" placeholder="Nhập chi tiết vấn đề bạn đang gặp phải..." required></textarea>
                        </div>

                        <button type="submit" name="gui_lien_he" class="btn-green-submit w-100 d-flex align-items-center justify-content-center gap-2">
                            <i data-lucide="send" style="width: 20px;"></i> Gửi Thông Điệp Hỗ Trợ
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
        // ==========================================
        // KHU VỰC 2: DÀNH CHO CHỦ VƯỜN (Role = 2)
        // ==========================================
        elseif ($role == 2): 
        ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="contact-glass-card" style="border-top: 4px solid #f59e0b;"> <!-- Viền vàng nhận diện -->
                    
                    <div class="text-center mb-4">
                        <div class="d-inline-block bg-warning text-dark px-3 py-1 rounded-pill fw-bold small mb-3">
                            <i data-lucide="star" style="width: 14px; margin-top: -2px;" class="me-1 d-inline"></i>Đối Tác Ưu Tiên
                        </div>
                        <h2 class="fw-bold mb-2">Trung Tâm Trợ Giúp Nhà Vườn</h2>
                        <p class="text-light opacity-75">Cam kết hỗ trợ giải quyết nhanh chóng trong 24 giờ làm việc.</p>
                    </div>

                    <form action="" method="POST" id="formLienHe">
                        <!-- Khóa ô Tên và Email vì hệ thống đã nhận diện được -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="text-light opacity-75 small mb-1 ms-3">Thương hiệu / Nhà vườn</label>
                                <input type="text" name="ho_ten" class="form-control dark-input" value="<?= htmlspecialchars($ho_ten_mac_dinh) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="text-light opacity-75 small mb-1 ms-3">Email liên hệ</label>
                                <input type="email" name="email" class="form-control dark-input" value="<?= htmlspecialchars($email_mac_dinh) ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="mb-3 position-relative">
                            <label class="text-light opacity-75 small mb-1 ms-3">Chuyên mục hỗ trợ</label>
                            <button class="form-control dark-input d-flex justify-content-between align-items-center w-100 text-start" type="button" id="btnChuDe">
                                <span id="selectedText" style="color: rgba(255,255,255,0.65);">-- Chọn vấn đề bạn cần giải quyết --</span>
                                <i data-lucide="chevron-down" style="width: 18px; color: rgba(255,255,255,0.5);"></i>
                            </button>
                            
                            <ul class="dropdown-menu w-100 dark-dropdown-menu shadow-lg" id="dropdownMenuChuDe" style="border-color: rgba(245, 158, 11, 0.3) !important;">
                                <li><a class="dropdown-item dropdown-item-warning d-flex align-items-center gap-2" data-value="Hỗ trợ Đối soát & Rút tiền"><i data-lucide="wallet" style="width: 18px;"></i> Hỗ trợ Đối soát & Rút tiền</a></li>
                                <li><a class="dropdown-item dropdown-item-warning d-flex align-items-center gap-2" data-value="Vấn đề Đăng kiểm Sản phẩm"><i data-lucide="package-search" style="width: 18px;"></i> Khóa / Từ chối Đăng kiểm Sản phẩm</a></li>
                                <li><a class="dropdown-item dropdown-item-warning d-flex align-items-center gap-2" data-value="Cập nhật thông tin pháp lý"><i data-lucide="file-badge-2" style="width: 18px;"></i> Cập nhật CCCD / Tài khoản Ngân hàng</a></li>
                                <li><a class="dropdown-item dropdown-item-warning d-flex align-items-center gap-2" data-value="Báo cáo Khách hàng"><i data-lucide="user-x" style="width: 18px;"></i> Tố cáo Khách hàng Boom hàng / Lừa đảo</a></li>
                                <li><a class="dropdown-item dropdown-item-warning d-flex align-items-center gap-2" data-value="Hỗ trợ kỹ thuật & Khác"><i data-lucide="wrench" style="width: 18px;"></i> Hỗ trợ lỗi kỹ thuật & Vấn đề khác</a></li>
                            </ul>
                            
                            <input type="hidden" name="chu_de" id="inputChuDe" required>
                        </div>

                        <div class="mb-4">
                            <label class="text-light opacity-75 small mb-1 ms-3">Mô tả chi tiết</label>
                            <textarea name="noi_dung" class="form-control dark-input" rows="4" placeholder="Cung cấp chi tiết mã đơn hàng hoặc vấn đề vườn đang gặp phải..." required></textarea>
                        </div>

                        <button type="submit" name="gui_lien_he" class="btn btn-warning w-100 rounded-pill py-3 fw-bold d-flex align-items-center justify-content-center gap-2 text-dark" style="text-transform: uppercase;">
                            <i data-lucide="zap" style="width: 20px;"></i> Gửi Yêu Cầu Xử Lý Nhanh
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
        // ==========================================
        // KHU VỰC 3: DÀNH CHO ADMIN (Role = 1)
        // ==========================================
        elseif ($role == 1): 
        ?>
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="contact-glass-card border-top border-info border-4 p-5">
                    <div class="icon-circle mb-4 mx-auto text-info border-info" style="background: rgba(13, 202, 240, 0.1); width: 80px; height: 80px;">
                        <i data-lucide="shield-check" style="width: 40px; height: 40px;"></i>
                    </div>
                    <h3 class="fw-bold mb-3">Khu Vực Quản Trị Viên</h3>
                    <p class="text-light opacity-75 mb-5 px-3">Trang liên hệ này dành riêng cho Khách hàng và Đối tác Chủ vườn. Bạn hãy truy cập vào Bảng điều khiển để quản lý các tin nhắn hỗ trợ.</p>
                    <a href="admin_dashboard.php" class="btn btn-info text-dark fw-bold rounded-pill px-5 py-3 d-inline-flex align-items-center gap-2">
                        <i data-lucide="layout-dashboard" style="width: 20px;"></i> Đến Bảng Điều Khiển
                    </a>
                </div>
            </div>
        </div>
        
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

    </div>

    <!-- JAVASCRIPT XỬ LÝ CHUNG CHO CẢ KHÁCH HÀNG VÀ CHỦ VƯỜN -->
    <script>
        lucide.createIcons();

        // Chỉ chạy script dropdown nếu form tồn tại (Admin không có form)
        if(document.getElementById('btnChuDe')) {
            const btnChuDe = document.getElementById('btnChuDe');
            const menuChuDe = document.getElementById('dropdownMenuChuDe');

            btnChuDe.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation(); 
                menuChuDe.classList.toggle('show');
            });

            document.addEventListener('click', function(e) {
                if (!btnChuDe.contains(e.target) && !menuChuDe.contains(e.target)) {
                    menuChuDe.classList.remove('show');
                }
            });

            document.querySelectorAll('.dark-dropdown-menu .dropdown-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const val = this.getAttribute('data-value');
                    const htmlContent = this.innerHTML; 
                    
                    document.getElementById('inputChuDe').value = val;
                    
                    const spanText = document.getElementById('selectedText');
                    spanText.innerHTML = htmlContent;
                    spanText.style.color = '#ffffff'; 
                    
                    menuChuDe.classList.remove('show');
                    
                    lucide.createIcons();
                });
            });

            document.getElementById('formLienHe').addEventListener('submit', function(e) {
                if(document.getElementById('inputChuDe').value === '') {
                    e.preventDefault();
                    alert('Vui lòng chọn Vấn đề hỗ trợ ở menu xổ xuống trước khi gửi!');
                }
            });
        }
    </script>
</body>
</html>