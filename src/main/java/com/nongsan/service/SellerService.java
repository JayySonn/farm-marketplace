package com.nongsan.service;

import com.nongsan.dto.CategoryDto;
import com.nongsan.dto.SellerOrderDto;
import com.nongsan.dto.SellerOrderLineDto;
import com.nongsan.dto.SellerProductDto;
import com.nongsan.dto.SellerProfileDto;
import com.nongsan.dto.WithdrawalRequestDto;
import com.nongsan.entity.*;
import com.nongsan.repository.*;
import com.nongsan.util.ImageUploadValidator;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.math.BigDecimal;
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

    public List<SellerProductDto> getSellerProducts(Integer sellerId) {
        requireApprovedSeller(sellerId);
        return nongSanRepository.findByNongDanMaNDWithNongDanAndDanhMuc(sellerId).stream()
                .map(product -> new SellerProductDto(
                        product.getMaNS(),
                        product.getTenNS(),
                        product.getAnhTrangChu(),
                        product.getTieuChuan(),
                        product.getDanhMuc() != null ? product.getDanhMuc().getTenDM() : null,
                        product.getGiaBan(),
                        product.getSoLuongTon(),
                        product.getDonViTinh(),
                        product.getTrangThaiDuyet()
                ))
                .toList();
    }

    public List<CategoryDto> getAllCategories() {
        return danhMucRepository.findAll().stream()
                .map(category -> new CategoryDto(category.getMaDM(), category.getTenDM(), category.getHinhAnh()))
                .toList();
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
            String ext = ImageUploadValidator.detectAllowedExtension(hinhAnh);

            try {
                Path uploadPath = Paths.get(uploadDir);
                if (!Files.exists(uploadPath)) {
                    Files.createDirectories(uploadPath);
                }
                String fileName = System.currentTimeMillis() + "_" + ext;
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

    public List<SellerOrderDto> getSellerOrders(Integer sellerId, Integer trangThai) {
        requireApprovedSeller(sellerId);
        return donHangRepository.findSellerOrders(sellerId, trangThai).stream()
                .map(order -> new SellerOrderDto(
                        order.getMaDH(),
                        order.getNgayDat(),
                        order.getTrangThai(),
                        order.getDiaChiGiaoHang(),
                        order.getPhuongThucThanhToan(),
                        order.getChiTietDonHangs() == null ? List.of() : order.getChiTietDonHangs().stream()
                                .map(item -> new SellerOrderLineDto(
                                        item.getMaNS(),
                                        item.getNongSan() != null ? item.getNongSan().getAnhTrangChu() : null,
                                        item.getNongSan() != null ? item.getNongSan().getTenNS() : null,
                                        item.getSoLuong(),
                                        item.getDonGia()
                                ))
                                .toList()
                ))
                .toList();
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
        boolean validTransition = (Integer.valueOf(0).equals(oldStatus)
                && (Integer.valueOf(1).equals(newStatus) || Integer.valueOf(4).equals(newStatus)))
                || (Integer.valueOf(1).equals(oldStatus)
                && (Integer.valueOf(2).equals(newStatus) || Integer.valueOf(4).equals(newStatus)));
        if (!validTransition) {
            throw new IllegalStateException("Chuyển trạng thái đơn hàng không hợp lệ.");
        }
        if (Integer.valueOf(4).equals(newStatus)
                && Integer.valueOf(1).equals(dh.getTrangThaiThanhToan())) {
            throw new IllegalStateException("Đơn hàng đã thanh toán; cần xử lý hoàn tiền trước khi hủy.");
        }

        dh.setTrangThai(newStatus);
        donHangRepository.save(dh);

        // Khi hủy đơn (4) -> hoàn lại tồn kho cho sản phẩm của chủ vườn (khớp legacy huy_don)
        if (Integer.valueOf(4).equals(newStatus)) {
            restoreStockOnOrderCancel(items, sellerId);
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

    public SellerProfileDto getSellerProfile(Integer sellerId) {
        return nguoiDungRepository.findById(sellerId)
                .map(seller -> new SellerProfileDto(
                        seller.getHoTen(),
                        seller.getSoDienThoai(),
                        seller.getEmail(),
                        seller.getDiaChi(),
                        seller.getTenVuon(),
                        seller.getAvatarUrl(),
                        seller.getSoDuVi(),
                        seller.getNganHang(),
                        seller.getSoTaiKhoan(),
                        seller.getSellerApprovalStatus()
                ))
                .orElse(null);
    }

    public List<WithdrawalRequestDto> getWithdrawalRequests(Integer sellerId) {
        requireApprovedSeller(sellerId);
        return yeuCauRutTienRepository.findByMaNDOrderByNgayYeuCauDesc(sellerId).stream()
                .map(request -> new WithdrawalRequestDto(
                        request.getMaYC(),
                        request.getSoTien(),
                        request.getNgayYeuCau(),
                        request.getTrangThai(),
                        request.getGhiChu()
                ))
                .toList();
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
