package com.nongsan.dto;

import java.math.BigDecimal;
import java.time.LocalDateTime;
import java.util.List;

public class OrderSummaryDto {
    private final Integer maDH;
    private final LocalDateTime ngayDat;
    private final Integer trangThai;
    private final List<OrderLineDto> danhSachChiTiet;
    private final String diaChiGiaoHang;
    private final String phuongThucThanhToan;
    private final BigDecimal tongTien;

    public OrderSummaryDto(
            Integer maDH,
            LocalDateTime ngayDat,
            Integer trangThai,
            List<OrderLineDto> danhSachChiTiet,
            String diaChiGiaoHang,
            String phuongThucThanhToan,
            BigDecimal tongTien
    ) {
        this.maDH = maDH;
        this.ngayDat = ngayDat;
        this.trangThai = trangThai;
        this.danhSachChiTiet = List.copyOf(danhSachChiTiet);
        this.diaChiGiaoHang = diaChiGiaoHang;
        this.phuongThucThanhToan = phuongThucThanhToan;
        this.tongTien = tongTien;
    }

    public Integer getMaDH() { return maDH; }
    public LocalDateTime getNgayDat() { return ngayDat; }
    public Integer getTrangThai() { return trangThai; }
    public List<OrderLineDto> getDanhSachChiTiet() { return danhSachChiTiet; }
    public String getDiaChiGiaoHang() { return diaChiGiaoHang; }
    public String getPhuongThucThanhToan() { return phuongThucThanhToan; }
    public BigDecimal getTongTien() { return tongTien; }
}
