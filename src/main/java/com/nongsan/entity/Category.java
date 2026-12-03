package com.nongsan.entity;

import jakarta.persistence.*;
import java.math.BigDecimal;

@Entity
@Table(name = "danhmuc")
public class Category {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaDM")
    private Integer maDM;

    @Column(name = "TenDM", nullable = false, length = 100)
    private String tenDM;

    @Column(name = "HinhAnh", length = 255)
    private String hinhAnh;

    @Column(name = "HoaHong", precision = 5, scale = 2)
    private BigDecimal hoaHong = new BigDecimal("3.00");

    public Integer getMaDM() { return maDM; }
    public void setMaDM(Integer maDM) { this.maDM = maDM; }
    public String getTenDM() { return tenDM; }
    public void setTenDM(String tenDM) { this.tenDM = tenDM; }
    public String getHinhAnh() { return hinhAnh; }
    public void setHinhAnh(String hinhAnh) { this.hinhAnh = hinhAnh; }
    public BigDecimal getHoaHong() { return hoaHong; }
    public void setHoaHong(BigDecimal hoaHong) { this.hoaHong = hoaHong; }
}
