package com.nongsan.dto;

import com.nongsan.entity.SellerApprovalStatus;

public record AuthenticatedUserDto(
        Integer userId,
        String userName,
        Integer role,
        SellerApprovalStatus sellerApprovalStatus
) {}
