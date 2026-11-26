<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/header.php'; ?>
<style>
    .about-hero-card {
        background: rgba(10, 30, 20, 0.65);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 2.5rem;
        padding: 3.5rem;
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    }
    .farmer-img-wrapper {
        position: relative;
        border-radius: 2rem;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.6);
        border: 2px solid rgba(255, 255, 255, 0.25);
        height: 420px;
    }
    .farmer-img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }
    .farmer-img-wrapper:hover img {
        transform: scale(1.05);
    }
    .badge-tag {
        background: rgba(16, 185, 129, 0.2);
        color: #34d399;
        padding: 0.4rem 1.2rem;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.85rem;
        border: 1px solid rgba(16, 185, 129, 0.4);
        display: inline-block;
        margin-bottom: 1.2rem;
    }
    .core-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 1.5rem;
        padding: 2.2rem 2rem;
        transition: all 0.3s ease;
        height: 100%;
    }
    .core-card:hover {
        transform: translateY(-8px);
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(16, 185, 129, 0.6);
        box-shadow: 0 15px 30px rgba(16, 185, 129, 0.2);
    }
    .text-bright { color: rgba(255, 255, 255, 0.92); line-height: 1.8; font-size: 1.05rem; }
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <!-- Phần giới thiệu chính chia 2 cột: Nội dung & Hình ảnh người làm vườn chân thực -->
    <div class="about-hero-card mb-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="badge-tag"><i data-lucide="award" style="width: 14px; margin-right: 4px;"></i> Câu chuyện thương hiệu</span>
                <h1 class="fw-bold text-white mb-4 display-6" style="text-shadow: 0 2px 10px rgba(0,0,0,0.5);">
                    Tận Tâm Từ Vườn Sạch <br><span class="text-success">Đến Bữa Ăn Gia Đình</span>
                </h1>
                <p class="text-bright mb-4">
                    Nông Sản Việt khởi nguồn từ niềm trăn trở về những giọt mồ hôi của người nông dân đượm buồn vì bị ép giá qua nhiều tầng lớp trung gian. Chúng tôi xây dựng nền tảng này với cam kết tạo ra một hệ sinh thái nông nghiệp minh bạch, nơi người tiêu dùng tiếp cận được nông sản tươi ngon nhất và người nông dân nhận lại giá trị xứng đáng với công sức lao động.
                </p>
                <div class="row g-3 pt-2">
                    <div class="col-4">
                        <h3 class="fw-bold text-success mb-0 fs-2">15+</h3>
                        <small class="text-light">Tỉnh thành kết nối</small>
                    </div>
                    <div class="col-4 border-start border-white border-opacity-25">
                        <h3 class="fw-bold text-success mb-0 fs-2">500+</h3>
                        <small class="text-light">Hộ nhà vườn</small>
                    </div>
                    <div class="col-4 border-start border-white border-opacity-25">
                        <h3 class="fw-bold text-success mb-0 fs-2">100%</h3>
                        <small class="text-light">Rõ nguồn gốc</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="farmer-img-wrapper">
                    <img src="https://baovinhlong.com.vn/file/e7837c027f6ecd14017ffa4e5f2a0e34/dataimages/202206/original/images2458354_b.JPG" alt="Người làm vườn tận tâm">
                    <div class="position-absolute bottom-0 start-0 end-0 p-4" style="background: linear-gradient(to top, rgba(0,0,0,0.85), transparent);">
                        <p class="text-white fw-bold mb-0 fs-5"><i data-lucide="check-circle-2" class="text-success me-2" style="width: 20px;"></i> Đồng hành cùng nhà nông Việt Nam</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3 Khối Giá Trị Cốt Lõi Cân Đối -->
    <div class="row g-4 text-center">
        <div class="col-md-4">
            <div class="core-card">
                <div class="bg-success rounded-circle d-inline-flex p-3 mb-3 shadow border border-white border-opacity-25">
                    <i data-lucide="leaf" class="text-white" style="width: 32px; height: 32px;"></i>
                </div>
                <h4 class="fw-bold text-white mb-2 fs-4">Chất Lượng Tươi Sạch</h4>
                <p class="text-light small mb-0" style="line-height: 1.6;">Thu hoạch đúng độ chín, vận chuyển trực tiếp trong ngày không qua hóa chất bảo quản.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="core-card">
                <div class="bg-success rounded-circle d-inline-flex p-3 mb-3 shadow border border-white border-opacity-25">
                    <i data-lucide="shield-check" class="text-white" style="width: 32px; height: 32px;"></i>
                </div>
                <h4 class="fw-bold text-white mb-2 fs-4">Minh Bạch Nguồn Gốc</h4>
                <p class="text-light small mb-0" style="line-height: 1.6;">Mỗi sản phẩm đều ghi rõ tên nhà vườn, địa chỉ canh tác và quy trình kiểm định nghiêm ngặt.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="core-card">
                <div class="bg-success rounded-circle d-inline-flex p-3 mb-3 shadow border border-white border-opacity-25">
                    <i data-lucide="heart-handshake" class="text-white" style="width: 32px; height: 32px;"></i>
                </div>
                <h4 class="fw-bold text-white mb-2 fs-4">Gắn Kết Cộng Đồng</h4>
                <p class="text-light small mb-0" style="line-height: 1.6;">Ủng hộ trực tiếp kinh tế nông hộ, góp phần phát triển nền nông nghiệp bền vững lâu dài.</p>
            </div>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; include LAYOUTS_PATH . '/footer.php'; ?>