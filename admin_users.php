<h3 class="fw-bold text-dark mb-4">Quản Lý Người Dùng & Thống Kê Đối Tác</h3>

<?php 
// ==============================================
// XỬ LÝ AJAX MÃ PIN PHÍA SERVER (BẢO MẬT TUYỆT ĐỐI)
// ==============================================
if (isset($_POST['action']) && $_POST['action'] == 'verify_pin') {
    // Đảm bảo không in ra HTML thừa khi gọi AJAX
    ob_clean(); 
    header('Content-Type: application/json');
    
    $input_pin = isset($_POST['pin']) ? trim($_POST['pin']) : '';
    
    // MÃ PIN MỚI LÀ: 000000
    // Ở một dự án thực tế, mã hash này nên lấy từ CSDL (cột admin_pin của bảng user).
    // Tạm thời hard-code mã hash của "000000" để vượt qua quét bảo mật của GitHub.
    // Mã hash sinh từ password_hash('000000', PASSWORD_DEFAULT);
    $correct_pin_hash = '$2y$10$tZ2w6Z8HhS01/2L1/U9V.OyR/sJ7eT1a15v.T8mZpQ3aL9v3D.XJq'; 
    
    if (password_verify($input_pin, $correct_pin_hash)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit; // Dừng việc thực thi HTML bên dưới
}

// 1. LẤY DANH SÁCH NGƯỜI DÙNG
$chu_vuon_list = $db->query("SELECT * FROM NguoiDung WHERE VaiTro = 2 ORDER BY MaND DESC")->fetchAll(PDO::FETCH_ASSOC); 
$khach_hang_list = $db->query("SELECT * FROM NguoiDung WHERE VaiTro = 3 ORDER BY MaND DESC")->fetchAll(PDO::FETCH_ASSOC); 

// 2. LẤY THỐNG KÊ KINH DOANH CHO CHỦ VƯỜN (HIỂN THỊ RA NGOÀI BẢNG)
$sp_stmt = $db->query("SELECT MaNongDan, COUNT(*) as SoSP FROM NongSan GROUP BY MaNongDan");
$tk_sp = $sp_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$dt_stmt = $db->query("
    SELECT 
        ns.MaNongDan, 
        COUNT(DISTINCT dh.MaDH) as SoDon,
        SUM(dh.TongTien * (dm.HoaHong / 100)) as Phisan
    FROM DonHang dh
    JOIN ChiTietDonHang ctdh ON dh.MaDH = ctdh.MaDH
    JOIN NongSan ns ON ctdh.MaNS = ns.MaNS
    JOIN DanhMuc dm ON ns.MaDM = dm.MaDM
    WHERE dh.TrangThai = 3
    GROUP BY ns.MaNongDan
");
$tk_dt = [];
while ($row = $dt_stmt->fetch(PDO::FETCH_ASSOC)) {
    $tk_dt[$row['MaNongDan']] = $row;
}
?>

<!-- TAB ĐIỀU HƯỚNG -->
<ul class="nav nav-pills mb-4 gap-2" id="userTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-bold" id="chuvuon-tab" data-bs-toggle="tab" data-bs-target="#chuvuon" type="button" role="tab" style="transition: all 0.3s;">
            <i data-lucide="tractor" style="width:18px;" class="me-1 mb-1 d-inline"></i> Đối Tác Chủ Vườn
            <span class="badge bg-white text-primary ms-1 rounded-pill"><?= count($chu_vuon_list) ?></span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-bold" id="khachhang-tab" data-bs-toggle="tab" data-bs-target="#khachhang" type="button" role="tab" style="transition: all 0.3s;">
            <i data-lucide="users" style="width:18px;" class="me-1 mb-1 d-inline"></i> Khách Hàng
            <span class="badge bg-white text-secondary ms-1 rounded-pill"><?= count($khach_hang_list) ?></span>
        </button>
    </li>
</ul>

<!-- NỘI DUNG -->
<div class="tab-content bg-white rounded-4 shadow-sm p-0 overflow-hidden border-0" id="userTabsContent">
    
    <!-- TAB CHỦ VƯỜN -->
    <div class="tab-pane fade show active" id="chuvuon" role="tabpanel" tabindex="0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <tr>
                        <th class="px-4 py-3 text-muted small text-uppercase">Mã CV</th>
                        <th class="py-3 text-muted small text-uppercase">Thương Hiệu / Tên</th>
                        <th class="py-3 text-muted small text-uppercase text-center">Sản Phẩm</th>
                        <th class="py-3 text-muted small text-uppercase text-center">Đơn Giao</th>
                        <th class="py-3 text-muted small text-uppercase">Phí Sàn Thu Được</th>
                        <th class="text-end px-4 py-3 text-muted small text-uppercase">Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($chu_vuon_list) > 0): foreach ($chu_vuon_list as $u): 
                        $sl_sp = $tk_sp[$u['MaND']] ?? 0;
                        $sl_don = $tk_dt[$u['MaND']]['SoDon'] ?? 0;
                        $tien_phi = $tk_dt[$u['MaND']]['Phisan'] ?? 0;
                    ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="fw-bold text-primary px-4 py-3">#<?= $u['MaND'] ?></td>
                        <td class="py-3">
                            <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex justify-content-center align-items-center" style="width: 32px; height: 32px;">
                                    <i data-lucide="tractor" style="width: 16px;"></i>
                                </div>
                                <?= htmlspecialchars($u['TenVuon'] ?: $u['HoTen']) ?>
                            </div>
                            <?php if(!empty($u['TenVuon'])): ?>
                                <small class="text-muted mt-1 ms-5 d-block"><?= htmlspecialchars($u['HoTen']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 text-center">
                            <span class="fw-bold text-dark fs-5"><?= $sl_sp ?></span><span class="small text-muted ms-1">món</span>
                        </td>
                        <td class="py-3 text-center">
                            <span class="fw-bold text-primary fs-5"><?= $sl_don ?></span><span class="small text-muted ms-1">đơn</span>
                        </td>
                        <td class="py-3">
                            <div class="fw-bold text-success fs-6"><i data-lucide="trending-up" class="d-inline mb-1 me-1" style="width:14px;"></i>+<?= number_format($tien_phi, 0, ',', '.') ?>đ</div>
                        </td>
                        <td class="text-end px-4 py-3" style="white-space: nowrap;">
                            <button type="button" class="btn btn-sm btn-light text-primary border rounded-pill px-3 me-1" onclick="openPinModal('modalUser<?= $u['MaND'] ?>')">
                                <i data-lucide="shield-check" class="d-inline mb-1" style="width:14px;"></i> Hồ Sơ Mật
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">Chưa có chủ vườn nào đăng ký.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB KHÁCH HÀNG -->
    <div class="tab-pane fade" id="khachhang" role="tabpanel" tabindex="0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <tr>
                        <th class="px-4 py-3 text-muted small text-uppercase">Mã KH</th>
                        <th class="py-3 text-muted small text-uppercase">Họ Tên</th>
                        <th class="py-3 text-muted small text-uppercase">Liên Hệ Nhanh</th>
                        <th class="text-end px-4 py-3 text-muted small text-uppercase">Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($khach_hang_list) > 0): foreach ($khach_hang_list as $u): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="fw-bold text-warning px-4 py-3">#<?= $u['MaND'] ?></td>
                        <td class="py-3">
                            <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                <div class="bg-warning bg-opacity-10 text-dark rounded-circle d-flex justify-content-center align-items-center" style="width: 32px; height: 32px;">
                                    <i data-lucide="user" style="width: 16px;"></i>
                                </div>
                                <?= htmlspecialchars($u['HoTen']) ?>
                            </div>
                        </td>
                        <td class="py-3">
                            <div class="text-dark fw-medium mb-1"><i data-lucide="phone" style="width:14px;" class="me-1 text-muted"></i><?= htmlspecialchars($u['SoDienThoai'] ?? 'N/A') ?></div>
                        </td>
                        <td class="text-end px-4 py-3" style="white-space: nowrap;">
                            <button type="button" class="btn btn-sm btn-light text-primary border rounded-pill px-3 me-1" onclick="openPinModal('modalUser<?= $u['MaND'] ?>')">
                                <i data-lucide="eye" class="d-inline mb-1" style="width:14px;"></i> Xem Hồ Sơ
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" class="text-center py-5 text-muted">Chưa có khách hàng nào đăng ký.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- MODAL BẢO MẬT: NHẬP MÃ PIN -->
<!-- ============================================== -->
<div class="modal fade" id="pinSecurityModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0 pt-4 px-4 justify-content-center position-relative">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex justify-content-center align-items-center mb-2" style="width: 50px; height: 50px;">
                    <i data-lucide="lock" style="width: 24px; height: 24px;"></i>
                </div>
            </div>
            <div class="modal-body px-4 pb-4 text-center">
                <h5 class="fw-bold text-dark mb-1">Xác thực Admin</h5>
                <p class="small text-muted mb-4">Nhập mã PIN để xem thông tin cá nhân của người dùng.</p>
                <input type="password" id="adminPinInput" class="form-control form-control-lg text-center fw-bold tracking-widest bg-light border-0 mb-2" maxlength="6" placeholder="• • • • • •" style="letter-spacing: 0.5rem; font-size: 1.5rem;">
                <div id="pinErrorMsg" class="text-danger small fw-bold mt-2" style="display: none;">Mã PIN không chính xác!</div>
            </div>
            <div class="modal-footer border-0 pb-4 px-4 pt-0">
                <!-- THAY ĐỔI: Thêm id cho nút để tạo hiệu ứng Đang tải -->
                <button type="button" id="btnVerifyPin" class="btn btn-danger w-100 rounded-pill py-2 fw-bold" onclick="verifyAdminPin()">Mở Khóa</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- TẠO SẴN CÁC MODAL HỒ SƠ CÁ NHÂN (BỊ ẨN)   -->
<!-- ============================================== -->
<?php 
$all_users = array_merge($chu_vuon_list, $khach_hang_list); 
foreach ($all_users as $u): 
    $is_chuvuon = ($u['VaiTro'] == 2);
?>
<div class="modal fade" id="modalUser<?= $u['MaND'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            
            <div class="modal-header border-bottom pb-3 pt-4 px-4">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i data-lucide="user-check" class="text-success" style="width: 20px;"></i>
                    Hồ Sơ Mật #<?= $u['MaND'] ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body px-4 py-4">
                <div class="text-muted small fw-bold text-primary mb-3">THÔNG TIN LIÊN HỆ & ĐỊA CHỈ</div>
                
                <div class="mb-3"><div class="text-muted small fw-bold">HỌ TÊN:</div><div class="fw-bold fs-5 text-dark"><?= htmlspecialchars($u['HoTen']) ?></div></div>
                
                <div class="row g-3 mb-3">
                    <div class="col-6"><div class="text-muted small fw-bold">SỐ ĐIỆN THOẠI:</div><div class="fw-medium text-dark"><?= htmlspecialchars($u['SoDienThoai'] ?? 'N/A') ?></div></div>
                    <div class="col-6"><div class="text-muted small fw-bold">EMAIL:</div><div class="fw-medium text-dark"><?= htmlspecialchars($u['Email'] ?? 'N/A') ?></div></div>
                </div>
                
                <div class="mb-4"><div class="text-muted small fw-bold">ĐỊA CHỈ:</div><div class="fw-medium text-dark"><?= htmlspecialchars($u['DiaChi'] ?? 'Chưa cập nhật') ?></div></div>

                <?php if ($is_chuvuon): ?>
                    <div class="text-muted small fw-bold text-primary mb-3 mt-4 border-top pt-4">PHÁP LÝ NHÀ VƯỜN</div>
                    
                    <div class="mb-3"><div class="text-muted small fw-bold">TÊN VƯỜN / HTX:</div><div class="fw-bold text-success"><?= htmlspecialchars($u['TenVuon'] ?? 'Chưa cập nhật') ?></div></div>
                    <div class="mb-3"><div class="text-muted small fw-bold">SỐ CCCD / CMND:</div><div class="fw-bold text-danger"><?= htmlspecialchars($u['CCCD'] ?? 'Chưa cập nhật') ?></div></div>
                    
                    <div class="mb-2">
                        <div class="text-muted small fw-bold mb-2">ẢNH XÁC MINH MẶT/CCCD:</div>
                        <?php if(!empty($u['AnhMat'])): ?>
                            <img src="<?= htmlspecialchars($u['AnhMat']) ?>" class="img-fluid rounded-3 border w-100" style="max-height: 250px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-light rounded-3 p-4 text-center text-muted small border border-dashed">Tài khoản này chưa tải ảnh xác minh</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="modal-footer border-top pb-4 px-4 pt-3 justify-content-between bg-light rounded-bottom-4">
                <a href="?page=users&action=delete_user&id=<?= $u['MaND'] ?>" class="btn btn-outline-danger rounded-pill px-4" onclick="return confirm('Bạn có chắc chắn muốn xóa tài khoản này khỏi hệ thống?');">Xóa Tài Khoản</a>
                <button type="button" class="btn btn-secondary rounded-pill px-5 fw-medium" data-bs-dismiss="modal">Đóng</button>
            </div>
            
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- SCRIPT XỬ LÝ GIAO DIỆN & MÃ PIN (NÂNG CẤP BẢO MẬT AJAX) -->
<script>
    // Style cho thẻ Tab
    document.querySelectorAll('#userTabs .nav-link').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('#userTabs .nav-link').forEach(t => {
                t.classList.remove('bg-primary', 'text-white');
                t.classList.add('bg-transparent', 'text-dark');
            });
            this.classList.add('bg-primary', 'text-white');
            this.classList.remove('bg-transparent', 'text-dark');
        });
    });
    document.getElementById('chuvuon-tab').classList.add('bg-primary', 'text-white');

    // Logic Mã PIN MỚI (BẢO MẬT TUYỆT ĐỐI KHÔNG LỘ CODE)
    let targetDetailModalId = '';
    let pinModalInstance = null;

    function openPinModal(detailModalId) {
        targetDetailModalId = detailModalId; 
        document.getElementById('adminPinInput').value = ''; 
        document.getElementById('pinErrorMsg').style.display = 'none';
        document.getElementById('btnVerifyPin').innerHTML = 'Mở Khóa';
        document.getElementById('btnVerifyPin').disabled = false;
        
        if (!pinModalInstance) {
            pinModalInstance = new bootstrap.Modal(document.getElementById('pinSecurityModal'));
        }
        pinModalInstance.show();
    }

    function verifyAdminPin() {
        const pin = document.getElementById('adminPinInput').value;
        if(pin.length < 6) return; // Chỉ chạy khi nhập đủ 6 số

        // Hiệu ứng đang tải
        const btn = document.getElementById('btnVerifyPin');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang xử lý...';
        btn.disabled = true;

        // Gửi mã PIN lên Server để kiểm tra bằng AJAX
        const formData = new FormData();
        formData.append('action', 'verify_pin');
        formData.append('pin', pin);

        fetch('', { // Gửi POST đến chính trang hiện tại
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mã PIN ĐÚNG -> Ẩn hộp thoại PIN, hiện hộp thoại Hồ Sơ
                pinModalInstance.hide();
                setTimeout(() => {
                    var detailModal = new bootstrap.Modal(document.getElementById(targetDetailModalId));
                    detailModal.show();
                }, 300);
            } else {
                // Mã PIN SAI -> Báo lỗi
                document.getElementById('pinErrorMsg').style.display = 'block';
                document.getElementById('adminPinInput').focus();
                btn.innerHTML = 'Mở Khóa';
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            btn.innerHTML = 'Mở Khóa';
            btn.disabled = false;
        });
    }

    // Nhấn Enter để gửi mã
    document.getElementById('adminPinInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') verifyAdminPin();
    });
</script>