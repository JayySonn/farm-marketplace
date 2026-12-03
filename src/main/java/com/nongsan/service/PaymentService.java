package com.nongsan.service;

import com.nongsan.dto.PaymentUrlDto;
import com.nongsan.entity.DonHang;
import com.nongsan.repository.DonHangRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;
import java.io.UnsupportedEncodingException;
import java.math.BigDecimal;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.*;

@Service
public class PaymentService {

    @Value("${app.vnpay.tmn-code}")
    private String vnpTmnCode;

    @Value("${app.vnpay.hash-secret}")
    private String vnpHashSecret;

    @Value("${app.vnpay.url:https://sandbox.vnpayment.vn/paymentv2/vpcpay.html}")
    private String vnpUrl;

    @Value("${app.vnpay.return-url:http://localhost:8080/vnpay_return}")
    private String vnpReturnUrl;

    @Autowired
    private DonHangRepository donHangRepository;

    public PaymentUrlDto createVnpayPaymentUrl(Integer orderId, Integer customerId, String ipAddress) {
        DonHang order = donHangRepository.findById(orderId)
                .orElseThrow(() -> new IllegalArgumentException("Đơn hàng không tồn tại."));
        if (!order.getMaNguoiMua().equals(customerId)) {
            throw new IllegalArgumentException("Bạn không có quyền thanh toán đơn hàng này.");
        }
        if (!"VNPAY".equalsIgnoreCase(order.getPhuongThucThanhToan())) {
            throw new IllegalArgumentException("Đơn hàng không sử dụng thanh toán VNPay.");
        }
        if (Integer.valueOf(1).equals(order.getTrangThaiThanhToan())
                || !Integer.valueOf(0).equals(order.getTrangThai())) {
            throw new IllegalArgumentException("Đơn hàng không còn ở trạng thái chờ thanh toán.");
        }
        BigDecimal amount = order.getTongTien();
        if (amount == null || amount.signum() <= 0) {
            throw new IllegalArgumentException("Số tiền thanh toán của đơn hàng không hợp lệ.");
        }

        String vnpVersion = "2.1.0";
        String vnpCommand = "pay";
        String vnpTxnRef = String.valueOf(orderId);
        String vnpIpAddr = (ipAddress != null && !ipAddress.isEmpty()) ? ipAddress : "127.0.0.1";

        long vnpAmount = amount.multiply(BigDecimal.valueOf(100)).longValue();

        Map<String, String> vnpParams = new HashMap<>();
        vnpParams.put("vnp_Version", vnpVersion);
        vnpParams.put("vnp_Command", vnpCommand);
        vnpParams.put("vnp_TmnCode", vnpTmnCode);
        vnpParams.put("vnp_Amount", String.valueOf(vnpAmount));
        vnpParams.put("vnp_CurrCode", "VND");
        vnpParams.put("vnp_TxnRef", vnpTxnRef);
        vnpParams.put("vnp_OrderInfo", "Thanh toan don hang Nong San Viet #" + vnpTxnRef);
        vnpParams.put("vnp_OrderType", "billpayment");
        vnpParams.put("vnp_Locale", "vn");
        vnpParams.put("vnp_ReturnUrl", vnpReturnUrl);
        vnpParams.put("vnp_IpAddr", vnpIpAddr);

        Calendar cld = Calendar.getInstance(TimeZone.getTimeZone("Etc/GMT+7"));
        SimpleDateFormat formatter = new SimpleDateFormat("yyyyMMddHHmmss");
        formatter.setTimeZone(TimeZone.getTimeZone("Asia/Ho_Chi_Minh"));
        String vnpCreateDate = formatter.format(cld.getTime());
        vnpParams.put("vnp_CreateDate", vnpCreateDate);

        cld.add(Calendar.MINUTE, 15);
        String vnpExpireDate = formatter.format(cld.getTime());
        vnpParams.put("vnp_ExpireDate", vnpExpireDate);

        List<String> fieldNames = new ArrayList<>(vnpParams.keySet());
        Collections.sort(fieldNames);

        StringBuilder hashData = new StringBuilder();
        StringBuilder query = new StringBuilder();

        for (int i = 0; i < fieldNames.size(); i++) {
            String fieldName = fieldNames.get(i);
            String fieldValue = vnpParams.get(fieldName);
            if ((fieldValue != null) && (fieldValue.length() > 0)) {
                try {
                    hashData.append(fieldName);
                    hashData.append('=');
                    hashData.append(URLEncoder.encode(fieldValue, StandardCharsets.US_ASCII.toString()));

                    query.append(URLEncoder.encode(fieldName, StandardCharsets.US_ASCII.toString()));
                    query.append('=');
                    query.append(URLEncoder.encode(fieldValue, StandardCharsets.US_ASCII.toString()));

                    if (i < fieldNames.size() - 1) {
                        query.append('&');
                        hashData.append('&');
                    }
                } catch (UnsupportedEncodingException e) {
                    throw new RuntimeException(e);
                }
            }
        }

        String queryUrl = query.toString();
        String vnpSecureHash = hmacSHA512(vnpHashSecret, hashData.toString());
        queryUrl += "&vnp_SecureHash=" + vnpSecureHash;

        return new PaymentUrlDto(vnpUrl + "?" + queryUrl);
    }

    @Transactional
    public boolean processVnpayReturn(Map<String, String> requestParams) {
        String vnpSecureHash = requestParams.get("vnp_SecureHash");

        Map<String, String> fields = new HashMap<>();
        for (Map.Entry<String, String> entry : requestParams.entrySet()) {
            if (entry.getKey().startsWith("vnp_") && !entry.getKey().equals("vnp_SecureHash") && !entry.getKey().equals("vnp_SecureHashType")) {
                fields.put(entry.getKey(), entry.getValue());
            }
        }

        List<String> fieldNames = new ArrayList<>(fields.keySet());
        Collections.sort(fieldNames);

        StringBuilder hashData = new StringBuilder();
        for (int i = 0; i < fieldNames.size(); i++) {
            String fieldName = fieldNames.get(i);
            String fieldValue = fields.get(fieldName);
            if ((fieldValue != null) && (fieldValue.length() > 0)) {
                try {
                    hashData.append(fieldName);
                    hashData.append('=');
                    hashData.append(URLEncoder.encode(fieldValue, StandardCharsets.US_ASCII.toString()));
                    if (i < fieldNames.size() - 1) {
                        hashData.append('&');
                    }
                } catch (UnsupportedEncodingException e) {
                    throw new RuntimeException(e);
                }
            }
        }

        String signValue = hmacSHA512(vnpHashSecret, hashData.toString());

        if (vnpSecureHash != null && signValue.equalsIgnoreCase(vnpSecureHash)) {
            String responseCode = requestParams.get("vnp_ResponseCode");
            String orderIdStr = requestParams.get("vnp_TxnRef");
            String transactionNo = requestParams.get("vnp_TransactionNo");
            String bankCode = requestParams.get("vnp_BankCode");
            String amountStr = requestParams.get("vnp_Amount");

            if (!"00".equals(responseCode) || orderIdStr == null || amountStr == null) {
                return false;
            }

            Integer orderId;
            long paidAmount;
            try {
                orderId = Integer.valueOf(orderIdStr);
                paidAmount = Long.parseLong(amountStr);
            } catch (NumberFormatException e) {
                return false;
            }

            Optional<DonHang> donHangOpt = donHangRepository.findById(orderId);
            if (donHangOpt.isEmpty()) {
                return false;
            }

            DonHang dh = donHangOpt.get();
            if (!"VNPAY".equalsIgnoreCase(dh.getPhuongThucThanhToan())
                    || Integer.valueOf(4).equals(dh.getTrangThai())
                    || dh.getTongTien() == null) {
                return false;
            }

            long expectedAmount;
            try {
                expectedAmount = dh.getTongTien().movePointRight(2).longValueExact();
            } catch (ArithmeticException e) {
                return false;
            }
            if (paidAmount != expectedAmount) {
                return false;
            }

            if (Integer.valueOf(1).equals(dh.getTrangThaiThanhToan())) {
                return Objects.equals(dh.getMaGiaoDichVNPay(), transactionNo);
            }
            if (!Integer.valueOf(0).equals(dh.getTrangThai())) {
                return false;
            }

            dh.setTrangThaiThanhToan(1); // Đã thanh toán
            dh.setMaGiaoDichVNPay(transactionNo != null ? transactionNo : "Khong_Ro");
            dh.setNganHangVNPay(bankCode != null ? bankCode : "VNPAY");
            dh.setTrangThai(1); // Chuyển sang đang chuẩn bị hàng
            donHangRepository.save(dh);
            return true;
        }

        return false;
    }

    private String hmacSHA512(String key, String data) {
        try {
            Mac hmac512 = Mac.getInstance("HmacSHA512");
            SecretKeySpec secretKey = new SecretKeySpec(key.getBytes(StandardCharsets.UTF_8), "HmacSHA512");
            hmac512.init(secretKey);
            byte[] bytes = hmac512.doFinal(data.getBytes(StandardCharsets.UTF_8));
            StringBuilder sb = new StringBuilder(bytes.length * 2);
            for (byte b : bytes) {
                sb.append(String.format("%02x", b & 0xff));
            }
            return sb.toString();
        } catch (Exception ex) {
            throw new RuntimeException(ex);
        }
    }
}
