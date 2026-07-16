<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Approve: {{ $approval->title }}</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}body{font-family:system-ui;background:#fafafa;color:#1a1a1a;min-height:100vh;display:flex;align-items:center;justify-content:center}
.card{background:#fff;border-radius:16px;padding:2rem;max-width:500px;width:90%;box-shadow:0 4px 24px rgba(0,0,0,.08);text-align:center}
h1{font-size:1.3rem;margin-bottom:.5rem}.desc{color:#666;margin-bottom:1.5rem}
.status{padding:.5rem 1rem;border-radius:8px;display:inline-block;margin-bottom:1.5rem;font-weight:600}
.status-pending{background:#fef3c7;color:#d97706}.status-approved{background:#d1fae5;color:#065f46}.status-rejected{background:#fee2e2;color:#991b1b}
.actions{display:flex;gap:.8rem;justify-content:center;margin-top:1rem}
button{padding:.7rem 2rem;border-radius:8px;border:none;font-size:1rem;cursor:pointer;font-weight:600}
.btn-approve{background:#10b981;color:#fff}.btn-reject{background:#ef4444;color:#fff}
.authority{color:#999;font-size:.8rem;margin-top:1rem}
</style></head>
<body>
<div class="card">
<h1>{{ $approval->title }}</h1>
<p class="desc">{{ $approval->description ?? 'No description' }}</p>
<div class="authority">Approver: <b>{{ $approver->name }}</b></div>
<div class="status status-{{ $approver->status }}">{{ $approver->status }}</div>
@if($approver->status === 'pending')
<div class="actions">
<form method="POST" action="/api/approvers/{{ $approver->id }}/decide" style="display:inline">
@csrf
<input type="hidden" name="status" value="approved">
<button type="submit" class="btn-approve">✅ Approve</button>
</form>
<form method="POST" action="/api/approvers/{{ $approver->id }}/decide" style="display:inline">
@csrf
<input type="hidden" name="status" value="rejected">
<button type="submit" class="btn-reject">❌ Reject</button>
</form>
</div>
@endif
</div>
</body></html>
