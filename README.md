# Farm Marketplace — Nông Sản Việt

![Java](https://img.shields.io/badge/Java-21-007396?style=flat-square)
![Spring Boot](https://img.shields.io/badge/Spring%20Boot-3.x-6DB33F?style=flat-square)
![MariaDB](https://img.shields.io/badge/MariaDB-Database-003545?style=flat-square)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square)

Nền tảng thương mại điện tử nông sản kết nối trực tiếp Nhà vườn với Người tiêu dùng, được tái cấu trúc từ PHP thuần sang kiến trúc **Java 21 + Spring Boot 3** theo mô hình phân lớp và đóng gói bằng **Docker**.

## Tính năng chính

**Người mua (Customer)**
* Tổ chức dữ liệu 3 tầng (`Danh mục` → `Loại nông sản` → `Lô hàng nhà vườn`), hỗ trợ so sánh giá bán, tiêu chuẩn canh tác và tồn kho giữa nhiều nhà vườn trên cùng một mặt hàng.
* Chương trình Flash Sale hiển thị mức giảm giá, thanh tiến trình suất bán và bộ đếm ngược thời gian thực.
* Tìm kiếm, lọc theo danh mục, quản lý giỏ hàng, đặt hàng và theo dõi trạng thái đơn hàng.

**Chủ vườn (Seller)**
* Đăng bán nông sản theo nhóm chuẩn của sàn, cập nhật giá, đơn vị tính, tồn kho và hình ảnh thực tế.
* Tiếp nhận, xác nhận đơn hàng, cập nhật trạng thái giao hàng và theo dõi doanh thu.

**Quản trị viên (Admin)**
* Kiểm duyệt nông sản đăng bán, chuẩn hóa danh mục, cấu hình tỷ lệ hoa hồng và thiết lập chiến dịch Flash Sale.
* Giám sát đơn hàng toàn sàn, đối soát tài chính và duyệt yêu cầu rút tiền.

## Công nghệ sử dụng

* **Backend:** Java 21, Spring Boot 3, Spring MVC, Spring Security, Spring Data JPA
* **Frontend:** Thymeleaf, HTML5, CSS3, Bootstrap 5, JavaScript
* **Database:** MariaDB, phpMyAdmin
* **Triển khai:** Docker, Docker Compose, Maven

## Hướng dẫn chạy dự án

Yêu cầu máy đã cài đặt **Docker** và **Docker Compose**.

```bash
git clone [https://github.com/JayySonn/farm-marketplace.git](https://github.com/JayySonn/farm-marketplace.git)
cd farm-marketplace/infra
docker compose up -d --build
```

* **Website:** `http://localhost:8080`
* **phpMyAdmin:** `http://localhost:8081`
* **Dừng container (giữ nguyên dữ liệu DB):** `docker compose down` *(không dùng cờ `-v` để tránh xóa volume dữ liệu)*

## Cấu trúc thư mục

```text
farm-marketplace/
├── src/
│   └── main/
│       ├── java/com/nongsan/    # Controllers, Services, Repositories, Entities, Security
│       └── resources/           # Giao diện Thymeleaf, CSS, JavaScript
├── infra/                       # Cấu hình Docker Compose
├── _legacy_php/                 # Mã nguồn PHP cũ (tham khảo đối chiếu)
├── web_nongsan.sql              # Cấu trúc và dữ liệu mẫu MariaDB
└── pom.xml                      # Khai báo thư viện Maven
```

## Quy trình nhánh Git

* `main`: Phiên bản ổn định, sẵn sàng build và chạy demo.
* `dev`: Nhánh tích hợp các tính năng đang hoàn thiện.
* `feature/*`: Các nhánh phát triển từng chức năng riêng biệt.
