package com.nongsan.dto;

import com.nongsan.entity.SellerApprovalStatus;

import java.math.BigDecimal;

public record SellerProfileDto(
        String hoTen,
        String soDienThoai,
        String email,
        String diaChi,
        String tenVuon,
        String avatarUrl,
        BigDecimal soDuVi,
        String nganHang,
        String soTaiKhoan,
        SellerApprovalStatus sellerApprovalStatus
) {
}
