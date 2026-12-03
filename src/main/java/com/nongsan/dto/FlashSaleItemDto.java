package com.nongsan.dto;

import java.math.BigDecimal;

public record FlashSaleItemDto(
        Integer giaFlashSale,
        Integer soLuongKhuyenMai,
        Integer daBan,
        Integer productId,
        String productName,
        String productImage,
        BigDecimal productPrice
) {
}
