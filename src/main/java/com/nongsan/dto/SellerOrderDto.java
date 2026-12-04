package com.nongsan.dto;

import java.time.LocalDateTime;
import java.util.List;

public record SellerOrderDto(
        Integer maDH,
        LocalDateTime ngayDat,
        Integer trangThai,
        String diaChiGiaoHang,
        String phuongThucThanhToan,
        List<SellerOrderLineDto> danhSachChiTiet
) {
}
