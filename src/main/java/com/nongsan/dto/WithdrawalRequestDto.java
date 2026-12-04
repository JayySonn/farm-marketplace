package com.nongsan.dto;

import java.time.LocalDateTime;

public record WithdrawalRequestDto(
        Integer maYC,
        Integer soTien,
        LocalDateTime ngayYeuCau,
        Integer trangThai,
        String ghiChu
) {
}
