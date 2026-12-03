package com.nongsan.util;

import org.junit.jupiter.api.Test;

import java.time.Duration;
import java.time.LocalDateTime;
import java.time.ZoneId;

import static org.junit.jupiter.api.Assertions.assertTrue;

class FlashSaleTimeTest {

    @Test
    void nowUsesVietnamLocalTime() {
        LocalDateTime expected = LocalDateTime.now(ZoneId.of("Asia/Ho_Chi_Minh"));

        assertTrue(Duration.between(expected, FlashSaleTime.now()).abs().toMillis() < 1000);
    }
}
