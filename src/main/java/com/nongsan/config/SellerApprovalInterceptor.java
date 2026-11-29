package com.nongsan.config;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NguoiDungRepository;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import org.springframework.stereotype.Component;
import org.springframework.web.servlet.HandlerInterceptor;

@Component
public class SellerApprovalInterceptor implements HandlerInterceptor {

    private final NguoiDungRepository nguoiDungRepository;

    public SellerApprovalInterceptor(NguoiDungRepository nguoiDungRepository) {
        this.nguoiDungRepository = nguoiDungRepository;
    }

    @Override
    public boolean preHandle(HttpServletRequest request, HttpServletResponse response, Object handler)
            throws Exception {
        HttpSession session = request.getSession(false);
        Object userIdValue = session == null ? null : session.getAttribute("user_id");
        if (!(userIdValue instanceof Integer userId)) {
            response.sendRedirect(request.getContextPath() + "/login");
            return false;
        }

        NguoiDung user = nguoiDungRepository.findById(userId).orElse(null);
        if (user == null || !Integer.valueOf(2).equals(user.getVaiTro())) {
            response.sendRedirect(request.getContextPath() + "/login");
            return false;
        }

        String path = request.getRequestURI().substring(request.getContextPath().length());
        if (isProfileOrStatusPage(path)) {
            return true;
        }

        if (user.getSellerApprovalStatus() == SellerApprovalStatus.APPROVED) {
            return true;
        }

        response.sendRedirect(request.getContextPath() + "/seller/trang-thai");
        return false;
    }

    private boolean isProfileOrStatusPage(String path) {
        return "/seller/ho-so".equals(path)
                || "/seller/kenh-chu-vuon".equals(path)
                || "/seller/trang-thai".equals(path);
    }
}
