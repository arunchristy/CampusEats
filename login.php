<?php
require_once __DIR__ . '/includes/helpers.php';

// Already logged in? Redirect by role
if (isLoggedIn()) {
    switch (getRole()) {
        case 'ADMIN':   redirect('admin/dashboard.php'); break;
        case 'STAFF':   redirect('staff/dashboard.php'); break;
        case 'STUDENT': redirect('student/dashboard.php'); break;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginMode = $_POST['login_mode']       ?? 'email';
    $password  = trim($_POST['password']    ?? '');
    $db        = getDB();
    $user      = null;

    if ($loginMode === 'email') {
        $email = trim($_POST['email'] ?? '');
        $stmt  = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } elseif ($loginMode === 'admission') {
        $admNo = trim($_POST['admission_number'] ?? '');
        $stmt  = $db->prepare("SELECT * FROM users WHERE admission_number = ? AND role = 'STUDENT'");
        $stmt->execute([$admNo]);
        $user = $stmt->fetch();
    }

    if (!$user || $user['password'] !== $password) {
        $error = 'Invalid credentials. Please try again.';
    } elseif ($user['is_blocked']) {
        $error = 'Your account has been blocked. Contact admin.';
    } else {
        $_SESSION['user_id']          = $user['id'];
        $_SESSION['user_name']        = $user['name'];
        $_SESSION['user_email']       = $user['email'];
        $_SESSION['role']             = $user['role'];
        $_SESSION['admission_number'] = $user['admission_number'] ?? '';

        switch ($user['role']) {
            case 'ADMIN':   redirect('admin/dashboard.php'); break;
            case 'STAFF':   redirect('staff/dashboard.php'); break;
            case 'STUDENT': redirect('student/dashboard.php'); break;
            default:        redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — CampusEats</title>
  <meta name="description" content="Sign in to your CampusEats canteen account."/>
  <link rel="stylesheet" href="assets/css/main.css"/>
  <style>
    body { min-height: 100vh; background: #0f0e0c; font-family: 'DM Sans', sans-serif; display: flex; align-items: center; justify-content: center; padding: 1.5rem; overflow: hidden; }
    body::before { background-image: none; }
    body::after { content: ''; position: fixed; width: 500px; height: 500px; background: radial-gradient(circle, rgba(232,67,26,0.06) 0%, transparent 70%); bottom: -100px; right: -100px; pointer-events: none; }
    .page-bg-blob { position: fixed; width: 600px; height: 600px; background: radial-gradient(circle, rgba(245,166,35,0.07) 0%, transparent 70%); top: -150px; left: -150px; pointer-events: none; }
    .wrapper { width: 100%; max-width: 440px; animation: fadeUp 0.6s ease both; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: translateY(0); } }
    .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 2.5rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, #f5a623, #e8431a); border-radius: 12px; display: grid; place-items: center; font-size: 1.3rem; }
    .brand-name { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.25rem; color: #f0ece4; letter-spacing: -0.02em; }
    .brand-name span { color: #f5a623; }
    .card { background: #1a1916; border: 1px solid #2e2c28; border-radius: 20px; padding: 2.2rem 2rem; }
    .card-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.6rem; color: #f0ece4; letter-spacing: -0.03em; margin-bottom: 0.4rem; }
    .card-sub { font-size: 0.875rem; color: #7a776e; margin-bottom: 2rem; }
    .tab-group { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; background: #232119; border: 1px solid #2e2c28; border-radius: 10px; padding: 4px; margin-bottom: 1.8rem; }
    .tab-btn { background: transparent; border: none; color: #7a776e; font-family: 'DM Sans', sans-serif; font-size: 0.875rem; font-weight: 500; padding: 0.55rem; border-radius: 7px; cursor: pointer; transition: background 0.2s, color 0.2s; }
    .tab-btn.active { background: #f5a623; color: #0f0e0c; font-weight: 600; }
    .form-group { margin-bottom: 1.1rem; }
    .form-label { display: block; font-size: 0.8rem; font-weight: 500; color: #7a776e; letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 0.45rem; }
    .form-input { width: 100%; background: #232119; border: 1px solid #2e2c28; border-radius: 10px; color: #f0ece4; font-family: 'DM Sans', sans-serif; font-size: 0.95rem; padding: 0.75rem 1rem; outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input::placeholder { color: #4a4840; }
    .form-input:focus { border-color: #f5a623; box-shadow: 0 0 0 3px rgba(245,166,35,0.1); }
    #admission-group { overflow: hidden; max-height: 0; opacity: 0; transition: max-height 0.35s ease, opacity 0.3s ease, margin 0.3s ease; margin-bottom: 0; }
    #admission-group.visible { max-height: 100px; opacity: 1; margin-bottom: 1.1rem; }
    .error-msg { background: rgba(255,92,92,0.1); border: 1px solid rgba(255,92,92,0.3); color: #ff5c5c; font-size: 0.83rem; border-radius: 8px; padding: 0.6rem 0.9rem; margin-bottom: 1.1rem; }
    .btn-login { width: 100%; background: linear-gradient(135deg, #f5a623 0%, #e8431a 100%); border: none; border-radius: 10px; color: #0f0e0c; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.95rem; letter-spacing: 0.02em; padding: 0.85rem; cursor: pointer; transition: opacity 0.2s, transform 0.15s; margin-top: 0.5rem; }
    .btn-login:hover { opacity: 0.88; }
    .btn-login:active { transform: scale(0.98); }
    .signup-row { text-align: center; font-size: 0.8rem; color: #7a776e; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #2e2c28; }
    .signup-row a { color: #f5a623; text-decoration: none; font-weight: 600; }
    .signup-row a:hover { text-decoration: underline; }
    .footer-note { text-align: center; font-size: 0.78rem; color: #7a776e; margin-top: 1.5rem; }
  </style>
</head>
<body>
<div class="page-bg-blob"></div>
<div class="wrapper">
  <div class="brand">
    <div class="brand-icon">🍽</div>
    <div class="brand-name">Campus<span>Eats</span></div>
  </div>
  <div class="card">
    <h1 class="card-title">Welcome back</h1>
    <p class="card-sub">Sign in to your canteen account</p>

    <div class="tab-group">
      <button class="tab-btn active" onclick="switchMode('email')" id="tab-email">Email Login</button>
      <button class="tab-btn" onclick="switchMode('admission')" id="tab-admission">Admission No.</button>
    </div>

    <?php if ($error): ?>
      <div class="error-msg"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" id="login-form">
      <input type="hidden" name="login_mode" id="login_mode" value="email"/>

      <div class="form-group" id="email-group">
        <label class="form-label" for="email">Email Address</label>
        <input class="form-input" type="email" id="email" name="email" placeholder="you@college.edu" autocomplete="email"/>
      </div>

      <div id="admission-group">
        <label class="form-label" for="admission_number">Admission Number</label>
        <input class="form-input" type="text" id="admission_number" name="admission_number" placeholder="e.g. ADM2024001"/>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input class="form-input" type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required/>
      </div>

      <button type="submit" class="btn-login">Sign In →</button>
    </form>

    <p class="footer-note">&nbsp;·&nbsp; Use Email or Admission No for Login.</p>
    <div class="signup-row">New student? <a href="register.php">Create an account →</a></div>
  </div>
</div>

<script>
  function switchMode(mode) {
    const admGroup   = document.getElementById('admission-group');
    const emailGroup = document.getElementById('email-group');
    const tabEmail   = document.getElementById('tab-email');
    const tabAdm     = document.getElementById('tab-admission');
    const modeInput  = document.getElementById('login_mode');
    const emailInput = document.getElementById('email');
    const admInput   = document.getElementById('admission_number');
    if (mode === 'admission') {
      admGroup.classList.add('visible');
      emailGroup.style.display = 'none';
      tabAdm.classList.add('active');
      tabEmail.classList.remove('active');
      modeInput.value = 'admission';
      emailInput.removeAttribute('required');
      admInput.setAttribute('required', '');
    } else {
      admGroup.classList.remove('visible');
      emailGroup.style.display = 'block';
      tabEmail.classList.add('active');
      tabAdm.classList.remove('active');
      modeInput.value = 'email';
      admInput.removeAttribute('required');
      emailInput.setAttribute('required', '');
    }
  }
  document.getElementById('email').setAttribute('required', '');
</script>
</body>
</html>
