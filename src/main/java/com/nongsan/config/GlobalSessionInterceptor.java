package com.nongsan.config;

import com.nongsan.repository.AppUserRepository;
import com.nongsan.repository.OrderRepository;
import com.nongsan.repository.NotificationRepository;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Component;
import org.springframework.web.servlet.HandlerInterceptor;
import org.springframework.web.servlet.ModelAndView;

import java.util.Map;

@Component
public class GlobalSessionInterceptor implements HandlerInterceptor {

    @Autowired(required = false)
    private NotificationRepository thongBaoRepository;

    @Autowired(required = false)
    private OrderRepository donHangRepository;

    @Autowired(required = false)
    private AppUserRepository nguoiDungRepository;

    @Override
    public boolean preHandle(HttpServletRequest request, HttpServletResponse response, Object handler) throws Exception {
        if ("1".equals(request.getParameter("logout"))) {
            HttpSession session = request.getSession(false);
            if (session != null) {
                session.invalidate();
            }
            response.sendRedirect("/");
            return false;
        }

        HttpSession session = request.getSession(false);
        Object userIdValue = session == null ? null : session.getAttribute("user_id");
        if (userIdValue instanceof Integer userId && nguoiDungRepository != null
                && nguoiDungRepository.findById(userId).map(user -> user.isDeleted()).orElse(true)) {
            session.invalidate();
        }
        return true;
    }

    @Override
    public void postHandle(HttpServletRequest request, HttpServletResponse response, Object handler, ModelAndView modelAndView) {
        if (modelAndView == null || modelAndView.getViewName() == null || modelAndView.getViewName().startsWith("redirect:")) {
            return;
        }

        HttpSession session = request.getSession(false);
        if (session != null) {
            Integer userId = (Integer) session.getAttribute("user_id");
            String userName = (String) session.getAttribute("user_name");
            Integer userRole = (Integer) session.getAttribute("user_role");

            modelAndView.addObject("sessionUserId", userId);
            modelAndView.addObject("sessionUserName", userName);
            modelAndView.addObject("sessionUserRole", userRole);

            // Giỏ hàng từ session
            @SuppressWarnings("unchecked")
            Map<Integer, Float> cart = (Map<Integer, Float>) session.getAttribute("cart");
            int cartCount = (cart != null) ? cart.size() : 0;
            modelAndView.addObject("cartCount", cartCount);

            // Số thông báo chưa đọc
            if (userId != null && thongBaoRepository != null) {
                try {
                    long unreadCount = thongBaoRepository.countByMaNDAndTrangThaiDoc(userId, 0);
                    modelAndView.addObject("unreadNotifications", unreadCount);
                } catch (Exception ignored) {
                    modelAndView.addObject("unreadNotifications", 0);
                }
            } else {
                modelAndView.addObject("unreadNotifications", 0);
            }

            // Số đơn mới cho Chủ vườn
            if (Integer.valueOf(2).equals(userRole) && userId != null && donHangRepository != null) {
                try {
                    long newOrders = donHangRepository.countSellerNewOrders(userId);
                    modelAndView.addObject("soDonMoi", newOrders);
                } catch (Exception ignored) {
                    modelAndView.addObject("soDonMoi", 0);
                }
            } else {
                modelAndView.addObject("soDonMoi", 0);
            }
        } else {
            modelAndView.addObject("cartCount", 0);
            modelAndView.addObject("unreadNotifications", 0);
            modelAndView.addObject("soDonMoi", 0);
        }
    }
}
