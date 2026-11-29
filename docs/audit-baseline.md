# Audit Baseline

## Repository

- Branch: `java-spring-boot`
- Commit: `748f4f6645b632bd8d4768e9d23b14b277d15201`
- Baseline inspection date: 2026-11-28
- Worktree note: existing uncommitted modifications are preserved; this remediation only changes security-related source and documentation unless explicitly noted.

## Stack

- Java 21
- Spring Boot 3.2.5
- Spring MVC, Thymeleaf, Spring Data JPA
- MariaDB/MariaDB JDBC
- Maven
- Spring Security BCrypt password encoder
- Docker Compose

## Active application

The checked-out application entry point is `src/main/java/com/nongsan/NongSanApplication.java`.
Spring MVC is the active web application. `_legacy_php/` is retained as legacy/reference code and is not the Spring Boot runtime entry point.

## Architecture

Request flow: Controller -> Service -> Spring Data Repository -> MariaDB.
The application uses session attributes for authentication state. Admin routes are protected by `AdminAuthInterceptor`; role/ownership checks still require broader verification in P1 work.

## Database and infrastructure

- Schema/init: `infra/mysql-init/web_nongsan.sql`
- Runtime compose: `infra/docker-compose.yml`
- Upload storage: `storage/uploads`

## Tests

Before remediation, no `src/test` test suite was present.
The Maven test framework is now available through `spring-boot-starter-test`.

Run:

```powershell
mvn test
```

## Verified baseline findings

- OAuth and VNPay credentials previously had tracked fallback values.
- Public registration accepted a client-supplied role and could include Admin role `1`.
- Checkout trusted submitted discount and shipping values.
- Cart and checkout quantity checks did not consistently reject negative, NaN, or infinite values.
