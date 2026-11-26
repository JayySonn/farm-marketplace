package com.nongsan.dto;

import org.springframework.web.multipart.MultipartFile;

public class RegisterDto {
    private String hoTen;
    private String email;
    private String sdt;
    private String matKhau;
    private String xacNhanMk;
    private Integer vaiTro = 3; // 2=Chủ Vườn, 3=Khách Hàng

    // Chủ Vườn fields
    private String tenVuon;
    private String diaChi;
    private String cccd;
    private MultipartFile anhMat;

    public String getHoTen() { return hoTen; }
    public void setHoTen(String hoTen) { this.hoTen = hoTen; }
    public void setHo_ten(String ho_ten) { this.hoTen = ho_ten; }

    public String getEmail() { return email; }
    public void setEmail(String email) { this.email = email; }

    public String getSdt() { return sdt; }
    public void setSdt(String sdt) { this.sdt = sdt; }
    public void setSo_dien_thoai(String so_dien_thoai) { this.sdt = so_dien_thoai; }

    public String getMatKhau() { return matKhau; }
    public void setMatKhau(String matKhau) { this.matKhau = matKhau; }
    public void setMat_khau(String mat_khau) { this.matKhau = mat_khau; }

    public String getXacNhanMk() { return xacNhanMk; }
    public void setXacNhanMk(String xacNhanMk) { this.xacNhanMk = xacNhanMk; }
    public void setXac_nhan_mk(String xac_nhan_mk) { this.xacNhanMk = xac_nhan_mk; }

    public Integer getVaiTro() { return vaiTro; }
    public void setVaiTro(Integer vaiTro) { this.vaiTro = vaiTro; }
    public void setVai_tro(Integer vai_tro) { this.vaiTro = vai_tro; }

    public String getTenVuon() { return tenVuon; }
    public void setTenVuon(String tenVuon) { this.tenVuon = tenVuon; }
    public void setTen_vuon(String ten_vuon) { this.tenVuon = ten_vuon; }

    public String getDiaChi() { return diaChi; }
    public void setDiaChi(String diaChi) { this.diaChi = diaChi; }
    public void setDia_chi(String dia_chi) { this.diaChi = dia_chi; }

    public String getCccd() { return cccd; }
    public void setCccd(String cccd) { this.cccd = cccd; }

    public MultipartFile getAnhMat() { return anhMat; }
    public void setAnhMat(MultipartFile anhMat) { this.anhMat = anhMat; }
    public void setAnh_mat(MultipartFile anh_mat) { this.anhMat = anh_mat; }
}
