# Hardcode Inventory

| File | Line | Current value | Category | Risk | Recommended source | Status |
|---|---:|---|---|---|---|---|
| `src/main/resources/application.properties` | 48-50 | OAuth configuration names only; no tracked secret fallback | Secret | High | Environment variables | Partially fixed |
| `src/main/resources/application.properties` | 55-57 | VNPay configuration names only; no tracked secret fallback | Secret | High | Environment variables | Partially fixed |
| `src/main/resources/application.properties` | 1-3 | Database host/name fallback; default root/empty password | Environment configuration | High | Environment variables and least-privilege DB account | Open |
| `src/main/java/com/nongsan/service/AuthService.java` | registration | Client role is ignored; only Buyer/Farmer roles accepted | Business rule/security | High | Server-side role enum and admin-only role management | Fixed |
| `src/main/java/com/nongsan/service/OrderService.java` | checkout | Submitted discount/shipping ignored; voucher and totals recalculated server-side | Business rule/security | High | Database voucher rules and server calculation | Fixed |
| `src/main/java/com/nongsan/service/OrderService.java` | cart/checkout | Quantity guard rejects non-finite, zero, negative, and excessive values | Stable validation rule | High | Centralized validation/config limit | Fixed |
| `src/main/java/com/nongsan/controller/**` | various | Role IDs `1/2/3`, routes, session keys, template names | Stable constant/maintainability | Medium | Named constants/enums and route/view constants | Open |
| `_legacy_php/**` | various | Legacy demo/data/config values | Legacy/demo | Unknown | Isolate legacy from production and verify deployment exposure | Open |
