package com.nongsan.dto;

import java.time.LocalDateTime;

public record AdminNotificationDto(
        Integer maTB,
        String tieuDe,
        String noiDung,
        String loaiTB,
        LocalDateTime ngayTao
) {
}
