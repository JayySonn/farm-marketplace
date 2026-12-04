package com.nongsan.service;

import com.nongsan.entity.*;
import com.nongsan.dto.AdminContactDto;
import com.nongsan.dto.AdminCategoryDto;
import com.nongsan.dto.AdminFlashSaleProductDto;
import com.nongsan.dto.AdminNotificationDto;
import com.nongsan.dto.AdminOrderDto;
import com.nongsan.dto.AdminProductDto;
import com.nongsan.dto.AdminUserListDto;
import com.nongsan.dto.AdminVoucherDto;
import com.nongsan.dto.AdminWithdrawalDto;
import com.nongsan.dto.FlashSaleDto;
import com.nongsan.dto.FlashSaleProductAddDto;
import com.nongsan.dto.NewsDto;
import com.nongsan.repository.*;
import com.nongsan.dto.AdminUserPrivateProfileDto;
import com.nongsan.repository.SellerStatisticsProjection;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.io.File;
import java.io.IOException;
import java.math.BigDecimal;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.LocalDateTime;
import java.util.*;
import java.util.function.Function;
import java.util.stream.Collectors;

@Service
public class AdminService {

    @Autowired
    private ProductRepository nongSanRepository;

    @Autowired
    private CategoryRepository danhMucRepository;

    @Autowired
    private OrderRepository donHangRepository;

    @Autowired
    private OrderItemRepository chiTietDonHangRepository;

    @Autowired
    private AppUserRepository nguoiDungRepository;

    @Autowired
    private WithdrawalRequestRepository yeuCauRutTienRepository;

    @Autowired
    private ContactRepository lienHeRepository;

    @Autowired
    private FlashSaleRepository flashSaleRepository;

    @Autowired
    private FlashSaleItemRepository chiTietFlashSaleRepository;

    @Autowired
    private VoucherRepository maGiamGiaRepository;

    @Autowired
    private NotificationRepository thongBaoRepository;

    @Autowired
    private HotNewsRepository tinHotRepository;

    // --- BADGE COUNTS & STATS ---
    public long getCountRutTien() {
        return yeuCauRutTienRepository.countByTrangThai(0);
    }

    public long getCountDuyetBai() {
        return nongSanRepository.countByTrangThaiDuyet(0);
    }

    public long getCountHoTro() {
        return lienHeRepository.countByTrangThai(0);
    }

    public Map<String, Object> getOverviewStats() {
        Map<String, Object> stats = new HashMap<>();
        long totalUsers = nguoiDungRepository.count();
        long totalProducts = nongSanRepository.count();
        long totalOrders = donHangRepository.count();

        List<Order_> completedOrders = donHangRepository.findByTrangThaiOrderByNgayDatDesc(3);
        BigDecimal totalRevenue = BigDecimal.ZERO;
        for (Order_ dh : completedOrders) {
            if (dh.getTongTien() != null) {
                totalRevenue = totalRevenue.add(dh.getTongTien());
            }
        }

        stats.put("totalUsers", totalUsers);
        stats.put("totalProducts", totalProducts);
        stats.put("totalOrders", totalOrders);
        stats.put("totalRevenue", totalRevenue);
        stats.put("countDuyetBai", getCountDuyetBai());
        stats.put("countRutTien", getCountRutTien());
        stats.put("countHoTro", getCountHoTro());
        return stats;
    }

    // --- DUYỆT SẢN PHẨM ---
    public List<AdminProductDto> getPendingProducts() {
        return nongSanRepository.findWithNongDanAndDanhMucByTrangThaiDuyet(0).stream()
                .map(this::toAdminProductDto)
                .toList();
    }

    @Transactional
    public void approveProduct(Integer id) {
        nongSanRepository.findById(id).ifPresent(ns -> {
            ns.setTrangThaiDuyet(1);
            nongSanRepository.save(ns);
        });
    }

    @Transactional
    public void rejectProduct(Integer id) {
        nongSanRepository.findById(id).ifPresent(ns -> {
            ns.setTrangThaiDuyet(2);
            nongSanRepository.save(ns);
        });
    }

    @Transactional
    public void deleteProduct(Integer id) {
        nongSanRepository.deleteById(id);
    }

    // --- DANH MỤC ---
    public List<AdminCategoryDto> getAllCategories() {
        return danhMucRepository.findAll().stream()
                .map(category -> new AdminCategoryDto(
                        category.getMaDM(),
                        category.getTenDM(),
                        category.getHinhAnh(),
                        category.getHoaHong()
                ))
                .toList();
    }

    @Transactional
    public void saveCategory(String tenDM, BigDecimal hoaHong) {
        if (tenDM == null || tenDM.trim().isEmpty()) return;
        Category dm = new Category();
        dm.setTenDM(tenDM.trim());
        dm.setHoaHong(hoaHong != null ? hoaHong : BigDecimal.valueOf(3.0));
        danhMucRepository.save(dm);
    }

    @Transactional
    public void updateCategory(Integer id, String tenDM, BigDecimal hoaHong) {
        danhMucRepository.findById(id).ifPresent(dm -> {
            if (tenDM != null && !tenDM.trim().isEmpty()) dm.setTenDM(tenDM.trim());
            if (hoaHong != null) dm.setHoaHong(hoaHong);
            danhMucRepository.save(dm);
        });
    }

    @Transactional
    public void deleteCategory(Integer id) {
        danhMucRepository.deleteById(id);
    }

    // --- FLASH SALE ---
    public List<FlashSaleDto> getAllFlashSales() {
        return flashSaleRepository.findAll().stream()
                .map(flashSale -> new FlashSaleDto(
                        flashSale.getMaFS(),
                        flashSale.getTenChuongTrinh(),
                        flashSale.getThoiGianBatDau(),
                        flashSale.getThoiGianKetThuc(),
                        flashSale.getTrangThai()
                ))
                .toList();
    }

    public List<AdminFlashSaleProductDto> getFlashSaleProducts(Integer maFS) {
        return chiTietFlashSaleRepository.findByMaFSWithNongSan(maFS).stream()
                .map(item -> new AdminFlashSaleProductDto(
                        item.getMaNS(),
                        item.getNongSan() != null ? item.getNongSan().getAnhTrangChu() : null,
                        item.getNongSan() != null ? item.getNongSan().getTenNS() : null,
                        item.getGiaFlashSale(),
                        item.getSoLuongKhuyenMai(),
                        item.getDaBan()
                ))
                .toList();
    }

    @Transactional
    public void saveFlashSale(String tenCT, LocalDateTime start, LocalDateTime end, Integer trangThai) {
        FlashSale fs = new FlashSale();
        fs.setTenChuongTrinh(tenCT);
        fs.setThoiGianBatDau(start);
        fs.setThoiGianKetThuc(end);
        fs.setTrangThai(trangThai != null ? trangThai : 1);
        flashSaleRepository.save(fs);
    }

    @Transactional
    public void toggleFlashSaleStatus(Integer maFS, Integer trangThai) {
        flashSaleRepository.findById(maFS).ifPresent(fs -> {
            fs.setTrangThai(trangThai);
            flashSaleRepository.save(fs);
        });
    }

    @Transactional
    public int addProductsToFlashSale(Integer maFS, List<FlashSaleProductAddDto> requests) {
        flashSaleRepository.findById(maFS)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy chiến dịch Flash Sale."));

        if (requests == null || requests.isEmpty()) {
            return 0;
        }

        Set<Integer> existingProductIds = chiTietFlashSaleRepository.findByMaFS(maFS).stream()
                .map(FlashSaleItem::getMaNS)
                .collect(Collectors.toSet());
        List<Integer> requestedProductIds = requests.stream()
                .filter(Objects::nonNull)
                .map(FlashSaleProductAddDto::maNS)
                .filter(Objects::nonNull)
                .filter(id -> id > 0)
                .distinct()
                .toList();
        Map<Integer, Product> productsById = nongSanRepository.findAllById(requestedProductIds).stream()
                .collect(Collectors.toMap(Product::getMaNS, Function.identity()));

        List<FlashSaleItem> itemsToSave = new ArrayList<>();
        for (FlashSaleProductAddDto request : requests) {
            if (request == null
                    || request.maNS() == null
                    || request.giaFS() == null
                    || request.soLuongSale() == null
                    || request.giaFS() <= 0
                    || request.soLuongSale() <= 0
                    || existingProductIds.contains(request.maNS())) {
                continue;
            }

            Product product = productsById.get(request.maNS());
            if (product == null
                    || product.getGiaBan() == null
                    || BigDecimal.valueOf(request.giaFS()).compareTo(product.getGiaBan()) >= 0) {
                continue;
            }

            FlashSaleItem item = new FlashSaleItem();
            item.setMaFS(maFS);
            item.setMaNS(request.maNS());
            item.setGiaFlashSale(request.giaFS());
            item.setSoLuongKhuyenMai(request.soLuongSale());
            item.setDaBan(0);
            itemsToSave.add(item);
            existingProductIds.add(request.maNS());
        }

        if (!itemsToSave.isEmpty()) {
            chiTietFlashSaleRepository.saveAll(itemsToSave);
        }
        return itemsToSave.size();
    }

    @Transactional
    public void removeProductFromFlashSale(Integer maFS, Integer maNS) {
        FlashSaleItemId id = new FlashSaleItemId(maFS, maNS);
        chiTietFlashSaleRepository.deleteById(id);
    }

    // --- VOUCHERS ---
    public List<AdminVoucherDto> getAllVouchers() {
        return maGiamGiaRepository.findAll().stream()
                .map(voucher -> new AdminVoucherDto(
                        voucher.getMaCode(),
                        voucher.getPhanTramGiam(),
                        voucher.getTienGiamTrucTiep(),
                        voucher.getDonToiThieu(),
                        voucher.getSoLuong(),
                        voucher.getNgayHetHan()
                ))
                .toList();
    }

    @Transactional
    public void saveVoucher(String code, Integer phanTram, Integer tienTrucTiep, BigDecimal donToiThieu, Integer soLuong, LocalDateTime ngayHetHan) {
        if (code == null || code.trim().isEmpty()) return;
        Voucher m = new Voucher();
        m.setMaCode(code.trim().toUpperCase());
        m.setPhanTramGiam(phanTram != null ? phanTram : 0);
        m.setTienGiamTrucTiep(tienTrucTiep != null ? tienTrucTiep : 0);
        m.setDonToiThieu(donToiThieu != null ? donToiThieu.intValue() : 0);
        m.setSoLuong(soLuong != null ? soLuong : 50);
        m.setNgayHetHan(ngayHetHan != null ? ngayHetHan : LocalDateTime.now().plusMonths(1));
        m.setTrangThai(1);
        maGiamGiaRepository.save(m);
    }

    @Transactional
    public void deleteVoucher(String code) {
        maGiamGiaRepository.deleteById(code);
    }

    // --- TẤT CẢ SẢN PHẨM ---
    public List<AdminProductDto> getAllProducts() {
        return nongSanRepository.findAllWithNongDanAndDanhMuc().stream()
                .map(this::toAdminProductDto)
                .toList();
    }

    // --- TẤT CẢ ĐƠN HÀNG ---
    public List<AdminOrderDto> getAllOrders() {
        return donHangRepository.findAllWithNguoiMuaOrderByNgayDatDesc().stream()
                .map(this::toAdminOrderDto)
                .toList();
    }

    @Transactional
    public void updateOrderStatus(Integer orderId, Integer status) {
        donHangRepository.findById(orderId).ifPresent(dh -> {
            dh.setTrangThai(status);
            donHangRepository.save(dh);
        });
    }

    // --- QUẢN LÝ NGƯỜI DÙNG ---
    public List<AdminUserListDto> getAllUsers() {
        return nguoiDungRepository.findAll().stream().map(this::toAdminUserListDto).toList();
    }

    public Map<Integer, SellerStatisticsProjection> getSellerStatistics() {
        return nguoiDungRepository.findSellerStatistics().stream()
                .collect(Collectors.toMap(SellerStatisticsProjection::getSellerId, Function.identity()));
    }

    public Optional<AdminUserPrivateProfileDto> getPrivateUserProfile(Integer userId) {
        return nguoiDungRepository.findById(userId).map(user -> {
            boolean seller = Integer.valueOf(2).equals(user.getVaiTro());
            String imageUrl = seller ? user.getAnhMat() : null;
            if ("/logo.png".equals(imageUrl)) {
                imageUrl = null;
            }
            return new AdminUserPrivateProfileDto(
                    user.getMaND(),
                    user.getHoTen(),
                    user.getSoDienThoai(),
                    user.getEmail(),
                    user.getDiaChi(),
                    user.getVaiTro(),
                    seller ? user.getTenVuon() : null,
                    seller ? user.getCccd() : null,
                    imageUrl
            );
        });
    }

    public List<AdminUserListDto> getPendingSellerAccounts() {
        return nguoiDungRepository.findByVaiTroAndSellerApprovalStatusAndDeletedFalseOrderByNgayTaoAsc(
                        2, SellerApprovalStatus.PENDING)
                .stream().map(this::toAdminUserListDto).toList();
    }

    public long getCountPendingSellerApprovals() {
        return nguoiDungRepository.countByVaiTroAndSellerApprovalStatusAndDeletedFalse(
                2, SellerApprovalStatus.PENDING);
    }

    @Transactional
    public void approveSellerAccount(Integer userId) {
        updateSellerApprovalStatus(userId, SellerApprovalStatus.APPROVED);
    }

    @Transactional
    public void rejectSellerAccount(Integer userId) {
        updateSellerApprovalStatus(userId, SellerApprovalStatus.REJECTED);
    }

    private void updateSellerApprovalStatus(Integer userId, SellerApprovalStatus status) {
        AppUser seller = nguoiDungRepository.findById(userId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy tài khoản Chủ Vườn."));
        if (!Integer.valueOf(2).equals(seller.getVaiTro())) {
            throw new IllegalArgumentException("Chỉ có thể duyệt tài khoản Chủ Vườn.");
        }
        if (seller.isDeleted()) {
            throw new IllegalArgumentException("Tài khoản đã bị xóa.");
        }
        if (seller.getSellerApprovalStatus() != SellerApprovalStatus.PENDING) {
            throw new IllegalArgumentException("Tài khoản này không còn ở trạng thái chờ duyệt.");
        }

        seller.setSellerApprovalStatus(status);
        nguoiDungRepository.save(seller);

        if (status == SellerApprovalStatus.APPROVED) {
            Notification notification = new Notification();
            notification.setMaND(seller.getMaND());
            notification.setTieuDe("Tài khoản Chủ Vườn đã được duyệt");
            notification.setNoiDung("Tài khoản của bạn đã được Admin duyệt. Bạn có thể bắt đầu đăng bán nông sản.");
            notification.setLoaiTB("success");
            notification.setLienKet("/seller/trang-thai");
            notification.setTrangThaiDoc(0);
            thongBaoRepository.save(notification);
        }
    }

    @Transactional
    public void toggleUserStatus(Integer userId) {
        nguoiDungRepository.findById(userId).ifPresent(user -> {
            if (user.isDeleted()) {
                throw new IllegalStateException("Tài khoản đã bị xóa và không thể kích hoạt lại.");
            }
            user.setTrangThai(user.getTrangThai() == 1 ? 0 : 1);
            nguoiDungRepository.save(user);
        });
    }

    @Transactional
    public void softDeleteUser(Integer userId) {
        AppUser user = nguoiDungRepository.findById(userId)
                .orElseThrow(() -> new IllegalArgumentException("Không tìm thấy tài khoản."));
        if (Integer.valueOf(1).equals(user.getVaiTro())) {
            throw new IllegalArgumentException("Không thể xóa tài khoản Admin.");
        }
        if (user.isDeleted()) {
            throw new IllegalArgumentException("Tài khoản đã được xóa trước đó.");
        }
        user.setDeleted(true);
        user.setTrangThai(0);
        nguoiDungRepository.save(user);
    }

    @Transactional
    public void changeUserRole(Integer userId, Integer role) {
        nguoiDungRepository.findById(userId).ifPresent(user -> {
            if (user.isDeleted()) {
                throw new IllegalStateException("Không thể đổi vai trò tài khoản đã bị xóa.");
            }
            if (Integer.valueOf(2).equals(role) && !Integer.valueOf(2).equals(user.getVaiTro())) {
                user.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
            } else if (!Integer.valueOf(2).equals(role)) {
                user.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
            }
            user.setVaiTro(role);
            nguoiDungRepository.save(user);
        });
    }

    // --- ĐỐI SOÁT TÀI CHÍNH ---
    public Map<String, Object> getFinancialReport() {
        List<Order_> completedOrders = donHangRepository.findCompletedWithNguoiMuaOrderByNgayDatDesc();
        BigDecimal totalGross = BigDecimal.ZERO;
        BigDecimal totalCommission = BigDecimal.ZERO;
        BigDecimal totalSellerPayout = BigDecimal.ZERO;

        for (Order_ dh : completedOrders) {
            BigDecimal orderTotal = dh.getTongTien() != null ? dh.getTongTien() : BigDecimal.ZERO;
            totalGross = totalGross.add(orderTotal);

            // Calculate commission from order items
            List<OrderItem> items =
                    chiTietDonHangRepository.findByMaDHWithNongSanAndDanhMuc(dh.getMaDH());
            for (OrderItem item : items) {
                Product ns = item.getNongSan();
                double rate = 3.0;
                if (ns != null && ns.getDanhMuc() != null && ns.getDanhMuc().getHoaHong() != null) {
                    rate = ns.getDanhMuc().getHoaHong().doubleValue();
                }
                BigDecimal itemTotal = item.getDonGia().multiply(BigDecimal.valueOf(item.getSoLuong()))
                        .add(BigDecimal.valueOf(item.getTienSanBu() != null ? item.getTienSanBu() : 0));
                BigDecimal fee = itemTotal.multiply(BigDecimal.valueOf(rate / 100.0));
                totalCommission = totalCommission.add(fee);
                totalSellerPayout = totalSellerPayout.add(itemTotal.subtract(fee));
            }
        }

        Map<String, Object> report = new HashMap<>();
        report.put("completedOrders", completedOrders.stream().map(this::toAdminOrderDto).toList());
        report.put("totalGross", totalGross);
        report.put("totalCommission", totalCommission);
        report.put("totalSellerPayout", totalSellerPayout);
        return report;
    }

    // --- YÊU CẦU RÚT TIỀN ---
    public List<AdminWithdrawalDto> getAllWithdrawals() {
        return yeuCauRutTienRepository.findAllWithNguoiDungOrderByNgayYeuCauDesc().stream()
                .map(request -> new AdminWithdrawalDto(
                        request.getMaYC(),
                        request.getMaND(),
                        request.getSoTien(),
                        request.getTrangThai(),
                        request.getNgayYeuCau(),
                        request.getGhiChu(),
                        request.getNguoiDung() != null ? request.getNguoiDung().getHoTen() : null,
                        request.getNguoiDung() != null ? request.getNguoiDung().getTenVuon() : null,
                        request.getNguoiDung() != null ? request.getNguoiDung().getNganHang() : null,
                        request.getNguoiDung() != null ? request.getNguoiDung().getSoTaiKhoan() : null
                ))
                .toList();
    }

    @Transactional
    public void approveWithdrawal(Integer id) {
        yeuCauRutTienRepository.findById(id).ifPresent(yc -> {
            yc.setTrangThai(1); // Thành công
            yc.setNgayXuLy(LocalDateTime.now());
            yeuCauRutTienRepository.save(yc);
        });
    }

    @Transactional
    public void rejectWithdrawal(Integer id, String reason) {
        yeuCauRutTienRepository.findById(id).ifPresent(yc -> {
            yc.setTrangThai(2); // Từ chối
            yc.setGhiChu(reason != null ? reason : "Yêu cầu bị từ chối");
            yc.setNgayXuLy(LocalDateTime.now());
            yeuCauRutTienRepository.save(yc);

            // Hoàn lại tiền vào ví cho chủ vườn
            nguoiDungRepository.findById(yc.getMaND()).ifPresent(user -> {
                BigDecimal bal = user.getSoDuVi() != null ? user.getSoDuVi() : BigDecimal.ZERO;
                user.setSoDuVi(bal.add(BigDecimal.valueOf(yc.getSoTien())));
                nguoiDungRepository.save(user);
            });
        });
    }

    // --- CẤU HÌNH HOA HỒNG (FILE + DANH MỤC) ---
    public String readCommissionFile() {
        try {
            Path path = Paths.get("cau_hinh_hoa_hong.txt");
            if (Files.exists(path)) {
                return Files.readString(path).trim();
            }
        } catch (Exception ignored) {}
        return "3";
    }

    public void writeCommissionFile(String value) {
        try {
            Path path = Paths.get("cau_hinh_hoa_hong.txt");
            Files.writeString(path, value.trim(), StandardCharsets.UTF_8);
        } catch (IOException ignored) {}
    }

    @Transactional
    public void updateCategoryCommissions(Map<Integer, BigDecimal> rates) {
        for (Map.Entry<Integer, BigDecimal> entry : rates.entrySet()) {
            danhMucRepository.findById(entry.getKey()).ifPresent(dm -> {
                dm.setHoaHong(entry.getValue());
                danhMucRepository.save(dm);
            });
        }
    }

    // --- HỖ TRỢ / LIÊN HỆ ---
    public List<AdminContactDto> getAllContacts() {
        return lienHeRepository.findAllByOrderByNgayGuiDesc().stream()
                .map(contact -> new AdminContactDto(
                        contact.getMaLH(),
                        contact.getHoTen(),
                        contact.getEmail(),
                        contact.getChuDe(),
                        contact.getNoiDung(),
                        contact.getNgayGui(),
                        contact.getTrangThai()
                ))
                .toList();
    }

    @Transactional
    public void markContactHandled(Integer id) {
        lienHeRepository.findById(id).ifPresent(lh -> {
            lh.setTrangThai(1);
            lienHeRepository.save(lh);
        });
    }

    // --- THÔNG BÁO ---
    public List<AdminNotificationDto> getAllNotifications() {
        return thongBaoRepository.findAllByOrderByNgayTaoDesc().stream()
                .map(notification -> new AdminNotificationDto(
                        notification.getMaTB(),
                        notification.getTieuDe(),
                        notification.getNoiDung(),
                        notification.getLoaiTB(),
                        notification.getNgayTao()
                ))
                .toList();
    }

    @Transactional
    public void broadcastNotification(String tieuDe, String noiDung, String loaiTB, String lienKet) {
        List<AppUser> users = nguoiDungRepository.findAll();
        for (AppUser u : users) {
            Notification tb = new Notification();
            tb.setMaND(u.getMaND());
            tb.setTieuDe(tieuDe);
            tb.setNoiDung(noiDung);
            tb.setLoaiTB(loaiTB != null ? loaiTB : "info");
            tb.setLienKet(lienKet);
            tb.setTrangThaiDoc(0);
            thongBaoRepository.save(tb);
        }
    }

    // --- TIN HOT ---
    public NewsDto getHotNews() {
        HotNews hotNews = findOrCreateHotNews();
        return new NewsDto(hotNews.getMaTin(), hotNews.getNoiDung(), hotNews.getTrangThai());
    }

    private HotNews findOrCreateHotNews() {
        return tinHotRepository.findById(1).orElseGet(() -> {
            HotNews t = new HotNews();
            t.setMaTin(1);
            t.setNoiDung("🔥 Chào mừng bạn đến với Nông Sản Việt - Nông sản sạch từ nhà vườn!");
            t.setTrangThai(1);
            return tinHotRepository.save(t);
        });
    }

    @Transactional
    public void updateHotNews(String noiDung, Integer trangThai) {
        HotNews t = findOrCreateHotNews();
        t.setNoiDung(noiDung);
        t.setTrangThai(trangThai != null ? trangThai : 1);
        tinHotRepository.save(t);
    }

    private AdminProductDto toAdminProductDto(Product product) {
        AppUser seller = product.getNongDan();
        return new AdminProductDto(
                product.getMaNS(),
                product.getTenNS(),
                product.getAnhTrangChu(),
                product.getTieuChuan(),
                product.getDanhMuc() != null ? product.getDanhMuc().getTenDM() : null,
                seller != null ? seller.getHoTen() : null,
                seller != null ? seller.getTenVuon() : null,
                product.getGiaBan(),
                product.getSoLuongTon(),
                product.getDonViTinh(),
                product.getTrangThaiDuyet()
        );
    }

    private AdminOrderDto toAdminOrderDto(Order_ order) {
        return new AdminOrderDto(
                order.getMaDH(),
                order.getMaNguoiMua(),
                order.getNguoiMua() != null ? order.getNguoiMua().getHoTen() : null,
                order.getDiaChiGiaoHang(),
                order.getNgayDat(),
                order.getTongTien(),
                order.getPhuongThucThanhToan(),
                order.getTrangThaiThanhToan(),
                order.getTrangThai()
        );
    }

    private AdminUserListDto toAdminUserListDto(AppUser user) {
        return new AdminUserListDto(
                user.getMaND(),
                user.getHoTen(),
                user.getVaiTro(),
                user.getSellerApprovalStatus(),
                user.getSoDuVi(),
                user.isDeleted(),
                user.getTrangThai()
        );
    }
}
