package com.nongsan.controller.web;

import com.nongsan.dto.CartItemDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SoDiaChi;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.repository.SoDiaChiRepository;
import com.nongsan.service.OrderService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.math.BigDecimal;
import java.util.List;
import java.util.Map;

@Controller
public class CartController {

    @Autowired
    private OrderService orderService;

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private SoDiaChiRepository soDiaChiRepository;

    @GetMapping({"/gio-hang", "/gio_hang.php"})
    public String viewCart(
            @RequestParam(value = "action", required = false) String action,
            @RequestParam(value = "id", required = false) Integer productId,
            HttpSession session,
            Model model
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        Integer userRole = (Integer) session.getAttribute("user_role");
        if (userId == null || userRole == null || userRole != 3) {
            return "redirect:/login";
        }

        // Handle URL action parameters (e.g. ?action=add&id=1, ?action=remove&id=1, ?action=clear)
        if ("add".equalsIgnoreCase(action) && productId != null) {
            orderService.addToCart(session, productId, 1f);
            return "redirect:/gio-hang";
        } else if ("remove".equalsIgnoreCase(action) && productId != null) {
            orderService.removeFromCart(session, productId);
            return "redirect:/gio-hang";
        } else if ("clear".equalsIgnoreCase(action)) {
            orderService.clearCart(session);
            return "redirect:/gio-hang";
        }

        List<CartItemDto> cartItems = orderService.getCartItems(session);
        BigDecimal subTotal = orderService.calculateCartTotal(cartItems);

        NguoiDung user = nguoiDungRepository.findById(userId).orElse(null);
        List<SoDiaChi> savedAddresses = soDiaChiRepository.findByMaND(userId);

        model.addAttribute("cartItems", cartItems);
        model.addAttribute("subTotal", subTotal);
        model.addAttribute("user", user);
        model.addAttribute("savedAddresses", savedAddresses);

        return "order/gio-hang";
    }

    @PostMapping({"/cart/add", "/gio-hang/add", "/gio_hang.php"})
    public String addToCart(
            @RequestParam(value = "maNS", required = false) Integer maNS,
            @RequestParam(value = "id", required = false) Integer id,
            @RequestParam(value = "soLuong", required = false) Float soLuong,
            @RequestParam(value = "qty", required = false) Float qty,
            @RequestParam(value = "redirect", required = false) String redirectUrl,
            HttpSession session
    ) {
        Integer productId = (maNS != null) ? maNS : id;
        if (productId != null) {
            float finalQty = (soLuong != null && soLuong > 0) ? soLuong : ((qty != null && qty > 0) ? qty : 1.0f);
            orderService.addToCart(session, productId, finalQty);
        }
        if (redirectUrl != null && !redirectUrl.isBlank()) {
            return "redirect:" + redirectUrl;
        }
        return "redirect:/gio-hang";
    }

    @PostMapping({"/cart/update", "/gio-hang/update"})
    public String updateCart(
            @RequestParam Map<String, String> params,
            HttpSession session
    ) {
        // Find keys like quantities[12] or qty_12
        Map<Integer, Float> updates = new java.util.HashMap<>();
        for (Map.Entry<String, String> entry : params.entrySet()) {
            String key = entry.getKey();
            if (key.startsWith("quantities[") && key.endsWith("]")) {
                try {
                    int pId = Integer.parseInt(key.substring(11, key.length() - 1));
                    float qty = Float.parseFloat(entry.getValue());
                    updates.put(pId, qty);
                } catch (Exception ignored) {}
            } else if (key.startsWith("qty_")) {
                try {
                    int pId = Integer.parseInt(key.substring(4));
                    float qty = Float.parseFloat(entry.getValue());
                    updates.put(pId, qty);
                } catch (Exception ignored) {}
            }
        }
        orderService.updateCart(session, updates);
        return "redirect:/gio-hang";
    }

    @PostMapping({"/cart/remove", "/gio-hang/remove"})
    public String removeCartItem(
            @RequestParam(value = "maNS", required = false) Integer maNS,
            @RequestParam(value = "id", required = false) Integer id,
            HttpSession session
    ) {
        Integer productId = (maNS != null) ? maNS : id;
        if (productId != null) {
            orderService.removeFromCart(session, productId);
        }
        return "redirect:/gio-hang";
    }
}
