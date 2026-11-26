<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// XỬ LÝ KHI ADMIN BẤM NÚT CẬP NHẬT ẢNH TRANG CHỦ
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_cap_nhat_anh_bia'])) {
    $ten_ns_update = trim($_POST['ten_ns_update']);
    
    if (isset($_FILES['anh_bia_moi']) && $_FILES['anh_bia_moi']['error'] == 0) {
        $upload_dir = UPLOADS_PATH . '/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = time() . '_trangchu_' . basename($_FILES['anh_bia_moi']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['anh_bia_moi']['tmp_name'], $target_file)) {
            // Cập nhật Ảnh Trang Chủ cho TẤT CẢ các sản phẩm có cùng Tên
            // ĐÃ SỬA: NongSan -> nongsan
            $stmt = $db->prepare("UPDATE nongsan SET AnhTrangChu = ? WHERE TenNS = ?");
            $stmt->execute([$target_file, $ten_ns_update]);
            
            echo "<script>alert('Cập nhật Ảnh Trang Chủ cho mặt hàng \"$ten_ns_update\" thành công!'); window.location.href='admin_dashboard.php?page=all_products';</script>";
            exit();
        }
    }
}

// LẤY TẤT CẢ SẢN PHẨM TRÊN HỆ THỐNG (Bao gồm cả Đã duyệt và Chờ duyệt)
// ĐÃ SỬA: NongSan -> nongsan, NguoiDung -> nguoidung, DanhMuc -> danhmuc
$stmt = $db->query("SELECT ns.*, nd.HoTen as TenChuVuon, dm.TenDM 
                    FROM nongsan ns 
                    JOIN nguoidung nd ON ns.MaNongDan = nd.MaND 
                    JOIN danhmuc dm ON ns.MaDM = dm.MaDM 
                    ORDER BY dm.TenDM ASC, ns.TenNS ASC, ns.GiaBan ASC");
$all_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// THUẬT TOÁN GỘP NHÓM (2 LỚP: DANH MỤC -> TÊN SẢN PHẨM)
$data_gop = [];
foreach ($all_products as $p) {
    $dm = $p['TenDM'];
    $ten = trim($p['TenNS']);
    
    if (!isset($data_gop[$dm])) {
        $data_gop[$dm] = ['SoLuongSP' => 0, 'CacMatHang' => []];
    }
    
    if (!isset($data_gop[$dm]['CacMatHang'][$ten])) {
        $data_gop[$dm]['CacMatHang'][$ten] = [
            'AnhBia' => !empty($p['AnhTrangChu']) ? $p['AnhTrangChu'] : $p['HinhAnh'],
            'SoNhaVuon' => 0,
            'CoBaiChoDuyet' => false,
            'DanhSachNhaVuon' => []
        ];
    }
    
    $data_gop[$dm]['SoLuongSP']++;
    $data_gop[$dm]['CacMatHang'][$ten]['SoNhaVuon']++;
    $data_gop[$dm]['CacMatHang'][$ten]['DanhSachNhaVuon'][] = $p;
    
    if ($p['TrangThaiDuyet'] == 0) {
        $data_gop[$dm]['CacMatHang'][$ten]['CoBaiChoDuyet'] = true;
    }
}
?>

<style>
    /* CSS Tùy chỉnh cho bảng Accordion mượt mà */
    .parent-row { cursor: pointer; transition: background 0.2s; }
    .parent-row:hover { background-color: #f1f5f9 !important; }
    .child-row { background-color: #f8fafc; }
    .child-table-wrapper { padding: 15px 20px 15px 60px; border-left: 3px solid #10b981; }
    .rotate-icon { transition: transform 0.3s ease; }
    .parent-row[aria-expanded="true"] .rotate-icon { transform: rotate(180deg); }
    .btn-edit-cover { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
    .btn-edit-cover:hover { background: #10b981; color: white; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold text-dark mb-0">Tất Cả Nông Sản Trên Hệ Thống</h3>
</div>

<div class="accordion" id="accordionDanhMuc">
    <?php
$i_dm = 0; foreach ($data_gop as $ten_dm => $nhom_dm): $i_dm++; ?>
        
        <!-- BLOCK DANH MỤC -->
        <div class="accordion-item border-0 bg-white rounded-4 shadow-sm mb-4 overflow-hidden">
            <h2 class="accordion-header" id="heading_<?= $i_dm ?>">
                <button class="accordion-button fw-bold text-dark bg-white fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $i_dm ?>" aria-expanded="true" aria-controls="collapse_<?= $i_dm ?>" style="box-shadow: none;">
                    <i data-lucide="folder-open" class="text-primary me-2"></i> <?= htmlspecialchars($ten_dm) ?> 
                    <span class="badge bg-primary bg-opacity-10 text-primary ms-3 rounded-pill px-3"><?= $nhom_dm['SoLuongSP'] ?> bài đăng</span>
                </button>
            </h2>
            
            <div id="collapse_<?= $i_dm ?>" class="accordion-collapse collapse show" aria-labelledby="heading_<?= $i_dm ?>">
                <div class="accordion-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                <tr>
                                    <th class="py-3 px-4 text-muted small text-uppercase" style="width: 50px;"></th>
                                    <th class="py-3 text-muted small text-uppercase">Tên Mặt Hàng (Đã Gộp)</th>
                                    <th class="py-3 text-muted small text-uppercase">Số Nhà Vườn</th>
                                    <th class="py-3 text-muted small text-uppercase">Trạng Thái</th>
                                    <th class="text-end py-3 px-4 text-muted small text-uppercase">Hành Động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
$j_sp = 0; foreach ($nhom_dm['CacMatHang'] as $ten_mat_hang => $thong_tin): $j_sp++; $id_collapse = "sp_" . $i_dm . "_" . $j_sp; ?>
                                    
                                    <!-- DÒNG CHÍNH (SẢN PHẨM ĐÃ GỘP) -->
                                    <tr class="parent-row border-bottom" data-bs-toggle="collapse" data-bs-target="#<?= $id_collapse ?>" aria-expanded="false" title="Bấm để xem danh sách nhà vườn">
                                        <td class="px-4 py-3 text-center">
                                            <i data-lucide="chevron-down" class="text-muted rotate-icon"></i>
                                        </td>
                                        <td class="py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= htmlspecialchars($thong_tin['AnhBia']) ?>" style="width: 45px; height: 45px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0;">
                                                <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($ten_mat_hang) ?></div>
                                            </div>
                                        </td>
                                        <td class="py-3">
                                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">
                                                <i data-lucide="users" style="width: 14px;" class="me-1"></i> <?= $thong_tin['SoNhaVuon'] ?> Chủ vườn
                                            </span>
                                        </td>
                                        <td class="py-3">
                                            <?php
if($thong_tin['CoBaiChoDuyet']): ?>
                                                <span class="text-danger fw-bold small"><i data-lucide="alert-circle" style="width:14px;"></i> Có bài chờ duyệt</span>
                                            <?php
else: ?>
                                                <span class="text-success fw-bold small"><i data-lucide="check-circle" style="width:14px;"></i> Đã duyệt toàn bộ</span>
                                            <?php
endif; ?>
                                        </td>
                                        <td class="text-end px-4 py-3">
                                            <!-- NÚT CẬP NHẬT ẢNH BÌA TRANG CHỦ (Dùng event.stopPropagation() để không bị trượt Accordion khi bấm nút) -->
                                            <button type="button" class="btn btn-sm btn-edit-cover rounded-pill px-3 py-2 fw-bold" 
                                                    onclick="event.stopPropagation(); openEditCoverModal('<?= htmlspecialchars($ten_mat_hang) ?>', '<?= htmlspecialchars($thong_tin['AnhBia']) ?>')">
                                                <i data-lucide="image-plus" style="width: 16px; margin-top: -2px;"></i> Đổi Ảnh Trang Chủ
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- DÒNG PHỤ (DANH SÁCH CÁC NHÀ VƯỜN BÊN TRONG BỊ ẨN) -->
                                    <tr class="child-row p-0">
                                        <td colspan="5" class="p-0 border-0">
                                            <div id="<?= $id_collapse ?>" class="collapse">
                                                <div class="child-table-wrapper bg-light">
                                                    <div class="text-muted small fw-bold mb-2 text-uppercase"><i data-lucide="corner-down-right" style="width: 16px;"></i> Chi tiết các nhà vườn đang bán:</div>
                                                    <table class="table table-sm table-borderless mb-0">
                                                        <tbody>
                                                            <?php
foreach($thong_tin['DanhSachNhaVuon'] as $nv): ?>
                                                                <tr class="border-bottom border-light">
                                                                    <td style="width: 50px;">
                                                                        <!-- Ảnh thực tế nông dân up -->
                                                                        <img src="<?= htmlspecialchars($nv['HinhAnh']) ?>" class="rounded" style="width: 30px; height: 30px; object-fit: cover;" title="Ảnh nông dân tải lên">
                                                                    </td>
                                                                    <td class="align-middle fw-medium text-dark" style="width: 30%;">
                                                                        <i data-lucide="tractor" style="width: 14px;" class="text-success me-1"></i> <?= htmlspecialchars($nv['TenChuVuon']) ?>
                                                                    </td>
                                                                    <td class="align-middle text-danger fw-bold">
                                                                        <?= number_format($nv['GiaBan'], 0, ',', '.') ?>đ <span class="text-muted fw-normal small">/ <?= htmlspecialchars($nv['DonViTinh']) ?></span>
                                                                    </td>
                                                                    <td class="align-middle text-muted small">
                                                                        Kho: <?= $nv['SoLuongTon'] ?>
                                                                    </td>
                                                                    <td class="align-middle">
                                                                        <?php
if($nv['TrangThaiDuyet'] == 0): ?>
                                                                            <span class="badge border border-warning text-warning bg-warning bg-opacity-10">Đang chờ duyệt</span>
                                                                        <?php
else: ?>
                                                                            <span class="badge border border-success text-success bg-success bg-opacity-10">Đã Duyệt</span>
                                                                        <?php
endif; ?>
                                                                    </td>
                                                                    <td class="align-middle text-end pe-3">
                                                                        <!-- Nút xóa sản phẩm -->
                                                                        <a href="?page=all_products&action=delete&id=<?= $nv['MaNS'] ?>" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill" onclick="return confirm('Xóa bài đăng của chủ vườn này?');" title="Xóa bài đăng"><i data-lucide="trash-2" style="width: 14px;"></i></a>
                                                                    </td>
                                                                </tr>
                                                            <?php
endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                <?php
endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php
endforeach; ?>
</div>


<!-- ========================================== -->
<!-- MODAL: CẬP NHẬT ẢNH TRANG CHỦ HÀNG LOẠT -->
<!-- ========================================== -->
<div class="modal fade" id="modalEditCover" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 1.5rem;">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold text-success"><i data-lucide="image" class="me-2"></i>Cập Nhật Ảnh Trang Chủ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="admin_dashboard.php?page=all_products" enctype="multipart/form-data">
          <div class="modal-body pt-4">
              <!-- Truyền tên sản phẩm ngầm để xử lý UPDATE -->
              <input type="hidden" name="ten_ns_update" id="modal_cover_ten_ns">
              
              <div class="text-center mb-4">
                  <h4 class="fw-bold text-dark mb-3" id="modal_cover_title">Tên Sản Phẩm</h4>
                  <p class="text-muted mb-2 small">Ảnh trang chủ hiện tại đang hiển thị:</p>
                  <img src="" id="modal_cover_current_img" style="width: 120px; height: 120px; object-fit: cover; border-radius: 15px; border: 3px solid #10b981; box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2);">
              </div>

              <div class="bg-light p-3 rounded-3 border">
                  <label class="fw-bold text-dark small mb-2"><i data-lucide="upload-cloud" style="width: 16px;"></i> CHỌN ẢNH MỚI (CHẤT LƯỢNG CAO)</label>
                  <input type="file" name="anh_bia_moi" class="form-control" accept="image/png, image/jpeg, image/webp" required>
                  <small class="text-muted mt-2 d-block fst-italic text-center">Ảnh này sẽ lập tức thay thế ảnh bìa của tất cả nhà vườn đang bán chung mặt hàng này ở ngoài Trang chủ.</small>
              </div>
          </div>
          <div class="modal-footer border-top-0 pt-0 pb-4 d-flex justify-content-center gap-2">
            <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" name="btn_cap_nhat_anh_bia" class="btn btn-success rounded-pill px-5 fw-bold shadow">Lưu Ảnh Mới</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script>
    // Kịch bản mở modal Cập nhật ảnh trang chủ
    function openEditCoverModal(tenMatHang, anhHienTai) {
        document.getElementById('modal_cover_ten_ns').value = tenMatHang;
        document.getElementById('modal_cover_title').innerText = tenMatHang;
        document.getElementById('modal_cover_current_img').src = anhHienTai;
        var myModal = new bootstrap.Modal(document.getElementById('modalEditCover'));
        myModal.show();
    }
</script>
