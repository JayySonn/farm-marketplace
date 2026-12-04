package com.nongsan.dto;

public class CheckoutResultDto {
    private final Integer orderId;
    private final String paymentUrl;

    public CheckoutResultDto(Integer orderId, String paymentUrl) {
        this.orderId = orderId;
        this.paymentUrl = paymentUrl;
    }

    public Integer getOrderId() { return orderId; }
    public String getPaymentUrl() { return paymentUrl; }
}
