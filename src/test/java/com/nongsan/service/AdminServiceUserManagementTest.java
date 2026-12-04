package com.nongsan.service;

import com.nongsan.entity.AppUser;
import com.nongsan.repository.AppUserRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.never;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

class AdminServiceUserManagementTest {

    private AdminService adminService;
    private AppUserRepository userRepository;

    @BeforeEach
    void setUp() {
        adminService = new AdminService();
        userRepository = mock(AppUserRepository.class);
        ReflectionTestUtils.setField(adminService, "nguoiDungRepository", userRepository);
    }

    @Test
    void softDeleteDisablesNonAdminAccountWithoutDeletingItsRow() {
        AppUser user = new AppUser();
        user.setMaND(12);
        user.setVaiTro(2);
        user.setTrangThai(1);
        when(userRepository.findById(12)).thenReturn(Optional.of(user));

        adminService.softDeleteUser(12);

        assertTrue(user.isDeleted());
        assertEquals(0, user.getTrangThai());
        verify(userRepository).save(user);
        verify(userRepository, never()).deleteById(12);
    }

    @Test
    void refusesToSoftDeleteAdminAccount() {
        AppUser admin = new AppUser();
        admin.setVaiTro(1);
        when(userRepository.findById(1)).thenReturn(Optional.of(admin));

        assertThrows(IllegalArgumentException.class, () -> adminService.softDeleteUser(1));

        assertFalse(admin.isDeleted());
        verify(userRepository, never()).save(admin);
    }
}
