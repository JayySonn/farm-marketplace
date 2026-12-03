package com.nongsan.service;

import com.nongsan.entity.AppUser;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.entity.Notification;
import com.nongsan.repository.AppUserRepository;
import com.nongsan.repository.NotificationRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

class AdminServiceSellerApprovalTest {

    private AdminService adminService;
    private AppUserRepository userRepository;
    private NotificationRepository notificationRepository;

    @BeforeEach
    void setUp() {
        adminService = new AdminService();
        userRepository = mock(AppUserRepository.class);
        notificationRepository = mock(NotificationRepository.class);
        ReflectionTestUtils.setField(adminService, "nguoiDungRepository", userRepository);
        ReflectionTestUtils.setField(adminService, "thongBaoRepository", notificationRepository);
    }

    @Test
    void approvingPendingSellerEnablesAccountAndSendsNotification() {
        AppUser seller = pendingSeller();
        when(userRepository.findById(12)).thenReturn(Optional.of(seller));

        adminService.approveSellerAccount(12);

        assertEquals(SellerApprovalStatus.APPROVED, seller.getSellerApprovalStatus());
        verify(userRepository).save(seller);
        verify(notificationRepository).save(any(Notification.class));
    }

    @Test
    void rejectingPendingSellerDoesNotGrantSellingAccess() {
        AppUser seller = pendingSeller();
        when(userRepository.findById(12)).thenReturn(Optional.of(seller));

        adminService.rejectSellerAccount(12);

        assertEquals(SellerApprovalStatus.REJECTED, seller.getSellerApprovalStatus());
        verify(userRepository).save(seller);
    }

    @Test
    void assigningSellerRoleRequiresApproval() {
        AppUser user = new AppUser();
        user.setVaiTro(3);
        user.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
        when(userRepository.findById(12)).thenReturn(Optional.of(user));

        adminService.changeUserRole(12, 2);

        assertEquals(SellerApprovalStatus.PENDING, user.getSellerApprovalStatus());
        verify(userRepository).save(user);
    }

    private AppUser pendingSeller() {
        AppUser seller = new AppUser();
        seller.setMaND(12);
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
        return seller;
    }
}
