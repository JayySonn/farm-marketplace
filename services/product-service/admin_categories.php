<h3 class="fw-bold text-dark mb-4">Quản Lý Danh Mục & Hoa Hồng Sàn</h3>
<div class="row g-4">
    <!-- Cột thêm danh mục -->
    <div class="col-md-4">
        <div class="bg-white rounded-4 shadow-sm p-4 border-0">
            <h5 class="fw-bold mb-4 d-flex align-items-center gap-2"><i data-lucide="folder-plus" class="text-success"></i> Thêm Danh Mục</h5>
            <form action="?page=categories" method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">TÊN DANH MỤC</label>
                    <input type="text" name="ten_dm" class="form-control bg-light border-0" placeholder="VD: Trái cây nhập khẩu..." required>
                </div>
                <div class="mb-4">
                    <label class="form-label text-muted small fw-bold">PHÍ HOA HỒNG (%)</label>
                    <div class="input-group">
                        <input type="number" step="0.1" name="hoa_hong" class="form-control bg-light border-0 fw-bold text-danger" placeholder="VD: 5" required>
                        <span class="input-group-text bg-danger text-white border-0">%</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-success w-100 py-3 fw-bold rounded-3 shadow-sm">
                    <i data-lucide="plus" class="d-inline mb-1" style="width:18px;"></i> Tạo Danh Mục
                </button>
            </form>
        </div>
    </div>
    
    <!-- Cột danh sách -->
    <div class="col-md-8">
        <div class="bg-white rounded-4 shadow-sm p-0 border-0 overflow-hidden">
            <?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php'; 
            // Tự động đếm sản phẩm và lấy mức hoa hồng
            // ĐÃ SỬA: DanhMuc -> danhmuc, NongSan -> nongsan
            $dm_list = $db->query("
                SELECT dm.*, COUNT(ns.MaNS) as SoLuong 
                FROM danhmuc dm 
                LEFT JOIN nongsan ns ON dm.MaDM = ns.MaDM 
                GROUP BY dm.MaDM 
                ORDER BY dm.MaDM DESC
            ")->fetchAll(PDO::FETCH_ASSOC); 
            ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                        <tr>
                            <th class="px-4 py-3 text-muted small text-uppercase">Mã DM</th>
                            <th class="py-3 text-muted small text-uppercase">Tên Danh Mục</th>
                            <th class="py-3 text-muted small text-uppercase text-center">Phí Sàn</th>
                            <th class="py-3 text-muted small text-uppercase text-center">Sản phẩm</th>
                            <th class="text-end px-4 py-3 text-muted small text-uppercase">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
foreach ($dm_list as $dm): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td class="px-4 py-3 text-muted fw-bold">#<?= $dm['MaDM'] ?></td>
                            <td class="py-3 fw-bold text-dark">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                        <i data-lucide="tag" style="width:16px;"></i>
                                    </div>
                                    <?= htmlspecialchars($dm['TenDM']) ?>
                                </div>
                            </td>
                            <td class="py-3 text-center">
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1 rounded-pill fs-6"><?= floatval($dm['HoaHong']) ?>%</span>
                            </td>
                            <td class="py-3 text-center">
                                <?php
if($dm['SoLuong'] > 0): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1 rounded-pill"><?= $dm['SoLuong'] ?></span>
                                <?php
else: ?>
                                    <span class="badge bg-light text-muted border px-3 py-1 rounded-pill">Trống</span>
                                <?php
endif; ?>
                            </td>
                            <td class="py-3 text-end px-4" style="white-space: nowrap;">
                                <!-- Nút Sửa -->
                                <button type="button" class="btn btn-sm btn-light text-primary border rounded-pill px-3 me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $dm['MaDM'] ?>">
                                    <i data-lucide="edit-3" class="d-inline mb-1" style="width:14px;"></i> Sửa
                                </button>
                                
                                <!-- Nút Xóa -->
                                <a href="?page=categories&action=delete_category&id=<?= $dm['MaDM'] ?>" class="btn btn-sm btn-light text-danger border rounded-pill px-3" onclick="return confirm('Xóa danh mục này?');">
                                    <i data-lucide="trash-2" class="d-inline mb-1" style="width:14px;"></i> Xóa
                                </a>
                            </td>
                        </tr>

                        <!-- MODAL SỬA DANH MỤC -->
                        <div class="modal fade" id="editModal<?= $dm['MaDM'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow-lg">
                                    <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;">
                                                <i data-lucide="edit-3" style="width: 20px;"></i>
                                            </div>
                                            Sửa Danh Mục & Phí Sàn
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="?page=categories" method="POST">
                                        <div class="modal-body px-4 py-4">
                                            <input type="hidden" name="action" value="edit_category">
                                            <input type="hidden" name="ma_dm" value="<?= $dm['MaDM'] ?>">
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-bold">TÊN DANH MỤC MỚI</label>
                                                <input type="text" name="ten_dm" class="form-control form-control-lg bg-light border-0" value="<?= htmlspecialchars($dm['TenDM']) ?>" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label text-muted small fw-bold">MỨC PHÍ HOA HỒNG MỚI (%)</label>
                                                <div class="input-group">
                                                    <input type="number" step="0.1" name="hoa_hong" class="form-control form-control-lg bg-light border-0 fw-bold text-danger" value="<?= floatval($dm['HoaHong']) ?>" required>
                                                    <span class="input-group-text bg-danger text-white border-0 fw-bold">%</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top-0 pb-4 px-4 pt-0">
                                            <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-medium" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">Lưu Thay Đổi</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php
endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
