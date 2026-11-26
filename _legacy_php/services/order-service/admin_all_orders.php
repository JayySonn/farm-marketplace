<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// Không cần session_start() hay check Admin ở đây nữa vì đã check ở admin_dashboard.php rồi
// Biến $db đã được khởi tạo từ admin_dashboard.php

// 1. NHẬN DIỆN YÊU CẦU LỌC (TỪ URL)
$filter_nha_vuon = isset($_GET['nha_vuon']) ? $_GET['nha_vuon'] : '';
$filter_trang_thai = isset($_GET['trang_thai']) ? $_GET['trang_thai'] : '';
$filter_thang = isset($_GET['thang']) ? $_GET['thang'] : '';

// 2. LẤY DANH SÁCH NHÀ VƯỜN & THÁNG ĐỂ ĐỔ VÀO DROPDOWN LỌC
// ĐÃ SỬA: NguoiDung -> nguoidung
$stmt_vendors = $db->query("SELECT MaND, HoTen FROM nguoidung WHERE VaiTro = 2");
$danh_sach_nha_vuon = $stmt_vendors->fetchAll(PDO::FETCH_ASSOC);

// ĐÃ SỬA: DonHang -> donhang
$stmt_thang = $db->query("SELECT DISTINCT DATE_FORMAT(NgayDat, '%Y-%m') FROM donhang ORDER BY 1 DESC");
$danh_sach_thang = $stmt_thang->fetchAll(PDO::FETCH_COLUMN);

// 3. XÂY DỰNG ĐIỀU KIỆN LỌC
$where_sql = " WHERE 1=1 ";
$params = [];

if ($filter_nha_vuon !== '') {
    $where_sql .= " AND ns.MaNongDan = :nha_vuon ";
    $params[':nha_vuon'] = $filter_nha_vuon;
}

if ($filter_trang_thai !== '') {
    $where_sql .= " AND dh.TrangThai = :trang_thai ";
    $params[':trang_thai'] = $filter_trang_thai;
}

if ($filter_thang !== '') {
    $where_sql .= " AND DATE_FORMAT(dh.NgayDat, '%Y-%m') = :thang ";
    $params[':thang'] = $filter_thang;
}

// 4. THUẬT TOÁN PHÂN TRANG (PAGINATION)
$limit = 10; // Số đơn hàng trên 1 trang
// CHÚ Ý: Dùng biến 'p' thay vì 'page' để không xung đột với biến 'page' của Admin Layout
$p = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
if ($p <= 0) $p = 1;

// 4.1 Đếm tổng số lượng bản ghi theo bộ lọc
// ĐÃ SỬA: DonHang, NguoiDung, ChiTietDonHang, NongSan -> chữ thường
$count_query = "SELECT COUNT(*) FROM donhang dh
                JOIN nguoidung nd_mua ON dh.MaNguoiMua = nd_mua.MaND
                JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
                JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
                JOIN nguoidung nd_ban ON ns.MaNongDan = nd_ban.MaND " . $where_sql;
$stmt_count = $db->prepare($count_query);
$stmt_count->execute($params);
$total_records = $stmt_count->fetchColumn();

// 4.2 Tính toán OFFSET
$total_pages = ceil($total_records / $limit);
if ($p > $total_pages && $total_pages > 0) $p = $total_pages;
// ĐÃ SỬA DẤU TOÁN HỌC: -
$offset = ($p - 1) * $limit;

// 5. TRUY VẤN LẤY DỮ LIỆU ĐÃ PHÂN TRANG
// ĐÃ SỬA TÊN BẢNG THÀNH CHỮ THƯỜNG
$query = "SELECT dh.MaDH, dh.TongTien, dh.TrangThai, dh.NgayDat, dh.DiaChiGiaoHang, 
                 nd_mua.HoTen as TenKhachHang, nd_mua.SoDienThoai as SDTKhachHang,
                 ns.TenNS, ctdh.SoLuong, ns.DonViTinh, 
                 nd_ban.HoTen as TenChuVuon, nd_ban.MaND as MaChuVuon, nd_ban.SoDienThoai as SDTChuVuon,
                 IFNULL(dm.HoaHong, 3) as PhanTramHoaHong 
          FROM donhang dh
          JOIN nguoidung nd_mua ON dh.MaNguoiMua = nd_mua.MaND
          JOIN chitietdonhang ctdh ON dh.MaDH = ctdh.MaDH
          JOIN nongsan ns ON ctdh.MaNS = ns.MaNS
          JOIN nguoidung nd_ban ON ns.MaNongDan = nd_ban.MaND
          LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
          $where_sql 
          ORDER BY dh.MaDH DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
// Bind các tham số bộ lọc
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
// Bind LIMIT và OFFSET phải là số nguyên (PARAM_INT)
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$danh_sach_don = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Chuẩn bị chuỗi URL cho các nút phân trang giữ nguyên bộ lọc
$url_params = "page=all_orders";
if($filter_nha_vuon != '') $url_params .= "&nha_vuon=".urlencode($filter_nha_vuon);
if($filter_trang_thai != '') $url_params .= "&trang_thai=".urlencode($filter_trang_thai);
if($filter_thang != '') $url_params .= "&thang=".urlencode($filter_thang);

// Hàm tính số ngày trôi qua so với hiện tại
function soNgayQua($ngay_dat) {
    $now = new DateTime();
    $date_ordered = new DateTime($ngay_dat);
    $interval = $now->diff($date_ordered);
    return $interval->days;
}
?>

<style>
    .filter-card { background: #ffffff; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
    .table-container { background: #ffffff; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
    .table th { color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px; border-bottom: 2px solid #f1f5f9; padding-bottom: 1rem; }
    .table td { vertical-align: middle; border-bottom: 1px solid #f1f5f9; padding: 1.25rem 0.5rem; }
    .badge-status { font-weight: 600; padding: 0.5em 1em; border-radius: 50px; font-size: 0.8rem; }
    .form-select-custom { background-color: #f8fafc; border: 1px solid #e2e8f0; font-weight: 500; color: #334155; }
    .form-select-custom:focus { border-color: #10b981; box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25); }
    
    @keyframes blinkWarning { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
    .warning-blink { animation: blinkWarning 1.5s infinite; }
    
    /* CSS PHÂN TRANG */
    .pagination .page-link { color: #10b981; border: none; font-weight: 600; background-color: transparent; }
    .pagination .page-item.active .page-link { background-color: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
    .pagination .page-link:hover { background-color: rgba(16, 185, 129, 0.1); color: #059669; }
    .pagination .page-item.disabled .page-link { color: #94a3b8; background: transparent; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0 text-dark">Theo Dõi Đơn Hàng Toàn Hệ Thống</h2>
    <div class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill border border-success border-opacity-25">
        Tổng: <b><?= number_format($total_records) ?></b> đơn hàng
    </div>
</div>

<!-- THANH CÔNG CỤ LỌC (FILTER) -->
<div class="filter-card animate-fade-up">
    <!-- Action trỏ về admin_dashboard.php và truyền biến page=all_orders để không bị văng trang -->
    <form method="GET" action="admin_dashboard.php" class="row g-3 align-items-end">
        <input type="hidden" name="page" value="all_orders">
        
        <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Tháng / Năm</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i data-lucide="calendar" style="width: 18px; color: #64748b;"></i></span>
                <select name="thang" class="form-select form-select-custom border-start-0 ps-0">
                    <option value="">Tất cả thời gian</option>
                    <?php
foreach ($danh_sach_thang as $thang): ?>
                        <option value="<?= $thang ?>" <?= $filter_thang === $thang ? 'selected' : '' ?>>
                            <?= "Tháng " . explode('-', $thang)[1] . "/" . explode('-', $thang)[0] ?>
                        </option>
                    <?php
endforeach; ?>
                </select>
            </div>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Nhà Vườn</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i data-lucide="store" style="width: 18px; color: #64748b;"></i></span>
                <select name="nha_vuon" class="form-select form-select-custom border-start-0 ps-0">
                    <option value="">Tất cả nhà vườn</option>
                    <?php
foreach ($danh_sach_nha_vuon as $nv): ?>
                        <option value="<?= $nv['MaND'] ?>" <?= $filter_nha_vuon == (string)$nv['MaND'] ? 'selected' : '' ?>>
                            Vườn: <?= htmlspecialchars($nv['HoTen']) ?>
                        </option>
                    <?php
endforeach; ?>
                </select>
            </div>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase mb-1">Trạng Thái</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i data-lucide="activity" style="width: 18px; color: #64748b;"></i></span>
                <select name="trang_thai" class="form-select form-select-custom border-start-0 ps-0">
                    <option value="">Tất cả trạng thái</option>
                    <option value="0" <?= $filter_trang_thai === '0' ? 'selected' : '' ?>>Chờ xác nhận</option>
                    <option value="1" <?= $filter_trang_thai === '1' ? 'selected' : '' ?>>Đang chuẩn bị</option>
                    <option value="2" <?= $filter_trang_thai === '2' ? 'selected' : '' ?>>Đang giao hàng</option>
                    <option value="5" <?= $filter_trang_thai === '5' ? 'selected' : '' ?>>Khách chờ nhận (Gần tới)</option>
                    <option value="3" <?= $filter_trang_thai === '3' ? 'selected' : '' ?>>Đã hoàn thành</option>
                    <option value="4" <?= $filter_trang_thai === '4' ? 'selected' : '' ?>>Đã hủy</option>
                </select>
            </div>
        </div>

        <div class="col-md-3">
            <button type="submit" class="btn btn-success w-100 fw-bold rounded-3 shadow-sm" style="background: #10b981; border: none; padding: 0.6rem 1rem;">
                <i data-lucide="filter" style="width: 18px;" class="me-1 mb-1 d-inline"></i> Lọc Kết Quả
            </button>
        </div>
    </form>
</div>

<!-- BẢNG DANH SÁCH ĐƠN HÀNG -->
<div class="table-container animate-fade-up" style="animation-delay: 0.1s;">
    <?php
if (count($danh_sach_don) > 0): ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width: 8%;">Mã ĐH</th>
                    <th style="width: 20%;">Khách Hàng</th>
                    <th style="width: 25%;">Sản Phẩm & Nhà Vườn</th>
                    <th style="width: 22%;">Tổng Đơn & Phí Sàn</th>
                    <th style="width: 25%; text-align: center;">Trạng Thái / Cảnh Báo</th>
                </tr>
            </thead>
            <tbody>
                <?php
foreach ($danh_sach_don as $don): 
                    // Tách SĐT từ chuỗi DiaChiGiaoHang nếu có
                    $sdt_hien_thi = $don['SDTKhachHang'];
                    $dia_chi_parts = explode(" | ", $don['DiaChiGiaoHang']);
                    if (count($dia_chi_parts) >= 3) {
                        $sdt_hien_thi = trim(str_replace('SĐT:', '', $dia_chi_parts[1]));
                    }
                    
                    // Tính thời gian trễ nải
                    $so_ngay_cho = soNgayQua($don['NgayDat']);
                    $canh_bao_tre = false;
                    // Bật cờ cảnh báo nếu đang chuẩn bị/giao/gần tới mà quá 3 ngày
                    if (in_array($don['TrangThai'], [1, 2, 5]) && $so_ngay_cho >= 3) {
                        $canh_bao_tre = true; 
                    }
                ?>
                <tr>
                    <td class="fw-bold text-success align-top pt-3">#<?= $don['MaDH'] ?></td>
                    
                    <td class="align-top pt-3">
                        <div class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;"><i data-lucide="user" style="width: 14px; color: #64748b;"></i></div>
                            <span class="text-truncate d-inline-block" style="max-width: 120px;" title="<?= htmlspecialchars($don['TenKhachHang']) ?>"><?= htmlspecialchars($don['TenKhachHang']) ?></span>
                        </div>
                        <div class="small text-muted d-flex align-items-center gap-2">
                            <i data-lucide="phone" style="width: 14px; margin-left: 5px;"></i> <?= htmlspecialchars($sdt_hien_thi) ?>
                        </div>
                    </td>
                    
                    <td class="align-top pt-3">
                        <div class="fw-bold text-dark mb-1">
                            <?= htmlspecialchars($don['TenNS']) ?> 
                            <span class="badge bg-light text-dark border border-secondary border-opacity-25 ms-1 fw-medium">
                                <?= floatval($don['SoLuong']) ?> x <?= htmlspecialchars($don['DonViTinh']) ?>
                            </span>
                        </div>
                        <div class="small text-muted d-flex align-items-center gap-1 mb-1">
                            <i data-lucide="store" style="width: 14px;"></i> Vườn: <?= htmlspecialchars($don['TenChuVuon']) ?>
                        </div>
                        
                        <!-- CHỨC NĂNG CẢNH BÁO GIỤC ĐƠN -->
                        <?php
if($canh_bao_tre): ?>
                            <a href="tel:<?= htmlspecialchars($don['SDTChuVuon']) ?>" class="badge bg-danger text-white text-decoration-none warning-blink px-2 py-1 mt-1 d-inline-block">
                                <i data-lucide="phone-call" style="width: 12px; margin-bottom: 1px;"></i> Gọi giục nhà vườn: <?= htmlspecialchars($don['SDTChuVuon']) ?>
                            </a>
                        <?php
endif; ?>
                    </td>
                    
                    <td class="align-top pt-3">
                        <div class="fw-bold fs-6 <?= $don['TrangThai'] == 4 ? 'text-muted text-decoration-line-through' : 'text-warning' ?> mb-1" style="color: #f59e0b !important;">
                            <?= number_format($don['TongTien'], 0, ',', '.') ?>đ
                        </div>
                        
                        <?php
if ($don['TrangThai'] == 4): ?>
                            <div class="small text-danger d-flex align-items-center gap-1">
                                <i data-lucide="x" style="width: 14px;"></i> Đơn hủy (Không thu phí)
                            </div>
                        <?php
else: 
                            $phi_san = $don['TongTien'] * ($don['PhanTramHoaHong'] / 100);
                        ?>
                            <div class="small text-success d-flex align-items-center gap-1">
                                <i data-lucide="trending-up" style="width: 14px;"></i> +<?= number_format($phi_san, 0, ',', '.') ?>đ (<?= floatval($don['PhanTramHoaHong']) ?>%)
                            </div>
                        <?php
endif; ?>
                        
                        <div class="small text-muted mt-1 opacity-75">
                            <?= date('d/m/Y H:i', strtotime($don['NgayDat'])) ?>
                        </div>
                    </td>
                    
                    <td class="align-top pt-3 text-center">
                        <?php
if ($don['TrangThai'] == 0): ?>
                            <span class="badge badge-status bg-warning bg-opacity-10 text-warning border border-warning border-opacity-50">Chờ Xác Nhận</span>
                        <?php
elseif ($don['TrangThai'] == 1): ?>
                            <span class="badge badge-status bg-info bg-opacity-10 text-info border border-info border-opacity-50 mb-1">Đang Chuẩn Bị</span>
                        <?php
elseif ($don['TrangThai'] == 2): ?>
                            <span class="badge badge-status bg-primary bg-opacity-10 text-primary border border-primary border-opacity-50 mb-1">Đang Giao Hàng</span>
                        <?php
elseif ($don['TrangThai'] == 5): ?>
                            <span class="badge badge-status bg-danger text-white border border-danger mb-1 shadow-sm"><i data-lucide="bell" style="width:12px;"></i> Khách Chuẩn Bị Nhận</span>
                        <?php
elseif ($don['TrangThai'] == 3): ?>
                            <span class="badge badge-status bg-success bg-opacity-10 text-success border border-success border-opacity-50">Đã Hoàn Thành</span>
                        <?php
elseif ($don['TrangThai'] == 4): ?>
                            <span class="badge badge-status bg-danger bg-opacity-10 text-danger border border-danger border-opacity-50">Đã Hủy</span>
                        <?php
endif; ?>
                        
                        <!-- HIỂN THỊ CẢNH BÁO QUÁ HẠN NẾU TREO > 3 NGÀY -->
                        <?php
if($canh_bao_tre): ?>
                            <div class="small text-danger fw-bold mt-2 warning-blink"><i data-lucide="alert-triangle" style="width: 14px;" class="mb-1"></i> Quá hạn <?= $so_ngay_cho ?> ngày!</div>
                        <?php
endif; ?>
                    </td>
                </tr>
                <?php
endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- GIAO DIỆN PHÂN TRANG CHO BẢNG ADMIN -->
    <?php
if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4 pt-3 border-top w-100">
            <ul class="pagination justify-content-end mb-0">
                <li class="page-item <?= ($p <= 1) ? 'disabled' : '' ?>">
                    <!-- ĐÃ SỬA: Dấu - -->
                    <a class="page-link rounded-pill px-4 me-2 shadow-sm" href="?<?= $url_params ?>&p=<?= $p - 1 ?>">Trước</a>
                </li>
                <?php
for($i = 1; $i <= $total_pages; $i++): ?>
                    <!-- Rút gọn trang nếu quá nhiều (chỉ hiển thị 5 trang gần nhất) -->
                    <!-- ĐÃ SỬA: Dấu - -->
                    <?php
if($i == 1 || $i == $total_pages || ($i >= $p - 2 && $i <= $p + 2)): ?>
                        <li class="page-item <?= ($p == $i) ? 'active' : '' ?>">
                            <a class="page-link rounded-circle mx-1 shadow-sm d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;" href="?<?= $url_params ?>&p=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <!-- ĐÃ SỬA: Dấu - -->
                    <?php
elseif($i == $p - 3 || $i == $p + 3): ?>
                        <li class="page-item disabled"><span class="page-link border-0">...</span></li>
                    <?php
endif; ?>
                <?php
endfor; ?>
                <li class="page-item <?= ($p >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link rounded-pill px-4 ms-2 shadow-sm" href="?<?= $url_params ?>&p=<?= $p + 1 ?>">Sau</a>
                </li>
            </ul>
        </nav>
    <?php
endif; ?>

    <?php
else: ?>
        <div class="text-center py-5">
            <div class="bg-light rounded-circle d-inline-flex p-4 mb-3">
                <i data-lucide="search-x" class="text-muted opacity-50" style="width: 48px; height: 48px;"></i>
            </div>
            <h5 class="text-secondary fw-bold">Không tìm thấy đơn hàng nào</h5>
            <p class="text-muted small">Thử thay đổi bộ lọc nhà vườn hoặc trạng thái xem sao.</p>
            <a href="?page=all_orders" class="btn btn-outline-secondary btn-sm rounded-pill mt-2">Xóa bộ lọc</a>
        </div>
    <?php
endif; ?>
</div>

<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
