import pg from 'pg';
import dotenv from 'dotenv';
dotenv.config();
const pool = new pg.Pool({ connectionString: process.env.DATABASE_URL });
const SCHEMA = `
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY, email TEXT UNIQUE NOT NULL, name TEXT, phone TEXT, created_at TIMESTAMPTZ DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS requests (
  id SERIAL PRIMARY KEY, creator_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
  title TEXT NOT NULL, description TEXT, document_url TEXT,
  status TEXT DEFAULT 'pending', created_at TIMESTAMPTZ DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS approvers (
  id SERIAL PRIMARY KEY, request_id INTEGER REFERENCES requests(id) ON DELETE CASCADE,
  name TEXT NOT NULL, email TEXT, phone TEXT, status TEXT DEFAULT 'pending',
  decided_at TIMESTAMPTZ, notes TEXT
);
CREATE TABLE IF NOT EXISTS audit_log (
  id SERIAL PRIMARY KEY, request_id INTEGER REFERENCES requests(id) ON DELETE CASCADE,
  action TEXT NOT NULL, actor TEXT, details TEXT, created_at TIMESTAMPTZ DEFAULT NOW()
);
`;
async function migrate() { await pool.query(SCHEMA); console.log('✅ Migrated'); await pool.end(); }
migrate().catch(e => { console.error(e); process.exit(1); });
