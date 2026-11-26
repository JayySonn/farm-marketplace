package com.nongsan.entity;

import jakarta.persistence.*;
import java.math.BigDecimal;

@Entity
@Table(name = "nongsan")
public class NongSan {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaNS")
    private Integer maNS;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaNongDan", nullable = false)
    private NguoiDung nongDan;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaDM", nullable = false)
    private DanhMuc danhMuc;

    @Column(name = "TenNS", nullable = false, length = 150)
    private String tenNS;

    @Column(name = "GiaBan", nullable = false, precision = 15, scale = 2)
    private BigDecimal giaBan;

    @Column(name = "DonViTinh", nullable = false, length = 20)
    private String donViTinh;

    @Column(name = "SoLuongTon")
    private Float soLuongTon = 0f;

    @Column(name = "MoTa", columnDefinition = "TEXT")
    private String moTa;

    @Column(name = "TieuChuan", length = 50)
    private String tieuChuan;

    @Column(name = "HinhAnh", length = 255)
    private String hinhAnh;

    @Column(name = "AnhTrangChu", length = 255)
    private String anhTrangChu;

    @Column(name = "TrangThaiDuyet")
    private Integer trangThaiDuyet = 0;

    // --- Getters & Setters ---
    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }
    public NguoiDung getNongDan() { return nongDan; }
    public void setNongDan(NguoiDung nongDan) { this.nongDan = nongDan; }
    public DanhMuc getDanhMuc() { return danhMuc; }
    public void setDanhMuc(DanhMuc danhMuc) { this.danhMuc = danhMuc; }
    public String getTenNS() { return tenNS; }
    public void setTenNS(String tenNS) { this.tenNS = tenNS; }
    public BigDecimal getGiaBan() { return giaBan; }
    public void setGiaBan(BigDecimal giaBan) { this.giaBan = giaBan; }
    public String getDonViTinh() { return donViTinh; }
    public void setDonViTinh(String donViTinh) { this.donViTinh = donViTinh; }
    public Float getSoLuongTon() { return soLuongTon; }
    public void setSoLuongTon(Float soLuongTon) { this.soLuongTon = soLuongTon; }
    public String getMoTa() { return moTa; }
    public void setMoTa(String moTa) { this.moTa = moTa; }
    public String getTieuChuan() { return tieuChuan; }
    public void setTieuChuan(String tieuChuan) { this.tieuChuan = tieuChuan; }
    public String getHinhAnh() { return hinhAnh; }
    public void setHinhAnh(String hinhAnh) { this.hinhAnh = hinhAnh; }
    public String getAnhTrangChu() {
        String img = (anhTrangChu != null && !anhTrangChu.trim().isEmpty()) ? anhTrangChu : hinhAnh;
        if (img != null && !img.trim().isEmpty()) {
            img = img.trim();
            if (img.startsWith("http://") || img.startsWith("https://")) {
                return img;
            }
            if (!img.startsWith("/")) {
                img = "/" + img;
            }
            if (img.startsWith("/uploads/uploads/")) {
                img = img.replace("/uploads/uploads/", "/uploads/");
            }
            return img;
        }
        return "https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=500&auto=format&fit=crop";
    }
    public String getDisplayImage() {
        return getAnhTrangChu();
    }
    public void setAnhTrangChu(String anhTrangChu) { this.anhTrangChu = anhTrangChu; }
    public Integer getTrangThaiDuyet() { return trangThaiDuyet; }
    public void setTrangThaiDuyet(Integer trangThaiDuyet) { this.trangThaiDuyet = trangThaiDuyet; }
}
