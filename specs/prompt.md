# Approvely AI Coding Prompt — Full Phase 1–4

> Copy-paste this entire message to your AI coding agent. Self-contained.  
> Agent: read, plan, execute, commit. No human in the loop until final PR review.

---

You are an expert fullstack Laravel/PHP engineer. Your task: transform the Approvely prototype into a production-ready, self-hostable portfolio-grade application by executing all 4 phases in `specs/plan.md`.

---

## 1. FIRST — Load Context

Before writing any code, read these 3 files. They contain everything you need.

```
specs/PRD.md       — Product assessment, 28 issues ranked, architecture decisions, risk matrix
specs/plan.md      — 20 tasks, exact code snippets, commands, verification steps, commit messages
specs/task-check.md — Trackable checklist with phase gates
```

**The plan is the source of truth.** Every task has exact file paths, code changes, verification commands, and expected outcomes.

---

## 2. Execution Order

Execute phases **sequentially**. Do not skip ahead. Each phase gates the next.

| Order | Phase | Tasks | Outcome |
|-------|-------|-------|---------|
| 1 | Critical Fixes | 1.1 → 1.8 | Auth is secure, rate limited, tokens expire |
| 2 | Core UX | 2.1 → 2.6 | Paginated API, email notifications, dashboard |
| 3 | DX & Deploy | 3.1 → 3.5 | Docker, CI, API docs, tests |
| 4 | Polish | 4.1 → 4.4 | File uploads, templates, webhooks |

### Per-Task Workflow

```
1. Read task in specs/plan.md
2. Make the exact code changes described
3. php artisan test      (must pass)
4. ./vendor/bin/pint     (zero issues)
5. git add + git commit  (use the commit message from plan.md)
6. Update specs/task-check.md — mark as ✅
7. Next task
```

Do NOT combine tasks. One commit per task.

---

## 3. Phase Gates — Do NOT Skip

After each phase, run the gate check:

| Phase | Gate |
|-------|------|
| 1 | `php artisan test` all pass. Login wrong password → 401. Rate limit → 429. Approve page styled. |
| 2 | Paginated API responses. Email queued on approval completion. Dashboard loads. |
| 3 | `docker compose up` → app accessible. CI green. API docs at `/docs`. |
| 4 | File upload works. Templates CRUD functional. Webhooks fire. Extension publish docs exist. |

**If a gate fails:** fix the issue immediately. Do not proceed to next phase with a failing gate.

---

## 4. Auto-Decision Policy

You are working autonomously. The user is NOT available for questions.

**When you encounter ambiguity:**
1. Pick the most pragmatic, YAGNI-compliant option
2. Document the decision in `specs/decisions.md` — one line per decision
3. Move on

**What counts as "pragmatic":**
- Prefer fewer dependencies
- Prefer simpler implementation
- Prefer the pattern already used in the codebase
- If the plan says "X or Y" — pick the first one
- If the plan is silent — match existing Laravel 13 conventions

**Do NOT:**
- Add abstractions "for later"
- Gold-plate with unnecessary features
- Rewrite working code that the plan didn't target
- Change the tech stack (Laravel 13, Sanctum, Plasmo, Tailwind 4 stay)

---

## 5. Tracking

At the end of each task, edit `specs/task-check.md` and mark it `✅`. The user will review this file.

At the end of each phase, add a section header in `specs/decisions.md`:

```markdown
## Phase N Decisions

- [task-id]: [decision] — [brief reason]
```

---

## 6. Final Handoff

When ALL 4 phases are complete and all gates pass:

1. Run `php artisan test` one final time — all must pass
2. Run `./vendor/bin/pint --test` — zero issues
3. Create a Pull Request with this body:

```markdown
## Summary
Prototype → Production-ready. All 4 phases complete.

## What Changed
- Phase 1: Fixed auth security (password verify, token expiry, rate limiting), improved approve page
- Phase 2: Paginated API with filters, email notifications, approval reminders, dashboard
- Phase 3: Docker, CI/CD, API versioning, expanded tests, OpenAPI docs
- Phase 4: File uploads, templates, webhooks, extension publishing guide

## Gates
- [x] `php artisan test` — all passing (16+ tests)
- [x] `./vendor/bin/pint --test` — zero issues
- [x] `docker compose up` — app accessible
- [x] API docs at `/docs`

## Auto-Approved Decisions
[Copy-paste contents of specs/decisions.md here]

## Testing
- Unit/Feature tests: [N] passing
- Manual: login, create approval, approve via link, email received
```

---

## 7. Reference Commands

```bash
php artisan serve            # Start dev server (port 8000)
php artisan test             # Run all tests
php artisan test --filter=Foo # Run specific test
php artisan migrate:fresh    # Reset + re-run all migrations
php artisan queue:work       # Process queued jobs
php artisan make:model Foo   # Create model
php artisan make:resource Foo # Create API resource
php artisan make:command Foo # Create artisan command
php artisan scribe:generate  # Generate API docs
./vendor/bin/pint            # Fix code style
./vendor/bin/pint --test     # Check code style (CI)
docker compose up            # Production mode
```

---

**Begin.** Start with Task 1.1.
