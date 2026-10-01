<?php
session_start();
require_once 'Database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $code = strtoupper(trim($data->code));
    $tong_tien = floatval($data->tong_tien);

    $db = (new Database())->getConnection();
    
    // Kiểm tra mã có tồn tại, đang bật, còn lượt dùng và còn hạn không
    $stmt = $db->prepare("SELECT * FROM MaGiamGia WHERE MaCode = ? AND TrangThai = 1 AND SoLuong > 0 AND NgayHetHan >= NOW()");
    $stmt->execute([$code]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($voucher) {
        if ($tong_tien >= $voucher['DonToiThieu']) {
            $giam_gia = 0;
            // Tính số tiền được giảm
            if ($voucher['PhanTramGiam'] > 0) {
                $giam_gia = $tong_tien * ($voucher['PhanTramGiam'] / 100);
            } elseif ($voucher['TienGiamTrucTiep'] > 0) {
                $giam_gia = $voucher['TienGiamTrucTiep'];
            }
            
            // Khách không thể được giảm quá số tiền mua hàng
            if ($giam_gia > $tong_tien) $giam_gia = $tong_tien;

            echo json_encode(['success' => true, 'giam_gia' => $giam_gia, 'thong_bao' => 'Áp dụng mã thành công! Trợ giá ' . number_format($giam_gia, 0, ',', '.') . 'đ']);
        } else {
            echo json_encode(['success' => false, 'thong_bao' => 'Đơn hàng cần tối thiểu ' . number_format($voucher['DonToiThieu'], 0, ',', '.') . 'đ để dùng mã này.']);
        }
    } else {
        echo json_encode(['success' => false, 'thong_bao' => 'Mã không hợp lệ, đã hết hạn hoặc hết lượt dùng.']);
    }
}
?>