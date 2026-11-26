package com.nongsan.controller.web;

import com.nongsan.dto.CartItemDto;
import com.nongsan.dto.CheckoutDto;
import com.nongsan.entity.DonHang;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.NongSan;
import com.nongsan.entity.SoDiaChi;
import com.nongsan.repository.ChiTietDonHangRepository;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.repository.NongSanRepository;
import com.nongsan.repository.SoDiaChiRepository;
import com.nongsan.service.OrderService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import java.math.BigDecimal;
import java.util.List;

@Controller
public class OrderController {

    @Autowired
    private OrderService orderService;

    @Autowired
    private NongSanRepository nongSanRepository;

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private SoDiaChiRepository soDiaChiRepository;

    @Autowired
    private ChiTietDonHangRepository chiTietDonHangRepository;

    // --- TRANG ĐẶT HÀNG ---
    @GetMapping({"/dat-hang", "/dat_hang.php"})
    public String viewDatHang(
            @RequestParam(value = "id", required = false) Integer productId,
            @RequestParam(value = "qty", defaultValue = "1") Float qty,
            HttpSession session,
            Model model
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        Integer userRole = (Integer) session.getAttribute("user_role");
        if (userId == null || userRole == null || userRole != 3) {
            return "redirect:/login";
        }

        NguoiDung user = nguoiDungRepository.findById(userId).orElse(null);
        List<SoDiaChi> savedAddresses = soDiaChiRepository.findByMaND(userId);

        model.addAttribute("user", user);
        model.addAttribute("savedAddresses", savedAddresses);

        if (productId != null) {
            // Mua ngay sản phẩm đơn lẻ
            NongSan ns = nongSanRepository.findById(productId).orElse(null);
            if (ns == null || ns.getSoLuongTon() <= 0) {
                return "redirect:/";
            }
            model.addAttribute("product", ns);
            model.addAttribute("quantity", qty > 0 ? qty : 1f);
            model.addAttribute("isSingleBuy", true);
            model.addAttribute("subTotal", ns.getGiaBan().multiply(BigDecimal.valueOf(qty > 0 ? qty : 1f)));
        } else {
            // Thanh toán từ giỏ hàng
            List<CartItemDto> cartItems = orderService.getCartItems(session);
            if (cartItems.isEmpty()) {
                return "redirect:/gio-hang";
            }
            model.addAttribute("cartItems", cartItems);
            model.addAttribute("isSingleBuy", false);
            model.addAttribute("subTotal", orderService.calculateCartTotal(cartItems));
        }

        return "order/dat-hang";
    }

    // --- XÁC NHẬN ĐẶT HÀNG ---
    @PostMapping({"/dat-hang", "/dat_hang.php", "/order/checkout"})
    public String submitOrder(
            @ModelAttribute CheckoutDto checkoutDto,
            HttpServletRequest request,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }

        String ipAddr = request.getRemoteAddr();
        try {
            String redirectTarget;
            if (checkoutDto.getMaNS() != null) {
                redirectTarget = orderService.checkoutSingleProduct(session, checkoutDto, ipAddr);
            } else {
                redirectTarget = orderService.checkoutCart(session, checkoutDto, ipAddr);
            }
            return "redirect:" + redirectTarget;
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMessage", e.getMessage());
            return "redirect:/gio-hang";
        }
    }

    // --- LỊCH SỬ MUA HÀNG ---
    @GetMapping({"/lich-su-mua-hang", "/lich_su_mua_hang.php"})
    public String orderHistory(
            @RequestParam(value = "tab", defaultValue = "tat_ca") String tab,
            @RequestParam(value = "action", required = false) String action,
            @RequestParam(value = "ma_dh", required = false) Integer orderId,
            @RequestParam(value = "success", required = false) String successId,
            HttpSession session,
            Model model
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }

        if ("khach_xac_nhan_nhan_hang".equalsIgnoreCase(action) && orderId != null) {
            orderService.confirmReceived(userId, orderId);
            return "redirect:/lich-su-mua-hang?tab=da_giao";
        }

        List<DonHang> orders = orderService.getCustomerOrders(userId, tab);
        model.addAttribute("orders", orders);
        model.addAttribute("currentTab", tab);
        if (successId != null) {
            model.addAttribute("successMsg", "Đặt hàng thành công! Mã đơn #" + successId);
        }

        return "order/lich-su-mua-hang";
    }

    // --- XÁC NHẬN ĐÃ NHẬN HÀNG (POST) ---
    @PostMapping("/order/confirm-received")
    public String confirmReceivedPost(
            @RequestParam("maDH") Integer orderId,
            HttpSession session
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId != null && orderId != null) {
            orderService.confirmReceived(userId, orderId);
        }
        return "redirect:/lich-su-mua-hang?tab=da_giao";
    }

    // --- GỬI ĐÁNH GIÁ (POST) ---
    @PostMapping("/order/review")
    public String submitReview(
            @RequestParam("maDH") Integer orderId,
            @RequestParam("maNS") Integer productId,
            @RequestParam("soSao") Integer stars,
            @RequestParam("noiDung") String content,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId != null) {
            orderService.submitReview(userId, orderId, productId, stars, content);
            redirectAttributes.addFlashAttribute("successMsg", "Cảm ơn bạn đã gửi đánh giá sản phẩm!");
        }
        return "redirect:/lich-su-mua-hang";
    }
}
