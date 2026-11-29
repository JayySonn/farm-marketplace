package com.nongsan.controller.web;

import com.nongsan.entity.DanhMuc;
import com.nongsan.entity.DonHang;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.NongSan;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.entity.YeuCauRutTien;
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

import java.math.BigDecimal;
import java.util.List;

@Controller
public class SellerController {

    @Autowired
    private SellerService sellerService;

    private boolean isSellerAccount(HttpSession session) {
        Integer role = (Integer) session.getAttribute("user_role");
        return role != null && role == 2;
    }

    private String approvedSellerRedirect(HttpSession session) {
        if (!isSellerAccount(session)) return "redirect:/login";
        Integer sellerId = (Integer) session.getAttribute("user_id");
        return sellerService.isApprovedSeller(sellerId) ? null : "redirect:/seller/trang-thai";
    }

    // --- KÊNH CHỦ VƯỜN / HỒ SƠ ---
    @GetMapping({"/seller/ho-so", "/seller/kenh-chu-vuon"})
    public String sellerProfile(HttpSession session, Model model) {
        if (!isSellerAccount(session)) return "redirect:/login";

        Integer sellerId = (Integer) session.getAttribute("user_id");
        NguoiDung seller = sellerService.getSellerProfile(sellerId);
        boolean approved = sellerService.isApprovedSeller(sellerId);
        List<NongSan> products = approved ? sellerService.getSellerProducts(sellerId) : List.of();
        List<DonHang> orders = approved ? sellerService.getSellerOrders(sellerId, null) : List.of();

        model.addAttribute("seller", seller);
        model.addAttribute("sellerApproved", approved);
        model.addAttribute("totalProducts", products.size());
        model.addAttribute("totalOrders", orders.size());
        return "seller/ho-so";
    }

    @GetMapping("/seller/trang-thai")
    public String sellerApprovalStatus(HttpSession session, Model model) {
        if (!isSellerAccount(session)) return "redirect:/login";

        Integer sellerId = (Integer) session.getAttribute("user_id");
        NguoiDung seller = sellerService.getSellerProfile(sellerId);
        if (seller == null) return "redirect:/login";

        SellerApprovalStatus status = seller.getSellerApprovalStatus();
        model.addAttribute("seller", seller);
        model.addAttribute("approvalStatus", status.name());
        model.addAttribute("approvalMessage", switch (status) {
            case PENDING -> "Tài khoản đang chờ admin duyệt";
            case APPROVED -> "Tài khoản đã được Admin duyệt. Bạn có thể bắt đầu bán hàng.";
            case REJECTED -> "Tài khoản Chủ Vườn đã bị từ chối. Vui lòng liên hệ Ban quản trị để được hỗ trợ.";
        });
        return "seller/trang-thai";
    }

    // --- THÊM NÔNG SẢN ---
    @GetMapping({"/them-nongsan", "/them_nongsan.php"})
    public String showAddProduct(HttpSession session, Model model) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        List<DanhMuc> categories = sellerService.getAllCategories();
        model.addAttribute("categories", categories);
        return "seller/them-nongsan";
    }

    @PostMapping({"/them-nongsan", "/them_nongsan.php"})
    public String handleAddProduct(
            @RequestParam("ten_ns") String tenNS,
            @RequestParam("ma_dm") Integer maDM,
            @RequestParam("gia_ban") BigDecimal giaBan,
            @RequestParam(value = "don_vi_tinh", defaultValue = "1 KG") String donViTinh,
            @RequestParam(value = "so_luong_ton", defaultValue = "0") Float soLuongTon,
            @RequestParam(value = "tieu_chuan", defaultValue = "Nông sản sạch") String tieuChuan,
            @RequestParam(value = "mo_ta", required = false) String moTa,
            @RequestParam(value = "hinh_anh", required = false) MultipartFile hinhAnh,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        try {
            sellerService.addProduct(sellerId, tenNS, maDM, giaBan, donViTinh, soLuongTon, tieuChuan, moTa, hinhAnh);
            redirectAttributes.addFlashAttribute("successMsg", "Đăng nông sản thành công! Nông sản đang chờ duyệt.");
            return "redirect:/quan-ly-san-pham";
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Lỗi: " + e.getMessage());
            return "redirect:/them-nongsan";
        }
    }

    // --- QUẢN LÝ SẢN PHẨM ---
    @GetMapping({"/seller/quan-ly-san-pham", "/quan-ly-san-pham", "/quan_ly_san_pham.php"})
    public String manageProducts(HttpSession session, Model model) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        List<NongSan> products = sellerService.getSellerProducts(sellerId);
        List<DanhMuc> categories = sellerService.getAllCategories();

        model.addAttribute("products", products);
        model.addAttribute("categories", categories);
        return "seller/quan-ly-san-pham";
    }

    @PostMapping("/seller/update-product")
    public String updateProduct(
            @RequestParam("maNS") Integer productId,
            @RequestParam("tenNS") String tenNS,
            @RequestParam("giaBan") BigDecimal giaBan,
            @RequestParam("soLuongTon") Float soLuongTon,
            @RequestParam("tieuChuan") String tieuChuan,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        try {
            sellerService.updateProduct(sellerId, productId, tenNS, giaBan, soLuongTon, tieuChuan);
            redirectAttributes.addFlashAttribute("successMsg", "Cập nhật sản phẩm thành công!");
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Lỗi: " + e.getMessage());
        }
        return "redirect:/quan-ly-san-pham";
    }

    @PostMapping("/seller/delete-product")
    public String deleteProduct(
            @RequestParam("maNS") Integer productId,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        try {
            sellerService.deleteProduct(sellerId, productId);
            redirectAttributes.addFlashAttribute("successMsg", "Đã xóa sản phẩm!");
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Không thể xóa: " + e.getMessage());
        }
        return "redirect:/quan-ly-san-pham";
    }

    // --- QUẢN LÝ ĐƠN HÀNG ---
    @GetMapping({"/seller/quan-ly-don-hang", "/quan-ly-don-hang", "/quan_ly_don_hang.php"})
    public String manageOrders(
            @RequestParam(value = "trang_thai", required = false) Integer trangThai,
            HttpSession session,
            Model model
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        List<DonHang> orders = sellerService.getSellerOrders(sellerId, trangThai);

        model.addAttribute("orders", orders);
        model.addAttribute("selectedStatus", trangThai);
        return "seller/quan-ly-don-hang";
    }

    @PostMapping("/seller/update-order-status")
    public String updateOrderStatus(
            @RequestParam("maDH") Integer orderId,
            @RequestParam("trangThai") Integer newStatus,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        try {
            sellerService.updateOrderStatus(orderId, newStatus, sellerId);
            redirectAttributes.addFlashAttribute("successMsg", "Cập nhật trạng thái đơn #" + orderId + " thành công!");
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Lỗi: " + e.getMessage());
        }
        return "redirect:/quan-ly-don-hang";
    }

    // --- VÍ CHỦ VƯỜN & RÚT TIỀN ---
    @GetMapping({"/seller/vi-chu-vuon", "/vi-chu-vuon", "/vi_chu_vuon.php"})
    public String sellerWallet(HttpSession session, Model model) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        NguoiDung seller = sellerService.getSellerProfile(sellerId);
        List<YeuCauRutTien> requests = sellerService.getWithdrawalRequests(sellerId);

        model.addAttribute("seller", seller);
        model.addAttribute("requests", requests);
        return "seller/vi-chu-vuon";
    }

    @PostMapping({"/vi-chu-vuon/rut-tien", "/seller/rut-tien"})
    public String requestWithdrawal(
            @RequestParam("soTien") Integer amount,
            HttpSession session,
            RedirectAttributes redirectAttributes
    ) {
        String accessRedirect = approvedSellerRedirect(session);
        if (accessRedirect != null) return accessRedirect;

        Integer sellerId = (Integer) session.getAttribute("user_id");
        try {
            sellerService.requestWithdrawal(sellerId, amount);
            redirectAttributes.addFlashAttribute("successMsg", "Yêu cầu rút " + amount + "đ đã được gửi tới Ban quản trị!");
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Lỗi: " + e.getMessage());
        }
        return "redirect:/vi-chu-vuon";
    }
}
