package com.nongsan.entity;

import java.io.Serializable;
import java.util.Objects;

public class ChiTietDonHangId implements Serializable {
    private Integer maDH;
    private Integer maNS;

    public ChiTietDonHangId() {}
    public ChiTietDonHangId(Integer maDH, Integer maNS) {
        this.maDH = maDH;
        this.maNS = maNS;
    }

    public Integer getMaDH() { return maDH; }
    public void setMaDH(Integer maDH) { this.maDH = maDH; }
    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }

    @Override
    public boolean equals(Object o) {
        if (this == o) return true;
        if (!(o instanceof ChiTietDonHangId that)) return false;
        return Objects.equals(maDH, that.maDH) && Objects.equals(maNS, that.maNS);
    }

    @Override
    public int hashCode() { return Objects.hash(maDH, maNS); }
}
