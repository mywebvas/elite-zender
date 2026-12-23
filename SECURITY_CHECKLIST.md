# Security Review Checklist

**Purpose:** Ensure all code changes are reviewed for security before merging.

**Usage:** Copy this checklist into your PR description and complete each item.

---

## 🔒 Authentication & Authorization

- [ ] All new endpoints require authentication (unless explicitly public)
- [ ] Authorization checks added (`authorize()`, `can()`, policies)
- [ ] Role-based access control verified
- [ ] No privilege escalation possible
- [ ] Session management secure (encryption, secure cookies)

---

## 🛡️ Input Validation & Sanitization

- [ ] All user input validated (Form Requests, validation rules)
- [ ] Input sanitized before use (no raw `{!! !!}` without sanitization)
- [ ] SQL injection prevention (query builder, parameter binding)
- [ ] XSS prevention (escaped output `{{ }}`, no unescaped user input)
- [ ] CSRF protection enabled (CSRF tokens on all forms)
- [ ] File upload validation (type, size, content)

---

## 🔐 Data Protection

- [ ] Sensitive data encrypted at rest (passwords, tokens, credentials)
- [ ] Sensitive data not logged (no passwords, tokens, PII in logs)
- [ ] Sensitive data not exposed in responses (API responses, error messages)
- [ ] Tenant isolation verified (no data leakage between tenants)
- [ ] PII handling compliant (GDPR, data minimization)

---

## 🚫 Error Handling

- [ ] Error messages don't leak sensitive information
- [ ] Exceptions caught and handled gracefully
- [ ] Debug mode disabled in production
- [ ] Error logging configured (no sensitive data)
- [ ] User-friendly error pages (404, 403, 500)

---

## 🔑 Secrets Management

- [ ] No secrets in code (use environment variables)
- [ ] No secrets in version control (`.env` in `.gitignore`)
- [ ] Secrets rotation policy defined
- [ ] Secrets stored securely (vault, secrets manager)
- [ ] `.env.example` has placeholder values (no real secrets)

---

## 🌐 API Security

- [ ] API endpoints authenticated
- [ ] API rate limiting configured
- [ ] API input validated
- [ ] API responses don't leak sensitive data
- [ ] API versioning considered (backward compatibility)

---

## 🏢 Multi-Tenancy Security

- [ ] All queries tenant-scoped (`where('tenant_id', $tenantId)`)
- [ ] No cross-tenant data access possible
- [ ] Tenant context middleware applied
- [ ] Tenant isolation tests added
- [ ] Global scope for tenant isolation (if applicable)

---

## 📊 Logging & Monitoring

- [ ] Security-relevant events logged (login, logout, failed auth, etc.)
- [ ] Logs don't contain sensitive data
- [ ] Log levels appropriate (debug, info, warning, error)
- [ ] Log monitoring configured (alerts for security events)
- [ ] Audit trail maintained (who, what, when)

---

## 🧪 Testing

- [ ] Security tests added (authorization, validation, isolation)
- [ ] Penetration testing considerations (if applicable)
- [ ] Security scan passed (if automated scanning available)
- [ ] Manual security review completed
- [ ] Regression tests pass (no security regressions)

---

## 📚 Documentation

- [ ] Security implications documented (if significant)
- [ ] Security requirements documented (if new feature)
- [ ] Security configuration documented (if new settings)
- [ ] Security runbook updated (if new procedures)

---

## ✅ Sign-Off

- [ ] Developer: I have completed this checklist
- [ ] Reviewer: I have reviewed the security implications
- [ ] Security Team: I approve this change (if required)

---

## 🔗 References

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [Laravel Security Best Practices](https://laravel.com/docs/security)
- [Internal Security Guidelines](../docs/SECURITY_GUIDELINES.md)
- [Security Audit Report](../SECURITY_AUDIT_REPORT.md)

---

**Note:** This checklist is a guide, not a substitute for proper security review. Complex changes may require additional security analysis.