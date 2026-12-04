package com.nongsan.controller.admin;

import com.nongsan.dto.AdminFlashSaleProductDto;
import com.nongsan.dto.AdminPinVerificationResponse;
import com.nongsan.dto.AdminProductDto;
import com.nongsan.dto.AdminUserPrivateProfileDto;
import com.nongsan.dto.FlashSaleProductAddDto;
import com.nongsan.service.AdminService;
import com.nongsan.service.AdminProfilePinService;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.format.annotation.DateTimeFormat;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.servlet.mvc.support.RedirectAttributes;

import java.math.BigDecimal;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

@Controller
public class AdminController {

    @Autowired
    private AdminService adminService;

    @Autowired
    private AdminProfilePinService adminProfilePinService;

    // Helper to add common badge stats to all admin views
    private void addCommonAdminAttributes(Model model, String activeTab) {
        model.addAttribute("activeTab", activeTab);
        model.addAttribute("countDuyetBai", adminService.getCountDuyetBai());
        model.addAttribute("countRutTien", adminService.getCountRutTien());
        model.addAttribute("countHoTro", adminService.getCountHoTro());
        model.addAttribute("countPendingSellerApprovals", adminService.getCountPendingSellerApprovals());
    }

    // --- DASHBOARD / OVERVIEW ---
    @GetMapping({"/admin", "/admin/dashboard", "/admin/overview"})
    public String dashboard(
            @RequestParam(value = "page", defaultValue = "overview") String page,
            Model model
    ) {
        addCommonAdminAttributes(model, page);

        if ("approve".equalsIgnoreCase(page)) {
            return "redirect:/admin/approve";
        } else if ("categories".equalsIgnoreCase(page)) {
            return "redirect:/admin/categories";
        } else if ("flashsale".equalsIgnoreCase(page)) {
            return "redirect:/admin/flashsale";
        } else if ("vouchers".equalsIgnoreCase(page)) {
            return "redirect:/admin/vouchers";
        } else if ("products".equalsIgnoreCase(page) || "all_products".equalsIgnoreCase(page)) {
            return "redirect:/admin/products";
        } else if ("orders".equalsIgnoreCase(page) || "all_orders".equalsIgnoreCase(page)) {
            return "redirect:/admin/orders";
        } else if ("users".equalsIgnoreCase(page)) {
            return "redirect:/admin/users";
        } else if ("doi_soat".equalsIgnoreCase(page) || "doi-soat".equalsIgnoreCase(page)) {
            return "redirect:/admin/doi-soat";
        } else if ("rut_tien".equalsIgnoreCase(page) || "rut-tien".equalsIgnoreCase(page)) {
            return "redirect:/admin/rut-tien";
        } else if ("settings".equalsIgnoreCase(page)) {
            return "redirect:/admin/settings";
        } else if ("ho_tro".equalsIgnoreCase(page) || "ho-tro".equalsIgnoreCase(page)) {
            return "redirect:/admin/ho-tro";
        } else if ("thong_bao".equalsIgnoreCase(page) || "thong-bao".equalsIgnoreCase(page)) {
            return "redirect:/admin/thong-bao";
        } else if ("tin_hot".equalsIgnoreCase(page) || "tin-hot".equalsIgnoreCase(page)) {
            return "redirect:/admin/tin-hot";
        }

        model.addAttribute("stats", adminService.getOverviewStats());
        return "admin/overview";
    }

    // --- DUYỆT SẢN PHẨM ---
    @GetMapping("/admin/approve")
    public String approveProducts(
            @RequestParam(value = "action", required = false) String action,
            @RequestParam(value = "id", required = false) Integer id,
            Model model
    ) {
        if ("approve_product".equalsIgnoreCase(action) && id != null) {
            adminService.approveProduct(id);
            return "redirect:/admin/approve";
        } else if ("reject_product".equalsIgnoreCase(action) && id != null) {
            adminService.rejectProduct(id);
            return "redirect:/admin/approve";
        }

        addCommonAdminAttributes(model, "approve");
        model.addAttribute("pendingProducts", adminService.getPendingProducts());
        return "admin/approve";
    }

    @PostMapping("/admin/approve/action")
    public String handleApproveAction(
            @RequestParam("id") Integer id,
            @RequestParam("action") String action,
            RedirectAttributes redirectAttributes
    ) {
        if ("approve".equalsIgnoreCase(action)) {
            adminService.approveProduct(id);
            redirectAttributes.addFlashAttribute("successMsg", "Đã duyệt sản phẩm #" + id);
        } else if ("reject".equalsIgnoreCase(action)) {
            adminService.rejectProduct(id);
            redirectAttributes.addFlashAttribute("successMsg", "Đã từ chối sản phẩm #" + id);
        }
        return "redirect:/admin/approve";
    }

    // --- DANH MỤC & HOA HỒNG ---
    @GetMapping("/admin/categories")
    public String categories(Model model) {
        addCommonAdminAttributes(model, "categories");
        model.addAttribute("categories", adminService.getAllCategories());
        return "admin/categories";
    }

    @PostMapping({"/admin/categories/save", "/admin/categories"})
    public String saveCategory(
            @RequestParam(value = "ma_dm", required = false) Integer maDM,
            @RequestParam("ten_dm") String tenDM,
            @RequestParam(value = "hoa_hong", defaultValue = "3.0") BigDecimal hoaHong,
            RedirectAttributes redirectAttributes
    ) {
        if (maDM != null && maDM > 0) {
            adminService.updateCategory(maDM, tenDM, hoaHong);
            redirectAttributes.addFlashAttribute("successMsg", "Cập nhật danh mục thành công!");
        } else {
            adminService.saveCategory(tenDM, hoaHong);
            redirectAttributes.addFlashAttribute("successMsg", "Thêm mới danh mục thành công!");
        }
        return "redirect:/admin/categories";
    }

    @PostMapping("/admin/categories/delete")
    public String deleteCategory(
            @RequestParam("id") Integer id,
            RedirectAttributes redirectAttributes
    ) {
        try {
            adminService.deleteCategory(id);
            redirectAttributes.addFlashAttribute("successMsg", "Đã xóa danh mục #" + id);
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Không thể xóa: có sản phẩm liên kết!");
        }
        return "redirect:/admin/categories";
    }

    // --- FLASH SALE ---
    @GetMapping("/admin/flashsale")
    public String flashSale(
            @RequestParam(value = "view_fs", required = false) Integer viewFS,
            Model model
    ) {
        addCommonAdminAttributes(model, "flashsale");
        model.addAttribute("flashSales", adminService.getAllFlashSales());
        List<AdminProductDto> availableProducts = adminService.getAllProducts();

        if (viewFS != null) {
            List<AdminFlashSaleProductDto> fsProducts = adminService.getFlashSaleProducts(viewFS);
            Set<Integer> existingProductIds = new HashSet<>();
            fsProducts.forEach(product -> existingProductIds.add(product.maNS()));
            availableProducts = availableProducts.stream()
                    .filter(product -> !existingProductIds.contains(product.maNS()))
                    .toList();
            model.addAttribute("selectedFsId", viewFS);
            model.addAttribute("fsProducts", fsProducts);
        }

        model.addAttribute("allProducts", availableProducts);
        return "admin/flashsale";
    }

    @PostMapping("/admin/flashsale/save")
    public String saveFlashSale(
            @RequestParam("ten_chuong_trinh") String tenCT,
            @RequestParam("start_time") @DateTimeFormat(iso = DateTimeFormat.ISO.DATE_TIME) LocalDateTime start,
            @RequestParam("end_time") @DateTimeFormat(iso = DateTimeFormat.ISO.DATE_TIME) LocalDateTime end,
            @RequestParam(value = "trang_thai", defaultValue = "1") Integer trangThai,
            RedirectAttributes redirectAttributes
    ) {
        adminService.saveFlashSale(tenCT, start, end, trangThai);
        redirectAttributes.addFlashAttribute("successMsg", "Tạo chiến dịch Flash Sale thành công!");
        return "redirect:/admin/flashsale";
    }

    @PostMapping("/admin/flashsale/toggle")
    public String toggleFlashSale(
            @RequestParam("maFS") Integer maFS,
            @RequestParam("trangThai") Integer trangThai,
            RedirectAttributes redirectAttributes
    ) {
        adminService.toggleFlashSaleStatus(maFS, trangThai);
        redirectAttributes.addFlashAttribute("successMsg", "Cập nhật trạng thái Flash Sale thành công!");
        return "redirect:/admin/flashsale";
    }

    @PostMapping("/admin/flashsale/add-product")
    public String addProductToFlashSale(
            @RequestParam("maFS") Integer maFS,
            @RequestParam(value = "maNS", required = false) List<Integer> maNSList,
            @RequestParam(value = "giaFS", required = false) List<Integer> giaFSList,
            @RequestParam(value = "soLuongSale", required = false) List<Integer> soLuongSaleList,
            RedirectAttributes redirectAttributes
    ) {
        List<FlashSaleProductAddDto> requests = new ArrayList<>();
        if (maNSList != null) {
            for (int index = 0; index < maNSList.size(); index++) {
                requests.add(new FlashSaleProductAddDto(
                        maNSList.get(index),
                        valueAt(giaFSList, index),
                        valueAt(soLuongSaleList, index)
                ));
            }
        }

        int addedCount;
        try {
            addedCount = adminService.addProductsToFlashSale(maFS, requests);
        } catch (IllegalArgumentException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
            return "redirect:/admin/flashsale";
        }

        if (addedCount == 0) {
            redirectAttributes.addFlashAttribute(
                    "errorMsg",
                    requests.isEmpty()
                            ? "Vui lòng chọn ít nhất một sản phẩm."
                            : "Không có sản phẩm hợp lệ nào được thêm. Vui lòng kiểm tra giá, số lượng và sản phẩm trùng."
            );
        } else {
            int skippedCount = requests.size() - addedCount;
            String message = "Đã thêm " + addedCount + " sản phẩm vào Flash Sale.";
            if (skippedCount > 0) {
                message += " Đã bỏ qua " + skippedCount + " sản phẩm không hợp lệ hoặc đã có trong chiến dịch.";
            }
            redirectAttributes.addFlashAttribute("successMsg", message);
        }
        return "redirect:/admin/flashsale?view_fs=" + maFS;
    }

    private Integer valueAt(List<Integer> values, int index) {
        return values != null && index < values.size() ? values.get(index) : null;
    }

    @PostMapping("/admin/flashsale/remove-product")
    public String removeProductFromFlashSale(
            @RequestParam("maFS") Integer maFS,
            @RequestParam("maNS") Integer maNS,
            RedirectAttributes redirectAttributes
    ) {
        adminService.removeProductFromFlashSale(maFS, maNS);
        redirectAttributes.addFlashAttribute("successMsg", "Đã xóa sản phẩm khỏi Flash Sale!");
        return "redirect:/admin/flashsale?view_fs=" + maFS;
    }

    // --- VOUCHERS ---
    @GetMapping("/admin/vouchers")
    public String vouchers(Model model) {
        addCommonAdminAttributes(model, "vouchers");
        model.addAttribute("vouchers", adminService.getAllVouchers());
        return "admin/vouchers";
    }

    @PostMapping("/admin/vouchers/save")
    public String saveVoucher(
            @RequestParam("code") String code,
            @RequestParam(value = "phan_tram", defaultValue = "0") Integer phanTram,
            @RequestParam(value = "tien_truc_tiep", defaultValue = "0") Integer tienTrucTiep,
            @RequestParam(value = "don_toi_thieu", defaultValue = "0") BigDecimal donToiThieu,
            @RequestParam(value = "so_luong", defaultValue = "50") Integer soLuong,
            @RequestParam(value = "ngay_het_han", required = false) @DateTimeFormat(iso = DateTimeFormat.ISO.DATE_TIME) LocalDateTime ngayHetHan,
            RedirectAttributes redirectAttributes
    ) {
        adminService.saveVoucher(code, phanTram, tienTrucTiep, donToiThieu, soLuong, ngayHetHan);
        redirectAttributes.addFlashAttribute("successMsg", "Thêm mã giảm giá thành công!");
        return "redirect:/admin/vouchers";
    }

    @PostMapping("/admin/vouchers/delete")
    public String deleteVoucher(
            @RequestParam("code") String code,
            RedirectAttributes redirectAttributes
    ) {
        adminService.deleteVoucher(code);
        redirectAttributes.addFlashAttribute("successMsg", "Đã xóa mã voucher!");
        return "redirect:/admin/vouchers";
    }

    // --- TẤT CẢ SẢN PHẨM ---
    @GetMapping("/admin/products")
    public String allProducts(Model model) {
        addCommonAdminAttributes(model, "products");
        model.addAttribute("products", adminService.getAllProducts());
        return "admin/all-products";
    }

    @PostMapping("/admin/products/delete")
    public String deleteProduct(
            @RequestParam("id") Integer id,
            RedirectAttributes redirectAttributes
    ) {
        try {
            adminService.deleteProduct(id);
            redirectAttributes.addFlashAttribute("successMsg", "Đã xóa sản phẩm #" + id);
        } catch (Exception e) {
            redirectAttributes.addFlashAttribute("errorMsg", "Không thể xóa: " + e.getMessage());
        }
        return "redirect:/admin/products";
    }

    // --- TẤT CẢ ĐƠN HÀNG ---
    @GetMapping("/admin/orders")
    public String allOrders(Model model) {
        addCommonAdminAttributes(model, "orders");
        model.addAttribute("orders", adminService.getAllOrders());
        return "admin/all-orders";
    }

    @PostMapping("/admin/orders/update-status")
    public String updateOrderStatus(
            @RequestParam("maDH") Integer orderId,
            @RequestParam("trangThai") Integer status,
            RedirectAttributes redirectAttributes
    ) {
        adminService.updateOrderStatus(orderId, status);
        redirectAttributes.addFlashAttribute("successMsg", "Cập nhật trạng thái đơn #" + orderId + " thành công!");
        return "redirect:/admin/orders";
    }

    // --- QUẢN LÝ NGƯỜI DÙNG ---
    @GetMapping("/admin/users")
    public String users(Model model) {
        addCommonAdminAttributes(model, "users");
        model.addAttribute("users", adminService.getAllUsers());
        model.addAttribute("sellerStatistics", adminService.getSellerStatistics());
        model.addAttribute("approvalQueue", false);
        return "admin/users";
    }

    @GetMapping("/admin/seller-approvals")
    public String sellerApprovals(Model model) {
        addCommonAdminAttributes(model, "seller_approvals");
        model.addAttribute("users", adminService.getPendingSellerAccounts());
        model.addAttribute("sellerStatistics", adminService.getSellerStatistics());
        model.addAttribute("approvalQueue", true);
        return "admin/users";
    }

    @PostMapping("/admin/users/verify-private-profile-pin")
    @ResponseBody
    public AdminPinVerificationResponse verifyPrivateProfilePin(
            @RequestParam("pin") String pin,
            HttpSession session
    ) {
        return adminProfilePinService.verifyPin(session, pin);
    }

    @GetMapping("/admin/users/{userId}/private-profile")
    @ResponseBody
    public ResponseEntity<AdminUserPrivateProfileDto> privateUserProfile(
            @PathVariable Integer userId,
            HttpSession session
    ) {
        if (!adminProfilePinService.hasVerifiedAccess(session)) {
            return ResponseEntity.status(HttpStatus.FORBIDDEN).build();
        }

        return adminService.getPrivateUserProfile(userId)
                .map(ResponseEntity::ok)
                .orElseGet(() -> ResponseEntity.notFound().build());
    }

    @PostMapping("/admin/users/seller-approval")
    public String updateSellerApproval(
            @RequestParam("id") Integer userId,
            @RequestParam("decision") String decision,
            RedirectAttributes redirectAttributes
    ) {
        try {
            if ("approve".equalsIgnoreCase(decision)) {
                adminService.approveSellerAccount(userId);
                redirectAttributes.addFlashAttribute("successMsg", "Đã duyệt tài khoản Chủ Vườn.");
            } else if ("reject".equalsIgnoreCase(decision)) {
                adminService.rejectSellerAccount(userId);
                redirectAttributes.addFlashAttribute("successMsg", "Đã từ chối tài khoản Chủ Vườn.");
            } else {
                redirectAttributes.addFlashAttribute("errorMsg", "Thao tác duyệt tài khoản không hợp lệ.");
            }
        } catch (IllegalArgumentException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
        }
        return "redirect:/admin/seller-approvals";
    }

    @PostMapping("/admin/users/toggle-status")
    public String toggleUserStatus(
            @RequestParam("id") Integer userId,
            RedirectAttributes redirectAttributes
    ) {
        try {
            adminService.toggleUserStatus(userId);
            redirectAttributes.addFlashAttribute("successMsg", "Đã thay đổi trạng thái tài khoản!");
        } catch (IllegalStateException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
        }
        return "redirect:/admin/users";
    }

    @PostMapping("/admin/users/delete")
    public String deleteUser(
            @RequestParam("id") Integer userId,
            RedirectAttributes redirectAttributes
    ) {
        try {
            adminService.softDeleteUser(userId);
            redirectAttributes.addFlashAttribute("successMsg", "Đã xóa mềm tài khoản; lịch sử giao dịch được giữ nguyên.");
        } catch (IllegalArgumentException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
        }
        return "redirect:/admin/users";
    }

    @PostMapping("/admin/users/change-role")
    public String changeUserRole(
            @RequestParam("id") Integer userId,
            @RequestParam("vaiTro") Integer role,
            RedirectAttributes redirectAttributes
    ) {
        try {
            adminService.changeUserRole(userId, role);
            redirectAttributes.addFlashAttribute("successMsg", "Đã phân quyền thành công!");
        } catch (IllegalStateException e) {
            redirectAttributes.addFlashAttribute("errorMsg", e.getMessage());
        }
        return "redirect:/admin/users";
    }

    // --- ĐỐI SOÁT TÀI CHÍNH ---
    @GetMapping("/admin/doi-soat")
    public String financialReconciliation(Model model) {
        addCommonAdminAttributes(model, "doi_soat");
        model.addAttribute("report", adminService.getFinancialReport());
        return "admin/reconciliation";
    }

    // --- DUYỆT RÚT TIỀN ---
    @GetMapping("/admin/rut-tien")
    public String withdrawalRequests(Model model) {
        addCommonAdminAttributes(model, "rut_tien");
        model.addAttribute("withdrawals", adminService.getAllWithdrawals());
        return "admin/withdrawals";
    }

    @PostMapping("/admin/rut-tien/approve")
    public String approveWithdrawal(
            @RequestParam("id") Integer id,
            RedirectAttributes redirectAttributes
    ) {
        adminService.approveWithdrawal(id);
        redirectAttributes.addFlashAttribute("successMsg", "Đã duyệt và chuyển khoản cho yêu cầu #" + id);
        return "redirect:/admin/rut-tien";
    }

    @PostMapping("/admin/rut-tien/reject")
    public String rejectWithdrawal(
            @RequestParam("id") Integer id,
            @RequestParam(value = "reason", required = false) String reason,
            RedirectAttributes redirectAttributes
    ) {
        adminService.rejectWithdrawal(id, reason);
        redirectAttributes.addFlashAttribute("successMsg", "Đã từ chối và hoàn tiền ví cho yêu cầu #" + id);
        return "redirect:/admin/rut-tien";
    }

    // --- CÀI ĐẶT HỆ THỐNG / HOA HỒNG ---
    @GetMapping("/admin/settings")
    public String settings(Model model) {
        addCommonAdminAttributes(model, "settings");
        model.addAttribute("globalCommission", adminService.readCommissionFile());
        model.addAttribute("categories", adminService.getAllCategories());
        return "admin/settings";
    }

    @PostMapping("/admin/settings/save")
    public String saveSettings(
            @RequestParam(value = "globalCommission", required = false) String globalComm,
            @RequestParam Map<String, String> params,
            RedirectAttributes redirectAttributes
    ) {
        if (globalComm != null && !globalComm.trim().isEmpty()) {
            adminService.writeCommissionFile(globalComm.trim());
        }

        Map<Integer, BigDecimal> rates = new HashMap<>();
        for (Map.Entry<String, String> entry : params.entrySet()) {
            String key = entry.getKey();
            if (key.startsWith("hoa_hong[") && key.endsWith("]")) {
                try {
                    int catId = Integer.parseInt(key.substring(9, key.length() - 1));
                    rates.put(catId, new BigDecimal(entry.getValue()));
                } catch (Exception ignored) {}
            }
        }
        if (!rates.isEmpty()) {
            adminService.updateCategoryCommissions(rates);
        }

        redirectAttributes.addFlashAttribute("successMsg", "Đã lưu cài đặt hoa hồng sàn thành công!");
        return "redirect:/admin/settings";
    }

    // --- HỖ TRỢ / LIÊN HỆ ---
    @GetMapping("/admin/ho-tro")
    public String contacts(Model model) {
        addCommonAdminAttributes(model, "ho_tro");
        model.addAttribute("contacts", adminService.getAllContacts());
        return "admin/support";
    }

    @PostMapping("/admin/ho-tro/resolve")
    public String resolveContact(
            @RequestParam("id") Integer id,
            RedirectAttributes redirectAttributes
    ) {
        adminService.markContactHandled(id);
        redirectAttributes.addFlashAttribute("successMsg", "Đã đánh dấu đã hỗ trợ liên hệ #" + id);
        return "redirect:/admin/ho-tro";
    }

    // --- THÔNG BÁO ---
    @GetMapping("/admin/thong-bao")
    public String notifications(Model model) {
        addCommonAdminAttributes(model, "thong_bao");
        model.addAttribute("notifications", adminService.getAllNotifications());
        return "admin/notifications";
    }

    @PostMapping("/admin/thong-bao/send")
    public String sendNotification(
            @RequestParam("tieu_de") String title,
            @RequestParam("noi_dung") String content,
            @RequestParam(value = "loai_tb", defaultValue = "info") String type,
            @RequestParam(value = "lien_ket", required = false) String link,
            RedirectAttributes redirectAttributes
    ) {
        adminService.broadcastNotification(title, content, type, link);
        redirectAttributes.addFlashAttribute("successMsg", "Đã gửi thông báo đến toàn bộ người dùng!");
        return "redirect:/admin/thong-bao";
    }

    // --- TIN HOT ---
    @GetMapping("/admin/tin-hot")
    public String hotNews(Model model) {
        addCommonAdminAttributes(model, "tin_hot");
        model.addAttribute("hotNews", adminService.getHotNews());
        return "admin/hot-news";
    }

    @PostMapping("/admin/tin-hot/save")
    public String saveHotNews(
            @RequestParam("noi_dung") String content,
            @RequestParam(value = "trang_thai", defaultValue = "1") Integer status,
            RedirectAttributes redirectAttributes
    ) {
        adminService.updateHotNews(content, status);
        redirectAttributes.addFlashAttribute("successMsg", "Đã cập nhật thanh tin tức Hot!");
        return "redirect:/admin/tin-hot";
    }
}
