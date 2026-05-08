<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    header("Location: Rigtighjemmeside.php"); exit();
}

$cid = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
if ($cid <= 0) { header("Location: Rigtighjemmeside.php"); exit(); }

$comment = get_comment($cid);
if ($comment !== false && isset($comment['uid'])) {
    $session_uid = trim($_SESSION['uid']);
    $can_delete  = strcasecmp(trim($comment['uid']), $session_uid) === 0;
    if (!$can_delete && isset($comment['pid'])) {
        $post = get_post($comment['pid']);
        if ($post !== false && isset($post['uid'])
            && strcasecmp(trim($post['uid']), $session_uid) === 0) {
            $can_delete = true;
        }
    }
    if ($can_delete) delete_comment($cid);
}

header("Location: Rigtighjemmeside.php"); exit();
