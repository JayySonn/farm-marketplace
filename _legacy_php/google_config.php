<?php
// Cấu hình Google OAuth 2.0
$google_client_id = '309156140127-rkksepg7tv1v3rck33sb1u2sgdgldadq.apps.googleusercontent.com';
$google_client_secret = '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';

// ĐÃ SỬA: Cập nhật đường dẫn trỏ thẳng về cổng 8080 của Docker
$google_redirect_uri = 'http://localhost:8080/google_callback.php';

// Tạo link Đăng nhập Google
$google_login_url = 'https://accounts.google.com/o/oauth2/v2/auth?scope=' . urlencode('https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email') . '&redirect_uri=' . urlencode($google_redirect_uri) . '&response_type=code&client_id=' . $google_client_id . '&access_type=online';
?>