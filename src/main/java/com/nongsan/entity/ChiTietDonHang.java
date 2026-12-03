package com.nongsan.entity;

import jakarta.persistence.*;
import java.math.BigDecimal;

@Entity
@Table(name = "chitietdonhang")
@IdClass(ChiTietDonHangId.class)
public class ChiTietDonHang {

    @Id
    @Column(name = "MaDH")
    private Integer maDH;

    @Id
    @Column(name = "MaNS")
    private Integer maNS;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaNS", insertable = false, updatable = false)
    private NongSan nongSan;

    @Column(name = "SoLuong", nullable = false)
    private Float soLuong;

    @Column(name = "DonGia", nullable = false, precision = 15, scale = 2)
    private BigDecimal donGia;

    @Column(name = "TienSànBù")
    private Integer tienSanBu = 0;

    @Column(name = "WalletCredited", nullable = false)
    private boolean walletCredited;

    public Integer getMaDH() { return maDH; }
    public void setMaDH(Integer maDH) { this.maDH = maDH; }
    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }
    public Float getSoLuong() { return soLuong; }
    public void setSoLuong(Float soLuong) { this.soLuong = soLuong; }
    public BigDecimal getDonGia() { return donGia; }
    public void setDonGia(BigDecimal donGia) { this.donGia = donGia; }
    public Integer getTienSanBu() { return tienSanBu; }
    public void setTienSanBu(Integer tienSanBu) { this.tienSanBu = tienSanBu; }
    public boolean isWalletCredited() { return walletCredited; }
    public void setWalletCredited(boolean walletCredited) { this.walletCredited = walletCredited; }
    public NongSan getNongSan() { return nongSan; }
    public void setNongSan(NongSan nongSan) { this.nongSan = nongSan; }
}
