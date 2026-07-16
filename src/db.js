import pg from 'pg';
import dotenv from 'dotenv';
dotenv.config();
const pool = new pg.Pool({ connectionString: process.env.DATABASE_URL });
export default pool;

export async function getOrCreateUser(email, name, phone) {
  const { rows } = await pool.query(
    'INSERT INTO users (email,name,phone) VALUES ($1,$2,$3) ON CONFLICT (email) DO UPDATE SET name=$2, phone=$3 RETURNING *',
    [email, name, phone || null]);
  return rows[0];
}
export async function createRequest(creatorId, { title, description, documentUrl }) {
  const { rows } = await pool.query(
    'INSERT INTO requests (creator_id,title,description,document_url) VALUES ($1,$2,$3,$4) RETURNING *',
    [creatorId, title, description || null, documentUrl || null]);
  return rows[0];
}
export async function getRequests(userId) {
  const { rows } = await pool.query('SELECT * FROM requests WHERE creator_id=$1 ORDER BY created_at DESC', [userId]);
  return rows;
}
export async function getRequest(id) {
  const { rows } = await pool.query('SELECT * FROM requests WHERE id=$1', [id]);
  return rows[0];
}
export async function addApprovers(requestId, approvers) {
  const results = [];
  for (const a of approvers) {
    const { rows } = await pool.query(
      'INSERT INTO approvers (request_id,name,email,phone) VALUES ($1,$2,$3,$4) RETURNING *',
      [requestId, a.name, a.email || null, a.phone || null]);
    results.push(rows[0]);
  }
  return results;
}
export async function getApprovers(requestId) {
  const { rows } = await pool.query('SELECT * FROM approvers WHERE request_id=$1 ORDER BY id', [requestId]);
  return rows;
}
export async function decideApprover(approverId, status, notes) {
  const { rows } = await pool.query(
    'UPDATE approvers SET status=$1, notes=$3, decided_at=NOW() WHERE id=$2 RETURNING *',
    [status, approverId, notes || null]);
  return rows[0];
}
export async function logAudit(requestId, action, actor, details) {
  await pool.query(
    'INSERT INTO audit_log (request_id,action,actor,details) VALUES ($1,$2,$3,$4)',
    [requestId, action, actor || null, details || null]);
}
export async function getAuditLog(requestId) {
  const { rows } = await pool.query('SELECT * FROM audit_log WHERE request_id=$1 ORDER BY created_at', [requestId]);
  return rows;
}
