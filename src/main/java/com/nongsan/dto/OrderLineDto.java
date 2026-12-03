package com.nongsan.dto;

import java.math.BigDecimal;

public class OrderLineDto {
    private final Integer maNS;
    private final Float soLuong;
    private final BigDecimal donGia;
    private final ProductSummaryDto nongSan;

    public OrderLineDto(Integer maNS, Float soLuong, BigDecimal donGia, ProductSummaryDto nongSan) {
        this.maNS = maNS;
        this.soLuong = soLuong;
        this.donGia = donGia;
        this.nongSan = nongSan;
    }

    public Integer getMaNS() { return maNS; }
    public Float getSoLuong() { return soLuong; }
    public BigDecimal getDonGia() { return donGia; }
    public ProductSummaryDto getNongSan() { return nongSan; }
}
