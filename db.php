<?php
// ============================================================
//  db.php — Database abstraction layer (MySQL / PDO)
//
//  On Railway: set these in your project's Variables tab.
//  Locally:    create a .env file or set them in your shell.
//
//  Required environment variables:
//    MYSQL_HOST      (Railway sets this automatically)
//    MYSQL_DATABASE  (Railway sets this automatically)
//    MYSQL_USER      (Railway sets this automatically)
//    MYSQL_PASSWORD  (Railway sets this automatically)
// ============================================================

// Load .env file if running locally and one exists
if (file_exists(__DIR__ . '/.env')) {
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($val);
            putenv(trim($key) . '=' . trim($val));
        }
    }
}

define('DB_HOST', getenv('MYSQL_HOST')     ?: 'localhost');
define('DB_NAME', getenv('MYSQL_DATABASE') ?: 'wits');
define('DB_USER', getenv('MYSQL_USER')     ?: 'root');
define('DB_PASS', getenv('MYSQL_PASSWORD') ?: '');
define('DB_PORT', getenv('MYSQL_PORT')     ?: '3306');

// ── Internal connection helper ───────────────────────────
function _db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        die('Could not connect to the database. Please contact the administrator.');
    }

    // Auto-create tables on first run
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            uid        VARCHAR(50)  PRIMARY KEY,
            firstname  VARCHAR(50)  NOT NULL,
            lastname   VARCHAR(50)  NOT NULL DEFAULT '',
            password   VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS posts (
            pid      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            uid      VARCHAR(50)  NOT NULL,
            title    VARCHAR(200) NOT NULL,
            content  TEXT         NOT NULL,
            created  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_uid (uid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS images (
            iid       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            path      VARCHAR(500) NOT NULL,
            mime_type VARCHAR(50)  NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS attachments (
            pid INT UNSIGNED NOT NULL,
            iid INT UNSIGNED NOT NULL,
            PRIMARY KEY (pid, iid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS comments (
            cid     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            pid     INT UNSIGNED NOT NULL,
            uid     VARCHAR(50)  NOT NULL,
            content TEXT         NOT NULL,
            created DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pid (pid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    return $pdo;
}

// ── Users ────────────────────────────────────────────────
function get_user(string $uid): array|false {
    $st = _db()->prepare('SELECT uid, firstname, lastname FROM users WHERE uid = ?');
    $st->execute([$uid]);
    return $st->fetch() ?: false;
}

function add_user(string $uid, string $firstname, string $lastname, string $password): bool {
    try {
        $st = _db()->prepare('INSERT INTO users (uid, firstname, lastname, password) VALUES (?, ?, ?, ?)');
        $st->execute([$uid, $firstname, $lastname, password_hash($password, PASSWORD_DEFAULT)]);
        return true;
    } catch (PDOException $e) {
        error_log('add_user: ' . $e->getMessage());
        return false;
    }
}

function login(string $uid, string $password): bool {
    $st = _db()->prepare('SELECT password FROM users WHERE uid = ?');
    $st->execute([$uid]);
    $row = $st->fetch();
    return $row && password_verify($password, $row['password']);
}

// ── Posts ────────────────────────────────────────────────
function get_pids(): array {
    return _db()->query('SELECT pid FROM posts ORDER BY pid ASC')->fetchAll(PDO::FETCH_COLUMN);
}

function get_post(int $pid): array|false {
    $st = _db()->prepare('SELECT pid, uid, title, content, created FROM posts WHERE pid = ?');
    $st->execute([$pid]);
    return $st->fetch() ?: false;
}

function add_post(string $uid, string $title, string $content): int|false {
    try {
        $st = _db()->prepare('INSERT INTO posts (uid, title, content) VALUES (?, ?, ?)');
        $st->execute([$uid, $title, $content]);
        return (int)_db()->lastInsertId();
    } catch (PDOException $e) {
        error_log('add_post: ' . $e->getMessage());
        return false;
    }
}

function modify_post(int $pid, string $title, string $content): bool {
    try {
        $st = _db()->prepare('UPDATE posts SET title = ?, content = ? WHERE pid = ?');
        $st->execute([$title, $content, $pid]);
        return true;
    } catch (PDOException $e) {
        error_log('modify_post: ' . $e->getMessage());
        return false;
    }
}

// ── Images & attachments ─────────────────────────────────
function add_img(string $tmp_path, string $mime_type): int|false {
    $upload_dir = __DIR__ . '/uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $ext  = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$mime_type] ?? 'jpg';
    $file = bin2hex(random_bytes(16)) . '.' . $ext;

    if (!move_uploaded_file($tmp_path, $upload_dir . $file)) {
        error_log('add_img: move_uploaded_file failed');
        return false;
    }
    try {
        $st = _db()->prepare('INSERT INTO images (path, mime_type) VALUES (?, ?)');
        $st->execute(['uploads/' . $file, $mime_type]);
        return (int)_db()->lastInsertId();
    } catch (PDOException $e) {
        error_log('add_img: ' . $e->getMessage());
        return false;
    }
}

function get_image(int $iid): array|false {
    $st = _db()->prepare('SELECT iid, path, mime_type FROM images WHERE iid = ?');
    $st->execute([$iid]);
    return $st->fetch() ?: false;
}

function add_attachment(int $pid, int $iid): bool {
    try {
        $st = _db()->prepare('INSERT IGNORE INTO attachments (pid, iid) VALUES (?, ?)');
        $st->execute([$pid, $iid]);
        return true;
    } catch (PDOException $e) {
        error_log('add_attachment: ' . $e->getMessage());
        return false;
    }
}

function delete_attachment(int $pid, int $iid): bool {
    try {
        $st = _db()->prepare('DELETE FROM attachments WHERE pid = ? AND iid = ?');
        $st->execute([$pid, $iid]);
        return true;
    } catch (PDOException $e) {
        error_log('delete_attachment: ' . $e->getMessage());
        return false;
    }
}

function get_iids_by_pid(int $pid): array {
    $st = _db()->prepare('SELECT iid FROM attachments WHERE pid = ?');
    $st->execute([$pid]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

// ── Comments ─────────────────────────────────────────────
function get_cids_by_pid(int $pid): array {
    $st = _db()->prepare('SELECT cid FROM comments WHERE pid = ? ORDER BY cid ASC');
    $st->execute([$pid]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function get_comment(int $cid): array|false {
    $st = _db()->prepare('SELECT cid, pid, uid, content, created FROM comments WHERE cid = ?');
    $st->execute([$cid]);
    return $st->fetch() ?: false;
}

function add_comment(string $uid, int $pid, string $content): int|false {
    try {
        $st = _db()->prepare('INSERT INTO comments (pid, uid, content) VALUES (?, ?, ?)');
        $st->execute([$pid, $uid, $content]);
        return (int)_db()->lastInsertId();
    } catch (PDOException $e) {
        error_log('add_comment: ' . $e->getMessage());
        return false;
    }
}

function delete_comment(int $cid): bool {
    try {
        $st = _db()->prepare('DELETE FROM comments WHERE cid = ?');
        $st->execute([$cid]);
        return true;
    } catch (PDOException $e) {
        error_log('delete_comment: ' . $e->getMessage());
        return false;
    }
}
