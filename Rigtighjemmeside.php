<?php
session_start();
if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

require_once __DIR__ . '/db.php';

$current_uid = $_SESSION['uid'];
$csrf        = htmlspecialchars($_SESSION['csrf_token']);
$me          = get_user($current_uid);

$pids = get_pids();
if (!is_array($pids)) $pids = [];
$pids = array_reverse($pids);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WITS — Home</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>

<nav class="navbar">
  <a class="navbar-brand" href="Rigtighjemmeside.php">WIT<span>S</span></a>
  <span class="navbar-center" id="current-time"></span>
  <ul class="navbar-right">
    <li><a href="opretopslag.php" class="btn-primary">+ New post</a></li>
    <li><a href="login.php?logout=1">Sign out</a></li>
  </ul>
</nav>

<div class="page-wrap">
  <div class="feed-label">Latest posts</div>

  <?php
  $shown = 0;
  foreach ($pids as $pid):
    $post = get_post($pid);
    if (!$post || $post['title'] === '[SLETTET]') continue;
    $shown++;
    $author   = get_user($post['uid']);
    $iids     = get_iids_by_pid($pid) ?: [];
    $cids     = get_cids_by_pid($pid)  ?: [];
    $er_ejer  = strcasecmp(trim($post['uid']), trim($current_uid)) === 0;
    $initials = strtoupper(substr($author['firstname'] ?? '?', 0, 1) . substr($author['lastname'] ?? '', 0, 1));
  ?>
  <article class="card">

    <?php if ($er_ejer): ?>
    <div class="post-actions">
      <button class="menu-btn" onclick="toggleMenu(this)">⋮</button>
      <div class="dropdown-menu">
        <form action="redigeropslag.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <input type="hidden" name="post_id"    value="<?= (int)$pid ?>">
          <button type="submit">Edit post</button>
        </form>
        <form action="sletopslag.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <input type="hidden" name="post_id"    value="<?= (int)$pid ?>">
          <button type="submit" class="delete">Delete post</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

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
        <p class="no-comments">No comments yet.</p>
      <?php else: ?>
        <?php foreach ($cids as $cid):
          $c  = get_comment($cid);
          if (!$c) continue;
          $ca = get_user($c['uid']);
          $ci = strtoupper(substr($ca['firstname'] ?? '?', 0, 1) . substr($ca['lastname'] ?? '', 0, 1));
          $can_delete = strcasecmp(trim($c['uid']), trim($current_uid)) === 0 || $er_ejer;
        ?>
        <div class="comment-item">
          <div class="comment-avatar"><?= htmlspecialchars($ci) ?></div>
          <div class="comment-body">
            <span class="comment-author"><?= htmlspecialchars(($ca['firstname'] ?? '') . ' ' . ($ca['lastname'] ?? '')) ?></span>
            <span class="comment-text"><?= htmlspecialchars($c['content']) ?></span>
          </div>
          <?php if ($can_delete): ?>
          <form action="sletkomentar.php" method="post">
            <input type="hidden" name="csrf_token"  value="<?= $csrf ?>">
            <input type="hidden" name="comment_id"  value="<?= (int)$cid ?>">
            <button type="submit" class="delete-comment-button">✕</button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <div class="add-comment-form">
        <form action="tilfoejkommentar.php" method="post" style="display:contents">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <input type="hidden" name="post_id"    value="<?= (int)$pid ?>">
          <textarea name="comment" placeholder="Write a comment…" maxlength="1000" rows="1" required></textarea>
          <button type="submit">Post</button>
        </form>
      </div>
    </section>
  </article>
  <?php endforeach; ?>

  <?php if ($shown === 0): ?>
    <div class="empty-state">
      <div class="empty-icon">✏️</div>
      <p>No posts yet. <a href="opretopslag.php">Write the first one!</a></p>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
