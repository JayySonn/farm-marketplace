package com.nongsan.util;

import org.junit.jupiter.api.Test;
import org.springframework.mock.web.MockMultipartFile;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;

class ImageUploadValidatorTest {

    @Test
    void detectsImageTypeFromContentInsteadOfFilename() {
        MockMultipartFile file = new MockMultipartFile(
                "image", "spoofed.jpg", "image/jpeg",
                new byte[] {'R', 'I', 'F', 'F', 0, 0, 0, 0, 'W', 'E', 'B', 'P'});

        assertEquals(".webp", ImageUploadValidator.detectAllowedExtension(file));
    }

    @Test
    void rejectsNonImageContentEvenWithImageFilenameAndMimeType() {
        MockMultipartFile file = new MockMultipartFile(
                "image", "fake.png", "image/png", "<html>unsafe</html>".getBytes());

        assertThrows(IllegalArgumentException.class,
                () -> ImageUploadValidator.detectAllowedExtension(file));
    }
}
