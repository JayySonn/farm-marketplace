package com.nongsan.dto;

import java.math.BigDecimal;

public record SellerOrderLineDto(
        Integer maNS,
        String productImage,
        String productName,
        Float soLuong,
        BigDecimal donGia
) {
}
