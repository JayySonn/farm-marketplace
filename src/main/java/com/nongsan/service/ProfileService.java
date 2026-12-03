package com.nongsan.service;

import com.nongsan.dto.UserProfileDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.util.ImageUploadValidator;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.Optional;
import java.util.Objects;

@Service
public class ProfileService {

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Value("${app.upload-dir:/app/storage/uploads}")
    private String uploadDir;

    public Optional<UserProfileDto> getUserProfile(Integer userId) {
        return nguoiDungRepository.findById(userId).map(user -> new UserProfileDto(
                user.getHoTen(),
                user.getSoDienThoai(),
                user.getEmail(),
                user.getDiaChi(),
                user.getVaiTro(),
                user.getTenVuon(),
                user.getCccd(),
                user.getNganHang(),
                user.getSoTaiKhoan(),
                user.getAvatarUrl()
        ));
    }

    @Transactional
    public void updateUserProfile(Integer userId, String hoTen, String sdt, String email,
                                  String diaChi, String tenVuon, String cccd, String nganHang,
                                  String soTaiKhoan, MultipartFile anhMat) {
        NguoiDung user = nguoiDungRepository.findById(userId)
                .orElseThrow(() -> new IllegalArgumentException("Người dùng không tồn tại!"));

        if (hoTen != null) user.setHoTen(hoTen.trim());
        if (sdt != null) user.setSoDienThoai(sdt.trim());
        if (email != null) {
            String normalizedEmail = email.trim();
            if (!Objects.equals(normalizedEmail, user.getEmail())) {
                if (nguoiDungRepository.existsByEmailAndMaNDNot(normalizedEmail, userId)) {
                    throw new IllegalArgumentException("Email này đã được đăng ký trên hệ thống!");
                }
                user.setEmail(normalizedEmail);
            }
        }
        if (diaChi != null) user.setDiaChi(diaChi.trim());
        if (tenVuon != null) user.setTenVuon(tenVuon.trim());
        if (cccd != null) user.setCccd(cccd.trim());
        if (nganHang != null) user.setNganHang(nganHang.trim());
        if (soTaiKhoan != null) user.setSoTaiKhoan(soTaiKhoan.trim());

        if (anhMat != null && !anhMat.isEmpty()) {
            try {
                Path userUploadPath = Paths.get(uploadDir, "users");
                if (!Files.exists(userUploadPath)) {
                    Files.createDirectories(userUploadPath);
                }
                String ext = ImageUploadValidator.detectAllowedExtension(anhMat);
                String fileName = "cv_" + System.currentTimeMillis() + ext;
                Files.copy(anhMat.getInputStream(), userUploadPath.resolve(fileName));
                user.setAnhMat("uploads/users/" + fileName);
            } catch (IOException e) {
                throw new RuntimeException("Lỗi lưu ảnh: " + e.getMessage());
            }
        }

        nguoiDungRepository.save(user);
    }
}
