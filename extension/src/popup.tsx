import { useState } from 'react';

function IndexPopup() {
  const [serverUrl, setServerUrl] = useState('http://localhost:8000');
  const [status, setStatus] = useState('');

  async function testConnection() {
    try {
      const r = await fetch(serverUrl + '/api/approvals', {
        headers: { 'Authorization': 'Bearer ' + localStorage.getItem('token') || '' }
      });
      if (r.ok) setStatus('✅ Connected!');
      else setStatus('❌ Not connected');
    } catch { setStatus('❌ Server unreachable'); }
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

      <button onClick={testConnection}
        style={{ width: '100%', padding: 8, background: '#4f46e5', color: 'white', border: 'none', borderRadius: 6, cursor: 'pointer', fontSize: 13 }}>
        Test Connection
      </button>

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
