<?php
require_once 'auth.php';
requireAdmin();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Tata Dental Laboratory — Management System</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <!-- Custom Styles -->
  <link rel="stylesheet" href="style.css"/>
</head>
<body>

<!-- ─── SIDEBAR ──────────────────────────────────────────────── -->
<nav id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🦷</div>
    <h1>Tata Dental Lab</h1>
    <p>Management System</p>
  </div>

  <div class="nav-section-label">Overview</div>
  <button class="nav-item-btn active" onclick="showPage('dashboard', this)">
    <i class="bi bi-grid-fill"></i> Dashboard
  </button>

  <div class="nav-section-label">Records</div>
  <button class="nav-item-btn" onclick="showPage('cases', this)">
    <i class="bi bi-clipboard2-pulse-fill"></i> Dental Cases
  </button>
  <button class="nav-item-btn" onclick="showPage('payments', this)">
    <i class="bi bi-cash-coin"></i> Payments
  </button>
  <button class="nav-item-btn" onclick="showPage('dentists', this)">
    <i class="bi bi-person-badge-fill"></i> Dentists
  </button>

  <div class="nav-section-label">Logs</div>
  <button class="nav-item-btn" onclick="showPage('audit', this)">
    <i class="bi bi-journal-check"></i> Audit Log
  </button>

  <div style="margin-top:auto; padding:16px 20px; border-top:1px solid rgba(255,255,255,0.2); background:rgba(0,0,0,0.15);">
    <div style="display:flex;align-items:center;gap:10px;">
      <div style="width:36px;height:36px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">🦷</div>
      <div>
        <div style="font-size:0.78rem;color:#ffffff;font-weight:600;line-height:1.2;">Tata Dental Laboratory</div>
        <div style="font-size:0.65rem;color:rgba(255,255,255,0.6);margin-top:1px;">Tagum City · Est. 2000s</div>
      </div>
    </div>
  </div>
</nav>

<!-- ─── MAIN ─────────────────────────────────────────────────── -->
<div id="main">
  <div class="topbar">
    <h2 id="page-title">Dashboard</h2>
    <div style="display:flex;align-items:center;gap:12px;">
      <span class="badge-date" id="today-date"></span>
      <span style="font-size:0.78rem;color:var(--text-muted);background:var(--dark-panel);border:1px solid var(--dark-border);padding:4px 12px;border-radius:20px;">
        <i class="bi bi-shield-lock" style="color:var(--primary)"></i>
        <?php echo htmlspecialchars($user['full_name']); ?>
      </span>
      <a href="logout.php" style="background:var(--dark-panel);border:1px solid var(--dark-border);color:var(--text-muted);padding:5px 12px;border-radius:8px;font-size:0.8rem;text-decoration:none;transition:all 0.15s;" onmouseover="this.style.borderColor='#8B0000';this.style.color='var(--unpaid)'" onmouseout="this.style.borderColor='var(--dark-border)';this.style.color='var(--text-muted)'">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>
  <div class="content-area">

    <!-- ── DASHBOARD ── -->
    <div class="page active" id="page-dashboard">

      <!-- Near Due Date Section -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <div>
            <h5 style="margin:0">Near Due Date</h5>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:3px">Cases due within the next 7 days that are not yet fully paid</div>
          </div>
          <select class="filter-select ms-auto" id="due-days-filter" onchange="loadDashboardCases()" style="width:160px">
            <option value="3">Due in 3 days</option>
            <option value="7" selected>Due in 7 days</option>
            <option value="14">Due in 14 days</option>
            <option value="30">Due in 30 days</option>
          </select>
        </div>
        <div id="due-cards-container" style="padding:16px;">
          <div class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</div>
        </div>
      </div>
    </div>

    <!-- ── CASES ── -->
    <div class="page" id="page-cases">
      <div class="data-table-wrap">
        <div class="data-table-header">
          <h5>All Dental Cases</h5>
          <input class="search-input" id="case-search" placeholder="🔍  Search…" style="width:180px" oninput="loadCases()"/>
          <select class="filter-select" id="case-filter" onchange="loadCases()">
            <option value="active">Unpaid & Partial</option>
            <option value="">All Cases</option>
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
                <th>Case #</th><th>Dentist</th><th>Patient</th>
                <th>Job Description</th><th>Date In</th><th>Delivery Date</th>
                <th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th><th>Actions</th>
              </tr>
            </thead>
            <tbody id="cases-table-body">
              <tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── PAYMENTS ── -->
    <div class="page" id="page-payments">
      <div class="data-table-wrap">
        <div class="data-table-header">
          <h5>Payment Records</h5>
        </div>
        <div class="table-responsive">
          <table class="dental-table">
            <thead>
              <tr>
                <th>Case #</th><th>Dentist</th><th>Patient</th>
                <th>Job Description</th><th>Total Amount</th>
                <th>Total Paid</th><th>Balance</th><th>Status</th><th>Actions</th>
              </tr>
            </thead>
            <tbody id="payments-table-body">
              <tr><td colspan="9" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ── DENTISTS ── -->
    <div class="page" id="page-dentists">
      <div class="d-flex align-items-center justify-content-between mb-3" style="gap:12px">
        <h5 style="font-family:'Playfair Display',serif;margin:0;">Dentist Directory</h5>
        <button class="btn-crimson" onclick="openAddDentistModal()">
          <i class="bi bi-plus-lg"></i> Add Dentist
        </button>
      </div>
      <div id="dentist-cards-container">
        <div class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</div>
      </div>
    </div>

    <!-- ── AUDIT ── -->
    <div class="page" id="page-audit">

      <!-- Monthly Earnings -->
      <div class="data-table-wrap mb-4">
        <div class="data-table-header">
          <h5>Monthly Earnings</h5>
          <small style="font-size:0.72rem;color:var(--text-muted);font-family:'DM Sans',sans-serif;">Total amount collected per month from fully paid cases</small>
        </div>
        <div class="table-responsive">
          <table class="dental-table">
            <thead>
              <tr>
                <th>Month</th>
                <th>Cases Paid</th>
                <th style="text-align:right">Total Earned (₱)</th>
              </tr>
            </thead>
            <tbody id="monthly-earnings-body">
              <tr><td colspan="3" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
        <div id="earnings-total-strip" style="padding:12px 20px;border-top:1px solid var(--dark-border);display:flex;justify-content:flex-end;gap:24px;font-size:0.85rem;color:var(--text-muted);">
        </div>
      </div>

      <!-- Audit Log Table -->
      <div class="data-table-wrap">
        <div class="data-table-header">
          <h5>Payment Audit Log <small style="font-size:0.7rem;color:var(--text-muted);font-family:'DM Sans',sans-serif;"> — auto-logged when a case is fully paid</small></h5>
        </div>
        <div class="table-responsive">
          <table class="dental-table">
            <thead>
              <tr><th>Log #</th><th>Case #</th><th>Dentist</th><th>Patient</th><th>Total Amount</th><th>Status</th><th>Logged At</th></tr>
            </thead>
            <tbody id="audit-table-body">
              <tr><td colspan="7" class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div><!-- /content-area -->
</div><!-- /main -->

<!-- ── TOAST ── -->
<div id="toast-wrap"></div>

<!-- ── MODAL: Add Case ── -->
<div class="modal fade" id="modalAddCase" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">New Dental Case</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Dentist *</label>
            <select class="form-select" id="inp-dentist-id">
              <option value="">— Select Dentist —</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Patient Name *</label>
            <input type="text" class="form-control" id="inp-patient-name" placeholder="e.g. Maria Reyes"/>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:4px;"></div>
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

<!-- ── MODAL: Add Dentist ── -->
<div class="modal fade" id="modalAddDentist" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Dentist</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Dentist Name *</label>
            <input type="text" class="form-control" id="inp-dent-name" placeholder="Dr. Santos"/>
          </div>
          <div class="col-md-6"><label class="form-label">Clinic Name</label>
            <input type="text" class="form-control" id="inp-dent-clinic" placeholder="Santos Dental Clinic"/>
          </div>
          <div class="col-md-6"><label class="form-label">Contact Number</label>
            <input type="text" class="form-control" id="inp-dent-contact" placeholder="09XX-XXX-XXXX"/>
          </div>
          <div class="col-12"><label class="form-label">Address</label>
            <input type="text" class="form-control" id="inp-dent-address" placeholder="Tagum City, Davao del Norte"/>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitAddDentist()"><i class="bi bi-check-lg"></i> Save Dentist</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Record Payment ── -->
<div class="modal fade" id="modalPayment" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Record Payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="pay-case-info" style="background:var(--dark-panel);border-radius:8px;padding:12px;margin-bottom:16px;font-size:0.83rem;color:var(--text-muted);">
          Loading case info…
        </div>
        <div class="row g-3">
          <input type="hidden" id="inp-pay-case-id"/>
          <div class="col-md-6"><label class="form-label">Amount Paid (₱) *</label>
            <input type="number" class="form-control" id="inp-pay-amount" placeholder="0.00" min="0.01" step="0.01"/>
          </div>
          <div class="col-md-6"><label class="form-label">Payment Date *</label>
            <input type="date" class="form-control" id="inp-pay-date"/>
          </div>
          <div class="col-md-6"><label class="form-label">Payment Method</label>
            <select class="form-select" id="inp-pay-method">
              <option>Cash</option>
              <option>GCash</option>
              <option>Bank Transfer</option>
              <option>Other</option>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Remarks</label>
            <input type="text" class="form-control" id="inp-pay-remarks" placeholder="Optional…"/>
          </div>
        </div>

        <div style="margin-top:18px;">
          <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:0.07em;">Payment History</div>
          <div id="pay-history-list" style="background:var(--dark-panel);border-radius:8px;max-height:160px;overflow-y:auto;">
            <div class="no-data" style="padding:18px"><i class="bi bi-hourglass-split"></i>Loading…</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitPayment()"><i class="bi bi-check-lg"></i> Record Payment</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Edit Case ── -->
<div class="modal fade" id="modalEditCase" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Dental Case</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-case-id"/>
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Job Description *</label>
            <input type="text" class="form-control" id="edit-job-desc"/>
          </div>
          <div class="col-md-6"><label class="form-label">Due Date *</label>
            <input type="date" class="form-control" id="edit-due-date"/>
          </div>
          <div class="col-md-6"><label class="form-label">Total Amount (₱) *</label>
            <input type="number" class="form-control" id="edit-total-amount" min="0" step="0.01"/>
          </div>
          <div class="col-12"><label class="form-label">Notes</label>
            <textarea class="form-control" id="edit-notes" rows="2"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitEditCase()"><i class="bi bi-check-lg"></i> Update Case</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Dentist Bulk Payment ── -->
<div class="modal fade" id="modalDentistPayment" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Record Payment — <span id="dent-pay-name"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="dent-pay-summary" style="background:var(--dark-panel);border-radius:8px;padding:12px;margin-bottom:16px;font-size:0.83rem;color:var(--text-muted);"></div>
        <div class="row g-3">
          <input type="hidden" id="dent-pay-dentist-id"/>
          <div class="col-md-6">
            <label class="form-label">Amount Paid (₱) *</label>
            <input type="number" class="form-control" id="dent-pay-amount" placeholder="0.00" min="0.01" step="0.01"/>
          </div>
          <div class="col-md-6">
            <label class="form-label">Payment Date *</label>
            <input type="date" class="form-control" id="dent-pay-date"/>
          </div>
          <div class="col-md-6">
            <label class="form-label">Payment Method</label>
            <select class="form-select" id="dent-pay-method">
              <option>Cash</option>
              <option>GCash</option>
              <option>Bank Transfer</option>
              <option>Other</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Remarks</label>
            <input type="text" class="form-control" id="dent-pay-remarks" placeholder="Optional…"/>
          </div>
        </div>
        <div style="margin-top:14px;padding:10px 14px;background:var(--dark-panel);border-radius:8px;font-size:0.78rem;color:var(--text-muted);border:1px solid var(--dark-border);">
          <i class="bi bi-info-circle"></i> Payment will be automatically distributed across unpaid and partial cases, starting from the oldest case first.
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitDentistPayment()"><i class="bi bi-check-lg"></i> Record Payment</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Edit Dentist ── -->
<div class="modal fade" id="modalEditDentist" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Dentist</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="edit-dentist-id"/>
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Dentist Name *</label>
            <input type="text" class="form-control" id="edit-dentist-name"/>
          </div>
          <div class="col-md-6"><label class="form-label">Clinic Name</label>
            <input type="text" class="form-control" id="edit-clinic-name"/>
          </div>
          <div class="col-md-6"><label class="form-label">Contact Number</label>
            <input type="text" class="form-control" id="edit-contact"/>
          </div>
          <div class="col-12"><label class="form-label">Address</label>
            <input type="text" class="form-control" id="edit-address"/>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn-crimson" onclick="submitEditDentist()"><i class="bi bi-check-lg"></i> Update</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ─────────────────────────────────────────────────────────────
//  UTILITIES
// ─────────────────────────────────────────────────────────────
const fmt = n => '₱' + parseFloat(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2});
const fmtDate = d => d ? new Date(d).toLocaleDateString('en-PH', {year:'numeric',month:'short',day:'numeric'}) : '—';
const isOverdue = d => d && new Date(d) < new Date();

function statusBadge(s) {
  if (s === 'Paid' || s === 'Fully Paid') return `<span class="badge-paid">✓ Paid</span>`;
  if (s === 'Partial')                    return `<span class="badge-partial">⚡ Partial</span>`;
  return `<span class="badge-unpaid">✗ Unpaid</span>`;
}

function toast(msg, type='success') {
  const wrap = document.getElementById('toast-wrap');
  const el = document.createElement('div');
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

  if (name === 'dashboard') { loadDashboardCases(); }
  if (name === 'cases')     { loadCases(); }
  if (name === 'payments')  { loadPaymentPage(); }
  if (name === 'dentists')  { loadDentists(); }
  if (name === 'audit')     { loadAudit(); }
}

// Set today
document.getElementById('today-date').textContent =
  new Date().toLocaleDateString('en-PH', {weekday:'long', year:'numeric', month:'long', day:'numeric'});

// ─────────────────────────────────────────────────────────────
//  TOGGLE DELIVERED
// ─────────────────────────────────────────────────────────────
async function toggleDelivered(case_id) {
  const data = new FormData();
  data.append('action',  'toggle_delivered');
  data.append('case_id', case_id);
  const r = await fetch('update.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(d.message);
    loadCases(); loadDashboardCases();
  } else toast(d.message, 'error');
}

async function toggleDeliveredDentist(case_id) {
  const data = new FormData();
  data.append('action',  'toggle_delivered');
  data.append('case_id', case_id);
  const r = await fetch('update.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(d.message);
    loadDentists();
  } else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  STATS
// ─────────────────────────────────────────────────────────────
// ─────────────────────────────────────────────────────────────
//  CASES
// ─────────────────────────────────────────────────────────────
async function fetchCases(search='', status='') {
  const r = await fetch(`select.php?action=get_cases&search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`);
  const d = await r.json();
  return d.success ? d.data : [];
}

function deliveredBadge(c) {
  if (c.is_delivered == 1) {
    return `<span style="background:var(--paid-bg);color:var(--paid);border:1px solid #86EFAC;font-size:0.68rem;padding:2px 8px;border-radius:20px;font-weight:600;white-space:nowrap">✓ Delivered ${c.delivered_at ? fmtDate(c.delivered_at) : ''}</span>`;
  }
  const now     = new Date(); now.setHours(0,0,0,0);
  const due     = new Date(c.due_date); due.setHours(0,0,0,0);
  const overdue = due < now;
  return `<span style="background:${overdue?'#2E0000':'#2A1500'};color:${overdue?'var(--unpaid)':'#FB923C'};border:1px solid ${overdue?'#8B0000':'#7c3a1e'};font-size:0.68rem;padding:2px 8px;border-radius:20px;font-weight:600;white-space:nowrap">${overdue?'⚠ Overdue':'⏳ Pending'}</span>`;
}

function caseRow(c, cols=11) {
  return `<tr>
    <td><code style="color:var(--primary);font-size:0.78rem">${c.case_number}</code></td>
    <td>${c.dentist_name}</td>
    <td>${c.patient_name}</td>
    <td>${c.job_description}</td>
    ${cols===11 ? `<td>${fmtDate(c.date_in)}</td>` : ''}
    <td>
      <div style="font-size:0.8rem">${fmtDate(c.due_date)}</div>
      <div style="margin-top:3px">${deliveredBadge(c)}</div>
    </td>
    <td>${fmt(c.total_amount)}</td>
    <td>${fmt(c.total_paid)}</td>
    <td style="color:${parseFloat(c.balance)>0?'var(--unpaid)':'var(--paid)'}">${fmt(c.balance)}</td>
    <td>${statusBadge(c.payment_status)}</td>
    <td>
      <button class="btn-icon" title="${c.is_delivered==1?'Mark Not Delivered':'Mark Delivered'}" onclick="toggleDelivered(${c.case_id}, this)">
        <i class="bi bi-${c.is_delivered==1?'truck':'box-seam'}"></i>
      </button>
      <button class="btn-icon" title="Record Payment" onclick="openPaymentModal(${c.case_id})"><i class="bi bi-cash-coin"></i></button>
      <button class="btn-icon" title="Edit" onclick="openEditCaseModal(${c.case_id},'${c.job_description.replace(/'/g,"\\'")}','${c.due_date}',${c.total_amount},'')"><i class="bi bi-pencil"></i></button>
      <button class="btn-icon danger" title="Delete" onclick="deleteCase(${c.case_id})"><i class="bi bi-trash"></i></button>
    </td>
  </tr>`;
}

async function loadDashboardCases() {
  const days      = parseInt(document.getElementById('due-days-filter').value) || 7;
  const container = document.getElementById('due-cards-container');
  container.innerHTML = '<div class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</div>';

  const all   = await fetchCases();
  const today = new Date(); today.setHours(0,0,0,0);
  const limit = new Date(today); limit.setDate(today.getDate() + days);

  // Filter: not paid, not delivered, due date within range (including overdue)
  const due = all.filter(c => {
    if (c.payment_status === 'Paid') return false;
    if (c.is_delivered == 1) return false;
    const d = new Date(c.due_date); d.setHours(0,0,0,0);
    return d <= limit;
  }).sort((a, b) => new Date(a.due_date) - new Date(b.due_date));

  if (!due.length) {
    container.innerHTML = `<div class="no-data"><i class="bi bi-calendar-check"></i>No pending cases due within ${days} days. All clear!</div>`;
    return;
  }

  container.innerHTML = `<div class="row g-3">${due.map(c => {
    const dueDate   = new Date(c.due_date); dueDate.setHours(0,0,0,0);
    const diffMs    = dueDate - today;
    const diffDays  = Math.round(diffMs / (1000*60*60*24));
    const isOverdue = diffDays < 0;
    const isToday   = diffDays === 0;

    const urgencyColor  = isOverdue ? 'var(--unpaid)' : isToday ? '#FB923C' : diffDays <= 2 ? '#FCD34D' : '#A78BFA';
    const urgencyBg     = isOverdue ? '#2E0000' : isToday ? '#2A1500' : diffDays <= 2 ? '#2E2803' : '#1e1b4b';
    const urgencyBorder = isOverdue ? '#8B0000' : isToday ? '#7c3a1e' : diffDays <= 2 ? '#7D6608' : '#4338ca';
    const urgencyLabel  = isOverdue
      ? `⚠ Overdue by ${Math.abs(diffDays)} day${Math.abs(diffDays)!==1?'s':''}`
      : isToday ? '🔴 Due Today'
      : diffDays === 1 ? '🟠 Due Tomorrow'
      : `🟡 Due in ${diffDays} days`;

    return `
    <div class="col-12 col-md-6 col-xl-4">
      <div style="background:var(--dark-card);border:1px solid ${urgencyBorder};border-radius:12px;overflow:hidden;transition:transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">

        <!-- Urgency banner -->
        <div style="background:${urgencyBg};border-bottom:1px solid ${urgencyBorder};padding:7px 14px;display:flex;align-items:center;justify-content:space-between;">
          <span style="font-size:0.75rem;font-weight:700;color:${urgencyColor};letter-spacing:0.04em">${urgencyLabel}</span>
          ${statusBadge(c.payment_status)}
        </div>

        <!-- Card body -->
        <div style="padding:14px 16px;">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:10px;">
            <div>
              <div style="font-family:'Playfair Display',serif;font-size:1rem;color:var(--text-main);font-weight:700">${c.patient_name}</div>
              <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px">${c.job_description}</div>
            </div>
            <code style="font-size:0.72rem;color:var(--primary);white-space:nowrap">${c.case_number}</code>
          </div>

          <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:12px">
            <i class="bi bi-person-badge"></i> ${c.dentist_name}
            &nbsp;·&nbsp;
            <i class="bi bi-calendar3"></i> Delivery: <strong style="color:${urgencyColor}">${fmtDate(c.due_date)}</strong>
            &nbsp;·&nbsp;
            ${c.is_delivered==1
              ? `<span style="color:var(--paid)"><i class="bi bi-truck"></i> Delivered</span>`
              : `<span style="color:#EA580C"><i class="bi bi-box-seam"></i> Not Yet Delivered</span>`}
          </div>

          <!-- Amount breakdown -->
          <div style="background:var(--dark-panel);border-radius:8px;padding:10px 12px;display:flex;gap:0;margin-bottom:12px;">
            <div style="flex:1;text-align:center;border-right:1px solid var(--dark-border)">
              <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.07em">Total</div>
              <div style="font-size:0.9rem;font-weight:700;color:var(--text-main)">${fmt(c.total_amount)}</div>
            </div>
            <div style="flex:1;text-align:center;border-right:1px solid var(--dark-border)">
              <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.07em">Paid</div>
              <div style="font-size:0.9rem;font-weight:700;color:var(--paid)">${fmt(c.total_paid)}</div>
            </div>
            <div style="flex:1;text-align:center;">
              <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.07em">Balance</div>
              <div style="font-size:0.9rem;font-weight:700;color:var(--unpaid)">${fmt(c.balance)}</div>
            </div>
          </div>

          <!-- Actions -->
          <div style="display:flex;gap:8px;">
            <button class="${c.is_delivered==1?'btn-ghost':'btn-crimson'}" style="flex:1;font-size:0.8rem;padding:7px 10px" onclick="toggleDelivered(${c.case_id})">
              <i class="bi bi-${c.is_delivered==1?'box-seam':'truck'}"></i> ${c.is_delivered==1?'Unmark Delivered':'Mark Delivered'}
            </button>
            <button class="btn-icon" title="Record Payment" onclick="openPaymentModal(${c.case_id})">
              <i class="bi bi-cash-coin"></i>
            </button>
            <button class="btn-icon" title="Edit" onclick="openEditCaseModal(${c.case_id},'${c.job_description.replace(/'/g,"\\'")}','${c.due_date}',${c.total_amount},'')">
              <i class="bi bi-pencil"></i>
            </button>
          </div>
        </div>
      </div>
    </div>`;
  }).join('')}</div>`;
}

async function loadCases() {
  const search = document.getElementById('case-search').value;
  const filter = document.getElementById('case-filter').value;

  // 'active' = show Unpaid + Partial only
  let url = `select.php?action=get_cases&search=${encodeURIComponent(search)}`;
  if (filter === 'active') {
    url += '&exclude_paid=1';
  } else if (filter) {
    url += `&status=${encodeURIComponent(filter)}`;
  }

  const r    = await fetch(url);
  const d    = await r.json();
  const tbody = document.getElementById('cases-table-body');
  tbody.innerHTML = d.data.length
    ? d.data.map(c => caseRow(c, 11)).join('')
    : `<tr><td colspan="11" class="no-data"><i class="bi bi-inbox"></i>No cases found.</td></tr>`;
}

async function loadPaymentPage() {
  const cases = await fetchCases();
  const tbody = document.getElementById('payments-table-body');
  tbody.innerHTML = cases.length ? cases.map(c => `<tr>
    <td><code style="color:var(--primary);font-size:0.78rem">${c.case_number}</code></td>
    <td>${c.dentist_name}</td>
    <td>${c.patient_name}</td>
    <td>${c.job_description}</td>
    <td>${fmt(c.total_amount)}</td>
    <td>${fmt(c.total_paid)}</td>
    <td style="color:${parseFloat(c.balance)>0?'var(--unpaid)':'var(--paid)'}">${fmt(c.balance)}</td>
    <td>${statusBadge(c.payment_status)}</td>
    <td><button class="btn-icon" onclick="openPaymentModal(${c.case_id})"><i class="bi bi-cash-coin"></i></button></td>
  </tr>`).join('') : `<tr><td colspan="9" class="no-data"><i class="bi bi-inbox"></i>No records.</td></tr>`;
}

// ─────────────────────────────────────────────────────────────
//  DENTISTS — card per dentist with patient table
// ─────────────────────────────────────────────────────────────
async function loadDentists() {
  const container = document.getElementById('dentist-cards-container');
  container.innerHTML = '<div class="no-data"><i class="bi bi-hourglass-split"></i>Loading…</div>';

  const [rd, rc] = await Promise.all([
    fetch('select.php?action=get_dentists').then(r => r.json()),
    fetch('select.php?action=get_cases').then(r => r.json()),
  ]);

  const dentists = rd.data || [];
  const cases    = rc.data || [];

  if (!dentists.length) {
    container.innerHTML = '<div class="no-data"><i class="bi bi-inbox"></i>No dentists found. Add one to get started.</div>';
    return;
  }

  // Group cases by dentist_name
  const byDentist = {};
  cases.forEach(c => {
    if (!byDentist[c.dentist_name]) byDentist[c.dentist_name] = [];
    byDentist[c.dentist_name].push(c);
  });

  container.innerHTML = dentists.map(dt => {
    const dentistCases = byDentist[dt.dentist_name] || [];

    // Dentist-level totals
    const totalPaid    = dentistCases.filter(c => c.payment_status === 'Paid').length;
    const totalPartial = dentistCases.filter(c => c.payment_status === 'Partial').length;
    const totalUnpaid  = dentistCases.filter(c => c.payment_status === 'Unpaid').length;
    const totalBalance = dentistCases.reduce((s, c) => s + parseFloat(c.balance), 0);
    const totalDelivered    = dentistCases.filter(c => c.is_delivered == 1).length;
    const totalNotDelivered = dentistCases.filter(c => c.is_delivered != 1).length;

    const caseRows = dentistCases.length ? dentistCases.map(c => {
      const now      = new Date(); now.setHours(0,0,0,0);
      const due      = new Date(c.due_date); due.setHours(0,0,0,0);
      const overdue  = due < now && c.is_delivered != 1;

      // Delivery badge
      let delivBadge;
      if (c.is_delivered == 1) {
        delivBadge = `<span style="background:var(--paid-bg);color:var(--paid);border:1px solid #86EFAC;font-size:0.67rem;padding:2px 8px;border-radius:20px;font-weight:600">✓ Delivered</span>`;
      } else if (overdue) {
        delivBadge = `<span style="background:var(--unpaid-bg);color:var(--unpaid);border:1px solid #FCA5A5;font-size:0.67rem;padding:2px 8px;border-radius:20px;font-weight:600">⚠ Overdue</span>`;
      } else {
        delivBadge = `<span style="background:#FFF7ED;color:#EA580C;border:1px solid #FDBA74;font-size:0.67rem;padding:2px 8px;border-radius:20px;font-weight:600">⏳ Pending</span>`;
      }

      return `<tr>
        <td><code style="color:var(--primary);font-size:0.78rem">${c.case_number}</code></td>
        <td>${c.patient_name}</td>
        <td>${c.job_description}</td>
        <td>
          <div style="font-size:0.8rem">${fmtDate(c.due_date)}</div>
          <div style="margin-top:3px">${delivBadge}</div>
        </td>
        <td>${fmt(c.total_amount)}</td>
        <td style="color:${parseFloat(c.balance)>0?'var(--unpaid)':'var(--paid)'};font-weight:600">${fmt(c.balance)}</td>
        <td>${statusBadge(c.payment_status)}</td>
        <td>
          <button class="btn-icon" title="${c.is_delivered==1?'Unmark Delivered':'Mark as Delivered'}"
            onclick="toggleDeliveredDentist(${c.case_id})">
            <i class="bi bi-${c.is_delivered==1?'box-seam':'truck'}"></i>
          </button>
          <button class="btn-icon" title="Record Payment" onclick="openPaymentModal(${c.case_id})">
            <i class="bi bi-cash-coin"></i>
          </button>
        </td>
      </tr>`;
    }).join('')
    : `<tr><td colspan="8" style="text-align:center;padding:16px;color:var(--text-muted);font-size:0.8rem;">No cases recorded yet.</td></tr>`;

    return `
    <div class="data-table-wrap mb-4">
      <!-- Dentist Header -->
      <div class="data-table-header" style="flex-wrap:nowrap;gap:16px;">
        <div>
          <h5 style="margin:0"> ${dt.dentist_name}</h5>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:3px">
            ${dt.clinic_name    ? `<i class="bi bi-building"></i> ${dt.clinic_name} &nbsp;` : ''}
            ${dt.contact_number ? `<i class="bi bi-telephone"></i> ${dt.contact_number} &nbsp;` : ''}
            ${dt.address        ? `<i class="bi bi-geo-alt"></i> ${dt.address}` : ''}
          </div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;margin-left:auto;flex-wrap:wrap;">
          <span style="font-size:0.75rem;color:var(--paid);background:var(--paid-bg);border:1px solid var(--paid);padding:4px 10px;border-radius:8px;">
            <i class="bi bi-truck"></i> ${totalDelivered} delivered
          </span>
          <span style="font-size:0.75rem;color:#EA580C;background:#FFF7ED;border:1px solid #FDBA74;padding:4px 10px;border-radius:8px;">
            <i class="bi bi-box-seam"></i> ${totalNotDelivered} pending
          </span>
          <span style="font-size:0.75rem;color:var(--unpaid);background:var(--unpaid-bg);border:1px solid var(--unpaid);padding:4px 10px;border-radius:8px;">
            Outstanding: ${fmt(totalBalance)}
          </span>
          <button class="btn-icon" title="Edit" onclick="openEditDentistModal(${dt.dentist_id},'${dt.dentist_name.replace(/'/g,"\\'")}','${(dt.clinic_name||'').replace(/'/g,"\\'")}','${dt.contact_number||''}','${(dt.address||'').replace(/'/g,"\\'")}')">
            <i class="bi bi-pencil"></i>
          </button>
          <button class="btn-icon danger" title="Delete" onclick="deleteDentist(${dt.dentist_id})">
            <i class="bi bi-trash"></i>
          </button>
          ${totalBalance > 0 ? `<button class="btn-crimson" onclick="openDentistPaymentModal(${dt.dentist_id},'${dt.dentist_name.replace(/'/g,"\\'")}',${totalBalance})">
            <i class="bi bi-cash-coin"></i> Pay
          </button>` : ''}
        </div>
      </div>

      <!-- Summary Strip -->
      <div style="display:flex;border-bottom:1px solid var(--dark-border);">
        <div style="flex:1;padding:10px 16px;border-right:1px solid var(--dark-border);text-align:center;">
          <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.08em">Paid</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--paid)">${totalPaid}</div>
        </div>
        <div style="flex:1;padding:10px 16px;border-right:1px solid var(--dark-border);text-align:center;">
          <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.08em">Partial</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--partial)">${totalPartial}</div>
        </div>
        <div style="flex:1;padding:10px 16px;border-right:1px solid var(--dark-border);text-align:center;">
          <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.08em">Unpaid</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--unpaid)">${totalUnpaid}</div>
        </div>
        <div style="flex:1;padding:10px 16px;border-right:1px solid var(--dark-border);text-align:center;">
          <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.08em">Delivered</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--paid)">${totalDelivered}</div>
        </div>
        <div style="flex:1;padding:10px 16px;text-align:center;">
          <div style="font-size:0.62rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.08em">Balance</div>
          <div style="font-size:1.1rem;font-weight:700;color:var(--unpaid)">${fmt(totalBalance)}</div>
        </div>
      </div>

      <!-- Case Table -->
      <div class="table-responsive">
        <table class="dental-table">
          <thead>
            <tr>
              <th>Case #</th>
              <th>Patient</th>
              <th>Job Description</th>
              <th>Delivery Date</th>
              <th>Amount</th>
              <th>Balance</th>
              <th>Payment</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>${caseRows}</tbody>
        </table>
      </div>
    </div>`;
  }).join('');
}


// ─────────────────────────────────────────────────────────────
//  AUDIT
// ─────────────────────────────────────────────────────────────
async function loadAudit() {
  // Load both in parallel
  const [ra, rm] = await Promise.all([
    fetch('select.php?action=get_audit_log').then(r => r.json()),
    fetch('select.php?action=get_monthly_earnings').then(r => r.json()),
  ]);

  // ── Audit log table ──────────────────────────────────────────
  const tbody = document.getElementById('audit-table-body');
  tbody.innerHTML = ra.data && ra.data.length ? ra.data.map(a => `<tr>
    <td>${a.log_id}</td>
    <td><code style="color:var(--primary)">${a.case_number}</code></td>
    <td>${a.dentist_name}</td>
    <td>${a.patient_name}</td>
    <td>${fmt(a.total_amount)}</td>
    <td>${statusBadge(a.status)}</td>
    <td>${fmtDate(a.logged_at)}</td>
  </tr>`).join('')
  : `<tr><td colspan="7" class="no-data"><i class="bi bi-inbox"></i>No audit records yet.</td></tr>`;

  // ── Monthly earnings table ───────────────────────────────────
  const mbody = document.getElementById('monthly-earnings-body');
  const strip = document.getElementById('earnings-total-strip');

  if (!rm.data || !rm.data.length) {
    mbody.innerHTML = `<tr><td colspan="3" class="no-data"><i class="bi bi-inbox"></i>No earnings recorded yet.</td></tr>`;
    strip.innerHTML = '';
    return;
  }

  let grandTotal = 0;
  let grandCases = 0;

  mbody.innerHTML = rm.data.map((row, i) => {
    grandTotal += parseFloat(row.total_earned);
    grandCases += parseInt(row.cases_paid);
    const bg = i % 2 === 0 ? 'var(--dark-panel)' : 'transparent';
    return `<tr style="background:${bg}">
      <td style="font-weight:600;color:var(--text-main)">${row.month_label}</td>
      <td style="color:var(--text-muted)">${row.cases_paid} case${row.cases_paid != 1 ? 's' : ''}</td>
      <td style="text-align:right;font-weight:700;color:var(--paid);font-family:'Playfair Display',serif;font-size:1rem">${fmt(row.total_earned)}</td>
    </tr>`;
  }).join('');

  strip.innerHTML = `
    <span style="color:var(--text-muted)">Total Cases Paid: <strong style="color:var(--text-main)">${grandCases}</strong></span>
    <span style="color:var(--text-muted)">Grand Total Earned: <strong style="color:var(--paid);font-family:'Playfair Display',serif;font-size:1.05rem">${fmt(grandTotal)}</strong></span>
  `;
}

// ─────────────────────────────────────────────────────────────
//  MODAL: ADD CASE
// ─────────────────────────────────────────────────────────────
async function openAddCaseModal() {
  const r = await fetch('select.php?action=get_dentists');
  const d = await r.json();
  const sel = document.getElementById('inp-dentist-id');
  sel.innerHTML = '<option value="">— Select Dentist —</option>' +
    d.data.map(dt => `<option value="${dt.dentist_id}">${dt.dentist_name}</option>`).join('');
  document.getElementById('inp-patient-name').value = '';
  document.getElementById('inp-date-in').value = new Date().toISOString().split('T')[0];
  new bootstrap.Modal(document.getElementById('modalAddCase')).show();
}

async function submitAddCase() {
  const data = new FormData();
  data.append('action', 'add_case');
  data.append('dentist_id',   document.getElementById('inp-dentist-id').value);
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
    loadCases();
  } else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  MODAL: ADD DENTIST & PATIENT
// ─────────────────────────────────────────────────────────────
function openAddDentistModal() {
  document.getElementById('inp-dent-name').value    = '';
  document.getElementById('inp-dent-clinic').value  = '';
  document.getElementById('inp-dent-contact').value = '';
  document.getElementById('inp-dent-address').value = '';
  new bootstrap.Modal(document.getElementById('modalAddDentist')).show();
}
async function submitAddDentist() {
  const data = new FormData();
  data.append('action',       'add_dentist');
  data.append('dentist_name', document.getElementById('inp-dent-name').value.trim());
  data.append('clinic_name',  document.getElementById('inp-dent-clinic').value.trim());
  data.append('contact',      document.getElementById('inp-dent-contact').value.trim());
  data.append('address',      document.getElementById('inp-dent-address').value.trim());

  const r = await fetch('insert.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(d.message); bootstrap.Modal.getInstance(document.getElementById('modalAddDentist')).hide();
    loadDentists();
  } else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  MODAL: PAYMENT
// ─────────────────────────────────────────────────────────────
async function openPaymentModal(case_id) {
  document.getElementById('inp-pay-case-id').value = case_id;
  document.getElementById('inp-pay-date').value = new Date().toISOString().split('T')[0];
  document.getElementById('inp-pay-amount').value = '';

  // Load case info
  const rc = await fetch(`select.php?action=get_case&case_id=${case_id}`);
  const dc = await rc.json();
  const c  = dc.data;
  document.getElementById('pay-case-info').innerHTML =
    `<strong>${c.case_number}</strong> · ${c.patient_name} (${c.dentist_name})<br>
     <span style="color:var(--text-main)">${c.job_description}</span><br>
     Total: ${fmt(c.total_amount)} &nbsp;|&nbsp; Paid: ${fmt(c.total_paid)} &nbsp;|&nbsp;
     <span style="color:var(--unpaid)">Balance: ${fmt(c.balance)}</span>`;

  // Load payment history
  const rp = await fetch(`select.php?action=get_payments&case_id=${case_id}`);
  const dp = await rp.json();
  const list = document.getElementById('pay-history-list');
  list.innerHTML = dp.data.length ? dp.data.map(p => `
    <div class="payment-row">
      <span>${fmtDate(p.payment_date)} · ${p.payment_method}</span>
      <span style="color:var(--paid)">${fmt(p.amount_paid)}</span>
      <button class="btn-icon danger" onclick="deletePayment(${p.payment_id}, ${case_id})" style="margin-left:8px"><i class="bi bi-trash"></i></button>
    </div>`).join('')
  : `<div class="no-data" style="padding:14px"><i class="bi bi-inbox"></i> No payments yet.</div>`;

  new bootstrap.Modal(document.getElementById('modalPayment')).show();
}

async function submitPayment() {
  const data = new FormData();
  data.append('action',         'add_payment');
  data.append('case_id',        document.getElementById('inp-pay-case-id').value);
  data.append('amount_paid',    document.getElementById('inp-pay-amount').value);
  data.append('payment_date',   document.getElementById('inp-pay-date').value);
  data.append('payment_method', document.getElementById('inp-pay-method').value);
  data.append('remarks',        document.getElementById('inp-pay-remarks').value);

  const r = await fetch('insert.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(`${d.message} · Balance: ₱${parseFloat(d.remaining_balance).toLocaleString('en-PH',{minimumFractionDigits:2})}`);
    bootstrap.Modal.getInstance(document.getElementById('modalPayment')).hide();
    loadDashboardCases(); loadCases(); loadPaymentPage();
  } else toast(d.message, 'error');
}

async function deletePayment(payment_id, case_id) {
  if (!confirm('Delete this payment record?')) return;
  const data = new FormData();
  data.append('action', 'delete_payment');
  data.append('payment_id', payment_id);
  const r = await fetch('delete.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) { toast(d.message); openPaymentModal(case_id); }
  else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  MODAL: EDIT CASE
// ─────────────────────────────────────────────────────────────
function openEditCaseModal(id, job, due, amount, notes) {
  document.getElementById('edit-case-id').value    = id;
  document.getElementById('edit-job-desc').value   = job;
  document.getElementById('edit-due-date').value   = due;
  document.getElementById('edit-total-amount').value = amount;
  document.getElementById('edit-notes').value      = notes;
  new bootstrap.Modal(document.getElementById('modalEditCase')).show();
}
async function submitEditCase() {
  const data = new FormData();
  data.append('action',       'update_case');
  data.append('case_id',      document.getElementById('edit-case-id').value);
  data.append('job_desc',     document.getElementById('edit-job-desc').value.trim());
  data.append('due_date',     document.getElementById('edit-due-date').value);
  data.append('total_amount', document.getElementById('edit-total-amount').value);
  data.append('notes',        document.getElementById('edit-notes').value.trim());

  const r = await fetch('update.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(d.message); bootstrap.Modal.getInstance(document.getElementById('modalEditCase')).hide();
    loadCases();
  } else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  DENTIST BULK PAYMENT
// ─────────────────────────────────────────────────────────────
function openDentistPaymentModal(dentist_id, dentist_name, totalBalance) {
  document.getElementById('dent-pay-dentist-id').value = dentist_id;
  document.getElementById('dent-pay-name').textContent  = dentist_name;
  document.getElementById('dent-pay-date').value        = new Date().toISOString().split('T')[0];
  document.getElementById('dent-pay-amount').value      = '';
  document.getElementById('dent-pay-remarks').value     = '';
  document.getElementById('dent-pay-summary').innerHTML =
    `Total outstanding balance: <strong style="color:var(--unpaid)">${fmt(totalBalance)}</strong>`;
  new bootstrap.Modal(document.getElementById('modalDentistPayment')).show();
}

async function submitDentistPayment() {
  const dentist_id = document.getElementById('dent-pay-dentist-id').value;
  const amount     = parseFloat(document.getElementById('dent-pay-amount').value);
  const date       = document.getElementById('dent-pay-date').value;
  const method     = document.getElementById('dent-pay-method').value;
  const remarks    = document.getElementById('dent-pay-remarks').value.trim();

  if (!amount || amount <= 0 || !date) {
    toast('Amount and payment date are required.', 'error'); return;
  }

  const data = new FormData();
  data.append('action',         'dentist_bulk_payment');
  data.append('dentist_id',     dentist_id);
  data.append('amount',         amount);
  data.append('payment_date',   date);
  data.append('payment_method', method);
  data.append('remarks',        remarks);

  const r = await fetch('insert.php', { method:'POST', body: data });
  const d = await r.json();

  if (d.success) {
    toast(`Payment recorded — ${d.cases_settled} case(s) settled, ₱${parseFloat(d.remaining).toLocaleString('en-PH',{minimumFractionDigits:2})} remaining balance.`);
    bootstrap.Modal.getInstance(document.getElementById('modalDentistPayment')).hide();
    loadDentists(); loadDashboardCases();
  } else {
    toast(d.message, 'error');
  }
}

// ─────────────────────────────────────────────────────────────
//  MODAL: EDIT DENTIST
// ─────────────────────────────────────────────────────────────
function openEditDentistModal(id, name, clinic, contact, address) {
  document.getElementById('edit-dentist-id').value   = id;
  document.getElementById('edit-dentist-name').value = name;
  document.getElementById('edit-clinic-name').value  = clinic;
  document.getElementById('edit-contact').value      = contact;
  document.getElementById('edit-address').value      = address;
  new bootstrap.Modal(document.getElementById('modalEditDentist')).show();
}
async function submitEditDentist() {
  const data = new FormData();
  data.append('action',       'update_dentist');
  data.append('dentist_id',   document.getElementById('edit-dentist-id').value);
  data.append('dentist_name', document.getElementById('edit-dentist-name').value.trim());
  data.append('clinic_name',  document.getElementById('edit-clinic-name').value.trim());
  data.append('contact',      document.getElementById('edit-contact').value.trim());
  data.append('address',      document.getElementById('edit-address').value.trim());

  const r = await fetch('update.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) {
    toast(d.message); bootstrap.Modal.getInstance(document.getElementById('modalEditDentist')).hide();
    loadDentists();
  } else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  DELETE
// ─────────────────────────────────────────────────────────────
async function deleteCase(case_id) {
  if (!confirm('Delete this dental case and all its payment records? This cannot be undone.')) return;
  const data = new FormData();
  data.append('action', 'delete_case');
  data.append('case_id', case_id);
  const r = await fetch('delete.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) { toast(d.message); loadCases(); loadDashboardCases(); }
  else toast(d.message, 'error');
}

async function deleteDentist(dentist_id) {
  if (!confirm('Delete this dentist? Their patients (with no cases) will also be removed.')) return;
  const data = new FormData();
  data.append('action', 'delete_dentist');
  data.append('dentist_id', dentist_id);
  const r = await fetch('delete.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) { toast(d.message); loadDentists(); }
  else toast(d.message, 'error');
}

async function deletePatient(patient_id) {
  if (!confirm('Delete this patient?')) return;
  const data = new FormData();
  data.append('action', 'delete_patient');
  data.append('patient_id', patient_id);
  const r = await fetch('delete.php', { method:'POST', body: data });
  const d = await r.json();
  if (d.success) { toast(d.message); loadPatients(); }
  else toast(d.message, 'error');
}

// ─────────────────────────────────────────────────────────────
//  INIT
// ─────────────────────────────────────────────────────────────

loadDashboardCases();
</script>
</body>
</html>
