package com.nongsan.dto;

public class VoucherResponseDto {
    private boolean success;
    private int giam_gia;
    private String thong_bao;

    public VoucherResponseDto() {}

    public VoucherResponseDto(boolean success, int giam_gia, String thong_bao) {
        this.success = success;
        this.giam_gia = giam_gia;
        this.thong_bao = thong_bao;
    }

    public boolean isSuccess() { return success; }
    public void setSuccess(boolean success) { this.success = success; }
    public int getGiam_gia() { return giam_gia; }
    public void setGiam_gia(int giam_gia) { this.giam_gia = giam_gia; }
    public String getThong_bao() { return thong_bao; }
    public void setThong_bao(String thong_bao) { this.thong_bao = thong_bao; }
}
