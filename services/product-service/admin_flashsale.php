<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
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
            // ĐÃ SỬA: FlashSale -> flashsale
            $db->prepare("INSERT INTO flashsale (TenChuongTrinh, ThoiGianBatDau, ThoiGianKetThuc, TrangThai) VALUES (?, ?, ?, 1)")->execute([$ten_ct, $bat_dau, $ket_thuc]);
            $thong_bao_fs = "<div class='alert alert-success'><i data-lucide='check-circle' class='d-inline me-1'></i> Đã tạo chương trình Flash Sale thành công!</div>";
        }
    }
    
    // 2. Thêm sản phẩm vào Flash Sale (ĐÃ NÂNG CẤP HỖ TRỢ BỘ LỌC GIÁ)
    elseif (isset($_POST['add_product_fs'])) {
        $gia_fs = intval($_POST['gia_fs']);
        $sl_km = intval($_POST['sl_km']);
        $loai_them = $_POST['loai_them']; // Lấy chế độ Single (Lẻ) hay Batch (Hàng loạt)

        $added_count = 0;
        $skipped_price_count = 0; // Biến đếm số lượng SP bị bỏ qua do giá thấp

        if ($loai_them == 'single' && !empty($_POST['ma_ns'])) {
            try {
                // Kiểm tra giá gốc trước khi thêm (Cho chế độ lẻ)
                // ĐÃ SỬA: NongSan -> nongsan
                $stmt_check = $db->prepare("SELECT GiaBan FROM nongsan WHERE MaNS = ?");
                $stmt_check->execute([$_POST['ma_ns']]);
                $sp = $stmt_check->fetch();
                
                if ($sp && $sp['GiaBan'] <= $gia_fs) {
                    $thong_bao_fs = "<div class='alert alert-danger'>Lỗi: Giá Flash Sale (" . number_format($gia_fs, 0, ',', '.') . "đ) phải nhỏ hơn giá gốc của sản phẩm (" . number_format($sp['GiaBan'], 0, ',', '.') . "đ)!</div>";
                } else {
                    // ĐÃ SỬA: ChiTietFlashSale -> chitietflashsale
                    $db->prepare("INSERT INTO chitietflashsale (MaFS, MaNS, GiaFlashSale, SoLuongKhuyenMai, DaBan) VALUES (?, ?, ?, ?, 0)")->execute([$ma_fs, $_POST['ma_ns'], $gia_fs, $sl_km]);
                    $thong_bao_fs = "<div class='alert alert-success'>Đã thêm 1 sản phẩm vào chương trình Sale!</div>";
                }
            } catch (PDOException $e) {
                $thong_bao_fs = "<div class='alert alert-warning'>Sản phẩm này đã có trong danh sách Sale.</div>";
            }
        } elseif ($loai_them == 'batch' && !empty($_POST['ma_ns_arr'])) {
            // Lặp qua mảng các ID sản phẩm được tick
            foreach ($_POST['ma_ns_arr'] as $ma_ns) {
                try {
                    // ĐÃ SỬA: NongSan -> nongsan
                    $stmt_check = $db->prepare("SELECT GiaBan FROM nongsan WHERE MaNS = ?");
                    $stmt_check->execute([$ma_ns]);
                    $sp = $stmt_check->fetch();
                    
                    if ($sp && $sp['GiaBan'] > $gia_fs) {
                        // Chỉ thêm nếu giá gốc lớn hơn giá Flash Sale
                        // ĐÃ SỬA: ChiTietFlashSale -> chitietflashsale
                        $db->prepare("INSERT INTO chitietflashsale (MaFS, MaNS, GiaFlashSale, SoLuongKhuyenMai, DaBan) VALUES (?, ?, ?, ?, 0)")->execute([$ma_fs, $ma_ns, $gia_fs, $sl_km]);
                        $added_count++;
                    } else {
                        // Bỏ qua nếu giá gốc nhỏ hơn hoặc bằng giá Flash Sale
                        $skipped_price_count++;
                    }
                } catch (PDOException $e) {
                    // Nếu lỗi (do trùng lặp) thì bỏ qua sản phẩm đó, insert tiếp sản phẩm khác
                }
            }
            
            if ($added_count > 0) {
                $msg = "Đã thêm hàng loạt $added_count sản phẩm vào Sale!";
                if ($skipped_price_count > 0) {
                    $msg .= "<br><small class='fw-medium'>(Hệ thống đã tự động bỏ qua $skipped_price_count sản phẩm do giá gốc thấp hơn hoặc bằng mức giá Sale " . number_format($gia_fs, 0, ',', '.') . "đ)</small>";
                }
                $thong_bao_fs = "<div class='alert alert-success'>$msg</div>";
            } else {
                if ($skipped_price_count > 0) {
                    $thong_bao_fs = "<div class='alert alert-danger'>Không có sản phẩm nào được thêm! (Do giá gốc của các sản phẩm bạn chọn đều thấp hơn hoặc bằng mức giá Sale " . number_format($gia_fs, 0, ',', '.') . "đ).</div>";
                } else {
                    $thong_bao_fs = "<div class='alert alert-warning'>Các sản phẩm bạn chọn đều đã tồn tại trong đợt Sale này.</div>";
                }
            }
        } else {
            $thong_bao_fs = "<div class='alert alert-warning'>Vui lòng chọn ít nhất 1 sản phẩm!</div>";
        }
    }
}

// ==================== XỬ LÝ DỮ LIỆU GET ====================
if ($action == 'delete_fs') {
    $db->prepare("DELETE FROM flashsale WHERE MaFS = ?")->execute([$ma_fs]);
    echo "<script>window.location.href='?page=flashsale';</script>"; exit;
} elseif ($action == 'toggle_fs') {
    $db->prepare("UPDATE flashsale SET TrangThai = ABS(TrangThai - 1) WHERE MaFS = ?")->execute([$ma_fs]);
    echo "<script>window.location.href='?page=flashsale';</script>"; exit;
} elseif ($action == 'remove_item' && isset($_GET['ma_ns'])) {
    $db->prepare("DELETE FROM chitietflashsale WHERE MaFS = ? AND MaNS = ?")->execute([$ma_fs, $_GET['ma_ns']]);
    echo "<script>window.location.href='?page=flashsale&action=manage&id={$ma_fs}';</script>"; exit;
}
?>

<style>
    /* CSS Menu xổ xuống */
    .folder-header { transition: background 0.2s; }
    .folder-header:hover { background-color: #e2e8f0 !important; }
    .product-item { transition: all 0.2s; }
    .product-item:hover { background-color: #f1f5f9; color: #10b981; padding-left: 0.75rem !important; }
    /* Thanh cuộn mượt */
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0 text-dark">
        <i data-lucide="zap" class="text-warning mb-1 me-2" style="width: 32px; height: 32px; fill: #f59e0b;"></i>Flash Sale Toàn Sàn
    </h2>
    <div class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill border border-danger border-opacity-25">
        Quỹ Trợ Giá: <b>Sàn Bù Lỗ Giá Flash Sale</b>
    </div>
</div>

<?= $thong_bao_fs ?>

<?php
if ($action == 'list'): ?>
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
                // ĐÃ SỬA: FlashSale -> flashsale
                $campaigns = $db->query("SELECT * FROM flashsale ORDER BY TrangThai DESC, ThoiGianKetThuc DESC")->fetchAll(PDO::FETCH_ASSOC);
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
                        <?php
foreach($campaigns as $cp): 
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
                                <?php
if ($cp['TrangThai'] == 0): ?>
                                    <span class="badge bg-secondary px-3 py-1 rounded-pill">Đã tắt</span>
                                <?php
elseif ($is_ended): ?>
                                    <span class="badge bg-danger px-3 py-1 rounded-pill">Kết thúc</span>
                                <?php
elseif ($is_running): ?>
                                    <span class="badge bg-warning text-dark px-3 py-1 rounded-pill shadow-sm">Đang cháy 🔥</span>
                                <?php
else: ?>
                                    <span class="badge bg-info text-dark px-3 py-1 rounded-pill">Sắp diễn ra</span>
                                <?php
endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="?page=flashsale&action=manage&id=<?= $cp['MaFS'] ?>" class="btn btn-sm btn-primary rounded-3 fw-bold px-3">
                                    Thêm SP
                                </a>
                                <a href="?page=flashsale&action=toggle_fs&id=<?= $cp['MaFS'] ?>" class="btn btn-sm <?= $cp['TrangThai'] == 1 ? 'btn-outline-warning' : 'btn-outline-success' ?> rounded-3 ms-1">
                                    <i data-lucide="<?= $cp['TrangThai'] == 1 ? 'lock' : 'unlock' ?>" style="width: 16px;"></i>
                                </a>
                                <a href="?page=flashsale&action=delete_fs&id=<?= $cp['MaFS'] ?>" class="btn btn-sm btn-outline-danger rounded-3 ms-1" onclick="return confirm('Xóa CT này sẽ xóa luôn các SP đang sale. Tiếp tục?');">
                                    <i data-lucide="trash-2" style="width: 16px;"></i>
                                </a>
                            </td>
                        </tr>
                        <?php
endforeach; ?>
                    </tbody>
                </table>
                <?php
else: ?>
                    <div class="text-center py-5">
                        <i data-lucide="zap-off" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-muted fw-bold">Chưa có chương trình Flash Sale nào.</p>
                    </div>
                <?php
endif; ?>
            </div>
        </div>
    </div>

<?php
else: // MÀN HÌNH 2: QUẢN LÝ SẢN PHẨM TRONG FLASH SALE CỤ THỂ ?>
    
    <?php
    // ĐÃ SỬA: FlashSale -> flashsale
    $stmt_cp = $db->prepare("SELECT * FROM flashsale WHERE MaFS = ?");
    $stmt_cp->execute([$ma_fs]);
    $campaign = $stmt_cp->fetch();
    
    // ĐÃ SỬA: ChiTietFlashSale -> chitietflashsale, NongSan -> nongsan, NguoiDung -> nguoidung
    $stmt_items = $db->prepare("SELECT ct.*, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.HinhAnh, nd.HoTen as TenChuVuon
                                FROM chitietflashsale ct 
                                JOIN nongsan ns ON ct.MaNS = ns.MaNS 
                                JOIN nguoidung nd ON ns.MaNongDan = nd.MaND
                                WHERE ct.MaFS = ?");
    $stmt_items->execute([$ma_fs]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

    // ĐÃ SỬA: NguoiDung -> nguoidung, NongSan -> nongsan
    $sql_chuvuon = "SELECT DISTINCT nd.MaND, nd.HoTen, nd.TenVuon 
                    FROM nguoidung nd 
                    JOIN nongsan ns ON nd.MaND = ns.MaNongDan 
                    WHERE ns.TrangThaiDuyet = 1 AND nd.VaiTro = 2";
    $ds_chuvuon = $db->query($sql_chuvuon)->fetchAll(PDO::FETCH_ASSOC);

    // ĐÃ SỬA: NongSan -> nongsan, DanhMuc -> danhmuc
    $sql_sanpham = "SELECT ns.MaNS, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.MaNongDan, dm.TenDM 
                    FROM nongsan ns 
                    LEFT JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
                    WHERE ns.TrangThaiDuyet = 1";
    $all_sanpham = $db->query($sql_sanpham)->fetchAll(PDO::FETCH_ASSOC);

    $js_sanpham_data = [];
    foreach ($all_sanpham as $sp) {
        $ma_cv = $sp['MaNongDan'];
        $ten_dm = $sp['TenDM'] ?: 'Chưa phân loại';
        if (!isset($js_sanpham_data[$ma_cv])) $js_sanpham_data[$ma_cv] = [];
        if (!isset($js_sanpham_data[$ma_cv][$ten_dm])) $js_sanpham_data[$ma_cv][$ten_dm] = [];
        $js_sanpham_data[$ma_cv][$ten_dm][] = [
            'id' => $sp['MaNS'], 'ten' => $sp['TenNS'], 'gia' => $sp['GiaBan'], 'dvt' => $sp['DonViTinh']
        ];
    }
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
                <h5 class="fw-bold text-dark border-bottom pb-3 mb-3 text-truncate">SP Sale: <?= htmlspecialchars($campaign['TenChuongTrinh'] ?? '') ?></h5>
                
                <form action="?page=flashsale&action=manage&id=<?= $ma_fs ?>" method="POST">
                    
                    <!-- BỘ NÚT CHỌN CHẾ ĐỘ THÊM -->
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="loai_them" id="modeSingle" value="single" checked onchange="toggleMode()">
                        <label class="btn btn-outline-danger small fw-bold py-2" for="modeSingle">
                            <i data-lucide="mouse-pointer-click" style="width:16px;" class="d-inline mb-1"></i> Chọn Lẻ 1 Món
                        </label>
                        
                        <input type="radio" class="btn-check" name="loai_them" id="modeBatch" value="batch" onchange="toggleMode()">
                        <label class="btn btn-outline-danger small fw-bold py-2" for="modeBatch">
                            <i data-lucide="copy-check" style="width:16px;" class="d-inline mb-1"></i> Thêm Hàng Loạt
                        </label>
                    </div>

                    <!-- CHỌN CHỦ VƯỜN (Chung cho cả 2 chế độ) -->
                    <div class="mb-3">
                        <select id="select_cv" class="form-select fw-medium border-secondary text-dark" required>
                            <option value="" disabled selected>-- Chọn Chủ Vườn / Hợp Tác Xã --</option>
                            <?php
foreach ($ds_chuvuon as $cv): ?>
                                <option value="<?= $cv['MaND'] ?>">
                                    <?= htmlspecialchars($cv['TenVuon'] ?: $cv['HoTen']) ?> (<?= htmlspecialchars($cv['HoTen']) ?>)
                                </option>
                            <?php
endforeach; ?>
                        </select>
                    </div>

                    <!-- KHU VỰC: CHỌN LẺ 1 MÓN -->
                    <div id="wrapSingle">
                        <div class="mb-3 position-relative">
                            <button class="form-select fw-medium border-secondary text-dark text-start d-flex justify-content-between align-items-center" type="button" id="btnSelectNs" data-bs-toggle="dropdown" data-bs-auto-close="outside" disabled>
                                <span class="text-truncate" id="btnSelectNsText">-- Vui lòng chọn Chủ vườn trước --</span>
                            </button>
                            <div class="dropdown-menu w-100 shadow rounded-3 border-0 p-2 custom-scrollbar" id="dropdownNsList" style="max-height: 350px; overflow-y: auto;">
                                <!-- Dữ liệu sẽ được JS đổ vào đây -->
                            </div>
                            <!-- Input ẩn tàng hình -->
                            <input type="text" name="ma_ns" id="input_ma_ns" style="opacity:0; position:absolute; z-index:-1; width:0; height:0;" required>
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
                    </div>

                    <!-- KHU VỰC: THÊM HÀNG LOẠT -->
                    <div id="wrapBatch" class="d-none">
                        <div class="mb-2">
                            <select id="select_dm" class="form-select border-secondary fw-medium bg-light" onchange="renderCheckboxes()" disabled>
                                <option value="">-- Vui lòng chọn Chủ vườn trước --</option>
                            </select>
                        </div>
                        
                        <div class="border rounded-3 p-2 bg-light custom-scrollbar mb-3" style="max-height: 180px; overflow-y: auto;" id="checkboxContainer">
                            <div class="text-center small text-muted my-4"><i data-lucide="list" style="width: 20px; opacity:0.5;"></i><br>Danh sách sản phẩm sẽ hiện ở đây</div>
                        </div>

                        <div class="alert alert-info py-2 small mb-3 border-0 bg-info bg-opacity-10 text-primary">
                            <i data-lucide="info" style="width: 14px; margin-top:-2px;" class="d-inline"></i> 
                            Bạn có thể <b>bỏ tick</b> các SP giá cao.<br>
                            Mức Giá Sale & Số Lượng bên dưới sẽ áp dụng chung cho tất cả SP đang được tick.
                        </div>
                    </div>

                    <!-- CHUNG: GIÁ VÀ SỐ LƯỢNG -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-danger">Giá Giao Khách (Giá Flash Sale)</label>
                        <div class="input-group">
                            <input type="number" name="gia_fs" id="input_gia_fs" class="form-control border-danger border-opacity-50 text-danger fw-bold fs-5" placeholder="VD: 5000" min="1" oninput="capNhatGiaGoc()" required>
                            <span class="input-group-text bg-danger bg-opacity-10 text-danger border-danger border-opacity-50">VNĐ</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Giới Hạn Số Lượng Bán Mỗi Loại</label>
                        <input type="number" name="sl_km" class="form-control border-secondary" placeholder="VD: 20" min="1" oninput="this.value = Math.abs(this.value) > 0 ? Math.abs(this.value) : 1;" required>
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
                
                <?php
if(count($items) > 0): ?>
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
                        <?php
foreach($items as $it):
                            $tien_bu_lo = $it['GiaBan'] - $it['GiaFlashSale'];
                            $phan_tram = $it['GiaBan'] > 0 ? round(($tien_bu_lo / $it['GiaBan']) * 100) : 0;
                            $tien_do = $it['SoLuongKhuyenMai'] > 0 ? ($it['DaBan'] / $it['SoLuongKhuyenMai']) * 100 : 0;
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
                                <div class="small fw-bold text-dark mb-1"><?= $it['DaBan'] ?> / <?=$it['SoLuongKhuyenMai'] ?></div>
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
                        <?php
endforeach; ?>
                    </tbody>
                </table>
                <?php
else: ?>
                    <div class="text-center py-5">
                        <i data-lucide="package-open" class="text-muted opacity-25 mb-3" style="width: 48px; height: 48px;"></i>
                        <p class="text-muted fw-bold">Chưa chọn sản phẩm nào cho đợt Sale này.</p>
                    </div>
                <?php
endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        const spData = <?= json_encode($js_sanpham_data) ?>;
        const selectCv = document.getElementById('select_cv');
        
        // Single Elements
        const btnSelectNs = document.getElementById('btnSelectNs');
        const btnSelectNsText = document.getElementById('btnSelectNsText');
        const dropdownNsList = document.getElementById('dropdownNsList');
        const inputMaNs = document.getElementById('input_ma_ns');
        
        // Batch Elements
        const selectDm = document.getElementById('select_dm');
        const checkboxContainer = document.getElementById('checkboxContainer');

        const formatVND = (num) => new Intl.NumberFormat('vi-VN').format(num);

        // HÀM CHUYỂN ĐỔI GIAO DIỆN (SINGLE <-> BATCH)
        function toggleMode() {
            const isSingle = document.getElementById('modeSingle').checked;
            if (isSingle) {
                document.getElementById('wrapSingle').classList.remove('d-none');
                document.getElementById('wrapBatch').classList.add('d-none');
                inputMaNs.required = true; // Bắt buộc cho chế độ Single
            } else {
                document.getElementById('wrapSingle').classList.add('d-none');
                document.getElementById('wrapBatch').classList.remove('d-none');
                inputMaNs.required = false; // Tắt bắt buộc
            }
        }

        // KHI CHỌN CHỦ VƯỜN THÌ RÓT DỮ LIỆU
        selectCv.addEventListener('change', function() {
            const maCv = this.value;
            
            // Reset Single Mode
            btnSelectNsText.innerText = '-- Chọn sản phẩm --';
            inputMaNs.value = '';
            inputMaNs.removeAttribute('data-price');
            dropdownNsList.innerHTML = '';
            capNhatGiaGoc();
            
            // Reset Batch Mode
            selectDm.innerHTML = '<option value="">-- Chọn Danh Mục --</option>';
            checkboxContainer.innerHTML = '<div class="text-center small text-muted my-4">Hãy chọn một danh mục ở trên</div>';

            if (maCv && spData[maCv]) {
                btnSelectNs.disabled = false;
                selectDm.disabled = false;
                const danhMucData = spData[maCv];
                let catIndex = 0;

                // Lặp qua danh mục
                for (const [tenDm, sanPhams] of Object.entries(danhMucData)) {
                    // 1. Build cho Single Mode (Menu xổ xuống)
                    catIndex++;
                    const catId = `cat_${maCv}_${catIndex}`;
                    let htmlContent = `
                        <div class="mb-2">
                            <div class="folder-header p-2 bg-light rounded-3 fw-bold text-dark d-flex justify-content-between align-items-center" style="cursor: pointer; font-size: 0.9rem;" onclick="document.getElementById('${catId}').classList.toggle('d-none')">
                                <div><i data-lucide="folder-open" style="width: 16px; margin-top:-2px;" class="text-warning me-1"></i> ${tenDm}</div>
                                <span class="badge bg-secondary rounded-pill">${sanPhams.length}</span>
                            </div>
                            <div id="${catId}" class="d-none mt-1 ps-2 ms-2 border-start border-2 border-warning border-opacity-25">
                    `;
                    sanPhams.forEach(sp => {
                        htmlContent += `
                            <div class="product-item p-2 rounded-3 cursor-pointer small mb-1" style="cursor:pointer;" onclick="chonSanPham('${sp.id}', '${sp.ten.replace(/'/g, "\\'")}', ${sp.gia}, '${sp.dvt}')">
                                <span class="fw-medium text-dark">${sp.ten}</span> 
                                <span class="text-danger fw-bold ms-1">(Gốc: ${formatVND(sp.gia)}đ)</span>
                            </div>
                        `;
                    });
                    htmlContent += `</div></div>`;
                    dropdownNsList.insertAdjacentHTML('beforeend', htmlContent);

                    // 2. Build cho Batch Mode (Thẻ Select Danh mục)
                    let option = document.createElement('option');
                    option.value = tenDm;
                    option.textContent = `📁 ${tenDm} (${sanPhams.length} SP)`;
                    selectDm.appendChild(option);
                }
                lucide.createIcons();
            } else {
                btnSelectNs.disabled = true;
                selectDm.disabled = true;
                dropdownNsList.innerHTML = '<div class="p-3 text-center text-muted small">Chủ vườn này chưa có sản phẩm được duyệt</div>';
                selectDm.innerHTML = '<option value="">Chủ vườn này chưa có SP</option>';
            }
        });

        // HÀM RENDER CHECKBOX CHO CHẾ ĐỘ THÊM HÀNG LOẠT
        function renderCheckboxes() {
            const maCv = selectCv.value;
            const tenDm = selectDm.value;
            checkboxContainer.innerHTML = ''; // Clear cũ

            if (maCv && tenDm && spData[maCv] && spData[maCv][tenDm]) {
                const sanPhams = spData[maCv][tenDm];
                
                sanPhams.forEach(sp => {
                    let div = document.createElement('div');
                    div.className = "form-check mb-2 bg-white p-2 rounded-2 border shadow-sm";
                    div.innerHTML = `
                        <input class="form-check-input ms-1 mt-1" type="checkbox" name="ma_ns_arr[]" value="${sp.id}" id="chk_${sp.id}" checked>
                        <label class="form-check-label w-100 ms-2" for="chk_${sp.id}" style="cursor:pointer;">
                            <div class="fw-bold text-dark small">${sp.ten}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Gốc: <span class="text-danger fw-bold">${formatVND(sp.gia)}đ</span> / ${sp.dvt}</div>
                        </label>
                    `;
                    checkboxContainer.appendChild(div);
                });
            } else {
                checkboxContainer.innerHTML = '<div class="text-center small text-muted my-4">Hãy chọn một danh mục</div>';
            }
        }

        // HÀM XỬ LÝ KHI CHỌN LẺ 1 SẢN PHẨM
        function chonSanPham(id, ten, gia, dvt) {
            btnSelectNsText.innerText = `${ten} (Gốc: ${formatVND(gia)}đ/${dvt})`;
            inputMaNs.value = id;
            inputMaNs.setAttribute('data-price', gia);
            
            let dropdownInstance = bootstrap.Dropdown.getInstance(btnSelectNs);
            if(dropdownInstance) dropdownInstance.hide();
            
            capNhatGiaGoc();
        }

        // TÍNH TOÁN TIỀN BÙ LỖ (Chỉ áp dụng và hiển thị cho chế độ Single)
        function capNhatGiaGoc() {
            let giaFsInput = document.getElementById("input_gia_fs");
            let maNsVal = inputMaNs.value;
            
            if(maNsVal !== "") {
                let giaGoc = parseFloat(inputMaNs.getAttribute("data-price"));
                let giaFS = parseFloat(giaFsInput.value) || 0;
                let buLo = giaGoc - giaFS;
                
                document.getElementById("hien_thi_gia_goc").innerText = formatVND(giaGoc) + "đ";
                
                if (buLo > 0 && giaFS > 0) {
                    document.getElementById("hien_thi_bu_lo").innerText = "+" + formatVND(buLo) + "đ";
                } else if (giaFS >= giaGoc) {
                    document.getElementById("hien_thi_bu_lo").innerText = "0đ (Không bù lỗ)";
                } else {
                    document.getElementById("hien_thi_bu_lo").innerText = "Chờ nhập giá";
                }
            } else {
                document.getElementById("hien_thi_gia_goc").innerText = "0đ";
                document.getElementById("hien_thi_bu_lo").innerText = "0đ/SP";
            }
        }
    </script>
<?php
endif; ?>
