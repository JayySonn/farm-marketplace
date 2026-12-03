package com.nongsan.service;

import com.nongsan.dto.UserProfileDto;
import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import org.junit.jupiter.api.Test;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.ArgumentMatchers.same;
import static org.mockito.Mockito.never;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

class ProfileServiceTest {

    @Test
    void profileProjectionContainsOnlyTemplateFields() {
        NguoiDungRepository repository = mock(NguoiDungRepository.class);
        NguoiDung user = new NguoiDung();
        user.setMaND(7);
        user.setHoTen("Nguyen Van A");
        user.setSoDienThoai("0900000000");
        user.setEmail("a@example.com");
        user.setDiaChi("Da Lat");
        user.setVaiTro(3);
        user.setAnhMat("uploads/avatar.png");
        when(repository.findById(7)).thenReturn(Optional.of(user));

        ProfileService service = new ProfileService();
        org.springframework.test.util.ReflectionTestUtils.setField(service, "nguoiDungRepository", repository);

        UserProfileDto profile = service.getUserProfile(7).orElseThrow();

        assertEquals("Nguyen Van A", profile.hoTen());
        assertEquals("0900000000", profile.soDienThoai());
        assertEquals("a@example.com", profile.email());
        assertEquals("/uploads/avatar.png", profile.avatarUrl());
        assertEquals(3, profile.vaiTro());
    }

    @Test
    void unchangedOwnEmailIsNotReassignedDuringProfileUpdate() {
        NguoiDungRepository repository = mock(NguoiDungRepository.class);
        NguoiDung user = new NguoiDung();
        user.setMaND(7);
        user.setEmail("current@example.com");
        when(repository.findById(7)).thenReturn(Optional.of(user));

        ProfileService service = new ProfileService();
        org.springframework.test.util.ReflectionTestUtils.setField(service, "nguoiDungRepository", repository);

        service.updateUserProfile(7, null, null, "current@example.com",
                null, null, null, null, null, null);

        verify(repository).save(same(user));
        verify(repository, never()).existsByEmailAndMaNDNot("current@example.com", 7);
        assertEquals("current@example.com", user.getEmail());
    }

    @Test
    void changedEmailOwnedByAnotherUserIsRejectedBeforeSaving() {
        NguoiDungRepository repository = mock(NguoiDungRepository.class);
        NguoiDung user = new NguoiDung();
        user.setMaND(7);
        user.setEmail("current@example.com");
        when(repository.findById(7)).thenReturn(Optional.of(user));
        when(repository.existsByEmailAndMaNDNot("taken@example.com", 7)).thenReturn(true);

        ProfileService service = new ProfileService();
        org.springframework.test.util.ReflectionTestUtils.setField(service, "nguoiDungRepository", repository);

        assertThrows(IllegalArgumentException.class,
                () -> service.updateUserProfile(7, null, null, "taken@example.com",
                        null, null, null, null, null, null));

        verify(repository, never()).save(user);
        assertEquals("current@example.com", user.getEmail());
    }
}
