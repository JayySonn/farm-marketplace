package com.nongsan.util;

import org.junit.jupiter.api.Test;

import java.time.Duration;
import java.time.LocalDateTime;
import java.time.ZoneId;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertTrue;

class FlashSaleTimeTest {

    @Test
    void nowUsesVietnamLocalTime() {
        LocalDateTime expected = LocalDateTime.now(ZoneId.of("Asia/Ho_Chi_Minh"));

        assertTrue(Duration.between(expected, FlashSaleTime.now()).abs().toMillis() < 1000);
    }

    @Test
    void convertsVietnamLocalTimeToEpochMilliseconds() {
        LocalDateTime localTime = LocalDateTime.of(2026, 12, 3, 16, 4);
        long expected = localTime.atZone(ZoneId.of("Asia/Ho_Chi_Minh"))
                .toInstant()
                .toEpochMilli();

        assertEquals(expected, FlashSaleTime.toEpochMilli(localTime));
    }
}
