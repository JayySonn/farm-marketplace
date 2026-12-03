package com.nongsan.dto;

public class CheckoutUserDto {
    private final String hoTen;
    private final String soDienThoai;
    private final String diaChi;

    public CheckoutUserDto(String hoTen, String soDienThoai, String diaChi) {
        this.hoTen = hoTen;
        this.soDienThoai = soDienThoai;
        this.diaChi = diaChi;
    }

    public String getHoTen() { return hoTen; }
    public String getSoDienThoai() { return soDienThoai; }
    public String getDiaChi() { return diaChi; }
}
