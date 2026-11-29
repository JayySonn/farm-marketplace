# Security Audit

## Verified P0 findings

### Exposed OAuth/VNPay credentials

- Evidence: tracked `application.properties` previously contained direct fallback values for OAuth and VNPay credentials.
- Impact: credentials were disclosed to anyone with source/Git history access.
- Remediation: OAuth/VNPay secret fallbacks removed. Operator must rotate/revoke exposed credentials.
- Test: configuration can only be verified after environment variables are supplied.
- Status: source remediation complete; manual rotation required.

### Public registration role escalation

- Evidence: `RegisterDto.vaiTro` was persisted directly in `AuthService.register`.
- Impact: a public request could attempt to submit role `1`.
- Remediation: public registration now accepts only role `2` as Farmer or defaults to role `3` Buyer; role `1` is never assigned.
- Test: `AuthServiceSecurityTest` covers forged Admin and Farmer selections.
- Status: fixed and unit-tested.

### Client-controlled totals

- Evidence: checkout previously accepted submitted discount and shipping values.
- Impact: browser clients could reduce or alter order totals.
- Remediation: shipping is reset server-side and voucher discount is recalculated through `VoucherService`.
- Status: fixed; end-to-end voucher tests remain needed.
