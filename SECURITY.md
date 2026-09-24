# Security Rules

## Authentication
- Password hashed with framework default secure hasher.
- Do not store plain passwords.
- Session cookie HttpOnly + Secure in production.
- CSRF protection enabled.
- Rate limit login.
- Rate limit password reset.

## Authorization
Backend is source of truth.
Every sensitive endpoint uses role/permission/policy checks.

Never:
```ts
if (user.role === "student") { /* security */ }
```
as the only access control.

## Input Validation
Validate all request input server-side:
- type
- required
- max size
- enum
- date
- relational existence
- ownership

## SQL
Use Eloquent/query builder parameter binding.
No raw SQL with interpolated user input.

## XSS
- Escape output.
- Sanitize rich text if ever allowed.
- Never render arbitrary HTML from users.

## CSRF/CORS
- Explicit allowed origins.
- No wildcard production CORS for credentialed requests.

## File Uploads
Validate:
- extension
- MIME
- file signature where appropriate
- size

Store private files outside public webroot/object bucket.
Use short-lived signed URLs.

## Payment
- Never trust frontend payment result.
- Verify webhook signature.
- Idempotency.
- Amount/currency validation.
- Secrets server-side only.

## Logging
Never log:
- passwords
- session cookies
- authorization headers
- payment secrets
- full private file URLs
- unnecessary PII

## PII
Minimize sensitive personal data.
Only collect fields needed by the product.
Mask PII in logs/admin diagnostics where possible.

## Audit
Audit:
- login security events
- role changes
- KRS approve/reject
- grade publish/update
- invoice creation/adjustment
- payment status changes
- document generation/deletion
- admin changes

## Dependency Security
Run:
- npm/pnpm audit when appropriate
- composer audit
- dependency update review

Do not blindly auto-fix major upgrades.

## Secrets
Use `.env`.
Never commit:
- API keys
- webhook secrets
- DB passwords
- private keys

Commit `.env.example`, not `.env`.
