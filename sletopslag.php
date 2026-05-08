<?php
session_start();
require_once __DIR__ . '/db.php';

if (empty($_SESSION['uid'])) { header("Location: login.php"); exit(); }

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    header("Location: Rigtighjemmeside.php"); exit();
}

$pid = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
if ($pid <= 0) { header("Location: Rigtighjemmeside.php"); exit(); }

$post = get_post($pid);
if ($post !== false && isset($post['uid'])
    && strcasecmp(trim($post['uid']), trim($_SESSION['uid'])) === 0) {

    $cids = get_cids_by_pid($pid);
    if (is_array($cids)) foreach ($cids as $cid) delete_comment($cid);

    $iids = get_iids_by_pid($pid);
    if (is_array($iids)) foreach ($iids as $iid) delete_attachment($pid, $iid);

    modify_post($pid, '[SLETTET]', '');
}

header("Location: Rigtighjemmeside.php"); exit();
