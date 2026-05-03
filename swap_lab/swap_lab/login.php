<?php
// login.php – Login & Signup
require_once 'includes/db.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';
$tab     = 'login'; // default tab

// ── Handle LOGIN ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $tab   = 'login';
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email && $pass) {
        $stmt = $conn->prepare("SELECT User_ID, Anon_Name, Password_Hash FROM USER WHERE Email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row && password_verify($pass, $row['Password_Hash'])) {
            $_SESSION['user_id']   = $row['User_ID'];
            $_SESSION['anon_name'] = $row['Anon_Name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}

// ── Handle SIGNUP ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $tab   = 'signup';
    $anon  = trim($_POST['anon_name']  ?? '');
    $email = trim($_POST['email']      ?? '');
    $dept  = trim($_POST['department'] ?? '');
    $level = $_POST['skill_level']     ?? 'Beginner';
    $pass  = $_POST['password']        ?? '';
    $cpass = $_POST['confirm_pass']    ?? '';

    if (!$anon || !$email || !$pass) {
        $error = 'Please fill in all required fields.';
    } elseif ($pass !== $cpass) {
        $error = 'Passwords do not match.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO USER (Anon_Name, Email, Password_Hash, Department, Skill_Level) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss', $anon, $email, $hash, $dept, $level);
        if ($stmt->execute()) {
            $success = 'Account created! You can now log in.';
            $tab = 'login';
        } else {
            $error = 'That username or email is already taken.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Swap Lab – Login</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-box">

    <div class="auth-logo">
      <div class="logo-big">⟨ SwapLab ⟩</div>
      <div class="logo-tagline">Anonymous Skill Exchange Platform</div>
    </div>

    <?php if ($error):   ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <!-- Tabs -->
    <div class="auth-tabs">
      <div class="auth-tab <?= $tab==='login'  ? 'active' : '' ?>" onclick="showTab('login')">Login</div>
      <div class="auth-tab <?= $tab==='signup' ? 'active' : '' ?>" onclick="showTab('signup')">Create Account</div>
    </div>

    <!-- LOGIN FORM -->
    <div id="form-login" style="display:<?= $tab==='login' ? 'block' : 'none' ?>">
      <form method="POST">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label>Email</label>
          <input class="form-control" type="email" name="email" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input class="form-control" type="password" name="password" placeholder="••••••••" required>
        </div>
        <button class="btn btn-primary" style="width:100%" type="submit">Login →</button>
      </form>
      <p style="margin-top:14px;font-size:0.83rem;color:var(--text-muted);text-align:center">
        Demo: <code>alice@example.com</code> / <code>password</code>
      </p>
    </div>

    <!-- SIGNUP FORM -->
    <div id="form-signup" style="display:<?= $tab==='signup' ? 'block' : 'none' ?>">
      <form method="POST">
        <input type="hidden" name="action" value="signup">
        <div class="form-group">
          <label>Anonymous Username *</label>
          <input class="form-control" type="text" name="anon_name" placeholder="Anon_YourName" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Email *</label>
            <input class="form-control" type="email" name="email" required>
          </div>
          <div class="form-group">
            <label>Department</label>
            <input class="form-control" type="text" name="department" placeholder="e.g. Design">
          </div>
        </div>
        <div class="form-group">
          <label>Skill Level</label>
          <select class="form-control" name="skill_level">
            <option>Beginner</option>
            <option>Intermediate</option>
            <option>Advanced</option>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Password *</label>
            <input class="form-control" type="password" name="password" required>
          </div>
          <div class="form-group">
            <label>Confirm Password *</label>
            <input class="form-control" type="password" name="confirm_pass" required>
          </div>
        </div>
        <button class="btn btn-primary" style="width:100%" type="submit">Create Account →</button>
      </form>
    </div>

  </div>
</div>

<script>
function showTab(tab) {
  document.getElementById('form-login').style.display  = tab === 'login'  ? 'block' : 'none';
  document.getElementById('form-signup').style.display = tab === 'signup' ? 'block' : 'none';
  document.querySelectorAll('.auth-tab').forEach((el, i) => {
    el.classList.toggle('active', (i===0 && tab==='login') || (i===1 && tab==='signup'));
  });
}
</script>
</body>
</html>
