package com.nongsan.config;

import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import org.springframework.stereotype.Component;
import org.springframework.web.servlet.HandlerInterceptor;

@Component
public class AdminAuthInterceptor implements HandlerInterceptor {

    @Override
    public boolean preHandle(HttpServletRequest request, HttpServletResponse response, Object handler) throws Exception {
        String uri = request.getRequestURI();

        // Bỏ qua trang đăng nhập admin
        if (uri.endsWith("/admin_login") || uri.endsWith("/admin_login.php") || uri.endsWith("/admin-login")) {
            return true;
        }

        HttpSession session = request.getSession(false);
        if (session != null) {
            Integer role = (Integer) session.getAttribute("user_role");
            if (role != null && role == 1) {
                return true;
            }
        }

        // Chưa đăng nhập hoặc không phải admin -> chuyển hướng về trang admin login
        response.sendRedirect(request.getContextPath() + "/admin_login.php");
        return false;
    }
}
