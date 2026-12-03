package com.nongsan.dto;

import java.math.BigDecimal;

public class ProductSummaryDto {
    private final Integer maNS;
    private final String tenNS;
    private final String anhTrangChu;
    private final BigDecimal giaBan;
    private final Float soLuongTon;
    private final String donViTinh;
    private final String tieuChuan;

    public ProductSummaryDto(
            Integer maNS,
            String tenNS,
            String anhTrangChu,
            BigDecimal giaBan,
            Float soLuongTon,
            String donViTinh,
            String tieuChuan
    ) {
        this.maNS = maNS;
        this.tenNS = tenNS;
        this.anhTrangChu = anhTrangChu;
        this.giaBan = giaBan;
        this.soLuongTon = soLuongTon;
        this.donViTinh = donViTinh;
        this.tieuChuan = tieuChuan;
    }

    public Integer getMaNS() { return maNS; }
    public String getTenNS() { return tenNS; }
    public String getAnhTrangChu() { return anhTrangChu; }
    public BigDecimal getGiaBan() { return giaBan; }
    public Float getSoLuongTon() { return soLuongTon; }
    public String getDonViTinh() { return donViTinh; }
    public String getTieuChuan() { return tieuChuan; }
}
