// dashboard-data.js (tahan banting, coba banyak kandidat untuk "pesanan")
const API_BASE_ROOT = "http://localhost/RPLFull/components/API/api.php";
// const API = (q) => `${API_BASE_ROOT}?${q}`;

async function fetchRaw(queryOrResource) {
  const url = String(queryOrResource).includes('=') ? `${API_BASE_ROOT}?${queryOrResource}` : `${API_BASE_ROOT}?resource=${encodeURIComponent(queryOrResource)}`;
  try {
    const res = await fetch(url, { headers: { 'Accept': 'application/json' }});
    const text = await res.text();
    // try parse JSON safely
    let body = null;
    try { body = text ? JSON.parse(text) : null; } catch(e) { body = text; }
    return { ok: res.ok, status: res.status, url, body, rawText: text };
  } catch (err) {
    return { ok: false, status: 0, url, body: null, error: err };
  }
}

async function fetchArray(resourceOrQuery) {
  const r = await fetchRaw(resourceOrQuery);
  if (!r.ok) return { ok:false, status:r.status, url:r.url, body: r.body };
  const body = r.body;
  if (Array.isArray(body)) return { ok:true, body };
  if (body === null || body === undefined) return { ok:true, body: [] };
  // if object, maybe it's a single item or {data: [...]}; try common shapes:
  if (Array.isArray(body.data)) return { ok:true, body: body.data };
  // else wrap single object into array
  return { ok:true, body: [body] };
}

function setText(id, v){ const el = document.getElementById(id); if (el) el.textContent = v; }
function formatCurrency(v){ return 'Rp. ' + Number(v || 0).toLocaleString('id-ID'); }
function statusToClass(status){ if(!status) return 'status-pending'; const s = String(status).toLowerCase(); if (s.includes('lunas')||s.includes('selesai')||s.includes('success')||s.includes('completed')) return 'status-success'; if (s.includes('pending')) return 'status-pending'; return 'status-cancelled'; }
function escapeHtml(s){ if(s===null||s===undefined) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function renderRows(rows){
  const tbody = document.getElementById('transaksiTbody');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!rows || rows.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:18px;color:#bbb">Belum ada transaksi</td></tr>';
    return;
  }
  rows.forEach((r, i) => {
    const nama = r.nama_pelanggan ?? r.customer_name ?? (`Pelanggan #${r.id_pelanggan ?? '-'}`);
    const tanggal = r.tanggal_pembayaran ?? r.created_at ?? '-';
    const total = r.total_harga ?? r.total ?? 0;
    const status = r.status_pembayaran ?? r.status ?? '-';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${i+1}</td>
      <td>${escapeHtml(nama)}</td>
      <td>${escapeHtml(tanggal)}</td>
      <td>${formatCurrency(total)}</td>
      <td><span class="status ${statusToClass(status)}">${escapeHtml(status)}</span></td>
      <td>
        <button class="action-btn btn-view" data-id="${r.id_pembayaran ?? r.id ?? ''}">Lihat</button>
        <button class="action-btn btn-delete" data-id="${r.id_pembayaran ?? r.id ?? ''}">Hapus</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

async function loadDashboard() {
  // placeholders
  setText('mejaTersedia','—'); setText('totalTransaksi','—'); setText('totalPemesanan','—'); setText('totalPendapatan','—');

  // fetch some endpoints in parallel but tolerate failures
  const pMeja = fetchArray('meja');
  const pPembayaran = fetchArray('data_pembayaran');
  const pPelanggan = fetchArray('pelanggan');

  // candidates for orders resource
  const orderCandidates = ['pesanan','pemesanan','orders','order_items','create_order','order'];
  // try all candidates (in parallel)
  const orderPromises = orderCandidates.map(c => fetchRaw(c));
  const [mejaRes, pembayaranRes, pelangganRes, ...orderRawResults] = await Promise.all([pMeja, pPembayaran, pPelanggan, ...orderPromises]);

  // process meja
  const mejaArr = mejaRes.ok ? (mejaRes.body ?? []) : [];
  // process pembayaran
  const pembayaranArr = pembayaranRes.ok ? pembayaranRes.body ?? [] : [];
  // process pelanggan
  const pelangganArr = pelangganRes.ok ? pelangganRes.body ?? [] : [];

  // find first successful order candidate that returns array-like useful data
  let pesananArr = [];
  for (let i=0; i<orderRawResults.length; i++){
    const r = orderRawResults[i];
    if (!r) continue;
    if (!r.ok) continue;
    // r.body might be raw json or object; try parse shapes:
    let body = r.body;
    // if body is string (non-json) ignore
    if (typeof body === 'string') {
      try { body = JSON.parse(body); } catch(e) { body = null; }
    }
    if (!body) continue;
    if (Array.isArray(body)) { pesananArr = body; break; }
    if (Array.isArray(body.data)) { pesananArr = body.data; break; }
    // if object maybe single order, wrap
    pesananArr = [body];
    break;
  }

  // compute cards
  const mejaTersedia = Array.isArray(mejaArr) ? mejaArr.filter(m => (m.status_meja ?? '').toString().toLowerCase()==='tersedia').length : 0;
  const totalTransaksi = Array.isArray(pembayaranArr) ? pembayaranArr.length : 0;
  const totalPemesanan = Array.isArray(pesananArr) ? pesananArr.length : 0;
  const totalPendapatan = Array.isArray(pembayaranArr) ? pembayaranArr.reduce((s,it) => s + Number(it.total_harga ?? it.total ?? 0), 0) : 0;

  setText('mejaTersedia', mejaTersedia);
  setText('totalTransaksi', totalTransaksi);
  setText('totalPemesanan', totalPemesanan);
  setText('totalPendapatan', formatCurrency(totalPendapatan));

  // try map pelanggan names
  let rows = Array.isArray(pembayaranArr) ? pembayaranArr.slice() : [];
  if (rows.length && Array.isArray(pelangganArr) && pelangganArr.length) {
    const map = {};
    pelangganArr.forEach(p => {
      const k = p.id_pelanggan ?? p.id ?? p.customer_id;
      if (k != null) map[k] = p.nama_pelanggan ?? p.nama ?? p.customer_name;
    });
    rows = rows.map(r => {
      const k = r.id_pelanggan ?? r.customer_id ?? r.id_customer;
      if (!r.nama_pelanggan && k && map[k]) r.nama_pelanggan = map[k];
      return r;
    });
  }

  // sort newest first
  rows.sort((a,b) => new Date(b.tanggal_pembayaran ?? b.created_at ?? 0) - new Date(a.tanggal_pembayaran ?? a.created_at ?? 0));

  renderRows(rows);

  // debug helper: if no pesanan found, log statuses of candidates
  if (totalPemesanan === 0) {
    console.warn('Tidak menemukan data pesanan. Cek candidate statuses:');
    orderCandidates.forEach((c, idx) => {
      const r = orderRawResults[idx];
      if (!r) { console.log(c, '-> no response'); return; }
      console.log(c, '->', r.ok ? `OK ${Array.isArray(r.body)?'array':''}` : `HTTP ${r.status}`, r.body && typeof r.body === 'object' ? r.body : r.rawText);
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', loadDashboard);
} else {
  loadDashboard();
}
