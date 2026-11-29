package com.nongsan.controller.web;

import com.fasterxml.jackson.databind.JsonNode;
import com.fasterxml.jackson.databind.ObjectMapper;
import com.nongsan.entity.NguoiDung;
import com.nongsan.repository.NguoiDungRepository;
import jakarta.servlet.http.HttpSession;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.*;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Controller;
import org.springframework.util.LinkedMultiValueMap;
import org.springframework.util.MultiValueMap;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.client.RestTemplate;

import java.util.Optional;
import java.util.UUID;

@Controller
public class GoogleOAuthController {

    @Value("${app.google.client-id}")
    private String clientId;

    @Value("${app.google.client-secret}")
    private String clientSecret;

    @Value("${app.google.redirect-uri:http://localhost:8080/google_callback.php}")
    private String redirectUri;

    @Autowired
    private NguoiDungRepository nguoiDungRepository;

    @Autowired
    private PasswordEncoder passwordEncoder;

    private final RestTemplate restTemplate = new RestTemplate();
    private final ObjectMapper objectMapper = new ObjectMapper();

    @GetMapping({"/google_callback", "/google_callback.php"})
    public String googleCallback(
            @RequestParam(value = "code", required = false) String code,
            HttpSession session
    ) {
        if (code == null || code.trim().isEmpty()) {
            return "redirect:/login?error=google_cancelled";
        }

        try {
            // 1. Lấy Access Token từ Google
            String tokenUrl = "https://oauth2.googleapis.com/token";
            HttpHeaders headers = new HttpHeaders();
            headers.setContentType(MediaType.APPLICATION_FORM_URLENCODED);

            MultiValueMap<String, String> body = new LinkedMultiValueMap<>();
            body.add("code", code);
            body.add("client_id", clientId);
            body.add("client_secret", clientSecret);
            body.add("redirect_uri", redirectUri);
            body.add("grant_type", "authorization_code");

            HttpEntity<MultiValueMap<String, String>> request = new HttpEntity<>(body, headers);
            ResponseEntity<String> response = restTemplate.postForEntity(tokenUrl, request, String.class);

            JsonNode tokenJson = objectMapper.readTree(response.getBody());
            String accessToken = tokenJson.has("access_token") ? tokenJson.get("access_token").asText() : null;

            if (accessToken == null) {
                return "redirect:/login?error=google_token_failed";
            }

            // 2. Lấy User Info từ Google
            String userInfoUrl = "https://www.googleapis.com/oauth2/v2/userinfo";
            HttpHeaders userHeaders = new HttpHeaders();
            userHeaders.setBearerAuth(accessToken);
            HttpEntity<Void> userRequest = new HttpEntity<>(userHeaders);

            ResponseEntity<String> userResponse = restTemplate.exchange(userInfoUrl, HttpMethod.GET, userRequest, String.class);
            JsonNode userJson = objectMapper.readTree(userResponse.getBody());

            String email = userJson.has("email") ? userJson.get("email").asText() : null;
            String name = userJson.has("name") ? userJson.get("name").asText() : "Người dùng Google";

            if (email == null) {
                return "redirect:/login?error=google_no_email";
            }

            // 3. Tìm hoặc tạo người dùng
            Optional<NguoiDung> userOpt = nguoiDungRepository.findByEmail(email);
            NguoiDung user;
            if (userOpt.isPresent()) {
                user = userOpt.get();
            } else {
                user = new NguoiDung();
                user.setEmail(email);
                user.setHoTen(name);
                user.setMatKhau(passwordEncoder.encode(UUID.randomUUID().toString()));
                user.setVaiTro(3); // Khách hàng
                user.setTrangThai(1);
                user = nguoiDungRepository.save(user);
            }

            if (user.isDeleted()) {
                return "redirect:/login?error=account_deleted";
            }

            // 4. Lưu session và điều hướng
            session.setAttribute("user_id", user.getMaND());
            session.setAttribute("user_name", user.getHoTen());
            session.setAttribute("user_role", user.getVaiTro());

            if (user.getVaiTro() == 1) {
                return "redirect:/admin/dashboard";
            } else if (user.getVaiTro() == 2) {
                return "redirect:/quan-ly-san-pham";
            } else {
                return "redirect:/";
            }

        } catch (Exception e) {
            return "redirect:/login?error=google_auth_error";
        }
    }
}
