package com.nongsan.dto;

import java.time.LocalDateTime;

public record AdminWithdrawalDto(
        Integer maYC,
        Integer maND,
        Integer soTien,
        Integer trangThai,
        LocalDateTime ngayYeuCau,
        String ghiChu,
        String sellerName,
        String sellerGardenName,
        String bankName,
        String bankAccount
) {
}
