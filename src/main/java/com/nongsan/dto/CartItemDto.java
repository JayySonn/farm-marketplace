package com.nongsan.dto;

import java.math.BigDecimal;

public class CartItemDto {
    private ProductSummaryDto nongSan;
    private Float soLuong;
    private BigDecimal giaHienTai;
    private boolean isFlashSale;
    private BigDecimal thanhTien;

    public CartItemDto() {}

    public CartItemDto(ProductSummaryDto nongSan, Float soLuong, BigDecimal giaHienTai, boolean isFlashSale, BigDecimal thanhTien) {
        this.nongSan = nongSan;
        this.soLuong = soLuong;
        this.giaHienTai = giaHienTai;
        this.isFlashSale = isFlashSale;
        this.thanhTien = thanhTien;
    }

    public ProductSummaryDto getNongSan() { return nongSan; }
    public void setNongSan(ProductSummaryDto nongSan) { this.nongSan = nongSan; }
    public Float getSoLuong() { return soLuong; }
    public void setSoLuong(Float soLuong) { this.soLuong = soLuong; }
    public BigDecimal getGiaHienTai() { return giaHienTai; }
    public void setGiaHienTai(BigDecimal giaHienTai) { this.giaHienTai = giaHienTai; }
    public boolean isFlashSale() { return isFlashSale; }
    public void setFlashSale(boolean flashSale) { isFlashSale = flashSale; }
    public BigDecimal getThanhTien() { return thanhTien; }
    public void setThanhTien(BigDecimal thanhTien) { this.thanhTien = thanhTien; }
}
