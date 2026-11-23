<h3 class="fw-bold text-dark mb-4">Cài Đặt Hoa Hồng Theo Từng Nhóm</h3>

<div class="bg-white rounded-4 shadow-sm p-4 border-0">
    <div class="alert alert-info border-0 bg-primary bg-opacity-10 text-primary rounded-4 mb-4">
        <i data-lucide="info" class="me-2 d-inline" style="width: 20px;"></i> 
        <strong>Mẹo quản lý:</strong> Thiết lập mức phí sàn (hoa hồng) áp dụng riêng cho từng danh mục. Ví dụ: Trái cây nội địa thu 3%, Trái cây nhập khẩu thu 5% để tối ưu lợi nhuận.
    </div>

    <form action="?page=settings" method="POST">
        <input type="hidden" name="action" value="update_multiple_commissions">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 border border-light">
                <thead style="background: #f8fafc;">
                    <tr>
                        <th class="py-3 px-4 text-muted small text-uppercase" style="width: 15%;">Mã Nhóm</th>
                        <th class="py-3 text-muted small text-uppercase" style="width: 60%;">Tên Nhóm / Danh Mục</th>
                        <th class="py-3 text-muted small text-uppercase text-end px-4" style="width: 25%;">Mức Phí Thu (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                    // Lấy tất cả danh mục ra để cấu hình
                    $dm_list = $db->query("SELECT * FROM DanhMuc ORDER BY MaDM ASC")->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (count($dm_list) > 0):
                        foreach($dm_list as $dm): 
                    ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="px-4 py-3 fw-bold text-muted">#<?= $dm['MaDM'] ?></td>
                        <td class="py-3 fw-bold text-dark">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex justify-content-center align-items-center" style="width: 36px; height: 36px;">
                                    <i data-lucide="tag" style="width: 16px;"></i>
                                </div>
                                <span class="fs-6"><?= htmlspecialchars($dm['TenDM']) ?></span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <!-- Ô Nhập % Hoa hồng (Mảng hoa_hong[ID_Danhmuc]) -->
                            <div class="input-group input-group-sm shadow-sm">
                                <input type="number" step="0.1" min="0" max="100" name="hoa_hong[<?= $dm['MaDM'] ?>]" class="form-control form-control-lg fw-bold text-danger text-center bg-light border-0" value="<?= floatval($dm['HoaHong'] ?? 3) ?>">
                                <span class="input-group-text bg-danger text-white border-0 fw-bold px-3">%</span>
                            </div>
                        </td>
                    </tr>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
                        endforeach; 
                    else: 
                    ?>
                        <tr>
                            <td colspan="3" class="text-center py-5 text-muted">Hệ thống chưa có danh mục nào. Hãy vào Quản lý Danh mục để tạo mới.</td>
                        </tr>
                    <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; if (count($dm_list) > 0): ?>
        <div class="mt-4 pt-3 border-top text-end">
            <button type="submit" class="btn btn-success rounded-pill px-5 py-3 fw-bold shadow-lg" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">
                <i data-lucide="save" class="d-inline mb-1 me-2" style="width:18px;"></i> Lưu Tất Cả Cấu Hình
            </button>
        </div>
        <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; endif; ?>
    </form>
</div>