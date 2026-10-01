<h3 class="fw-bold text-dark mb-4">Tất Cả Nông Sản Trên Hệ Thống</h3>

<?php
// Lấy danh sách danh mục
$dm_stmt = $db->query("SELECT * FROM DanhMuc ORDER BY MaDM ASC");
$danh_muc_list = $dm_stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy tất cả sản phẩm
$sp_stmt = $db->query("SELECT ns.*, nd.HoTen as TenChuVuon FROM NongSan ns JOIN NguoiDung nd ON ns.MaNongDan = nd.MaND ORDER BY ns.MaNS DESC");
$all_products = $sp_stmt->fetchAll(PDO::FETCH_ASSOC);

// Gom nhóm sản phẩm vào danh mục tương ứng
$products_by_category = [];
foreach ($danh_muc_list as $dm) {
    $products_by_category[$dm['MaDM']] = [
        'ten_dm' => $dm['TenDM'],
        'products' => []
    ];
}
foreach ($all_products as $sp) {
    if (isset($products_by_category[$sp['MaDM']])) {
        $products_by_category[$sp['MaDM']]['products'][] = $sp;
    }
}
?>

<div class="accordion shadow-sm" id="accordionProducts">
    <?php foreach ($products_by_category as $dm_id => $dm_data): ?>
        <?php $count = count($dm_data['products']); ?>
        <div class="accordion-item border-0 border-bottom mb-2 rounded-3 overflow-hidden bg-white">
            
            <h2 class="accordion-header" id="heading<?= $dm_id ?>">
                <button class="accordion-button collapsed fw-bold text-dark fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $dm_id ?>" aria-expanded="false" aria-controls="collapse<?= $dm_id ?>" style="background-color: #f8fafc;">
                    <i data-lucide="folder" class="me-2 text-primary" style="width: 22px;"></i>
                    <?= htmlspecialchars($dm_data['ten_dm']) ?>
                    
                    <?php if($count > 0): ?>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill ms-3"><?= $count ?> sản phẩm</span>
                    <?php else: ?>
                        <span class="badge bg-light text-muted border ms-3 fw-normal">Trống</span>
                    <?php endif; ?>
                </button>
            </h2>

            <div id="collapse<?= $dm_id ?>" class="accordion-collapse collapse" aria-labelledby="heading<?= $dm_id ?>" data-bs-parent="#accordionProducts">
                <div class="accordion-body p-0">
                    <?php if ($count > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead style="background: #f1f5f9; border-bottom: 2px solid #e2e8f0;">
                                    <tr>
                                        <th class="px-4 py-3 text-muted small text-uppercase">ID</th>
                                        <th class="py-3 text-muted small text-uppercase">Tên Sản Phẩm</th>
                                        <th class="py-3 text-muted small text-uppercase">Chủ Vườn</th>
                                        <th class="py-3 text-muted small text-uppercase">Giá Bán</th>
                                        <th class="py-3 text-muted small text-uppercase text-center">Trạng Thái</th>
                                        <th class="text-end px-4 py-3 text-muted small text-uppercase">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dm_data['products'] as $sp): ?>
                                    <tr>
                                        <td class="px-4 py-3 text-muted fw-bold">#<?= $sp['MaNS'] ?></td>
                                        <td class="fw-bold text-dark py-3"><?= htmlspecialchars($sp['TenNS']) ?></td>
                                        <td class="py-3"><i data-lucide="user" style="width: 14px;" class="me-1 text-muted"></i><?= htmlspecialchars($sp['TenChuVuon']) ?></td>
                                        <td class="text-success fw-bold py-3"><?= number_format($sp['GiaBan'], 0, ',', '.') ?>đ <small class="text-muted fw-normal">/<?= $sp['DonViTinh'] ?></small></td>
                                        <td class="py-3 text-center">
                                            <?php if ($sp['TrangThaiDuyet'] == 0): ?><span class="badge bg-warning bg-opacity-10 text-dark border border-warning px-3 py-1 rounded-pill">Chờ Duyệt</span>
                                            <?php elseif ($sp['TrangThaiDuyet'] == 1): ?><span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1 rounded-pill">Đã Duyệt</span>
                                            <?php else: ?><span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1 rounded-pill">Từ Chối</span><?php endif; ?>
                                        </td>
                                        <td class="text-end px-4 py-3">
                                            <a href="?page=all_products&action=delete_product&id=<?= $sp['MaNS'] ?>" class="btn btn-sm btn-light text-danger border rounded-pill px-3" onclick="return confirm('Xóa hoàn toàn sản phẩm này?');"><i data-lucide="trash-2" class="d-inline mb-1" style="width:14px;"></i> Xóa</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-5 text-center text-muted">
                            <i data-lucide="package-open" class="mb-3 text-muted opacity-50" style="width: 48px; height: 48px;"></i>
                            <h6 class="fw-bold">Danh mục này hiện chưa có sản phẩm nào.</h6>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>