<?php
require_once 'Database.php';
include 'header.php'; 

$database = new Database();
$db = $database->getConnection();
$nongsan_list = [];
$flashsale_list = []; 

// LẤY DỮ LIỆU TIN HOT TỪ DATABASE (Do Admin cài đặt)
try {
    $tin_hot_query = $db->query("SELECT * FROM TinHot WHERE MaTin = 1")->fetch(PDO::FETCH_ASSOC);
    $ticker_news = $tin_hot_query['NoiDung'] ?? '';
    $is_ticker_active = $tin_hot_query['TrangThai'] ?? 0;
} catch (Exception $e) {
    $is_ticker_active = 0; // Tắt nếu chưa có bảng
}

// XỬ LÝ LOGIC TÌM KIẾM VÀ LỌC GIÁ
$search_kw = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_filter = isset($_GET['price']) ? $_GET['price'] : '';

$where_clauses = ["ns.TrangThaiDuyet = 1", "ns.SoLuongTon > 0"];
$params = [];

if ($search_kw !== '') {
    $where_clauses[] = "(ns.TenNS LIKE :search OR dm.TenDM LIKE :search)";
    $params[':search'] = "%{$search_kw}%";
}

if ($price_filter === '1') {
    $where_clauses[] = "ns.GiaBan < 50000"; 
} elseif ($price_filter === '2') {
    $where_clauses[] = "ns.GiaBan BETWEEN 50000 AND 100000"; 
} elseif ($price_filter === '3') {
    $where_clauses[] = "ns.GiaBan > 100000"; 
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

try {
    $query = "SELECT ns.MaNS, ns.TenNS, ns.GiaBan, ns.DonViTinh, ns.MoTa, ns.HinhAnh, ns.SoLuongTon, ns.MaDM,
                     nd.HoTen, nd.TenVuon, nd.SoDienThoai, nd.DiaChi, nd.AnhMat, 
                     dm.TenDM, dm.HoaHong,
                     fs.MaFS, ctfs.GiaFlashSale, fs.ThoiGianKetThuc
              FROM NongSan ns 
              JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND 
              JOIN DanhMuc dm ON ns.MaDM = dm.MaDM 
              LEFT JOIN ChiTietFlashSale ctfs ON ns.MaNS = ctfs.MaNS
              LEFT JOIN FlashSale fs ON ctfs.MaFS = fs.MaFS AND fs.TrangThai = 1 
                      AND NOW() >= fs.ThoiGianBatDau AND NOW() <= fs.ThoiGianKetThuc
              $where_sql
              ORDER BY fs.MaFS DESC, ns.MaNS DESC";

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

<style>
    /* HIỆU ỨNG CHẠY CHỮ (TICKER) */
    .news-ticker-wrap {
        background: #dc2626; color: white; padding: 8px 0; overflow: hidden;
        white-space: nowrap; box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        position: relative; z-index: 100; display: flex; align-items: center;
    }
    .ticker-label {
        background: #991b1b; padding: 8px 20px; font-weight: 800; text-transform: uppercase;
        position: absolute; left: 0; z-index: 2; display: flex; align-items: center; gap: 8px;
    }
    .ticker-content {
        display: inline-block; white-space: nowrap; animation: ticker 25s linear infinite;
        font-weight: 600; font-size: 0.95rem; padding-left: 100%;
    }
    @keyframes ticker {
        0% { transform: translate3d(0, 0, 0); }
        100% { transform: translate3d(-100%, 0, 0); } 
    }
    .news-ticker-wrap:hover .ticker-content { animation-play-state: paused; cursor: pointer; } 

    /* HERO SECTION */
    .hero-section { padding: 3rem 2rem 5rem 2rem; position: relative; text-align: center; z-index: 2; }
    .hero-content-box { background: rgba(5, 20, 10, 0.45); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.15); padding: 3.5rem 4rem; border-radius: 2rem; display: inline-block; box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
    .hero-title { color: #ffffff; font-weight: 800; letter-spacing: -0.02em; font-size: 3.5rem; text-shadow: 0 4px 15px rgba(0,0,0,0.6); }
    .hero-subtitle { color: rgba(255,255,255,0.95); text-shadow: 0 2px 5px rgba(0,0,0,0.5); font-size: 1.2rem; margin-top: 1rem; transition: opacity 0.5s ease; min-height: 30px; }
    
    .search-box-container { background: rgba(255, 255, 255, 0.95); border-radius: 50px; padding: 0.4rem; box-shadow: 0 15px 35px rgba(0,0,0,0.2); transition: all 0.3s ease; border: 2px solid transparent; z-index: 2; position: relative;}
    .search-box-container:focus-within { background: #ffffff; box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3); border: 2px solid rgba(16, 185, 129, 0.5); }
    .search-input { border: none; background: transparent; color: #334155; font-weight: 500; font-size: 1.05rem; box-shadow: none !important;}
    .filter-select { cursor: pointer; color: #475569; font-weight: 500; box-shadow: none !important; }

    /* THẺ SẢN PHẨM */
    .card-nongsan { border: none; border-radius: 1.25rem; background: #ffffff; color: #334155; transition: all 0.4s; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3); overflow: hidden; position: relative; }
    .card-nongsan:hover { transform: translateY(-8px); box-shadow: 0 20px 35px rgba(0, 0, 0, 0.4); }
    .img-wrapper { height: 220px; overflow: hidden; background: #f1f5f9; position: relative; }
    .img-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
    .card-nongsan:hover .img-wrapper img { transform: scale(1.08); }
    
    .stock-badge { position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(4px); padding: 0.4rem 0.8rem; border-radius: 50px; font-size: 0.8rem; font-weight: 700; color: #334155; z-index: 10;}
    .commission-badge { position: absolute; top: 12px; left: 12px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(4px); padding: 0.3rem 0.6rem; border-radius: 8px; font-size: 0.75rem; font-weight: 700; color: #dc2626; border: 1px solid #fecaca; z-index: 10; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    
    .seller-info-box { background: #f8fafc; border-radius: 1rem; padding: 0.8rem; margin-bottom: 1.2rem; border: 1px solid #e2e8f0; transition: background 0.3s; }
    .card-nongsan:hover .seller-info-box { background: #f0fdf4; border-color: #bbf7d0; }
    .seller-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #10b981; padding: 2px; background: #fff;}
    .seller-details { font-size: 0.75rem; line-height: 1.4; overflow: hidden;}
    .seller-name { font-size: 0.85rem; font-weight: 700; color: #0f172a; margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* FLASH SALE NỔI BẬT KHU VỰC RIÊNG */
    .flash-sale-container { background: linear-gradient(135deg, rgba(254, 226, 226, 0.9), rgba(254, 240, 138, 0.9)); border: 2px solid #ef4444; border-radius: 2rem; padding: 2.5rem; box-shadow: 0 15px 35px rgba(239, 68, 68, 0.3); margin-bottom: 4rem; position: relative; }
    .flash-sale-badge { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(90deg, #ef4444 0%, #f97316 100%); color: white; padding: 0.4rem 0.8rem; font-size: 0.85rem; font-weight: 700; z-index: 10; display: flex; justify-content: space-between; align-items: center;}
    .fs-ribbon { position: absolute; top: 12px; left: -8px; background: #ef4444; color: white; font-weight: bold; font-size: 0.7rem; padding: 4px 12px; border-radius: 0 4px 4px 0; z-index: 11; box-shadow: 2px 2px 5px rgba(0,0,0,0.2); text-transform: uppercase; letter-spacing: 1px; }
    .fs-ribbon::after { content: ''; position: absolute; bottom: -6px; left: 0; border-top: 6px solid #b91c1c; border-left: 8px solid transparent; }
    .countdown-timer-main { background: #b91c1c; padding: 8px 15px; border-radius: 8px; font-variant-numeric: tabular-nums; font-family: monospace; font-size: 1.5rem; box-shadow: inset 0 2px 4px rgba(0,0,0,0.3); letter-spacing: 2px; }

    /* ========================================= */
    /* HIỆU ỨNG THỜI TIẾT & CHẾ ĐỘ BAN ĐÊM       */
    /* ========================================= */
    .weather-canvas { position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 1; }
    
    .theme-controller {
        position: fixed; bottom: 30px; right: 30px; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px);
        padding: 15px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); z-index: 1000;
        display: flex; flex-direction: column; gap: 10px; border: 1px solid rgba(0,0,0,0.1); transition: transform 0.3s;
    }
    .theme-controller.hidden { transform: translateX(120%); }
    .theme-toggle-btn { position: absolute; left: -45px; top: 10px; background: white; border: none; border-radius: 50% 0 0 50%; padding: 10px; cursor: pointer; box-shadow: -5px 0 10px rgba(0,0,0,0.1); }
    
    .weather-btn { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 12px; cursor: pointer; font-weight: 600; color: #334155; transition: all 0.2s; display: flex; align-items: center; gap: 8px; }
    .weather-btn.active { background: #10b981; color: white; border-color: #059669; }
    
    /* ĐÃ NÂNG CẤP: Chế độ ban đêm dùng nền Phong cảnh tối thay vì Đen thui */
    body.dark-mode { background: #0f172a !important; color: #e2e8f0; }
    body.dark-mode::before { 
        content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        /* Sử dụng ảnh rừng núi ban đêm mờ ảo của Unsplash kết hợp với lớp phủ tối */
        background: linear-gradient(rgba(15, 23, 42, 0.85), rgba(15, 23, 42, 0.9)), url('https://images.unsplash.com/photo-1472214103451-9374bd1c798e?q=80&w=2000&auto=format&fit=crop') center/cover no-repeat;
        z-index: 0; pointer-events: none; 
    }
</style>

<!-- CHỈ HIỂN THỊ DẢI BĂNG NẾU ADMIN ĐANG BẬT -->
<?php if($is_ticker_active == 1 && !empty($ticker_news)): ?>
<div class="news-ticker-wrap">
    <div class="ticker-label">
        <i data-lucide="megaphone" style="width: 18px; fill: currentColor;"></i> TIN HOT
    </div>
    <div class="ticker-content">
        <?= htmlspecialchars($ticker_news) ?>
    </div>
</div>
<?php endif; ?>

<!-- BẢNG ĐIỀU KHIỂN HIỆU ỨNG THỜI TIẾT TÙY CHỈNH -->
<canvas id="weatherCanvas" class="weather-canvas"></canvas>
<div class="theme-controller hidden" id="themeController">
    <button class="theme-toggle-btn" onclick="document.getElementById('themeController').classList.toggle('hidden')">
        <i data-lucide="settings"></i>
    </button>
    <div class="fw-bold text-dark mb-1 text-center" style="font-size:0.9rem;">Hiệu Ứng Bốn Mùa</div>
    
    <button class="weather-btn active" onclick="setWeather('none', this)"><i data-lucide="sun"></i> Trời Quang</button>
    <button class="weather-btn" onclick="setWeather('snow', this)"><i data-lucide="snowflake"></i> Tuyết Rơi</button>
    <button class="weather-btn" onclick="setWeather('rain', this)"><i data-lucide="cloud-rain"></i> Mưa Nhẹ</button>
    <button class="weather-btn" onclick="setWeather('fog', this)"><i data-lucide="cloud-fog"></i> Sương Mù</button>
    
    <!-- ĐÃ NÂNG CẤP: NÚT BẬT TẮT ĐỔI HIỆU ỨNG TỰ ĐỘNG -->
    <div class="form-check form-switch mt-1 pb-2 border-bottom">
        <input class="form-check-input" type="checkbox" role="switch" id="autoWeatherSwitch" onchange="toggleAutoWeather()">
        <label class="form-check-label small fw-bold text-primary" for="autoWeatherSwitch">Tự đổi thời tiết (15p)</label>
    </div>
    
    <div class="form-check form-switch mt-1">
        <input class="form-check-input" type="checkbox" role="switch" id="darkModeSwitch" onchange="toggleDarkMode()">
        <label class="form-check-label small fw-bold text-dark" for="darkModeSwitch">Chế độ Ban Đêm</label>
    </div>
</div>


<div class="container mt-4 mb-3 animate-fade-up">
    <div class="hero-section">
        <div class="hero-content-box">
            <h1 class="hero-title">Khám Phá Nông Sản Tươi Sạch</h1>
            <p class="hero-subtitle" id="sloganText">Mua trực tiếp từ vườn, đảm bảo tươi ngon, cắt giảm trung gian.</p>
        </div>
    </div>
</div>

<div class="container mb-5 position-relative" style="z-index: 2;">
    <!-- THANH TÌM KIẾM -->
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

    <!-- KHU VỰC FLASH SALE NỔI BẬT -->
    <?php if (count($flashsale_list) > 0): ?>
    <div class="flash-sale-container animate-fade-up">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom border-danger border-opacity-25">
            <h2 class="fw-bold text-danger mb-3 mb-md-0 d-flex align-items-center gap-2" style="text-shadow: 1px 1px 0 #fff;">
                <i data-lucide="zap" style="width: 36px; height: 36px; fill: #ef4444;"></i> FLASH SALE ĐANG DIỄN RA
            </h2>
            
            <div class="d-flex align-items-center gap-3 text-white fw-bold">
                <span class="text-danger">KẾT THÚC TRONG:</span>
                <div class="countdown-timer-main text-white" id="mainFlashSaleTimer" data-endtime="<?= strtotime($flashsale_list[0]['ThoiGianKetThuc']) * 1000 ?>">00:00:00</div>
            </div>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            <?php foreach($flashsale_list as $ns): 
                $phan_tram_giam = round((($ns['GiaBan'] - $ns['GiaFlashSale']) / $ns['GiaBan']) * 100);
            ?>
                <div class="col">
                    <div class="card card-nongsan h-100 flex-column border border-danger border-opacity-50 shadow">
                        <div class="img-wrapper">
                            <div class="fs-ribbon">-<?= $phan_tram_giam ?>%</div>
                            
                            <?php if($ns['SoLuongTon'] > 0): ?>
                                <div class="stock-badge text-success"><i data-lucide="check-circle" style="width: 14px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                            <?php else: ?>
                                <div class="stock-badge text-danger"><i data-lucide="x-circle" style="width: 14px;"></i> Hết hàng</div>
                            <?php endif; ?>

                            <?php if(!empty($ns['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" alt="Ảnh">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex justify-content-center align-items-center bg-light"><i data-lucide="image-off" class="text-muted"></i></div>
                            <?php endif; ?>
                            
                            <div class="flash-sale-badge">
                                <span><i data-lucide="flame" style="width: 14px; fill: white;"></i> Bán chạy</span>
                                <span>🔥</span>
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <h5 class="card-title fw-bold text-dark mb-3" style="font-size: 1.1rem; line-height: 1.4; height: 3.08rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($ns['TenNS']) ?>
                            </h5>
                            
                            <div class="seller-info-box d-flex align-items-center gap-2 bg-white border-danger border-opacity-25 py-2 px-3 mb-3">
                                <i data-lucide="store" class="text-danger" style="width: 16px;"></i>
                                <div class="seller-name text-danger mb-0 flex-grow-1"><?= htmlspecialchars($ns['TenVuon'] ?: $ns['HoTen']) ?></div>
                            </div>
                            
                            <div class="mt-auto pt-2">
                                <div class="mb-3 d-flex align-items-end flex-wrap gap-2">
                                    <span class="fs-3 fw-bold text-danger"><?= number_format($ns['GiaFlashSale'], 0, ',', '.') ?>đ</span>
                                    <span class="text-muted text-decoration-line-through small pb-1"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</span>
                                </div>
                                
                                <?php if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                    <?php if($ns['SoLuongTon'] > 0): ?>
                                        <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn btn-danger w-100 fw-bold shadow py-2 text-uppercase" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none;">
                                            Săn Ngay
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary w-100 opacity-50" disabled>Hết suất Sale</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn btn-light border w-100 text-muted" disabled>Chủ vườn (Không mua được)</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- DANH SÁCH NÔNG SẢN THÔNG THƯỜNG -->
    <div class="d-flex justify-content-between align-items-end mb-4 animate-fade-up">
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
            <?php $delay = 0.1; foreach($nongsan_list as $ns): ?>
                <div class="col animate-fade-up" style="animation-delay: <?= $delay ?>s;">
                    <div class="card card-nongsan h-100 flex-column border-0">
                        <div class="img-wrapper">
                            <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2): ?>
                                <div class="commission-badge">
                                    <i data-lucide="info" style="width: 12px;" class="d-inline mb-1"></i> Phí sàn: <?= floatval($ns['HoaHong'] ?? 3) ?>%
                                </div>
                            <?php endif; ?>

                            <?php if($ns['SoLuongTon'] > 0): ?>
                                <div class="stock-badge text-success"><i data-lucide="check-circle" style="width: 14px;"></i> Còn: <?= $ns['SoLuongTon'] ?></div>
                            <?php else: ?>
                                <div class="stock-badge text-danger"><i data-lucide="x-circle" style="width: 14px;"></i> Hết hàng</div>
                            <?php endif; ?>

                            <?php if(!empty($ns['HinhAnh'])): ?>
                                <img src="<?= htmlspecialchars($ns['HinhAnh']) ?>" alt="Ảnh">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex justify-content-center align-items-center bg-light"><i data-lucide="image-off" class="text-muted"></i></div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <span class="badge bg-light text-secondary border text-uppercase mb-3" style="width: fit-content; font-size: 0.7rem;">
                                <?= htmlspecialchars($ns['TenDM']) ?>
                            </span>
                            
                            <h5 class="card-title fw-bold text-dark mb-3" style="font-size: 1.1rem; line-height: 1.4; height: 3.08rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($ns['TenNS']) ?>
                            </h5>
                            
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
                                        <i data-lucide="phone" style="width: 10px;" class="me-1"></i><?= htmlspecialchars($ns['SoDienThoai'] ?? 'N/A') ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-auto pt-3 border-top border-light">
                                <div class="mb-3 d-flex align-items-end flex-wrap gap-2">
                                    <span class="fs-4 fw-bold text-success"><?= number_format($ns['GiaBan'], 0, ',', '.') ?>đ</span>
                                    <span class="text-muted fw-normal fs-6 pb-1">/ <?= htmlspecialchars($ns['DonViTinh']) ?></span>
                                </div>
                                
                                <?php if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] == 3): ?>
                                    <?php if($ns['SoLuongTon'] > 0): ?>
                                        <div class="d-flex gap-2">
                                            <a href="gio_hang.php?action=add&id=<?= $ns['MaNS'] ?>" class="btn btn-modern btn-light border text-success px-3"><i data-lucide="shopping-cart"></i></a>
                                            <a href="dat_hang.php?id=<?= $ns['MaNS'] ?>" class="btn btn-modern flex-grow-1 text-white fw-bold shadow-sm" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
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
                    <h4 class="fw-bold text-white">Chưa có nông sản thường</h4>
                    <p class="text-white-50 mb-0">Không có mặt hàng nào khớp với tìm kiếm, hoặc tất cả đều đang trong đợt Flash Sale.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>

<!-- SCRIPTS: SLOGAN, TIMER VÀ HIỆU ỨNG THỜI TIẾT TỰ ĐỘNG -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. CHẠY SLOGAN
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

        // 2. ĐỒNG HỒ ĐẾM NGƯỢC FLASH SALE
        const mainTimer = document.getElementById('mainFlashSaleTimer');
        if (mainTimer) {
            const endTime = parseInt(mainTimer.getAttribute('data-endtime'));
            setInterval(() => {
                const now = new Date().getTime();
                const distance = endTime - now;
                if (distance < 0) {
                    mainTimer.innerHTML = "ĐÃ KẾT THÚC"; return;
                }
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                mainTimer.innerHTML = (hours < 10 ? "0"+hours : hours) + ":" + (minutes < 10 ? "0"+minutes : minutes) + ":" + (seconds < 10 ? "0"+seconds : seconds);
            }, 1000);
        }

        // 3. HIỆU ỨNG THỜI TIẾT 4 MÙA & TỰ ĐỘNG ĐỔI (15 PHÚT)
        const canvas = document.getElementById('weatherCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        let currentEffect = 'none';
        let animationId;

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        function createParticles() {
            particles = [];
            const count = currentEffect === 'snow' ? 100 : (currentEffect === 'rain' ? 150 : (currentEffect === 'fog' ? 30 : 0));
            for (let i = 0; i < count; i++) {
                particles.push({
                    x: Math.random() * canvas.width,
                    y: Math.random() * canvas.height,
                    radius: currentEffect === 'fog' ? Math.random() * 100 + 50 : Math.random() * 2 + 1,
                    speedY: currentEffect === 'rain' ? Math.random() * 10 + 10 : Math.random() * 1 + 0.5,
                    speedX: currentEffect === 'snow' ? Math.random() * 1 - 0.5 : (currentEffect === 'fog' ? Math.random() * 0.5 + 0.1 : 0),
                    opacity: currentEffect === 'fog' ? Math.random() * 0.1 : Math.random() * 0.5 + 0.3
                });
            }
        }

        function drawWeather() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            if (currentEffect === 'none') return;

            ctx.fillStyle = currentEffect === 'rain' ? 'rgba(174, 194, 224, 0.6)' : 'rgba(255, 255, 255, 0.8)';
            
            particles.forEach(p => {
                ctx.beginPath();
                if (currentEffect === 'rain') {
                    ctx.fillRect(p.x, p.y, 1.5, 15);
                } else if (currentEffect === 'fog') {
                    let radgrad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.radius);
                    radgrad.addColorStop(0, `rgba(255,255,255,${p.opacity})`);
                    radgrad.addColorStop(1, 'rgba(255,255,255,0)');
                    ctx.fillStyle = radgrad;
                    ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                    ctx.fill();
                } else {
                    ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                    ctx.fill();
                }
                
                p.y += p.speedY;
                p.x += p.speedX;

                if (p.y > canvas.height) p.y = -20;
                if (p.x > canvas.width) p.x = -20;
                else if (p.x < -20) p.x = canvas.width;
            });
            animationId = requestAnimationFrame(drawWeather);
        }

        // Đã sửa lại để hỗ trợ chọn tự động mà nút vẫn sáng đúng
        window.setWeather = function(effect, btnElement = null) {
            currentEffect = effect;
            document.querySelectorAll('.weather-btn').forEach(b => b.classList.remove('active'));
            
            if (btnElement) {
                btnElement.classList.add('active');
            } else {
                // Tự tìm nút để Active khi Auto chạy
                let targetBtn = document.querySelector(`button[onclick*="'${effect}'"]`);
                if(targetBtn) targetBtn.classList.add('active');
            }
            
            cancelAnimationFrame(animationId);
            createParticles();
            if(effect !== 'none') drawWeather();
            else ctx.clearRect(0, 0, canvas.width, canvas.height);
        }

        // TỰ ĐỘNG ĐỔI THỜI TIẾT MỖI 15 PHÚT
        let autoWeatherInterval;
        const weatherEffectsList = ['none', 'snow', 'rain', 'fog'];
        
        window.toggleAutoWeather = function() {
            const isAuto = document.getElementById('autoWeatherSwitch').checked;
            if (isAuto) {
                changeRandomWeather(); // Đổi liền 1 cái ngay khi bật
                // Hẹn giờ 15 phút (15 * 60 * 1000 mili giây)
                autoWeatherInterval = setInterval(changeRandomWeather, 15 * 60 * 1000); 
            } else {
                clearInterval(autoWeatherInterval);
            }
        }

        function changeRandomWeather() {
            // Lấy ngẫu nhiên 1 trong 4 hiệu ứng
            const randomEffect = weatherEffectsList[Math.floor(Math.random() * weatherEffectsList.length)];
            setWeather(randomEffect);
        }

        // 4. CHẾ ĐỘ BAN ĐÊM (CẢNH VẬT THAY VÌ MÀU ĐEN)
        window.toggleDarkMode = function() {
            const isDark = document.getElementById('darkModeSwitch').checked;
            if (isDark) {
                document.body.classList.add('dark-mode');
            } else {
                document.body.classList.remove('dark-mode');
            }
        }
    });
</script>