package com.nongsan.dto;

import java.time.LocalDateTime;

public record ReviewDto(
        Integer maDG,
        Integer maNS,
        Integer soSao,
        String noiDung,
        LocalDateTime ngayDG,
        String buyerName
) {
}
