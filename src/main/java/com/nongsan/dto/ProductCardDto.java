package com.nongsan.dto;

import java.math.BigDecimal;

public record ProductCardDto(
        Integer maNS,
        String tenNS,
        String hinhAnh,
        BigDecimal giaBan,
        String donViTinh,
        String categoryName,
        String sellerName
) {
}
