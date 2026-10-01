<h3 class="fw-bold text-dark mb-4">Duyệt Bài Đăng Chờ Phê Duyệt</h3>
<div class="bg-white rounded-4 shadow-sm p-0 overflow-hidden border-0">
    <?php
    $stmt = $db->query("SELECT ns.*, nd.HoTen as TenChuVuon, dm.TenDM FROM NongSan ns JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND JOIN DanhMuc dm ON ns.MaDM = dm.MaDM WHERE ns.TrangThaiDuyet = 0 ORDER BY ns.MaNS DESC");
    $pending_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <?php if (count($pending_products) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <tr>
                        <th class="py-3 px-4 text-muted small text-uppercase">Sản phẩm</th>
                        <th class="py-3 text-muted small text-uppercase">Danh mục & Chủ vườn</th>
                        <th class="py-3 text-muted small text-uppercase">Giá & Kho</th>
                        <th class="text-end py-3 px-4 text-muted small text-uppercase">Phê duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_products as $sp): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= htmlspecialchars($sp['HinhAnh']) ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 10px;">
                                <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($sp['TenNS']) ?></div>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="badge bg-secondary mb-2 px-2 py-1 rounded-pill"><?= htmlspecialchars($sp['TenDM']) ?></span><br>
                            <small class="text-muted"><i data-lucide="tractor" style="width: 14px;" class="me-1"></i> <?= htmlspecialchars($sp['TenChuVuon']) ?></small>
                        </td>
                        <td class="py-3">
                            <div class="fw-bold text-success fs-5"><?= number_format($sp['GiaBan'], 0, ',', '.') ?>đ</div>
                            <small class="text-muted fw-medium">Kho: <?= $sp['SoLuongTon'] ?></small>
                        </td>
                        <td class="text-end px-4 py-3">
                            <a href="?page=approve&action=approve_product&id=<?= $sp['MaNS'] ?>" class="btn btn-sm btn-success rounded-pill px-4 py-2 me-1 fw-bold">Duyệt</a>
                            <a href="?page=approve&action=reject_product&id=<?= $sp['MaNS'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-2 fw-bold">Từ chối</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center py-5 text-muted">
            <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                <i data-lucide="check-circle" class="text-success" style="width: 40px; height: 40px;"></i>
            </div>
            <h5 class="fw-bold text-dark">Tuyệt vời!</h5>
            <p>Không có sản phẩm nào đang chờ duyệt lúc này.</p>
        </div>
    <?php endif; ?>
</div>