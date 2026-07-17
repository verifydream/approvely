# ✅ Approvely

> Approval bisnis tanpa hilang di email dan chat.

## 🚀 Tech Stack

| Layer | Tech |
|-------|------|
| Frontend | React (Plasmo Chrome Extension) |
| Backend | Laravel 13 + Sanctum |
| Database | PostgreSQL |
| WhatsApp | Fonnte API |
| Extension | Plasmo (Manifest V3) |

## 📦 Features

- ✅ Create approval requests with multiple approvers
- ✅ Unique shareable links per approver (no login needed)
- ✅ Approve/Reject via public page
- ✅ Auto-notify creator when all decide
- ✅ WhatsApp notification via Fonnte
- ✅ Full audit trail
- ✅ Chrome Extension (Gmail content script)

## 🏁 Quick Start

### Backend
```bash
cp .env.example .env
composer install
php artisan migrate
php artisan serve
```

### Extension
```bash
cd extension
npm install
npm run dev  # Development mode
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
| POST | `/api/approvers/:id/decide` | ❌ | Approve/Reject |
| GET | `/approve/:id/:approverId` | ❌ | Public approve page |

## 🔌 Chrome Extension

The extension (`extension/`) provides:
- **Popup**: Server connection test
- **Gmail Content Script**: Detects `/approve/` links in emails and adds Approvely badge

## 📂 Project Structure

```
approvely/
├── app/
│   ├── Http/Controllers/
│   │   ├── ApprovalController.php
│   │   └── AuthController.php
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
│   └── manifest.json
├── routes/
│   ├── api.php
│   └── web.php
├── resources/views/approve.blade.php
└── .env.example
```

## 📄 License

MIT
