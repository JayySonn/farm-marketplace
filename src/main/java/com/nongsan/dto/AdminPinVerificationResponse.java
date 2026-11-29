package com.nongsan.dto;

public record AdminPinVerificationResponse(
        boolean success,
        boolean locked,
        long remainingSeconds,
        int attemptsLeft,
        String message
) {
}
