package com.nongsan.entity;

import jakarta.persistence.*;
import java.time.LocalDateTime;

@Entity
@Table(name = "magiamgia")
public class MaGiamGia {

    @Id
    @Column(name = "MaCode", length = 20)
    private String maCode;

    @Column(name = "PhanTramGiam")
    private Integer phanTramGiam = 0;

    @Column(name = "TienGiamTrucTiep")
    private Integer tienGiamTrucTiep = 0;

    @Column(name = "DonToiThieu")
    private Integer donToiThieu = 0;

    @Column(name = "SoLuong")
    private Integer soLuong = 100;

    @Column(name = "NgayHetHan")
    private LocalDateTime ngayHetHan;

    @Column(name = "TrangThai")
    private Integer trangThai = 1;

    public String getMaCode() { return maCode; }
    public void setMaCode(String maCode) { this.maCode = maCode; }
    public Integer getPhanTramGiam() { return phanTramGiam; }
    public void setPhanTramGiam(Integer v) { this.phanTramGiam = v; }
    public Integer getTienGiamTrucTiep() { return tienGiamTrucTiep; }
    public void setTienGiamTrucTiep(Integer v) { this.tienGiamTrucTiep = v; }
    public Integer getDonToiThieu() { return donToiThieu; }
    public void setDonToiThieu(Integer v) { this.donToiThieu = v; }
    public Integer getSoLuong() { return soLuong; }
    public void setSoLuong(Integer v) { this.soLuong = v; }
    public LocalDateTime getNgayHetHan() { return ngayHetHan; }
    public void setNgayHetHan(LocalDateTime v) { this.ngayHetHan = v; }
    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer v) { this.trangThai = v; }
}
