package com.nongsan.service;

import com.nongsan.dto.CartItemDto;
import com.nongsan.dto.CheckoutDto;
import com.nongsan.dto.VoucherResponseDto;
import com.nongsan.entity.*;
import com.nongsan.repository.*;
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

        LocalDateTime now = LocalDateTime.now();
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
            items.add(new CartItemDto(ns, qty, price, isFs, total));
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

    // --- CHECKOUT GIỎ HÀNG ---
    @Transactional
    public String checkoutCart(HttpSession session, CheckoutDto dto, String ipAddr) {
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
            return paymentService.createVnpayPaymentUrl(savedOrder.getMaDH(), finalTotal, ipAddr);
        }

        return "/lich-su-mua-hang?success=" + savedOrder.getMaDH();
    }

    // --- CHECKOUT SẢN PHẨM ĐƠN LẺ (/dat-hang) ---
    @Transactional
    public String checkoutSingleProduct(HttpSession session, CheckoutDto dto, String ipAddr) {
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
        LocalDateTime now = LocalDateTime.now();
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
            return paymentService.createVnpayPaymentUrl(savedOrder.getMaDH(), finalTotal, ipAddr);
        }

        return "/lich-su-mua-hang?success=" + savedOrder.getMaDH();
    }

    // --- LỊCH SỬ MUA HÀNG ---
    public List<DonHang> getCustomerOrders(Integer customerId, String tab) {
        if ("cho_xac_nhan".equals(tab)) {
            return donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 0);
        } else if ("chuan_bi".equals(tab)) {
            return donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 1);
        } else if ("dang_giao".equals(tab)) {
            return donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 2);
        } else if ("da_giao".equals(tab)) {
            return donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 3);
        } else if ("da_huy".equals(tab)) {
            return donHangRepository.findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(customerId, 4);
        }
        return donHangRepository.findByMaNguoiMuaOrderByNgayDatDesc(customerId);
    }

    // --- XÁC NHẬN ĐÃ NHẬN HÀNG (Cộng tiền vào ví chủ vườn) ---
    @Transactional
    public void confirmReceived(Integer customerId, Integer orderId) {
        Optional<DonHang> orderOpt = donHangRepository.findById(orderId);
        if (orderOpt.isEmpty()) return;

        DonHang dh = orderOpt.get();
        if (!dh.getMaNguoiMua().equals(customerId) || dh.getTrangThai() == 3) {
            return;
        }

        dh.setTrangThai(3); // Đã giao / Đã nhận
        donHangRepository.save(dh);

        List<ChiTietDonHang> items = chiTietDonHangRepository.findByMaDH(orderId);
        for (ChiTietDonHang item : items) {
            Optional<NongSan> nsOpt = nongSanRepository.findById(item.getMaNS());
            if (nsOpt.isEmpty()) continue;

            NongSan ns = nsOpt.get();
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
        }
    }

    // --- ĐÁNH GIÁ ---
    @Transactional
    public void submitReview(Integer customerId, Integer orderId, Integer productId, Integer stars, String content) {
        DanhGia dg = new DanhGia();
        dg.setMaDH(orderId);
        dg.setMaNS(productId);
        dg.setMaNguoiMua(customerId);
        dg.setSoSao(stars != null ? stars : 5);
        dg.setNoiDung(content != null ? content.trim() : "");
        dg.setNgayDG(LocalDateTime.now());
        danhGiaRepository.save(dg);
    }
}
