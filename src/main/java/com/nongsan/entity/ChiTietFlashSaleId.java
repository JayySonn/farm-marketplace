package com.nongsan.entity;

import java.io.Serializable;
import java.util.Objects;

public class ChiTietFlashSaleId implements Serializable {
    private Integer maFS;
    private Integer maNS;

    public ChiTietFlashSaleId() {}

    public ChiTietFlashSaleId(Integer maFS, Integer maNS) {
        this.maFS = maFS;
        this.maNS = maNS;
    }

    public Integer getMaFS() { return maFS; }
    public void setMaFS(Integer maFS) { this.maFS = maFS; }

    public Integer getMaNS() { return maNS; }
    public void setMaNS(Integer maNS) { this.maNS = maNS; }

    @Override
    public boolean equals(Object o) {
        if (this == o) return true;
        if (!(o instanceof ChiTietFlashSaleId that)) return false;
        return Objects.equals(maFS, that.maFS) && Objects.equals(maNS, that.maNS);
    }

    @Override
    public int hashCode() {
        return Objects.hash(maFS, maNS);
    }
}
