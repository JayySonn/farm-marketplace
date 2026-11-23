<?php
require_once __DIR__ . '/../libs/common-lib/bootstrap.php';
session_start();
require_once DB_PATH;
$database = new Database();
$db = $database->getConnection();

$message = "";

$kho_du_lieu = [
    'Trái cây' => [
        ['TenNS' => 'Sầu Riêng Ri6 Hữu Cơ', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1633504581786-316c8002b1b9?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Dưa Hấu Đỏ Không Hạt', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1589984662646-e7b2e4962f18?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Chuối già Nam Mỹ', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1481349518771-20055b2a7b24?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Bơ 304 Xuất Khẩu', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1523049673857-eb18f1d7b578?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Xoài Cát Hòa Lộc', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1553284965-83fd3e82fa5a?q=80&w=500&auto=format&fit=crop']
    ],
    'Rau' => [
        ['TenNS' => 'Cải Thìa Hữu Cơ', 'DVT' => '1 Bó', 'Anh' => 'https://images.unsplash.com/photo-1596483478951-b0629a997eb7?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Xà Lách Lolo Xanh', 'DVT' => '1 Bó', 'Anh' => 'https://images.unsplash.com/photo-1622206151226-18ca2c9ab4a1?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Cải Bó Xôi (Spinach)', 'DVT' => '500g', 'Anh' => 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?q=80&w=500&auto=format&fit=crop']
    ],
    'Củ quả' => [
        ['TenNS' => 'Cà Rốt Đà Lạt', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Khoai Tây Vàng', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1518977676601-b53f82aba655?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Hành Tây Trắng', 'DVT' => '1KG', 'Anh' => 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?q=80&w=500&auto=format&fit=crop']
    ],
    'Đặc sản' => [
        ['TenNS' => 'Mật Ong Rừng U Minh', 'DVT' => 'Chai 500ml', 'Anh' => 'https://images.unsplash.com/photo-1587049352847-4d4b126305a2?q=80&w=500&auto=format&fit=crop'],
        ['TenNS' => 'Gạo ST25 Sóc Trăng', 'DVT' => 'Bao 5KG', 'Anh' => 'https://images.unsplash.com/photo-1586201375761-83865001e8ac?q=80&w=500&auto=format&fit=crop']
    ]
];

// NÚT 1: TẠO SẢN PHẨM MỚI
if (isset($_POST['btn_tao_data'])) {
    try {
        $db->beginTransaction();
        $danh_sach_chu_vuon = [];
        for ($i = 1; $i <= 5; $i++) {
            $ten_vuon = "[TEST] Hợp Tác Xã " . chr(64 + $i);
            $sdt = "099" . rand(1000000, 9999999); 
            $avatar = "https://i.pravatar.cc/150?img=" . ($i + 40);
            
            $stmt_nd = $db->prepare("INSERT INTO nguoidung (HoTen, TenVuon, SoDienThoai, MatKhau, VaiTro, TrangThai, AnhMat, DiaChi) 
                                     VALUES (?, ?, ?, '123456', 2, 1, ?, 'Miền Tây, Việt Nam')");
            $stmt_nd->execute([$ten_vuon, $ten_vuon, $sdt, $avatar]);
            $danh_sach_chu_vuon[] = $db->lastInsertId();
        }

        foreach ($kho_du_lieu as $tu_khoa_dm => $danh_sach_mon) {
            $stmt_dm = $db->prepare("SELECT MaDM FROM danhmuc WHERE TenDM LIKE ? LIMIT 1");
            $stmt_dm->execute(["%$tu_khoa_dm%"]);
            $kq_dm = $stmt_dm->fetch(PDO::FETCH_ASSOC);
            $ma_dm = $kq_dm ? $kq_dm['MaDM'] : 1;

            foreach ($danh_sach_mon as $mon) {
                foreach ($danh_sach_chu_vuon as $ma_nong_dan) {
                    $gia_ngau_nhien = rand(15, 95) * 1000; 
                    $so_luong_ton = rand(10, 500);

                    $stmt_ns = $db->prepare("INSERT INTO nongsan (TenNS, GiaBan, DonViTinh, HinhAnh, SoLuongTon, TrangThaiDuyet, MaNongDan, MaDM, MoTa) 
                                             VALUES (?, ?, ?, ?, ?, 1, ?, ?, 'Hàng test giao diện hệ thống.')");
                    $stmt_ns->execute([$mon['TenNS'], $gia_ngau_nhien, $mon['DVT'], $mon['Anh'], $so_luong_ton, $ma_nong_dan, $ma_dm]);
                }
            }
        }
        $db->commit();
        $message = "<div class='alert alert-success fw-bold text-start'><i data-lucide='check-circle' class='me-2 d-inline'></i> Đã tạo thành công sản phẩm ảo!</div>";
    } catch (Exception $e) {
        $db->rollBack();
        $message = "<div class='alert alert-danger'>Lỗi NÚT 1: " . $e->getMessage() . "</div>";
    }
}

// NÚT 2: BƠM ĐƠN HÀNG 6 THÁNG GẦN NHẤT
if (isset($_POST['btn_tao_luot_mua'])) {
    try {
        $db->beginTransaction();
        
        $stmt_check_ct = $db->query("DESCRIBE chitietdonhang");
        $cols_ct = $stmt_check_ct->fetchAll(PDO::FETCH_COLUMN);
        $col_madonhang = in_array('MaDH', $cols_ct) ? 'MaDH' : 'MaDonHang';
        $col_dongia = in_array('DonGia', $cols_ct) ? 'DonGia' : (in_array('Gia', $cols_ct) ? 'Gia' : 'GiaBan');

        $stmt_sp = $db->query("SELECT MaNS, GiaBan FROM nongsan ORDER BY RAND() LIMIT 20");
        $sp_list = $stmt_sp->fetchAll(PDO::FETCH_ASSOC);

        if (count($sp_list) > 0) {
            
            $thang_hien_tai = (int)date('m');
            $nam_hien_tai = (int)date('Y');
            $tong_so_don_da_tao = 0;

            // Vòng lặp lùi về 5 tháng trước + tháng hiện tại = 6 tháng
            for ($i = 5; $i >= 0; $i--) {
                $thang_tao = $thang_hien_tai - $i;
                $nam_tao = $nam_hien_tai;
                
                // Xử lý lùi năm nếu tháng <= 0
                if ($thang_tao <= 0) {
                    $thang_tao += 12;
                    $nam_tao -= 1;
                }
                
                // Định dạng lại tháng (vd: 5 -> 05)
                $thang_str = str_pad($thang_tao, 2, "0", STR_PAD_LEFT);
                
                // Trong mỗi tháng, tạo ngẫu nhiên từ 5 đến 15 đơn hàng
                $so_don_trong_thang = rand(5, 15);
                
                for ($j = 0; $j < $so_don_trong_thang; $j++) {
                    $ngay_random = rand(1, 28);
                    $ngay_str = str_pad($ngay_random, 2, "0", STR_PAD_LEFT);
                    $gio_random = rand(8, 22) . ":" . rand(10, 59) . ":" . rand(10, 59);
                    
                    // Ngày đặt hàng nhân tạo (Ví dụ: 2026-05-14 10:20:00)
                    $ngay_dat_gia_mao = "$nam_tao-$thang_str-$ngay_str $gio_random";

                    // 1. Tạo 1 khách hàng ngẫu nhiên cho đơn này
                    $sdt_khach = "088" . rand(1000000, 9999999);
                    $ten_khach = "[TEST] Đại Gia " . rand(1, 999);
                    $stmt_nd = $db->prepare("INSERT INTO nguoidung (HoTen, SoDienThoai, MatKhau, VaiTro, TrangThai, DiaChi) VALUES (?, ?, '123456', 3, 1, 'Cà Mau')");
                    $stmt_nd->execute([$ten_khach, $sdt_khach]);
                    $ma_kh = $db->lastInsertId();

                    // 2. Tạo đơn hàng với Ngày Đặt lùi về quá khứ, Trạng thái 3 (Hoàn Thành để lên biểu đồ)
                    $stmt_dh = $db->prepare("INSERT INTO donhang (MaNguoiMua, TrangThai, TongTien, NgayDat) VALUES (?, 3, 0, ?)");
                    $stmt_dh->execute([$ma_kh, $ngay_dat_gia_mao]);
                    $ma_dh = $db->lastInsertId();

                    // 3. Mua ngẫu nhiên 1 đến 3 sản phẩm trong giỏ hàng
                    $so_mon_mua = rand(1, 3);
                    $tong_tien_don = 0;
                    
                    for ($k = 0; $k < $so_mon_mua; $k++) {
                        // Chọn 1 sản phẩm bất kỳ
                        $sp_random = $sp_list[array_rand($sp_list)];
                        $so_luong_mua_ao = rand(10, 100); 
                        $tien_mon_nay = $sp_random['GiaBan'] * $so_luong_mua_ao;
                        $tong_tien_don += $tien_mon_nay;

                        $stmt_ct = $db->prepare("INSERT INTO chitietdonhang ($col_madonhang, MaNS, SoLuong, $col_dongia) VALUES (?, ?, ?, ?)");
                        $stmt_ct->execute([$ma_dh, $sp_random['MaNS'], $so_luong_mua_ao, $sp_random['GiaBan']]);
                    }

                    // Cập nhật lại tổng tiền thực sự cho đơn hàng
                    $db->prepare("UPDATE donhang SET TongTien = ? WHERE MaDH = ?")->execute([$tong_tien_don, $ma_dh]);
                    $tong_so_don_da_tao++;
                }
            }
            
            $message = "<div class='alert alert-warning fw-bold text-dark'><i data-lucide='trending-up' class='me-2 d-inline'></i> Đã tạo thành công $tong_so_don_da_tao Đơn hàng giả mạo rải rác trong 6 tháng qua. Hãy quay lại Admin F5 để xem Biểu đồ hoạt động!</div>";
        } else {
            $message = "<div class='alert alert-warning'><i data-lucide='alert-circle' class='me-2 d-inline'></i> Chưa có Nông sản nào để mua! Bạn hãy bấm 'Bơm 200 Sản Phẩm' trước nhé.</div>";
        }
        $db->commit();
    } catch (Exception $e) {
        $db->rollBack();
        $message = "<div class='alert alert-danger'><b>LỖI MYSQL:</b> " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// NÚT 3: XÓA DỮ LIỆU
if (isset($_POST['btn_xoa_data'])) {
    try {
        $db->beginTransaction();
        
        $stmt_check_ct = $db->query("DESCRIBE chitietdonhang");
        $cols_ct = $stmt_check_ct->fetchAll(PDO::FETCH_COLUMN);
        $col_madonhang_ct = in_array('MaDH', $cols_ct) ? 'MaDH' : 'MaDonHang';

        $stmt_check_dh = $db->query("DESCRIBE donhang");
        $cols_dh = $stmt_check_dh->fetchAll(PDO::FETCH_COLUMN);
        $col_madonhang_dh = in_array('MaDH', $cols_dh) ? 'MaDH' : 'MaDonHang';
        
        $stmt_get = $db->query("SELECT MaND FROM nguoidung WHERE TenVuon LIKE '[TEST]%' OR HoTen LIKE '[TEST]%'");
        $test_users = $stmt_get->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($test_users) > 0) {
            $ids = implode(',', $test_users);
            
            $db->exec("DELETE FROM chitietdonhang WHERE $col_madonhang_ct IN (SELECT $col_madonhang_dh FROM donhang WHERE MaNguoiMua IN ($ids))");
            $db->exec("DELETE FROM donhang WHERE MaNguoiMua IN ($ids)");
            $db->exec("DELETE FROM chitietdonhang WHERE MaNS IN (SELECT MaNS FROM nongsan WHERE MaNongDan IN ($ids))");
            $db->exec("DELETE FROM nongsan WHERE MaNongDan IN ($ids)");
            $db->exec("DELETE FROM nguoidung WHERE MaND IN ($ids)");
        }

        $db->commit();
        $message = "<div class='alert alert-danger fw-bold'><i data-lucide='trash-2' class='me-2 d-inline'></i> Đã dọn dẹp sạch sẽ toàn bộ Dữ liệu và Đơn hàng Test!</div>";
    } catch (Exception $e) {
        $db->rollBack();
        $message = "<div class='alert alert-danger'>Lỗi NÚT 3: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cỗ Máy Bơm Dữ Liệu Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow-lg border-0 p-5 text-center" style="max-width: 650px; border-radius: 2rem;">
        <div class="mb-4 text-primary">
            <i data-lucide="database" style="width: 64px; height: 64px;"></i>
        </div>
        <h2 class="fw-bold mb-3 text-dark">TRUNG TÂM TEST HỆ THỐNG</h2>
        <p class="text-muted mb-4" style="line-height: 1.6;">
            Sử dụng công cụ dưới đây để vẽ Biểu đồ Admin tự động bằng dữ liệu giả mạo từ các tháng trước.
        </p>
        
        <?= $message ?>

        <form method="POST" class="d-flex flex-column gap-3 mt-4">
            <button type="submit" name="btn_tao_data" class="btn btn-primary btn-lg fw-bold rounded-pill shadow-sm py-3">
                1. 🚀 BƠM SẢN PHẨM MỚI (Nếu kho trống)
            </button>
            <button type="submit" name="btn_tao_luot_mua" class="btn btn-warning btn-lg fw-bold rounded-pill shadow-sm py-3 text-dark">
                2. 📈 BƠM ĐƠN HÀNG 6 THÁNG QUA (Vẽ Biểu Đồ)
            </button>
            <button type="submit" name="btn_xoa_data" class="btn btn-danger btn-lg fw-bold rounded-pill shadow-sm py-3 mt-3" onclick="return confirm('Toàn bộ Nông sản và Đơn hàng [TEST] sẽ bị xóa sạch. Bạn chắc chứ?');">
                3. 🗑️ DỌN SẠCH SERVER
            </button>
        </form>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>