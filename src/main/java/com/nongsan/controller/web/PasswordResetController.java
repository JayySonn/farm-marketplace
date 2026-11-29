package com.nongsan.controller.web;

import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.service.EmailService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.time.LocalDateTime;
import java.util.Optional;
import java.util.UUID;

@Controller
public class PasswordResetController {

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private EmailService emailService;

    @Autowired
    private PasswordEncoder passwordEncoder;

    // --- QUÊN MẬT KHẨU ---
    @GetMapping({"/quen-mat-khau", "/quen_mat_khau.php"})
    public String showForgotPassword() {
        return "auth/quen-mat-khau";
    }

    @PostMapping({"/quen-mat-khau", "/quen_mat_khau.php"})
    public String processForgotPassword(
            @RequestParam("tai_khoan") String email,
            HttpServletRequest request,
            Model model
    ) {
        if (email == null || email.trim().isEmpty()) {
            model.addAttribute("error", "Vui lòng nhập địa chỉ Email.");
            return "auth/quen-mat-khau";
        }

        Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmail(email.trim());
        if (userOpt.isEmpty() || userOpt.get().isDeleted()) {
            model.addAttribute("error", "Không tìm thấy tài khoản với email này.");
            return "auth/quen-mat-khau";
        }

        NguoiDung user = userOpt.get();
        String token = UUID.randomUUID().toString().replace("-", "") + UUID.randomUUID().toString().replace("-", "");
        user.setTokenKhoiPhuc(token);
        user.setHanToken(LocalDateTime.now().plusMinutes(15));
        nguoiDungRepository.save(user);

        String baseUrl = request.getScheme() + "://" + request.getServerName() + ":" + request.getServerPort();
        String resetLink = baseUrl + "/dat_lai_mat_khau.php?email=" + user.getEmail() + "&token=" + token;

        emailService.sendPasswordResetEmail(user.getEmail(), resetLink);
        model.addAttribute("success", "Đã gửi liên kết khôi phục mật khẩu vào email của bạn. Vui lòng kiểm tra hộp thư!");
        model.addAttribute("directLink", resetLink); // for local convenience
        return "auth/quen-mat-khau";
    }

    // --- ĐẶT LẠI MẬT KHẨU ---
    @GetMapping({"/dat-lai-mat-khau", "/dat_lai_mat_khau.php"})
    public String showResetPassword(
            @RequestParam(value = "email", required = false) String email,
            @RequestParam(value = "token", required = false) String token,
            Model model
    ) {
        if (email == null || token == null) {
            model.addAttribute("error", "Đường dẫn không hợp lệ!");
            return "auth/dat-lai-mat-khau";
        }

        Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmail(email.trim());
        if (userOpt.isEmpty() || userOpt.get().isDeleted() || !token.equals(userOpt.get().getTokenKhoiPhuc())
                || userOpt.get().getHanToken() == null
                || userOpt.get().getHanToken().isBefore(LocalDateTime.now())) {
            model.addAttribute("error", "Liên kết đã hết hạn hoặc không hợp lệ!");
            return "auth/dat-lai-mat-khau";
        }

        model.addAttribute("email", email);
        model.addAttribute("token", token);
        return "auth/dat-lai-mat-khau";
    }

    @PostMapping({"/dat-lai-mat-khau", "/dat_lai_mat_khau.php"})
    public String processResetPassword(
            @RequestParam("email") String email,
            @RequestParam("token") String token,
            @RequestParam("mat_khau_moi") String newPassword,
            @RequestParam(value = "xac_nhan_mat_khau", required = false) String confirmPassword1,
            @RequestParam(value = "mat_khau_xac_nhan", required = false) String confirmPassword2,
            Model model
    ) {
        String confirmPassword = (confirmPassword1 != null && !confirmPassword1.isEmpty()) ? confirmPassword1 : confirmPassword2;
        if (confirmPassword == null || !newPassword.equals(confirmPassword)) {
            model.addAttribute("error", "Mật khẩu xác nhận không khớp!");
            model.addAttribute("email", email);
            model.addAttribute("token", token);
            return "auth/dat-lai-mat-khau";
        }

        Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmail(email.trim());
        if (userOpt.isEmpty() || userOpt.get().isDeleted() || !token.equals(userOpt.get().getTokenKhoiPhuc())
                || userOpt.get().getHanToken() == null
                || userOpt.get().getHanToken().isBefore(LocalDateTime.now())) {
            model.addAttribute("error", "Yêu cầu đặt lại mật khẩu đã hết hạn!");
            return "auth/dat-lai-mat-khau";
        }

        NguoiDung user = userOpt.get();
        user.setMatKhau(passwordEncoder.encode(newPassword));
        user.setTokenKhoiPhuc(null);
        user.setHanToken(null);
        nguoiDungRepository.save(user);

        model.addAttribute("success", "Đặt lại mật khẩu thành công! Bạn có thể đăng nhập ngay bằng mật khẩu mới.");
        return "auth/login";
    }
}
