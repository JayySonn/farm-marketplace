package com.nongsan.service;

import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.mail.SimpleMailMessage;
import org.springframework.mail.javamail.JavaMailSender;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.stereotype.Service;

@Service
public class EmailService {

    private static final Logger logger = LoggerFactory.getLogger(EmailService.class);

    @Autowired(required = false)
    private JavaMailSender mailSender;

    public boolean sendPasswordResetEmail(String toEmail, String resetLink) {
        if (mailSender == null) {
            logger.warn("Email sender is not configured. Password reset link for {}: {}", toEmail, resetLink);
            return false;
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
            logger.error("Failed to send password reset email to {}. Reset link: {}", toEmail, resetLink, e);
            return false;
        }
    }
}
