# Remediation Report

## Changes implemented

- Removed tracked fallback OAuth/VNPay secrets.
- Added `.env.example` placeholders.
- Added `.gitignore` entries for `.env`, build output, uploads, and logs.
- Prevented public registration from assigning Admin role.
- Ignored client-submitted shipping and recalculated voucher discount in checkout.
- Added finite positive quantity validation and pessimistic inventory locking for checkout.
- Added initial P0 unit tests.

## Files changed

- `src/main/resources/application.properties`
- `src/main/java/com/nongsan/service/AuthService.java`
- `src/main/java/com/nongsan/service/OrderService.java`
- `src/main/java/com/nongsan/repository/NongSanRepository.java`
- `pom.xml`
- `.env.example`
- `.gitignore`
- `src/test/java/com/nongsan/service/*SecurityTest.java`
- `docs/*`

## Remaining manual actions

- Rotate/revoke every credential previously committed or shared.
- Supply required environment variables in deployment.
- Replace Docker root/empty-password database configuration with a least-privilege account.
- Add P1 ownership, CSRF, upload, and concurrency regression tests.

## Test status

- Direct `javac --release 21` compilation passed for the changed application sources.
- Direct `javac --release 21` compilation passed for the initial P0 test sources.
- `mvn test` could not run because Maven is not available in the current PATH and no Maven wrapper is present.
