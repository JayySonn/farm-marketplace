<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

// Chỉ cho phép Chủ vườn
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 2) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$ma_nong_dan = $_SESSION['user_id'];
$thong_bao = "";

// XỬ LÝ POST: CẬP NHẬT SẢN PHẨM (SỬA)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit') {
    $ma_ns = $_POST['ma_ns'];
    $ten_ns = trim($_POST['ten_ns']);
    $gia_ban = $_POST['gia_ban'];
    $so_luong_ton = $_POST['so_luong_ton'];
    $tieu_chuan = trim($_POST['tieu_chuan']);
    
    try {
        $stmt_update = $db->prepare("UPDATE nongsan SET TenNS=?, GiaBan=?, SoLuongTon=?, TieuChuan=? WHERE MaNS=? AND MaNongDan=?");
        $stmt_update->execute([$ten_ns, $gia_ban, $so_luong_ton, $tieu_chuan, $ma_ns, $ma_nong_dan]);
        $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='check-circle-2' class='me-2 d-inline'></i> Cập nhật sản phẩm thành công!</div>";
    } catch (PDOException $e) {
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'>Lỗi: " . $e->getMessage() . "</div>";
    }
}

// XỬ LÝ GET: XÓA SẢN PHẨM
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    try {
        $stmt_del = $db->prepare("DELETE FROM nongsan WHERE MaNS=? AND MaNongDan=?");
        $stmt_del->execute([$_GET['id'], $ma_nong_dan]);
        $thong_bao = "<div class='alert alert-success bg-success bg-opacity-25 text-white border-0 rounded-4'><i data-lucide='trash' class='me-2 d-inline'></i> Đã xóa sản phẩm!</div>";
    } catch (PDOException $e) {
        $thong_bao = "<div class='alert alert-danger bg-danger bg-opacity-25 text-white border-0 rounded-4'>Lỗi: Sản phẩm đã có đơn đặt hàng, không thể xóa!</div>";
    }
}

// XỬ LÝ TÌM KIẾM
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = "";
$params = [$ma_nong_dan];

if ($search !== '') {
    $search_sql = " AND ns.TenNS LIKE ?";
    $params[] = "%{$search}%";
}

// LẤY TẤT CẢ DANH MỤC TRƯỚC (Để gom nhóm) (Đã sửa tên bảng)
$dm_stmt = $db->query("SELECT * FROM danhmuc ORDER BY MaDM ASC");
$danh_muc_list = $dm_stmt->fetchAll(PDO::FETCH_ASSOC);

// LẤY SẢN PHẨM CỦA CHỦ VƯỜN (Có lọc theo tìm kiếm) (Đã sửa tên bảng)
$query = "SELECT ns.*, dm.TenDM 
          FROM nongsan ns 
          JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
          WHERE ns.MaNongDan = ? $search_sql 
          ORDER BY ns.MaNS DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$danh_sach_ns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// GOM NHÓM SẢN PHẨM VÀO DANH MỤC TƯƠNG ỨNG BẰNG PHP
$products_by_category = [];
foreach ($danh_muc_list as $dm) {
    $products_by_category[$dm['MaDM']] = [
        'ten_dm' => $dm['TenDM'],
        'products' => []
    ];
}
foreach ($danh_sach_ns as $ns) {
    if (isset($products_by_category[$ns['MaDM']])) {
        $products_by_category[$ns['MaDM']]['products'][] = $ns;
    }
}

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .glass-card { background: rgba(15, 35, 25, 0.65); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 2rem; padding: 2.5rem; }
    
    /* Style cho Accordion gom nhóm */
    .glass-accordion .accordion-item { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 1rem; border-radius: 1rem !important; overflow: hidden; }
    .glass-accordion .accordion-button { background: rgba(10, 30, 20, 0.4); color: #fff; font-weight: bold; border: none; box-shadow: none; padding: 1.25rem 1.5rem; }
    .glass-accordion .accordion-button:not(.collapsed) { background: rgba(16, 185, 129, 0.2); color: #34d399; }
    .glass-accordion .accordion-button::after { filter: invert(1); }
    .glass-accordion .accordion-body { padding: 0; }

    .table-glass { color: #ffffff !important; background: transparent !important; vertical-align: middle; margin-bottom: 0; }
    .table-glass th { background: rgba(0, 0, 0, 0.2) !important; color: #94a3b8 !important; border-bottom: 1px solid rgba(255, 255, 255, 0.1); font-weight: 600; text-transform: uppercase; font-size: 0.8rem; }
    .table-glass td { background: transparent !important; color: rgba(255, 255, 255, 0.9) !important; border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important; }
    .table-glass tr:hover td { background: rgba(255, 255, 255, 0.05) !important; }
    
    @keyframes blinkRed { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }
    .out-of-stock-blink { animation: blinkRed 1.5s infinite; color: #fca5a5 !important; font-weight: bold;}
    
    /* Modal fix tối màn hình */
    .modal-content-glass { background: #ffffff; border-radius: 1.5rem; color: #334155; }
    .modal-content-glass .form-control { background: #f1f5f9; border: 1px solid #e2e8f0; color: #334155; }

    /* LÀM SÁNG CHỮ GỢI Ý THANH TÌM KIẾM */
    .search-input-glass::placeholder { color: rgba(255, 255, 255, 0.9) !important; font-weight: 500; }
</style>

<div class="container my-5 animate-fade-up">
    <div class="glass-card">
        
        <!-- HEADER & NÚT THÊM -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 border-bottom border-light border-opacity-25 pb-3 gap-3">
            <h2 class="fw-bold text-white mb-0"><i data-lucide="package" class="me-2"></i> Sản Phẩm Của Tôi</h2>
            <a href="them_nongsan.php" class="btn btn-success rounded-pill px-4 py-2 fw-semibold shadow-sm">
                <i data-lucide="plus" class="me-1"></i> Đăng bán mới
            </a>
        </div>

        <?= $thong_bao ?>

        <!-- THANH TÌM KIẾM (ĐÃ THÊM CLASS LÀM SÁNG CHỮ) -->
        <form action="" method="GET" class="mb-4">
            <div class="input-group border border-light border-opacity-25 rounded-pill overflow-hidden" style="background: rgba(255,255,255,0.1);">
                <span class="input-group-text bg-transparent border-0 text-white ps-4"><i data-lucide="search"></i></span>
                <input type="text" name="search" class="form-control bg-transparent border-0 text-white shadow-none search-input-glass" placeholder="Tìm kiếm tên sản phẩm của bạn..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-success px-4 fw-bold" type="submit">Tìm kiếm</button>
            </div>
        </form>

        <!-- DANH SÁCH SẢN PHẨM GOM NHÓM (ACCORDION) -->
        <div class="accordion glass-accordion" id="accordionProducts">
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
            $has_any_product = false;
            foreach ($products_by_category as $dm_id => $dm_data): 
                $count = count($dm_data['products']);
                if ($count > 0): 
                    $has_any_product = true;
            ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading<?= $dm_id ?>">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $dm_id ?>" aria-expanded="true">
                            <i data-lucide="folder" class="me-2 text-success" style="width: 20px;"></i>
                            <?= htmlspecialchars($dm_data['ten_dm']) ?>
                            <span class="badge bg-light text-dark rounded-pill ms-3"><?= $count ?> sản phẩm</span>
                        </button>
                    </h2>
                    
                    <!-- Nội dung bảng -->
                    <div id="collapse<?= $dm_id ?>" class="accordion-collapse collapse show" data-bs-parent="#accordionProducts">
                        <div class="accordion-body">
                            <div class="table-responsive">
                                <table class="table table-glass">
                                    <thead>
                                        <tr>
                                            <th class="py-3 px-4 text-center">Hình</th>
                                            <th class="py-3">Tên Sản Phẩm</th>
                                            <th class="py-3">Giá Bán</th>
                                            <th class="py-3 text-center">Kho Hàng</th>
                                            <th class="py-3 text-center">Trạng Thái (Admin)</th>
                                            <th class="py-3 text-end px-4">Hành Động</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($dm_data['products'] as $ns): ?>
                                        <tr>
                                            <td class="px-4 text-center">
                                                <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                            </td>
                                            <td class="fw-bold text-white">
                                                <?= htmlspecialchars($ns['TenNS']) ?>
                                            </td>
                                            <!-- GIÁ BÁN VÀ ĐƠN VỊ TÍNH (ĐỒNG MÀU VÀNG CAM, IN ĐẬM) -->
                                            <td class="text-warning fw-bold fs-6">
                                                <?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ / <?= htmlspecialchars($ns['DonViTinh']) ?>
                                            </td>
                                            
                                            <!-- Kho Hàng (Nhấp nháy đỏ nếu hết) -->
                                            <td class="text-center <?= ($ns['SoLuongTon'] <= 0) ? 'out-of-stock-blink' : 'text-success fw-bold' ?>">
                                                <?= $ns['SoLuongTon'] ?>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($ns['SoLuongTon'] <= 0): ?><br><small class="badge bg-danger rounded-pill mt-1" style="font-size:0.6rem;">Hết Hàng</small><?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                            </td>

                                            <td class="text-center">
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($ns['TrangThaiDuyet'] == 0): ?><span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Chờ Duyệt</span>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif ($ns['TrangThaiDuyet'] == 1): ?><span class="badge bg-success px-3 py-2 rounded-pill">Đang Hiện</span>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?><span class="badge bg-danger px-3 py-2 rounded-pill">Từ Chối</span><?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                            </td>
                                            
                                            <td class="text-end px-4" style="white-space: nowrap;">
                                                <button class="btn btn-sm btn-outline-info rounded-pill px-3 me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $ns['MaNS'] ?>">
                                                    <i data-lucide="edit-3" style="width:14px;"></i> Sửa
                                                </button>
                                                <a href="?action=delete&id=<?= $ns['MaNS'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Bạn chắc chắn muốn xóa?');">
                                                    <i data-lucide="trash-2" style="width:14px;"></i> Xóa
                                                </a>
                                            </td>
                                        </tr>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                endif; 
            endforeach; 
            
            // Nếu không có sản phẩm nào khớp tìm kiếm hoặc chưa đăng sản phẩm nào
            if (!$has_any_product): 
            ?>
                <div class="text-center py-5">
                    <i data-lucide="search-x" class="text-white opacity-25 mb-3" style="width: 64px; height: 64px;"></i>
                    <h5 class="fw-bold text-white opacity-75">Không tìm thấy sản phẩm nào!</h5>
                </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
        </div>
    </div>
</div>

<!-- GIẢI QUYẾT LỖI TỐI MÀN HÌNH: ĐƯA TẤT CẢ MODAL XUỐNG DƯỚI CÙNG TRANG (NGOÀI TABLE) -->
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach ($danh_sach_ns as $ns): ?>
<div class="modal fade" id="editModal<?= $ns['MaNS'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-content-glass shadow-lg border-0">
            <div class="modal-header border-bottom pb-3 pt-4 px-4">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle d-flex"><i data-lucide="edit"></i></div>
                    Chỉnh Sửa Thông Tin
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="quan_ly_san_pham.php" method="POST">
                <div class="modal-body px-4 py-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="ma_ns" value="<?= $ns['MaNS'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Tên Nông Sản</label>
                        <input type="text" name="ten_ns" class="form-control" value="<?= htmlspecialchars($ns['TenNS']) ?>" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label text-muted small fw-bold">Giá Bán (VNĐ)</label>
                            <input type="number" name="gia_ban" class="form-control text-success fw-bold" value="<?= $ns['GiaBan'] ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small fw-bold">Số lượng trong kho</label>
                            <input type="number" name="so_luong_ton" class="form-control fw-bold" value="<?= $ns['SoLuongTon'] ?>" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">Tiêu chuẩn</label>
                        <input type="text" name="tieu_chuan" class="form-control" value="<?= htmlspecialchars($ns['TieuChuan']) ?>">
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">Lưu Thay Đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>

<script>lucide.createIcons();</script>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>