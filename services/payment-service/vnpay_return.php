<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// MÃ HASH SECRET CỦA BẠN (Cần thiết để giải mã biên lai từ VNPay gửi về)
$vnp_HashSecret = "LIUCMQIFSMEWRTABYWRJMTVZHJKOROAI";

$vnp_SecureHash = $_GET['vnp_SecureHash'];
$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash']);
unset($inputData['vnp_SecureHashType']); 
ksort($inputData);
$i = 0;
$hashData = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

$database = new Database();
$db = $database->getConnection();
$ma_dh = $_GET['vnp_TxnRef']; // Lấy lại mã đơn hàng từ VNPay

include LAYOUTS_PATH . '/header.php';
?>

<div class="container mt-5 mb-5 text-center animate-fade-up">
    <div class="card shadow-lg border-0 rounded-4 p-5 mx-auto" style="max-width: 600px; background: rgba(15, 35, 25, 0.9); backdrop-filter: blur(20px);">
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
        if ($secureHash == $vnp_SecureHash) {
            // ==========================================
            // XÁC THỰC THÀNH CÔNG: Giao dịch này chuẩn 100% của VNPay gửi về
            // ==========================================
            if ($_GET['vnp_ResponseCode'] == '00') {
                
                // Khách đã quẹt thẻ thành công!
                // BẮT MÃ GIAO DỊCH VÀ NGÂN HÀNG ĐỂ CHUYỂN CHO ADMIN ĐỐI SOÁT
                $ma_gd_vnpay = isset($_GET['vnp_TransactionNo']) ? $_GET['vnp_TransactionNo'] : 'Khong_Ro';
                $ngan_hang = isset($_GET['vnp_BankCode']) ? $_GET['vnp_BankCode'] : 'VNPAY';

                // Cập nhật CSDL: Đổi trạng thái = 1 và lưu bằng chứng giao dịch vào Database
                $db->prepare("UPDATE DonHang SET TrangThaiThanhToan = 1, MaGiaoDich_VNPay = ?, NganHang_VNPay = ? WHERE MaDH = ?")->execute([$ma_gd_vnpay, $ngan_hang, $ma_dh]);
                
                echo "<i data-lucide='check-circle' class='text-success mb-4' style='width: 80px; height: 80px;'></i>";
                echo "<h2 class='fw-bold text-white mb-3'>Thanh Toán Thành Công!</h2>";
                echo "<p class='text-light opacity-75 mb-4'>Đơn hàng <b>#$ma_dh</b> của bạn đã được thanh toán qua VNPay. Nông dân đang chuẩn bị giao hàng cho bạn.</p>";
                echo "<a href='lich_su_mua_hang.php' class='btn btn-success rounded-pill px-5 py-3 fw-bold shadow-sm'>Xem tiến độ đơn hàng</a>";
            } else {
                // Khách bấm Hủy (Cancel) trên màn hình nhập thẻ của VNPay
                echo "<i data-lucide='x-circle' class='text-danger mb-4' style='width: 80px; height: 80px;'></i>";
                echo "<h2 class='fw-bold text-white mb-3'>Giao Dịch Bị Hủy!</h2>";
                echo "<p class='text-light opacity-75 mb-4'>Bạn đã hủy thanh toán VNPay cho đơn hàng <b>#$ma_dh</b>. Đơn hàng này sẽ bị hủy trên hệ thống.</p>";
                
                // Trả lại kho và Hủy đơn
                $db->prepare("UPDATE DonHang SET TrangThai = 4, LyDoHuy = 'Khách hủy thanh toán VNPay' WHERE MaDH = ?")->execute([$ma_dh]);
                $stmt_hoan = $db->prepare("SELECT MaNS, SoLuong FROM ChiTietDonHang WHERE MaDH = ?");
                $stmt_hoan->execute([$ma_dh]);
                $chi_tiet = $stmt_hoan->fetchAll();
                $stmt_up_ton = $db->prepare("UPDATE NongSan SET SoLuongTon = SoLuongTon + ? WHERE MaNS = ?");
                foreach ($chi_tiet as $ct) {
                    $stmt_up_ton->execute([$ct['SoLuong'], $ct['MaNS']]);
                }
                
                echo "<a href='index.php' class='btn btn-outline-light rounded-pill px-5 py-3 fw-bold'>Trở về trang chủ</a>";
            }
        } else {
            // Chữ ký số không khớp (Bị thay đổi số tiền trên thanh URL)
            echo "<i data-lucide='shield-alert' class='text-warning mb-4' style='width: 80px; height: 80px;'></i>";
            echo "<h2 class='fw-bold text-white mb-3'>Lỗi Bảo Mật!</h2>";
            echo "<p class='text-light opacity-75 mb-4'>Phát hiện chữ ký số không hợp lệ. Vui lòng không can thiệp vào URL thanh toán.</p>";
            echo "<a href='index.php' class='btn btn-warning text-dark rounded-pill px-5 py-3 fw-bold'>Quay lại an toàn</a>";
        }
        ?>
    </div>
</div>

<script>lucide.createIcons();</script>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>