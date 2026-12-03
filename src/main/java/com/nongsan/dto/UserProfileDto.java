package com.nongsan.dto;

public record UserProfileDto(
        String hoTen,
        String soDienThoai,
        String email,
        String diaChi,
        Integer vaiTro,
        String tenVuon,
        String cccd,
        String nganHang,
        String soTaiKhoan,
        String avatarUrl
) {
}
