package com.nongsan.controller.web;

import com.nongsan.dto.AuthenticatedUserDto;
import com.nongsan.dto.LoginDto;
import com.nongsan.dto.RegisterDto;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.service.AuthService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
@Controller
public class AuthController {

    @Autowired
    private AuthService authService;

    // --- LOGIN ---
    @GetMapping("/login")
    public String loginPage(
            HttpSession session,
            @RequestParam(value = "error", required = false) String error,
            Model model
    ) {
        if (session.getAttribute("user_id") != null) {
            return "redirect:/";
        }
        if ("account_deleted".equals(error)) {
            model.addAttribute("error", "Tài khoản đã bị xóa và không thể đăng nhập.");
        }
        return "auth/login";
    }

    @PostMapping("/login")
    public String processLogin(
            @ModelAttribute LoginDto loginDto,
            HttpSession session,
            Model model
    ) {
        try {
            AuthenticatedUserDto user = authService.login(loginDto);
            session.setAttribute("user_id", user.userId());
            session.setAttribute("user_name", user.userName());
            session.setAttribute("user_role", user.role());
            if (Integer.valueOf(2).equals(user.role())
                    && user.sellerApprovalStatus() != SellerApprovalStatus.APPROVED) {
                return "redirect:/seller/trang-thai";
            }
            return "redirect:/";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/login";
        }
    }

    // --- REGISTER ---
    @GetMapping("/dang-ky")
    public String registerPage(HttpSession session) {
        if (session.getAttribute("user_id") != null) {
            return "redirect:/";
        }
        return "auth/register";
    }

    @PostMapping("/dang-ky")
    public String processRegister(
            @ModelAttribute RegisterDto registerDto,
            Model model
    ) {
        try {
            AuthenticatedUserDto registeredUser = authService.register(registerDto);
            if (Integer.valueOf(2).equals(registeredUser.role())) {
                model.addAttribute("success",
                        "Đăng ký thành công, tài khoản của bạn đang chờ Admin duyệt trước khi có thể bán hàng.");
            } else {
                model.addAttribute("success", "Đăng ký thành công! Bạn có thể đăng nhập ngay.");
            }
            return "auth/login";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/register";
        }
    }

    // --- LOGOUT ---
    @GetMapping("/logout")
    public String logout(HttpSession session) {
        if (session != null) {
            session.invalidate();
        }
        return "redirect:/";
    }

    // --- ADMIN LOGIN ---
    @GetMapping({"/admin_login", "/admin-login"})
    public String adminLoginPage(HttpSession session) {
        Integer role = (Integer) session.getAttribute("user_role");
        if (session.getAttribute("user_id") != null && role != null && role == 1) {
            return "redirect:/admin/dashboard";
        }
        return "auth/admin-login";
    }

    @PostMapping({"/admin_login", "/admin-login"})
    public String processAdminLogin(
            @ModelAttribute LoginDto credentials,
            HttpSession session,
            Model model
    ) {
        try {
            AuthenticatedUserDto admin = authService.adminLogin(credentials);
            session.setAttribute("user_id", admin.userId());
            session.setAttribute("user_name", admin.userName());
            session.setAttribute("user_role", admin.role());
            return "redirect:/admin/dashboard";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/admin-login";
        }
    }
}
