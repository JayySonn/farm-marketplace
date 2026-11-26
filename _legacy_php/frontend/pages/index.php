<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
require_once DB_PATH;
include LAYOUTS_PATH . '/header.php'; 

$database = new Database();
$db = $database->getConnection();
$nongsan_list = [];
$flashsale_list = []; 
$top_banchay = []; 

$default_img = 'https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=500&auto=format&fit=crop';

try {
    $tin_hot_query = $db->query("SELECT * FROM TinHot WHERE MaTin = 1")->fetch(PDO::FETCH_ASSOC);
    $ticker_news = $tin_hot_query['NoiDung'] ?? '';
    $is_ticker_active = $tin_hot_query['TrangThai'] ?? 0;
} catch (Exception $e) { $is_ticker_active = 0; }

try {
    $danhmuc_list = $db->query("SELECT * FROM danhmuc")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $danhmuc_list = []; }

// ------------------------------------------------------------------
// LẤY ĐÚNG TOP 5 BÁN CHẠY NHẤT
// ------------------------------------------------------------------
try {
    $query_top = "SELECT ns.MaNS, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.HinhAnh, ns.SoLuongTon,
                         nd.TenVuon, nd.HoTen, nd.AnhMat, nd.DiaChi, nd.SoDienThoai,
                         IFNULL((
                            SELECT SUM(ctdh.SoLuong) 
                            FROM chitietdonhang ctdh 
                            WHERE ctdh.MaNS = ns.MaNS
                         ), 0) AS TongDaBan
                  FROM nongsan ns 
                  JOIN nguoidung nd ON ns.MaNongDan = nd.MaND 
                  WHERE ns.TrangThaiDuyet = 1";
    $raw_top_banchay = $db->query($query_top)->fetchAll(PDO::FETCH_ASSOC);
    
    $grouped_top = [];
    foreach($raw_top_banchay as $t) {
        $ten_ns = trim($t['TenNS']);
        if(!isset($grouped_top[$ten_ns])) {
            $t['AnhBiaChinh'] = !empty($t['HinhAnh']) ? $t['HinhAnh'] : $default_img;
            $grouped_top[$ten_ns] = $t;
        } else {
            $grouped_top[$ten_ns]['TongDaBan'] += $t['TongDaBan']; 
        }
    }
    
    usort($grouped_top, function($a, $b) { return $b['TongDaBan'] <=> $a['TongDaBan']; });
    
    foreach ($grouped_top as $sp) {
        if ($sp['TongDaBan'] > 0) {
            $top_banchay[] = $sp;
        }
    }
    // CHỈ LẤY TOP 5 ĐỂ HIỂN THỊ
    $top_banchay = array_slice($top_banchay, 0, 5);
} catch (Exception $e) { $top_banchay = []; }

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

    $grouped_nongsan = [];
    foreach ($all_products as $p) {
        $anh_chuan = !empty($p['HinhAnh']) ? $p['HinhAnh'] : $default_img;
        
        if (!empty($p['MaFS'])) {
            $p['AnhBiaChinh'] = $anh_chuan;
            $flashsale_list[] = $p; 
        } else {
            $ten_ns = trim($p['TenNS']);
            $avatar = !empty($p['AnhMat']) ? $p['AnhMat'] : 'default';

            if (!isset($grouped_nongsan[$ten_ns])) {
                $p['SoNhaVuon'] = 1; 
                $p['DanhSachAvatar'] = [$avatar];
                $p['AnhBiaChinh'] = $anh_chuan;
                $grouped_nongsan[$ten_ns] = $p;
            } else {
                $grouped_nongsan[$ten_ns]['SoNhaVuon']++; 
                if(!in_array($avatar, $grouped_nongsan[$ten_ns]['DanhSachAvatar']) && count($grouped_nongsan[$ten_ns]['DanhSachAvatar']) < 3) {
                    $grouped_nongsan[$ten_ns]['DanhSachAvatar'][] = $avatar;
                }
                if ($p['GiaBan'] < $grouped_nongsan[$ten_ns]['GiaBan']) {
                    $grouped_nongsan[$ten_ns]['GiaBan'] = $p['GiaBan'];
                }
            }
        }
    }
    
    $nongsan_list_full = array_values($grouped_nongsan); 
    
    $so_sp_mot_trang = 12;
    $tong_so_sp = count($nongsan_list_full);
    $tong_so_trang = ceil($tong_so_sp / $so_sp_mot_trang);
    
    $trang_hien_tai = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if($trang_hien_tai < 1) $trang_hien_tai = 1;
    if($trang_hien_tai > $tong_so_trang && $tong_so_trang > 0) $trang_hien_tai = $tong_so_trang;
    
    $vitri_batdau = ($trang_hien_tai - 1) * $so_sp_mot_trang;
    $nongsan_list = array_slice($nongsan_list_full, $vitri_batdau, $so_sp_mot_trang);

} catch (PDOException $e) { echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>"; }
?>

<link rel="stylesheet" href="home_style.css">

<style>
    .hero-parallax { position: relative; overflow: hidden; }
    
    .top-bubbles-container {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        pointer-events: none;
        z-index: 5;
    }
    .bubble-card {
        position: absolute;
        pointer-events: auto; 
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 50px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 15px 6px 6px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        transition: transform 0.3s, background 0.3s;
        text-decoration: none;
        animation: floatBubble 6s ease-in-out infinite alternate;
    }
    .bubble-card:hover {
        transform: scale(1.1) translateY(-5px);
        background: rgba(16, 185, 129, 0.9);
        border-color: #10b981;
    }
    .bubble-img {
        width: 40px; height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
    }
    .bubble-info { color: #fff; }
    .bubble-rank {
        position: absolute; top: -5px; left: -5px;
        background: #f59e0b; color: #fff;
        width: 20px; height: 20px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.7rem; font-weight: bold;
        box-shadow: 0 2px 5px rgba(0,0,0,0.3);
    }
    
    @keyframes floatBubble {
        0% { transform: translateY(0px) rotate(0deg); }
        100% { transform: translateY(-15px) rotate(2deg); }
    }
    
    .b-1 { top: 12%; left: 6%; animation-delay: 0s; }    
    .b-2 { top: 15%; right: 6%; animation-delay: 0.7s; }  
    .b-3 { top: 72%; left: 8%; animation-delay: 1.2s; }   
    .b-4 { top: 68%; right: 8%; animation-delay: 1.8s; }  
    .b-5 { top: 42%; left: 2%; animation-delay: 0.4s; }   
    
    @media (max-width: 768px) {
        .top-bubbles-container { display: none; }
    }
</style>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($is_ticker_active == 1 && !empty($ticker_news)): ?>
<div class="news-ticker-wrap">
    <div class="ticker-label"><i data-lucide="zap" style="width: 20px;"></i> TIN HOT</div>
    <div class="ticker-content"><?= htmlspecialchars($ticker_news) ?></div>
</div>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

<canvas id="weatherCanvas" class="weather-canvas"></canvas>
<div class="theme-controller hidden" id="themeController">
    <button class="theme-toggle-btn" onclick="document.getElementById('themeController').classList.toggle('hidden')" title="Cài đặt giao diện"><i data-lucide="palette" style="animation: pulseSoft 2s infinite;"></i></button>
    <div class="fw-bold mb-2 text-center" style="font-size:0.95rem; color: var(--text-main); transition: color 0.4s;">Giao Diện Trực Quan</div>
    <button class="weather-btn active" onclick="setWeather('none', this)"><i data-lucide="sun" style="width:16px;"></i> Trời Quang</button>
    <button class="weather-btn" onclick="setWeather('firefly', this)"><i data-lucide="sparkles" style="width:16px;"></i> Sinh thái Đom đóm</button>
    <button class="weather-btn" onclick="setWeather('snow', this)"><i data-lucide="snowflake" style="width:16px;"></i> Mùa Đông</button>
    <button class="weather-btn" onclick="setWeather('rain', this)"><i data-lucide="cloud-rain" style="width:16px;"></i> Trời Mưa </button>
    <button class="weather-btn" onclick="setWeather('fog', this)"><i data-lucide="cloud-fog" style="width:16px;"></i> Sương Mù Sớm</button>
    <div class="form-check form-switch mt-2 pb-2 border-bottom border-secondary border-opacity-25"><input class="form-check-input" type="checkbox" role="switch" id="autoWeatherSwitch" onchange="toggleAutoWeather()"><label class="form-check-label small fw-bold text-success" for="autoWeatherSwitch">Tự đổi (15p/lần)</label></div>
    <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" role="switch" id="darkModeSwitch" onchange="toggleDarkMode()"><label class="form-check-label small fw-bold" style="color: var(--text-main); transition: color 0.4s;" for="darkModeSwitch">Chế độ Ban Đêm</label></div>
</div>

<div class="page-transition-wrap">

    <!-- BANNER HERO -->
    <div class="hero-parallax">
        
        <div class="top-bubbles-container">
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
            // Đã xóa điều kiện chặn, giờ Top 5 sẽ luôn luôn hiển thị trên Banner
            if(count($top_banchay) > 0):
                $positions = ['b-1', 'b-2', 'b-3', 'b-4', 'b-5']; 
                $max_bubbles = min(5, count($top_banchay)); 
                for($i = 0; $i < $max_bubbles; $i++):
                    $ns = $top_banchay[$i];
                    $rank = $i + 1;
                    $pos_class = $positions[$i];
            ?>
                <a href="chi_tiet.php?ten=<?= urlencode($ns['TenNS']) ?>" class="bubble-card <?= $pos_class ?>" title="<?= number_format($ns['TongDaBan']) ?> Lượt mua">
                    <div class="bubble-rank"><?= $rank ?></div>
                    <img src="<?= htmlspecialchars($ns['AnhBiaChinh']) ?>" class="bubble-img">
                    <div class="bubble-info">
                        <div class="fw-bold" style="font-size: 0.85rem; line-height: 1.2;"><?= htmlspecialchars($ns['TenNS']) ?></div>
                        <div class="text-warning fw-black" style="font-size: 0.75rem;"><i data-lucide="trending-up" style="width: 10px;"></i> Đã bán <?= number_format($ns['TongDaBan']) ?></div>
                    </div>
                </a>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                endfor;
            else: 
            ?>
                <div class="bubble-card b-1" style="opacity: 0.7;">
                    <div class="bubble-rank">1</div>
                    <div class="bubble-img bg-light d-flex align-items-center justify-content-center"><i data-lucide="shopping-bag" class="text-muted"></i></div>
                    <div class="bubble-info">
                        <div class="fw-bold" style="font-size: 0.85rem; line-height: 1.2;">Chưa có Top 1</div>
                        <div class="text-warning fw-black" style="font-size: 0.75rem;">Đang chờ người mua...</div>
                    </div>
                </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
        </div>

        <div class="hero-badges-wrapper">
            <div class="floating-badge d-none d-md-flex"><div class="bg-success text-white rounded-circle p-1 d-flex"><i data-lucide="shield-check" style="width: 18px;"></i></div> 100% Hữu Cơ</div>
            <div class="floating-badge badge-highlight d-none d-lg-flex"><i data-lucide="tractor" style="width: 18px;"></i> 100+ Nhà Vườn Uy Tín</div>
            <div class="floating-badge d-none d-md-flex"><div class="bg-primary text-white rounded-circle p-1 d-flex"><i data-lucide="truck" style="width: 18px;"></i></div> Giao Nhanh 24h</div>
        </div>
        
        <div class="container position-relative z-10">
            <h1 class="hero-title">Khám Phá Nông Sản Tươi Sạch</h1>
            <p class="hero-subtitle"><span id="sloganTypewriter" class="typewriter-text"></span></p>
            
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
        
        <div class="wave-bottom">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>
    </div>

    <!-- DANH MỤC -->
    <style>
        .category-filter-wrap { display: flex; gap: 15px; overflow-x: auto; padding-bottom: 20px; scrollbar-width: none; }
        .category-filter-wrap::-webkit-scrollbar { display: none; }
        .category-pill { display: inline-flex; align-items: center; gap: 10px; padding: 12px 24px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 50px; color: var(--text-main); font-weight: 600; font-size: 0.95rem; text-decoration: none; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); backdrop-filter: blur(10px); white-space: nowrap; }
        .category-pill:hover { background: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.4); transform: translateY(-4px); color: #10b981; box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1); }
        .category-pill.active { background: linear-gradient(135deg, #10b981, #059669); border-color: transparent; color: #ffffff !important; box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3); }
        .category-pill i { width: 20px; height: 20px; transition: transform 0.3s; }
        .category-pill:hover i { transform: scale(1.15); }
        .category-pill.active i { color: #ffffff !important; }
    </style>

    <div class="container mb-5 position-relative z-10 reveal-up">
        <h4 class="fw-bold mb-4 d-flex align-items-center gap-2" style="color: var(--text-main);">
            <i data-lucide="layout-grid" class="text-success"></i> Khám phá Danh mục
        </h4>
        
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
        function getCategoryIcon($catName) {
            $name = mb_strtolower(trim($catName), 'UTF-8');
            if (strpos($name, 'củ') !== false) return 'carrot'; 
            if (strpos($name, 'trái cây') !== false || strpos($name, 'quả') !== false) return 'apple';
            if (strpos($name, 'rau') !== false) return 'leaf';
            if (strpos($name, 'thịt') !== false) return 'beef';
            if (strpos($name, 'cá') !== false || strpos($name, 'thủy sản') !== false) return 'fish';
            if (strpos($name, 'đặc sản') !== false) return 'gift';
            if (strpos($name, 'gạo') !== false || strpos($name, 'ngũ cốc') !== false) return 'wheat';
            return 'shopping-bag';
        }
        ?>

        <div class="category-filter-wrap px-2">
            <a href="index.php#product-list" class="category-pill <?= ($search_kw === '') ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard" class="<?= ($search_kw === '') ? 'text-white' : 'text-success' ?>"></i>
                <span>Tất cả</span>
            </a>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($danhmuc_list as $cat): 
                $icon_name = getCategoryIcon($cat['TenDM']);
                $isActive = ($search_kw === $cat['TenDM']); 
            ?>
                <a href="?search=<?= urlencode($cat['TenDM']) ?>#product-list" class="category-pill <?= $isActive ? 'active' : '' ?>">
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($cat['HinhAnh'])): ?>
                        <img src="<?= htmlspecialchars($cat['HinhAnh']) ?>" alt="<?= htmlspecialchars($cat['TenDM']) ?>" style="width: 22px; height: 22px; border-radius: 50%; object-fit: cover;">
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                        <i data-lucide="<?= $icon_name ?>" class="<?= $isActive ? 'text-white' : 'text-success' ?>"></i>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    <span><?= htmlspecialchars($cat['TenDM']) ?></span>
                </a>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
        </div>
    </div>

    <div class="position-relative z-10">

        <!-- 1. KHỐI FLASH SALE (ĐÃ THÊM ID) -->
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (count($flashsale_list) > 0): ?>
        <div id="flash-sale-section" class="container mb-5" style="scroll-margin-top: 80px;">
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
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($flashsale_list as $ns): 
                        $phan_tram_giam = round((($ns['GiaBan'] - $ns['GiaFlashSale']) / $ns['GiaBan']) * 100);
                    ?>
                        <div class="col reveal-up">
                            <div class="card-product" style="border: 1px solid #fca5a5;">
                                <div class="img-box">
                                    <div class="fs-ribbon">-<?= $phan_tram_giam ?>% SALE</div>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($ns['SoLuongTon'] > 0): ?>
                                        <div class="badge-modern badge-stock"><i data-lucide="check" style="width:12px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                        <div class="badge-modern badge-stock text-danger"><i data-lucide="x" style="width:12px;"></i> Hết</div>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

                                    <img src="<?= htmlspecialchars($ns['AnhBiaChinh']) ?>" alt="Ảnh">
                                    
                                    <div class="action-bar">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($ns['SoLuongTon'] > 0): ?>
                                                <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn w-100 fw-bold text-white rounded-pill text-center" style="background: #e11d48; padding:10px; text-decoration:none;">
                                                    <i data-lucide="zap" style="width: 18px;"></i> SĂN NGAY
                                                </a>
                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                    </div>
                                </div>

                                <div class="card-info d-flex flex-column" style="flex-grow: 1;">
                                    <h5 class="product-name"><?= htmlspecialchars($ns['TenNS']) ?></h5>
                                    
                                    <div class="farm-box">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($ns['AnhMat'])): ?>
                                            <img src="<?= htmlspecialchars($ns['AnhMat']) ?>" class="farm-avatar">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                            <div class="farm-avatar bg-danger bg-opacity-10 d-flex align-items-center justify-content-center text-danger"><i data-lucide="tractor" style="width: 14px;"></i></div>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                        <div>
                                            <div class="farm-name"><i data-lucide="store" style="width: 12px; color:#10b981;"></i> <?= htmlspecialchars($ns['TenVuon'] ?: $ns['HoTen']) ?></div>
                                            <div class="farm-meta">
                                                <span><i data-lucide="map-pin" style="width: 10px;"></i> <?= htmlspecialchars($ns['DiaChi'] ?? 'VN') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-auto pt-3">
                                        <div class="fs-3 fw-black text-danger lh-1"><?= number_format($ns['GiaFlashSale'], 0, ',', '.') ?>đ</div>
                                        <div class="text-muted text-decoration-line-through small mt-1"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                </div>
            </div>
        </div>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

        <!-- 3. NÔNG SẢN THƯỜNG -->
        <style>
            .farm-box-neutral { background: rgba(255, 255, 255, 0.03); border: 1px dashed rgba(255, 255, 255, 0.15); border-radius: 12px; padding: 8px 12px; transition: all 0.2s ease; cursor: pointer; }
            .farm-box-neutral:hover { background: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.4); transform: translateY(-2px); }
        </style>

        <div id="product-list" class="container mb-5" style="scroll-margin-top: 80px;">
            <div class="d-flex justify-content-between align-items-end mb-4 reveal-up">
                <h2 class="fw-black mb-0 d-flex align-items-center gap-3 fs-3" style="color: var(--text-main); transition: color 0.4s;">
                    <?= ($search_kw !== '' || $price_filter !== '') ? 'Kết quả tìm kiếm' : 'Gợi Ý Dành Cho Bạn' ?>
                </h2>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($search_kw !== '' || $price_filter !== ''): ?>
                    <a href="index.php#product-list" class="btn btn-outline-success rounded-pill px-3 py-1 fw-bold shadow-sm" style="font-size: 0.85rem;">Xóa bộ lọc</a>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5">
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(count($nongsan_list) > 0): ?>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($nongsan_list as $ns): ?>
                        <div class="col reveal-up">
                            <div class="card-product">
                                <div class="img-box">
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                                        <div class="badge-modern badge-fee"><i data-lucide="percent" style="width:10px;"></i> Phí sàn: <?= floatval($ns['HoaHong'] ?? 3) ?>%</div>
                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                    
                                    <div class="action-bar">
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                            <a href="chi_tiet.php?ten=<?= urlencode($ns['TenNS']) ?>" class="btn flex-grow-1 fw-bold text-white rounded-pill d-flex align-items-center justify-content-center gap-2" style="background: #10b981; text-decoration:none; font-size: 0.9rem; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);">
                                                <i data-lucide="list" style="width: 18px;"></i> CHỌN NHÀ CUNG CẤP
                                            </a>
                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                    </div>
                                    
                                    <img src="<?= htmlspecialchars($ns['AnhBiaChinh']) ?>" alt="Ảnh">
                                </div>

                                <div class="card-info d-flex flex-column" style="flex-grow: 1;">
                                    <span class="tag-category"><?= htmlspecialchars($ns['TenDM']) ?></span>
                                    <h5 class="product-name"><?= htmlspecialchars($ns['TenNS']) ?></h5>
                                    
                                    <div class="mt-2">
                                        <a href="chi_tiet.php?ten=<?= urlencode($ns['TenNS']) ?>#so-sanh" class="text-decoration-none d-flex flex-column farm-box-neutral w-100">
                                            
                                            <div class="text-warning mb-2 fw-medium d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                <i data-lucide="mouse-pointer-click" style="width: 12px; margin-top: -2px;"></i> Nhấn vào ảnh để xem các chủ vườn
                                            </div>
                                            
                                            <div class="d-flex align-items-center gap-2">
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($ns['SoNhaVuon'] > 1): ?>
                                                    <div class="avatar-group">
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($ns['DanhSachAvatar'] as $avt): ?>
                                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($avt !== 'default'): ?>
                                                                <img src="<?= htmlspecialchars($avt) ?>" class="farm-avatar-overlap">
                                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                                <div class="farm-avatar-overlap d-flex align-items-center justify-content-center text-white"><i data-lucide="user" style="width:14px;"></i></div>
                                                            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($ns['SoNhaVuon'] > count($ns['DanhSachAvatar'])): ?>
                                                            <div class="avatar-more">+<?= $ns['SoNhaVuon'] - count($ns['DanhSachAvatar']) ?></div>
                                                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                    </div>
                                                    <span class="text-light opacity-75" style="font-size: 0.8rem;">(<?= $ns['SoNhaVuon'] ?> nhà vườn)</span>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if(!empty($ns['DanhSachAvatar'][0]) && $ns['DanhSachAvatar'][0] !== 'default'): ?>
                                                        <img src="<?= htmlspecialchars($ns['DanhSachAvatar'][0]) ?>" class="farm-avatar" style="border: 2px solid #10b981; width: 32px; height: 32px; margin: 0;">
                                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                                                        <div class="farm-avatar bg-success bg-opacity-10 d-flex align-items-center justify-content-center text-success" style="border: 2px solid #10b981; width: 32px; height: 32px; margin: 0;"><i data-lucide="tractor" style="width: 14px;"></i></div>
                                                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                                    <span class="text-light opacity-75" style="font-size: 0.8rem;">(1 nhà vườn)</span>
                                                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                                            </div>
                                            
                                        </a>
                                    </div>
                                    
                                    <div class="mt-auto pt-3">
                                        <span class="fs-4 fw-black text-success lh-1">
                                            <?= $ns['SoNhaVuon'] > 1 ? '<span class="fs-6 text-muted fw-bold">Từ</span> ' : '' ?><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ
                                        </span>
                                        <span class="text-muted fw-medium pb-1" style="font-size: 0.85rem;">/ <?= htmlspecialchars($ns['DonViTinh']) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
                    <div class="col-12 reveal-up">
                        <div class="text-center py-5 rounded-4 shadow-sm border" style="background: var(--card-bg);">
                            <i data-lucide="search-x" class="text-muted mb-3" style="width: 50px; height: 50px; opacity:0.5;"></i>
                            <h4 class="fw-bold fs-5" style="color: var(--text-main);">Chưa có nông sản</h4>
                            <p class="text-muted mb-0 small">Không có mặt hàng nào khớp với tìm kiếm của bạn.</p>
                        </div>
                    </div>
                <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
            </div>

            <!-- GIAO DIỆN PHÂN TRANG -->
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($tong_so_trang > 1): ?>
            <nav aria-label="Page navigation" class="mt-5 mb-3 reveal-up">
                <ul class="pagination justify-content-center pagination-lg gap-2">
                    <li class="page-item <?= ($trang_hien_tai <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link rounded-circle border-0 shadow-sm d-flex align-items-center justify-content-center" href="?page=<?= $trang_hien_tai - 1 ?><?= ($search_kw!='')?'&search='.urlencode($search_kw):'' ?>#product-list" style="width: 45px; height: 45px; background: var(--card-bg); color: var(--text-main);"><i data-lucide="chevron-left" style="width: 18px;"></i></a>
                    </li>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; for($i = 1; $i <= $tong_so_trang; $i++): ?>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if($i == 1 || $i == $tong_so_trang || ($i >= $trang_hien_tai - 2 && $i <= $trang_hien_tai + 2)): ?>
                            <li class="page-item <?= ($i == $trang_hien_tai) ? 'active' : '' ?>">
                                <a class="page-link rounded-circle border-0 shadow-sm d-flex align-items-center justify-content-center fw-bold" href="?page=<?= $i ?><?= ($search_kw!='')?'&search='.urlencode($search_kw):'' ?>#product-list" style="width: 45px; height: 45px; <?= ($i == $trang_hien_tai) ? 'background: #10b981; color: white;' : 'background: var(--card-bg); color: var(--text-main);' ?>"><?= $i ?></a>
                            </li>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; elseif($i == $trang_hien_tai - 3 || $i == $trang_hien_tai + 3): ?>
                            <li class="page-item disabled"><span class="page-link border-0 bg-transparent text-muted">...</span></li>
                        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endfor; ?>
                    <li class="page-item <?= ($trang_hien_tai >= $tong_so_trang) ? 'disabled' : '' ?>">
                        <a class="page-link rounded-circle border-0 shadow-sm d-flex align-items-center justify-content-center" href="?page=<?= $trang_hien_tai + 1 ?><?= ($search_kw!='')?'&search='.urlencode($search_kw):'' ?>#product-list" style="width: 45px; height: 45px; background: var(--card-bg); color: var(--text-main);"><i data-lucide="chevron-right" style="width: 18px;"></i></a>
                    </li>
                </ul>
            </nav>
            <div class="text-center text-muted small reveal-up">Trang <?= $trang_hien_tai ?> / <?= $tong_so_trang ?></div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>

        </div>

    </div> 
</div> 

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>
<script src="home_script.js"></script>

<!-- JAVASCRIPT ĐỂ TỰ ĐỘNG TRƯỢT XUỐNG KHI TÌM KIẾM -->
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if ($is_searching): ?>
<script>
    window.addEventListener('DOMContentLoaded', (event) => {
        setTimeout(() => {
            const flashSaleSection = document.getElementById('flash-sale-section');
            const productListSection = document.getElementById('product-list');
            
            // Nếu có kết quả Flash Sale thì ưu tiên trượt tới Flash Sale, nếu không thì trượt tới Danh sách bình thường
            if (flashSaleSection) {
                flashSaleSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else if (productListSection) {
                productListSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 400); // Đợi 0.4s để giao diện render xong rồi mới cuộn mượt mà
    });
</script>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>