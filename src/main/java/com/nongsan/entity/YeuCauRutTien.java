package com.nongsan.entity;

import jakarta.persistence.*;
import java.time.LocalDateTime;

@Entity
@Table(name = "yeucauruttien")
public class YeuCauRutTien {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaYC")
    private Integer maYC;

    @Column(name = "MaND", nullable = false)
    private Integer maND;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaND", insertable = false, updatable = false)
    private NguoiDung nguoiDung;

    @Column(name = "SoTien", nullable = false)
    private Integer soTien;

    @Column(name = "TrangThai")
    private Integer trangThai = 0; // 0: Chờ duyệt, 1: Thành công, 2: Từ chối

    @Column(name = "NgayYeuCau")
    private LocalDateTime ngayYeuCau;

    @Column(name = "NgayXuLy")
    private LocalDateTime ngayXuLy;

    @Column(name = "GhiChu", columnDefinition = "TEXT")
    private String ghiChu;

    public Integer getMaYC() { return maYC; }
    public void setMaYC(Integer maYC) { this.maYC = maYC; }

    public Integer getMaND() { return maND; }
    public void setMaND(Integer maND) { this.maND = maND; }

    public NguoiDung getNguoiDung() { return nguoiDung; }
    public void setNguoiDung(NguoiDung nguoiDung) { this.nguoiDung = nguoiDung; }

    public Integer getSoTien() { return soTien; }
    public void setSoTien(Integer soTien) { this.soTien = soTien; }

    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer trangThai) { this.trangThai = trangThai; }

    public LocalDateTime getNgayYeuCau() { return ngayYeuCau; }
    public void setNgayYeuCau(LocalDateTime ngayYeuCau) { this.ngayYeuCau = ngayYeuCau; }

    public LocalDateTime getNgayXuLy() { return ngayXuLy; }
    public void setNgayXuLy(LocalDateTime ngayXuLy) { this.ngayXuLy = ngayXuLy; }

    public String getGhiChu() { return ghiChu; }
    public void setGhiChu(String ghiChu) { this.ghiChu = ghiChu; }
}
