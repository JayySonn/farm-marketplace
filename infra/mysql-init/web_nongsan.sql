-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: db
-- Thời gian đã tạo: Th10 01, 2026 lúc 02:00 PM
-- Phiên bản máy phục vụ: 10.6.28-MariaDB-ubu2204
-- Phiên bản PHP: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `web_nongsan`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietdonhang`
--

CREATE TABLE `chitietdonhang` (
  `MaDH` int(11) NOT NULL,
  `MaNS` int(11) NOT NULL,
  `SoLuong` float NOT NULL,
  `DonGia` decimal(15,2) NOT NULL,
  `TienSànBù` int(11) DEFAULT 0,
  `WalletCredited` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietdonhang`
--

INSERT INTO `chitietdonhang` (`MaDH`, `MaNS`, `SoLuong`, `DonGia`, `TienSànBù`) VALUES
(2, 11, 1, 20000.00, 0),
(3, 12, 2, 39000.00, 0),
(4, 12, 1, 39000.00, 0),
(5, 5, 1, 45000.00, 0),
(6, 13, 1, 34000.00, 0),
(7, 10, 2, 239000.00, 0),
(8, 7, 1, 11000.00, 0),
(9, 13, 1, 34000.00, 0),
(10, 12, 1, 39000.00, 0),
(11, 6, 1, 69000.00, 0),
(12, 10, 1, 239000.00, 0),
(13, 13, 1, 13999.00, 20001),
(14, 7, 10, 15000.00, -40000),
(15, 7, 1, 15000.00, -4000),
(16, 13, 1, 13999.00, 20001),
(17, 11, 1, 20000.00, 0),
(18, 13, 1, 13999.00, 20001),
(19, 11, 1, 20000.00, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietflashsale`
--

CREATE TABLE `chitietflashsale` (
  `MaFS` int(11) NOT NULL,
  `MaNS` int(11) NOT NULL,
  `GiaFlashSale` int(11) NOT NULL,
  `SoLuongKhuyenMai` int(11) NOT NULL,
  `DaBan` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietflashsale`
--

INSERT INTO `chitietflashsale` (`MaFS`, `MaNS`, `GiaFlashSale`, `SoLuongKhuyenMai`, `DaBan`) VALUES
(1, 5, 39999, 20, 0),
(1, 7, 15000, 10, 11),
(1, 8, 20000, 69, 0),
(1, 13, 13999, 10, 3);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danhgia`
--

CREATE TABLE `danhgia` (
  `MaDG` int(11) NOT NULL,
  `MaDH` int(11) NOT NULL,
  `MaNS` int(11) NOT NULL,
  `MaNguoiMua` int(11) NOT NULL,
  `SoSao` int(11) NOT NULL DEFAULT 5,
  `NoiDung` text DEFAULT NULL,
  `NgayDG` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `danhgia`
--

INSERT INTO `danhgia` (`MaDG`, `MaDH`, `MaNS`, `MaNguoiMua`, `SoSao`, `NoiDung`, `NgayDG`) VALUES
(1, 3, 12, 4, 5, 'sản phẩm tốt chất lượng giá cả hợp lý', '2026-09-28 17:42:29'),
(2, 2, 11, 4, 3, 'Thanh Long Nhiều Hạt không Ngon', '2026-09-30 14:40:49'),
(3, 14, 7, 4, 5, 'good', '2026-11-01 03:53:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danhmuc`
--

CREATE TABLE `danhmuc` (
  `MaDM` int(11) NOT NULL,
  `TenDM` varchar(100) NOT NULL,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `HoaHong` decimal(5,2) DEFAULT 3.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `danhmuc`
--

INSERT INTO `danhmuc` (`MaDM`, `TenDM`, `HinhAnh`, `HoaHong`) VALUES
(1, 'Trái cây', NULL, 3.00),
(2, 'Rau', NULL, 3.00),
(3, 'Củ quả', NULL, 1.00),
(4, 'Đặc sản địa phương', NULL, 2.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `donhang`
--

CREATE TABLE `donhang` (
  `MaDH` int(11) NOT NULL,
  `MaNguoiMua` int(11) NOT NULL,
  `NgayDat` timestamp NOT NULL DEFAULT current_timestamp(),
  `TongTien` decimal(15,2) NOT NULL DEFAULT 0.00,
  `TrangThai` tinyint(4) NOT NULL DEFAULT 0,
  `PhuongThucThanhToan` varchar(50) NOT NULL,
  `DiaChiGiaoHang` varchar(255) NOT NULL,
  `LyDoHuy` text DEFAULT NULL,
  `CodeGiamGia` varchar(20) DEFAULT NULL,
  `SoTienDuocGiam` int(11) DEFAULT 0,
  `MaVanDon_GHN` varchar(100) DEFAULT NULL,
  `PhiVanChuyen` decimal(10,2) DEFAULT 0.00,
  `TrangThaiThanhToan` int(11) NOT NULL DEFAULT 0,
  `MaGiaoDich_VNPay` varchar(100) DEFAULT NULL,
  `NganHang_VNPay` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `donhang`
--

INSERT INTO `donhang` (`MaDH`, `MaNguoiMua`, `NgayDat`, `TongTien`, `TrangThai`, `PhuongThucThanhToan`, `DiaChiGiaoHang`, `LyDoHuy`, `CodeGiamGia`, `SoTienDuocGiam`, `MaVanDon_GHN`, `PhiVanChuyen`, `TrangThaiThanhToan`, `MaGiaoDich_VNPay`, `NganHang_VNPay`) VALUES
(2, 4, '2026-09-28 06:41:58', 20000.00, 3, 'Chuyển khoản', 'Ấp 11 xã Mỹ Thành Cai Lậy Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(3, 4, '2026-09-28 06:44:56', 78000.00, 3, 'COD', 'Ấp 11 xã Mỹ Thành Cai Lậy Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(4, 4, '2026-09-30 07:50:32', 39000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(5, 4, '2026-09-30 07:50:42', 45000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(6, 4, '2026-09-30 07:57:50', 34000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(7, 4, '2026-09-30 08:02:10', 478000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(8, 4, '2026-09-30 08:45:48', 11000.00, 4, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(9, 4, '2026-09-30 08:49:56', 34000.00, 4, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', 'hết hàng', NULL, 0, NULL, 0.00, 0, NULL, NULL),
(10, 4, '2026-09-30 08:55:50', 39000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, NULL, 0, NULL, 0.00, 0, NULL, NULL),
(11, 4, '2026-09-30 12:03:10', 69000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, '', 0, NULL, 0.00, 0, NULL, NULL),
(12, 4, '2026-09-30 12:07:42', 234000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, 'SON', 5000, NULL, 0.00, 0, NULL, NULL),
(13, 4, '2026-09-30 12:20:46', 13999.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, '', 0, NULL, 0.00, 0, NULL, NULL),
(14, 4, '2026-09-30 13:47:14', 150000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, '', 0, NULL, 0.00, 0, NULL, NULL),
(15, 4, '2026-10-01 04:01:37', 15000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, '', 0, NULL, 0.00, 0, NULL, NULL),
(16, 4, '2026-10-01 04:03:20', 12599.10, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, 'TRAICAY', 1400, NULL, 0.00, 0, NULL, NULL),
(17, 4, '2026-10-01 04:13:05', 18000.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, 'TRAICAY', 2000, NULL, 0.00, 0, NULL, NULL),
(18, 4, '2026-10-01 04:22:59', 13999.00, 3, 'COD', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', NULL, '', 0, NULL, 0.00, 0, NULL, NULL),
(19, 4, '2026-11-01 03:56:22', 20000.00, 0, 'Thanh toán khi nhận hàng (COD)', 'Người nhận: Nguyễn Ngọc Sơn | SĐT: 0795847019 | ĐC: Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp, Xã Mỹ Thành Nam, Huyện Cai Lậy, Tiền Giang', NULL, '', 0, NULL, 0.00, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `flashsale`
--

CREATE TABLE `flashsale` (
  `MaFS` int(11) NOT NULL,
  `TenChuongTrinh` varchar(100) NOT NULL,
  `ThoiGianBatDau` datetime NOT NULL,
  `ThoiGianKetThuc` datetime NOT NULL,
  `TrangThai` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `flashsale`
--

INSERT INTO `flashsale` (`MaFS`, `TenChuongTrinh`, `ThoiGianBatDau`, `ThoiGianKetThuc`, `TrangThai`) VALUES
(1, 'Sale Chiều Chiều', '2026-09-30 18:42:00', '2026-10-02 18:42:00', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lienhe`
--

CREATE TABLE `lienhe` (
  `MaLH` int(11) NOT NULL,
  `MaND` int(11) DEFAULT NULL,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `ChuDe` varchar(255) NOT NULL,
  `NoiDung` text NOT NULL,
  `TrangThai` int(11) DEFAULT 0,
  `NgayGui` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `magiamgia`
--

CREATE TABLE `magiamgia` (
  `MaCode` varchar(20) NOT NULL,
  `PhanTramGiam` int(11) DEFAULT 0,
  `TienGiamTrucTiep` int(11) DEFAULT 0,
  `DonToiThieu` int(11) DEFAULT 0,
  `SoLuong` int(11) DEFAULT 100,
  `NgayHetHan` datetime DEFAULT NULL,
  `TrangThai` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `magiamgia`
--

INSERT INTO `magiamgia` (`MaCode`, `PhanTramGiam`, `TienGiamTrucTiep`, `DonToiThieu`, `SoLuong`, `NgayHetHan`, `TrangThai`) VALUES
('SON', 20, 0, 10, 100, '2027-06-01 20:24:00', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoidung`
--

CREATE TABLE `nguoidung` (
  `MaND` int(11) NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `VaiTro` tinyint(4) NOT NULL DEFAULT 3,
  `TrangThaiDuyetSeller` varchar(20) NOT NULL DEFAULT 'APPROVED',
  `TrangThai` tinyint(4) NOT NULL DEFAULT 1,
  `IsDeleted` tinyint(1) NOT NULL DEFAULT 0,
  `NgayTao` timestamp NOT NULL DEFAULT current_timestamp(),
  `TenVuon` varchar(255) DEFAULT NULL,
  `CCCD` varchar(20) DEFAULT NULL,
  `AnhMat` varchar(255) DEFAULT NULL,
  `TokenKhoiPhuc` varchar(255) DEFAULT NULL,
  `HanToken` datetime DEFAULT NULL,
  `NganHang` varchar(100) DEFAULT NULL,
  `SoTaiKhoan` varchar(50) DEFAULT NULL,
  `SoDuVi` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoidung`
--

INSERT INTO `nguoidung` (`MaND`, `HoTen`, `SoDienThoai`, `Email`, `MatKhau`, `DiaChi`, `VaiTro`, `TrangThaiDuyetSeller`, `TrangThai`, `NgayTao`, `TenVuon`, `CCCD`, `AnhMat`, `TokenKhoiPhuc`, `HanToken`, `NganHang`, `SoTaiKhoan`, `SoDuVi`) VALUES
(1, 'Quản Trị Viên', '', 'nongsanviet@gmail.com', '$2y$10$z5muwmfhtqA7VAEmw.t1Z.rhNN.rTnAMK5uqEfOFuKT2YU6MU8qey', NULL, 1, 'APPROVED', 1, '2026-09-28 03:39:54', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(3, 'Nguyễn Ngọc Sơn', '0336363276', 'joji19982@gmail.com', '$2y$10$4WT7wDICgaNzQ9RfVwkoquWl12dhXWPRhaxw6oKtH/JJlrW5ZDrqm', 'Châu Thành, Đồng Tháp', 2, 'APPROVED', 1, '2026-09-28 03:58:50', 'Nông Trại Trái Cây Sơn', '087023101019', 'uploads/users/cv_1790594026.png', NULL, NULL, 'VietCombank', '3123456789', 0.00),
(4, 'Nguyễn Ngọc Sơn', '0795847019', NULL, '$2y$10$rsy7JqKuE1AkLg4KzP.3DuIQR/pQESKM1BudVQ8dYdGs5ecIBRn8O', 'Ấp 11 xã Mỹ Thành ,Cai Lậy,Đồng Tháp', 3, 'APPROVED', 1, '2026-09-28 06:41:15', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nongsan`
--

CREATE TABLE `nongsan` (
  `MaNS` int(11) NOT NULL,
  `MaNongDan` int(11) NOT NULL,
  `MaDM` int(11) NOT NULL,
  `TenNS` varchar(150) NOT NULL,
  `GiaBan` decimal(15,2) NOT NULL,
  `DonViTinh` varchar(20) NOT NULL,
  `SoLuongTon` float NOT NULL DEFAULT 0,
  `MoTa` text DEFAULT NULL,
  `TieuChuan` varchar(50) DEFAULT NULL,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `AnhTrangChu` varchar(255) DEFAULT NULL,
  `TrangThaiDuyet` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nongsan`
--

INSERT INTO `nongsan` (`MaNS`, `MaNongDan`, `MaDM`, `TenNS`, `GiaBan`, `DonViTinh`, `SoLuongTon`, `MoTa`, `TieuChuan`, `HinhAnh`, `AnhTrangChu`, `TrangThaiDuyet`) VALUES
(5, 3, 1, 'Sầu Riêng R6', 45000.00, '1 KG', 19, 'Ngon', 'Đạt chuẩn VietGAP', 'uploads/1790571056_images.jpg', NULL, 1),
(6, 3, 1, 'Xoài keo', 69000.00, '1 KG', 10, 'Ngon Ngọt', 'Nông sản sạch địa phương', 'uploads/1790571722_32e64be05d413ea837c97c6da0ce4a461.jpeg', NULL, 1),
(7, 3, 1, 'Dưa Hấu Đỏ Không Hạt', 11000.00, '1 KG', 38, 'Ngon', 'Đạt chuẩn VietGAP', 'uploads/1790571838_dua_hau_k_hat.jpg', NULL, 1),
(8, 3, 1, 'Nhãn Indo', 43500.00, '1 KG', 33, 'Nguồn gốc rõ ràng', 'Chứng nhận Hữu cơ (Organic)', 'uploads/1790571896_nhan-ido-xuat-khau-sach-fruits-tt-ngon-5.jpg', NULL, 1),
(9, 3, 1, 'Chuối già Nam Mỹ', 6000.00, '1 KG', 80, 'Ngon Ngọt', 'Sản phẩm OCOP', 'uploads/1790571981_28eaa7e8028e38e966fa8fa794416129.jpg_720x720q80.jpg', NULL, 1),
(10, 3, 1, 'Cherry đỏ Mỹ', 239000.00, 'Hộp 200G', 7, 'Nguồn Gốc Rõ Ràng', 'Đạt chuẩn VietGAP', 'uploads/1790572059_images (2).jpg', NULL, 1),
(11, 3, 1, 'Thanh Long', 20000.00, '1 KG', 8, 'Số Lượng Có Hạn', 'Nông sản sạch địa phương', 'uploads/1790572261_thanh-long-1724776610022.webp', NULL, 1),
(12, 3, 1, 'Bơ 304', 39000.00, '1 KG', 4, 'Tại Địa Phương', 'Khác', 'uploads/1790572357_bo1-jpeg-1653556571-1653556582-7518-1653557453.jpg', NULL, 1),
(13, 3, 2, 'Cải Thìa', 34000.00, '1 Bó', 9, 'Tại Địa Phương', 'Nông sản sạch địa phương', 'uploads/1790576585_rau-xanh-cai-chip-1775708086456604084517.webp', NULL, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sodiachi`
--

CREATE TABLE `sodiachi` (
  `MaDC` int(11) NOT NULL,
  `MaND` int(11) DEFAULT NULL,
  `HoTenNhan` varchar(100) DEFAULT NULL,
  `SoDienThoai` varchar(15) DEFAULT NULL,
  `DiaChiChiTiet` text DEFAULT NULL,
  `TrangThai` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ThongBao`
--

CREATE TABLE `ThongBao` (
  `MaTB` int(11) NOT NULL,
  `MaND` int(11) NOT NULL,
  `TieuDe` varchar(255) NOT NULL,
  `NoiDung` text NOT NULL,
  `LoaiTB` varchar(50) DEFAULT 'info',
  `TrangThaiDoc` int(11) DEFAULT 0,
  `NgayTao` datetime DEFAULT current_timestamp(),
  `LienKet` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thongbao`
--

CREATE TABLE `thongbao` (
  `MaTB` int(11) NOT NULL,
  `MaND` int(11) NOT NULL,
  `TieuDe` varchar(255) NOT NULL,
  `NoiDung` text NOT NULL,
  `LoaiTB` varchar(50) DEFAULT 'info',
  `TrangThaiDoc` int(11) DEFAULT 0,
  `NgayTao` datetime DEFAULT current_timestamp(),
  `LienKet` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thongbao`
--

INSERT INTO `thongbao` (`MaTB`, `MaND`, `TieuDe`, `NoiDung`, `LoaiTB`, `TrangThaiDoc`, `NgayTao`, `LienKet`) VALUES
(3, 3, 'Chương Trinh sale Tháng 10', 'Rau Củ Quả', 'danger', 0, '2026-10-01 16:17:20', '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tinhot`
--

CREATE TABLE `tinhot` (
  `MaTin` int(11) NOT NULL DEFAULT 1,
  `NoiDung` text DEFAULT NULL,
  `TrangThai` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tinhot`
--

INSERT INTO `tinhot` (`MaTin`, `NoiDung`, `TrangThai`) VALUES
(1, '🔥 SIÊU SALE NÔNG SẢN CUỐI TUẦN - Giảm giá lên tới 50%!', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `TinHot`
--

CREATE TABLE `TinHot` (
  `MaTin` int(11) NOT NULL DEFAULT 1,
  `NoiDung` text DEFAULT NULL,
  `TrangThai` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `TinHot`
--

INSERT INTO `TinHot` (`MaTin`, `NoiDung`, `TrangThai`) VALUES
(1, '🔥 SIÊU SALE NÔNG SẢN CUỐI TUẦN - Giảm giá lên tới 50%!', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `yeucauruttien`
--

CREATE TABLE `yeucauruttien` (
  `MaYC` int(11) NOT NULL,
  `MaND` int(11) NOT NULL,
  `SoTien` int(11) NOT NULL,
  `TrangThai` int(11) DEFAULT 0 COMMENT '0: Chờ duyệt, 1: Thành công, 2: Từ chối',
  `NgayYeuCau` datetime DEFAULT current_timestamp(),
  `NgayXuLy` datetime DEFAULT NULL,
  `GhiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `yeucauruttien`
--

INSERT INTO `yeucauruttien` (`MaYC`, `MaND`, `SoTien`, `TrangThai`, `NgayYeuCau`, `NgayXuLy`, `GhiChu`) VALUES
(1, 3, 1240000, 1, '2026-10-01 15:02:49', '2026-10-01 15:19:31', 'Đã chuyển khoản thành công');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `YeuCauRutTien`
--

CREATE TABLE `YeuCauRutTien` (
  `MaYC` int(11) NOT NULL,
  `MaND` int(11) NOT NULL,
  `SoTien` int(11) NOT NULL,
  `TrangThai` int(11) DEFAULT 0 COMMENT '0: Chờ duyệt, 1: Thành công, 2: Từ chối',
  `NgayYeuCau` datetime DEFAULT current_timestamp(),
  `NgayXuLy` datetime DEFAULT NULL,
  `GhiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chitietdonhang`
--
ALTER TABLE `chitietdonhang`
  ADD PRIMARY KEY (`MaDH`,`MaNS`),
  ADD KEY `FK_CTDH_NongSan` (`MaNS`);

--
-- Chỉ mục cho bảng `chitietflashsale`
--
ALTER TABLE `chitietflashsale`
  ADD PRIMARY KEY (`MaFS`,`MaNS`),
  ADD KEY `MaNS` (`MaNS`);

--
-- Chỉ mục cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  ADD PRIMARY KEY (`MaDG`);

--
-- Chỉ mục cho bảng `danhmuc`
--
ALTER TABLE `danhmuc`
  ADD PRIMARY KEY (`MaDM`);

--
-- Chỉ mục cho bảng `donhang`
--
ALTER TABLE `donhang`
  ADD PRIMARY KEY (`MaDH`),
  ADD KEY `FK_DonHang_NguoiDung` (`MaNguoiMua`);

--
-- Chỉ mục cho bảng `flashsale`
--
ALTER TABLE `flashsale`
  ADD PRIMARY KEY (`MaFS`);

--
-- Chỉ mục cho bảng `lienhe`
--
ALTER TABLE `lienhe`
  ADD PRIMARY KEY (`MaLH`);

--
-- Chỉ mục cho bảng `magiamgia`
--
ALTER TABLE `magiamgia`
  ADD PRIMARY KEY (`MaCode`);

--
-- Chỉ mục cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`MaND`),
  ADD UNIQUE KEY `SoDienThoai` (`SoDienThoai`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Chỉ mục cho bảng `nongsan`
--
ALTER TABLE `nongsan`
  ADD PRIMARY KEY (`MaNS`),
  ADD KEY `FK_NongSan_NguoiDung` (`MaNongDan`),
  ADD KEY `FK_NongSan_DanhMuc` (`MaDM`);

--
-- Chỉ mục cho bảng `sodiachi`
--
ALTER TABLE `sodiachi`
  ADD PRIMARY KEY (`MaDC`);

--
-- Chỉ mục cho bảng `ThongBao`
--
ALTER TABLE `ThongBao`
  ADD PRIMARY KEY (`MaTB`);

--
-- Chỉ mục cho bảng `thongbao`
--
ALTER TABLE `thongbao`
  ADD PRIMARY KEY (`MaTB`);

--
-- Chỉ mục cho bảng `tinhot`
--
ALTER TABLE `tinhot`
  ADD PRIMARY KEY (`MaTin`);

--
-- Chỉ mục cho bảng `TinHot`
--
ALTER TABLE `TinHot`
  ADD PRIMARY KEY (`MaTin`);

--
-- Chỉ mục cho bảng `yeucauruttien`
--
ALTER TABLE `yeucauruttien`
  ADD PRIMARY KEY (`MaYC`);

--
-- Chỉ mục cho bảng `YeuCauRutTien`
--
ALTER TABLE `YeuCauRutTien`
  ADD PRIMARY KEY (`MaYC`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `danhgia`
--
ALTER TABLE `danhgia`
  MODIFY `MaDG` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `danhmuc`
--
ALTER TABLE `danhmuc`
  MODIFY `MaDM` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `donhang`
--
ALTER TABLE `donhang`
  MODIFY `MaDH` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT cho bảng `flashsale`
--
ALTER TABLE `flashsale`
  MODIFY `MaFS` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `lienhe`
--
ALTER TABLE `lienhe`
  MODIFY `MaLH` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `MaND` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `nongsan`
--
ALTER TABLE `nongsan`
  MODIFY `MaNS` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `sodiachi`
--
ALTER TABLE `sodiachi`
  MODIFY `MaDC` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `ThongBao`
--
ALTER TABLE `ThongBao`
  MODIFY `MaTB` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `thongbao`
--
ALTER TABLE `thongbao`
  MODIFY `MaTB` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT cho bảng `yeucauruttien`
--
ALTER TABLE `yeucauruttien`
  MODIFY `MaYC` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT cho bảng `YeuCauRutTien`
--
ALTER TABLE `YeuCauRutTien`
  MODIFY `MaYC` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `chitietdonhang`
--
ALTER TABLE `chitietdonhang`
  ADD CONSTRAINT `FK_CTDH_DonHang` FOREIGN KEY (`MaDH`) REFERENCES `donhang` (`MaDH`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_CTDH_NongSan` FOREIGN KEY (`MaNS`) REFERENCES `nongsan` (`MaNS`);

--
-- Ràng buộc cho bảng `chitietflashsale`
--
ALTER TABLE `chitietflashsale`
  ADD CONSTRAINT `chitietflashsale_ibfk_1` FOREIGN KEY (`MaFS`) REFERENCES `flashsale` (`MaFS`) ON DELETE CASCADE,
  ADD CONSTRAINT `chitietflashsale_ibfk_2` FOREIGN KEY (`MaNS`) REFERENCES `nongsan` (`MaNS`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `donhang`
--
ALTER TABLE `donhang`
  ADD CONSTRAINT `FK_DonHang_NguoiDung` FOREIGN KEY (`MaNguoiMua`) REFERENCES `nguoidung` (`MaND`);

--
-- Ràng buộc cho bảng `nongsan`
--
ALTER TABLE `nongsan`
  ADD CONSTRAINT `FK_NongSan_DanhMuc` FOREIGN KEY (`MaDM`) REFERENCES `danhmuc` (`MaDM`),
  ADD CONSTRAINT `FK_NongSan_NguoiDung` FOREIGN KEY (`MaNongDan`) REFERENCES `nguoidung` (`MaND`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
