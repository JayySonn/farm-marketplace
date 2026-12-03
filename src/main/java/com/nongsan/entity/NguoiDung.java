package com.nongsan.entity;

import jakarta.persistence.*;
import org.hibernate.annotations.DynamicUpdate;
import java.math.BigDecimal;
import java.time.LocalDateTime;

@Entity
@Table(name = "nguoidung")
@DynamicUpdate
public class NguoiDung {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaND")
    private Integer maND;

    @Column(name = "HoTen", nullable = false, length = 100)
    private String hoTen;

    @Column(name = "SoDienThoai", length = 20, unique = true)
    private String soDienThoai;

    @Column(name = "Email", length = 100, unique = true)
    private String email;

    @Column(name = "MatKhau", nullable = false, length = 255)
    private String matKhau;

    @Column(name = "DiaChi", length = 255)
    private String diaChi;

    @Column(name = "VaiTro", nullable = false)
    private Integer vaiTro = 3; // 1=Admin, 2=ChuVuon, 3=KhachHang

    @Enumerated(EnumType.STRING)
    @Column(name = "TrangThaiDuyetSeller", nullable = false, length = 20)
    private SellerApprovalStatus sellerApprovalStatus = SellerApprovalStatus.APPROVED;

    @Column(name = "TrangThai", nullable = false)
    private Integer trangThai = 1;

    @Column(name = "IsDeleted", nullable = false)
    private boolean deleted;

    @Column(name = "NgayTao", updatable = false)
    private LocalDateTime ngayTao;

    @Column(name = "TenVuon", length = 255)
    private String tenVuon;

    @Column(name = "CCCD", length = 20)
    private String cccd;

    @Column(name = "AnhMat", length = 255)
    private String anhMat;

    @Column(name = "TokenKhoiPhuc", length = 255)
    private String tokenKhoiPhuc;

    @Column(name = "HanToken")
    private LocalDateTime hanToken;

    @Column(name = "NganHang", length = 100)
    private String nganHang;

    @Column(name = "SoTaiKhoan", length = 50)
    private String soTaiKhoan;

    @Column(name = "SoDuVi", precision = 15, scale = 2)
    private BigDecimal soDuVi = BigDecimal.ZERO;

    @PrePersist
    protected void onCreate() {
        if (ngayTao == null) ngayTao = LocalDateTime.now();
    }

    // --- Getters & Setters ---
    public Integer getMaND() { return maND; }
    public void setMaND(Integer maND) { this.maND = maND; }
    public String getHoTen() { return hoTen; }
    public void setHoTen(String hoTen) { this.hoTen = hoTen; }
    public String getSoDienThoai() { return soDienThoai; }
    public void setSoDienThoai(String soDienThoai) { this.soDienThoai = soDienThoai; }
    public String getEmail() { return email; }
    public void setEmail(String email) { this.email = email; }
    public String getMatKhau() { return matKhau; }
    public void setMatKhau(String matKhau) { this.matKhau = matKhau; }
    public String getDiaChi() { return diaChi; }
    public void setDiaChi(String diaChi) { this.diaChi = diaChi; }
    public Integer getVaiTro() { return vaiTro; }
    public void setVaiTro(Integer vaiTro) { this.vaiTro = vaiTro; }
    public SellerApprovalStatus getSellerApprovalStatus() { return sellerApprovalStatus; }
    public void setSellerApprovalStatus(SellerApprovalStatus sellerApprovalStatus) {
        this.sellerApprovalStatus = sellerApprovalStatus;
    }
    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer trangThai) { this.trangThai = trangThai; }
    public boolean isDeleted() { return deleted; }
    public void setDeleted(boolean deleted) { this.deleted = deleted; }
    public LocalDateTime getNgayTao() { return ngayTao; }
    public void setNgayTao(LocalDateTime ngayTao) { this.ngayTao = ngayTao; }
    public String getTenVuon() { return tenVuon; }
    public void setTenVuon(String tenVuon) { this.tenVuon = tenVuon; }
    public String getCccd() { return cccd; }
    public void setCccd(String cccd) { this.cccd = cccd; }
    public String getAnhMat() {
        if (anhMat != null && !anhMat.trim().isEmpty()) {
            String img = anhMat.trim().replace("\\", "/");
            if (img.startsWith("http://") || img.startsWith("https://")) {
                return img;
            }
            while (img.startsWith("/")) {
                img = img.substring(1);
            }
            if (img.startsWith("uploads/uploads/")) {
                img = img.replace("uploads/uploads/", "uploads/");
            }
            return "/" + img;
        }
        return "/logo.png";
    }
    public String getAvatarUrl() {
        return getAnhMat();
    }
    public void setAnhMat(String anhMat) { this.anhMat = anhMat; }
    public String getTokenKhoiPhuc() { return tokenKhoiPhuc; }
    public void setTokenKhoiPhuc(String tokenKhoiPhuc) { this.tokenKhoiPhuc = tokenKhoiPhuc; }
    public LocalDateTime getHanToken() { return hanToken; }
    public void setHanToken(LocalDateTime hanToken) { this.hanToken = hanToken; }
    public String getNganHang() { return nganHang; }
    public void setNganHang(String nganHang) { this.nganHang = nganHang; }
    public String getSoTaiKhoan() { return soTaiKhoan; }
    public void setSoTaiKhoan(String soTaiKhoan) { this.soTaiKhoan = soTaiKhoan; }
    public BigDecimal getSoDuVi() { return soDuVi; }
    public void setSoDuVi(BigDecimal soDuVi) { this.soDuVi = soDuVi; }
}
