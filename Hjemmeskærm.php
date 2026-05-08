<?php
session_start();
if (!empty($_SESSION['uid'])) {
    header("Location: Rigtighjemmeside.php");
    exit();
}
require_once __DIR__ . '/db.php';

$pids = get_pids();
if (!is_array($pids)) $pids = [];
$pids = array_reverse($pids);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WITS — What's In The Scene</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>

<nav class="navbar">
  <a class="navbar-brand" href="Hjemmeskærm.php">WIT<span>S</span></a>
  <span class="navbar-center" id="current-time"></span>
  <ul class="navbar-right">
    <li><a href="login.php">Sign in</a></li>
    <li><a href="opretbruger.php" class="btn-primary">Join free</a></li>
  </ul>
</nav>

<div class="page-wrap">
  <div class="hero">
    <h1>Share what's on your mind.</h1>
    <p>WITS is an open community where anyone can post, comment, and connect.</p>
    <div class="btn-row">
      <a href="opretbruger.php" class="btn btn-primary">Create an account</a>
      <a href="login.php" class="btn btn-secondary">Sign in</a>
    </div>
  </div>

  <div class="feed-label">Latest posts</div>

  <?php if (empty($pids)): ?>
    <div class="empty-state">
      <div class="empty-icon">✏️</div>
      <p>No posts yet. <a href="opretbruger.php">Be the first to write something.</a></p>
    </div>
  <?php else: ?>
    <?php foreach ($pids as $pid):
      $post = get_post($pid);
      if (!$post || $post['title'] === '[SLETTET]') continue;
      $author = get_user($post['uid']);
      $iids   = get_iids_by_pid($pid) ?: [];
      $cids   = get_cids_by_pid($pid)  ?: [];
      $initials = strtoupper(substr($author['firstname'] ?? '?', 0, 1) . substr($author['lastname'] ?? '', 0, 1));
    ?>
    <article class="card">
      <div class="post-meta">
        <div class="avatar"><?= htmlspecialchars($initials) ?></div>
        <div>
          <div class="post-author">
            <?= htmlspecialchars(($author['firstname'] ?? '') . ' ' . ($author['lastname'] ?? '')) ?>
          </div>
          <div class="post-date"><?= htmlspecialchars($post['created'] ?? '') ?></div>
        </div>
      </div>

      <div class="post-title"><?= htmlspecialchars($post['title']) ?></div>
      <div class="post-body"><?= nl2br(htmlspecialchars($post['content'])) ?></div>

      <?php foreach ($iids as $iid):
        $img = get_image($iid);
        if (!$img) continue;
      ?>
        <div class="img-container">
          <img src="<?= htmlspecialchars($img['path']) ?>" alt="Post image" loading="lazy">
        </div>
      <?php endforeach; ?>

      <section class="comments-section">
        <h3>Comments (<?= count($cids) ?>)</h3>
        <?php if (empty($cids)): ?>
          <p class="no-comments"><a href="login.php">Sign in</a> to leave a comment.</p>
        <?php else: ?>
          <?php foreach ($cids as $cid):
            $c = get_comment($cid);
            if (!$c) continue;
            $ca = get_user($c['uid']);
            $ci = strtoupper(substr($ca['firstname'] ?? '?', 0, 1) . substr($ca['lastname'] ?? '', 0, 1));
          ?>
          <div class="comment-item">
            <div class="comment-avatar"><?= htmlspecialchars($ci) ?></div>
            <div class="comment-body">
              <span class="comment-author"><?= htmlspecialchars(($ca['firstname'] ?? '') . ' ' . ($ca['lastname'] ?? '')) ?></span>
              <span class="comment-text"><?= htmlspecialchars($c['content']) ?></span>
            </div>
          </div>
          <?php endforeach; ?>
          <p class="no-comments" style="margin-top:10px"><a href="login.php">Sign in</a> to join the conversation.</p>
        <?php endif; ?>
      </section>
    </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</body>
</html>
