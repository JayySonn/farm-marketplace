<?php
require_once __DIR__ . '/../../libs/common-lib/bootstrap.php';
// TỰ ĐỘNG THÊM CỘT 'AnhTrangChu' VÀO DATABASE (Nếu chưa có)
// ĐÃ SỬA: NongSan -> nongsan
try {
    $db->exec("ALTER TABLE nongsan ADD COLUMN AnhTrangChu VARCHAR(255) NULL AFTER HinhAnh");
} catch (PDOException $e) { /* Bỏ qua nếu cột đã tồn tại */ }

// XỬ LÝ KHI ADMIN BẤM NÚT XÁC NHẬN DUYỆT TRONG MODAL
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_xac_nhan_duyet'])) {
    $ma_ns_duyet = intval($_POST['ma_ns_duyet']);
    $anh_trang_chu = null;

    // Xử lý upload ảnh chuẩn lên trang chủ
    if (isset($_FILES['anh_trang_chu']) && $_FILES['anh_trang_chu']['error'] == 0) {
        $upload_dir = UPLOADS_PATH . '/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = time() . '_trangchu_' . basename($_FILES['anh_trang_chu']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['anh_trang_chu']['tmp_name'], $target_file)) {
            $anh_trang_chu = $target_file;
        }
    }

    if ($anh_trang_chu) {
        // Có upload ảnh trang chủ
        // ĐÃ SỬA: NongSan -> nongsan
        $stmt = $db->prepare("UPDATE nongsan SET TrangThaiDuyet = 1, AnhTrangChu = ? WHERE MaNS = ?");
        $stmt->execute([$anh_trang_chu, $ma_ns_duyet]);
    } else {
        // Không upload ảnh thì chỉ duyệt bình thường
        // ĐÃ SỬA: NongSan -> nongsan
        $stmt = $db->prepare("UPDATE nongsan SET TrangThaiDuyet = 1 WHERE MaNS = ?");
        $stmt->execute([$ma_ns_duyet]);
    }

    echo "<script>alert('Đã phê duyệt sản phẩm thành công!'); window.location.href='admin_dashboard.php?page=approve';</script>";
    exit();
}
?>

<h3 class="fw-bold text-dark mb-4">Duyệt Bài Đăng Chờ Phê Duyệt</h3>
<div class="bg-white rounded-4 shadow-sm p-0 overflow-hidden border-0">
    <?php
    // ĐÃ SỬA: NongSan -> nongsan, NguoiDung -> nguoidung, DanhMuc -> danhmuc
    $stmt = $db->query("SELECT ns.*, nd.HoTen as TenChuVuon, dm.TenDM FROM nongsan ns JOIN nguoidung nd ON ns.MaNongDan = nd.MaND JOIN danhmuc dm ON ns.MaDM = dm.MaDM WHERE ns.TrangThaiDuyet = 0 ORDER BY ns.MaNS DESC");
    $pending_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <?php
if (count($pending_products) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <tr>
                        <th class="py-3 px-4 text-muted small text-uppercase">Sản phẩm (Ảnh của nông dân)</th>
                        <th class="py-3 text-muted small text-uppercase">Danh mục & Chủ vườn</th>
                        <th class="py-3 text-muted small text-uppercase">Giá & Kho</th>
                        <th class="text-end py-3 px-4 text-muted small text-uppercase">Phê duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
foreach ($pending_products as $sp): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="px-4 py-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= htmlspecialchars($sp['HinhAnh']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0;" title="Ảnh nông dân chụp">
                                <div><div class="fw-bold text-dark fs-6"><?= htmlspecialchars($sp['TenNS']) ?></div></div>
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
                            <!-- NÚT MỞ POPUP DUYỆT BÀI -->
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-2 me-1 fw-bold shadow-sm" onclick="openApproveModal(<?= $sp['MaNS'] ?>, '<?= htmlspecialchars($sp['TenNS']) ?>', '<?= htmlspecialchars($sp['HinhAnh']) ?>')">
                                <i data-lucide="check-circle" style="width: 16px; margin-top: -2px;"></i> Duyệt & Đặt Ảnh
                            </button>
                            <a href="?page=approve&action=reject_product&id=<?= $sp['MaNS'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-2 fw-bold">Từ chối</a>
                        </td>
                    </tr>
                    <?php
endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php
else: ?>
        <div class="text-center py-5 text-muted">
            <div class="bg-success bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;"><i data-lucide="check-circle" class="text-success" style="width: 40px; height: 40px;"></i></div>
            <h5 class="fw-bold text-dark">Tuyệt vời!</h5>
            <p>Không có sản phẩm nào đang chờ duyệt lúc này.</p>
        </div>
    <?php
endif; ?>
</div>

<!-- ========================================== -->
<!-- MODAL: DUYỆT VÀ THÊM ẢNH TRANG CHỦ -->
<!-- ========================================== -->
<div class="modal fade" id="modalDuyetBai" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 1.5rem;">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold text-success"><i data-lucide="shield-check" class="me-2"></i>Phê Duyệt Sản Phẩm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="admin_dashboard.php?page=approve" enctype="multipart/form-data">
          <div class="modal-body pt-4">
              <input type="hidden" name="ma_ns_duyet" id="modal_ma_ns">
              
              <div class="text-center mb-4">
                  <p class="text-muted mb-2 small">Ảnh do nông dân cung cấp (Chỉ hiển thị ở trang Chi tiết):</p>
                  <img src="" id="modal_anh_nong_dan" style="width: 80px; height: 80px; object-fit: cover; border-radius: 10px; border: 2px dashed #cbd5e1;">
                  <h5 class="fw-bold mt-3 text-dark" id="modal_ten_ns">Tên Sản Phẩm</h5>
              </div>

              <div class="bg-light p-3 rounded-3 border">
                  <label class="fw-bold text-dark small mb-2"><i data-lucide="image" style="width: 16px;"></i> TẢI LÊN ẢNH ĐẠI DIỆN CHO TRANG CHỦ</label>
                  <input type="file" name="anh_trang_chu" class="form-control" accept="image/png, image/jpeg, image/webp">
                  <small class="text-muted mt-2 d-block fst-italic">Mẹo: Admin nên tải lên 1 tấm ảnh thật đẹp, nền trắng hoặc chuyên nghiệp để làm ảnh bìa ngoài trang chủ. (Nếu để trống, hệ thống sẽ mượn tạm ảnh của nông dân).</small>
              </div>
          </div>
          <div class="modal-footer border-top-0 pt-0 pb-4 d-flex justify-content-center">
            <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Hủy</button>
            <button type="submit" name="btn_xac_nhan_duyet" class="btn btn-success rounded-pill px-5 fw-bold shadow">Xác nhận Duyệt</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script>
    function openApproveModal(maNS, tenNS, anhND) {
        document.getElementById('modal_ma_ns').value = maNS;
        document.getElementById('modal_ten_ns').innerText = tenNS;
        document.getElementById('modal_anh_nong_dan').src = anhND;
        var myModal = new bootstrap.Modal(document.getElementById('modalDuyetBai'));
        myModal.show();
    }
</script>
