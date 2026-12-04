package com.nongsan.dto;

public class LoginDto {
    private String taiKhoan;
    private String matKhau;

    public String getTaiKhoan() { return taiKhoan; }
    public void setTaiKhoan(String taiKhoan) { this.taiKhoan = taiKhoan; }
    public void setTai_khoan(String tai_khoan) { this.taiKhoan = tai_khoan; }
    public void setSoDienThoai(String soDienThoai) { this.taiKhoan = soDienThoai; }
    public void setSo_dien_thoai(String so_dien_thoai) { this.taiKhoan = so_dien_thoai; }
    public void setEmail(String email) { this.taiKhoan = email; }
    public void setUsername(String username) { this.taiKhoan = username; }

    public String getMatKhau() { return matKhau; }
    public void setMatKhau(String matKhau) { this.matKhau = matKhau; }
    public void setMat_khau(String mat_khau) { this.matKhau = mat_khau; }
}
