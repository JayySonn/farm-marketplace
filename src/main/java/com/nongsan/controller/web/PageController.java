package com.nongsan.controller.web;

import com.nongsan.entity.DanhGia;
import com.nongsan.entity.LienHe;
import com.nongsan.service.CommonService;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.time.LocalDateTime;
import java.util.List;

@Controller
public class PageController {

    @Autowired
    private CommonService commonService;

    @GetMapping({"/gioi-thieu", "/gioi_thieu.php"})
    public String gioiThieu() {
        return "public/gioi-thieu";
    }

    @GetMapping({"/lien-he", "/lien_he.php"})
    public String lienHe(Model model) {
        return "public/lien-he";
    }

    @PostMapping({"/lien-he", "/lien_he.php"})
    public String guiLienHe(
            @RequestParam("hoTen") String hoTen,
            @RequestParam("email") String email,
            @RequestParam("chuDe") String chuDe,
            @RequestParam("noiDung") String noiDung,
            HttpSession session,
            Model model
    ) {
        if (hoTen == null || hoTen.trim().isEmpty() || email == null || email.trim().isEmpty()
                || chuDe == null || chuDe.trim().isEmpty() || noiDung == null || noiDung.trim().isEmpty()) {
            model.addAttribute("thongBao", "<div class='alert alert-warning rounded-4 fw-bold text-center border-0 shadow-sm mt-3'>Vui lòng điền và chọn đầy đủ thông tin!</div>");
            return "public/lien-he";
        }

        try {
            LienHe lh = new LienHe();
            lh.setHoTen(hoTen.trim());
            lh.setEmail(email.trim());
            lh.setChuDe(chuDe.trim());
            lh.setNoiDung(noiDung.trim());
            lh.setNgayGui(LocalDateTime.now());
            lh.setTrangThai(0);

            Integer userId = (Integer) session.getAttribute("user_id");
            lh.setMaND(userId);

            commonService.saveContact(lh);
            model.addAttribute("thongBao", "<div class='alert alert-success rounded-4 fw-bold text-center border-0 shadow-sm mt-3'><i data-lucide='check-circle' class='d-inline mb-1'></i> Cảm ơn bạn! Yêu cầu hỗ trợ đã được gửi thành công.</div>");
        } catch (Exception e) {
            model.addAttribute("thongBao", "<div class='alert alert-danger rounded-4 fw-bold text-center border-0 shadow-sm mt-3'>Có lỗi xảy ra: " + e.getMessage() + "</div>");
        }

        return "public/lien-he";
    }

    @GetMapping({"/danh-gia", "/danh_gia.php"})
    public String danhGia(Model model) {
        List<DanhGia> reviews = commonService.getAllReviews();
        model.addAttribute("reviews", reviews);
        return "public/danh-gia";
    }
}
