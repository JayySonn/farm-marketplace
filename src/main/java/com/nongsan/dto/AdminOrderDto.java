package com.nongsan.dto;

import java.math.BigDecimal;
import java.time.LocalDateTime;

public record AdminOrderDto(
        Integer maDH,
        Integer maNguoiMua,
        String buyerName,
        String diaChiGiaoHang,
        LocalDateTime ngayDat,
        BigDecimal tongTien,
        String phuongThucThanhToan,
        Integer trangThaiThanhToan,
        Integer trangThai
) {
}
