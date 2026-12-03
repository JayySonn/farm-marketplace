package com.nongsan.controller.web;

import com.nongsan.dto.CartItemDto;
import com.nongsan.dto.CheckoutResultDto;
import com.nongsan.dto.CheckoutDto;
import com.nongsan.dto.OrderSummaryDto;
import com.nongsan.dto.ProductSummaryDto;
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
import java.util.Optional;

@Controller
public class OrderController {

    @Autowired
    private OrderService orderService;

    // --- TRANG ĐẶT HÀNG ---
    @GetMapping("/dat-hang")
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

        model.addAttribute("user", orderService.getCheckoutUser(userId));

        if (productId != null) {
            // Mua ngay sản phẩm đơn lẻ
            Optional<ProductSummaryDto> productOpt = orderService.getProductForCheckout(productId);
            if (productOpt.isEmpty() || productOpt.get().getSoLuongTon() <= 0) {
                return "redirect:/";
            }
            ProductSummaryDto product = productOpt.get();
            model.addAttribute("product", product);
            model.addAttribute("quantity", qty > 0 ? qty : 1f);
            model.addAttribute("isSingleBuy", true);
            model.addAttribute("subTotal", product.getGiaBan().multiply(BigDecimal.valueOf(qty > 0 ? qty : 1f)));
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

        return "order/checkout";
    }

    // --- XÁC NHẬN ĐẶT HÀNG ---
    @PostMapping({"/dat-hang", "/order/checkout"})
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
            CheckoutResultDto checkoutResult;
            if (checkoutDto.getMaNS() != null) {
                checkoutResult = orderService.checkoutSingleProduct(session, checkoutDto, ipAddr);
            } else {
                checkoutResult = orderService.checkoutCart(session, checkoutDto, ipAddr);
            }
            if (checkoutResult.getPaymentUrl() != null) {
                return "redirect:" + checkoutResult.getPaymentUrl();
            }
            return "redirect:/lich-su-mua-hang?success=" + checkoutResult.getOrderId();
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMessage", e.getMessage());
            return "redirect:/gio-hang";
        }
    }

    // --- LỊCH SỬ MUA HÀNG ---
    @GetMapping("/lich-su-mua-hang")
    public String orderHistory(
            @RequestParam(value = "tab", defaultValue = "tat_ca") String tab,
            @RequestParam(value = "success", required = false) String successId,
            HttpSession session,
            Model model
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }

        List<OrderSummaryDto> orders = orderService.getCustomerOrders(userId, tab);
        model.addAttribute("orders", orders);
        model.addAttribute("currentTab", tab);
        if (successId != null) {
            model.addAttribute("successMsg", "Đặt hàng thành công! Mã đơn #" + successId);
        }

        return "order/order-history";
    }

    // --- XÁC NHẬN ĐÃ NHẬN HÀNG (POST) ---
    @PostMapping("/order/confirm-received")
    public String confirmReceivedPost(
            @RequestParam("maDH") Integer orderId,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }
        try {
            orderService.confirmReceived(userId, orderId);
            redirectAttributes.addFlashAttribute("successMsg", "Đơn hàng đã được xác nhận.");
        } catch (IllegalArgumentException | IllegalStateException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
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
            try {
                orderService.submitReview(userId, orderId, productId, stars, content);
                redirectAttributes.addFlashAttribute("successMsg", "Cảm ơn bạn đã gửi đánh giá sản phẩm!");
            } catch (IllegalArgumentException | IllegalStateException e) {
                redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
            }
        }
        return "redirect:/lich-su-mua-hang";
    }
}
