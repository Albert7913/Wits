<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    header("Location: Rigtighjemmeside.php"); exit();
}

$uid     = $_SESSION['uid'];
$pid     = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$content = isset($_POST['comment']) ? trim($_POST['comment']) : '';

if ($pid > 0 && $content !== '' && strlen($content) <= 1000) {
    $post = get_post($pid);
    if ($post !== false && $post['title'] !== '[SLETTET]') {
        add_comment($uid, $pid, $content);
    }
}

header("Location: Rigtighjemmeside.php"); exit();
