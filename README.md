# ✅ Approvely

> Approval bisnis tanpa hilang di email dan chat.

## Fitur

- **Create Approval Request** — Buat request dengan daftar approver
- **Shareable Links** — Link unik per approver, tanpa login
- **Approve/Reject** — Approver klik link, langsung decide
- **Auto-completion** — Semua approve → auto-notify creator
- **Audit Trail** — Semua aksi tercatat
- **WhatsApp Notification** — Creator notif saat semua sudah decide

## Tech Stack

- Node.js + Express
- PostgreSQL
- Fonnte API (WhatsApp)

## Quick Start

```bash
cp .env.example .env
npm install
npm run db:migrate
npm run dev
```

## Chrome Extension (Coming Soon)

Skeleton di `extension/` — basic content script untuk capture approval links dari Gmail.

## License

MIT
