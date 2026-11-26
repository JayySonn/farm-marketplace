<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

$database = new Database();
$db = $database->getConnection();

$ten_ns = isset($_GET['ten']) ? trim($_GET['ten']) : '';
if (empty($ten_ns)) {
    echo "<script>alert('Không tìm thấy sản phẩm!'); window.location.href='index.php';</script>";
    exit();
}

try {
    // SỬA: Đổi tên bảng NongSan thành nongsan
    $stmt_dai_dien = $db->prepare("SELECT * FROM nongsan WHERE TenNS = ? AND TrangThaiDuyet = 1 LIMIT 1");
    $stmt_dai_dien->execute([$ten_ns]);
    $san_pham_chinh = $stmt_dai_dien->fetch(PDO::FETCH_ASSOC);

    if (!$san_pham_chinh) {
        echo "<script>alert('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh!'); window.location.href='index.php';</script>";
        exit();
    }

    $query_nhavuon = "SELECT ns.MaNS, ns.GiaBan, ns.DonViTinh, ns.SoLuongTon, ns.MoTa, ns.HinhAnh, ns.TieuChuan,
                             nd.HoTen, nd.TenVuon, nd.SoDienThoai, nd.DiaChi, nd.AnhMat,
                             fs.MaFS, ctfs.GiaFlashSale
                      FROM nongsan ns 
                      JOIN nguoidung nd ON ns.MaNongDan = nd.MaND 
                      LEFT JOIN chitietflashsale ctfs ON ns.MaNS = ctfs.MaNS
                      LEFT JOIN flashsale fs ON ctfs.MaFS = fs.MaFS AND fs.TrangThai = 1 
                              AND NOW() >= fs.ThoiGianBatDau AND NOW() <= fs.ThoiGianKetThuc
                      WHERE ns.TenNS = ? AND ns.TrangThaiDuyet = 1 AND ns.SoLuongTon > 0
                      ORDER BY COALESCE(ctfs.GiaFlashSale, ns.GiaBan) ASC";
    
    $stmt_nv = $db->prepare($query_nhavuon);
    $stmt_nv->execute([$ten_ns]);
    $danh_sach_nha_vuon = $stmt_nv->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) { die("Lỗi cơ sở dữ liệu: " . $e->getMessage()); }

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .glass-detail-panel { background: rgba(15, 35, 25, 0.7); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 2rem; padding: 2.5rem; box-shadow: 0 25px 50px rgba(0,0,0,0.4); }
    .product-main-img { width: 100%; height: 380px; object-fit: cover; border-radius: 1.5rem; box-shadow: 0 15px 30px rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); }
    .farm-offer-card { background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 1.25rem; padding: 1.5rem; transition: all 0.3s ease; position: relative; }
    .farm-offer-card:hover { background: rgba(255, 255, 255, 0.1); border-color: rgba(16, 185, 129, 0.5); transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.2); z-index: 10; }
    .farm-avatar-lg { width: 55px; height: 55px; border-radius: 50%; object-fit: cover; border: 2px solid #10b981; flex-shrink: 0; }
    
    .product-thumbnail { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid rgba(255,255,255,0.2); box-shadow: 0 2px 8px rgba(0,0,0,0.3); transition: transform 0.2s; cursor: pointer; }
    .product-thumbnail:hover { transform: scale(1.15); border-color: #10b981; box-shadow: 0 0 15px rgba(16,185,129,0.5); }
    
    .farm-desc-box {
        background: rgba(255, 255, 255, 0.03);
        border-left: 3px solid #10b981;
        border-radius: 0 8px 8px 0;
        padding: 15px 16px;
        margin-top: 15px;
    }
    
    .modal-glass { background: rgba(15, 35, 25, 0.95); backdrop-filter: blur(25px); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 1.5rem; box-shadow: 0 30px 60px rgba(0,0,0,0.6); }
    .preview-large-img { width: 100%; max-height: 60vh; object-fit: contain; border-radius: 1rem; border: 1px solid rgba(255,255,255,0.1); }
    .btn-close-white { filter: invert(1) grayscale(100%) brightness(200%); }
    
    html { scroll-behavior: smooth; }
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="glass-detail-panel">
                
                <a href="index.php" class="btn btn-outline-light rounded-pill px-4 mb-4 fw-medium"><i data-lucide="arrow-left" style="width: 16px;" class="me-1"></i> Trở về trang chủ</a>

                <div class="row g-5 align-items-center mb-5">
                    <div class="col-md-5">
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($san_pham_chinh['AnhTrangChu'])): ?>
                            <img src="<?= htmlspecialchars($san_pham_chinh['AnhTrangChu']) ?>" class="product-main-img" alt="Ảnh sản phẩm chuẩn">
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif(!empty($san_pham_chinh['HinhAnh'])): ?>
                            <img src="<?= htmlspecialchars($san_pham_chinh['HinhAnh']) ?>" class="product-main-img" alt="Ảnh sản phẩm">
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                            <div class="product-main-img bg-light bg-opacity-25 d-flex align-items-center justify-content-center"><i data-lucide="image" class="text-white opacity-50" style="width: 64px; height: 64px;"></i></div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    </div>

                    <div class="col-md-7">
                        <!-- THẺ TIÊU CHUẨN TỔNG QUAN -->
                        <span class="badge rounded-pill px-3 py-2 mb-3 fw-bold text-uppercase shadow-sm" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.5); font-size: 0.75rem;">
                            <i data-lucide="award" style="width: 14px; margin-top: -2px;" class="me-1"></i> 
                            <?= !empty($san_pham_chinh['TieuChuan']) ? htmlspecialchars($san_pham_chinh['TieuChuan']) : 'Nông sản sạch địa phương' ?>
                        </span>
                        
                        <h1 class="fw-bold text-white mb-4 display-6"><?= htmlspecialchars($ten_ns) ?></h1>
                        
                        <!-- ĐÃ XÓA KHUNG MÔ TẢ (LỜI NGỎ) Ở ĐÂY NHƯ BẠN YÊU CẦU -->
                        
                        <div class="d-flex align-items-center flex-wrap gap-3 mt-2">
                            <!-- ĐÃ SỬA LỖI CHÌM CHỮ: ĐỔI SANG MÀU NỀN GRADIENT VÀ CHỮ TRẮNG TINH -->
                            <div class="d-flex align-items-center gap-2 px-4 py-2 rounded-pill shadow-sm" style="background: linear-gradient(135deg, #10b981, #059669); border: 1px solid #34d399;">
                                <i data-lucide="store" style="width: 18px; color: #fff;"></i>
                                <span class="fw-bold text-white fs-6"><?= count($danh_sach_nha_vuon) ?> Nhà vườn</span>
                                <span class="text-white" style="opacity: 0.95;">đang cùng bán</span>
                            </div>
                            
                            <a href="#so-sanh" class="text-light text-decoration-none border-bottom border-light border-opacity-50 pb-1 hover-opacity-100 transition-all small ms-2">So sánh giá ngay &darr;</a>
                        </div>
                    </div>
                </div>

                <div id="so-sanh" class="border-top border-light border-opacity-25 pt-4" style="scroll-margin-top: 100px;">
                    <h4 class="fw-bold text-white mb-4 d-flex align-items-center gap-2">
                        <i data-lucide="users" class="text-success"></i> Danh Sách Nhà Vườn Cùng Cung Cấp
                    </h4>

                    <div class="d-flex flex-column gap-3">
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(count($danh_sach_nha_vuon) > 0): ?>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($danh_sach_nha_vuon as $index => $nv): 
                                $is_fs = (!empty($nv['MaFS']) && !empty($nv['GiaFlashSale']));
                                $gia_hien_thi = $is_fs ? $nv['GiaFlashSale'] : $nv['GiaBan'];
                                $ten_nha_vuon = htmlspecialchars($nv['TenVuon'] ?: $nv['HoTen']);
                                $chuoi_gia = number_format($gia_hien_thi, 0, ',', '.') . 'đ';
                            ?>
                                <div class="farm-offer-card d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                                    
                                    <div class="d-flex align-items-start gap-3 flex-grow-1 w-100">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($nv['AnhMat'])): ?>
                                            <img src="<?= htmlspecialchars($nv['AnhMat']) ?>" class="farm-avatar-lg mt-1">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                            <div class="farm-avatar-lg mt-1 bg-success bg-opacity-25 d-flex align-items-center justify-content-center text-success"><i data-lucide="tractor"></i></div>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        
                                        <div class="flex-grow-1 w-100">
                                            <div class="fw-bold text-white fs-5 d-flex align-items-center gap-2 mb-1">
                                                <?= $ten_nha_vuon ?>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($index === 0): ?>
                                                    <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.65rem;">Rẻ nhất</span>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                            </div>
                                            
                                            <div class="text-light opacity-75 small d-flex flex-wrap align-items-center gap-3">
                                                <span><i data-lucide="phone" style="width: 12px;" class="me-1"></i><?= htmlspecialchars($nv['SoDienThoai'] ?? 'N/A') ?></span>
                                                <span><i data-lucide="map-pin" style="width: 12px;" class="me-1"></i><?= htmlspecialchars($nv['DiaChi'] ?? 'VN') ?></span>
                                                <span><i data-lucide="box" style="width: 12px;" class="me-1"></i>Còn: <b class="text-white"><?= $nv['SoLuongTon'] ?></b> / <?= htmlspecialchars($nv['DonViTinh']) ?></span>
                                            </div>

                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($nv['MoTa']) || !empty($nv['TieuChuan']) || !empty($nv['HinhAnh'])): ?>
                                                <div class="farm-desc-box">
                                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($nv['MoTa'])): ?>
                                                        <div class="text-warning fw-bold mb-1 d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                            <i data-lucide="message-square" style="width: 12px;"></i> Lời ngỏ từ chủ vườn:
                                                        </div>
                                                        <div class="text-light opacity-75 fst-italic mb-3" style="font-size: 0.85rem; line-height: 1.6;">
                                                            "<?= nl2br(htmlspecialchars($nv['MoTa'])) ?>"
                                                        </div>
                                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                    
                                                    <div class="d-flex flex-wrap align-items-center gap-3 pt-2 border-top border-light border-opacity-10">
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($nv['TieuChuan'])): ?>
                                                            <span class="badge rounded-pill px-3 py-2 fw-bold text-white shadow-sm" style="background: linear-gradient(135deg, #10b981, #059669); font-size: 0.75rem; border: 1px solid #34d399;">
                                                                <i data-lucide="shield-check" style="width: 14px; margin-top: -2px;" class="me-1"></i> <?= htmlspecialchars($nv['TieuChuan']) ?>
                                                            </span>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                        
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($nv['HinhAnh'])): ?>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="text-light opacity-50" style="font-size: 0.75rem;">Ảnh thu hoạch:</span>
                                                                <img src="<?= htmlspecialchars($nv['HinhAnh']) ?>" class="product-thumbnail" title="Nhấn để phóng to ảnh" onclick="openPreviewModal('<?= htmlspecialchars($nv['HinhAnh']) ?>', '<?= htmlspecialchars($ten_nha_vuon, ENT_QUOTES) ?>', '<?= $chuoi_gia ?> / <?= htmlspecialchars($nv['DonViTinh']) ?>', '<?= $nv['MaNS'] ?>')">
                                                            </div>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                    </div>
                                                </div>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                                        </div>
                                    </div>

                                    <div class="d-flex flex-column align-items-end justify-content-center border-start border-light border-opacity-10 ps-md-4 pt-3 pt-md-0 w-100" style="max-width: 180px;">
                                        <div class="text-end mb-3 w-100 text-center text-md-end">
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($is_fs): ?>
                                                <div class="fs-3 fw-black text-danger lh-1"><?= $chuoi_gia ?></div>
                                                <div class="small fw-normal text-light mt-1">/ <?= htmlspecialchars($nv['DonViTinh']) ?></div>
                                                <div class="text-light opacity-50 text-decoration-line-through small mt-1"><?= number_format($nv['GiaBan'], 0, ',', '.') ?>đ</div>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                <div class="fs-3 fw-black text-success lh-1"><?= $chuoi_gia ?></div>
                                                <div class="small fw-normal text-light mt-1">/ <?= htmlspecialchars($nv['DonViTinh']) ?></div>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        </div>

                                        <div class="d-flex flex-column gap-2 w-100">
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                                <a href="gio_hang.php?action=add&id=<?= $nv['MaNS'] ?>" class="btn btn-outline-light rounded-pill w-100 fw-bold d-flex align-items-center justify-content-center gap-2 text-nowrap" style="font-size: 0.85rem; padding-top: 0.5rem; padding-bottom: 0.5rem;" title="Thêm sản phẩm này vào giỏ hàng">
                                                    <i data-lucide="shopping-bag" style="width: 15px;"></i> Thêm vào giỏ
                                                </a>
                                                <a href="dat_hang.php?id=<?= $nv['MaNS'] ?>" class="btn btn-success rounded-pill w-100 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2 text-nowrap" style="font-size: 0.85rem; padding-top: 0.5rem; padding-bottom: 0.5rem;">
                                                    <i data-lucide="zap" style="width: 15px;"></i> Mua Ngay
                                                </a>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                <span class="small text-warning fst-italic text-center w-100">Tài khoản chủ vườn không thể mua</span>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        </div>
                                    </div>

                                </div>
                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                            <div class="text-center py-4 text-light opacity-75">Hiện tại không có nhà vườn nào đang bán sản phẩm này.</div>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content modal-glass text-white">
      <div class="modal-header border-0 pb-0 d-flex justify-content-between align-items-start">
        <div>
            <h4 class="modal-title fw-bold text-success mb-1" id="modalTitle">Tên Nhà Vườn</h4>
            <div class="fs-5 fw-bold text-warning" id="modalPrice">Giá</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" title="Đóng"></button>
      </div>
      <div class="modal-body text-center pt-3 pb-4">
        <img src="" id="modalBigImage" class="preview-large-img mb-4 shadow">
        
        <div class="d-flex justify-content-center gap-3">
            <button type="button" class="btn btn-outline-light rounded-pill px-4" data-bs-dismiss="modal">
                <i data-lucide="x" style="width: 18px;" class="me-1"></i> Đóng lại
            </button>
            
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                <a href="#" id="modalCartButton" class="btn btn-outline-light rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center gap-2">
                    <i data-lucide="shopping-bag"></i> Thêm Vào Giỏ
                </a>
                <a href="#" id="modalBuyButton" class="btn rounded-pill px-4 fw-bold shadow-lg d-flex align-items-center gap-2 text-white" style="background: linear-gradient(135deg, #10b981, #059669); border: none;">
                    <i data-lucide="zap"></i> Mua Ngay
                </a>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>

<script>
    function openPreviewModal(imgSrc, tenNhaVuon, giaSanPham, maNS) {
        document.getElementById('modalBigImage').src = imgSrc;
        document.getElementById('modalTitle').innerText = tenNhaVuon;
        document.getElementById('modalPrice').innerText = giaSanPham;
        
        const buyBtn = document.getElementById('modalBuyButton');
        const cartBtn = document.getElementById('modalCartButton');
        
        if(buyBtn) buyBtn.href = 'dat_hang.php?id=' + maNS;
        if(cartBtn) cartBtn.href = 'gio_hang.php?action=add&id=' + maNS;
        
        var imageModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
        imageModal.show();
        
        lucide.createIcons();
    }
</script>