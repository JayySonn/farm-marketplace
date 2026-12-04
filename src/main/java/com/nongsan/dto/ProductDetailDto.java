package com.nongsan.dto;

import java.math.BigDecimal;

public record ProductDetailDto(
        Integer maNS,
        String tenNS,
        String displayImage,
        BigDecimal giaBan,
        String donViTinh,
        Float soLuongTon,
        String moTa,
        String tieuChuan,
        String sellerName,
        String sellerAddress
) {
}
