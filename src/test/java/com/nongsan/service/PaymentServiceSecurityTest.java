package com.nongsan.service;

import com.nongsan.entity.DonHang;
import com.nongsan.repository.DonHangRepository;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.springframework.test.util.ReflectionTestUtils;

import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;
import java.math.BigDecimal;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.TreeMap;

import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.when;

class PaymentServiceSecurityTest {

    private static final String HASH_SECRET = "test-hash-secret";
    private PaymentService paymentService;
    private DonHangRepository orders;

    @BeforeEach
    void setUp() {
        paymentService = new PaymentService();
        orders = mock(DonHangRepository.class);
        ReflectionTestUtils.setField(paymentService, "donHangRepository", orders);
        ReflectionTestUtils.setField(paymentService, "vnpTmnCode", "test-merchant");
        ReflectionTestUtils.setField(paymentService, "vnpHashSecret", HASH_SECRET);
        ReflectionTestUtils.setField(paymentService, "vnpUrl", "https://payment.example");
        ReflectionTestUtils.setField(paymentService, "vnpReturnUrl", "http://localhost/vnpay_return");
    }

    @Test
    void paymentUrlUsesStoredOrderAmountAndRequiresOwnership() {
        DonHang order = order();
        when(orders.findById(12)).thenReturn(Optional.of(order));

        String paymentUrl = paymentService.createVnpayPaymentUrl(12, 7, "127.0.0.1").url();

        assertTrue(paymentUrl.contains("vnp_Amount=12345000"));
        assertThrows(IllegalArgumentException.class,
                () -> paymentService.createVnpayPaymentUrl(12, 8, "127.0.0.1"));
    }

    @Test
    void callbackRejectsSignedAmountThatDoesNotMatchOrderTotal() throws Exception {
        DonHang order = order();
        when(orders.findById(12)).thenReturn(Optional.of(order));

        assertFalse(paymentService.processVnpayReturn(signedCallback("12344999")));
        assertTrue(paymentService.processVnpayReturn(signedCallback("12345000")));
    }

    private DonHang order() {
        DonHang order = new DonHang();
        order.setMaDH(12);
        order.setMaNguoiMua(7);
        order.setTongTien(new BigDecimal("123450.00"));
        order.setTrangThai(0);
        order.setTrangThaiThanhToan(0);
        order.setPhuongThucThanhToan("VNPAY");
        return order;
    }

    private Map<String, String> signedCallback(String amount) throws Exception {
        Map<String, String> params = new HashMap<>();
        params.put("vnp_Amount", amount);
        params.put("vnp_ResponseCode", "00");
        params.put("vnp_TxnRef", "12");
        params.put("vnp_TransactionNo", "txn-1");
        params.put("vnp_BankCode", "TEST");
        params.put("vnp_SecureHash", signature(params));
        return params;
    }

    private String signature(Map<String, String> params) throws Exception {
        Map<String, String> sorted = new TreeMap<>(params);
        List<String> fields = sorted.entrySet().stream()
                .map(entry -> entry.getKey() + "="
                        + URLEncoder.encode(entry.getValue(), StandardCharsets.US_ASCII))
                .toList();
        String data = String.join("&", fields);
        Mac mac = Mac.getInstance("HmacSHA512");
        mac.init(new SecretKeySpec(HASH_SECRET.getBytes(StandardCharsets.UTF_8), "HmacSHA512"));
        byte[] bytes = mac.doFinal(data.getBytes(StandardCharsets.UTF_8));
        StringBuilder hash = new StringBuilder(bytes.length * 2);
        for (byte value : bytes) {
            hash.append(String.format("%02x", value & 0xff));
        }
        return hash.toString();
    }
}
