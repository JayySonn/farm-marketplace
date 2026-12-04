package com.nongsan.dto;

public record AdminFlashSaleProductDto(
        Integer maNS,
        String productImage,
        String productName,
        Integer giaFlashSale,
        Integer soLuongKhuyenMai,
        Integer daBan
) {
}
