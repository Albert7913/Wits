<?php
session_start();
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['uid'])) { header("Location: Rigtighjemmeside.php"); exit(); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $uid       = trim($_POST['uid']       ?? '');
        $firstname = trim($_POST['firstname'] ?? '');
        $lastname  = trim($_POST['lastname']  ?? '');
        $password  = $_POST['password'] ?? '';

        if ($uid === '' || $firstname === '' || $password === '') {
            $error = 'Username, first name and password are required.';
        } elseif (strlen($uid) > 50 || strlen($firstname) > 50 || strlen($lastname) > 50) {
            $error = 'One or more fields exceed the maximum length (50 chars).';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $existing = get_user($uid);
            if ($existing !== false && !empty($existing['uid'])) {
                $error = 'That username is already taken.';
            } else {
                $ok = add_user($uid, $firstname, $lastname, $password);
                if ($ok) { header("Location: login.php"); exit(); }
                else $error = 'Could not create account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WITS — Create account</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
  <a class="navbar-brand" href="Hjemmeskærm.php">WIT<span>S</span></a>
</nav>

<div class="form-card">
  <h1>Join WITS</h1>
  <p class="subtitle">Create your free account</p>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form action="opretbruger.php" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <div class="form-group">
      <label for="uid">Username</label>
      <input type="text" id="uid" name="uid" maxlength="50" required autocomplete="username">
    </div>

    <div class="form-group">
      <label for="firstname">First name</label>
      <input type="text" id="firstname" name="firstname" maxlength="50" required>
    </div>

    <div class="form-group">
      <label for="lastname">Last name <span style="color:var(--muted);font-weight:400">(optional)</span></label>
      <input type="text" id="lastname" name="lastname" maxlength="50" autocomplete="family-name">
    </div>

    <div class="form-group">
      <label for="password">Password <span style="color:var(--muted);font-weight:400">(min. 6 chars)</span></label>
      <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-primary btn-full">Create account</button>
  </form>

  <div class="divider"></div>
  <p style="text-align:center;font-size:13.5px;color:var(--text-light)">
    Already have an account? <a href="login.php">Sign in</a>
  </p>
</div>
</body>
</html>
