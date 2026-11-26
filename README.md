Farm Marketplace — Nông Sản Việt

Nền tảng thương mại điện tử nông sản, kết nối Người mua – Người bán (Chủ vườn) – Admin.

Dự án đang chuyển đổi từ PHP thuần sang Java 21 + Spring Boot 3. Code PHP cũ được giữ lại trong _legacy_php/ để đối chiếu nghiệp vụ trong quá trình chuyển đổi.

-Công nghệ sử dụng
Backend: Java 21 (Eclipse Temurin) + Spring Boot 3.2.5 (Spring Web, Spring Data JPA, Spring Security Crypto, Thymeleaf)
Database: MariaDB 10.6
Build tool: Maven
Containerization: Docker + Docker Compose
Legacy: PHP (tham khảo nghiệp vụ tại _legacy_php/)
-Cấu trúc thư mục
farm-marketplace/
├── pom.xml                      # Quản lý dependency Maven
├── infra/                       # Docker, docker-compose, mysql-init
├── storage/uploads/             # Ảnh sản phẩm, avatar
├── src/main/java/com/nongsan/   # Source code Java (entity, service, controller...)
├── src/main/resources/          # application.properties, static, templates (Thymeleaf)
├── _legacy_php/                 # Code PHP gốc — chỉ để đối chiếu, KHÔNG sửa
├── web_nongsan.sql              # Schema & dữ liệu mẫu MariaDB
└── docs/ARCHITECTURE.md         # Tài liệu kiến trúc chi tiết
-Hướng dẫn chạy project (sau khi clone)
Cách 1: Chạy bằng Docker (khuyến nghị — không cần cài Java/Maven/MariaDB thủ công)

Yêu cầu: Đã cài Docker Desktop

bash
git clone <link-repo-cua-ban>
cd farm-marketplace/infra
docker compose up -d --build

Sau khi build xong:

Dịch vụ	Địa chỉ
Website	http://localhost:8080
phpMyAdmin (quản lý DB)	http://localhost:8081

Dừng project:

bash
docker compose down

-Không thêm -v vào lệnh trên nếu không muốn mất dữ liệu database (flag -v sẽ xóa luôn volume lưu DB).

Cách 2: Chạy thủ công (không dùng Docker)

Yêu cầu: JDK 21, Maven 3.9+, MariaDB 10.6 đã cài sẵn và đang chạy.

Tạo database web_nongsan trong MariaDB, import file web_nongsan.sql.
Cấu hình kết nối DB trong src/main/resources/application.properties (user/pass MariaDB của bạn).
Build & chạy:
bash
mvn clean install
mvn spring-boot:run
Truy cập: http://localhost:8080
-Tài khoản demo (nếu có sẵn trong web_nongsan.sql)
Vai trò	Tài khoản	Mật khẩu
Khách hàng (Người mua)	(điền sau khi kiểm tra dữ liệu mẫu)	
Chủ vườn (Người bán)		
Admin	(route: /admin_login)	
-Các chức năng chính
Người mua: Xem sản phẩm, tìm kiếm/lọc giá, đặt hàng, đánh giá, liên hệ.
Người bán (Chủ vườn): Đăng/quản lý sản phẩm, quản lý đơn hàng, xem doanh thu, rút tiền. (đang hoàn thiện — Phase 2)
Admin: Quản lý người dùng, duyệt sản phẩm/chủ vườn, thống kê hệ thống. (đang hoàn thiện — Phase 3)

Chi tiết route/URL mapping xem tại docs/ARCHITECTURE.md.

-Quy ước nhánh Git
Nhánh	Mục đích
main	Code ổn định, luôn chạy được bằng Docker
dev	Nhánh tổng hợp tính năng đang phát triển
feature/<ten-chuc-nang>	Mỗi tính năng/sửa lỗi làm trên 1 nhánh riêng, merge vào dev qua Pull Request
⚠️ Lưu ý
Không sửa code trong _legacy_php/ — thư mục này chỉ dùng để đối chiếu nghiệp vụ gốc.
application.properties dùng spring.jpa.hibernate.ddl-auto=none → database phải được import từ web_nongsan.sql trước, Spring Boot sẽ không tự tạo bảng.
Nếu đổi tên thư mục project, kiểm tra lại dòng name: đầu file infra/docker-compose.yml cho khớp.
-License

(điền loại license nếu có, ví dụ: Private / MIT / dùng cho mục đích học tập)
