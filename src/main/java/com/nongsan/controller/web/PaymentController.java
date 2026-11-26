package com.nongsan.controller.web;

import com.nongsan.entity.DonHang;
import com.nongsan.repository.DonHangRepository;
import com.nongsan.service.PaymentService;
import jakarta.servlet.http.HttpServletRequest;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;

import java.math.BigDecimal;
import java.util.Map;

@Controller
public class PaymentController {

    @Autowired
    private PaymentService paymentService;

    @Autowired
    private DonHangRepository donHangRepository;

    @GetMapping("/vnpay_create_payment")
    public String createPayment(
            @RequestParam("order_id") Integer orderId,
            @RequestParam("amount") BigDecimal amount,
            HttpServletRequest request
    ) {
        String paymentUrl = paymentService.createVnpayPaymentUrl(orderId, amount, request.getRemoteAddr());
        return "redirect:" + paymentUrl;
    }

    @GetMapping({"/vnpay_return", "/vnpay_return.php"})
    public String vnpayReturn(
            @RequestParam Map<String, String> params,
            Model model
    ) {
        boolean success = paymentService.processVnpayReturn(params);
        String orderId = params.get("vnp_TxnRef");
        String transactionNo = params.get("vnp_TransactionNo");
        String bankCode = params.get("vnp_BankCode");
        String amount = params.get("vnp_Amount");

        model.addAttribute("success", success);
        model.addAttribute("orderId", orderId);
        model.addAttribute("transactionNo", transactionNo);
        model.addAttribute("bankCode", bankCode);
        model.addAttribute("amount", amount != null ? Long.parseLong(amount) / 100 : 0);

        return "order/vnpay-return";
    }
}
