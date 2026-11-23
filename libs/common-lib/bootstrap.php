<?php
/**
 * Bootstrap - Định nghĩa các hằng số đường dẫn toàn cục cho Monorepo
 * Load file này ĐẦU TIÊN trong mọi entry point
 */

// --- ROOT của toàn bộ monorepo (thư mục web_ql_nongsan) ---
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__, 2)); // 2 cấp lên từ libs/common-lib/
}

// --- Các thư mục chính ---
if (!defined('LIBS_PATH')) {
    define('LIBS_PATH', ROOT_PATH . '/libs');
}
if (!defined('FRONTEND_PATH')) {
    define('FRONTEND_PATH', ROOT_PATH . '/frontend');
}
if (!defined('SERVICES_PATH')) {
    define('SERVICES_PATH', ROOT_PATH . '/services');
}
if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', ROOT_PATH . '/storage');
}
if (!defined('UPLOADS_PATH')) {
    define('UPLOADS_PATH', STORAGE_PATH . '/uploads');
}

// --- File cấu hình hoa hồng (đọc/ghi tập trung) ---
if (!defined('COMMISSION_FILE')) {
    define('COMMISSION_FILE', LIBS_PATH . '/common-lib/cau_hinh_hoa_hong.txt');
}

// --- Đường dẫn thư viện ---
if (!defined('PHPMAILER_PATH')) {
    define('PHPMAILER_PATH', LIBS_PATH . '/common-lib/PHPMailer');
}
if (!defined('DB_PATH')) {
    define('DB_PATH', LIBS_PATH . '/common-lib/Database.php');
}
if (!defined('GOOGLE_CONFIG_PATH')) {
    define('GOOGLE_CONFIG_PATH', LIBS_PATH . '/common-lib/google_config.php');
}
if (!defined('LAYOUTS_PATH')) {
    define('LAYOUTS_PATH', FRONTEND_PATH . '/layouts');
}
