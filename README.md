# ✅ Approvely

> Approval bisnis tanpa hilang di email dan chat.

## 📝 Description

Approvely is a business approval tool designed to streamline the request and approval process.
- **What it does:** Allows users to create approval requests with multiple approvers.
- **User Flow:** Creator creates a request → Shares unique public links with approvers → Approver clicks the link → Approves/Rejects the request → Creator is notified via WhatsApp when all approvers have decided.
- **Architecture:**
  - **Backend:** Laravel 11 (PHP 8.2+) providing RESTful APIs.
  - **Extension:** Plasmo (Manifest V3) Chrome Extension with a Gmail content script to detect approval links.
  - **Notifications:** Fonnte API for sending WhatsApp messages.

## 🚀 Tech Stack

| Layer | Tech |
|-------|------|
| Frontend | React (Plasmo Chrome Extension) |
| Backend | Laravel + Sanctum |
| Database | PostgreSQL |
| WhatsApp | Fonnte API |
| Extension | Plasmo (Manifest V3) |

## 📦 Features

- ✅ Create approval requests with multiple approvers.
- ✅ Unique, cryptographically random, shareable links per approver (no login needed, time-limited).
- ✅ Approve/Reject via a secure public page.
- ✅ Auto-notify creator when all approvers make a decision.
- ✅ WhatsApp notification via Fonnte.
- ✅ Full audit trail (IP address, user agent, timestamps).
- ✅ Chrome Extension (Gmail content script) to highlight approval links.

## 🏁 Quick Start

### Backend

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

### Docker Deployment

To deploy via Docker (Laravel Sail), run:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
```

### Extension

See `extension/README.md` for full details.

```bash
cd extension
npm install
npm run dev    # Development mode
npm run build  # Production build
```

## 🔧 Environment Variables

```env
# Laravel
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=approvely
DB_USERNAME=your_user
DB_PASSWORD=your_pass

# Important: Fonnte token for WhatsApp notifications
FONNTE_TOKEN=your_token
```

## 📡 API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/register` | ❌ | Register |
| POST | `/api/login` | ❌ | Login |
| GET | `/api/approvals` | ✅ | List approvals |
| POST | `/api/approvals` | ✅ | Create approval |
| GET | `/api/approvals/:id` | ✅ | Approval detail |
| POST | `/api/approvers/:token/decide` | ❌ | Approve/Reject (Public, Rate Limited) |
| GET | `/api/approve/:token` | ❌ | Public approve page (Rate Limited) |

**Security Note:**
The public endpoints (`/api/approvers/:token/decide` and `/api/approve/:token`) are unauthenticated by design. Security is enforced via cryptographically secure, random tokens that expire after 7 days. These endpoints are also rate-limited to prevent brute-forcing.

## 🔌 Chrome Extension

The extension (`extension/`) provides:
- **Popup**: Server connection test.
- **Gmail Content Script**: Detects `/approve/` links in emails and adds an Approvely badge.

See `extension/README.md` for packaging and publishing instructions.

## 📂 Project Structure

```
approvely/
├── app/
│   ├── Http/Controllers/
│   │   ├── ApprovalController.php
│   │   └── AuthController.php
│   ├── Http/Requests/
│   │   ├── StoreApprovalRequest.php
│   │   └── DecideApprovalRequest.php
│   ├── Jobs/
│   │   └── SendWhatsAppNotification.php
│   └── Models/
│       ├── Approval.php
│       ├── Approver.php
│       └── AuditLog.php
├── database/migrations/
├── extension/
│   ├── src/
│   │   ├── popup.tsx
│   │   ├── contents/gmail.ts
│   │   └── background.ts
│   ├── package.json
│   ├── manifest.json
│   └── README.md
├── routes/
│   ├── api.php
│   └── web.php
├── resources/views/approve.blade.php
└── .env.example
```

## 📄 License

MIT
