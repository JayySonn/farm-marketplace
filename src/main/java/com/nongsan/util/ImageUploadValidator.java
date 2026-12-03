package com.nongsan.util;

import org.springframework.web.multipart.MultipartFile;

import java.io.IOException;

public final class ImageUploadValidator {

    private ImageUploadValidator() {}

    public static String detectAllowedExtension(MultipartFile file) {
        byte[] content;
        try {
            content = file.getBytes();
        } catch (IOException e) {
            throw new IllegalArgumentException("Không thể đọc nội dung ảnh đã tải lên.", e);
        }

        if (hasPrefix(content, 0xFF, 0xD8, 0xFF)) {
            return ".jpg";
        }
        if (hasPrefix(content, 0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A)) {
            return ".png";
        }
        if (content.length >= 12
                && content[0] == 'R' && content[1] == 'I' && content[2] == 'F' && content[3] == 'F'
                && content[8] == 'W' && content[9] == 'E' && content[10] == 'B' && content[11] == 'P') {
            return ".webp";
        }

        throw new IllegalArgumentException("Chỉ chấp nhận nội dung ảnh JPG, PNG hoặc WEBP hợp lệ.");
    }

    private static boolean hasPrefix(byte[] content, int... signature) {
        if (content.length < signature.length) {
            return false;
        }
        for (int i = 0; i < signature.length; i++) {
            if ((content[i] & 0xFF) != signature[i]) {
                return false;
            }
        }
        return true;
    }
}
