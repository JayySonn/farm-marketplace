package com.nongsan.controller.web;

import com.nongsan.dto.LoginDto;
import com.nongsan.dto.RegisterDto;
import com.nongsan.entity.NguoiDung;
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
    @GetMapping({"/login", "/login.php"})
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

    @PostMapping({"/login", "/login.php"})
    public String processLogin(
            @ModelAttribute LoginDto loginDto,
            HttpSession session,
            Model model
    ) {
        try {
            NguoiDung user = authService.login(loginDto.getTaiKhoan(), loginDto.getMatKhau());
            session.setAttribute("user_id", user.getMaND());
            session.setAttribute("user_name", user.getHoTen());
            session.setAttribute("user_role", user.getVaiTro());
            if (Integer.valueOf(2).equals(user.getVaiTro())
                    && user.getSellerApprovalStatus() != SellerApprovalStatus.APPROVED) {
                return "redirect:/seller/trang-thai";
            }
            return "redirect:/";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/login";
        }
    }

    // --- REGISTER ---
    @GetMapping({"/dang-ky", "/dang_ky.php"})
    public String registerPage(HttpSession session) {
        if (session.getAttribute("user_id") != null) {
            return "redirect:/";
        }
        return "auth/dang-ky";
    }

    @PostMapping({"/dang-ky", "/dang_ky.php"})
    public String processRegister(
            @ModelAttribute RegisterDto registerDto,
            Model model
    ) {
        try {
            authService.register(registerDto);
            if (Integer.valueOf(2).equals(registerDto.getVaiTro())) {
                model.addAttribute("success",
                        "Đăng ký thành công, tài khoản của bạn đang chờ Admin duyệt trước khi có thể bán hàng.");
            } else {
                model.addAttribute("success", "Đăng ký thành công! Bạn có thể đăng nhập ngay.");
            }
            return "auth/login";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/dang-ky";
        }
    }

    // --- LOGOUT ---
    @GetMapping({"/logout", "/logout.php"})
    public String logout(HttpSession session) {
        if (session != null) {
            session.invalidate();
        }
        return "redirect:/";
    }

    // --- ADMIN LOGIN ---
    @GetMapping({"/admin_login", "/admin_login.php"})
    public String adminLoginPage(HttpSession session) {
        Integer role = (Integer) session.getAttribute("user_role");
        if (session.getAttribute("user_id") != null && role != null && role == 1) {
            return "redirect:/admin/dashboard";
        }
        return "auth/admin-login";
    }

    @PostMapping({"/admin_login", "/admin_login.php"})
    public String processAdminLogin(
            @RequestParam(value = "email", required = false) String email,
            @RequestParam(value = "taiKhoan", required = false) String taiKhoan,
            @RequestParam(value = "tai_khoan", required = false) String taiKhoanSnake,
            @RequestParam(value = "soDienThoai", required = false) String soDienThoai,
            @RequestParam(value = "matKhau", required = false) String matKhau,
            @RequestParam(value = "mat_khau", required = false) String matKhauSnake,
            HttpSession session,
            Model model
    ) {
        String tk = email;
        if (tk == null || tk.isEmpty()) tk = taiKhoan;
        if (tk == null || tk.isEmpty()) tk = taiKhoanSnake;
        if (tk == null || tk.isEmpty()) tk = soDienThoai;
        String mk = (matKhau != null && !matKhau.isEmpty()) ? matKhau : matKhauSnake;
        try {
            NguoiDung admin = authService.adminLogin(tk, mk);
            session.setAttribute("user_id", admin.getMaND());
            session.setAttribute("user_name", admin.getHoTen());
            session.setAttribute("user_role", admin.getVaiTro());
            return "redirect:/admin/dashboard";
        } catch (Exception e) {
            model.addAttribute("error", e.getMessage());
            return "auth/admin-login";
        }
    }
}
