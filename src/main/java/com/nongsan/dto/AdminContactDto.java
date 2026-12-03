package com.nongsan.dto;

import java.time.LocalDateTime;

public record AdminContactDto(
        Integer maLH,
        String hoTen,
        String email,
        String chuDe,
        String noiDung,
        LocalDateTime ngayGui,
        Integer trangThai
) {
}
