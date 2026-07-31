# Approvely — Product Requirements Document

> **Status:** Prototype Review → MVP → Production-Ready  
> **Target:** Portfolio-grade self-hosted approval workflow system  
> **Author:** Hermes Agent (review of `verifydream/approvely`)  
> **Date:** 2026-08-01

---

## 1. Executive Summary

Approvely is a self-hosted approval workflow system built with Laravel 13 + PHP 8.3. Users create approval requests, assign approvers, who receive unique token-based links to approve/reject. The system includes a Chrome extension (Plasmo/React) that detects approval links inside Gmail and adds visual badges. WhatsApp notifications via Fonnte API complete the loop.

**Current state:** Prototype with solid Laravel skeleton — Sanctum API auth, Eloquent models with relations, FormRequest validation, queued jobs, database migrations, and 8 passing tests. However, it has a **critical authentication vulnerability** (no password verification) and significant gaps before it can be considered MVP-grade.

**Goal:** Fix critical security issues, then build out the missing pieces for a polished, self-hostable, portfolio-ready product.

---

## 2. Current State Assessment

### 2.1 What Works Well (Keep)

| Area | Assessment |
|------|-----------|
| Framework | Laravel 13 + PHP 8.3 — modern, correct |
| API auth | Laravel Sanctum token-based — appropriate for this use case |
| Validation | FormRequest classes (`StoreApprovalRequest`, `DecideApprovalRequest`) |
| Models | Eloquent with proper relations (`hasMany`, `belongsTo`) |
| Migrations | Clean schema: users, approvals, approvers, audit_logs with foreign keys + cascade delete |
| Queue | `SendWhatsAppNotification` job implements `ShouldQueue` |
| Audit trail | `audit_logs` table records every action with actor, IP, user agent |
| Chrome extension | Plasmo framework, Manifest V3, Gmail content script with MutationObserver |
| Token-based approval | Approvers get `Str::random(32)` tokens with 7-day expiry |
| Rate limiting | Public approve/decide endpoints throttled at 10 req/min |
| Frontend | Tailwind CSS v4 + Vite 8, Blade templating |

### 2.2 Critical Issues (Must Fix Before MVP)

| # | Issue | Impact | Effort |
|---|-------|--------|--------|
| C1 | `AuthController@login` — no password verification (`Hash::check` missing). Anyone with an email can login. | **Security** | XS |
| C2 | `AuthController@register` — password hardcoded to `Hash::make('default')`. Every user has same password. | **Security** | XS |
| C3 | No rate limiting on `/api/login` and `/api/register` — brute-force vector | **Security** | S |
| C4 | Sanctum token expiration = `null` — leaked tokens valid forever, no way to revoke | **Security** | S |
| C5 | `approve.blade.php` — bare HTML, no loading/error states, no CSRF meta tag | **UX** | M |
| C6 | `document_url` field not validated in `StoreApprovalRequest` — any string accepted | **Data integrity** | XS |
| C7 | Chrome extension stores API token in `localStorage` plaintext — token exfiltration risk | **Security** | S |
| C8 | `.env.example` missing `FONNTE_TOKEN` and `SANCTUM_TOKEN_PREFIX` — incomplete onboarding | **DX** | XS |
| C9 | No pagination on `GET /api/approvals` — all records returned at once | **Perf** | S |
| C10 | No password confirmation / minimum length on register | **Security** | XS |

### 2.3 High-Priority Gaps (Should Fix for MVP)

| # | Issue | Impact |
|---|-------|--------|
| H1 | No email notification channel — WhatsApp-only via Fonnte |
| H2 | No approval deadline/due date field — approvals float forever |
| H3 | No reminder system for pending approvals (cron-based nudge) |
| H4 | No approver can leave notes/comments when approving/rejecting |
| H5 | Extension popup hardcodes `http://localhost:8000` as server URL |
| H6 | No proper frontend dashboard — only raw API + minimal Blade views |
| H7 | No approval status filtering or search in API |
| H8 | No API resource/transformer layer — raw models returned with all fields |
| H9 | No file upload support — only `document_url` string |
| H10 | No test coverage for error paths (expired token edge cases, DB failures) |

### 2.4 Medium-Priority Improvements (For Production)

| # | Issue |
|---|-------|
| M1 | No Docker support |
| M2 | No CI/CD pipeline |
| M3 | Extension: no onboarding/walkthrough flow |
| M4 | No API versioning (`/api/v1/`) |
| M5 | No OpenAPI/Swagger documentation |
| M6 | No approval templates (repeatable approval flows) |
| M7 | No webhook/callback on approval status change |
| M8 | No database backup strategy documented |
| M9 | No monitoring/health check beyond Laravel's default `/up` |
| M10 | Mixed English/Indonesian in UI without i18n consideration |

---

## 3. Target Personas

1. **Small Business Owner** — needs simple approval flows for purchase orders, leave requests, expense reports
2. **Freelancer/Consultant** — sends contracts/deliverables for client approval
3. **Portfolio Reviewer** — evaluates code quality, architecture decisions, production readiness

---

## 4. MVP Feature Set (What Ships)

### 4.1 Must Have (Phase 1 — Fix Critical)

- [ ] Auth: Fix login password verification (`Hash::check`)
- [ ] Auth: Accept password in register request, validate min length
- [ ] Auth: Add rate limiting to login/register routes
- [ ] Auth: Set Sanctum token expiration (30 days default, configurable)
- [ ] Validation: Add `document_url` as `url|max:2048` in StoreApprovalRequest
- [ ] Views: Improve `approve.blade.php` with proper layout, loading states, CSRF meta
- [ ] Config: Update `.env.example` with all required env vars
- [ ] Extension: Encrypt token in `chrome.storage.local` instead of `localStorage`

### 4.2 Should Have (Phase 2 — Core UX)

- [ ] API: Add pagination to approvals list (`paginate(20)`)
- [ ] API: Add `ApiResource` classes for Approval, Approver, AuditLog
- [ ] API: Add status filter + search query params
- [ ] Email: Add mail notification as fallback (Laravel Mail + queue)
- [ ] Data: Add `due_date` field to approvals table
- [ ] Data: Add `notes` field to `decide` endpoint (approver comments)
- [ ] Reminders: Artisan command for daily pending-approval nudge emails
- [ ] Frontend: Build minimal dashboard Blade view with Tailwind
- [ ] Extension: Make server URL configurable via options page

### 4.3 Nice to Have (Phase 3 — Polish)

- [ ] Docker: `Dockerfile` + `docker-compose.yml`
- [ ] CI: GitHub Actions (lint, test with SQLite, build)
- [ ] API: Version prefix (`/api/v1/`)
- [ ] Docs: OpenAPI/Swagger via `zircote/swagger-php` or scribe
- [ ] File: Document upload via Laravel filesystem (local/S3)
- [ ] Templates: `approval_templates` table for reusable flows
- [ ] Webhooks: `webhooks` table + dispatch on status change
- [ ] Tests: Expand to 20+ tests covering error paths
- [ ] Extension: Publish to Chrome Web Store pipeline docs

---

## 5. Non-Goals (Explicitly Out of Scope)

- Mobile native app (PWA/extension is sufficient)
- OAuth/SSO login (email + Sanctum token is fine)
- Real-time WebSocket updates
- Multi-tenant / organization support
- Approval chain/sequential routing (parallel approvers only for now)
- E-signature / digital signature
- Blockchain audit trail
- Monetization (free, open-source, portfolio project)

---

## 6. Success Metrics

| Metric | Target |
|--------|--------|
| PHPUnit tests passing | 100% |
| Test count | ≥ 20 |
| PHPStan/Pint issues | 0 errors |
| Self-host setup time | ≤ 5 minutes |
| API response time (p95) | ≤ 200ms |
| Docker image size | ≤ 150MB |
| Extension bundle size | ≤ 200KB |

---

## 7. Competitive Landscape

| App | Strength | Weakness |
|-----|----------|----------|
| ApproveIt | Polished UI, teams | Closed source, $12/user/mo |
| DocuSign | Enterprise, legal compliance | Expensive, no self-host |
| HelloSign | API-first, clean UX | Dropbox-owned, no self-host |
| **Approvely** | Self-hosted, Gmail extension, audit trail, WhatsApp notify | Currently prototype |

**Differentiator:** Self-hostable. Chrome extension for Gmail workflow. WhatsApp notifications (Fonnte — Indonesia-friendly). Token-based public approval pages (no login required for approvers).

---

## 8. Architecture Decision Records (ADR)

### ADR-1: Laravel 13 stays
- **Rationale:** Already working, rapid development, built-in queue/mail/validation/artisan. Portfolio project doesn't need microservices.
- **Trade-off:** Monolith. Acceptable for this scale.

### ADR-2: SQLite by default, PostgreSQL for production
- **Rationale:** SQLite enables zero-config local dev and CI. Laravel migrations are DB-agnostic.
- **Migration path:** Swap `DB_CONNECTION` env var + point to PG.

### ADR-3: Sanctum API tokens over OAuth/Passport
- **Rationale:** Approvers don't authenticate — only the approval creator does. Simple token is correct. No browser session needed for API consumers (extensions, scripts).

### ADR-4: Plasmo stays for Chrome extension
- **Rationale:** Already scaffolded. Manifest V3. HMR in dev. React for popup.

### ADR-5: WhatsApp via Fonnte stays
- **Rationale:** Indonesia market. Simple HTTP API. Already integrated.
- **Improvement:** Add email fallback for non-ID users.

---

## 9. Risk Register

| Risk | Likelihood | Impact | Mitigation |
|------|-----------|--------|------------|
| Auth bug exploited in wild | Low (repo not deployed) | Critical | Fix C1/C2 immediately in Phase 1 |
| Token leakage via extension localStorage | Medium | High | Migrate to `chrome.storage.local` with encryption |
| DB migration conflicts with existing data | Low | Medium | Test with fresh + seeded DB |
| Fonnte API downtime | Medium | Low | Add email fallback, log failures |
| Extension rejected from Chrome Web Store | Low | Medium | Document required permissions clearly |

---

## 10. Timeline (Estimated)

| Phase | Content | Est. Effort |
|-------|---------|-------------|
| Phase 1 | Critical fixes (C1–C10) | 2–4 days |
| Phase 2 | Core UX (H1–H10) | 4–7 days |
| Phase 3 | Polish (M1–M10) | 3–5 days |
| **Total** | **Prototype → Production-Ready** | **9–16 days** |

---

## 11. References

- [Laravel 13 Docs](https://laravel.com/docs/13.x)
- [Sanctum API Tokens](https://laravel.com/docs/13.x/sanctum#api-token-authentication)
- [Plasmo Framework](https://docs.plasmo.com/)
- [Fonnte API Docs](https://fonnte.com/docs)
- [Chrome Extension Manifest V3](https://developer.chrome.com/docs/extensions/mv3/)
