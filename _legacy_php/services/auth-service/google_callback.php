<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;
require_once GOOGLE_CONFIG_PATH;

if (isset($_GET['code'])) {
    
    // 1. Lấy Access Token từ Google
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code'          => $_GET['code'],
        'client_id'     => $google_client_id,
        'client_secret' => $google_client_secret,
        'redirect_uri'  => $google_redirect_uri, // HÃY ĐẢM BẢO BIẾN NÀY LÀ http://localhost:8080/google_callback.php TRONG google_config.php
        'grant_type'    => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];

        // 2. Lấy thông tin User (Email, Tên) từ Google
        $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $access_token;
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $user_info_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        $user_info_response = curl_exec($ch2);
        curl_close($ch2);

        $google_user = json_decode($user_info_response, true);

        if (isset($google_user['email'])) {
            $email = $google_user['email'];
            $ho_ten = $google_user['name'];
            
            $database = new Database();
            $db = $database->getConnection();

            // ========================================================
            // 3. LOGIC PHÂN BIỆT NGƯỜI DÙNG CŨ VÀ MỚI (ĐÃ SỬA TÊN BẢNG THÀNH CHỮ THƯỜNG)
            // ========================================================
            $stmt = $db->prepare("SELECT * FROM nguoidung WHERE Email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // TRƯỜNG HỢP 1: EMAIL NÀY ĐÃ TỒN TẠI TRONG HỆ THỐNG
                // => Lấy đúng quyền (VaiTro) đã lưu trong CSDL
                $_SESSION['user_id'] = $user['MaND'];
                $_SESSION['user_name'] = $user['HoTen'];
                $_SESSION['user_role'] = $user['VaiTro'];
                
            } else {
                // TRƯỜNG HỢP 2: LẦN ĐẦU TIÊN ĐĂNG NHẬP (CHƯA CÓ TRONG CSDL)
                // => Ép mặc định thành Khách Hàng (VaiTro = 3) vì Chủ vườn cần nộp CCCD
                $mat_khau_ngau_nhien = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                
                $stmt_insert = $db->prepare("INSERT INTO nguoidung (TenDangNhap, MatKhau, HoTen, Email, VaiTro) VALUES (?, ?, ?, ?, 3)");
                $stmt_insert->execute([$email, $mat_khau_ngau_nhien, $ho_ten, $email]);
                
                $_SESSION['user_id'] = $db->lastInsertId();
                $_SESSION['user_name'] = $ho_ten;
                $_SESSION['user_role'] = 3;
            }

            // ========================================================
            // 4. ĐIỀU HƯỚNG THEO QUYỀN
            // ========================================================
            if ($_SESSION['user_role'] == 2) {
                header("Location: quan_ly_san_pham.php"); // Cho Chủ Vườn
            } else if ($_SESSION['user_role'] == 1) {
                header("Location: admin_dashboard.php");  // (Phòng hờ nếu Admin dùng Google)
            } else {
                header("Location: index.php");            // Cho Khách Hàng
            }
            exit();
        }
    }
}

// Nếu có lỗi, đưa về trang đăng nhập
echo "<script>alert('Lỗi đăng nhập bằng Google! Vui lòng thử lại.'); window.location.href='login.php';</script>";
exit();
?>