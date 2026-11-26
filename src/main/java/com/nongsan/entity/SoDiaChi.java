package com.nongsan.entity;

import jakarta.persistence.*;

@Entity
@Table(name = "sodiachi")
public class SoDiaChi {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaDC")
    private Integer maDC;

    @Column(name = "MaND")
    private Integer maND;

    @Column(name = "HoTenNhan", length = 100)
    private String hoTenNhan;

    @Column(name = "SoDienThoai", length = 15)
    private String soDienThoai;

    @Column(name = "DiaChiChiTiet", columnDefinition = "TEXT")
    private String diaChiChiTiet;

    @Column(name = "TrangThai")
    private Integer trangThai = 0;

    public Integer getMaDC() { return maDC; }
    public void setMaDC(Integer maDC) { this.maDC = maDC; }

    public Integer getMaND() { return maND; }
    public void setMaND(Integer maND) { this.maND = maND; }

    public String getHoTenNhan() { return hoTenNhan; }
    public void setHoTenNhan(String hoTenNhan) { this.hoTenNhan = hoTenNhan; }

    public String getSoDienThoai() { return soDienThoai; }
    public void setSoDienThoai(String soDienThoai) { this.soDienThoai = soDienThoai; }

    public String getDiaChiChiTiet() { return diaChiChiTiet; }
    public void setDiaChiChiTiet(String diaChiChiTiet) { this.diaChiChiTiet = diaChiChiTiet; }

    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer trangThai) { this.trangThai = trangThai; }
}
