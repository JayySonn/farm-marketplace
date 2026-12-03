package com.nongsan.service;

import com.nongsan.dto.CartItemDto;
import com.nongsan.dto.CheckoutDto;
import com.nongsan.dto.CheckoutResultDto;
import com.nongsan.dto.CheckoutUserDto;
import com.nongsan.dto.OrderLineDto;
import com.nongsan.dto.OrderSummaryDto;
import com.nongsan.dto.ProductSummaryDto;
import com.nongsan.dto.VoucherResponseDto;
import com.nongsan.entity.*;
import com.nongsan.repository.*;
import com.nongsan.util.FlashSaleTime;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;
import java.time.LocalDateTime;
import java.util.*;

@Service
public class OrderService {

    @Autowired
    private NongSanRepository nongSanRepository;

    @Autowired
    private DonHangRepository donHangRepository;

    @Autowired
    private ChiTietDonHangRepository chiTietDonHangRepository;

    @Autowired
    private FlashSaleRepository flashSaleRepository;

    @Autowired
    private ChiTietFlashSaleRepository chiTietFlashSaleRepository;

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private DanhGiaRepository danhGiaRepository;

    @Autowired
    private PaymentService paymentService;

    @Autowired
    private VoucherService voucherService;

    private void validateQuantity(Float quantity) {
        if (quantity == null || Float.isNaN(quantity) || Float.isInfinite(quantity)
                || quantity <= 0f || quantity > 100000f) {
            throw new IllegalArgumentException("Số lượng không hợp lệ.");
        }
    }

    private BigDecimal calculateServerDiscount(String code, BigDecimal subTotal) {
        if (code == null || code.trim().isEmpty()) {
            return BigDecimal.ZERO;
        }
        VoucherResponseDto response = voucherService.applyVoucher(code, subTotal.doubleValue());
        if (!response.isSuccess()) {
            throw new IllegalArgumentException(response.getThong_bao());
        }
        return BigDecimal.valueOf(response.getGiam_gia());
    }

    // --- GIỎ HÀNG ---
    @SuppressWarnings("unchecked")
    private Map<Integer, Float> getSessionCart(HttpSession session) {
        Map<Integer, Float> cart = (Map<Integer, Float>) session.getAttribute("cart");
        if (cart == null) {
            cart = new LinkedHashMap<>();
            session.setAttribute("cart", cart);
        }
        return cart;
    }

    public void addToCart(HttpSession session, Integer productId, Float qty) {
        if (productId == null) return;
        validateQuantity(qty);
        Map<Integer, Float> cart = getSessionCart(session);
        float currentQty = cart.getOrDefault(productId, 0f);
        validateQuantity(currentQty + qty);
        cart.put(productId, currentQty + qty);
        session.setAttribute("cart", cart);
    }

    public void removeFromCart(HttpSession session, Integer productId) {
        if (productId == null) return;
        Map<Integer, Float> cart = getSessionCart(session);
        cart.remove(productId);
        session.setAttribute("cart", cart);
    }

    public void updateCart(HttpSession session, Map<Integer, Float> quantities) {
        if (quantities == null) return;
        Map<Integer, Float> cart = getSessionCart(session);
        for (Map.Entry<Integer, Float> entry : quantities.entrySet()) {
            validateQuantity(entry.getValue());
            cart.put(entry.getKey(), entry.getValue());
        }
        session.setAttribute("cart", cart);
    }

    public void clearCart(HttpSession session) {
        session.removeAttribute("cart");
    }

    public List<CartItemDto> getCartItems(HttpSession session) {
        Map<Integer, Float> cart = getSessionCart(session);
        List<CartItemDto> items = new ArrayList<>();
        if (cart.isEmpty()) return items;

        LocalDateTime now = FlashSaleTime.now();
        List<FlashSale> activeFlashSales = flashSaleRepository.findActiveFlashSales(now);
        Integer activeFsId = activeFlashSales.isEmpty() ? null : activeFlashSales.get(0).getMaFS();

        for (Map.Entry<Integer, Float> entry : cart.entrySet()) {
            Integer pId = entry.getKey();
            Float qty = entry.getValue();

            Optional<NongSan> nsOpt = nongSanRepository.findById(pId);
            if (nsOpt.isEmpty()) continue;

            NongSan ns = nsOpt.get();
            validateQuantity(qty);
            BigDecimal price = ns.getGiaBan();
            boolean isFs = false;

            if (activeFsId != null) {
                Optional<ChiTietFlashSale> ctfsOpt = chiTietFlashSaleRepository.findByMaFSAndMaNS(activeFsId, pId);
                if (ctfsOpt.isPresent() && ctfsOpt.get().getGiaFlashSale() != null) {
                    price = BigDecimal.valueOf(ctfsOpt.get().getGiaFlashSale());
                    isFs = true;
                }
            }

            BigDecimal total = price.multiply(BigDecimal.valueOf(qty));
            items.add(new CartItemDto(toProductSummaryDto(ns), qty, price, isFs, total));
        }

        return items;
    }

    public BigDecimal calculateCartTotal(List<CartItemDto> items) {
        BigDecimal total = BigDecimal.ZERO;
        for (CartItemDto item : items) {
            total = total.add(item.getThanhTien());
        }
        return total;
    }

    public CheckoutUserDto getCheckoutUser(Integer userId) {
        return nguoiDungRepository.findById(userId)
                .map(user -> new CheckoutUserDto(user.getHoTen(), user.getSoDienThoai(), user.getDiaChi()))
                .orElse(null);
    }

    public Optional<ProductSummaryDto> getProductForCheckout(Integer productId) {
        return nongSanRepository.findById(productId).map(this::toProductSummaryDto);
    }

    // --- CHECKOUT GIỎ HÀNG ---
    @Transactional
    public CheckoutResultDto checkoutCart(HttpSession session, CheckoutDto dto, String ipAddr) {
        List<CartItemDto> cartItems = getCartItems(session);
        if (cartItems.isEmpty()) {
            throw new IllegalArgumentException("Giỏ hàng của bạn đang trống!");
        }

        Integer customerId = (Integer) session.getAttribute("user_id");
        if (customerId == null) {
            throw new IllegalArgumentException("Vui lòng đăng nhập để thanh toán!");
        }

        BigDecimal subTotal = calculateCartTotal(cartItems);
        BigDecimal discount = calculateServerDiscount(dto.getCodeGiamGia(), subTotal);
        BigDecimal shipping = BigDecimal.ZERO;
        BigDecimal finalTotal = subTotal.subtract(discount).add(shipping);
        if (finalTotal.compareTo(BigDecimal.ZERO) < 0) finalTotal = BigDecimal.ZERO;

        DonHang order = new DonHang();
        order.setMaNguoiMua(customerId);
        order.setNgayDat(LocalDateTime.now());
        order.setTongTien(finalTotal);
        order.setTrangThai(0); // 0: Chờ xác nhận
        order.setPhuongThucThanhToan(dto.getPttt() != null ? dto.getPttt() : "COD");
        order.setDiaChiGiaoHang("Người nhận: " + dto.getTenNguoiNhan() + " | SĐT: " + dto.getSdtNguoiNhan() + " | ĐC: " + dto.getDiaChi());
        order.setCodeGiamGia(dto.getCodeGiamGia());
        order.setSoTienDuocGiam(discount.intValue());
        order.setPhiVanChuyen(shipping);
        order.setTrangThaiThanhToan(0);

        DonHang savedOrder = donHangRepository.save(order);

        // Lưu chi tiết đơn hàng và trừ tồn kho
        for (CartItemDto item : cartItems) {
            NongSan ns = nongSanRepository.findByIdForUpdate(item.getNongSan().getMaNS())
                    .orElseThrow(() -> new IllegalArgumentException("Sản phẩm không còn tồn tại."));
            validateQuantity(item.getSoLuong());
            if (ns.getSoLuongTon() < item.getSoLuong()) {
                throw new IllegalArgumentException("Sản phẩm '" + ns.getTenNS() + "' không đủ số lượng tồn kho!");
            }
            ns.setSoLuongTon(ns.getSoLuongTon() - item.getSoLuong());
            nongSanRepository.save(ns);

            ChiTietDonHang ctdh = new ChiTietDonHang();
            ctdh.setMaDH(savedOrder.getMaDH());
            ctdh.setMaNS(ns.getMaNS());
            ctdh.setSoLuong(item.getSoLuong());
            ctdh.setDonGia(item.getGiaHienTai());

            int tienSanBu = 0;
            if (item.isFlashSale() && ns.getGiaBan() != null) {
                tienSanBu = ns.getGiaBan().subtract(item.getGiaHienTai()).multiply(BigDecimal.valueOf(item.getSoLuong())).intValue();
            }
            ctdh.setTienSanBu(tienSanBu);

            chiTietDonHangRepository.save(ctdh);
        }

        // Xóa giỏ hàng
        clearCart(session);

        // Xử lý VNPay nếu chọn VNPay
        if ("VNPAY".equalsIgnoreCase(dto.getPttt())) {
            String paymentUrl = paymentService.createVnpayPaymentUrl(
                    savedOrder.getMaDH(), customerId, ipAddr).url();
            return new CheckoutResultDto(savedOrder.getMaDH(), paymentUrl);
        }

        return new CheckoutResultDto(savedOrder.getMaDH(), null);
    }

    // --- CHECKOUT SẢN PHẨM ĐƠN LẺ (/dat-hang) ---
    @Transactional
    public CheckoutResultDto checkoutSingleProduct(HttpSession session, CheckoutDto dto, String ipAddr) {
        if (dto.getMaNS() == null) {
            throw new IllegalArgumentException("Thiếu mã sản phẩm!");
        }

        Optional<NongSan> nsOpt = nongSanRepository.findById(dto.getMaNS());
        if (nsOpt.isEmpty()) {
            throw new IllegalArgumentException("Sản phẩm không tồn tại!");
        }

        NongSan ns = nongSanRepository.findByIdForUpdate(dto.getMaNS())
                .orElseThrow(() -> new IllegalArgumentException("Sản phẩm không tồn tại"));
        Float qty = dto.getSoLuong();
        validateQuantity(qty);

        if (ns.getSoLuongTon() < qty) {
            throw new IllegalArgumentException("Sản phẩm không đủ tồn kho!");
        }

        Integer customerId = (Integer) session.getAttribute("user_id");
        if (customerId == null) {
            throw new IllegalArgumentException("Vui lòng đăng nhập!");
        }

        // Kiểm tra Flash Sale
        LocalDateTime now = FlashSaleTime.now();
        List<FlashSale> activeFlashSales = flashSaleRepository.findActiveFlashSales(now);
        BigDecimal price = ns.getGiaBan();
        boolean isFs = false;
        if (!activeFlashSales.isEmpty()) {
            Optional<ChiTietFlashSale> ctfsOpt = chiTietFlashSaleRepository.findByMaFSAndMaNS(activeFlashSales.get(0).getMaFS(), ns.getMaNS());
            if (ctfsOpt.isPresent() && ctfsOpt.get().getGiaFlashSale() != null) {
                price = BigDecimal.valueOf(ctfsOpt.get().getGiaFlashSale());
                isFs = true;
            }
        }

        BigDecimal subTotal = price.multiply(BigDecimal.valueOf(qty));
        BigDecimal discount = calculateServerDiscount(dto.getCodeGiamGia(), subTotal);
        BigDecimal shipping = BigDecimal.ZERO;
        BigDecimal finalTotal = subTotal.subtract(discount).add(shipping);
        if (finalTotal.compareTo(BigDecimal.ZERO) < 0) finalTotal = BigDecimal.ZERO;

        DonHang order = new DonHang();
        order.setMaNguoiMua(customerId);
        order.setNgayDat(LocalDateTime.now());
        order.setTongTien(finalTotal);
        order.setTrangThai(0);
        order.setPhuongThucThanhToan(dto.getPttt() != null ? dto.getPttt() : "COD");
        order.setDiaChiGiaoHang("Người nhận: " + dto.getTenNguoiNhan() + " | SĐT: " + dto.getSdtNguoiNhan() + " | ĐC: " + dto.getDiaChi());
        order.setCodeGiamGia(dto.getCodeGiamGia());
        order.setSoTienDuocGiam(discount.intValue());
        order.setPhiVanChuyen(shipping);
        order.setTrangThaiThanhToan(0);

        DonHang savedOrder = donHangRepository.save(order);

        // Trừ tồn kho & lưu chi tiết
        ns.setSoLuongTon(ns.getSoLuongTon() - qty);
        nongSanRepository.save(ns);

        ChiTietDonHang ctdh = new ChiTietDonHang();
        ctdh.setMaDH(savedOrder.getMaDH());
        ctdh.setMaNS(ns.getMaNS());
        ctdh.setSoLuong(qty);
        ctdh.setDonGia(price);
        int tienSanBu = 0;
        if (isFs && ns.getGiaBan() != null) {
            tienSanBu = ns.getGiaBan().subtract(price).multiply(BigDecimal.valueOf(qty)).intValue();
        }
        ctdh.setTienSanBu(tienSanBu);
        chiTietDonHangRepository.save(ctdh);

        if ("VNPAY".equalsIgnoreCase(dto.getPttt())) {
            String paymentUrl = paymentService.createVnpayPaymentUrl(
                    savedOrder.getMaDH(), customerId, ipAddr).url();
            return new CheckoutResultDto(savedOrder.getMaDH(), paymentUrl);
        }

        return new CheckoutResultDto(savedOrder.getMaDH(), null);
    }

    // --- LỊCH SỬ MUA HÀNG ---
    @Transactional(readOnly = true)
    public List<OrderSummaryDto> getCustomerOrders(Integer customerId, String tab) {
        List<DonHang> orders;
        if ("cho_xac_nhan".equals(tab)) {
            orders = donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 0);
        } else if ("chuan_bi".equals(tab)) {
            orders = donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 1);
        } else if ("dang_giao".equals(tab)) {
            orders = donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 2);
        } else if ("da_giao".equals(tab)) {
            orders = donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 3);
        } else if ("da_huy".equals(tab)) {
            orders = donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 4);
        } else {
            orders = donHangRepository.findByMaNguoiMuaOrderByNgayDatDesc(customerId);
        }
        return orders.stream().map(this::toOrderSummaryDto).toList();
    }

    private ProductSummaryDto toProductSummaryDto(NongSan product) {
        return new ProductSummaryDto(
                product.getMaNS(),
                product.getTenNS(),
                product.getAnhTrangChu(),
                product.getGiaBan(),
                product.getSoLuongTon(),
                product.getDonViTinh(),
                product.getTieuChuan()
        );
    }

    private OrderSummaryDto toOrderSummaryDto(DonHang order) {
        List<OrderLineDto> lines = order.getDanhSachChiTiet() == null
                ? List.of()
                : order.getDanhSachChiTiet().stream()
                .map(line -> new OrderLineDto(
                        line.getMaNS(),
                        line.getSoLuong(),
                        line.getDonGia(),
                        line.getNongSan() == null ? null : toProductSummaryDto(line.getNongSan())
                ))
                .toList();
        return new OrderSummaryDto(
                order.getMaDH(),
                order.getNgayDat(),
                order.getTrangThai(),
                lines,
                order.getDiaChiGiaoHang(),
                order.getPhuongThucThanhToan(),
                order.getTongTien()
        );
    }

    // --- XÁC NHẬN ĐÃ NHẬN HÀNG (Cộng tiền vào ví chủ vườn) ---
    @Transactional
    public void confirmReceived(Integer customerId, Integer orderId) {
        DonHang dh = donHangRepository.findById(orderId)
                .orElseThrow(() -> new IllegalArgumentException("Đơn hàng không tồn tại."));
        if (!dh.getMaNguoiMua().equals(customerId)) {
            throw new IllegalArgumentException("Bạn không có quyền xác nhận đơn hàng này.");
        }
        if (!Integer.valueOf(2).equals(dh.getTrangThai())) {
            throw new IllegalStateException("Chỉ có thể xác nhận đơn hàng đang được giao.");
        }
        if ("VNPAY".equalsIgnoreCase(dh.getPhuongThucThanhToan())
                && !Integer.valueOf(1).equals(dh.getTrangThaiThanhToan())) {
            throw new IllegalStateException("Đơn hàng VNPay chưa được thanh toán.");
        }

        List<ChiTietDonHang> items = chiTietDonHangRepository.findByMaDHWithNongSanAndDanhMuc(orderId);
        if (items.isEmpty()) {
            throw new IllegalStateException("Đơn hàng không có sản phẩm để xác nhận.");
        }

        dh.setTrangThai(3); // Đã giao / Đã nhận
        if ("COD".equalsIgnoreCase(dh.getPhuongThucThanhToan())) {
            dh.setTrangThaiThanhToan(1);
        }
        donHangRepository.save(dh);

        for (ChiTietDonHang item : items) {
            if (item.isWalletCredited()) {
                continue;
            }
            NongSan ns = item.getNongSan();
            if (ns == null) continue;
            NguoiDung seller = ns.getNongDan();
            if (seller == null) continue;

            double hoaHongRate = 3.0;
            if (ns.getDanhMuc() != null && ns.getDanhMuc().getHoaHong() != null) {
                hoaHongRate = ns.getDanhMuc().getHoaHong().doubleValue();
            }

            BigDecimal itemTotal = item.getDonGia().multiply(BigDecimal.valueOf(item.getSoLuong()))
                    .add(BigDecimal.valueOf(item.getTienSanBu() != null ? item.getTienSanBu() : 0));
            BigDecimal commission = itemTotal.multiply(BigDecimal.valueOf(hoaHongRate / 100.0));
            BigDecimal sellerReceived = itemTotal.subtract(commission);

            BigDecimal currentWallet = seller.getSoDuVi() != null ? seller.getSoDuVi() : BigDecimal.ZERO;
            seller.setSoDuVi(currentWallet.add(sellerReceived));
            nguoiDungRepository.save(seller);
            item.setWalletCredited(true);
            chiTietDonHangRepository.save(item);
        }
    }

    // --- ĐÁNH GIÁ ---
    @Transactional
    public void submitReview(Integer customerId, Integer orderId, Integer productId, Integer stars, String content) {
        DonHang order = donHangRepository.findById(orderId)
                .orElseThrow(() -> new IllegalArgumentException("Đơn hàng không tồn tại."));
        if (!order.getMaNguoiMua().equals(customerId)) {
            throw new IllegalArgumentException("Bạn không có quyền đánh giá đơn hàng này.");
        }
        if (!Integer.valueOf(3).equals(order.getTrangThai())) {
            throw new IllegalStateException("Chỉ có thể đánh giá đơn hàng đã hoàn tất.");
        }
        if (!chiTietDonHangRepository.existsById(new ChiTietDonHangId(orderId, productId))) {
            throw new IllegalArgumentException("Sản phẩm không thuộc đơn hàng này.");
        }
        if (stars == null || stars < 1 || stars > 5) {
            throw new IllegalArgumentException("Số sao đánh giá phải từ 1 đến 5.");
        }

        DanhGia dg = danhGiaRepository
                .findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(customerId, productId, orderId)
                .orElseGet(DanhGia::new);
        dg.setMaDH(orderId);
        dg.setMaNS(productId);
        dg.setMaNguoiMua(customerId);
        dg.setSoSao(stars);
        dg.setNoiDung(content != null ? content.trim() : "");
        dg.setNgayDG(LocalDateTime.now());
        danhGiaRepository.save(dg);
    }
}
