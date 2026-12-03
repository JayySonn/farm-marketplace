package com.nongsan.dto;

import java.time.LocalDateTime;

public record AdminVoucherDto(
        String maCode,
        Integer phanTramGiam,
        Integer tienGiamTrucTiep,
        Integer donToiThieu,
        Integer soLuong,
        LocalDateTime ngayHetHan
) {
}
