package com.nongsan.dto;

public class VoucherRequestDto {
    private String code;
    private Double tong_tien;

    public String getCode() { return code; }
    public void setCode(String code) { this.code = code; }

    public Double getTong_tien() { return tong_tien; }
    public void setTong_tien(Double tong_tien) { this.tong_tien = tong_tien; }

    public void setTongTien(Double tongTien) {
        if (this.tong_tien == null) this.tong_tien = tongTien;
    }

    public void setOrderTotal(Double orderTotal) {
        if (this.tong_tien == null) this.tong_tien = orderTotal;
    }

    public void setTotal(Double total) {
        if (this.tong_tien == null) this.tong_tien = total;
    }
}
