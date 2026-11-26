package com.nongsan.entity;

import jakarta.persistence.*;
import java.time.LocalDateTime;

@Entity
@Table(name = "danhgia")
public class DanhGia {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    @Column(name = "MaDG")
    private Integer maDG;

    @Column(name = "MaDH", nullable = false)
    private Integer maDH;

    @Column(name = "MaNS", nullable = false)
    private Integer maNS;

    @Column(name = "MaNguoiMua", nullable = false)
    private Integer maNguoiMua;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "MaNguoiMua", insertable = false, updatable = false)
    private NguoiDung nguoiMua;

    @Column(name = "SoSao")
    private Integer soSao = 5;

    @Column(name = "NoiDung", columnDefinition = "TEXT")
    private String noiDung;

    @Column(name = "NgayDG")
    private LocalDateTime ngayDG;

    @PrePersist
    protected void onCreate() {
        if (ngayDG == null) ngayDG = LocalDateTime.now();
    }

    public Integer getMaDG() { return maDG; }
    public void setMaDG(Integer maDG) { this.maDG = maDG; }
    public Integer getMaDH() { return maDH; }
    public void setMaDH(Integer maDH) { this.maDH = maDH; }
    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }
    public Integer getMaNguoiMua() { return maNguoiMua; }
    public void setMaNguoiMua(Integer maNguoiMua) { this.maNguoiMua = maNguoiMua; }
    public NguoiDung getNguoiMua() { return nguoiMua; }
    public void setNguoiMua(NguoiDung nguoiMua) { this.nguoiMua = nguoiMua; }
    public Integer getSoSao() { return soSao; }
    public void setSoSao(Integer soSao) { this.soSao = soSao; }
    public String getNoiDung() { return noiDung; }
    public void setNoiDung(String noiDung) { this.noiDung = noiDung; }
    public LocalDateTime getNgayDG() { return ngayDG; }
    public void setNgayDG(LocalDateTime ngayDG) { this.ngayDG = ngayDG; }
}
