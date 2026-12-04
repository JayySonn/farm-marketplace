package com.nongsan.entity;

import jakarta.persistence.*;
import java.time.LocalDateTime;

@Entity
@Table(name = "flashsale")
public class FlashSale {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaFS")
    private Integer maFS;

    @Column(name = "TenChuongTrinh", nullable = false, length = 100)
    private String tenChuongTrinh;

    @Column(name = "ThoiGianBatDau", nullable = false)
    private LocalDateTime thoiGianBatDau;

    @Column(name = "ThoiGianKetThuc", nullable = false)
    private LocalDateTime thoiGianKetThuc;

    @Column(name = "TrangThai")
    private Integer trangThai = 1;

    public Integer getMaFS() { return maFS; }
    public void setMaFS(Integer maFS) { this.maFS = maFS; }
    public String getTenChuongTrinh() { return tenChuongTrinh; }
    public void setTenChuongTrinh(String v) { this.tenChuongTrinh = v; }
    public LocalDateTime getThoiGianBatDau() { return thoiGianBatDau; }
    public void setThoiGianBatDau(LocalDateTime v) { this.thoiGianBatDau = v; }
    public LocalDateTime getThoiGianKetThuc() { return thoiGianKetThuc; }
    public void setThoiGianKetThuc(LocalDateTime v) { this.thoiGianKetThuc = v; }
    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer v) { this.trangThai = v; }
}
