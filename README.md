🌾 Farm Marketplace — Nông Sản Việt

Website thương mại điện tử nông sản: Người mua – Người bán (Chủ vườn) – Admin.

Đang chuyển từ PHP sang Java 21 + Spring Boot 3. Code PHP cũ nằm trong _legacy_php/ (chỉ để tham khảo, không sửa).

Công nghệ

Java 21 · Spring Boot 3 · Thymeleaf · MariaDB · Docker

Chạy project
bash
git clone <link-repo>
cd farm-marketplace/infra
docker compose up -d --build
Website: http://localhost:8080
phpMyAdmin: http://localhost:8081

Dừng: docker compose down (không thêm -v kẻo mất dữ liệu DB)

Cấu trúc chính
src/main/java/com/nongsan/   → code Java (controller, service, entity...)
src/main/resources/          → giao diện Thymeleaf, CSS/JS
_legacy_php/                 → code PHP cũ (tham khảo)
web_nongsan.sql              → database
infra/                       → Docker config
Trạng thái
✅ Người mua: hoạt động
🚧 Người bán (Chủ vườn): đang hoàn thiện
🚧 Admin: đang hoàn thiện
Nhánh Git
main: code chạy ổn định
dev: đang phát triển
feature/...: từng tính năng riêng
