package com.nongsan.dto;

public record AdminUserPrivateProfileDto(
        Integer userId,
        String fullName,
        String phoneNumber,
        String email,
        String address,
        Integer role,
        String gardenName,
        String identityNumber,
        String identityImageUrl
) {
}
