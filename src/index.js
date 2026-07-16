import express from 'express';
import { nanoid } from 'nanoid';
import dotenv from 'dotenv';
import * as db from './db.js';
import { sendMessage } from './fonnte.js';

dotenv.config();
const app = express();
app.use(express.json());

app.get('/health', (_, res) => res.json({ status: 'ok', service: 'approvely' }));

// --- Auth ---
app.post('/api/auth', async (req, res) => {
  const { email, name, phone } = req.body;
  const user = await db.getOrCreateUser(email, name, phone);
  res.json(user);
});

// --- Requests ---
app.get('/api/users/:email/requests', async (req, res) => {
  const user = await db.getOrCreateUser(req.params.email, '');
  const requests = await db.getRequests(user.id);
  res.json(requests);
});
app.post('/api/users/:email/requests', async (req, res) => {
  const user = await db.getOrCreateUser(req.params.email, '');
  const request = await db.createRequest(user.id, req.body);
  // Add approvers
  if (req.body.approvers?.length) {
    await db.addApprovers(request.id, req.body.approvers);
  }
  await db.logAudit(request.id, 'created', user.name || user.email, 'Request created');
  res.json(request);
});
app.get('/api/requests/:id', async (req, res) => {
  const request = await db.getRequest(parseInt(req.params.id));
  if (!request) return res.status(404).json({ error: 'Not found' });
  const approvers = await db.getApprovers(request.id);
  const audit = await db.getAuditLog(request.id);
  res.json({ ...request, approvers, audit });
});

// --- Public approval page (no auth needed) ---
app.get('/approve/:requestId/:approverId', async (req, res) => {
  const request = await db.getRequest(parseInt(req.params.requestId));
  if (!request) return res.status(404).send('Request not found');
  const approvers = await db.getApprovers(request.id);
  const approver = approvers.find(a => a.id === parseInt(req.params.approverId));
  if (!approver) return res.status(404).send('Approver not found');

  res.send(APPROVAL_PAGE
    .replace('{{TITLE}}', request.title)
    .replace('{{DESC}}', request.description || 'No description')
    .replace('{{APPROVER}}', approver.name)
    .replace('{{STATUS}}', approver.status)
    .replace('{{REQUEST_ID}}', request.id)
    .replace('{{APPROVER_ID}}', approver.id)
  );
});

// --- Approve/Reject ---
app.post('/api/approvers/:id/decide', async (req, res) => {
  const { status, notes } = req.body;
  if (!['approved', 'rejected'].includes(status)) return res.status(400).json({ error: 'Invalid status' });

  const approver = await db.decideApprover(parseInt(req.params.id), status, notes);
  if (!approver) return res.status(404).json({ error: 'Not found' });

  await db.logAudit(approver.request_id, status, approver.name, notes || `${status} by ${approver.name}`);

  // Check if all decided
  const allApprovers = await db.getApprovers(approver.request_id);
  const allDecided = allApprovers.every(a => a.status !== 'pending');

  if (allDecided) {
    const allApproved = allApprovers.every(a => a.status === 'approved');
    const finalStatus = allApproved ? 'approved' : 'rejected';
    await db.logAudit(approver.request_id, `fully_${finalStatus}`, 'system', `All ${allApprovers.length} approvers decided`);

    // Notify creator
    const request = await db.getRequest(approver.request_id);
    if (request) {
      const creator = (await db.pool.query('SELECT * FROM users WHERE id=$1', [request.creator_id])).rows[0];
      if (creator?.phone) {
        const emoji = allApproved ? '✅' : '❌';
        await sendMessage(creator.phone,
          `${emoji} *Approval ${finalStatus.toUpperCase()}*\n\n` +
          `Dokumen: ${request.title}\n` +
          `Semua ${allApprovers.length} approver sudah decide.\n\n` +
          allApprovers.map(a => `• ${a.name}: ${a.status}`).join('\n')
        );
      }
    }
  }

  res.json({ approver, allDecided, allApproved: allDecided && allApprovers.every(a => a.status === 'approved') });
});

// --- Dashboard HTML ---
app.get('/', (req, res) => { res.send(DASHBOARD_HTML); });

const DASHBOARD_HTML = `<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Approvely</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}body{font-family:system-ui;background:#fafafa;color:#1a1a1a;min-height:100vh}
.ctn{max-width:900px;margin:0 auto;padding:2rem 1rem}h1{font-size:1.5rem}.sub{color:#666;font-size:.85rem;margin-bottom:1.5rem}
.card{background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:1.2rem;margin-bottom:.8rem;box-shadow:0 1px 3px rgba(0,0,0,.04)}
input,select,textarea{background:#fff;border:1px solid #ddd;padding:.5rem .7rem;border-radius:6px;font-size:.85rem;width:100%;margin-bottom:.5rem}
button{background:#4f46e5;color:#fff;border:none;padding:.5rem 1rem;border-radius:6px;cursor:pointer;font-size:.85rem}button:hover{background:#4338ca}
.tag{display:inline-block;padding:2px 8px;border-radius:4px;font-size:.7rem;font-weight:600}
.tag-pending{background:#f59e0b22;color:#d97706}.tag-approved{background:#10b98122;color:#059669}.tag-rejected{background:#ef444422;color:#dc2626}
table{width:100%;border-collapse:collapse;font-size:.85rem}th{text-align:left;padding:.5rem;color:#666;border-bottom:1px solid #eee}
td{padding:.5rem;border-bottom:1px solid #f5f5f5}
.approver-status{display:flex;align-items:center;gap:.5rem;padding:.4rem 0}
.dot{width:8px;height:8px;border-radius:50%}.dot-pending{background:#f59e0b}.dot-approved{background:#10b981}.dot-rejected{background:#ef4444}
.empty{text-align:center;color:#999;padding:2rem}
.flex-between{display:flex;justify-content:space-between;align-items:center}
.link-box{background:#f5f5f5;border:1px solid #ddd;border-radius:6px;padding:.5rem .7rem;font-family:monospace;font-size:.75rem;word-break:break-all;margin-top:.3rem}
</style></head>
<body>
<div class="ctn">
<h1>✅ Approvely</h1>
<p class="sub">Approval bisnis tanpa hilang di email dan chat</p>
<div class="card"><div style="display:flex;gap:.5rem">
<input id="email" placeholder="Email" style="flex:1"><input id="name" placeholder="Nama">
<button onclick="login()">Masuk</button></div></div>
<div id="app" style="display:none">
<div class="flex-between" style="margin-bottom:1rem"><h3>Requests</h3><button onclick="showNew()">+ Request Baru</button></div>
<div id="list"></div>
<div id="new-form" style="display:none" class="card">
<h4 style="margin-bottom:.8rem;color:#4f46e5">Approval Request Baru</h4>
<input id="r-title" placeholder="Judul dokumen">
<textarea id="r-desc" rows="3" placeholder="Deskripsi..."></textarea>
<h5 style="margin:.8rem 0 .3rem;color:#666;font-size:.8rem">Approvers</h5>
<div id="approvers-list"></div>
<button onclick="addApprover()" style="background:#666;font-size:.75rem;margin-bottom:.8rem">+ Tambah Approver</button>
<div style="display:flex;gap:.5rem"><button onclick="createReq()">Kirim</button>
<button onclick="document.getElementById('new-form').style.display='none'" style="background:#999">Batal</button></div></div>
<div id="detail" style="display:none"></div>
</div></div>
<script>
let EM='';let appIdx=0;
function login(){EM=document.getElementById('email').value;const n=document.getElementById('name').value;
if(!EM)return;document.getElementById('app').style.display='block';loadList();}
async function loadList(){
  const r=await fetch('/api/users/'+EM+'/requests');const reqs=await r.json();
  const el=document.getElementById('list');
  if(!reqs.length){el.innerHTML='<div class="card empty">Belum ada request. Klik "+ Request Baru".'</div>';return;}
  el.innerHTML=reqs.map(r=>'<div class="card" onclick="viewReq('+r.id+')" style="cursor:pointer"><div class="flex-between"><b>'+r.title+'</b><span class="tag tag-'+r.status+'">'+r.status+'</span></div><span style="color:#999;font-size:.75rem">'+new Date(r.created_at).toLocaleDateString('id-ID')+'</span></div>').join('');
}
function showNew(){document.getElementById('new-form').style.display='block';appIdx=0;document.getElementById('approvers-list').innerHTML='';addApprover();}
function addApprover(){
  const d=document.getElementById('approvers-list');
  d.innerHTML+='<div style="display:flex;gap:.3rem;margin-bottom:.3rem"><input placeholder="Nama approver" id="a-name-'+appIdx+'" style="flex:1"><input placeholder="Email" id="a-email-'+appIdx+'" style="flex:1"></div>';
  appIdx++;
}
async function createReq(){
  const t=document.getElementById('r-title').value;if(!t)return;
  const approvers=[];
  for(let i=0;i<appIdx;i++){
    const n=document.getElementById('a-name-'+i)?.value;
    const e=document.getElementById('a-email-'+i)?.value;
    if(n)approvers.push({name:n,email:e||null});
  }
  await fetch('/api/users/'+EM+'/requests',{method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({title:t,description:document.getElementById('r-desc').value,approvers})});
  document.getElementById('new-form').style.display='none';loadList();
}
async function viewReq(id){
  const r=await fetch('/api/requests/'+id);const d=await r.json();
  const el=document.getElementById('detail');el.style.display='block';
  let h='<div class="card"><div class="flex-between" style="margin-bottom:1rem"><h3>'+d.title+'</h3><button onclick="document.getElementById(\\'detail\\').style.display=\\'none\\'" style="background:#ddd;color:#333">✕</button></div>';
  if(d.description)h+='<p style="color:#666;margin-bottom:1rem">'+d.description+'</p>';
  h+='<h4 style="margin-bottom:.5rem;color:#4f46e5">Approval Links (share dengan approver):</h4>';
  d.approvers.forEach(a=>{
    const link=location.origin+'/approve/'+d.id+'/'+a.id;
    h+='<div style="margin-bottom:.5rem"><div class="approver-status"><div class="dot dot-'+a.status+'"></div><b>'+a.name+'</b> <span class="tag tag-'+a.status+'">'+a.status+'</span></div>';
    h+='<div class="link-box">'+link+'</div></div>';
  });
  if(d.audit.length){
    h+='<h4 style="margin:1rem 0 .5rem;color:#999;font-size:.8rem">Audit Log:</h4>';
    d.audit.forEach(a=>{h+='<div style="font-size:.75rem;color:#888;padding:.2rem 0">• '+new Date(a.created_at).toLocaleString('id-ID')+' — <b>'+a.action+'</b> by '+(a.actor||'—')+'</div>';});}
  h+='</div>';el.innerHTML=h;
}
</script></body></html>`;

const APPROVAL_PAGE = `<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Approve: {{TITLE}}</title>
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
<h1>{{TITLE}}</h1>
<p class="desc">{{DESC}}</p>
<div class="authority">Approver: <b>{{APPROVER}}</b></div>
<div class="status status-{{STATUS}}">{{STATUS}}</div>
{{#if pending}}
<div class="actions">
<button class="btn-approve" onclick="decide('approved')">✅ Approve</button>
<button class="btn-reject" onclick="decide('rejected')">❌ Reject</button>
</div>
{{/if}}
</div>
<script>
const STATUS='{{STATUS}}';
if(STATUS!=='pending'){
  document.querySelector('.actions')?.remove();
}
async function decide(status){
  await fetch('/api/approvers/{{APPROVER_ID}}/decide',{
    method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({status})
  });
  location.reload();
}
</script>
</body></html>`;

const PORT = process.env.PORT || 3006;
app.listen(PORT, '0.0.0.0', () => console.log(`✅ Approvely running on port ${PORT}`));
