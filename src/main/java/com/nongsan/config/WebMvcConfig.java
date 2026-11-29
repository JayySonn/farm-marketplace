package com.nongsan.config;

import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.context.annotation.Configuration;
import org.springframework.web.servlet.config.annotation.InterceptorRegistry;
import org.springframework.web.servlet.config.annotation.ResourceHandlerRegistry;
import org.springframework.web.servlet.config.annotation.WebMvcConfigurer;

import java.io.File;

@Configuration
public class WebMvcConfig implements WebMvcConfigurer {

    @Value("${app.upload-dir:/app/storage/uploads}")
    private String uploadDir;

    @Autowired
    private GlobalSessionInterceptor globalSessionInterceptor;

    @Autowired
    private AdminAuthInterceptor adminAuthInterceptor;

    @Autowired
    private SellerApprovalInterceptor sellerApprovalInterceptor;

    @Override
    public void addResourceHandlers(ResourceHandlerRegistry registry) {
        // Tĩnh cho /uploads/**
        String path = uploadDir;
        if (!path.endsWith("/") && !path.endsWith("\\")) {
            path += "/";
        }
        File uploadFolder = new File(path);
        String location = uploadFolder.isAbsolute() ? "file:" + path : "file:" + uploadFolder.getAbsolutePath() + "/";
        // Chuẩn hóa dấu gạch chéo
        location = location.replace("\\", "/");
        if (!location.endsWith("/")) {
            location += "/";
        }

        registry.addResourceHandler("/uploads/**", "/uploads/uploads/**")
                .addResourceLocations(location);

        // Đảm bảo static resources được map đúng
        registry.addResourceHandler("/**")
                .addResourceLocations("classpath:/static/");
    }

    @Override
    public void addInterceptors(InterceptorRegistry registry) {
        registry.addInterceptor(globalSessionInterceptor)
                .addPathPatterns("/**")
                .excludePathPatterns("/uploads/**", "/home_style.css", "/home_script.js", "/logo.png", "/css/**", "/js/**", "/images/**");

        registry.addInterceptor(adminAuthInterceptor)
                .addPathPatterns("/admin/**", "/admin_*.php", "/admin_*")
                .excludePathPatterns("/admin_login", "/admin_login.php", "/admin-login");

        registry.addInterceptor(sellerApprovalInterceptor)
                .addPathPatterns(
                        "/seller/**",
                        "/them-nongsan", "/them_nongsan.php",
                        "/quan-ly-san-pham", "/quan_ly_san_pham.php",
                        "/quan-ly-don-hang", "/quan_ly_don_hang.php",
                        "/vi-chu-vuon/**", "/vi_chu_vuon.php"
                );
    }
}
