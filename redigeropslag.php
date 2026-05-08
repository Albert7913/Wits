<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$current_uid = $_SESSION['uid'];
$pid = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
if ($pid <= 0) { header("Location: Rigtighjemmeside.php"); exit(); }

$post = get_post($pid);
if (!$post || strcasecmp(trim($post['uid']), trim($current_uid)) !== 0) {
    header("Location: Rigtighjemmeside.php"); exit();
}

$error = '';

if (isset($_POST['save'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        header("Location: Rigtighjemmeside.php"); exit();
    }
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($title !== '' && strlen($title) <= 200) {
        modify_post($pid, $title, $content);
        header("Location: Rigtighjemmeside.php"); exit();
    } else {
        $error = 'Title is required and must be under 200 characters.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WITS — Edit post</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>

<nav class="navbar">
  <a class="navbar-brand" href="Rigtighjemmeside.php">WIT<span>S</span></a>
  <span class="navbar-center" id="current-time"></span>
  <ul class="navbar-right">
    <li><a href="Rigtighjemmeside.php">← Back</a></li>
    <li><a href="login.php?logout=1">Sign out</a></li>
  </ul>
</nav>

<div class="page-wrap">
  <div class="page-header">
    <h1>Edit post</h1>
    <p>Make changes to your post below</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card">
    <form action="redigeropslag.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="post_id"    value="<?= (int)$pid ?>">
      <input type="hidden" name="save"       value="1">

      <div class="form-group">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" maxlength="200"
               value="<?= htmlspecialchars($post['title']) ?>" required>
      </div>

      <div class="form-group">
        <label for="content">Content</label>
        <textarea id="content" name="content" rows="8" required><?= htmlspecialchars($post['content']) ?></textarea>
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="Rigtighjemmeside.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
