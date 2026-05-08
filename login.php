<?php
session_start();

require_once __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: Hjemmeskærm.php");
    exit();
}

if (!empty($_SESSION['uid'])) { header("Location: Rigtighjemmeside.php"); exit(); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $uid  = trim($_POST['uid']      ?? '');
        $pass = $_POST['password'] ?? '';
        if ($uid === '' || $pass === '') {
            $error = 'Please fill in both fields.';
        } elseif (login($uid, $pass)) {
            session_regenerate_id(true);
            $_SESSION['uid']        = $uid;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header("Location: Rigtighjemmeside.php");
            exit();
        } else {
            $error = 'Incorrect username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WITS — Sign in</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
  <a class="navbar-brand" href="Hjemmeskærm.php">WIT<span>S</span></a>
</nav>

<div class="form-card">
  <h1>Welcome back</h1>
  <p class="subtitle">Sign in to your WITS account</p>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form action="login.php" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div class="form-group">
      <label for="uid">Username</label>
      <input type="text" id="uid" name="uid" required autocomplete="username">
    </div>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button type="submit" class="btn btn-primary btn-full">Sign in</button>
  </form>

  <div class="divider"></div>
  <p style="text-align:center;font-size:13.5px;color:var(--text-light)">
    Don't have an account? <a href="opretbruger.php">Join free</a>
  </p>
</div>
</body>
</html>
