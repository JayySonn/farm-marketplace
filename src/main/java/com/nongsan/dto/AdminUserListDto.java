package com.nongsan.dto;

import com.nongsan.entity.SellerApprovalStatus;

import java.math.BigDecimal;

public record AdminUserListDto(
        Integer maND,
        String hoTen,
        Integer vaiTro,
        SellerApprovalStatus sellerApprovalStatus,
        BigDecimal soDuVi,
        boolean deleted,
        Integer trangThai
) {
}
