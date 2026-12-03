package com.nongsan.controller.web;

import com.nongsan.dto.PaymentInitRequestDto;
import com.nongsan.dto.PaymentUrlDto;
import com.nongsan.service.PaymentService;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.ModelAttribute;
import org.springframework.web.bind.annotation.RequestParam;

import java.util.Map;

@Controller
public class PaymentController {

    @Autowired
    private PaymentService paymentService;

    @GetMapping("/vnpay_create_payment")
    public String createPayment(
            @ModelAttribute PaymentInitRequestDto paymentRequest,
            HttpServletRequest request,
            HttpSession session
    ) {
        Integer userId = (Integer) session.getAttribute("user_id");
        if (userId == null) {
            return "redirect:/login";
        }
        PaymentUrlDto payment = paymentService.createVnpayPaymentUrl(
                paymentRequest.getOrderId(), userId, request.getRemoteAddr());
        return "redirect:" + payment.url();
    }

    @GetMapping("/vnpay_return")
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
