package com.nongsan.dto;

import java.math.BigDecimal;

public class CheckoutDto {
    private String tenNguoiNhan;
    private String sdtNguoiNhan;
    private String diaChi;
    private String pttt; // COD hoặc VNPAY
    private String codeGiamGia;
    private Integer soTienGiam = 0;
    private BigDecimal phiVanChuyen = BigDecimal.ZERO;
    private Integer maNS;
    private Float soLuong;

    public String getTenNguoiNhan() { return tenNguoiNhan; }
    public void setTenNguoiNhan(String tenNguoiNhan) { this.tenNguoiNhan = tenNguoiNhan; }
    public void setTen_nguoi_nhan(String ten_nguoi_nhan) { this.tenNguoiNhan = ten_nguoi_nhan; }

    public String getSdtNguoiNhan() { return sdtNguoiNhan; }
    public void setSdtNguoiNhan(String sdtNguoiNhan) { this.sdtNguoiNhan = sdtNguoiNhan; }
    public void setSdt_nguoi_nhan(String sdt_nguoi_nhan) { this.sdtNguoiNhan = sdt_nguoi_nhan; }

    public String getDiaChi() { return diaChi; }
    public void setDiaChi(String diaChi) { this.diaChi = diaChi; }
    public void setDia_chi(String dia_chi) { this.diaChi = dia_chi; }

    public String getPttt() { return pttt; }
    public void setPttt(String pttt) { this.pttt = pttt; }

    public String getCodeGiamGia() { return codeGiamGia; }
    public void setCodeGiamGia(String codeGiamGia) { this.codeGiamGia = codeGiamGia; }
    public void setMa_giam_gia_hidden(String v) { this.codeGiamGia = v; }

    public Integer getSoTienGiam() { return soTienGiam; }
    public void setSoTienGiam(Integer soTienGiam) { this.soTienGiam = soTienGiam; }
    public void setSo_tien_giam_hidden(Integer v) { this.soTienGiam = v; }

    public BigDecimal getPhiVanChuyen() { return phiVanChuyen; }
    public void setPhiVanChuyen(BigDecimal phiVanChuyen) { this.phiVanChuyen = phiVanChuyen; }

    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }
    public void setMa_ns(Integer ma_ns) { this.maNS = ma_ns; }

    public Float getSoLuong() { return soLuong; }
    public void setSoLuong(Float soLuong) { this.soLuong = soLuong; }
    public void setSo_luong(Float so_luong) { this.soLuong = so_luong; }
}
