# Approvely — Implementation Plan

> **For AI coding agents:** Execute tasks phase-by-phase, in order. Each phase gates the next.  
> **For subagent-driven workflow:** One task = one `delegate_task` call. Review output before next task.  
> **Commit strategy:** One commit per task. Conventional commits (`feat:`, `fix:`, `refactor:`, `chore:`).

---

## Phase 1: Critical Fixes (Foundation)

> **Outcome:** Production-safe foundation. No auth bypass, proper token expiry, validated inputs.

---

### Task 1.1: Fix login — add password verification

**Files:** `app/Http/Controllers/AuthController.php`

**Problem:** `login()` finds user by email and issues token without checking password.

**Fix:**

```php
public function login(Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string|min:8',
    ]);

    $user = User::where('email', $request->email)->first();
    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json(['error' => 'Invalid credentials'], 401);
    }
    $token = $user->createToken('auth')->plainTextToken;
    return ['user' => $user, 'token' => $token];
}
```

**Verification:** `php artisan test --filter=can_create_approval` — still passes. Manual: POST `/api/login` with wrong password → 401.

**Commit:** `fix: add password verification to login endpoint`

---

### Task 1.2: Fix register — accept password, validate strength

**Files:** `app/Http/Controllers/AuthController.php`

**Problem:** Password hardcoded to `'default'`. Every user has same password.

**Fix:**

```php
public function register(Request $request) {
    $data = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users',
        'phone' => 'nullable|string|max:20',
        'password' => 'required|string|min:8|confirmed',
    ]);
    $data['password'] = Hash::make($data['password']);
    $user = User::create($data);
    $token = $user->createToken('auth')->plainTextToken;
    return ['user' => $user, 'token' => $token];
}
```

**Verification:** POST `/api/register` without password → 422. With `password=12345678` + `password_confirmation=12345678` → 201.

**Commit:** `fix: require password on registration, validate strength`

---

### Task 1.3: Add rate limiting to auth routes

**Files:** `routes/api.php`

**Problem:** No rate limit on login/register — brute-force vector.

**Fix:**

```php
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});
```

**Verification:** Hit `/api/login` 6 times in 1 minute → 429 Too Many Requests.

**Commit:** `fix: add rate limiting to login/register endpoints`

---

### Task 1.4: Set Sanctum token expiration

**Files:** `config/sanctum.php`

**Problem:** `'expiration' => null` — tokens valid forever, no auto-expiry.

**Fix:**

```php
'expiration' => 60 * 24 * 30, // 30 days in minutes
```

**Verification:** Check `personal_access_tokens` table — newly issued tokens have `expires_at` set 30 days out.

**Commit:** `fix: set Sanctum token expiration to 30 days`

---

### Task 1.5: Validate document_url in StoreApprovalRequest

**Files:** `app/Http/Requests/StoreApprovalRequest.php`

**Problem:** `document_url` field has no validation rules — any string accepted.

**Fix:**

```php
'document_url' => 'nullable|url|max:2048',
```

Add to `rules()` array after `'description'`.

**Verification:** POST approval with `document_url=not-a-url` → 422.

**Commit:** `fix: validate document_url as URL`

---

### Task 1.6: Improve approve.blade.php view

**Files:** `resources/views/approve.blade.php`

**Problem:** Bare HTML — no layout, no loading state, no error handling UI, no CSRF meta.

**Fix:** Replace with proper Tailwind-styled Blade template:

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Approve: {{ $approval->title }} — Approvely</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-lg w-full bg-white rounded-xl shadow-lg p-8">
        <div class="text-center mb-6">
            <div class="mx-auto w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mb-3">
                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $approval->title }}</h1>
            @if($approval->description)
                <p class="mt-2 text-gray-600">{{ $approval->description }}</p>
            @endif
        </div>

        <div class="border-t border-gray-200 pt-4 mb-6">
            <p class="text-sm text-gray-500">Approver: <span class="font-medium text-gray-900">{{ $approver->name }}</span></p>
            <p class="text-sm text-gray-500 mt-1">Status: <span id="status-display" class="font-semibold uppercase @if($approver->status === 'approved') text-green-600 @elseif($approver->status === 'rejected') text-red-600 @else text-yellow-600 @endif">{{ $approver->status }}</span></p>
        </div>

        @if($approver->status === 'pending')
            <div id="actions" class="flex gap-3">
                <button onclick="decide('approved')" class="flex-1 py-3 px-4 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition-colors">
                    ✅ Approve
                </button>
                <button onclick="decide('rejected')" class="flex-1 py-3 px-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition-colors">
                    ❌ Reject
                </button>
            </div>
            <div id="loading" class="hidden text-center py-4 text-gray-500">
                Processing your decision...
            </div>
        @endif

        <div id="error" class="hidden mt-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm"></div>
        <div id="success" class="hidden mt-4 p-3 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm"></div>
    </div>

    <script>
        function decide(status) {
            document.getElementById('actions').classList.add('hidden');
            document.getElementById('loading').classList.remove('hidden');

            fetch(`/api/approvers/{{ $approver->token }}/decide`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ status: status })
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || data.message || 'Unknown error');
                return data;
            })
            .then(data => {
                document.getElementById('loading').classList.add('hidden');
                document.getElementById('status-display').innerText = data.approver.status;
                document.getElementById('status-display').className =
                    data.approver.status === 'approved' ? 'font-semibold uppercase text-green-600' :
                    data.approver.status === 'rejected' ? 'font-semibold uppercase text-red-600' :
                    'font-semibold uppercase text-yellow-600';
                const msg = document.getElementById('success');
                msg.classList.remove('hidden');
                msg.innerText = 'Decision recorded successfully!';
            })
            .catch(error => {
                document.getElementById('loading').classList.add('hidden');
                document.getElementById('actions').classList.remove('hidden');
                const msg = document.getElementById('error');
                msg.classList.remove('hidden');
                msg.innerText = 'Error: ' + error.message;
            });
        }
    </script>
</body>
</html>
```

**Verification:** Open approve page — styled correctly. Click Approve → loading state → success message. Simulate network error → error message shown, buttons reappear.

**Commit:** `feat: improve approve page with Tailwind UI, loading/error states`

---

### Task 1.7: Update .env.example with all required vars

**Files:** `.env.example`

**Problem:** Missing `FONNTE_TOKEN` and `SANCTUM_TOKEN_PREFIX`.

**Fix:** Append to `.env.example`:

```env
# Approvely — Fonnte (WhatsApp Notification)
FONNTE_TOKEN=

# Sanctum Token Prefix (for GitHub secret scanning compatibility)
SANCTUM_TOKEN_PREFIX=
```

**Commit:** `chore: add missing env vars to .env.example`

---

### Task 1.8: Fix extension — use chrome.storage.local instead of localStorage

**Files:** `extension/src/popup.tsx`

**Problem:** API token stored in `localStorage` — accessible by any script on any page.

**Fix:**

```tsx
import { useState, useEffect } from 'react';

function IndexPopup() {
  const [serverUrl, setServerUrl] = useState('http://localhost:8000');
  const [token, setToken] = useState('');
  const [status, setStatus] = useState('');

  useEffect(() => {
    chrome.storage.local.get(['serverUrl', 'token'], (result) => {
      if (result.serverUrl) setServerUrl(result.serverUrl);
      if (result.token) setToken(result.token);
    });
  }, []);

  async function testConnection() {
    try {
      const r = await fetch(serverUrl + '/api/approvals', {
        headers: { 'Authorization': 'Bearer ' + token }
      });
      if (r.ok) setStatus('✅ Connected!');
      else setStatus('❌ Not connected (status ' + r.status + ')');
    } catch { setStatus('❌ Server unreachable'); }
  }

  async function saveSettings() {
    await chrome.storage.local.set({ serverUrl, token });
    setStatus('⚙️ Settings saved');
    setTimeout(() => setStatus(''), 2000);
  }

  return (
    <div style={{ width: 320, padding: 16, fontFamily: 'system-ui' }}>
      <h2 style={{ fontSize: 16, marginBottom: 8 }}>✅ Approvely</h2>
      <p style={{ fontSize: 12, color: '#888', marginBottom: 12 }}>Approval bisnis tanpa hilang di email dan chat</p>

      <div style={{ marginBottom: 8 }}>
        <label style={{ fontSize: 12, color: '#666' }}>Server URL</label>
        <input value={serverUrl} onChange={e => setServerUrl(e.target.value)}
          style={{ width: '100%', padding: 6, borderRadius: 6, border: '1px solid #ddd', fontSize: 12, marginTop: 4 }} />
      </div>

      <div style={{ marginBottom: 8 }}>
        <label style={{ fontSize: 12, color: '#666' }}>API Token</label>
        <input type="password" value={token} onChange={e => setToken(e.target.value)}
          style={{ width: '100%', padding: 6, borderRadius: 6, border: '1px solid #ddd', fontSize: 12, marginTop: 4 }} />
      </div>

      <div style={{ display: 'flex', gap: 8 }}>
        <button onClick={saveSettings}
          style={{ flex: 1, padding: 8, background: '#6b7280', color: 'white', border: 'none', borderRadius: 6, cursor: 'pointer', fontSize: 13 }}>
          Save
        </button>
        <button onClick={testConnection}
          style={{ flex: 1, padding: 8, background: '#4f46e5', color: 'white', border: 'none', borderRadius: 6, cursor: 'pointer', fontSize: 13 }}>
          Test
        </button>
      </div>

      {status && <p style={{ fontSize: 12, marginTop: 8, textAlign: 'center' }}>{status}</p>}

      <div style={{ marginTop: 12, padding: 8, background: '#f5f5f5', borderRadius: 6, fontSize: 11, color: '#888' }}>
        <b>Fitur:</b>
        <ul style={{ margin: '4px 0 0 16px' }}>
          <li>Capture approval links dari email</li>
          <li>Quick approve/reject</li>
          <li>Notifikasi status update</li>
        </ul>
      </div>
    </div>
  );
}

export default IndexPopup;
```

**Verification:** Build extension. Set token + URL. Token persists across popup closes. Not visible in DevTools → Application → Local Storage.

**Commit:** `fix: use chrome.storage.local instead of localStorage for API token`

---

## Phase 2: Core UX & Backend Enhancements

> **Outcome:** Polished API with pagination, filtering, resources, email fallback, and a proper dashboard.

---

### Task 2.1: Add API Resource classes

**Files:**
- `app/Http/Resources/ApprovalResource.php` (new)
- `app/Http/Resources/ApproverResource.php` (new)
- `app/Http/Resources/AuditLogResource.php` (new)
- `app/Http/Controllers/ApprovalController.php`

**Implementation:** Use `php artisan make:resource` then wire into controller:

```php
// ApprovalResource.php
public function toArray(Request $request): array {
    return [
        'id' => $this->id,
        'title' => $this->title,
        'description' => $this->description,
        'document_url' => $this->document_url,
        'status' => $this->status,
        'approvers' => ApproverResource::collection($this->whenLoaded('approvers')),
        'audit_logs' => AuditLogResource::collection($this->whenLoaded('auditLogs')),
        'created_at' => $this->created_at,
        'updated_at' => $this->updated_at,
    ];
}
```

Update controller returns to use resources:
```php
return ApprovalResource::collection($approvals);
return new ApprovalResource($approval->load('approvers'));
```

**Verification:** GET `/api/approvals` → JSON keys are camelCase, nested approvers included only when loaded.

**Commit:** `feat: add API resource classes for consistent JSON shape`

---

### Task 2.2: Add pagination + filtering to approvals index

**Files:** `app/Http/Controllers/ApprovalController.php`

**Changes:**

```php
public function index(Request $request) {
    $query = Approval::where('user_id', $request->user()->id)
        ->with('approvers')
        ->orderBy('created_at', 'desc');

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->search . '%');
    }

    return ApprovalResource::collection($query->paginate(20));
}
```

**Verification:** GET `/api/approvals?status=pending` → filtered. GET `/api/approvals?search=PO` → only matching titles. Response includes `links`, `meta` pagination keys.

**Commit:** `feat: add pagination, status filter, and search to approvals index`

---

### Task 2.3: Add email notification fallback

**Files:**
- `app/Mail/ApprovalDecided.php` (new)
- `app/Jobs/SendWhatsAppNotification.php`

**Changes:**

```php
// ApprovalDecided.php — Mail mailable
php artisan make:mail ApprovalDecided --markdown=mail.approval-decided
```

Modify `SendWhatsAppNotification::handle()` to also send email:

```php
use App\Mail\ApprovalDecided;
use Illuminate\Support\Facades\Mail;

public function handle(): void {
    $creator = $this->approval->user;

    // Always send email
    if ($creator->email) {
        Mail::to($creator->email)->queue(new ApprovalDecided($this->approval));
    }

    // WhatsApp is bonus
    $token = config('services.fonnte.token');
    if (!$token) {
        Log::info('Fonnte token not set. WhatsApp notification skipped. Email sent.');
        return;
    }
    // ... rest of WhatsApp logic
}
```

**Verification:** Complete approval lifecycle → email queued (check `jobs` table or `mail` log).

**Commit:** `feat: add email notification as fallback to WhatsApp`

---

### Task 2.4: Add due_date + approver notes to schema

**Files:**
- `database/migrations/2026_08_01_000001_add_due_date_to_approvals.php` (new)
- `database/migrations/2026_08_01_000002_add_notes_to_decide.php` (new)
- `app/Http/Requests/DecideApprovalRequest.php`
- `app/Models/Approval.php`

**Migration 1:**

```php
Schema::table('approvals', function (Blueprint $table) {
    $table->timestamp('due_date')->nullable()->after('status');
});
```

**Migration 2:** (approver notes already has `notes` column in schema — good). Update `DecideApprovalRequest` to accept `notes`:

```php
'status' => 'required|in:approved,rejected',
'notes' => 'nullable|string|max:1000',
```

Update `decide()` to save notes:

```php
$approver->update([
    'status' => $status,
    'decided_at' => now(),
    'notes' => $request->validated()['notes'] ?? null,
]);
```

**Verification:** POST decide with `notes: "Looks good, but fix typo on page 3"` → stored in DB.

**Commit:** `feat: add due_date to approvals and notes to approver decisions`

---

### Task 2.5: Add Artisan command for daily pending reminders

**Files:** `app/Console/Commands/SendPendingReminders.php` (new)

```php
php artisan make:command SendPendingReminders
```

```php
protected $signature = 'approvely:send-reminders';

public function handle() {
    $approvers = Approver::where('status', 'pending')
        ->whereHas('approval', fn($q) => $q->where('status', 'pending'))
        ->with('approval.user')
        ->get();

    foreach ($approvers as $approver) {
        if ($approver->email) {
            Mail::to($approver->email)->queue(new PendingReminder($approver));
        }
    }

    $this->info("Sent {$approvers->count()} reminders.");
}
```

Register in `routes/console.php`:

```php
Schedule::command('approvely:send-reminders')->dailyAt('09:00');
```

**Verification:** `php artisan approvely:send-reminders` — sends emails for all pending approvals with approver emails.

**Commit:** `feat: add daily reminder command for pending approvals`

---

### Task 2.6: Build minimal dashboard Blade view

**Files:**
- `resources/views/dashboard.blade.php` (new)
- `routes/web.php`

**Route:**

```php
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth:sanctum');
```

**Content:** Tailwind-styled page with:
- Welcome header + user name
- Quick stats cards (total, pending, approved, rejected)
- Link to Chrome extension / API docs

(Full Blade template — see PRD for complete markup)

**Verification:** Visit `/dashboard` → styled page appears.

**Commit:** `feat: add minimal dashboard view`

---

## Phase 3: Developer Experience & Deployment

> **Outcome:** Easy to self-host, CI-verified, API documented.

---

### Task 3.1: Dockerize

**Files:**
- `Dockerfile` (new)
- `docker-compose.yml` (new)
- `.dockerignore` (new)

**Dockerfile:**

```dockerfile
FROM php:8.3-cli-alpine AS builder
RUN apk add --no-cache nodejs npm
WORKDIR /app
COPY . .
RUN cp .env.example .env
RUN composer install --no-dev --optimize-autoloader
RUN npm ci && npm run build

FROM php:8.3-fpm-alpine
RUN apk add --no-cache nginx sqlite
WORKDIR /app
COPY --from=builder /app /app
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
EXPOSE 80
CMD ["sh", "-c", "php artisan migrate --force && php-fpm && nginx -g 'daemon off;'"]
```

**docker-compose.yml:**

```yaml
services:
  app:
    build: .
    ports:
      - "8080:80"
    volumes:
      - sqlite_data:/app/database
    environment:
      - APP_ENV=production
      - APP_KEY=${APP_KEY}
      - DB_CONNECTION=sqlite
      - FONNTE_TOKEN=${FONNTE_TOKEN}
volumes:
  sqlite_data:
```

**Commit:** `feat: add Dockerfile and docker-compose`

---

### Task 3.2: GitHub Actions CI

**Files:** `.github/workflows/ci.yml` (new)

```yaml
name: CI
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: php-actions/composer@v6
      - name: Setup .env
        run: cp .env.example .env
      - name: Generate key
        run: php artisan key:generate
      - name: Run tests
        run: php artisan test --parallel
  lint:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: php-actions/composer@v6
      - name: Run Pint
        run: ./vendor/bin/pint --test
```

**Commit:** `ci: add GitHub Actions workflow`

---

### Task 3.3: Add API version prefix

**Files:** `routes/api.php`

**Changes:** Wrap all routes in prefix:

```php
Route::prefix('v1')->group(function () {
    // ... all existing routes
});
```

Also nest the `throttle` groups inside.

**Verification:** `/api/v1/approvals` works. `/api/approvals` → 404.

**Commit:** `feat: add API version prefix (/api/v1/)`

---

### Task 3.4: Expand test coverage

**Files:** `tests/Feature/ApprovalControllerTest.php`

**New tests:**

```php
#[Test] public function login_fails_with_wrong_password() { ... }
#[Test] public function login_fails_with_nonexistent_user() { ... }
#[Test] public function register_validates_password_length() { ... }
#[Test] public function index_paginates() { ... }
#[Test] public function index_filters_by_status() { ... }
#[Test] public function decide_rejects_expired_token() { ... }
#[Test] public function decide_accepts_optional_notes() { ... }
#[Test] public function unauthenticated_cannot_access_approvals() { ... }
```

**Verification:** `php artisan test` → 16+ tests, all passing.

**Commit:** `test: expand coverage to 16+ tests including auth and edge cases`

---

### Task 3.5: Add OpenAPI documentation

**Files:** `config/scribe.php` (after installing scribe)

```bash
composer require --dev knuckleswtf/scribe
php artisan scribe:generate
```

**Verification:** Visit `/docs` → interactive API docs.

**Commit:** `docs: add Scribe API documentation`

---

## Phase 4: Production Polish

> **Outcome:** Portfolio-ready. Templates, webhooks, file uploads.

---

### Task 4.1: Add document file upload support

**Files:**
- `config/filesystems.php` — ensure `local` disk configured
- `app/Http/Requests/StoreApprovalRequest.php`
- `app/Http/Controllers/ApprovalController.php`

**Changes:**

```php
'document' => 'nullable|file|max:10240|mimes:pdf,doc,docx,png,jpg,jpeg',
```

In controller:

```php
if ($request->hasFile('document')) {
    $path = $request->file('document')->store('documents');
    $data['document_url'] = Storage::url($path);
}
```

**Verification:** Upload PDF via POST `/api/v1/approvals` (multipart) → file stored, URL returned.

**Commit:** `feat: add document file upload support`

---

### Task 4.2: Add approval templates

**Files:**
- `database/migrations/2026_08_01_000003_create_approval_templates_table.php` (new)
- `app/Models/ApprovalTemplate.php` (new)

**Schema:**

```php
Schema::create('approval_templates', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->text('description')->nullable();
    $table->json('approver_names'); // ["Manager", "HR", "Finance"]
    $table->timestamps();
});
```

**Commit:** `feat: add approval templates for reusable flows`

---

### Task 4.3: Add webhook dispatch on status change

**Files:**
- `database/migrations/2026_08_01_000004_create_webhooks_table.php` (new)
- `app/Models/Webhook.php` (new)
- `app/Jobs/DispatchWebhook.php` (new)

**Flow:** When approval status changes to `fully_approved` or `fully_rejected`, dispatch `DispatchWebhook` job that POSTs to registered URLs.

**Commit:** `feat: add webhook dispatch on approval completion`

---

### Task 4.4: Extension — publish pipeline docs

**Files:** `extension/PUBLISHING.md` (new)

Document Chrome Web Store submission steps: build, zip, upload, privacy policy requirements.

**Commit:** `docs: add extension publishing guide`
