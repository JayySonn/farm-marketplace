<?php
// 1. Đếm số lượng người dùng và sản phẩm
$count_chu_vuon = $db->query("SELECT COUNT(*) as SL FROM NguoiDung WHERE VaiTro = 2")->fetch()['SL'];
$count_khach_hang = $db->query("SELECT COUNT(*) as SL FROM NguoiDung WHERE VaiTro = 3")->fetch()['SL'];
$count_san_pham = $db->query("SELECT COUNT(*) as SL FROM NongSan WHERE TrangThaiDuyet = 1")->fetch()['SL'];

// 2. Tính Tổng Tiền Giao Dịch & Doanh Thu Hoa Hồng (Chỉ tính các đơn Đã Hoàn Thành - TrangThai = 3)
// Phải JOIN 4 bảng để lấy được giá trị % Hoa Hồng tương ứng với sản phẩm trong đơn hàng
$query_doanh_thu = "SELECT dh.TongTien, dm.HoaHong 
                    FROM DonHang dh
                    JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH
                    JOIN NongSan ns ON ctdh.MaNS = ns.MaNS
                    JOIN DanhMuc dm ON ns.MaDM = dm.MaDM
                    WHERE dh.TrangThai = 3";
$stmt_dt = $db->query($query_doanh_thu);
$cac_don_hoan_thanh = $stmt_dt->fetchAll(PDO::FETCH_ASSOC);

$tong_tien_giao_dich = 0;
$doanh_thu_hoa_hong = 0;

foreach ($cac_don_hoan_thanh as $don) {
    $tong_tien_giao_dich += $don['TongTien'];
    // Tính phí hoa hồng: (Tổng tiền * Phần trăm hoa hồng) / 100
    $phi_san = ($don['TongTien'] * $don['HoaHong']) / 100;
    $doanh_thu_hoa_hong += $phi_san;
}
?>

<h3 class="fw-bold text-dark mb-4">Bảng Điều Khiển Hệ Thống</h3>

<!-- KHỐI TÀI CHÍNH -->
<div class="row g-4 mb-4">
    <!-- Tổng giao dịch toàn sàn -->
    <div class="col-md-6">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-secondary border-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="fw-bold text-muted text-uppercase small">Tổng Giao Dịch Toàn Sàn</div>
                <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex justify-content-center align-items-center" style="width: 48px; height: 48px;">
                    <i data-lucide="arrow-right-left" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="text-dark fw-bold" style="font-size: 2.2rem;"><?= number_format($tong_tien_giao_dich, 0, ',', '.') ?>đ</div>
            <small class="text-muted fw-medium d-block mt-2"><i data-lucide="info" style="width: 14px;" class="d-inline mb-1"></i> Giá trị các đơn hàng giao thành công</small>
        </div>
    </div>
    
    <!-- Doanh thu Hoa hồng (Lợi nhuận Admin) -->
    <div class="col-md-6">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-success border-4 h-100" style="background: linear-gradient(145deg, #f0fdf4, #ffffff);">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="fw-bold text-success text-uppercase small">Doanh Thu Hoa Hồng Sàn</div>
                <div class="bg-success bg-opacity-25 text-success rounded-circle d-flex justify-content-center align-items-center shadow-sm" style="width: 48px; height: 48px;">
                    <i data-lucide="banknote" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="text-success fw-bold" style="font-size: 2.5rem;">+<?= number_format($doanh_thu_hoa_hong, 0, ',', '.') ?>đ</div>
            <small class="text-muted fw-medium d-block mt-2"><i data-lucide="trending-up" style="width: 14px;" class="d-inline mb-1 text-success"></i> Lợi nhuận trích từ % phí sàn của từng danh mục</small>
        </div>
    </div>
</div>

<!-- KHỐI THỐNG KÊ NGƯỜI DÙNG & SẢN PHẨM -->
<div class="row g-4">
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-primary border-4 h-100 d-flex flex-column justify-content-center">
            <div class="fw-bold text-muted text-uppercase small mb-1">CHỦ VƯỜN & NÔNG TRẠI</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_chu_vuon ?> <i data-lucide="tractor" class="text-primary opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-warning border-4 h-100 d-flex flex-column justify-content-center">
            <div class="fw-bold text-muted text-uppercase small mb-1">KHÁCH HÀNG THÀNH VIÊN</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_khach_hang ?> <i data-lucide="users" class="text-warning opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-info border-4 h-100 d-flex flex-column justify-content-center">
            <div class="fw-bold text-muted text-uppercase small mb-1">NÔNG SẢN ĐANG BÁN</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_san_pham ?> <i data-lucide="package" class="text-info opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
</div>