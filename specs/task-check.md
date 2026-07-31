# Approvely — Task Checklist

> Track completion status per task. ✅ = done, 🔴 = not started, 🟡 = in progress, ⚠️ = blocked

---

## Phase 1: Critical Fixes (Foundation)

| # | Task | Status | Notes |
|---|------|--------|-------|
| 1.1 | Fix login — add password verification | 🔴 | |
| 1.2 | Fix register — accept password, validate | 🔴 | |
| 1.3 | Add rate limiting to auth routes | 🔴 | |
| 1.4 | Set Sanctum token expiration (30 days) | 🔴 | |
| 1.5 | Validate document_url as URL | 🔴 | |
| 1.6 | Improve approve.blade.php (Tailwind UI) | 🔴 | |
| 1.7 | Update .env.example with missing vars | 🔴 | |
| 1.8 | Fix extension — chrome.storage.local | 🔴 | |

**Phase 1 Gate:** `php artisan test` all pass. Login with wrong password → 401. Rate limit → 429.

---

## Phase 2: Core UX & Backend

| # | Task | Status | Notes |
|---|------|--------|-------|
| 2.1 | Add API Resource classes | 🔴 | |
| 2.2 | Add pagination + filtering to index | 🔴 | |
| 2.3 | Add email notification fallback | 🔴 | |
| 2.4 | Add due_date + approver notes | 🔴 | |
| 2.5 | Add daily pending reminder command | 🔴 | |
| 2.6 | Build minimal dashboard Blade view | 🔴 | |

**Phase 2 Gate:** Paginated API with filters. Email sent on approval completion. Dashboard loads.

---

## Phase 3: Developer Experience & Deployment

| # | Task | Status | Notes |
|---|------|--------|-------|
| 3.1 | Dockerize (Dockerfile + compose) | 🔴 | |
| 3.2 | GitHub Actions CI | 🔴 | |
| 3.3 | Add API version prefix (/api/v1/) | 🔴 | |
| 3.4 | Expand test coverage (16+ tests) | 🔴 | |
| 3.5 | Add OpenAPI/Scribe docs | 🔴 | |

**Phase 3 Gate:** `docker compose up` works. CI green. API docs at `/docs`.

---

## Phase 4: Production Polish

| # | Task | Status | Notes |
|---|------|--------|-------|
| 4.1 | Add document file upload | 🔴 | |
| 4.2 | Add approval templates | 🔴 | |
| 4.3 | Add webhook dispatch | 🔴 | |
| 4.4 | Extension publishing guide | 🔴 | |

**Phase 4 Gate:** File upload works. Templates CRUD functional. Webhooks fire on completion.

---

## Final Verification Checklist

- [ ] `php artisan test` — all passing (≥ 16 tests)
- [ ] `./vendor/bin/pint --test` — zero issues
- [ ] `docker compose up` — app accessible at `http://localhost:8080`
- [ ] Login flow: register → get token → create approval → approve via link → email received
- [ ] Chrome extension connects to self-hosted server
- [ ] `.env.example` matches all required env vars
- [ ] API docs accessible at `/docs`
- [ ] Rate limiting functional on login/register
- [ ] Token expires after 30 days

---

## Known Technical Debt (Post-MVP)

| Item | Priority | Effort |
|------|----------|--------|
| OAuth/SSO integration for enterprise | Low | L |
| Multi-tenant / organization support | Low | XL |
| Approval chain routing (sequential) | Low | L |
| Real-time WebSocket notifications | Low | M |
| E-signature integration | Low | XL |
| Database backup strategy docs | Low | S |
| Monitoring (Sentry/Laravel Telescope) | Low | S |
