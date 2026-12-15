<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Abidjan'); // UTC+0 toute l'année
mb_internal_encoding('UTF-8');

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_DIR . '/uploads');

$CONFIG = require APP_DIR . '/config.php';
ini_set('display_errors', $CONFIG['debug'] ? '1' : '0');
error_reporting(E_ALL);

// ---------- URL de base (le site peut être installé dans un sous-dossier) ----------
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
define('BASE', $base === '/' ? '' : $base);

function url(string $path = '/'): string { return BASE . $path; }
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}
function full_url(string $path = '/'): string {
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

// ---------- Session ----------
session_name('ci_sid');
session_set_cookie_params(['lifetime' => 0, 'path' => BASE ?: '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
session_start();

// ---------- En-têtes de sécurité ----------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; script-src 'self'; frame-ancestors 'self'; form-action 'self'");

// ---------- Base de données ----------
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    global $CONFIG;
    $c = $CONFIG['db'];
    if ($c['driver'] === 'mysql') {
        $m = $c['mysql'];
        $pdo = new PDO("mysql:host={$m['host']};port={$m['port']};dbname={$m['name']};charset=utf8mb4", $m['user'], $m['password']);
    } else {
        if (!is_dir(dirname($c['sqlite_path']))) mkdir(dirname($c['sqlite_path']), 0775, true);
        $pdo = new PDO('sqlite:' . $c['sqlite_path']);
        $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA foreign_keys = ON;');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    return $pdo;
}
function is_mysql(): bool { global $CONFIG; return $CONFIG['db']['driver'] === 'mysql'; }
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function now(): string { return date('Y-m-d H:i:s'); }

function install_schema(): void {
    if (is_mysql()) {
        $id = 'INT AUTO_INCREMENT PRIMARY KEY'; $key = 'VARCHAR(191)'; $tail = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    } else {
        $id = 'INTEGER PRIMARY KEY AUTOINCREMENT'; $key = 'TEXT'; $tail = '';
    }
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (id $id, name VARCHAR(100) NOT NULL, email $key NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
          role VARCHAR(20) NOT NULL DEFAULT 'redacteur', bio TEXT, created_at DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS categories (id $id, slug $key NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, description TEXT,
          in_menu INT NOT NULL DEFAULT 0, position INT NOT NULL DEFAULT 100)$tail",
        "CREATE TABLE IF NOT EXISTS articles (id $id, title VARCHAR(255) NOT NULL, slug $key NOT NULL UNIQUE, summary TEXT, body MEDIUMTEXT,
          image VARCHAR(255) DEFAULT '', image_caption VARCHAR(255) DEFAULT '', category_id INT NULL, author_id INT NULL,
          kind VARCHAR(20) NOT NULL DEFAULT 'article', interviewee VARCHAR(150) DEFAULT '', interviewee_role VARCHAR(150) DEFAULT '',
          quote VARCHAR(400) DEFAULT '', status VARCHAR(20) NOT NULL DEFAULT 'draft', featured INT NOT NULL DEFAULT 0,
          breaking INT NOT NULL DEFAULT 0, views INT NOT NULL DEFAULT 0, published_at DATETIME NULL,
          created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS events (id $id, title VARCHAR(200) NOT NULL, starts_on DATE NOT NULL, ends_on DATE NULL,
          place VARCHAR(150) DEFAULT '', description TEXT, url VARCHAR(500) DEFAULT '')$tail",
        "CREATE TABLE IF NOT EXISTS markets (id $id, name VARCHAR(100) NOT NULL, value VARCHAR(50) NOT NULL DEFAULT '',
          change_txt VARCHAR(50) NOT NULL DEFAULT '', direction VARCHAR(10) NOT NULL DEFAULT 'flat', position INT NOT NULL DEFAULT 100)$tail",
        "CREATE TABLE IF NOT EXISTS ads (slot $key PRIMARY KEY, label VARCHAR(120) NOT NULL, image VARCHAR(255) DEFAULT '',
          url VARCHAR(500) DEFAULT '', active INT NOT NULL DEFAULT 0)$tail",
        "CREATE TABLE IF NOT EXISTS subscribers (id $id, email $key NOT NULL UNIQUE, created_at DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS messages (id $id, name VARCHAR(120) NOT NULL, email VARCHAR(200) NOT NULL, subject VARCHAR(200) DEFAULT '',
          body TEXT NOT NULL, created_at DATETIME NOT NULL)$tail",
        "CREATE TABLE IF NOT EXISTS settings (skey $key PRIMARY KEY, value MEDIUMTEXT)$tail",
        "CREATE TABLE IF NOT EXISTS login_attempts (id $id, ip VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL)$tail",
    ];
    foreach ($tables as $sql) {
        if (!is_mysql()) $sql = str_replace('MEDIUMTEXT', 'TEXT', $sql);
        db()->exec($sql);
    }
}

// ---------- Réglages ----------
function setting(string $k, string $default = ''): string {
    static $cache = null;
    if ($cache === null) { $cache = []; foreach (all('SELECT skey, value FROM settings') as $r) $cache[$r['skey']] = (string)$r['value']; }
    return $cache[$k] ?? $default;
}
function set_setting(string $k, string $v): void {
    if (one('SELECT skey FROM settings WHERE skey = ?', [$k])) q('UPDATE settings SET value = ? WHERE skey = ?', [$v, $k]);
    else q('INSERT INTO settings(skey, value) VALUES (?, ?)', [$k, $v]);
}

// ---------- Aides d'affichage ----------
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function slugify(string $s): string {
    $s = str_replace(['’', "'"], '-', $s);
    if (class_exists('Normalizer')) {
        $s = Normalizer::normalize($s, Normalizer::FORM_D);
        $s = preg_replace('/\p{Mn}+/u', '', $s);
    } else {
        $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','À'=>'a','É'=>'e','È'=>'e','Ê'=>'e','Ô'=>'o','Ç'=>'c']);
    }
    $s = strtolower($s);
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return substr($s, 0, 90) ?: 'article';
}

const MONTHS = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
const MONTHS_SHORT = ['JANV','FÉVR','MARS','AVR','MAI','JUIN','JUIL','AOÛT','SEPT','OCT','NOV','DÉC'];
const DAYS = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
const KIND_LABELS = ['article' => 'Article', 'interview' => 'Interview', 'analyse' => 'Analyse', 'sponsorise' => 'Contenu sponsorisé'];

function ts($d): ?int { if (!$d) return null; $t = strtotime((string)$d); return $t === false ? null : $t; }
function long_date($d = null): string {
    $t = $d ? ts($d) : time(); if (!$t) return '';
    $day = DAYS[(int)date('w', $t)];
    return mb_strtoupper(mb_substr($day, 0, 1)) . mb_substr($day, 1) . ' ' . date('j', $t) . ' ' . MONTHS[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function short_date($d): string { $t = ts($d); return $t ? date('j', $t) . ' ' . MONTHS[(int)date('n', $t) - 1] . ' ' . date('Y', $t) : ''; }
function time_hm($d): string { $t = ts($d); return $t ? date('H:i', $t) : ''; }
function feed_time($d): string { $t = ts($d); if (!$t) return ''; return date('Y-m-d', $t) === date('Y-m-d') ? date('H:i', $t) : date('d/m', $t); }
function ago($d): string {
    $t = ts($d); if (!$t) return '';
    $min = (int)round((time() - $t) / 60);
    if ($min < 1) return "À l'instant";
    if ($min < 60) return "Il y a $min min";
    $h = (int)round($min / 60);
    return $h < 24 ? "Il y a $h h" : short_date($d);
}
function day_month($d): array { $t = ts($d); return $t ? ['d' => date('d', $t), 'm' => MONTHS_SHORT[(int)date('n', $t) - 1]] : ['d' => '', 'm' => '']; }
function reading_time($text): int { return max(1, (int)round(str_word_count(strip_tags((string)$text)) / 220)); }
function is_future($d): bool { $t = ts($d); return $t !== null && $t > time(); }

/** Nom du média avec « Info » en couleur s'il se termine par Info. */
function brand_html(string $name): string {
    return preg_match('/Info$/', $name) ? e(substr($name, 0, -4)) . '<span>Info</span>' : e($name);
}

// ---------- Mise en forme des articles (Markdown simple, sûr : le HTML est toujours échappé) ----------
function safe_href(string $u): ?string {
    $u = html_entity_decode($u, ENT_QUOTES, 'UTF-8');
    if (preg_match('#^(https?://|mailto:|/)#i', $u) && !preg_match('#^//#', $u)) return e($u);
    return null;
}
function md_inline(string $s): string {
    $s = e($s);
    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
        $h = safe_href($m[2]); return $h ? '<img src="' . $h . '" alt="' . $m[1] . '" loading="lazy">' : $m[0];
    }, $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $h = safe_href($m[2]); if (!$h) return $m[1];
        $ext = preg_match('#^https?://#i', html_entity_decode($m[2])) ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<a href="' . $h . '"' . $ext . '>' . $m[1] . '</a>';
    }, $s);
    $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $s);
    $s = preg_replace('/(?<![\w_])_(?!\s)(.+?)(?<!\s)_(?![\w_])/s', '<em>$1</em>', $s);
    return $s;
}
function markdown(?string $text): string {
    $lines = preg_split("/\r\n|\n|\r/", (string)$text);
    $out = []; $para = []; $list = null; $items = []; $quote = [];
    $flush = function () use (&$out, &$para, &$list, &$items, &$quote) {
        if ($para) { $out[] = '<p>' . implode('<br>', array_map('md_inline', $para)) . '</p>'; $para = []; }
        if ($list) { $out[] = "<$list>" . implode('', array_map(fn($i) => '<li>' . md_inline($i) . '</li>', $items)) . "</$list>"; $list = null; $items = []; }
        if ($quote) { $out[] = '<blockquote><p>' . implode('<br>', array_map('md_inline', $quote)) . '</p></blockquote>'; $quote = []; }
    };
    foreach ($lines as $line) {
        $t = rtrim($line);
        if (trim($t) === '') { $flush(); continue; }
        if (preg_match('/^(#{1,4})\s+(.*)$/', $t, $m)) { $flush(); $lvl = strlen($m[1]) <= 2 ? 2 : 3; $out[] = "<h$lvl>" . md_inline($m[2]) . "</h$lvl>"; continue; }
        if (preg_match('/^>\s?(.*)$/', $t, $m)) { if ($para || $list) $flush(); $quote[] = $m[1]; continue; }
        if (preg_match('/^\s*[-*•]\s+(.*)$/', $t, $m)) { if ($para || $quote || $list === 'ol') $flush(); $list = 'ul'; $items[] = $m[1]; continue; }
        if (preg_match('/^\s*\d+[.)]\s+(.*)$/', $t, $m)) { if ($para || $quote || $list === 'ul') $flush(); $list = 'ol'; $items[] = $m[1]; continue; }
        if (preg_match('/^---+$/', $t)) { $flush(); $out[] = '<hr>'; continue; }
        if ($list || $quote) $flush();
        $para[] = $t;
    }
    $flush();
    return implode("\n", $out);
}

// ---------- Sécurité : CSRF, connexion, messages ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function check_csrf(): void {
    $sent = (string)($_POST['_csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }
function flash(string $type, string $text): void { $_SESSION['flash'] = ['type' => $type, 'text' => $text]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function redirect(string $path): void { header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path))); exit; }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 64); }

/** Limite simple : au plus $max actions par IP sur $minutes (stockée en base). */
function too_many(string $bucket, int $max, int $minutes): bool {
    $ip = $bucket . ':' . client_ip();
    $since = date('Y-m-d H:i:s', time() - $minutes * 60);
    q('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    return (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [$ip, $since]) >= $max;
}
function hit(string $bucket): void { q('INSERT INTO login_attempts(ip, created_at) VALUES (?, ?)', [$bucket . ':' . client_ip(), now()]); }

// ---------- Images envoyées ----------
/** Enregistre l'image du champ $field. Retourne l'URL publique, null si aucun fichier, ou lance une exception. */
function save_upload(string $field): ?string {
    global $CONFIG;
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > $CONFIG['max_upload'])
        throw new RuntimeException("L'image dépasse " . round($CONFIG['max_upload'] / 1048576) . ' Mo.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException("Échec de l'envoi de l'image.");
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
    if (!$info || !$ext) throw new RuntimeException('Format non accepté : JPG, PNG, WebP ou GIF uniquement.');
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) throw new RuntimeException("Impossible d'enregistrer l'image (droits du dossier uploads/).");
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return '/uploads/' . $name;
}
function remove_upload(?string $u): void {
    if ($u && str_starts_with($u, '/uploads/')) { $p = UPLOAD_DIR . '/' . basename($u); if (is_file($p)) @unlink($p); }
}
/** URL d'affichage d'un chemin stocké (/uploads/x.jpg) en tenant compte du sous-dossier. */
function media(?string $u): string { return $u && str_starts_with($u, '/') ? url($u) : (string)$u; }

// ---------- Gabarits ----------
function view(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    require APP_DIR . '/views/' . $name . '.php';
}
function partial(string $name, array $vars = []): void { view('partials/' . $name, $vars); }

// ---------- Première installation ----------
require APP_DIR . '/seed.php';
install_schema();
seed_base();
