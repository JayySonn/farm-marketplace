<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// BẠN HÃY THAY MÃ LẤY TRONG EMAIL VÀO 2 DÒNG NÀY NHÉ:
$vnp_TmnCode = "CJ0S7YG7"; // Ví dụ: "CGKZ912A"
$vnp_HashSecret = "LIUCMQIFSMEWRTABYWRJMTVZHJKOROAI"; // Ví dụ: "JHKZXCVBNMASDFGHJKLQWERTYUIOPZXC"

$vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
$vnp_Returnurl = "http://localhost/web_ql_nongsan/vnpay_return.php"; // Đường dẫn file hứng kết quả trả về

// Lấy thông tin từ file dat_hang.php truyền sang
$vnp_TxnRef = $_GET['order_id']; // Mã đơn hàng
$vnp_OrderInfo = "Thanh toan don hang Nong San Viet #" . $vnp_TxnRef;
$vnp_OrderType = "billpayment";
$vnp_Amount = $_GET['amount'] * 100; // VNPay yêu cầu nhân 100 (VD: 100k thành 10000000)
$vnp_Locale = "vn";
$vnp_BankCode = ""; // Để trống thì sẽ ra list ngân hàng cho khách chọn
$vnp_IpAddr = $_SERVER['REMOTE_ADDR'];

$inputData = array(
    "vnp_Version" => "2.1.0",
    "vnp_TmnCode" => $vnp_TmnCode,
    "vnp_Amount" => $vnp_Amount,
    "vnp_Command" => "pay",
    "vnp_CreateDate" => date('YmdHis'),
    "vnp_CurrCode" => "VND",
    "vnp_IpAddr" => $vnp_IpAddr,
    "vnp_Locale" => $vnp_Locale,
    "vnp_OrderInfo" => $vnp_OrderInfo,
    "vnp_OrderType" => $vnp_OrderType,
    "vnp_ReturnUrl" => $vnp_Returnurl,
    "vnp_TxnRef" => $vnp_TxnRef
);

ksort($inputData);
$query = "";
$i = 0;
$hashdata = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
    $query .= urlencode($key) . "=" . urlencode($value) . '&';
}

$vnp_Url = $vnp_Url . "?" . $query;
if (isset($vnp_HashSecret)) {
    $vnpSecureHash =   hash_hmac('sha512', $hashdata, $vnp_HashSecret);
    $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
}

// Lập tức đẩy khách hàng sang trang của VNPay
header('Location: ' . $vnp_Url);
die();
?>