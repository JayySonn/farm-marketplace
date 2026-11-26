package com.nongsan.entity;

import jakarta.persistence.*;
import java.math.BigDecimal;
import java.time.LocalDateTime;

@Entity
@Table(name = "donhang")
public class DonHang {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaDH")
    private Integer maDH;

    @Column(name = "MaNguoiMua", nullable = false)
    private Integer maNguoiMua;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaNguoiMua", insertable = false, updatable = false)
    private NguoiDung nguoiMua;

    @OneToMany(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaDH", insertable = false, updatable = false)
    private java.util.List<ChiTietDonHang> chiTietDonHangs;

    @Column(name = "NgayDat", updatable = false)
    private LocalDateTime ngayDat;

    @Column(name = "TongTien", precision = 15, scale = 2)
    private BigDecimal tongTien = BigDecimal.ZERO;

    @Column(name = "TrangThai")
    private Integer trangThai = 0;

    @Column(name = "PhuongThucThanhToan", nullable = false, length = 50)
    private String phuongThucThanhToan;

    @Column(name = "DiaChiGiaoHang", nullable = false, length = 255)
    private String diaChiGiaoHang;

    @Column(name = "LyDoHuy", columnDefinition = "TEXT")
    private String lyDoHuy;

    @Column(name = "CodeGiamGia", length = 20)
    private String codeGiamGia;

    @Column(name = "SoTienDuocGiam")
    private Integer soTienDuocGiam = 0;

    @Column(name = "MaVanDon_GHN", length = 100)
    private String maVanDonGHN;

    @Column(name = "PhiVanChuyen", precision = 10, scale = 2)
    private BigDecimal phiVanChuyen = BigDecimal.ZERO;

    @Column(name = "TrangThaiThanhToan")
    private Integer trangThaiThanhToan = 0;

    @Column(name = "MaGiaoDich_VNPay", length = 100)
    private String maGiaoDichVNPay;

    @Column(name = "NganHang_VNPay", length = 50)
    private String nganHangVNPay;

    @PrePersist
    protected void onCreate() {
        if (ngayDat == null) ngayDat = LocalDateTime.now();
    }

    // --- Getters & Setters ---
    public Integer getMaDH() { return maDH; }
    public void setMaDH(Integer maDH) { this.maDH = maDH; }
    public Integer getMaNguoiMua() { return maNguoiMua; }
    public void setMaNguoiMua(Integer maNguoiMua) { this.maNguoiMua = maNguoiMua; }
    public NguoiDung getNguoiMua() { return nguoiMua; }
    public void setNguoiMua(NguoiDung nguoiMua) { this.nguoiMua = nguoiMua; }
    public java.util.List<ChiTietDonHang> getChiTietDonHangs() { return chiTietDonHangs; }
    public java.util.List<ChiTietDonHang> getDanhSachChiTiet() { return chiTietDonHangs; }
    public void setChiTietDonHangs(java.util.List<ChiTietDonHang> chiTietDonHangs) { this.chiTietDonHangs = chiTietDonHangs; }
    public LocalDateTime getNgayDat() { return ngayDat; }
    public void setNgayDat(LocalDateTime ngayDat) { this.ngayDat = ngayDat; }
    public BigDecimal getTongTien() { return tongTien; }
    public void setTongTien(BigDecimal tongTien) { this.tongTien = tongTien; }
    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer trangThai) { this.trangThai = trangThai; }
    public String getPhuongThucThanhToan() { return phuongThucThanhToan; }
    public void setPhuongThucThanhToan(String v) { this.phuongThucThanhToan = v; }
    public String getDiaChiGiaoHang() { return diaChiGiaoHang; }
    public void setDiaChiGiaoHang(String v) { this.diaChiGiaoHang = v; }
    public String getLyDoHuy() { return lyDoHuy; }
    public void setLyDoHuy(String v) { this.lyDoHuy = v; }
    public String getCodeGiamGia() { return codeGiamGia; }
    public void setCodeGiamGia(String v) { this.codeGiamGia = v; }
    public Integer getSoTienDuocGiam() { return soTienDuocGiam; }
    public void setSoTienDuocGiam(Integer v) { this.soTienDuocGiam = v; }
    public String getMaVanDonGHN() { return maVanDonGHN; }
    public void setMaVanDonGHN(String v) { this.maVanDonGHN = v; }
    public BigDecimal getPhiVanChuyen() { return phiVanChuyen; }
    public void setPhiVanChuyen(BigDecimal v) { this.phiVanChuyen = v; }
    public Integer getTrangThaiThanhToan() { return trangThaiThanhToan; }
    public void setTrangThaiThanhToan(Integer v) { this.trangThaiThanhToan = v; }
    public String getMaGiaoDichVNPay() { return maGiaoDichVNPay; }
    public void setMaGiaoDichVNPay(String v) { this.maGiaoDichVNPay = v; }
    public String getNganHangVNPay() { return nganHangVNPay; }
    public void setNganHangVNPay(String v) { this.nganHangVNPay = v; }
}
