<?php
require_once 'auth.php';
requireDentist();
$user = currentUser();
$dentist_id = $user['dentist_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dentist Portal — Tata Dental Laboratory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body>

<!-- ── SIDEBAR ── -->
<nav id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🦷</div>
    <h1>Tata Dental Lab</h1>
    <p>Dentist Portal</p>
  </div>

  <div class="nav-section-label">My Cases</div>
  <button class="nav-item-btn active" onclick="showPage('mycases', this)">
    <i class="bi bi-clipboard2-pulse-fill"></i> My Cases
  </button>
  <button class="nav-item-btn" onclick="showPage('mypayments', this)">
    <i class="bi bi-cash-coin"></i> My Payments
  </button>

  <div style="margin-top:auto;padding:16px 20px;border-top:1px solid rgba(255,255,255,0.2);background:rgba(0,0,0,0.15);">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
      <div style="width:36px;height:36px;background:rgba(255,255,255,0.25);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">
        <i class="bi bi-person-fill" style="color:#fff;font-size:1rem;"></i>
      </div>
      <div>
        <div style="font-size:0.82rem;color:#ffffff;font-weight:700;line-height:1.2;"><?php echo htmlspecialchars($user['full_name']); ?></div>
        <div style="font-size:0.65rem;color:rgba(255,255,255,0.65);margin-top:1px;letter-spacing:0.04em;text-transform:uppercase;">Dentist Account</div>
      </div>
    </div>
    <a href="logout.php" style="display:inline-flex;align-items:center;gap:6px;font-size:0.78rem;color:rgba(255,255,255,0.7);text-decoration:none;padding:6px 10px;border-radius:6px;border:1px solid rgba(255,255,255,0.2);transition:all 0.15s;width:100%;justify-content:center;"
      onmouseover="this.style.background='rgba(255,255,255,0.15)';this.style.color='#fff'"
      onmouseout="this.style.background='transparent';this.style.color='rgba(255,255,255,0.7)'">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </div>
</nav>

<!-- ── MAIN ── -->
<div id="main">
  <div class="topbar">
    <h2 id="page-title">My Cases</h2>
    <div style="display:flex;align-items:center;gap:12px;">
      <span class="badge-date" id="today-date"></span>
      <span style="font-size:0.78rem;color:var(--text-muted);background:var(--dark-panel);border:1px solid var(--dark-border);padding:4px 12px;border-radius:20px;">
        <i class="bi bi-person-badge" style="color:var(--primary)"></i>
        <?php echo htmlspecialchars($user['full_name']); ?>
      </span>
    </div>
  </div>

  <div class="content-area">

    <!-- ── MY CASES ── -->
    <div class="page active" id="page-mycases">
      <div class="data-table-wrap">
        <div class="data-table-header">
          <h5>My Dental Cases</h5>
          <input class="search-input" id="my-search" placeholder="🔍  Search…" style="width:180px" oninput="loadMyCases()"/>
          <select class="filter-select" id="my-filter" onchange="loadMyCases()">
            <option value="">All Status</option>
            <option value="Unpaid">Unpaid</option>
            <option value="Partial">Partial</option>
            <option value="Paid">Paid</option>
          </select>
          <button class="btn-crimson ms-auto" onclick="openAddCaseModal()">
            <i class="bi bi-plus-lg"></i> New Case
          </button>
        </div>
        <div class="table-responsive">
          <table class="dental-table">
            <thead>
              <tr>
                <th>Case #</th><th>Patient</th><th>Job Description</th>
                <th>Date In</th><th>Delivery Date</th>
                <th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="mycases-table-body">
              <tr><td colspan="9" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── MY PAYMENTS ── -->
    <div class="page" id="page-mypayments">
      <div class="data-table-wrap">
        <div class="data-table-header">
          <h5>My Payment Records</h5>
        </div>
        <div class="table-responsive">
          <table class="dental-table">
            <thead>
              <tr>
                <th>Case #</th><th>Patient</th><th>Job Description</th>
                <th>Total Amount</th><th>Total Paid</th><th>Balance</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="mypayments-table-body">
              <tr><td colspan="7" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- ── TOAST ── -->
<div id="toast-wrap"></div>

<!-- ── MODAL: Add Case ── -->
<div class="modal fade" id="modalAddCase" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">📋 New Dental Case</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Patient Name *</label>
            <input type="text" class="form-control" id="inp-patient-name" placeholder="e.g. Maria Reyes"/>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:4px;">If new, patient will be auto-created.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Total Amount (₱) *</label>
            <input type="number" class="form-control" id="inp-total-amount" placeholder="0.00" min="0" step="0.01"/>
          </div>
          <div class="col-12">
            <label class="form-label">Job Description *</label>
            <input type="text" class="form-control" id="inp-job-desc" placeholder="e.g. Upper Full Denture"/>
          </div>
          <div class="col-md-6">
            <label class="form-label">Date In *</label>
            <input type="date" class="form-control" id="inp-date-in"/>
          </div>
          <div class="col-md-6">
            <label class="form-label">Delivery Date *</label>
            <input type="date" class="form-control" id="inp-due-date"/>
          </div>
          <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea class="form-control" id="inp-notes" rows="2" placeholder="Optional notes…"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitAddCase()"><i class="bi bi-check-lg"></i> Save Case</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const DENTIST_ID = <?php echo (int)$dentist_id; ?>;

const fmt     = n => '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2});
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-PH', {year:'numeric',month:'short',day:'numeric'}) : '—';

function statusBadge(s) {
  if (s === 'Paid' || s === 'Fully Paid') return `<span class="badge-paid">✓ Paid</span>`;
  if (s === 'Partial')                    return `<span class="badge-partial">⚡ Partial</span>`;
  return `<span class="badge-unpaid">✗ Unpaid</span>`;
}

function deliveredBadge(c) {
  if (c.is_delivered == 1) return `<span style="background:var(--paid-bg);color:var(--paid);border:1px solid #86EFAC;font-size:0.68rem;padding:2px 8px;border-radius:20px;font-weight:600">✓ Delivered</span>`;
  const now = new Date(); now.setHours(0,0,0,0);
  const due = new Date(c.due_date); due.setHours(0,0,0,0);
  return due < now
    ? `<span style="background:var(--unpaid-bg);color:var(--unpaid);border:1px solid #FCA5A5;font-size:0.68rem;padding:2px 8px;border-radius:20px;font-weight:600">⚠ Overdue</span>`
    : `<span style="background:#FFF7ED;color:#EA580C;border:1px solid #FDBA74;font-size:0.68rem;padding:2px 8px;border-radius:20px;font-weight:600">⏳ Pending</span>`;
}

function toast(msg, type='success') {
  const wrap = document.getElementById('toast-wrap');
  const el   = document.createElement('div');
  el.className = `toast-msg ${type}`;
  el.innerHTML = `<i class="bi bi-${type==='success'?'check-circle-fill':'x-circle-fill'}" style="color:${type==='success'?'var(--paid)':'var(--unpaid)'}"></i> ${msg}`;
  wrap.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

function showPage(name, btn) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.nav-item-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('page-' + name).classList.add('active');
  btn.classList.add('active');
  document.getElementById('page-title').textContent = btn.textContent.trim();
  if (name === 'mycases')    loadMyCases();
  if (name === 'mypayments') loadMyPayments();
}

document.getElementById('today-date').textContent =
  new Date().toLocaleDateString('en-PH', {weekday:'long', year:'numeric', month:'long', day:'numeric'});

// ── LOAD MY CASES ──────────────────────────────────────────────────────────
async function loadMyCases() {
  const search = document.getElementById('my-search').value;
  const status = document.getElementById('my-filter').value;
  const r = await fetch(`select.php?action=get_cases&dentist_filter=${DENTIST_ID}&search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`);
  const d = await r.json();
  const tbody = document.getElementById('mycases-table-body');

  if (!d.success || !d.data.length) {
    tbody.innerHTML = `<tr><td colspan="9" class="no-data"><i class="bi bi-inbox"></i>No cases found.</td></tr>`;
    return;
  }

  tbody.innerHTML = d.data.map(c => `<tr>
    <td><code style="color:var(--primary);font-size:0.78rem">${c.case_number}</code></td>
    <td>${c.patient_name}</td>
    <td>${c.job_description}</td>
    <td>${fmtDate(c.date_in)}</td>
    <td>
      <div style="font-size:0.8rem">${fmtDate(c.due_date)}</div>
      <div style="margin-top:3px">${deliveredBadge(c)}</div>
    </td>
    <td>${fmt(c.total_amount)}</td>
    <td>${fmt(c.total_paid)}</td>
    <td style="color:${parseFloat(c.balance)>0?'var(--unpaid)':'var(--paid)'}">${fmt(c.balance)}</td>
    <td>${statusBadge(c.payment_status)}</td>
  </tr>`).join('');
}

// ── LOAD MY PAYMENTS ───────────────────────────────────────────────────────
async function loadMyPayments() {
  const r = await fetch(`select.php?action=get_cases&dentist_filter=${DENTIST_ID}`);
  const d = await r.json();
  const tbody = document.getElementById('mypayments-table-body');

  if (!d.success || !d.data.length) {
    tbody.innerHTML = `<tr><td colspan="7" class="no-data"><i class="bi bi-inbox"></i>No payment records found.</td></tr>`;
    return;
  }

  tbody.innerHTML = d.data.map(c => `<tr>
    <td><code style="color:var(--primary);font-size:0.78rem">${c.case_number}</code></td>
    <td>${c.patient_name}</td>
    <td>${c.job_description}</td>
    <td>${fmt(c.total_amount)}</td>
    <td>${fmt(c.total_paid)}</td>
    <td style="color:${parseFloat(c.balance)>0?'var(--unpaid)':'var(--paid)'}">${fmt(c.balance)}</td>
    <td>${statusBadge(c.payment_status)}</td>
  </tr>`).join('');
}

// ── ADD CASE MODAL ─────────────────────────────────────────────────────────
function openAddCaseModal() {
  document.getElementById('inp-patient-name').value = '';
  document.getElementById('inp-job-desc').value     = '';
  document.getElementById('inp-total-amount').value = '';
  document.getElementById('inp-notes').value        = '';
  document.getElementById('inp-date-in').value      = new Date().toISOString().split('T')[0];
  document.getElementById('inp-due-date').value     = '';
  new bootstrap.Modal(document.getElementById('modalAddCase')).show();
}

async function submitAddCase() {
  const data = new FormData();
  data.append('action',       'add_case');
  data.append('dentist_id',   DENTIST_ID);
  data.append('patient_name', document.getElementById('inp-patient-name').value.trim());
  data.append('job_desc',     document.getElementById('inp-job-desc').value.trim());
  data.append('date_in',      document.getElementById('inp-date-in').value);
  data.append('due_date',     document.getElementById('inp-due-date').value);
  data.append('total_amount', document.getElementById('inp-total-amount').value);
  data.append('notes',        document.getElementById('inp-notes').value.trim());

  const r = await fetch('insert.php', { method:'POST', body: data });
  const d = await r.json();

  if (d.success) {
    toast(`${d.message} · Case # ${d.case_number}`);
    bootstrap.Modal.getInstance(document.getElementById('modalAddCase')).hide();
    loadMyCases();
  } else {
    toast(d.message, 'error');
  }
}

// ── INIT ───────────────────────────────────────────────────────────────────
loadMyCases();
</script>
</body>
</html>
