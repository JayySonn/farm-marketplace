<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once DB_PATH;

// KHAI BÁO THƯ VIỆN PHPMAILER
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// NẠP CÁC FILE CỦA PHPMAILER (ĐÚNG CẤU TRÚC THỰC TẾ)
require PHPMAILER_PATH . '/Exception.php';
require PHPMAILER_PATH . '/PHPMailer.php';
require PHPMAILER_PATH . '/SMTP.php';

$thong_bao = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'tim_tai_khoan') {
    $tai_khoan = trim($_POST['tai_khoan']);
    
    if (empty($tai_khoan)) {
        $thong_bao = "<div class='alert alert-warning text-center small border-0'>Vui lòng nhập địa chỉ Email.</div>";
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        try {
            // Chỉ tìm theo Email để gửi thư
            $query = "SELECT MaND, Email, HoTen FROM NguoiDung WHERE Email = :email_tk LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute([':email_tk' => $tai_khoan]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (empty($user['Email'])) {
                     $thong_bao = "<div class='alert alert-danger text-center small border-0'>Tài khoản này chưa cập nhật Email. Cần liên hệ Admin để giải quyết.</div>";
                } else {
                    // 1. TẠO TOKEN BẢO MẬT & HẠN SỬ DỤNG (15 PHÚT)
                    $token = bin2hex(random_bytes(50));
                    $han_token = date("Y-m-d H:i:s", strtotime('+15 minutes'));
                    
                    // 2. LƯU VÀO CSDL
                    $update_stmt = $db->prepare("UPDATE NguoiDung SET TokenKhoiPhuc = ?, HanToken = ? WHERE MaND = ?");
                    $update_stmt->execute([$token, $han_token, $user['MaND']]);
                    
                    // 3. TẠO ĐƯỜNG LINK KHÔI PHỤC
                    $link_reset = "http://localhost/web_ql_nongsan/dat_lai_mat_khau.php?email=" . urlencode($user['Email']) . "&token=" . $token;
                    
                    // 4. CẤU HÌNH GỬI MAIL QUA GMAIL SMTP
                    $mail = new PHPMailer(true);
                    
                    try {
                        // Cấu hình Server
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        
                        // TÀI KHOẢN GMAIL GỬI ĐI VÀ MẬT KHẨU ỨNG DỤNG
                        $mail->Username   = 'joji19982@gmail.com'; 
                        $mail->Password   = 'ulkjikhlzyrxtaqu'; 
                        
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                        $mail->Port       = 465;
                        $mail->CharSet    = 'UTF-8';

                        // Thông tin người gửi & người nhận
                        $mail->setFrom('joji19982@gmail.com', 'Nông Sản Việt');
                        $mail->addAddress($user['Email'], $user['HoTen']);

                        // Nội dung Email
                        $mail->isHTML(true);
                        $mail->Subject = 'Yêu cầu khôi phục mật khẩu - Nông Sản Việt';
                        
                        // Giao diện Email
                        $mail->Body    = "
                            <h3>Chào " . htmlspecialchars($user['HoTen']) . ",</h3>
                            <p>Chúng tôi nhận được yêu cầu khôi phục mật khẩu cho tài khoản của bạn.</p>
                            <p>Vui lòng click vào đường link dưới đây để đặt lại mật khẩu (Link có hiệu lực trong 15 phút):</p>
                            <br>
                            <a href='{$link_reset}' style='display: inline-block; padding: 12px 24px; background-color: #10b981; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold; font-family: Arial, sans-serif;'>ĐẶT LẠI MẬT KHẨU</a>
                            <br><br>
                            <p>Nếu bạn không yêu cầu, vui lòng bỏ qua email này để đảm bảo an toàn.</p>
                            <hr>
                            <small style='color: #6c757d;'>Hệ thống tự động từ Sàn Nông Sản Việt</small>
                        ";

                        $mail->send();
                        
                        // Thông báo ra màn hình
                        $thong_bao = "<div class='alert alert-success text-center small border-0'>
                                        <h6 class='fw-bold mb-2'><i data-lucide='check-circle-2' class='d-inline mb-1 me-1'></i>Đã gửi yêu cầu!</h6>
                                        Một đường link khôi phục mật khẩu đã được gửi đến hộp thư <b>" . htmlspecialchars($user['Email']) . "</b>.<br>
                                        Vui lòng kiểm tra email (bao gồm cả thư mục Spam/Quảng cáo).
                                      </div>";

                    } catch (Exception $e) {
                        $thong_bao = "<div class='alert alert-danger text-center small border-0'>Lỗi khi gửi email: {$mail->ErrorInfo}</div>";
                    }
                }
            } else {
                $thong_bao = "<div class='alert alert-danger text-center small border-0'>Không tìm thấy tài khoản nào khớp với Email này!</div>";
            }
        } catch (PDOException $e) {
            $thong_bao = "<div class='alert alert-danger text-center small border-0'>Lỗi kết nối CSDL: " . $e->getMessage() . "</div>";
        }
    }
}

include LAYOUTS_PATH . '/header.php';
?>

<!-- STYLE CHO FORM QUÊN MK -->
<style>
    .forgot-container { min-height: 75vh; display: flex; align-items: center; justify-content: center; }
    .glass-forgot-panel {
        background: rgba(15, 35, 25, 0.65);
        backdrop-filter: blur(25px); -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 2rem;
        padding: 3rem;
        box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        width: 100%; max-width: 450px;
    }
    .glass-input { background: rgba(255, 255, 255, 0.1) !important; border: 1px solid rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; transition: all 0.3s; padding-left: 2.8rem !important; }
    .glass-input:focus { background: rgba(255, 255, 255, 0.2) !important; border-color: #10b981 !important; box-shadow: 0 0 15px rgba(16, 185, 129, 0.3) !important; }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.6); }
    .input-icon-wrapper { position: relative; }
    .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.6); pointer-events: none; }
</style>

<div class="container forgot-container animate-fade-up">
    <div class="glass-forgot-panel">
        <div class="text-center mb-4">
            <img src="logo.png" alt="Nông Sản Việt" class="custom-brand-logo mb-3" style="height: 60px;">
            <h3 class="fw-bold text-white mb-2">Quên Mật Khẩu</h3>
            <p class="text-light small px-3">Vui lòng nhập Email để nhận liên kết đặt lại mật khẩu mới an toàn.</p>
        </div>

        <?= $thong_bao ?>

        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!isset($_POST['action']) || strpos($thong_bao, 'Đã gửi yêu cầu') === false): ?>
        <form action="" method="POST">
            <input type="hidden" name="action" value="tim_tai_khoan">
            <div class="mb-4 input-icon-wrapper">
                <i data-lucide="mail" class="input-icon" style="width: 18px;"></i>
                <input type="email" name="tai_khoan" class="form-control glass-input py-3 rounded-pill" placeholder="Nhập địa chỉ Email của bạn..." required>
            </div>
            
            <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-5 shadow-lg mb-4" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                Gửi Link Khôi Phục
            </button>
        </form>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

        <div class="text-center mt-3">
            <a href="login.php" class="text-white text-decoration-none small"><i data-lucide="arrow-left" class="d-inline mb-1" style="width: 14px;"></i> Quay lại Đăng nhập</a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>