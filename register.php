<?php
// ─────────────────────────────────────────────
//  register.php
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'index.php' : 'dentist.php'));
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config.php';

    $role           = $_POST['role']            ?? 'dentist';
    $full_name      = trim($_POST['full_name']   ?? '');
    $username       = trim($_POST['username']    ?? '');
    $password       = $_POST['password']         ?? '';
    $confirm        = $_POST['confirm']          ?? '';
    $contact        = trim($_POST['contact']     ?? '');
    $clinic_name    = trim($_POST['clinic_name'] ?? '');
    $address        = trim($_POST['address']     ?? '');

    // Validation
    if (!$full_name || !$username || !$password || !$contact) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $conn = getConnection();

        // Check username taken
        $chk = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $chk->bind_param("s", $username);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = 'Username already taken. Please choose another.';
            $chk->close();
            $conn->close();
        } else {
            $chk->close();
            $conn->begin_transaction();

            try {
                $hash      = password_hash($password, PASSWORD_DEFAULT);
                $dentist_id = null;

                // If dentist: create dentist record first
                if ($role === 'dentist') {
                    $d = $conn->prepare("INSERT INTO dentists (dentist_name, clinic_name, contact_number, address) VALUES (?, ?, ?, ?)");
                    $d->bind_param("ssss", $full_name, $clinic_name, $contact, $address);
                    $d->execute();
                    $dentist_id = $conn->insert_id;
                    $d->close();
                }

                // Insert user
                $u = $conn->prepare("INSERT INTO users (full_name, username, password_hash, role, contact_number, dentist_id) VALUES (?, ?, ?, ?, ?, ?)");
                $u->bind_param("sssssi", $full_name, $username, $hash, $role, $contact, $dentist_id);
                $u->execute();
                $u->close();

                $conn->commit();
                $success = 'Account created successfully! You can now sign in.';

            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Registration failed: ' . $e->getMessage();
            }

            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register — Tata Dental Laboratory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
  <style>
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:24px 0; }
    .auth-card {
      width:100%; max-width:480px;
      background:var(--dark-card);
      border:1px solid var(--dark-border);
      border-radius:18px;
      padding:36px;
    }
    .auth-logo  { font-size:2.2rem; text-align:center; margin-bottom:8px; }
    .auth-title { font-family:'Playfair Display',serif; font-size:1.4rem; color:var(--text-main); text-align:center; margin-bottom:4px; }
    .auth-sub   { font-size:0.78rem; color:var(--text-muted); text-align:center; margin-bottom:24px; }
    .auth-link  { color:var(--gold-lt); font-size:0.83rem; text-decoration:none; }
    .auth-link:hover { color:#fff; }
    .error-box   { background:var(--unpaid-bg); border:1px solid var(--unpaid); border-radius:8px; padding:10px 14px; font-size:0.83rem; color:#F87171; margin-bottom:16px; }
    .success-box { background:var(--paid-bg);   border:1px solid var(--paid);   border-radius:8px; padding:10px 14px; font-size:0.83rem; color:#4ADE80; margin-bottom:16px; }
    .role-toggle { display:flex; gap:0; margin-bottom:24px; border:1px solid var(--dark-border); border-radius:10px; overflow:hidden; }
    .role-btn {
      flex:1; padding:10px; text-align:center; cursor:pointer;
      font-size:0.85rem; font-weight:500; font-family:'DM Sans',sans-serif;
      background:transparent; border:none; color:var(--text-muted);
      transition:all 0.15s;
    }
    .role-btn.active { background:var(--crimson); color:#fff; }
    .dentist-fields, .admin-fields { display:none; }
    .dentist-fields.show, .admin-fields.show { display:block; }
    .section-label-small { font-size:0.68rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.1em; font-weight:600; margin:16px 0 10px; padding-bottom:6px; border-bottom:1px solid var(--dark-border); }
  </style>
</head>
<body>
<div class="auth-card">
  <div class="auth-logo">🦷</div>
  <div class="auth-title">Create Account</div>
  <div class="auth-sub">Tata Dental Laboratory Management System</div>

  <?php if ($error):   ?><div class="error-box"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="success-box"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?> <a href="login.php" class="auth-link">Sign in →</a></div><?php endif; ?>

  <form method="POST" id="reg-form">
    <!-- Role Toggle -->
    <div class="section-label-small">Register as</div>
    <div class="role-toggle">
      <button type="button" class="role-btn active" id="btn-dentist" onclick="setRole('dentist')">
        <i class="bi bi-person-badge"></i> Dentist
      </button>
      <button type="button" class="role-btn" id="btn-admin" onclick="setRole('admin')">
        <i class="bi bi-shield-lock"></i> Admin
      </button>
    </div>
    <input type="hidden" name="role" id="role-input" value="dentist"/>

    <!-- Common Fields -->
    <div class="section-label-small">Account Details</div>
    <div class="row g-3 mb-2">
      <div class="col-12">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" class="form-control" placeholder="e.g. Dr. Juan Santos" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"/>
      </div>
      <div class="col-12">
        <label class="form-label">Username *</label>
        <input type="text" name="username" class="form-control" placeholder="Choose a username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"/>
      </div>
      <div class="col-md-6">
        <label class="form-label">Password *</label>
        <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required/>
      </div>
      <div class="col-md-6">
        <label class="form-label">Confirm Password *</label>
        <input type="password" name="confirm" class="form-control" placeholder="Repeat password" required/>
      </div>
      <div class="col-12">
        <label class="form-label">Contact Number *</label>
        <input type="text" name="contact" class="form-control" placeholder="09XX-XXX-XXXX" required value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>"/>
      </div>
    </div>

    <!-- Dentist-only Fields -->
    <div class="dentist-fields show" id="dentist-fields">
      <div class="section-label-small">Clinic Information</div>
      <div class="row g-3 mb-2">
        <div class="col-12">
          <label class="form-label">Clinic Name</label>
          <input type="text" name="clinic_name" class="form-control" placeholder="e.g. Santos Dental Clinic" value="<?= htmlspecialchars($_POST['clinic_name'] ?? '') ?>"/>
        </div>
        <div class="col-12">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" placeholder="e.g. Tagum City, Davao del Norte" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"/>
        </div>
      </div>
    </div>

    <div style="margin-top:20px;">
      <button type="submit" class="btn-crimson w-100" style="padding:10px">
        <i class="bi bi-person-plus"></i> Create Account
      </button>
    </div>
  </form>

  <div style="text-align:center; margin-top:16px; font-size:0.83rem; color:var(--text-muted);">
    Already have an account? <a href="login.php" class="auth-link">Sign in here</a>
  </div>
</div>

<script>
function setRole(role) {
  document.getElementById('role-input').value = role;
  document.getElementById('btn-dentist').classList.toggle('active', role === 'dentist');
  document.getElementById('btn-admin').classList.toggle('active', role === 'admin');
  document.getElementById('dentist-fields').classList.toggle('show', role === 'dentist');
}
// Restore role if form resubmitted with error
const savedRole = '<?= htmlspecialchars($_POST['role'] ?? 'dentist') ?>';
if (savedRole) setRole(savedRole);
</script>
</body>
</html>
