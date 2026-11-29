package com.nongsan.service;

import com.nongsan.dto.AdminPinVerificationResponse;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;

import java.time.Duration;

@Service
public class AdminProfilePinService {

    private static final String ATTEMPTS_ATTRIBUTE = "admin_profile_pin_attempts";
    private static final String LOCKED_UNTIL_ATTRIBUTE = "admin_profile_pin_locked_until";
    private static final String ACCESS_UNTIL_ATTRIBUTE = "admin_profile_access_until";
    private static final int MAX_ATTEMPTS = 3;
    private static final Duration LOCKOUT_DURATION = Duration.ofMinutes(10);
    private static final Duration ACCESS_DURATION = Duration.ofMinutes(5);

    private final PasswordEncoder passwordEncoder;

    @Value("${app.admin-profile-pin-bcrypt:}")
    private String pinHash;

    public AdminProfilePinService(PasswordEncoder passwordEncoder) {
        this.passwordEncoder = passwordEncoder;
    }

    public AdminPinVerificationResponse verifyPin(HttpSession session, String pin) {
        long now = System.currentTimeMillis();
        Long lockedUntil = getLongAttribute(session, LOCKED_UNTIL_ATTRIBUTE);
        if (lockedUntil != null && lockedUntil > now) {
            return failure(true, secondsRemaining(lockedUntil, now), 0,
                    "Đã khóa xác thực PIN. Vui lòng thử lại sau.");
        }
        if (lockedUntil != null) {
            session.removeAttribute(LOCKED_UNTIL_ATTRIBUTE);
            session.removeAttribute(ATTEMPTS_ATTRIBUTE);
        }

        if (pinHash == null || pinHash.isBlank()) {
            return failure(false, 0, MAX_ATTEMPTS,
                    "PIN hồ sơ riêng tư chưa được cấu hình.");
        }

        if (pin != null && passwordEncoder.matches(pin, pinHash)) {
            session.removeAttribute(ATTEMPTS_ATTRIBUTE);
            session.removeAttribute(LOCKED_UNTIL_ATTRIBUTE);
            session.setAttribute(ACCESS_UNTIL_ATTRIBUTE, now + ACCESS_DURATION.toMillis());
            return new AdminPinVerificationResponse(true, false, 0, MAX_ATTEMPTS,
                    "Xác thực thành công.");
        }

        int attempts = getIntegerAttribute(session, ATTEMPTS_ATTRIBUTE) + 1;
        session.setAttribute(ATTEMPTS_ATTRIBUTE, attempts);
        if (attempts >= MAX_ATTEMPTS) {
            long lockUntil = now + LOCKOUT_DURATION.toMillis();
            session.setAttribute(LOCKED_UNTIL_ATTRIBUTE, lockUntil);
            session.removeAttribute(ACCESS_UNTIL_ATTRIBUTE);
            return failure(true, LOCKOUT_DURATION.toSeconds(), 0,
                    "Sai PIN 3 lần. Tạm khóa xác thực trong 10 phút.");
        }

        return failure(false, 0, MAX_ATTEMPTS - attempts,
                "PIN không chính xác.");
    }

    public boolean hasVerifiedAccess(HttpSession session) {
        Long accessUntil = getLongAttribute(session, ACCESS_UNTIL_ATTRIBUTE);
        if (accessUntil == null) {
            return false;
        }
        if (accessUntil > System.currentTimeMillis()) {
            return true;
        }
        session.removeAttribute(ACCESS_UNTIL_ATTRIBUTE);
        return false;
    }

    private AdminPinVerificationResponse failure(
            boolean locked, long remainingSeconds, int attemptsLeft, String message
    ) {
        return new AdminPinVerificationResponse(false, locked, remainingSeconds, attemptsLeft, message);
    }

    private int getIntegerAttribute(HttpSession session, String name) {
        Object value = session.getAttribute(name);
        return value instanceof Integer attempts ? attempts : 0;
    }

    private Long getLongAttribute(HttpSession session, String name) {
        Object value = session.getAttribute(name);
        return value instanceof Long timestamp ? timestamp : null;
    }

    private long secondsRemaining(long lockedUntil, long now) {
        return Math.max(1, (lockedUntil - now + 999) / 1000);
    }
}
