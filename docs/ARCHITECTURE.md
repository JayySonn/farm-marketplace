# ARCHITECTURE.md — Nông Sản Việt (Java 21 + Spring Boot 3)

## 1. Tổng quan kiến trúc
Hệ thống chuyển đổi từ PHP thuần sang **Java 21 + Spring Boot 3** theo kiến trúc phân lớp chuẩn (Layered Architecture):
- **Runtime**: Java 21 LTS (Eclipse Temurin)
- **Framework**: Spring Boot 3.2.5 (Spring Web, Thymeleaf, Spring Data JPA, Spring Security Crypto)
- **Database**: MariaDB 10.6 (database: `web_nongsan`)
- **Docker**: Multi-stage build (Maven 3.9 -> JRE 21), giữ nguyên cổng 8080 (Web App) và 8081 (phpMyAdmin).
- **Legacy Source**: Nguồn code PHP cũ được lưu tại `_legacy_php/` làm tài liệu đối chiếu cho đến khi hoàn thành Phase 3.

---

## 2. Sơ đồ cây thư mục

```
web_ql_nongsan/
│
├── pom.xml                                ← Quản lý dependencies (Java 21, Spring Boot 3.2.5)
│
├── infra/
│   ├── Dockerfile                         ← Multi-stage build (maven -> eclipse-temurin:21-jre)
│   ├── docker-compose.yml                 ← Compose file (app: 8080, db: 3306, phpmyadmin: 8081)
│   └── mysql-init/
│       └── web_nongsan.sql                ← Init script schema & data CSDL MariaDB
│
├── storage/
│   └── uploads/                           ← Lưu trữ ảnh sản phẩm, avatar, giấy tờ (mapped /uploads/**)
│       └── users/
│
├── src/main/java/com/nongsan/
│   ├── NongSanApplication.java            ← Main Application Class
│   ├── config/
│   │   ├── SecurityConfig.java            ← BCryptPasswordEncoder tương thích $2y$ của PHP
│   │   ├── WebMvcConfig.java              ← Mapping static /uploads/** và Interceptor
│   │   └── GlobalSessionInterceptor.java  ← Quản lý Session & thông báo, giỏ hàng
│   ├── entity/                            ← Khớp 100% schema bảng từ web_nongsan.sql
│   │   ├── NguoiDung.java
│   │   ├── NongSan.java
│   │   ├── DanhMuc.java
│   │   ├── DonHang.java
│   │   ├── ChiTietDonHang.java & ChiTietDonHangId.java
│   │   ├── FlashSale.java
│   │   ├── ChiTietFlashSale.java & ChiTietFlashSaleId.java
│   │   ├── DanhGia.java
│   │   ├── LienHe.java
│   │   ├── MaGiamGia.java
│   │   ├── ThongBao.java
│   │   ├── TinHot.java
│   │   ├── SoDiaChi.java
│   │   └── YeuCauRutTien.java
│   ├── repository/                        ← Spring Data JPA Repositories
│   ├── dto/                               ← Request/Response DTOs
│   ├── service/                           ← Business logic (AuthService, ProductService, CommonService...)
│   └── controller/
│       ├── web/                           ← HomeController, ProductController, PageController, AuthController
│       ├── api/                           ← RESTful APIs (Phase 2)
│       └── admin/                         ← Admin Controllers (Phase 3)
│
├── src/main/resources/
│   ├── application.properties             ← Cấu hình MariaDB, JPA ddl-auto=none, Upload dir
│   ├── static/                            ← CSS, JS, Logo gốc (home_style.css, home_script.js, logo.png)
│   └── templates/
│       ├── layouts/                       ← header.html, footer.html (Thymeleaf fragments)
│       ├── public/                        ← index.html, gioi-thieu.html, lien-he.html, danh-gia.html
│       ├── auth/                          ← login.html, dang-ky.html, admin-login.html
│       ├── product/                       ← chi-tiet.html
│       ├── order/                         ← (Phase 2)
│       ├── seller/                        ← (Phase 2)
│       └── admin/                         ← (Phase 3)
│
├── _legacy_php/                           ← Thư mục lưu mã nguồn PHP đối chiếu nghiệp vụ
└── docs/
    └── ARCHITECTURE.md                    ← Tài liệu kiến trúc
```

---

## 3. URL Mapping (Phase 1)

| Route chuẩn Spring | Route tương thích PHP | Controller | Mô tả |
|--------------------|-----------------------|------------|-------|
| `/` | `/index.php` | `HomeController` | Trang chủ: Hero, Tin hot, Flash sale, Best sellers, Danh mục, Nông sản |
| `/chi-tiet/{id}` | `/chi_tiet.php` | `ProductController` | Chi tiết sản phẩm, danh sách đánh giá |
| `/gioi-thieu` | `/gioi_thieu.php` | `PageController` | Giới thiệu thương hiệu |
| `/lien-he` | `/lien_he.php` | `PageController` | Trang & form gửi liên hệ |
| `/danh-gia` | `/danh_gia.php` | `PageController` | Xem toàn bộ đánh giá khách hàng |
| `/login` | `/login.php` | `AuthController` | Đăng nhập (Khách hàng & Chủ vườn) |
| `/dang-ky` | `/dang_ky.php` | `AuthController` | Đăng ký tài khoản (Khách hàng hoặc Chủ vườn) |
| `/logout` | `?logout=1` | `AuthController` | Đăng xuất người dùng |
| `/admin_login` | `/admin_login.php` | `AuthController` | Cổng đăng nhập quản trị viên |
| `/uploads/**` | `/uploads/**` | `WebMvcConfig` | Phục vụ file upload tĩnh từ `storage/uploads` |
| `/home_style.css` | `/home_style.css` | `WebMvcConfig` | CSS chung giao diện |
| `/logo.png` | `/logo.png` | `WebMvcConfig` | Logo hệ thống |

---

## 4. Hướng dẫn chạy Docker

```bash
# Khởi động và build container
docker compose -f infra/docker-compose.yml up -d --build

# Xem log khởi động của ứng dụng Spring Boot
docker compose -f infra/docker-compose.yml logs -f app

# Dừng container
docker compose -f infra/docker-compose.yml down
```
