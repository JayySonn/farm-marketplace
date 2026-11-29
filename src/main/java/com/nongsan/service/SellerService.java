package com.nongsan.service;

import com.nongsan.entity.*;
import com.nongsan.repository.*;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.math.BigDecimal;
import java.math.RoundingMode;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;
import java.util.ArrayList;
import java.util.Collections;
import java.util.LinkedHashSet;
import java.util.Set;

@Service
public class SellerService {

    @Autowired
    private NongSanRepository nongSanRepository;

    @Autowired
    private DanhMucRepository danhMucRepository;

    @Autowired
    private DonHangRepository donHangRepository;

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private YeuCauRutTienRepository yeuCauRutTienRepository;

    @Autowired
    private ChiTietDonHangRepository chiTietDonHangRepository;

    @Value("${app.upload-dir:/app/storage/uploads}")
    private String uploadDir;

    public boolean isApprovedSeller(Integer sellerId) {
        return nguoiDungRepository.findById(sellerId)
                .map(seller -> !seller.isDeleted() && Integer.valueOf(2).equals(seller.getVaiTro())
                        && seller.getSellerApprovalStatus() == SellerApprovalStatus.APPROVED)
                .orElse(false);
    }

    private NguoiDung requireApprovedSeller(Integer sellerId) {
        NguoiDung seller = nguoiDungRepository.findById(sellerId)
                .orElseThrow(() -> new IllegalArgumentException("Nhà vườn không tồn tại!"));
        if (seller.isDeleted()) {
            throw new IllegalStateException("Tài khoản đã bị xóa và không thể sử dụng chức năng bán hàng.");
        }
        if (!Integer.valueOf(2).equals(seller.getVaiTro())) {
            throw new IllegalArgumentException("Tài khoản không có quyền Chủ Vườn.");
        }
        if (seller.getSellerApprovalStatus() != SellerApprovalStatus.APPROVED) {
            if (seller.getSellerApprovalStatus() == SellerApprovalStatus.PENDING) {
                throw new IllegalStateException("Tài khoản đang chờ admin duyệt");
            }
            throw new IllegalStateException("Tài khoản Chủ Vườn chưa được Admin duyệt.");
        }
        return seller;
    }

    public List<NongSan> getSellerProducts(Integer sellerId) {
        requireApprovedSeller(sellerId);
        return nongSanRepository.findByNongDanMaNDWithNongDanAndDanhMuc(sellerId);
    }

    public List<DanhMuc> getAllCategories() {
        return danhMucRepository.findAll();
    }

    @Transactional
    public void addProduct(Integer sellerId, String tenNS, Integer maDM, BigDecimal giaBan,
                           String donViTinh, Float soLuongTon, String tieuChuan, String moTa,
                           MultipartFile hinhAnh) {
        NguoiDung seller = requireApprovedSeller(sellerId);
        if (tenNS == null || tenNS.trim().isEmpty() || maDM == null || giaBan == null) {
            throw new IllegalArgumentException("Vui lòng điền đủ các thông tin bắt buộc!");
        }

        DanhMuc dm = danhMucRepository.findById(maDM)
                .orElseThrow(() -> new IllegalArgumentException("Danh mục không tồn tại!"));

        NongSan ns = new NongSan();
        ns.setNongDan(seller);
        ns.setDanhMuc(dm);
        ns.setTenNS(tenNS.trim());
        ns.setGiaBan(giaBan);
        ns.setDonViTinh(donViTinh != null ? donViTinh.trim() : "1 KG");
        ns.setSoLuongTon(soLuongTon != null ? soLuongTon : 0f);
        ns.setTieuChuan(tieuChuan != null ? tieuChuan.trim() : "Nông sản sạch địa phương");
        ns.setMoTa(moTa != null ? moTa.trim() : "");
        ns.setTrangThaiDuyet(0); // Chờ duyệt

        if (hinhAnh != null && !hinhAnh.isEmpty()) {
            String originalFilename = hinhAnh.getOriginalFilename();
            String ext = "";
            if (originalFilename != null && originalFilename.contains(".")) {
                ext = originalFilename.substring(originalFilename.lastIndexOf(".")).toLowerCase();
            }
            if (!ext.equals(".jpg") && !ext.equals(".jpeg") && !ext.equals(".png") && !ext.equals(".webp")) {
                throw new IllegalArgumentException("Chỉ chấp nhận file ảnh JPG, JPEG, PNG, WEBP.");
            }

            try {
                Path uploadPath = Paths.get(uploadDir);
                if (!Files.exists(uploadPath)) {
                    Files.createDirectories(uploadPath);
                }
                String fileName = System.currentTimeMillis() + "_" + originalFilename.replaceAll("\\s+", "_");
                Path filePath = uploadPath.resolve(fileName);
                Files.copy(hinhAnh.getInputStream(), filePath);
                ns.setHinhAnh("uploads/" + fileName);
            } catch (IOException e) {
                throw new RuntimeException("Lỗi lưu file ảnh: " + e.getMessage());
            }
        }

        nongSanRepository.save(ns);
    }

    @Transactional
    public void updateProduct(Integer sellerId, Integer productId, String tenNS, BigDecimal giaBan,
                              Float soLuongTon, String tieuChuan) {
        requireApprovedSeller(sellerId);
        Optional<NongSan> nsOpt = nongSanRepository.findById(productId);
        if (nsOpt.isEmpty()) throw new IllegalArgumentException("Sản phẩm không tồn tại!");

        NongSan ns = nsOpt.get();
        if (!ns.getNongDan().getMaND().equals(sellerId)) {
            throw new IllegalArgumentException("Bạn không có quyền sửa sản phẩm này!");
        }

        if (tenNS != null && !tenNS.trim().isEmpty()) ns.setTenNS(tenNS.trim());
        if (giaBan != null) ns.setGiaBan(giaBan);
        if (soLuongTon != null) ns.setSoLuongTon(soLuongTon);
        if (tieuChuan != null) ns.setTieuChuan(tieuChuan.trim());

        nongSanRepository.save(ns);
    }

    @Transactional
    public void deleteProduct(Integer sellerId, Integer productId) {
        requireApprovedSeller(sellerId);
        Optional<NongSan> nsOpt = nongSanRepository.findById(productId);
        if (nsOpt.isEmpty()) return;

        NongSan ns = nsOpt.get();
        if (!ns.getNongDan().getMaND().equals(sellerId)) {
            throw new IllegalArgumentException("Bạn không có quyền xóa sản phẩm này!");
        }

        try {
            nongSanRepository.delete(ns);
        } catch (Exception e) {
            throw new IllegalStateException("Sản phẩm đã có đơn đặt hàng, không thể xóa!");
        }
    }

    public List<DonHang> getSellerOrders(Integer sellerId, Integer trangThai) {
        requireApprovedSeller(sellerId);
        return donHangRepository.findSellerOrders(sellerId, trangThai);
    }

    @Transactional
    public void updateOrderStatus(Integer orderId, Integer newStatus, Integer sellerId) {
        requireApprovedSeller(sellerId);
        Optional<DonHang> dhOpt = donHangRepository.findById(orderId);
        if (dhOpt.isEmpty()) {
            throw new IllegalArgumentException("Đơn hàng không tồn tại!");
        }
        DonHang dh = dhOpt.get();

        List<ChiTietDonHang> items = chiTietDonHangRepository.findByMaDH(orderId);
        boolean belongsToSeller = items.stream().anyMatch(ct -> ct.getNongSan() != null
                && ct.getNongSan().getNongDan() != null
                && ct.getNongSan().getNongDan().getMaND().equals(sellerId));
        if (!belongsToSeller) {
            throw new IllegalArgumentException("Bạn không có quyền cập nhật đơn hàng này!");
        }

        Integer oldStatus = dh.getTrangThai();
        dh.setTrangThai(newStatus);
        donHangRepository.save(dh);

        // Khi đơn hàng hoàn tất (3) -> cộng tiền doanh thu vào ví chủ vườn (khớp legacy hoan_thành)
        if (newStatus == 3 && !newStatus.equals(oldStatus)) {
            creditSellerOnOrderComplete(items, sellerId);
        }
        // Khi hủy đơn (4) -> hoàn lại tồn kho cho sản phẩm của chủ vườn (khớp legacy huy_don)
        if (newStatus == 4 && !newStatus.equals(oldStatus)) {
            restoreStockOnOrderCancel(items, sellerId);
        }
    }

    private void creditSellerOnOrderComplete(List<ChiTietDonHang> items, Integer sellerId) {
        BigDecimal total = BigDecimal.ZERO;
        for (ChiTietDonHang ct : items) {
            NongSan ns = ct.getNongSan();
            if (ns == null || ns.getNongDan() == null || !ns.getNongDan().getMaND().equals(sellerId)) {
                continue;
            }
            BigDecimal soLuong = BigDecimal.valueOf(ct.getSoLuong() != null ? ct.getSoLuong() : 0f);
            BigDecimal donGia = ct.getDonGia() != null ? ct.getDonGia() : BigDecimal.ZERO;
            Integer tienSanBu = ct.getTienSanBu() != null ? ct.getTienSanBu() : 0;
            BigDecimal tong = soLuong.multiply(donGia).add(BigDecimal.valueOf(tienSanBu));
            BigDecimal hoaHong = BigDecimal.ZERO;
            if (ns.getDanhMuc() != null && ns.getDanhMuc().getHoaHong() != null) {
                hoaHong = ns.getDanhMuc().getHoaHong();
            }
            BigDecimal phi = tong.multiply(hoaHong).divide(BigDecimal.valueOf(100), 2, RoundingMode.HALF_UP);
            total = total.add(tong.subtract(phi));
        }
        if (total.compareTo(BigDecimal.ZERO) > 0) {
            NguoiDung seller = nguoiDungRepository.findById(sellerId)
                    .orElseThrow(() -> new IllegalArgumentException("Chủ vườn không tồn tại!"));
            seller.setSoDuVi((seller.getSoDuVi() != null ? seller.getSoDuVi() : BigDecimal.ZERO).add(total));
            nguoiDungRepository.save(seller);
        }
    }

    private void restoreStockOnOrderCancel(List<ChiTietDonHang> items, Integer sellerId) {
        for (ChiTietDonHang ct : items) {
            NongSan ns = ct.getNongSan();
            if (ns == null || ns.getNongDan() == null || !ns.getNongDan().getMaND().equals(sellerId)) {
                continue;
            }
            ns.setSoLuongTon((ns.getSoLuongTon() != null ? ns.getSoLuongTon() : 0f) + ct.getSoLuong());
            nongSanRepository.save(ns);
        }
    }

    public NguoiDung getSellerProfile(Integer sellerId) {
        return nguoiDungRepository.findById(sellerId).orElse(null);
    }

    @Transactional
    public void updateSellerProfile(Integer sellerId, String hoTen, String sdt, String email,
                                    String diaChi, String tenVuon, String cccd, String nganHang,
                                    String soTaiKhoan, MultipartFile anhMat) {
        NguoiDung seller = nguoiDungRepository.findById(sellerId)
                .orElseThrow(() -> new IllegalArgumentException("Người dùng không tồn tại!"));

        if (hoTen != null) seller.setHoTen(hoTen.trim());
        if (sdt != null) seller.setSoDienThoai(sdt.trim());
        if (email != null) seller.setEmail(email.trim());
        if (diaChi != null) seller.setDiaChi(diaChi.trim());
        if (tenVuon != null) seller.setTenVuon(tenVuon.trim());
        if (cccd != null) seller.setCccd(cccd.trim());
        if (nganHang != null) seller.setNganHang(nganHang.trim());
        if (soTaiKhoan != null) seller.setSoTaiKhoan(soTaiKhoan.trim());

        if (anhMat != null && !anhMat.isEmpty()) {
            try {
                Path userUploadPath = Paths.get(uploadDir, "users");
                if (!Files.exists(userUploadPath)) {
                    Files.createDirectories(userUploadPath);
                }
                String ext = ".jpg";
                String orig = anhMat.getOriginalFilename();
                if (orig != null && orig.contains(".")) {
                    ext = orig.substring(orig.lastIndexOf("."));
                }
                String fileName = "cv_" + System.currentTimeMillis() + ext;
                Files.copy(anhMat.getInputStream(), userUploadPath.resolve(fileName));
                seller.setAnhMat("uploads/users/" + fileName);
            } catch (IOException e) {
                throw new RuntimeException("Lỗi lưu ảnh: " + e.getMessage());
            }
        }

        nguoiDungRepository.save(seller);
    }

    public List<YeuCauRutTien> getWithdrawalRequests(Integer sellerId) {
        requireApprovedSeller(sellerId);
        return yeuCauRutTienRepository.findByMaNDOrderByNgayYeuCauDesc(sellerId);
    }

    @Transactional
    public void requestWithdrawal(Integer sellerId, Integer amount) {
        NguoiDung seller = requireApprovedSeller(sellerId);
        if (amount == null || amount < 50000) {
            throw new IllegalArgumentException("Số tiền rút tối thiểu là 50.000đ!");
        }

        if (seller.getNganHang() == null || seller.getNganHang().trim().isEmpty()
                || seller.getSoTaiKhoan() == null || seller.getSoTaiKhoan().trim().isEmpty()) {
            throw new IllegalArgumentException("Vui lòng cập nhật số tài khoản ngân hàng trong Hồ sơ trước khi rút tiền!");
        }

        BigDecimal currentBalance = seller.getSoDuVi() != null ? seller.getSoDuVi() : BigDecimal.ZERO;
        if (currentBalance.compareTo(BigDecimal.valueOf(amount)) < 0) {
            throw new IllegalArgumentException("Số dư khả dụng không đủ!");
        }

        // Trừ số dư
        seller.setSoDuVi(currentBalance.subtract(BigDecimal.valueOf(amount)));
        nguoiDungRepository.save(seller);

        // Tạo yêu cầu
        YeuCauRutTien yc = new YeuCauRutTien();
        yc.setMaND(sellerId);
        yc.setSoTien(amount);
        yc.setTrangThai(0); // Chờ duyệt
        yc.setNgayYeuCau(LocalDateTime.now());
        yeuCauRutTienRepository.save(yc);
    }
}
