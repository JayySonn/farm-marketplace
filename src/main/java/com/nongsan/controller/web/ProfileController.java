package com.nongsan.controller.web;

import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.service.SellerService;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.multipart.MultipartFile;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

@Controller
public class ProfileController {

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private SellerService sellerService;

    @GetMapping({"/cap-nhat-ho-so", "/cap_nhat_ho_so.php", "/user/ho-so", "/ho-so", "/ho_so.php"})
    public String showProfile(HttpSession session, Model model) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }

        NguoiDung user = nguoiDungRepository.findById(userId).orElse(null);
        if (user == null) {
            return "redirect:/login";
        }

        model.addAttribute("user", user);
        return "user/cap-nhat-ho-so";
    }

    @PostMapping({"/cap-nhat-ho-so", "/cap_nhat_ho_so.php"})
    public String updateProfile(
            @RequestParam("ho_ten") String hoTen,
            @RequestParam("sdt") String sdt,
            @RequestParam("email") String email,
            @RequestParam("dia_chi") String diaChi,
            @RequestParam(value = "ten_vuon", required = false) String tenVuon,
            @RequestParam(value = "cccd", required = false) String cccd,
            @RequestParam(value = "ngan_hang", required = false) String nganHang,
            @RequestParam(value = "so_tai_khoan", required = false) String soTaiKhoan,
            @RequestParam(value = "anh_mat", required = false) MultipartFile anhMat,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }

        try {
            sellerService.updateSellerProfile(userId, hoTen, sdt, email, diaChi, tenVuon, cccd, nganHang, soTaiKhoan, anhMat);
            session.setAttribute("user_name", hoTen);
            redirectAttributes.addFlashAttribute("successMsg", "Cập nhật hồ sơ thành công!");
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Lỗi: " + e.getMessage());
        }

        return "redirect:/cap-nhat-ho-so";
    }
}
