<?php
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) { redirect('student/dashboard.php'); }

$error    = '';
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name            = trim($_POST['name']             ?? '');
    $admissionNumber = trim($_POST['admission_number'] ?? '');
    $email           = trim($_POST['email']            ?? '');
    $phone           = trim($_POST['phone']            ?? '');
    $password        = trim($_POST['password']         ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    $formData        = $_POST;

    if (!$name || !$admissionNumber || !$email || !$password || !$confirmPassword) {
        $error = 'All fields except phone are required.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = "Email \"$email\" is already registered.";
        } else {
            $check2 = $db->prepare("SELECT id FROM users WHERE admission_number = ?");
            $check2->execute([$admissionNumber]);
            if ($check2->fetch()) {
                $error = "Admission number \"$admissionNumber\" is already registered.";
            } else {
                $stmt = $db->prepare("INSERT INTO users (name, admission_number, email, phone, password, role) VALUES (?,?,?,?,?,'STUDENT')");
                $stmt->execute([$name, $admissionNumber, $email, $phone, $password]);
                $userId = (int)$db->lastInsertId();

                $_SESSION['user_id']          = $userId;
                $_SESSION['user_name']        = $name;
                $_SESSION['user_email']       = $email;
                $_SESSION['role']             = 'STUDENT';
                $_SESSION['admission_number'] = $admissionNumber;

                setFlash('success', "Welcome, $name! Your account has been created.");
                redirect('student/dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register — CampusEats</title>
  <meta name="description" content="Create your CampusEats student account."/>
  <link rel="stylesheet" href="assets/css/main.css"/>
  <style>
    body { min-height: 100vh; background: #0f0e0c; font-family: 'DM Sans', sans-serif; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
    body::before { background-image: none; }
    .wrapper { width: 100%; max-width: 460px; animation: fadeUp 0.6s ease both; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: translateY(0); } }
    .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 2rem; }
    .brand-icon { width: 44px; height: 44px; background: linear-gradient(135deg, #f5a623, #e8431a); border-radius: 12px; display: grid; place-items: center; font-size: 1.3rem; }
    .brand-name { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.25rem; color: #f0ece4; letter-spacing: -0.02em; }
    .brand-name span { color: #f5a623; }
    .card { background: #1a1916; border: 1px solid #2e2c28; border-radius: 20px; padding: 2.2rem 2rem; }
    .card-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.5rem; color: #f0ece4; letter-spacing: -0.03em; margin-bottom: 0.4rem; }
    .card-sub { font-size: 0.875rem; color: #7a776e; margin-bottom: 2rem; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
    .form-group { margin-bottom: 1rem; }
    .form-label { display: block; font-size: 0.78rem; font-weight: 600; color: #7a776e; letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 0.4rem; }
    .form-input { width: 100%; background: #232119; border: 1px solid #2e2c28; border-radius: 10px; color: #f0ece4; font-family: 'DM Sans', sans-serif; font-size: 0.9rem; padding: 0.72rem 1rem; outline: none; transition: border-color 0.2s; }
    .form-input::placeholder { color: #4a4840; }
    .form-input:focus { border-color: #f5a623; }
    .error-msg { background: rgba(255,92,92,0.1); border: 1px solid rgba(255,92,92,0.3); color: #ff5c5c; font-size: 0.83rem; border-radius: 8px; padding: 0.6rem 0.9rem; margin-bottom: 1rem; }
    .btn-register { width: 100%; background: linear-gradient(135deg, #f5a623 0%, #e8431a 100%); border: none; border-radius: 10px; color: #0f0e0c; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.95rem; padding: 0.85rem; cursor: pointer; transition: opacity 0.2s; margin-top: 0.5rem; }
    .btn-register:hover { opacity: 0.88; }
    .login-row { text-align: center; font-size: 0.8rem; color: #7a776e; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #2e2c28; }
    .login-row a { color: #f5a623; text-decoration: none; font-weight: 600; }
    @media (max-width: 420px) { .form-row { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<div class="wrapper">
  <div class="brand">
    <div class="brand-icon">🍽</div>
    <div class="brand-name">Campus<span>Eats</span></div>
  </div>
  <div class="card">
    <h1 class="card-title">Create account</h1>
    <p class="card-sub">Register as a student to start pre-ordering</p>

    <?php if ($error): ?>
      <div class="error-msg"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="name">Full Name</label>
          <input class="form-input" type="text" id="name" name="name" required placeholder="John Doe" value="<?= e($formData['name'] ?? '') ?>"/>
        </div>
        <div class="form-group">
          <label class="form-label" for="admission_number">Admission No.</label>
          <input class="form-input" type="text" id="admission_number" name="admission_number" required placeholder="ADM2024001" value="<?= e($formData['admission_number'] ?? '') ?>"/>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email</label>
        <input class="form-input" type="email" id="email" name="email" required placeholder="you@college.edu" value="<?= e($formData['email'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label class="form-label" for="phone">Phone (optional)</label>
        <input class="form-input" type="tel" id="phone" name="phone" placeholder="+91 9876543210" value="<?= e($formData['phone'] ?? '') ?>"/>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input class="form-input" type="password" id="password" name="password" required placeholder="Min 6 chars"/>
        </div>
        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm</label>
          <input class="form-input" type="password" id="confirm_password" name="confirm_password" required placeholder="Repeat password"/>
        </div>
      </div>
      <button type="submit" class="btn-register">Create Account →</button>
    </form>
    <div class="login-row">Already registered? <a href="login.php">Sign in →</a></div>
  </div>
</div>
</body>
</html>
