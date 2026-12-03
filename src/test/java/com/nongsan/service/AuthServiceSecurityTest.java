package com.nongsan.service;

import com.nongsan.dto.RegisterDto;
import com.nongsan.dto.LoginDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class AuthServiceSecurityTest {

    private AuthService authService;
    private NguoiDungRepository repository;

    @BeforeEach
    void setUp() {
        authService = new AuthService();
        repository = mock(NguoiDungRepository.class);
        PasswordEncoder encoder = mock(PasswordEncoder.class);
        when(encoder.encode(any())).thenReturn("encoded-password");
        when(repository.save(any(NguoiDung.class))).thenAnswer(invocation -> invocation.getArgument(0));
        ReflectionTestUtils.setField(authService, "nguoiDungRepository", repository);
        ReflectionTestUtils.setField(authService, "passwordEncoder", encoder);
        ReflectionTestUtils.setField(authService, "uploadDir", "target/test-uploads");
    }

    @Test
    void publicRegistrationIgnoresAdminRole() {
        RegisterDto dto = validDto();
        dto.setVaiTro(1);

        var registered = authService.register(dto);

        assertEquals(3, registered.role());
    }

    @Test
    void publicRegistrationAllowsFarmerOnlyForRoleTwo() {
        RegisterDto dto = validDto();
        dto.setVaiTro(2);

        var registered = authService.register(dto);

        assertEquals(2, registered.role());
        assertEquals(SellerApprovalStatus.PENDING, registered.sellerApprovalStatus());
    }

    @Test
    void publicCustomerRegistrationIsApprovedByDefault() {
        RegisterDto dto = validDto();
        dto.setVaiTro(3);

        var registered = authService.register(dto);

        assertEquals(SellerApprovalStatus.APPROVED, registered.sellerApprovalStatus());
    }

    @Test
    void deletedAccountCannotLogIn() {
        NguoiDung deletedUser = new NguoiDung();
        deletedUser.setDeleted(true);
        when(repository.findByEmailOrSoDienThoai("deleted@example.com", "deleted@example.com"))
                .thenReturn(Optional.of(deletedUser));

        assertThrows(IllegalArgumentException.class,
                () -> authService.login(loginCredentials("deleted@example.com", "password")));
    }

    @Test
    void disabledAdminCannotLogIn() {
        NguoiDung disabledAdmin = new NguoiDung();
        disabledAdmin.setVaiTro(1);
        disabledAdmin.setTrangThai(0);
        when(repository.findByEmail("admin@example.com")).thenReturn(Optional.of(disabledAdmin));

        IllegalArgumentException error = assertThrows(IllegalArgumentException.class,
                () -> authService.adminLogin(loginCredentials("admin@example.com", "password")));

        assertEquals("Tài khoản Admin đã bị khóa hoặc vô hiệu hóa.", error.getMessage());
    }

    private RegisterDto validDto() {
        RegisterDto dto = new RegisterDto();
        dto.setHoTen("Test User");
        dto.setEmail("test@example.com");
        dto.setSdt("0900000000");
        dto.setMatKhau("password");
        dto.setXacNhanMk("password");
        return dto;
    }

    private LoginDto loginCredentials(String username, String password) {
        LoginDto dto = new LoginDto();
        dto.setTaiKhoan(username);
        dto.setMatKhau(password);
        return dto;
    }
}
