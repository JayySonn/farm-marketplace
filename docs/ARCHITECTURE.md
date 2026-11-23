# ARCHITECTURE.md — web_ql_nongsan Monorepo

## Sơ đồ cây thư mục

```
web_ql_nongsan/                   ← ROOT_PATH
│
├── infra/                        ← Hạ tầng Docker
│   ├── docker-compose.yml        ← Lệnh chạy chính
│   ├── Dockerfile                ← php:8.2-apache, DocumentRoot → services/api-gateway/public
│   └── mysql-init/
│       └── web_nongsan.sql       ← Khởi tạo DB tự động
│
├── libs/
│   └── common-lib/               ← LIBS_PATH
│       ├── bootstrap.php         ← Định nghĩa hằng ROOT_PATH, UPLOADS_PATH, COMMISSION_FILE...
│       ├── Database.php          ← Kết nối PDO MariaDB
│       ├── google_config.php     ← OAuth2 Google
│       ├── cau_hinh_hoa_hong.txt ← Cấu hình hoa hồng (ghi/đọc qua COMMISSION_FILE)
│       └── PHPMailer/            ← Thư viện gửi email
│
├── frontend/                     ← FRONTEND_PATH
│   ├── assets/                   ← CSS, JS, logo (phục vụ qua Apache Alias)
│   │   ├── home_style.css
│   │   ├── home_script.js
│   │   └── logo.png
│   ├── layouts/                  ← LAYOUTS_PATH
│   │   ├── header.php
│   │   └── footer.php
│   └── pages/                    ← Trang công khai
│       ├── index.php
│       ├── gioi_thieu.php
│       └── lien_he.php
│
├── services/                     ← SERVICES_PATH
│   ├── api-gateway/
│   │   └── public/               ← DocumentRoot Apache
│   │       ├── index.php         ← Front Controller / Router
│   │       └── .htaccess         ← Rewrite all → index.php
│   │
│   ├── auth-service/             ← login, dang_ky, google_callback, admin_login...
│   ├── user-service/             ← cap_nhat_ho_so, create_user, admin_users
│   ├── product-service/          ← chi_tiet, them_nongsan, admin_all_products...
│   ├── order-service/            ← gio_hang, dat_hang, admin_all_orders...
│   ├── payment-service/          ← vnpay_create, vnpay_return, vi_chu_vuon...
│   ├── pricing-service/          ← api_voucher, admin_vouchers
│   ├── review-service/           ← danh_gia
│   └── admin-service/            ← admin_dashboard, admin_overview...
│
├── storage/
│   └── uploads/                  ← UPLOADS_PATH (ảnh sản phẩm, avatar, biên lai)
│       └── users/
│
├── scripts/                      ← Dev-only scripts (không expose ra router)
│   ├── tao_data_test.php
│   ├── tao_tai_khoan_mau.php
│   └── test_login.php
│
└── docs/
    └── ARCHITECTURE.md           ← (file này)
```

## URL Mapping (không đổi)

| URL cũ (browser)         | File thực thi                           |
|--------------------------|------------------------------------------|
| `/`                      | frontend/pages/index.php                |
| `/index.php`             | frontend/pages/index.php                |
| `/login.php`             | services/auth-service/login.php         |
| `/dang_ky.php`           | services/auth-service/dang_ky.php       |
| `/google_callback.php`   | services/auth-service/google_callback.php |
| `/vnpay_return.php`      | services/payment-service/vnpay_return.php |
| `/api_voucher.php`       | services/pricing-service/api_voucher.php |
| `/chi_tiet.php`          | services/product-service/chi_tiet.php   |
| `/dat_hang.php`          | services/order-service/dat_hang.php     |
| `/admin_dashboard.php`   | services/admin-service/admin_dashboard.php |
| `/uploads/*`             | storage/uploads/* (Apache Alias)        |
| `/home_style.css`        | frontend/assets/home_style.css (Alias)  |
| `/logo.png`              | frontend/assets/logo.png (Alias)        |

## Lệnh chạy

```bash
# Build và khởi động (từ thư mục gốc dự án)
docker compose -f infra/docker-compose.yml up -d --build

# Dừng
docker compose -f infra/docker-compose.yml down

# Xem log
docker compose -f infra/docker-compose.yml logs -f web
```

## Ports

| Service     | Port   |
|-------------|--------|
| Web (Apache)| :8080  |
| phpMyAdmin  | :8081  |
| MariaDB     | 3306 (nội bộ Docker) |

## Hằng số (libs/common-lib/bootstrap.php)

| Hằng số          | Giá trị (ví dụ trong container)                     |
|------------------|------------------------------------------------------|
| `ROOT_PATH`      | `/var/www/html`                                     |
| `LIBS_PATH`      | `/var/www/html/libs`                                |
| `FRONTEND_PATH`  | `/var/www/html/frontend`                            |
| `SERVICES_PATH`  | `/var/www/html/services`                            |
| `UPLOADS_PATH`   | `/var/www/html/storage/uploads`                     |
| `COMMISSION_FILE`| `/var/www/html/libs/common-lib/cau_hinh_hoa_hong.txt` |
| `PHPMAILER_PATH` | `/var/www/html/libs/common-lib/PHPMailer`           |
| `LAYOUTS_PATH`   | `/var/www/html/frontend/layouts`                    |

> [!IMPORTANT]
> Volume `db_data` giữ nguyên tên nhờ `name: web_ql_nongsan` trong docker-compose.yml → **dữ liệu DB không mất** khi rebuild.

> [!NOTE]
> Các file PHP gốc ở root vẫn được giữ nguyên — chỉ **copy sang vị trí mới** và cập nhật đường dẫn.
> Nếu muốn chạy cấu trúc cũ: `docker compose up -d --build` (dùng docker-compose.yml gốc ở root).
