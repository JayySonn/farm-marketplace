package com.nongsan.service;

import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.mail.SimpleMailMessage;
import org.springframework.mail.javamail.JavaMailSender;
import org.springframework.stereotype.Service;

@Service
public class EmailService {

    @Autowired(required = false)
    private JavaMailSender mailSender;

    public boolean sendPasswordResetEmail(String toEmail, String resetLink) {
        if (mailSender == null) {
            // Log fallback if mail sender is not configured
            System.out.println("Email sender not configured. Reset link for " + toEmail + ": " + resetLink);
            return true;
        }

        try {
            SimpleMailMessage message = new SimpleMailMessage();
            message.setFrom("joji19982@gmail.com");
            message.setTo(toEmail);
            message.setSubject("Yêu cầu khôi phục mật khẩu - Nông Sản Việt");
            message.setText("Xin chào,\n\nBạn đã yêu cầu đặt lại mật khẩu cho tài khoản Nông Sản Việt.\n"
                    + "Vui lòng bấm vào liên kết dưới đây để đặt lại mật khẩu (hiệu lực trong 15 phút):\n\n"
                    + resetLink + "\n\n"
                    + "Nếu bạn không yêu cầu hành động này, vui lòng bỏ qua thư này.\n\nTrân trọng,\nĐội ngũ Nông Sản Việt.");
            mailSender.send(message);
            return true;
        } catch (Exception e) {
            System.err.println("Lỗi gửi mail: " + e.getMessage() + ". Reset link: " + resetLink);
            return false;
        }
    }
}
