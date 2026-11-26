<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// 1. NHẬN DIỆN YÊU CẦU LỌC THÁNG
$thang_loc = isset($_GET['month']) ? $_GET['month'] : 'all';

// 2. LẤY DANH SÁCH CÁC THÁNG ĐÃ CÓ GIAO DỊCH ĐỂ ĐỔ VÀO DROPDOWN
// ĐÃ SỬA: DonHang -> donhang
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayDat, '%Y-%m') FROM donhang WHERE TrangThai = 3 ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);

// Đảm bảo tháng hiện tại luôn có trong danh sách
$current_m = date('Y-m');
if(!in_array($current_m, $danh_sach_thang)) {
    array_unshift($danh_sach_thang, $current_m); 
}

// 3. ĐẾM SỐ LƯỢNG NGƯỜI DÙNG VÀ SẢN PHẨM (Toàn hệ thống)
// ĐÃ SỬA: NguoiDung -> nguoidung, NongSan -> nongsan
$count_chu_vuon = $db->query("SELECT COUNT(*) as SL FROM nguoidung WHERE VaiTro = 2")->fetch()['SL'];
$count_khach_hang = $db->query("SELECT COUNT(*) as SL FROM nguoidung WHERE VaiTro = 3")->fetch()['SL'];
$count_san_pham = $db->query("SELECT COUNT(*) as SL FROM nongsan WHERE TrangThaiDuyet = 1")->fetch()['SL'];

// 4. TÍNH TỔNG TIỀN VÀ HOA HỒNG (CÓ ÁP DỤNG BỘ LỌC THÁNG)
$sql_time_filter = "";
$params = [];
if ($thang_loc != 'all') {
    $sql_time_filter = " AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang ";
    $params[':thang'] = $thang_loc;
}

// ĐÃ SỬA: DonHang, ChiTietDonHang, NongSan, DanhMuc thành chữ thường
$query_doanh_thu = "SELECT dh.TongTien, dm.HoaHong 
                    FROM donhang dh
                    JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                    JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                    JOIN danhmuc dm ON ns.MaDM = dm.MaDM
                    WHERE dh.TrangThai = 3 $sql_time_filter";
$stmt_dt = $db->prepare($query_doanh_thu);
$stmt_dt->execute($params);
$cac_don_hoan_thanh = $stmt_dt->fetchAll(PDO::FETCH_ASSOC);

$tong_tien_giao_dich = 0;
$doanh_thu_hoa_hong = 0;

foreach ($cac_don_hoan_thanh as $don) {
    $tong_tien_giao_dich += $don['TongTien'];
    $phi_san = ($don['TongTien'] * $don['HoaHong']) / 100;
    $doanh_thu_hoa_hong += $phi_san;
}

// 5. TRUY VẤN DỮ LIỆU CHO BIỂU ĐỒ (LẤY 6 THÁNG GẦN NHẤT)
// ĐÃ SỬA: DonHang, ChiTietDonHang, NongSan, DanhMuc thành chữ thường
$query_chart = "SELECT DATE_FORMAT(dh.NgayDat, '%Y-%m') AS Thang,
                       SUM(dh.TongTien) AS DoanhThu,
                       SUM((dh.TongTien * dm.HoaHong) / 100) AS HoaHong
                FROM donhang dh
                JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                JOIN danhmuc dm ON ns.MaDM = dm.MaDM
                WHERE dh.TrangThai = 3
                GROUP BY Thang
                ORDER BY Thang DESC
                LIMIT 6";
$stmt_chart = $db->query($query_chart);
$chart_data_raw = $stmt_chart->fetchAll(PDO::FETCH_ASSOC);

// Đảo ngược mảng để vẽ biểu đồ theo chiều thời gian tiến tới (Tháng cũ -> Tháng mới)
$chart_data_raw = array_reverse($chart_data_raw);

$chart_labels = [];
$chart_doanh_thu = [];
$chart_hoa_hong = [];

foreach ($chart_data_raw as $row) {
    $parts = explode('-', $row['Thang']);
    $chart_labels[] = "Tháng " . $parts[1] . "/" . $parts[0];
    $chart_doanh_thu[] = $row['DoanhThu'];
    $chart_hoa_hong[] = $row['HoaHong'];
}
?>

<!-- Gọi thư viện Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 animate-fade-up">
    <h3 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
        <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle d-flex align-items-center justify-content-center">
            <i data-lucide="layout-dashboard" style="width: 24px; height: 24px;"></i>
        </div>
        Bảng Điều Khiển Hệ Thống
    </h3>
    
    <!-- BỘ LỌC THÁNG GỌN GÀNG GÓC PHẢI -->
    <form method="GET" class="d-flex align-items-center bg-white px-3 py-2 rounded-pill shadow-sm border border-light">
        <!-- Đảm bảo giữ tham số page trên URL để không bị văng trang -->
        <input type="hidden" name="page" value="<?= isset($_GET['page']) ? htmlspecialchars($_GET['page']) : 'overview' ?>">
        
        <i data-lucide="filter" style="width: 16px;" class="me-2 text-muted mb-1"></i>
        <span class="text-muted small fw-bold me-2 text-nowrap">Lọc dữ liệu:</span>
        <select name="month" class="form-select form-select-sm border-0 bg-transparent fw-bold text-success shadow-none cursor-pointer" onchange="this.form.submit()" style="min-width: 140px; cursor: pointer;">
            <option value="all" <?= $thang_loc == 'all' ? 'selected' : '' ?>>Tất cả thời gian</option>
            <?php
foreach($danh_sach_thang as $thang): ?>
                <?php
                    $parts = explode('-', $thang); 
                    $label = "Tháng " . $parts[1] . " / " . $parts[0];
                    $hien_thi = ($thang == date('Y-m')) ? $label . " (Hiện tại)" : $label;
                ?>
                <option value="<?= $thang ?>" <?= $thang_loc == $thang ? 'selected' : '' ?>><?= $hien_thi ?></option>
            <?php
endforeach; ?>
        </select>
    </form>
</div>

<!-- KHỐI TÀI CHÍNH (THAY ĐỔI THEO BỘ LỌC) -->
<div class="row g-4 mb-4 animate-fade-up" style="animation-delay: 0.1s;">
    <div class="col-md-6">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-secondary border-4 h-100 transition-all hover-translate-y">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="fw-bold text-muted text-uppercase small">Tổng Giao Dịch Toàn Sàn <?= $thang_loc != 'all' ? '(Tháng '.explode('-', $thang_loc)[1].')' : '' ?></div>
                <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex justify-content-center align-items-center" style="width: 48px; height: 48px;">
                    <i data-lucide="arrow-right-left" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="text-dark fw-bold" style="font-size: 2.2rem;"><?= number_format($tong_tien_giao_dich, 0, ',', '.') ?>đ</div>
            <small class="text-muted fw-medium d-block mt-2"><i data-lucide="info" style="width: 14px;" class="d-inline mb-1"></i> Giá trị các đơn hàng giao thành công</small>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-success border-4 h-100 transition-all hover-translate-y" style="background: linear-gradient(145deg, #f0fdf4, #ffffff);">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="fw-bold text-success text-uppercase small">Doanh Thu Hoa Hồng <?= $thang_loc != 'all' ? '(Tháng '.explode('-', $thang_loc)[1].')' : '' ?></div>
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
<div class="row g-4 mb-4 animate-fade-up" style="animation-delay: 0.2s;">
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-primary border-4 h-100 d-flex flex-column justify-content-center hover-translate-y">
            <div class="fw-bold text-muted text-uppercase small mb-1">CHỦ VƯỜN & NÔNG TRẠI</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_chu_vuon ?> <i data-lucide="tractor" class="text-primary opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-warning border-4 h-100 d-flex flex-column justify-content-center hover-translate-y">
            <div class="fw-bold text-muted text-uppercase small mb-1">KHÁCH HÀNG THÀNH VIÊN</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_khach_hang ?> <i data-lucide="users" class="text-warning opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-bottom border-info border-4 h-100 d-flex flex-column justify-content-center hover-translate-y">
            <div class="fw-bold text-muted text-uppercase small mb-1">NÔNG SẢN ĐANG BÁN</div>
            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 2rem;">
                <?= $count_san_pham ?> <i data-lucide="package" class="text-info opacity-50" style="width: 28px;"></i>
            </div>
        </div>
    </div>
</div>

<!-- KHỐI BIỂU ĐỒ THỐNG KÊ DOANH THU 6 THÁNG GẦN NHẤT -->
<div class="bg-white rounded-4 shadow-sm p-4 animate-fade-up" style="animation-delay: 0.3s;">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
            <i data-lucide="bar-chart-3" class="text-success" style="width: 20px;"></i>
            Xu Hướng Doanh Thu (6 Tháng Gần Nhất)
        </h5>
        <span class="badge bg-light text-muted border">Tự động cập nhật</span>
    </div>
    
    <?php
if (empty($chart_labels)): ?>
        <div class="text-center py-5">
            <i data-lucide="line-chart" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
            <h6 class="text-muted fw-bold">Chưa có dữ liệu giao dịch thành công để vẽ biểu đồ</h6>
        </div>
    <?php
else: ?>
        <div style="position: relative; height: 350px; width: 100%;">
            <canvas id="revenueChart"></canvas>
        </div>
    <?php
endif; ?>
</div>

<style>
    .hover-translate-y { transition: transform 0.3s ease, box-shadow 0.3s ease; }
    .hover-translate-y:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important; }
</style>

<script>
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }

    <?php
if (!empty($chart_labels)): ?>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('revenueChart').getContext('2d');
        
        // Nhận dữ liệu mảng PHP chuyển sang JavaScript
        const labels = <?= json_encode($chart_labels) ?>;
        const dataDoanhThu = <?= json_encode($chart_doanh_thu) ?>;
        const dataHoaHong = <?= json_encode($chart_hoa_hong) ?>;

        new Chart(ctx, {
            type: 'bar', // Biểu đồ dạng cột hỗn hợp (Mixed Chart)
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Lợi Nhuận Hoa Hồng (VNĐ)',
                        data: dataHoaHong,
                        type: 'line', // Đường lượn sóng cho Hoa hồng
                        borderColor: '#10b981',
                        backgroundColor: '#10b981',
                        borderWidth: 3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#10b981',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.3,
                        yAxisID: 'y1', // Dùng trục Y bên phải
                        order: 1
                    },
                    {
                        label: 'Tổng Giao Dịch Sàn (VNĐ)',
                        data: dataDoanhThu,
                        backgroundColor: 'rgba(59, 130, 246, 0.15)', // Cột xanh dương nhạt
                        borderColor: 'rgba(59, 130, 246, 0.8)',
                        borderWidth: 1,
                        borderRadius: 6,
                        yAxisID: 'y', // Dùng trục Y bên trái
                        order: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: "'Segoe UI', Roboto, sans-serif", weight: '600' },
                            usePointStyle: true,
                            boxWidth: 10
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 35, 25, 0.9)',
                        titleFont: { size: 14, family: "'Segoe UI', sans-serif" },
                        bodyFont: { size: 13, family: "'Segoe UI', sans-serif" },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) { label += ': '; }
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(context.parsed.y);
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: { display: true, text: 'Tổng Giao Dịch', color: '#3b82f6', font: { weight: 'bold' } },
                        grid: { borderDash: [5, 5], color: '#f1f5f9' },
                        ticks: {
                            callback: function(value) { return value.toLocaleString('vi-VN') + 'đ'; }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: { display: true, text: 'Hoa Hồng Trích Lại', color: '#10b981', font: { weight: 'bold' } },
                        grid: { drawOnChartArea: false }, // Ẩn đường lưới trục phải cho đỡ rối
                        ticks: {
                            callback: function(value) { return value.toLocaleString('vi-VN') + 'đ'; }
                        }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    });
    <?php
endif; ?>
</script>
