package com.nongsan.service;

import com.nongsan.dto.AdminPinVerificationResponse;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;
import org.springframework.test.util.ReflectionTestUtils;

import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;

class AdminProfilePinServiceTest {

    private AdminProfilePinService service;
    private MockHttpSession session;

    @BeforeEach
    void setUp() {
        BCryptPasswordEncoder encoder = new BCryptPasswordEncoder();
        service = new AdminProfilePinService(encoder);
        ReflectionTestUtils.setField(service, "pinHash", encoder.encode("246810"));
        session = new MockHttpSession();
    }

    @Test
    void locksVerificationForTenMinutesAfterThreeIncorrectPins() {
        assertFalse(service.verifyPin(session, "000000").locked());
        assertFalse(service.verifyPin(session, "000000").locked());

        AdminPinVerificationResponse thirdAttempt = service.verifyPin(session, "000000");
        assertTrue(thirdAttempt.locked());
        assertTrue(thirdAttempt.remainingSeconds() >= 599);
        assertTrue(thirdAttempt.remainingSeconds() <= 600);

        AdminPinVerificationResponse duringLockout = service.verifyPin(session, "246810");
        assertFalse(duringLockout.success());
        assertTrue(duringLockout.locked());
        assertFalse(service.hasVerifiedAccess(session));
    }

    @Test
    void correctPinGrantsTemporaryPrivateProfileAccess() {
        AdminPinVerificationResponse result = service.verifyPin(session, "246810");

        assertTrue(result.success());
        assertTrue(service.hasVerifiedAccess(session));
    }
}
