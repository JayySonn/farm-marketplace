package com.nongsan.service;

import jakarta.servlet.http.HttpSession;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;

import java.util.HashMap;
import java.util.Map;

import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.mockito.Mockito.mock;

class OrderServiceSecurityTest {

    private OrderService orderService;

    @BeforeEach
    void setUp() {
        orderService = new OrderService();
    }

    @Test
    void rejectsNegativeQuantityInCartUpdate() {
        HttpSession session = mock(HttpSession.class);
        Map<Integer, Float> quantities = new HashMap<>();
        quantities.put(1, -1f);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.updateCart(session, quantities));
    }

    @Test
    void rejectsInfiniteQuantityInCartUpdate() {
        HttpSession session = mock(HttpSession.class);
        Map<Integer, Float> quantities = new HashMap<>();
        quantities.put(1, Float.POSITIVE_INFINITY);

        assertThrows(IllegalArgumentException.class,
                () -> orderService.updateCart(session, quantities));
    }
}
