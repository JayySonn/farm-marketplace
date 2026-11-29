package com.nongsan.service;

import com.nongsan.entity.NguoiDung;
import com.nongsan.entity.SellerApprovalStatus;
import com.nongsan.entity.ThongBao;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.repository.ThongBaoRepository;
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
    private NguoiDungRepository userRepository;
    private ThongBaoRepository notificationRepository;

    @BeforeEach
    void setUp() {
        adminService = new AdminService();
        userRepository = mock(NguoiDungRepository.class);
        notificationRepository = mock(ThongBaoRepository.class);
        ReflectionTestUtils.setField(adminService, "nguoiDungRepository", userRepository);
        ReflectionTestUtils.setField(adminService, "thongBaoRepository", notificationRepository);
    }

    @Test
    void approvingPendingSellerEnablesAccountAndSendsNotification() {
        NguoiDung seller = pendingSeller();
        when(userRepository.findById(12)).thenReturn(Optional.of(seller));

        adminService.approveSellerAccount(12);

        assertEquals(SellerApprovalStatus.APPROVED, seller.getSellerApprovalStatus());
        verify(userRepository).save(seller);
        verify(notificationRepository).save(any(ThongBao.class));
    }

    @Test
    void rejectingPendingSellerDoesNotGrantSellingAccess() {
        NguoiDung seller = pendingSeller();
        when(userRepository.findById(12)).thenReturn(Optional.of(seller));

        adminService.rejectSellerAccount(12);

        assertEquals(SellerApprovalStatus.REJECTED, seller.getSellerApprovalStatus());
        verify(userRepository).save(seller);
    }

    @Test
    void assigningSellerRoleRequiresApproval() {
        NguoiDung user = new NguoiDung();
        user.setVaiTro(3);
        user.setSellerApprovalStatus(SellerApprovalStatus.APPROVED);
        when(userRepository.findById(12)).thenReturn(Optional.of(user));

        adminService.changeUserRole(12, 2);

        assertEquals(SellerApprovalStatus.PENDING, user.getSellerApprovalStatus());
        verify(userRepository).save(user);
    }

    private NguoiDung pendingSeller() {
        NguoiDung seller = new NguoiDung();
        seller.setMaND(12);
        seller.setVaiTro(2);
        seller.setSellerApprovalStatus(SellerApprovalStatus.PENDING);
        return seller;
    }
}
