package com.nongsan.service;

import com.nongsan.dto.RegisterDto;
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

        NguoiDung registered = authService.register(dto);

        assertEquals(3, registered.getVaiTro());
    }

    @Test
    void publicRegistrationAllowsFarmerOnlyForRoleTwo() {
        RegisterDto dto = validDto();
        dto.setVaiTro(2);

        NguoiDung registered = authService.register(dto);

        assertEquals(2, registered.getVaiTro());
        assertEquals(SellerApprovalStatus.PENDING, registered.getSellerApprovalStatus());
    }

    @Test
    void publicCustomerRegistrationIsApprovedByDefault() {
        RegisterDto dto = validDto();
        dto.setVaiTro(3);

        NguoiDung registered = authService.register(dto);

        assertEquals(SellerApprovalStatus.APPROVED, registered.getSellerApprovalStatus());
    }

    @Test
    void deletedAccountCannotLogIn() {
        NguoiDung deletedUser = new NguoiDung();
        deletedUser.setDeleted(true);
        when(repository.findByEmailOrSoDienThoai("deleted@example.com", "deleted@example.com"))
                .thenReturn(Optional.of(deletedUser));

        assertThrows(IllegalArgumentException.class,
                () -> authService.login("deleted@example.com", "password"));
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
}
