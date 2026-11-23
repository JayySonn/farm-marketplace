<?php
/**
 * Front Controller / Router - services/api-gateway/public/index.php
 * Ánh xạ TẤT CẢ URL cũ sang file PHP tương ứng trong monorepo.
 * DocumentRoot trỏ vào thư mục này - mọi request đi qua đây.
 */

// Bật output buffering NGAY ĐẦU để tránh "headers already sent"
// (kể cả khi có BOM hoặc whitespace ẩn trong các file được require)
ob_start();

// Nạp bootstrap để có hằng số đường dẫn
require_once dirname(__DIR__, 3) . '/libs/common-lib/bootstrap.php';

// Lấy URI request (bỏ query string)
$request_uri = strtok($_SERVER['REQUEST_URI'], '?');
$request_uri = '/' . ltrim($request_uri, '/');

// --- Bảng định tuyến: URL cũ => đường dẫn file PHP thực ---
$routes = [
    // Frontend pages
    '/'                      => FRONTEND_PATH . '/pages/index.php',
    '/index.php'             => FRONTEND_PATH . '/pages/index.php',
    '/gioi_thieu.php'        => FRONTEND_PATH . '/pages/gioi_thieu.php',
    '/lien_he.php'           => FRONTEND_PATH . '/pages/lien_he.php',

    // Auth service
    '/login.php'             => SERVICES_PATH . '/auth-service/login.php',
    '/dang_ky.php'           => SERVICES_PATH . '/auth-service/dang_ky.php',
    '/quen_mat_khau.php'     => SERVICES_PATH . '/auth-service/quen_mat_khau.php',
    '/dat_lai_mat_khau.php'  => SERVICES_PATH . '/auth-service/dat_lai_mat_khau.php',
    '/google_callback.php'   => SERVICES_PATH . '/auth-service/google_callback.php',
    '/admin_login.php'       => SERVICES_PATH . '/auth-service/admin_login.php',

    // User service
    '/cap_nhat_ho_so.php'    => SERVICES_PATH . '/user-service/cap_nhat_ho_so.php',
    '/create_user.php'       => SERVICES_PATH . '/user-service/create_user.php',
    '/admin_users.php'       => SERVICES_PATH . '/user-service/admin_users.php',

    // Product service
    '/chi_tiet.php'          => SERVICES_PATH . '/product-service/chi_tiet.php',
    '/quan_ly_san_pham.php'  => SERVICES_PATH . '/product-service/quan_ly_san_pham.php',
    '/them_nongsan.php'      => SERVICES_PATH . '/product-service/them_nongsan.php',
    '/admin_all_products.php'=> SERVICES_PATH . '/product-service/admin_all_products.php',
    '/admin_approve.php'     => SERVICES_PATH . '/product-service/admin_approve.php',
    '/admin_categories.php'  => SERVICES_PATH . '/product-service/admin_categories.php',
    '/admin_flashsale.php'   => SERVICES_PATH . '/product-service/admin_flashsale.php',

    // Order service
    '/gio_hang.php'          => SERVICES_PATH . '/order-service/gio_hang.php',
    '/dat_hang.php'          => SERVICES_PATH . '/order-service/dat_hang.php',
    '/lich_su_mua_hang.php'  => SERVICES_PATH . '/order-service/lich_su_mua_hang.php',
    '/quan_ly_don_hang.php'  => SERVICES_PATH . '/order-service/quan_ly_don_hang.php',
    '/admin_all_orders.php'  => SERVICES_PATH . '/order-service/admin_all_orders.php',

    // Payment service
    '/vnpay_create_payment.php' => SERVICES_PATH . '/payment-service/vnpay_create_payment.php',
    '/vnpay_return.php'      => SERVICES_PATH . '/payment-service/vnpay_return.php',
    '/vi_chu_vuon.php'       => SERVICES_PATH . '/payment-service/vi_chu_vuon.php',
    '/admin_doi_soat.php'    => SERVICES_PATH . '/payment-service/admin_doi_soat.php',
    '/admin_rut_tien.php'    => SERVICES_PATH . '/payment-service/admin_rut_tien.php',

    // Pricing service
    '/api_voucher.php'       => SERVICES_PATH . '/pricing-service/api_voucher.php',
    '/admin_vouchers.php'    => SERVICES_PATH . '/pricing-service/admin_vouchers.php',

    // Review service
    '/danh_gia.php'          => SERVICES_PATH . '/review-service/danh_gia.php',

    // Admin service
    '/admin_dashboard.php'   => SERVICES_PATH . '/admin-service/admin_dashboard.php',
    '/admin_overview.php'    => SERVICES_PATH . '/admin-service/admin_overview.php',
    '/admin_settings.php'    => SERVICES_PATH . '/admin-service/admin_settings.php',
    '/admin_ho_tro.php'      => SERVICES_PATH . '/admin-service/admin_ho_tro.php',
    '/admin_thong_bao.php'   => SERVICES_PATH . '/admin-service/admin_thong_bao.php',
    '/admin_tin_hot.php'     => SERVICES_PATH . '/admin-service/admin_tin_hot.php',
];

// --- Phục vụ file tĩnh: .css, .js, .png, .jpg, .webp, .gif (nếu Apache không xử lý được qua Alias) ---
$static_ext = ['css','js','png','jpg','jpeg','webp','gif','ico','svg','woff','woff2','ttf'];
$ext = strtolower(pathinfo($request_uri, PATHINFO_EXTENSION));

if (in_array($ext, $static_ext)) {
    // Các asset tĩnh đã được Apache Alias xử lý, nhưng phòng hờ:
    $static_map = [
        '/home_style.css' => FRONTEND_PATH . '/assets/home_style.css',
        '/home_script.js' => FRONTEND_PATH . '/assets/home_script.js',
        '/logo.png'       => FRONTEND_PATH . '/assets/logo.png',
    ];
    if (isset($static_map[$request_uri]) && file_exists($static_map[$request_uri])) {
        $mime_types = [
            'css' => 'text/css', 'js' => 'application/javascript',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp', 'gif' => 'image/gif',
        ];
        header('Content-Type: ' . ($mime_types[$ext] ?? 'application/octet-stream'));
        readfile($static_map[$request_uri]);
        exit;
    }

    // Uploads: /uploads/xxx => storage/uploads/xxx (đã xử lý qua Apache Alias, nhưng phòng hờ)
    if (strpos($request_uri, '/uploads/') === 0) {
        $file_rel = substr($request_uri, strlen('/uploads/'));
        $file_abs = UPLOADS_PATH . '/' . $file_rel;
        if (file_exists($file_abs)) {
            $mime_types = [
                'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp', 'gif' => 'image/gif',
            ];
            header('Content-Type: ' . ($mime_types[$ext] ?? 'application/octet-stream'));
            readfile($file_abs);
            exit;
        }
    }
}

// --- Routing PHP ---
if (isset($routes[$request_uri])) {
    $target_file = $routes[$request_uri];
    if (file_exists($target_file)) {
        // Không dùng chdir() vì các file đã dùng __DIR__ và hằng số tuyệt đối
        // __DIR__ là compile-time constant, không bị ảnh hưởng bởi chdir()
        require $target_file;
        exit;
    }
}

// --- 404 fallback ---
http_response_code(404);
echo '<h1>404 - Trang không tìm thấy</h1>';
echo '<p>URL: ' . htmlspecialchars($request_uri) . '</p>';
echo '<p><a href="/">Quay về trang chủ</a></p>';
