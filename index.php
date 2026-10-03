<?php
require_once 'Database.php';
include 'header.php'; 

$database = new Database();
$db = $database->getConnection();
$nongsan_list = [];
$flashsale_list = []; 

// LẤY DỮ LIỆU TIN HOT TỪ DATABASE
try {
    $tin_hot_query = $db->query("SELECT * FROM TinHot WHERE MaTin = 1")->fetch(PDO::FETCH_ASSOC);
    $ticker_news = $tin_hot_query['NoiDung'] ?? '';
    $is_ticker_active = $tin_hot_query['TrangThai'] ?? 0;
} catch (Exception $e) {
    $is_ticker_active = 0; 
}

// BƯỚC 2: LẤY DANH SÁCH DANH MỤC CHO CAROUSEL
try {
    $danhmuc_list = $db->query("SELECT * FROM danhmuc")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $danhmuc_list = []; }

// XỬ LÝ LOGIC TÌM KIẾM VÀ LỌC GIÁ
$search_kw = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_filter = isset($_GET['price']) ? $_GET['price'] : '';

$where_clauses = ["ns.TrangThaiDuyet = 1", "ns.SoLuongTon > 0"];
$params = [];
$is_searching = false;

if ($search_kw !== '') {
    $where_clauses[] = "(ns.TenNS LIKE :search1 OR dm.TenDM LIKE :search2)";
    $params[':search1'] = "%{$search_kw}%";
    $params[':search2'] = "%{$search_kw}%";
    $is_searching = true;
}

if ($price_filter !== '') {
    $is_searching = true;
    if ($price_filter === '1') $where_clauses[] = "ns.GiaBan < 50000"; 
    elseif ($price_filter === '2') $where_clauses[] = "ns.GiaBan BETWEEN 50000 AND 100000"; 
    elseif ($price_filter === '3') $where_clauses[] = "ns.GiaBan > 100000"; 
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// BƯỚC 1: THUẬT TOÁN CÔNG BẰNG CHO NHÀ VƯỜN (ORDER BY RAND)
// Nếu đang tìm kiếm thì xếp mới nhất. Nếu lướt bình thường thì trộn ngẫu nhiên
$order_sql = $is_searching ? "ORDER BY ns.MaNS DESC" : "ORDER BY RAND()";

try {
    $query = "SELECT ns.MaNS, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.MoTa, ns.HinhAnh, ns.SoLuongTon, ns.MaDM,
                     nd.HoTen, nd.TenVuon, nd.SoDienThoai, nd.DiaChi, nd.AnhMat, 
                     dm.TenDM, dm.HoaHong,
                     fs.MaFS, ctfs.GiaFlashSale, fs.ThoiGianKetThuc
              FROM nongsan ns 
              JOIN nguoidung nd ON ns.MaNongDan = nd.MaND 
              JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
              LEFT JOIN chitietflashsale ctfs ON ns.MaNS = ctfs.MaNS
              LEFT JOIN flashsale fs ON ctfs.MaFS = fs.MaFS AND fs.TrangThai = 1 
                      AND NOW() >= fs.ThoiGianBatDau AND NOW() <= fs.ThoiGianKetThuc
              $where_sql
              $order_sql";

    $stmt = $db->prepare($query); 
    $stmt->execute($params); 
    $all_products = $stmt->fetchAll();

    foreach ($all_products as $p) {
        if (!empty($p['MaFS'])) {
            $flashsale_list[] = $p;
        } else {
            $nongsan_list[] = $p;
        }
    }
} catch (PDOException $e) { 
    echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>"; 
}
?>

<!-- Gọi file CSS tách biệt -->
<link rel="stylesheet" href="home_style.css">

<!-- TICKER TIN HOT -->
<?php if($is_ticker_active == 1 && !empty($ticker_news)): ?>
<div class="news-ticker-wrap">
    <div class="ticker-label"><i data-lucide="zap" style="width: 20px;"></i> TIN HOT</div>
    <div class="ticker-content"><?= htmlspecialchars($ticker_news) ?></div>
</div>
<?php endif; ?>

<!-- BẢNG ĐIỀU KHIỂN HIỆU ỨNG VÀ DARK MODE -->
<canvas id="weatherCanvas" class="weather-canvas"></canvas>
<div class="theme-controller hidden" id="themeController">
    <button class="theme-toggle-btn" onclick="document.getElementById('themeController').classList.toggle('hidden')" title="Cài đặt giao diện">
        <i data-lucide="palette" style="animation: pulseSoft 2s infinite;"></i>
    </button>
    <div class="fw-bold mb-2 text-center" style="font-size:0.95rem; color: var(--text-main); transition: color 0.4s;">Giao Diện Trực Quan</div>
    
    <button class="weather-btn active" onclick="setWeather('none', this)"><i data-lucide="sun" style="width:16px;"></i> Trời Quang</button>
    <button class="weather-btn" onclick="setWeather('firefly', this)"><i data-lucide="sparkles" style="width:16px;"></i> Sinh thái Đom đóm</button>
    <button class="weather-btn" onclick="setWeather('snow', this)"><i data-lucide="snowflake" style="width:16px;"></i> Mùa Đông</button>
    <button class="weather-btn" onclick="setWeather('rain', this)"><i data-lucide="cloud-rain" style="width:16px;"></i> Trời Mưa </button>
    <button class="weather-btn" onclick="setWeather('fog', this)"><i data-lucide="cloud-fog" style="width:16px;"></i> Sương Mù Sớm</button>
    
    <div class="form-check form-switch mt-2 pb-2 border-bottom border-secondary border-opacity-25">
        <input class="form-check-input" type="checkbox" role="switch" id="autoWeatherSwitch" onchange="toggleAutoWeather()">
        <label class="form-check-label small fw-bold text-success" for="autoWeatherSwitch">Tự đổi (15p/lần)</label>
    </div>
    <div class="form-check form-switch mt-2">
        <input class="form-check-input" type="checkbox" role="switch" id="darkModeSwitch" onchange="toggleDarkMode()">
        <label class="form-check-label small fw-bold" style="color: var(--text-main); transition: color 0.4s;" for="darkModeSwitch">Chế độ Ban Đêm</label>
    </div>
</div>

<!-- ============================================================== -->
<!-- WRAPPER TẠO HIỆU ỨNG HIỆN LÊN TỪ TỪ KHI CHUYỂN TRANG          -->
<!-- ============================================================== -->
<div class="page-transition-wrap">

    <!-- BANNER HERO -->
    <div class="hero-parallax">
        
        <div class="hero-badges-wrapper">
            <div class="floating-badge d-none d-md-flex">
                <div class="bg-success text-white rounded-circle p-1 d-flex"><i data-lucide="shield-check" style="width: 18px;"></i></div>
                100% Hữu Cơ
            </div>
            <div class="floating-badge badge-highlight d-none d-lg-flex">
                <i data-lucide="tractor" style="width: 18px;"></i>
                100+ Nhà Vườn Uy Tín
            </div>
            <div class="floating-badge d-none d-md-flex">
                <div class="bg-primary text-white rounded-circle p-1 d-flex"><i data-lucide="truck" style="width: 18px;"></i></div>
                Giao Nhanh 24h
            </div>
        </div>
        
        <div class="container position-relative z-10">
            <h1 class="hero-title">Khám Phá Nông Sản Tươi Sạch</h1>
            <p class="hero-subtitle">
                <span id="sloganTypewriter" class="typewriter-text"></span>
            </p>
            
            <div class="glass-search-wrap mx-auto">
                <form action="index.php" method="GET" class="glass-search">
                    <i data-lucide="search" class="text-white ms-2 me-2" style="width: 20px;"></i>
                    <input type="text" name="search" placeholder="Bạn cần tìm mặt hàng nào?" value="<?= htmlspecialchars($search_kw) ?>">
                    
                    <select name="price" class="d-none d-md-block">
                        <option value="">Tất cả mức giá</option>
                        <option value="1" <?= $price_filter === '1' ? 'selected' : '' ?>>Dưới 50.000đ</option>
                        <option value="2" <?= $price_filter === '2' ? 'selected' : '' ?>>50.000đ - 100.000đ</option>
                        <option value="3" <?= $price_filter === '3' ? 'selected' : '' ?>>Trên 100.000đ</option>
                    </select>

                    <button type="submit" class="btn-search-glow ms-2">Tìm kiếm</button>
                </form>
            </div>
        </div>
        
        <!-- Sóng nối liền mạch với nền -->
        <div class="wave-bottom">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>
    </div>

    <!-- BƯỚC 2: KHU VỰC DANH MỤC CATEGORY CAROUSEL CHẠY NGANG -->
    <div class="container mb-5 position-relative z-10 reveal-up">
        <h4 class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: var(--text-main);"><i data-lucide="layout-grid" class="text-success"></i> Khám phá Danh mục</h4>
        
        <?php
        // Hàm tự động nhận diện từ khóa để gán Icon phù hợp
        function getCategoryIcon($catName) {
            $name = mb_strtolower(trim($catName), 'UTF-8');
            
            // ĐÃ FIX: Đưa "củ" lên kiểm tra đầu tiên để nó nhận Icon Cà rốt thay vì bị dính chữ "quả"
            if (strpos($name, 'củ') !== false) return 'carrot'; 
            if (strpos($name, 'trái cây') !== false || strpos($name, 'quả') !== false) return 'apple';
            if (strpos($name, 'rau') !== false) return 'leaf';
            if (strpos($name, 'thịt') !== false) return 'beef';
            if (strpos($name, 'cá') !== false || strpos($name, 'thủy sản') !== false) return 'fish';
            if (strpos($name, 'đặc sản') !== false) return 'gift';
            if (strpos($name, 'gạo') !== false || strpos($name, 'ngũ cốc') !== false) return 'wheat';
            
            return 'shopping-bag'; // Icon mặc định nếu không khớp từ khóa nào
        }
        ?>

        <div class="d-flex gap-3 overflow-auto custom-scrollbar pb-3 px-1">
            <!-- ĐÃ FIX: Nút TẤT CẢ SẢN PHẨM và Link Mỏ neo nhảy về #product-list -->
            <a href="index.php#product-list" class="category-card text-center text-decoration-none">
                <div class="cat-icon-box shadow-sm mb-2 mx-auto <?= ($search_kw === '') ? 'bg-success border-success' : '' ?>" style="transition: all 0.3s;">
                    <i data-lucide="layout-dashboard" class="<?= ($search_kw === '') ? 'text-white' : 'text-success' ?>" style="width:30px; height:30px;"></i>
                </div>
                <span class="fw-bold small" style="color: var(--text-main);">Tất cả</span>
            </a>

            <!-- Vòng lặp các danh mục từ Database -->
            <?php foreach($danhmuc_list as $cat): 
                $icon_name = getCategoryIcon($cat['TenDM']);
                $isActive = ($search_kw === $cat['TenDM']); // Kiểm tra xem danh mục này có đang được chọn không
            ?>
                <!-- ĐÃ FIX LỖI NHẢY TRANG: Thêm #product-list vào đuôi link -->
                <a href="?search=<?= urlencode($cat['TenDM']) ?>#product-list" class="category-card text-center text-decoration-none">
                    <!-- Nếu đang được chọn (isActive) thì đổi màu nền thành xanh, icon thành trắng -->
                    <div class="cat-icon-box shadow-sm mb-2 mx-auto <?= $isActive ? 'bg-success border-success' : '' ?>" style="transition: all 0.3s;">
                        <?php if(!empty($cat['HinhAnh'])): ?>
                            <!-- Nếu database có ảnh, gọi ảnh ra -->
                            <img src="<?= htmlspecialchars($cat['HinhAnh']) ?>" alt="<?= htmlspecialchars($cat['TenDM']) ?>">
                        <?php else: ?>
                            <!-- Nếu database bị trống ảnh (NULL), gọi icon tự động -->
                            <i data-lucide="<?= $icon_name ?>" class="<?= $isActive ? 'text-white' : 'text-success' ?>" style="width:30px; height:30px;"></i>
                        <?php endif; ?>
                    </div>
                    <span class="fw-bold small" style="color: var(--text-main);"><?= htmlspecialchars($cat['TenDM']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- KHU VỰC SẢN PHẨM CHÍNH -->
    <!-- ĐÃ GẮN MỎ NEO #product-list ĐỂ KHI BẤM DANH MỤC TRƯỢT VỀ ĐÚNG ĐÂY -->
    <div id="product-list" class="container mb-5 position-relative z-10">
        
        <!-- FLASH SALE -->
        <?php if (count($flashsale_list) > 0): ?>
        <div class="flash-sale-wrapper reveal-up">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-center mb-4 gap-3">
                <div class="fs-title">
                    <div style="background: white; border-radius: 50%; padding: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);"><i data-lucide="flame" style="width: 30px; height: 30px; fill: #e11d48;"></i></div>
                    GIỜ VÀNG GIÁ SỐC
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-danger fw-bold fs-6">KẾT THÚC TRONG:</span>
                    <div class="fs-timer" id="mainFlashSaleTimer" data-endtime="<?= strtotime($flashsale_list[0]['ThoiGianKetThuc']) * 1000 ?>">00:00:00</div>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
                <?php foreach($flashsale_list as $ns): 
                    $phan_tram_giam = round((($ns['GiaBan'] - $ns['GiaFlashSale']) / $ns['GiaBan']) * 100);
                ?>
                    <div class="col reveal-up">
                        <div class="card-product" style="border: 1px solid #fca5a5;">
                            <div class="img-box">
                                <div class="fs-ribbon">-<?= $phan_tram_giam ?>% SALE</div>
                                
                                <?php if($ns['SoLuongTon'] > 0): ?>
                                    <div class="badge-modern badge-stock"><i data-lucide="check" style="width:12px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                                <?php else: ?>
                                    <div class="badge-modern badge-stock text-danger"><i data-lucide="x" style="width:12px;"></i> Hết</div>
                                <?php endif; ?>

                                <?php if(!empty($ns['HinhAnh'])): ?>
                                    <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" alt="Ảnh">
                                <?php else: ?>
                                    <div class="w-100 h-100 bg-light"></div>
                                <?php endif; ?>
                                
                                <div class="action-bar">
                                    <?php if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                        <?php if($ns['SoLuongTon'] > 0): ?>
                                            <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn w-100 fw-bold text-white rounded-pill text-center" style="background: #e11d48; padding:10px; text-decoration:none;">SĂN NGAY</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-info">
                                <h5 class="product-name"><?= htmlspecialchars($ns['TenNS']) ?></h5>
                                
                                <div class="farm-box">
                                    <?php if(!empty($ns['AnhMat'])): ?>
                                        <img src="<?= htmlspecialchars($ns['AnhMat']) ?>" class="farm-avatar">
                                    <?php else: ?>
                                        <div class="farm-avatar bg-danger bg-opacity-10 d-flex align-items-center justify-content-center text-danger"><i data-lucide="tractor" style="width: 14px;"></i></div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="farm-name"><i data-lucide="store" style="width: 12px; color:#10b981;"></i> <?= htmlspecialchars($ns['TenVuon'] ?: $ns['HoTen']) ?></div>
                                        <div class="farm-meta">
                                            <span><i data-lucide="phone" style="width: 10px;"></i> <?= htmlspecialchars($ns['SoDienThoai'] ?? 'N/A') ?></span>
                                            <span><i data-lucide="map-pin" style="width: 10px;"></i> <?= htmlspecialchars($ns['DiaChi'] ?? 'VN') ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <div class="fs-3 fw-black text-danger lh-1"><?= number_format($ns['GiaFlashSale'], 0, ',', '.') ?>đ</div>
                                    <div class="text-muted text-decoration-line-through small mt-1"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- NÔNG SẢN THƯỜNG -->
        <div class="d-flex justify-content-between align-items-end mb-4 reveal-up mt-5">
            <h2 class="fw-black mb-0 d-flex align-items-center gap-3 fs-3" style="color: var(--text-main); transition: color 0.4s;">
                <?= ($search_kw !== '' || $price_filter !== '') ? 'Kết quả tìm kiếm' : 'Gợi Ý Dành Cho Bạn' ?>
            </h2>
            <?php if($search_kw !== '' || $price_filter !== ''): ?>
                <!-- ĐÃ SỬA NÚT XÓA BỘ LỌC CŨNG KÈM MỎ NEO #product-list -->
                <a href="index.php#product-list" class="btn btn-outline-success rounded-pill px-3 py-1 fw-bold shadow-sm" style="font-size: 0.85rem;">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5">
            <?php if(count($nongsan_list) > 0): ?>
                <?php foreach($nongsan_list as $ns): ?>
                    <div class="col reveal-up">
                        <div class="card-product">
                            <div class="img-box">
                                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                                    <div class="badge-modern badge-fee"><i data-lucide="percent" style="width:10px;"></i> Phí sàn: <?= floatval($ns['HoaHong'] ?? 3) ?>%</div>
                                <?php endif; ?>

                                <?php if($ns['SoLuongTon'] > 0): ?>
                                    <div class="badge-modern badge-stock"><i data-lucide="check" style="width:10px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                                <?php else: ?>
                                    <div class="badge-modern badge-stock text-danger"><i data-lucide="x" style="width:10px;"></i> Hết</div>
                                <?php endif; ?>

                                <?php if(!empty($ns['HinhAnh'])): ?>
                                    <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" alt="Ảnh">
                                <?php else: ?>
                                    <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center"><i data-lucide="image" class="text-muted opacity-25" style="width:40px; height:40px;"></i></div>
                                <?php endif; ?>

                                <div class="action-bar">
                                    <?php if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                        <?php if($ns['SoLuongTon'] > 0): ?>
                                            <a href="gio_hang.php?action=add&id=<?= $ns['MaNS'] ?>" class="btn btn-light rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px; color:#10b981;"><i data-lucide="shopping-cart" style="width: 18px;"></i></a>
                                            <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn flex-grow-1 fw-bold text-white rounded-pill d-flex align-items-center justify-content-center" style="background: #10b981; text-decoration:none; font-size: 0.9rem;">MUA NGAY</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-info">
                                <span class="tag-category"><?= htmlspecialchars($ns['TenDM']) ?></span>
                                <h5 class="product-name"><?= htmlspecialchars($ns['TenNS']) ?></h5>
                                
                                <div class="farm-box">
                                    <?php if(!empty($ns['AnhMat'])): ?>
                                        <img src="<?= htmlspecialchars($ns['AnhMat']) ?>" class="farm-avatar">
                                    <?php else: ?>
                                        <div class="farm-avatar bg-success bg-opacity-10 d-flex align-items-center justify-content-center text-success"><i data-lucide="tractor" style="width: 14px;"></i></div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="farm-name"><i data-lucide="store" style="width: 12px; color:#10b981;"></i> <?= htmlspecialchars($ns['TenVuon'] ?: $ns['HoTen']) ?></div>
                                        <div class="farm-meta">
                                            <span><i data-lucide="phone" style="width: 10px;"></i> <?= htmlspecialchars($ns['SoDienThoai'] ?? 'N/A') ?></span>
                                            <span><i data-lucide="map-pin" style="width: 10px;"></i> <?= htmlspecialchars($ns['DiaChi'] ?? 'VN') ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <span class="fs-4 fw-black text-success lh-1"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</span>
                                    <span class="text-muted fw-medium pb-1" style="font-size: 0.85rem;">/ <?= htmlspecialchars($ns['DonViTinh']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 reveal-up">
                    <div class="text-center py-5 rounded-4 shadow-sm border" style="background: var(--card-bg);">
                        <i data-lucide="search-x" class="text-muted mb-3" style="width: 50px; height: 50px; opacity:0.5;"></i>
                        <h4 class="fw-bold fs-5" style="color: var(--text-main);">Chưa có nông sản</h4>
                        <p class="text-muted mb-0 small">Không có mặt hàng nào khớp với tìm kiếm của bạn.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div> <!-- KẾT THÚC CLASS page-transition-wrap -->

<?php include 'footer.php'; ?>

<!-- Gọi file Script tách biệt -->
<script src="home_script.js"></script>