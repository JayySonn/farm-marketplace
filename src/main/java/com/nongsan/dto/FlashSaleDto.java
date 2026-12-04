package com.nongsan.dto;

import java.time.LocalDateTime;

public record FlashSaleDto(
        Integer maFS,
        String tenChuongTrinh,
        LocalDateTime thoiGianBatDau,
        LocalDateTime thoiGianKetThuc,
        Integer trangThai
) {
}
