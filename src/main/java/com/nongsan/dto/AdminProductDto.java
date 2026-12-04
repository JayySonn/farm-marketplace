package com.nongsan.dto;

import java.math.BigDecimal;

public record AdminProductDto(
        Integer maNS,
        String tenNS,
        String anhTrangChu,
        String tieuChuan,
        String categoryName,
        String sellerName,
        String sellerGardenName,
        BigDecimal giaBan,
        Float soLuongTon,
        String donViTinh,
        Integer trangThaiDuyet
) {
}
