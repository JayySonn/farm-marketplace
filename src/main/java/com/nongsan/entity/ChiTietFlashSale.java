package com.nongsan.entity;

import jakarta.persistence.*;

@Entity
@Table(name = "chitietflashsale")
@IdClass(ChiTietFlashSaleId.class)
public class ChiTietFlashSale {

    @Id
    @Column(name = "MaFS")
    private Integer maFS;

    @Id
    @Column(name = "MaNS")
    private Integer maNS;

    @Column(name = "GiaFlashSale", nullable = false)
    private Integer giaFlashSale;

    @Column(name = "SoLuongKhuyenMai", nullable = false)
    private Integer soLuongKhuyenMai;

    @Column(name = "DaBan")
    private Integer daBan = 0;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaNS", insertable = false, updatable = false)
    private NongSan nongSan;

    public Integer getMaFS() { return maFS; }
    public void setMaFS(Integer maFS) { this.maFS = maFS; }

    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }

    public Integer getGiaFlashSale() { return giaFlashSale; }
    public void setGiaFlashSale(Integer giaFlashSale) { this.giaFlashSale = giaFlashSale; }

    public Integer getSoLuongKhuyenMai() { return soLuongKhuyenMai; }
    public void setSoLuongKhuyenMai(Integer soLuongKhuyenMai) { this.soLuongKhuyenMai = soLuongKhuyenMai; }

    public Integer getDaBan() { return daBan; }
    public void setDaBan(Integer daBan) { this.daBan = daBan; }

    public NongSan getNongSan() { return nongSan; }
    public void setNongSan(NongSan nongSan) { this.nongSan = nongSan; }
}
