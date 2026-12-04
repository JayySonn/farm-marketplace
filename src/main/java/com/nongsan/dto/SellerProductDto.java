package com.nongsan.dto;

import java.math.BigDecimal;

public record SellerProductDto(
        Integer maNS,
        String tenNS,
        String anhTrangChu,
        String tieuChuan,
        String categoryName,
        BigDecimal giaBan,
        Float soLuongTon,
        String donViTinh,
        Integer trangThaiDuyet
) {
}
