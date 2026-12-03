package com.nongsan.service;

import com.nongsan.dto.AuthenticatedUserDto;
import com.nongsan.dto.LoginDto;
import com.nongsan.dto.RegisterDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.util.ImageUploadValidator;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

import java.io.File;
import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.LocalDateTime;
import java.util.Optional;

@Service
public class AuthService {

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private PasswordEncoder passwordEncoder;

    @Value("${app.upload-dir:/app/storage/uploads}")
    private String uploadDir;

    public AuthenticatedUserDto login(LoginDto credentials) {
        if (credentials == null) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin!");
        }
        String taiKhoan = credentials.getTaiKhoan();
        String matKhau = credentials.getMatKhau();
        if (taiKhoan == null || taiKhoan.trim().isEmpty() || matKhau == null || matKhau.isEmpty()) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin!");
        }

        String tk = taiKhoan.trim();
        Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmailOrSoDienThoai(tk, tk);
        if (userOpt.isEmpty()) {
            throw new IllegalArgumentException("Tài khoản không tồn tại trên hệ thống!");
        }

        NguoiDung user = userOpt.get();
        if (user.isDeleted()) {
            throw new IllegalArgumentException("Tài khoản đã bị xóa và không thể đăng nhập.");
        }
        if (user.getVaiTro() == 1) {
            throw new IllegalArgumentException("Tài khoản Quản trị vui lòng đăng nhập tại Cổng Quản Trị!");
        }

        if (user.getTrangThai() != null && user.getTrangThai() == 0) {
            throw new IllegalArgumentException("Tài khoản của bạn đã bị khóa hoặc đang chờ duyệt!");
        }

        if (!verifyPassword(matKhau, user.getMatKhau())) {
            throw new IllegalArgumentException("Mật khẩu không chính xác!");
        }

        return toAuthenticatedUserDto(user);
    }

    public AuthenticatedUserDto adminLogin(LoginDto credentials) {
        if (credentials == null) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin!");
        }
        String email = credentials.getTaiKhoan();
        String matKhau = credentials.getMatKhau();
        if (email == null || email.trim().isEmpty() || matKhau == null || matKhau.isEmpty()) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin!");
        }

        Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmail(email.trim());
        if (userOpt.isEmpty() || userOpt.get().getVaiTro() != 1) {
            throw new IllegalArgumentException("Tài khoản không có quyền Quản trị!");
        }

        NguoiDung admin = userOpt.get();
        if (admin.isDeleted()) {
            throw new IllegalArgumentException("Tài khoản đã bị xóa.");
        }
        if (admin.getTrangThai() != null && admin.getTrangThai() == 0) {
            throw new IllegalArgumentException("Tài khoản Admin đã bị khóa hoặc vô hiệu hóa.");
        }
        if (!verifyPassword(matKhau, admin.getMatKhau())) {
            throw new IllegalArgumentException("Sai mật khẩu Admin!");
        }

        return toAuthenticatedUserDto(admin);
    }

    private AuthenticatedUserDto toAuthenticatedUserDto(NguoiDung user) {
        return new AuthenticatedUserDto(
                user.getMaND(),
                user.getHoTen(),
                user.getVaiTro(),
                user.getSellerApprovalStatus()
        );
    }

    private boolean verifyPassword(String rawPassword, String dbHash) {
        if (rawPassword == null || dbHash == null) return false;
        try {
            if (passwordEncoder.matches(rawPassword, dbHash)) {
                return true;
            }
        } catch (Exception ignored) {}
        
        if (dbHash.startsWith("$2y$")) {
            try {
                String converted = "$2a$" + dbHash.substring(4);
                if (passwordEncoder.matches(rawPassword, converted)) {
                    return true;
                }
            } catch (Exception ignored) {}
        }
        return false;
    }

    @Transactional
    public AuthenticatedUserDto register(RegisterDto dto) {
        if (dto == null) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin cơ bản!");
        }
        if (dto.getHoTen() == null || dto.getHoTen().trim().isEmpty()
                || dto.getEmail() == null || dto.getEmail().trim().isEmpty()
                || dto.getSdt() == null || dto.getSdt().trim().isEmpty()
                || dto.getMatKhau() == null || dto.getMatKhau().isEmpty()) {
            throw new IllegalArgumentException("Vui lòng nhập đầy đủ thông tin cơ bản!");
        }

        if (!dto.getMatKhau().equals(dto.getXacNhanMk())) {
            throw new IllegalArgumentException("Mật khẩu xác nhận không khớp!");
        }

        String email = dto.getEmail().trim();
        String sdt = dto.getSdt().trim();

        if (nguoiDungRepository.existsByEmail(email)) {
            throw new IllegalArgumentException("Email này đã được đăng ký trên hệ thống!");
        }
        if (nguoiDungRepository.existsBySoDienThoai(sdt)) {
            throw new IllegalArgumentException("Số điện thoại này đã được đăng ký trên hệ thống!");
        }

        NguoiDung user = new NguoiDung();
        user.setHoTen(dto.getHoTen().trim());
        user.setEmail(email);
        user.setSoDienThoai(sdt);
        user.setMatKhau(passwordEncoder.encode(dto.getMatKhau()));
        // Public registration may select Buyer or Farmer only. Privileged roles are
        // never assigned from client-submitted data.
        Integer requestedRole = dto.getVaiTro();
        Integer safeRole = Integer.valueOf(2).equals(requestedRole) ? 2 : 3;
        user.setVaiTro(safeRole);
        user.setSellerApprovalStatus(Integer.valueOf(2).equals(safeRole)
                ? SellerApprovalStatus.PENDING : SellerApprovalStatus.APPROVED);
        user.setNgayTao(LocalDateTime.now());

        // Nếu là Chủ Vườn (VaiTro = 2)
        if (Integer.valueOf(2).equals(safeRole)) {
            user.setTenVuon(dto.getTenVuon());
            user.setDiaChi(dto.getDiaChi());
            user.setCccd(dto.getCccd());
            user.setTrangThai(1);

            // Xử lý upload ảnh mặt / CCCD
            MultipartFile file = dto.getAnhMat();
            if (file != null && !file.isEmpty()) {
                String ext = ImageUploadValidator.detectAllowedExtension(file);

                try {
                    String subDir = "uploads/users/";
                    Path uploadPath = Paths.get(uploadDir, "users");
                    if (!Files.exists(uploadPath)) {
                        Files.createDirectories(uploadPath);
                    }
                    String fileName = "cv_" + System.currentTimeMillis() + ext;
                    Path filePath = uploadPath.resolve(fileName);
                    Files.copy(file.getInputStream(), filePath);
                    user.setAnhMat(subDir + fileName);
                } catch (IOException e) {
                    throw new RuntimeException("Lỗi lưu file ảnh mặt: " + e.getMessage());
                }
            }
        } else {
            user.setTrangThai(1); // Hoạt động ngay
        }

        return toAuthenticatedUserDto(nguoiDungRepository.save(user));
    }
}
