package com.nongsan.controller.web;

import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import com.nongsan.service.EmailService;
import org.junit.jupiter.api.Test;
import org.springframework.mock.web.MockHttpServletRequest;
import org.springframework.ui.ExtendedModelMap;

import java.util.Optional;

import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.mockito.ArgumentMatchers.any;
import static org.mockito.ArgumentMatchers.anyString;
import static org.mockito.ArgumentMatchers.eq;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.test.util.ReflectionTestUtils;

class PasswordResetControllerSecurityTest {

    @Test
    void resetLinkIsOnlySentToEmailAndNeverAddedToResponseModel() {
        NguoiDungRepository users = mock(NguoiDungRepository.class);
        EmailService emailService = mock(EmailService.class);
        NguoiDung user = new NguoiDung();
        user.setEmail("buyer@example.com");
        when(users.findByEmail("buyer@example.com")).thenReturn(Optional.of(user));
        when(users.save(any(NguoiDung.class))).thenAnswer(invocation -> invocation.getArgument(0));

        PasswordResetController controller = new PasswordResetController();
        ReflectionTestUtils.setField(controller, "nguoiDungRepository", users);
        ReflectionTestUtils.setField(controller, "emailService", emailService);
        ReflectionTestUtils.setField(controller, "passwordEncoder", mock(PasswordEncoder.class));
        MockHttpServletRequest request = new MockHttpServletRequest();
        ExtendedModelMap model = new ExtendedModelMap();

        String view = controller.processForgotPassword("buyer@example.com", request, model);

        assertTrue("auth/quen-mat-khau".equals(view));
        assertFalse(model.containsAttribute("directLink"));
        assertTrue(model.getAttribute("success").toString().contains("Vui lòng kiểm tra email"));
        verify(emailService).sendPasswordResetEmail(eq("buyer@example.com"), anyString());
    }
}
