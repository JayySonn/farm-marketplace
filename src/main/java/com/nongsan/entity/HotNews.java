package com.nongsan.entity;

import jakarta.persistence.*;

@Entity
@Table(name = "tinhot")
public class HotNews {

    @Id
    @Column(name = "MaTin")
    private Integer maTin = 1;

    @Column(name = "NoiDung", columnDefinition = "TEXT")
    private String noiDung;

    @Column(name = "TrangThai")
    private Integer trangThai = 1;

    public Integer getMaTin() { return maTin; }
    public void setMaTin(Integer maTin) { this.maTin = maTin; }
    public String getNoiDung() { return noiDung; }
    public void setNoiDung(String noiDung) { this.noiDung = noiDung; }
    public Integer getTrangThai() { return trangThai; }
    public void setTrangThai(Integer trangThai) { this.trangThai = trangThai; }
}
