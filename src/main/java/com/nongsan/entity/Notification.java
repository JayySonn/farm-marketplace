package com.nongsan.entity;

import jakarta.persistence.*;
import java.time.LocalDateTime;

@Entity
@Table(name = "thongbao")
public class Notification {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaTB")
    private Integer maTB;

    @Column(name = "MaND", nullable = false)
    private Integer maND;

    @Column(name = "TieuDe", nullable = false, length = 255)
    private String tieuDe;

    @Column(name = "NoiDung", nullable = false, columnDefinition = "TEXT")
    private String noiDung;

    @Column(name = "LoaiTB", length = 50)
    private String loaiTB = "info";

    @Column(name = "TrangThaiDoc")
    private Integer trangThaiDoc = 0;

    @Column(name = "NgayTao")
    private LocalDateTime ngayTao;

    @Column(name = "LienKet", length = 255)
    private String lienKet;

    @PrePersist
    protected void onCreate() {
        if (ngayTao == null) ngayTao = LocalDateTime.now();
    }

    public Integer getMaTB() { return maTB; }
    public void setMaTB(Integer maTB) { this.maTB = maTB; }
    public Integer getMaND() { return maND; }
    public void setMaND(Integer maND) { this.maND = maND; }
    public String getTieuDe() { return tieuDe; }
    public void setTieuDe(String tieuDe) { this.tieuDe = tieuDe; }
    public String getNoiDung() { return noiDung; }
    public void setNoiDung(String noiDung) { this.noiDung = noiDung; }
    public String getLoaiTB() { return loaiTB; }
    public void setLoaiTB(String loaiTB) { this.loaiTB = loaiTB; }
    public Integer getTrangThaiDoc() { return trangThaiDoc; }
    public void setTrangThaiDoc(Integer trangThaiDoc) { this.trangThaiDoc = trangThaiDoc; }
    public LocalDateTime getNgayTao() { return ngayTao; }
    public void setNgayTao(LocalDateTime ngayTao) { this.ngayTao = ngayTao; }
    public String getLienKet() { return lienKet; }
    public void setLienKet(String lienKet) { this.lienKet = lienKet; }
}
