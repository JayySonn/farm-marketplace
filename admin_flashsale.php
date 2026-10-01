<?php
$thong_bao_fs = "";
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$ma_fs = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ==================== XỬ LÝ DỮ LIỆU POST ====================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Thêm chương trình Flash Sale mới
    if (isset($_POST['add_campaign'])) {
        $ten_ct = trim($_POST['ten_chuong_trinh']);
        $bat_dau = $_POST['thoi_gian_bat_dau'];
        $ket_thuc = $_POST['thoi_gian_ket_thuc'];
        
        if (strtotime($bat_dau) >= strtotime($ket_thuc)) {
            $thong_bao_fs = "<div class='alert alert-danger'>Lỗi: Thời gian kết thúc phải sau thời gian bắt đầu!</div>";
        } else {
            $db->prepare("INSERT INTO FlashSale (TenChuongTrinh, ThoiGianBatDau, ThoiGianKetThuc, TrangThai) VALUES (?, ?, ?, 1)")->execute([$ten_ct, $bat_dau, $ket_thuc]);
            $thong_bao_fs = "<div class='alert alert-success'><i data-lucide='check-circle' class='d-inline me-1'></i> Đã tạo chương trình Flash Sale thành công!</div>";
        }
    }
    
    // 2. Thêm sản phẩm vào Flash Sale
    elseif (isset($_POST['add_product_fs'])) {
        $ma_ns = $_POST['ma_ns'];
        $gia_fs = intval($_POST['gia_fs']);
        $sl_km = intval($_POST['sl_km']);
        
        try {
            $db->prepare("INSERT INTO ChiTietFlashSale (MaFS, MaNS, GiaFlashSale, SoLuongKhuyenMai, DaBan) VALUES (?, ?, ?, ?, 0)")->execute([$ma_fs, $ma_ns, $gia_fs, $sl_km]);
            $thong_bao_fs = "<div class='alert alert-success'>Đã thêm sản phẩm vào chương trình Sale!</div>";
        } catch (PDOException $e) {
            $thong_bao_fs = "<div class='alert alert-warning'>Sản phẩm này đã có trong danh sách Sale hoặc lỗi hệ thống.</div>";
        }
    }
}

// ==================== XỬ LÝ DỮ LIỆU GET ====================
if ($action == 'delete_fs') {
    $db->prepare("DELETE FROM FlashSale WHERE MaFS = ?")->execute([$ma_fs]);
    echo "<script>window.location.href='?page=flashsale';</script>"; exit;
} elseif ($action == 'toggle_fs') {
    $db->prepare("UPDATE FlashSale SET TrangThai = ABS(TrangThai - 1) WHERE MaFS = ?")->execute([$ma_fs]);
    echo "<script>window.location.href='?page=flashsale';</script>"; exit;
} elseif ($action == 'remove_item' && isset($_GET['ma_ns'])) {
    $db->prepare("DELETE FROM ChiTietFlashSale WHERE MaFS = ? AND MaNS = ?")->execute([$ma_fs, $_GET['ma_ns']]);
    echo "<script>window.location.href='?page=flashsale&action=manage&id={$ma_fs}';</script>"; exit;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0 text-dark">
        <i data-lucide="zap" class="text-warning mb-1 me-2" style="width: 32px; height: 32px; fill: #f59e0b;"></i>Flash Sale Toàn Sàn
    </h2>
    <div class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill border border-danger border-opacity-25">
        Quỹ Trợ Giá: <b>Sàn Bù Lỗ Giá Flash Sale</b>
    </div>
</div>

<?= $thong_bao_fs ?>

<?php if ($action == 'list'): ?>
    <!-- MÀN HÌNH 1: QUẢN LÝ CÁC CHƯƠNG TRÌNH FLASH SALE -->
    <div class="row g-4">
        <!-- Cột Form tạo mới -->
        <div class="col-xl-4 col-lg-5">
            <div class="bg-white border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-4">Tạo Khung Giờ Sale</h5>
                <form action="?page=flashsale" method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Tên chương trình</label>
                        <input type="text" name="ten_chuong_trinh" class="form-control" placeholder="VD: Siêu Sale Giữa Đêm..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Thời gian bắt đầu</label>
                        <input type="datetime-local" name="thoi_gian_bat_dau" class="form-control" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted text-uppercase">Thời gian kết thúc</label>
                        <input type="datetime-local" name="thoi_gian_ket_thuc" class="form-control" required>
                    </div>
                    <button type="submit" name="add_campaign" class="btn btn-warning w-100 fw-bold rounded-pill py-2 shadow-sm text-dark">
                        <i data-lucide="plus-circle" style="width: 18px;" class="me-1 mb-1 d-inline"></i> Tạo Chương Trình
                    </button>
                </form>
            </div>
        </div>

        <!-- Cột Danh sách chương trình -->
        <div class="col-xl-8 col-lg-7">
            <div class="bg-white border-0 shadow-sm rounded-4 p-4 h-100 table-responsive">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-4">Danh Sách Flash Sale</h5>
                <?php 
                $campaigns = $db->query("SELECT * FROM FlashSale ORDER BY TrangThai DESC, ThoiGianKetThuc DESC")->fetchAll(PDO::FETCH_ASSOC);
                if (count($campaigns) > 0): 
                ?>
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-muted">Tên CT</th>
                            <th class="small text-muted">Khung Giờ</th>
                            <th class="small text-muted text-center">Trạng Thái</th>
                            <th class="small text-muted text-end">Cài Đặt SP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($campaigns as $cp): 
                            $now = time();
                            $start = strtotime($cp['ThoiGianBatDau']);
                            $end = strtotime($cp['ThoiGianKetThuc']);
                            $is_running = ($now >= $start && $now <= $end && $cp['TrangThai'] == 1);
                            $is_ended = ($now > $end);
                        ?>
                        <tr>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($cp['TenChuongTrinh']) ?></td>
                            <td class="small">
                                <span class="text-success"><?= date('d/m H:i', $start) ?></span> - 
                                <span class="text-danger"><?= date('d/m H:i', $end) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($cp['TrangThai'] == 0): ?>
                                    <span class="badge bg-secondary px-3 py-1 rounded-pill">Đã tắt</span>
                                <?php elseif ($is_ended): ?>
                                    <span class="badge bg-danger px-3 py-1 rounded-pill">Kết thúc</span>
                                <?php elseif ($is_running): ?>
                                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill shadow-sm">Đang cháy 🔥</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark px-3 py-1 rounded-pill">Sắp diễn ra</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="?page=flashsale&action=manage&id=<?= $cp['MaFS'] ?>" class="btn btn-sm btn-primary rounded-3 fw-bold px-3">
                                    Thêm SP
                                </a>
                                <a href="?page=flashsale&action=toggle_fs&id=<?= $cp['MaFS'] ?>" class="btn btn-sm <?= $cp['TrangThai'] == 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> rounded-3 ms-1">
                                    <i data-lucide="<?= $cp['TrangThai'] == 1 ? 'lock' : 'unlock' ?>" style="width: 16px;"></i>
                                </a>
                                <a href="?page=flashsale&action=delete_fs&id=<?= $cp['MaFS'] ?>" class="btn btn-sm btn-outline-danger rounded-3 ms-1" onclick="return confirm('Xóa CT này sẽ xóa luôn các SP đang sale bên trong. Tiếp tục?');">
                                    <i data-lucide="trash-2" style="width: 16px;"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i data-lucide="zap-off" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-muted fw-bold">Chưa có chương trình Flash Sale nào.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php else: // MÀN HÌNH 2: QUẢN LÝ SẢN PHẨM TRONG FLASH SALE CỤ THỂ ?>
    
    <?php 
    // Lấy thông tin CT
    $stmt_cp = $db->prepare("SELECT * FROM FlashSale WHERE MaFS = ?");
    $stmt_cp->execute([$ma_fs]);
    $campaign = $stmt_cp->fetch();
    
    // Lấy DS SP đang có trong CT này
    $stmt_items = $db->prepare("SELECT ct.*, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.HinhAnh, nd.HoTen as TenChuVuon
                                FROM ChiTietFlashSale ct 
                                JOIN NongSan ns ON ct.MaNS = ns.MaNS 
                                JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND
                                WHERE ct.MaFS = ?");
    $stmt_items->execute([$ma_fs]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

    // Lấy DS toàn bộ Nông sản (đã duyệt) để Admin chọn đưa vào Sale
    $all_products = $db->query("SELECT MaNS, TenNS, GiaBan, DonViTinh FROM NongSan WHERE TrangThaiDuyet = 1")->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div class="mb-3">
        <a href="?page=flashsale" class="btn btn-outline-secondary rounded-pill px-4 small fw-bold">
            <i data-lucide="arrow-left" style="width: 16px;" class="me-1 mb-1 d-inline"></i> Quay lại Danh sách
        </a>
    </div>

    <div class="row g-4">
        <!-- FORM THÊM SẢN PHẨM VÀO SALE -->
        <div class="col-lg-4">
            <div class="bg-white border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 20px;">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-4 text-truncate">SP Sale: <?= htmlspecialchars($campaign['TenChuongTrinh']) ?></h5>
                
                <form action="?page=flashsale&action=manage&id=<?= $ma_fs ?>" method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Chọn Nông Sản Đưa Lên Sàn Sale</label>
                        <select name="ma_ns" class="form-select fw-medium" id="select_ns" onchange="capNhatGiaGoc()" required>
                            <option value="">-- Chọn sản phẩm --</option>
                            <?php foreach($all_products as $p): ?>
                                <option value="<?= $p['MaNS'] ?>" data-price="<?= $p['GiaBan'] ?>" data-unit="<?= $p['DonViTinh'] ?>">
                                    <?= htmlspecialchars($p['TenNS']) ?> (Gốc: <?= number_format($p['GiaBan'],0,',','.') ?>đ)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-muted fw-bold">Giá gốc chủ vườn thu:</span>
                            <span class="fw-bold text-dark" id="hien_thi_gia_goc">0đ</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="small text-danger fw-bold">Sàn bù lỗ dự kiến:</span>
                            <span class="fw-bold text-danger" id="hien_thi_bu_lo">0đ/SP</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-danger">Giá Giao Khách (Giá Flash Sale)</label>
                        <div class="input-group">
                            <input type="number" name="gia_fs" id="input_gia_fs" class="form-control border-danger border-opacity-50 text-danger fw-bold fs-5" placeholder="VD: 5000" oninput="capNhatGiaGoc()" required>
                            <span class="input-group-text bg-danger bg-opacity-10 text-danger border-danger border-opacity-50">VNĐ</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Giới Hạn Số Lượng Bán Giá Sốc</label>
                        <input type="number" name="sl_km" class="form-control" placeholder="VD: 20 (chỉ trợ giá 20 lượt)" required>
                    </div>

                    <button type="submit" name="add_product_fs" class="btn btn-danger w-100 fw-bold rounded-pill py-2 shadow-sm">
                        <i data-lucide="plus" style="width: 18px;" class="me-1 mb-1 d-inline"></i> Đưa SP Vào Flash Sale
                    </button>
                </form>
            </div>
        </div>

        <!-- DANH SÁCH SẢN PHẨM ĐANG SALE -->
        <div class="col-lg-8">
            <div class="bg-white border-0 shadow-sm rounded-4 p-4 h-100 table-responsive">
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-4">Các Nông Sản Đang Tham Gia</h5>
                
                <?php if(count($items) > 0): ?>
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-muted">Sản Phẩm</th>
                            <th class="small text-muted">So Sánh Giá</th>
                            <th class="small text-muted text-center">Tiến Độ Bán</th>
                            <th class="small text-muted text-end">Bỏ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($items as $it): 
                            $tien_bu_lo = $it['GiaBan'] - $it['GiaFlashSale'];
                            $phan_tram = round(($tien_bu_lo / $it['GiaBan']) * 100);
                            $tien_do = ($it['DaBan'] / $it['SoLuongKhuyenMai']) * 100;
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= htmlspecialchars($it['HinhAnh']) ?>" class="rounded-3 object-fit-cover" style="width: 48px; height: 48px;">
                                    <div>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($it['TenNS']) ?></div>
                                        <div class="small text-muted"><i data-lucide="store" style="width: 12px;"></i> <?= htmlspecialchars($it['TenChuVuon']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-danger fs-5 d-flex align-items-center gap-2">
                                    <?= number_format($it['GiaFlashSale'], 0, ',', '.') ?>đ 
                                    <span class="badge bg-danger rounded-pill" style="font-size: 0.7rem;">-<?= $phan_tram ?>%</span>
                                </div>
                                <div class="small text-muted text-decoration-line-through mt-1">Gốc: <?= number_format($it['GiaBan'], 0, ',', '.') ?>đ / <?= $it['DonViTinh'] ?></div>
                                <div class="small fw-medium text-warning mt-1"><i data-lucide="coins" style="width: 14px; margin-bottom: 2px;"></i> Sàn bù: <?= number_format($tien_bu_lo, 0, ',', '.') ?>đ</div>
                            </td>
                            <td class="text-center" style="min-width: 120px;">
                                <div class="small fw-bold text-dark mb-1"><?= $it['DaBan'] ?> / <?= $it['SoLuongKhuyenMai'] ?></div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-danger" style="width: <?= $tien_do ?>%;"></div>
                                </div>
                            </td>
                            <td class="text-end">
                                <a href="?page=flashsale&action=remove_item&id=<?= $ma_fs ?>&ma_ns=<?= $it['MaNS'] ?>" 
                                   class="btn btn-sm btn-outline-danger rounded-circle p-2" title="Xóa khỏi Flash Sale"
                                   onclick="return confirm('Chắc chắn bỏ sản phẩm này khỏi Flash Sale?');">
                                   <i data-lucide="x" style="width: 16px; height: 16px; margin-top: -2px;"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i data-lucide="package-open" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-muted fw-bold">Chưa chọn sản phẩm nào cho đợt Sale này.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Script giúp tính toán tiền Sàn bù lỗ hiển thị ngay khi Admin gõ giá Flash Sale
        function capNhatGiaGoc() {
            let select = document.getElementById("select_ns");
            let giaFsInput = document.getElementById("input_gia_fs");
            
            if(select.selectedIndex > 0) {
                let option = select.options[select.selectedIndex];
                let giaGoc = parseFloat(option.getAttribute("data-price"));
                let giaFS = parseFloat(giaFsInput.value) || 0;
                let buLo = giaGoc - giaFS;
                
                document.getElementById("hien_thi_gia_goc").innerText = new Intl.NumberFormat('vi-VN').format(giaGoc) + "đ";
                
                if (buLo > 0 && giaFS > 0) {
                    document.getElementById("hien_thi_bu_lo").innerText = "+" + new Intl.NumberFormat('vi-VN').format(buLo) + "đ";
                } else if (giaFS >= giaGoc) {
                    document.getElementById("hien_thi_bu_lo").innerText = "0đ (Giá FS lớn hơn giá gốc)";
                } else {
                    document.getElementById("hien_thi_bu_lo").innerText = "Chờ nhập giá FS";
                }
            } else {
                document.getElementById("hien_thi_gia_goc").innerText = "0đ";
                document.getElementById("hien_thi_bu_lo").innerText = "0đ";
            }
        }
    </script>
<?php endif; ?>