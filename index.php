<?php
require_once 'Database.php';
include 'header.php'; 

$database = new Database();
$db = $database->getConnection();
$nongsan_list = [];

// XỬ LÝ LOGIC TÌM KIẾM VÀ LỌC GIÁ
$search_kw = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_filter = isset($_GET['price']) ? $_GET['price'] : '';

$where_clauses = [];
$params = [];

// BẮT BUỘC 1: Chỉ lấy những sản phẩm đã được Admin duyệt
$where_clauses[] = "ns.TrangThaiDuyet = 1";

// BẮT BUỘC 2: Chỉ lấy sản phẩm còn hàng (Số lượng tồn > 0) để ẩn hàng hết
$where_clauses[] = "ns.SoLuongTon > 0"; 

if ($search_kw !== '') {
    $where_clauses[] = "(ns.TenNS LIKE :search OR dm.TenDM LIKE :search)";
    $params[':search'] = "%{$search_kw}%";
}

if ($price_filter === '1') {
    $where_clauses[] = "ns.GiaBan < 50000"; // Dưới 50k
} elseif ($price_filter === '2') {
    $where_clauses[] = "ns.GiaBan BETWEEN 50000 AND 100000"; // 50k - 100k
} elseif ($price_filter === '3') {
    $where_clauses[] = "ns.GiaBan > 100000"; // Trên 100k
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

try {
    // ĐÃ NÂNG CẤP SQL ĐỂ BẮT THÊM THÔNG TIN FLASH SALE
    $query = "SELECT ns.MaNS, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.MoTa, ns.HinhAnh, ns.SoLuongTon, ns.MaDM,
                     nd.HoTen, nd.TenVuon, nd.SoDienThoai, nd.DiaChi, nd.AnhMat, 
                     dm.TenDM, dm.HoaHong,
                     fs.MaFS, ctfs.GiaFlashSale, fs.ThoiGianKetThuc
              FROM NongSan ns 
              JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND 
              JOIN DanhMuc dm ON ns.MaDM = dm.MaDM 
              
              /* LEFT JOIN để kiểm tra xem sản phẩm có đang nằm trong CT Flash Sale nào đang bật không */
              LEFT JOIN ChiTietFlashSale ctfs ON ns.MaNS = ctfs.MaNS
              LEFT JOIN FlashSale fs ON ctfs.MaFS = fs.MaFS AND fs.TrangThai = 1 
                      AND NOW() >= fs.ThoiGianBatDau AND NOW() <= fs.ThoiGianKetThuc
              
              $where_sql
              ORDER BY fs.MaFS DESC, ns.MaNS DESC";
              // Ưu tiên đưa các sản phẩm đang có Flash Sale lên đầu trang

    $stmt = $db->prepare($query); 
    $stmt->execute($params); 
    $nongsan_list = $stmt->fetchAll();
} catch (PDOException $e) { 
    echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>"; 
}
?>

<!-- STYLE RIÊNG CỦA TRANG CHỦ -->
<style>
    .hero-section { padding: 3rem 2rem 5rem 2rem; position: relative; text-align: center; }
    .hero-content-box { background: rgba(5, 20, 10, 0.45); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.15); padding: 3.5rem 4rem; border-radius: 2rem; display: inline-block; box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
    .hero-title { color: #ffffff; font-weight: 800; letter-spacing: -0.02em; font-size: 3.5rem; text-shadow: 0 4px 15px rgba(0,0,0,0.6); }
    .hero-subtitle { color: rgba(255,255,255,0.95); text-shadow: 0 2px 5px rgba(0,0,0,0.5); font-size: 1.2rem; margin-top: 1rem; transition: opacity 0.5s ease; min-height: 30px; }
    
    .search-box-container { background: rgba(255, 255, 255, 0.95); border-radius: 50px; padding: 0.4rem; box-shadow: 0 15px 35px rgba(0,0,0,0.2); transition: all 0.3s ease; border: 2px solid transparent; }
    .search-box-container:focus-within { background: #ffffff; box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3); border: 2px solid rgba(16, 185, 129, 0.5); }
    .search-input { border: none; background: transparent; color: #334155; font-weight: 500; font-size: 1.05rem; box-shadow: none !important;}
    .filter-select { cursor: pointer; color: #475569; font-weight: 500; box-shadow: none !important; }

    .card-nongsan { border: none; border-radius: 1.25rem; background: #ffffff; color: #334155; transition: all 0.4s; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3); overflow: hidden; position: relative; }
    .card-nongsan:hover { transform: translateY(-8px); box-shadow: 0 20px 35px rgba(0, 0, 0, 0.4); }
    .img-wrapper { height: 220px; overflow: hidden; background: #f1f5f9; position: relative; }
    .img-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
    .card-nongsan:hover .img-wrapper img { transform: scale(1.08); }
    
    .stock-badge { position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(4px); padding: 0.4rem 0.8rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; color: #334155; z-index: 10;}
    .commission-badge { position: absolute; top: 12px; left: 12px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(4px); padding: 0.3rem 0.6rem; border-radius: 8px; font-size: 0.75rem; font-weight: 700; color: #dc2626; border: 1px solid #fecaca; z-index: 10; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    
    /* GIAO DIỆN MỚI CHO FLASH SALE */
    .flash-sale-badge { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(90deg, #ef4444 0%, #f97316 100%); color: white; padding: 0.4rem 0.8rem; font-size: 0.85rem; font-weight: 700; z-index: 10; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -2px 10px rgba(239, 68, 68, 0.3); }
    .fs-ribbon { position: absolute; top: 12px; left: -8px; background: #ef4444; color: white; font-weight: bold; font-size: 0.7rem; padding: 4px 12px; border-radius: 0 4px 4px 0; z-index: 11; box-shadow: 2px 2px 5px rgba(0,0,0,0.2); text-transform: uppercase; letter-spacing: 1px; }
    .fs-ribbon::after { content: ''; position: absolute; bottom: -6px; left: 0; border-top: 6px solid #b91c1c; border-left: 8px solid transparent; }
    .countdown-timer { background: rgba(0,0,0,0.2); padding: 2px 6px; border-radius: 4px; font-variant-numeric: tabular-nums; }
    
    .seller-info-box { background: #f8fafc; border-radius: 1rem; padding: 0.8rem; margin-bottom: 1.2rem; border: 1px solid #e2e8f0; transition: background 0.3s; }
    .card-nongsan:hover .seller-info-box { background: #f0fdf4; border-color: #bbf7d0; }
    .seller-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #10b981; padding: 2px; background: #fff;}
    .seller-details { font-size: 0.75rem; line-height: 1.4; overflow: hidden;}
    .seller-name { font-size: 0.85rem; font-weight: 700; color: #0f172a; margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
</style>

<div class="container mt-4 mb-3 animate-fade-up">
    <div class="hero-section">
        <div class="hero-content-box">
            <h1 class="hero-title">Khám Phá Nông Sản Tươi Sạch</h1>
            <p class="hero-subtitle" id="sloganText">Mua trực tiếp từ vườn, đảm bảo tươi ngon, cắt giảm trung gian.</p>
        </div>
    </div>
</div>

<div class="container mb-5">
    <!-- THANH TÌM KIẾM LỌC GIÁ -->
    <div class="row justify-content-center mb-5 animate-fade-up">
        <div class="col-md-10 col-lg-8">
            <form action="index.php" method="GET" class="search-box-container d-flex align-items-center">
                <i data-lucide="search" class="text-muted ms-3 me-2" style="width: 24px; height: 24px;"></i>
                <input type="text" name="search" class="form-control search-input" placeholder="Tìm kiếm nông sản, trái cây..." value="<?= htmlspecialchars($search_kw) ?>">
                <div class="vr bg-secondary opacity-25 mx-2 d-none d-sm-block" style="width: 2px; height: 24px;"></div>
                
                <select name="price" class="form-select border-0 bg-transparent filter-select d-none d-sm-block" style="width: 190px;">
                    <option value="">Tất cả mức giá</option>
                    <option value="1" <?= $price_filter === '1' ? 'selected' : '' ?>>Dưới 50.000đ</option>
                    <option value="2" <?= $price_filter === '2' ? 'selected' : '' ?>>50.000đ - 100.000đ</option>
                    <option value="3" <?= $price_filter === '3' ? 'selected' : '' ?>>Trên 100.000đ</option>
                </select>

                <button type="submit" class="btn btn-success-modern rounded-pill px-4 py-2 m-1" style="margin-left: auto;">Tìm kiếm</button>
            </form>
        </div>
    </div>

    <!-- TIÊU ĐỀ -->
    <div class="d-flex justify-content-between align-items-end mb-4 animate-fade-up" style="animation-delay: 0.1s;">
        <h3 class="fw-bold text-white mb-0 d-flex align-items-center gap-3" style="text-shadow: 0 2px 10px rgba(0,0,0,0.5);">
            <div class="bg-success rounded-circle p-2 d-flex align-items-center shadow"><i data-lucide="shopping-basket" class="text-white" style="width: 22px; height: 22px;"></i></div>
            <?= ($search_kw !== '' || $price_filter !== '') ? 'Kết quả tìm kiếm' : 'Nông sản mới thu hoạch' ?>
        </h3>
        <?php if($search_kw !== '' || $price_filter !== ''): ?>
            <a href="index.php" class="text-white text-decoration-none fw-medium"><i data-lucide="x-circle" class="d-inline" style="width: 18px;"></i> Hủy lọc</a>
        <?php endif; ?>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <?php if(count($nongsan_list) > 0): ?>
            <?php $delay = 0.2; foreach($nongsan_list as $ns): 
                $is_flash_sale = (!empty($ns['MaFS']) && !empty($ns['GiaFlashSale']));
            ?>
                <div class="col animate-fade-up" style="animation-delay: <?= $delay ?>s;">
                    <div class="card card-nongsan h-100 flex-column border-0 <?= $is_flash_sale ? 'border border-danger border-opacity-50 shadow-lg' : '' ?>">
                        <div class="img-wrapper">
                            
                            <!-- NẾU CÓ FLASH SALE: HIỆN RUY BĂNG ĐỎ VÀ ĐỒNG HỒ -->
                            <?php if($is_flash_sale): 
                                $phan_tram_giam = round((($ns['GiaBan'] - $ns['GiaFlashSale']) / $ns['GiaBan']) * 100);
                            ?>
                                <div class="fs-ribbon">-<?= $phan_tram_giam ?>%</div>
                                
                                <div class="flash-sale-badge">
                                    <span class="d-flex align-items-center gap-1"><i data-lucide="zap" style="width: 14px; fill: white;"></i> FLASH SALE</span>
                                    <!-- Đồng hồ đếm ngược được tính toán bằng JavaScript ở cuối trang -->
                                    <span class="countdown-timer" data-endtime="<?= strtotime($ns['ThoiGianKetThuc']) * 1000 ?>">Đang tính...</span>
                                </div>
                            <?php else: ?>
                                <!-- NẾU KHÔNG CÓ SALE THÌ HIỆN HUY HIỆU CHỦ VƯỜN NHƯ BÌNH THƯỜNG -->
                                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                                    <div class="commission-badge">
                                        <i data-lucide="info" style="width: 12px;" class="d-inline mb-1"></i> Phí sàn: <?= floatval($ns['HoaHong'] ?? 3) ?>%
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>

                            <!-- HUY HIỆU TỒN KHO -->
                            <?php if($ns['SoLuongTon'] > 0): ?>
                                <div class="stock-badge text-success"><i data-lucide="check-circle" style="width: 14px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                            <?php else: ?>
                                <div class="stock-badge text-danger"><i data-lucide="x-circle" style="width: 14px;"></i> Hết hàng</div>
                            <?php endif; ?>

                            <!-- HÌNH ẢNH SẢN PHẨM -->
                            <?php if(!empty($ns['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" alt="Ảnh">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex justify-content-center align-items-center bg-light"><i data-lucide="image-off" class="text-muted"></i></div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <span class="badge <?= $is_flash_sale ? 'bg-danger bg-opacity-10 text-danger border-danger' : 'bg-light text-secondary border' ?> text-uppercase mb-3" style="width: fit-content; font-size: 0.7rem;">
                                <?= htmlspecialchars($ns['TenDM']) ?>
                            </span>
                            
                            <h5 class="card-title fw-bold text-dark mb-3" style="font-size: 1.1rem; line-height: 1.4; height: 3.08rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($ns['TenNS']) ?>
                            </h5>
                            
                            <!-- THÔNG TIN NHÀ VƯỜN -->
                            <div class="seller-info-box d-flex align-items-center gap-3">
                                <div class="flex-shrink-0">
                                    <?php if(!empty($ns['AnhMat'])): ?>
                                        <img src="<?= htmlspecialchars($ns['AnhMat']) ?>" class="seller-avatar" alt="Avatar">
                                    <?php else: ?>
                                        <div class="seller-avatar bg-success bg-opacity-10 d-flex align-items-center justify-content-center border-success border-opacity-50">
                                            <i data-lucide="tractor" class="text-success" style="width: 24px;"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="seller-details flex-grow-1">
                                    <?php $ten_hien_thi = !empty($ns['TenVuon']) ? $ns['TenVuon'] : $ns['HoTen']; ?>
                                    <div class="seller-name" title="<?= htmlspecialchars($ten_hien_thi) ?>">
                                        <i data-lucide="store" style="width: 12px;" class="text-success d-inline mb-1"></i> <?= htmlspecialchars($ten_hien_thi) ?>
                                    </div>
                                    <div class="text-muted text-truncate mb-1" title="<?= htmlspecialchars($ns['SoDienThoai']) ?>">
                                        <i data-lucide="phone" style="width: 10px;" class="me-1"></i><?= htmlspecialchars($ns['SoDienThoai'] ?? 'Chưa cập nhật') ?>
                                    </div>
                                    <div class="text-muted text-truncate" title="<?= htmlspecialchars($ns['DiaChi']) ?>">
                                        <i data-lucide="map-pin" style="width: 10px;" class="me-1"></i><?= htmlspecialchars($ns['DiaChi'] ?? 'Chưa cập nhật') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- KHU VỰC GIÁ VÀ NÚT MUA -->
                            <div class="mt-auto pt-3 border-top border-light">
                                <div class="mb-3 d-flex align-items-end flex-wrap gap-2">
                                    <?php if($is_flash_sale): ?>
                                        <!-- Hiển thị giá Sale đỏ chót -->
                                        <span class="fs-4 fw-bold text-danger"><?= number_format($ns['GiaFlashSale'], 0, ',', '.') ?>đ</span>
                                        <!-- Gạch bỏ giá gốc -->
                                        <span class="text-muted text-decoration-line-through small pb-1"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</span>
                                    <?php else: ?>
                                        <!-- Hiện giá bình thường -->
                                        <span class="fs-4 fw-bold text-success"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</span>
                                        <span class="text-muted fw-normal fs-6 pb-1">/ <?= htmlspecialchars($ns['DonViTinh']) ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                    <?php if($ns['SoLuongTon'] > 0): ?>
                                        <div class="d-flex gap-2">
                                            <a href="gio_hang.php?action=add&id=<?= $ns['MaNS'] ?>" class="btn btn-modern btn-light border <?= $is_flash_sale ? 'text-danger border-danger border-opacity-50' : 'text-success' ?> px-3"><i data-lucide="shopping-cart"></i></a>
                                            <!-- Nếu là Flash Sale, đổi nút mua thành màu đỏ cho nóng -->
                                            <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn btn-modern flex-grow-1 text-white fw-bold shadow-sm" style="background: <?= $is_flash_sale ? 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)' : 'linear-gradient(135deg, #10b981 0%, #059669 100%)' ?>; border: none;">
                                                Mua ngay
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <button class="btn btn-modern btn-secondary w-100 opacity-50" disabled>Tạm hết hàng</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-modern btn-light border w-100 text-muted" disabled>Chủ vườn (Không mua được)</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php $delay += 0.1; endforeach; ?>
        <?php else: ?>
            <div class="col-12 animate-fade-up">
                <div class="text-center py-5 rounded-4" style="background: rgba(255,255,255,0.1); border: 2px dashed rgba(255,255,255,0.3);">
                    <i data-lucide="search-x" class="text-white mb-3" style="width: 48px; height: 48px;"></i>
                    <h4 class="fw-bold text-white">Không tìm thấy nông sản</h4>
                    <p class="text-white-50 mb-0">Không có mặt hàng nào khớp với từ khóa, mức giá, hoặc chưa có sản phẩm nào được duyệt hiển thị.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>

<!-- SCRIPT CHẠY ĐỒNG HỒ ĐẾM NGƯỢC FLASH SALE VÀ SLOGAN -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        
        // --- 1. LOGIC SLOGAN ---
        const slogans = [
            "Mua trực tiếp từ vườn, đảm bảo tươi ngon, cắt giảm trung gian.",
            "Hỗ trợ nông dân Việt Nam, nâng tầm giá trị nông sản bản địa.",
            "Giao hàng nhanh chóng tận nơi, cam kết 100% chất lượng an toàn."
        ];
        let currentIndex = 0;
        const sloganElement = document.getElementById("sloganText");

        setInterval(() => {
            sloganElement.style.opacity = 0;
            setTimeout(() => {
                currentIndex = (currentIndex + 1) % slogans.length;
                sloganElement.innerText = slogans[currentIndex];
                sloganElement.style.opacity = 1;
            }, 500); 
        }, 5000); 


        // --- 2. LOGIC ĐỒNG HỒ FLASH SALE ---
        function updateCountdowns() {
            const timers = document.querySelectorAll('.countdown-timer');
            const now = new Date().getTime();

            timers.forEach(timer => {
                const endTime = parseInt(timer.getAttribute('data-endtime'));
                const distance = endTime - now;

                if (distance < 0) {
                    timer.innerHTML = "Đã kết thúc";
                    return;
                }

                // Tính toán giờ, phút, giây
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                // Thêm số 0 ở đằng trước nếu nhỏ hơn 10 (VD: 09:05:02)
                const formatH = (hours < 10) ? "0" + hours : hours;
                const formatM = (minutes < 10) ? "0" + minutes : minutes;
                const formatS = (seconds < 10) ? "0" + seconds : seconds;

                timer.innerHTML = formatH + "h : " + formatM + "m : " + formatS + "s";
            });
        }
        
        // Gọi lần đầu và sau đó chạy lặp lại mỗi giây
        updateCountdowns();
        setInterval(updateCountdowns, 1000);
    });
</script>