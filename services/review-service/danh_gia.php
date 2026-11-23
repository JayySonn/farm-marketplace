<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;

$database = new Database();
$db = $database->getConnection();

// LẤY DANH SÁCH ĐÁNH GIÁ THỰC TẾ TỪ CSDL (ĐÃ CHUYỂN TÊN BẢNG VỀ CHỮ THƯỜNG)
$query = "SELECT dg.SoSao, dg.NoiDung, dg.NgayDG, 
                 nd_mua.HoTen as TenKhachHang, 
                 ns.TenNS, 
                 nd_ban.TenVuon, nd_ban.HoTen as TenChuVuon
          FROM danhgia dg
          JOIN nguoidung nd_mua ON dg.MaNguoiMua = nd_mua.MaND
          JOIN nongsan ns ON dg.MaNS = ns.MaNS
          JOIN nguoidung nd_ban ON ns.MaNongDan = nd_ban.MaND
          ORDER BY dg.MaDG DESC";
$stmt = $db->query($query);
$danh_gia_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include LAYOUTS_PATH . '/header.php';
?>

<style>
    .review-card {
        background: rgba(15, 35, 25, 0.65);
        backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 2rem;
        padding: 2.5rem;
        transition: all 0.4s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .review-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.5); }
    .star-rating { color: #fbbf24; letter-spacing: 2px; font-size: 1.2rem; }
    .product-tag { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); padding: 0.5rem 1rem; border-radius: 50px; font-size: 0.85rem; color: #fff; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 1.5rem; }
    .review-text { color: rgba(255,255,255,0.9); font-size: 1.05rem; line-height: 1.6; font-style: italic; flex-grow: 1; }
</style>

<div class="container my-5 animate-fade-up">
    
    <div class="text-center mb-5 border-bottom border-light border-opacity-25 pb-5">
        <h1 class="fw-bold text-white mb-3" style="font-size: 3rem; text-shadow: 0 4px 15px rgba(0,0,0,0.6);">Đánh Giá Từ Khách Hàng</h1>
        <p class="text-light fs-5 opacity-75">Trải nghiệm thực tế từ những khách hàng đã mua nông sản trực tiếp từ vườn.</p>
    </div>

    <div class="row g-4">
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (count($danh_gia_list) > 0): ?>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; foreach($danh_gia_list as $dg): ?>
            <div class="col-md-4">
                <div class="review-card">
                    <!-- Sao đánh giá -->
                    <div class="star-rating mb-3">
                        <?= str_repeat('★', $dg['SoSao']) . str_repeat('☆', 5 - $dg['SoSao']) ?>
                    </div>
                    
                    <!-- Tag Sản phẩm & Nhà Vườn -->
                    <div class="product-tag">
                        <i data-lucide="package" style="width: 14px;"></i>
                        <?= htmlspecialchars($dg['TenNS']) ?> - <?= htmlspecialchars($dg['TenVuon'] ?: $dg['TenChuVuon']) ?>
                    </div>
                    
                    <!-- Nội dung -->
                    <div class="review-text mb-4">
                        "<?= nl2br(htmlspecialchars($dg['NoiDung'])) ?>"
                    </div>
                    
                    <!-- Khách hàng -->
                    <div class="d-flex align-items-center mt-auto pt-3 border-top border-light border-opacity-25">
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center fw-bold fs-5 me-3 shadow" style="width: 45px; height: 45px;">
                            <?= strtoupper(mb_substr($dg['TenKhachHang'], 0, 1, "UTF-8")) ?>
                        </div>
                        <div>
                            <div class="fw-bold text-white"><?= htmlspecialchars($dg['TenKhachHang']) ?></div>
                            <div class="small text-light opacity-50"><?= date('d/m/Y', strtotime($dg['NgayDG'])) ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endforeach; ?>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; else: ?>
            <div class="col-12 text-center py-5">
                <div class="bg-white bg-opacity-10 rounded-circle d-inline-flex p-4 mb-3 border border-white border-opacity-10">
                    <i data-lucide="message-square" class="text-white opacity-50" style="width: 48px; height: 48px;"></i>
                </div>
                <h4 class="text-white fw-bold mb-2">Chưa có đánh giá nào</h4>
                <p class="text-light opacity-75 mb-0">Hãy là người đầu tiên đặt mua và chia sẻ cảm nhận về nông sản nhé!</p>
            </div>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>