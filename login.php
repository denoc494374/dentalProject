<?php
// ─────────────────────────────────────────────
//  login.php
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

// Already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'index.php' : 'dentist.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT user_id, full_name, password_hash, role, dentist_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conn->close();

        if ($row && password_verify($password, $row['password_hash'])) {
            $_SESSION['user_id']    = $row['user_id'];
            $_SESSION['full_name']  = $row['full_name'];
            $_SESSION['role']       = $row['role'];
            $_SESSION['dentist_id'] = $row['dentist_id'];
            header('Location: ' . ($row['role'] === 'admin' ? 'index.php' : 'dentist.php'));
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — Tata Dental Laboratory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
  <style>
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .auth-card {
      width: 100%; max-width: 420px;
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: 18px;
      padding: 40px 36px;
    }
    .auth-logo { font-size: 2.4rem; text-align:center; margin-bottom: 8px; }
    .auth-title { font-family:'Playfair Display',serif; font-size:1.5rem; color:var(--text-main); text-align:center; margin-bottom:4px; }
    .auth-sub   { font-size:0.78rem; color:var(--text-muted); text-align:center; margin-bottom:28px; }
    .auth-link  { color:var(--gold-lt); font-size:0.83rem; text-decoration:none; }
    .auth-link:hover { color:#fff; }
    .error-box  { background:var(--unpaid-bg); border:1px solid var(--unpaid); border-radius:8px; padding:10px 14px; font-size:0.83rem; color:#F87171; margin-bottom:16px; }
  </style>
</head>
<body>
<div class="auth-card">
  <div class="auth-logo">🦷</div>
  <div class="auth-title">Tata Dental Laboratory</div>
  <div class="auth-sub">Management System — Sign in to continue</div>

  <?php if ($error): ?>
    <div class="error-box"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Username</label>
      <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus/>
    </div>
    <div class="mb-4">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" placeholder="Enter your password" required/>
    </div>
    <button type="submit" class="btn-crimson w-100" style="padding:10px">
      <i class="bi bi-box-arrow-in-right"></i> Sign In
    </button>
  </form>

  <div style="text-align:center; margin-top:20px; font-size:0.83rem; color:var(--text-muted);">
    Don't have an account? <a href="register.php" class="auth-link">Register here</a>
  </div>
</div>
</body>
</html>
