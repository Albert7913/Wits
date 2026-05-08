<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $uid     = $_SESSION['uid'];
        $title   = trim($_POST['title']   ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title === '' || $content === '') {
            $error = 'Title and content are required.';
        } elseif (strlen($title) > 200) {
            $error = 'Title may not exceed 200 characters.';
        } else {
            $pid = add_post($uid, $title, $content);
            if ($pid === false) {
                $error = 'Could not create post. Please try again.';
            } else {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
                    $finfo   = new finfo(FILEINFO_MIME_TYPE);
                    $mime    = $finfo->file($_FILES['image']['tmp_name']);
                    if (!in_array($mime, $allowed, true)) {
                        $error = 'Only JPEG, PNG, GIF and WebP images are allowed.';
                        modify_post($pid, '[SLETTET]', '');
                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $error = 'Image may not exceed 5 MB.';
                        modify_post($pid, '[SLETTET]', '');
                    } else {
                        $iid = add_img($_FILES['image']['tmp_name'], $mime);
                        if ($iid !== false) add_attachment($pid, $iid);
                        header("Location: Rigtighjemmeside.php"); exit();
                    }
                } else {
                    header("Location: Rigtighjemmeside.php"); exit();
                }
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
  <title>WITS — New post</title>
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
    <h1>New post</h1>
    <p>Share something with the WITS community</p>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card">
    <form action="opretopslag.php" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

      <div class="form-group">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" maxlength="200" placeholder="Give your post a title…" required>
      </div>

      <div class="form-group">
        <label for="content">Content</label>
        <textarea id="content" name="content" rows="8" placeholder="What's on your mind?" required></textarea>
      </div>

      <div class="form-group">
        <label for="image">Image <span style="color:var(--muted);font-weight:400">(optional, max 5 MB)</span></label>
        <input type="file" id="image" name="image" accept="image/*">
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-primary">Publish post</button>
        <a href="Rigtighjemmeside.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
