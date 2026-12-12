<?php
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '2592000');
    $sessionSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 2592000,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (($_SESSION['app_session_version'] ?? null) !== 2) {
    $_SESSION = ['app_session_version' => 2];
}

const ROLES = [
    'customer' => ['label' => 'Customer', 'table' => 'customer', 'id' => 'c_id',  'name' => 'c_name',  'email' => 'c_email',  'pass' => 'c_password',  'entity' => 'customers'],
    // Builder authentication uses the approved b_password column from schema.sql.
    'builder'  => ['label' => 'Builder',  'table' => 'builder',  'id' => 'b_id',  'name' => 'b_name',  'email' => 'b_email',  'pass' => 'b_password',  'entity' => 'builders'],
    'agency'   => ['label' => 'Agency',   'table' => 'agency',   'id' => 'ag_id', 'name' => 'ag_name', 'email' => 'ag_email', 'pass' => 'ag_password', 'entity' => 'agencies'],
    'admin'    => ['label' => 'Admin',    'table' => 'admin',    'id' => 'ad_id', 'name' => 'ad_name', 'email' => 'ad_email', 'pass' => 'ad_password', 'entity' => 'admins'],
];

/* ---------- Database ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Database connection failed. Check the settings in config/config.php');
        }
    }
    return $pdo;
}
function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/* ---------- Helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) { http_response_code(400); die('Invalid or expired form. Go back, refresh and try again.'); }
}

/* ---------- Auth ---------- */
function user(): ?array { return $_SESSION['user'] ?? null; }
function role(): ?string { return $_SESSION['user']['role'] ?? null; }
function require_login(): void { if (!user()) { flash('error', 'Please log in to continue.'); redirect('login.php'); } }
function require_role(array $roles): void {
    require_login();
    if (!in_array(role(), $roles, true)) { http_response_code(403); die('You do not have access to this page.'); }
}

function email_in_use(string $email, ?string $exceptRole = null, ?int $exceptId = null): bool {
    $email = trim($email);
    foreach (ROLES as $roleKey => $account) {
        $sql = "SELECT 1 FROM `{$account['table']}` WHERE `{$account['email']}` = ?";
        $params = [$email];
        if ($roleKey === $exceptRole && $exceptId !== null) {
            $sql .= " AND `{$account['id']}` <> ?";
            $params[] = $exceptId;
        }
        if (q($sql . ' LIMIT 1', $params)->fetchColumn()) return true;
    }
    return false;
}

function safe_inquiry_return(?string $target): ?string {
    if ($target === null) return null;
    return preg_match('/^inquiries\.php\?new=1(?:&p_id=[1-9][0-9]*)?$/D', $target) ? $target : null;
}

function resolve_upload_path(string $storedPath): ?string {
    if (!preg_match('~^uploads/([A-Za-z0-9._-]+)$~', $storedPath, $matches)) return null;
    $name = $matches[1];
    $private = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (is_file($private)) return $private;
    $legacy = __DIR__ . '/../uploads/' . $name;
    return is_file($legacy) ? $legacy : null;
}

function remove_upload_path(string $storedPath): void {
    $path = resolve_upload_path($storedPath);
    if ($path !== null) @unlink($path);
}

function allowed_properties(): array {
    if (role() === 'admin') {
        $rows = q('SELECT p_id, p_name FROM property ORDER BY p_name')->fetchAll();
    } elseif (role() === 'builder') {
        $rows = q('SELECT p.p_id, p.p_name FROM property p JOIN constructs c ON c.p_id = p.p_id WHERE c.b_id = ? ORDER BY p.p_name', [user()['id']])->fetchAll();
    } else {
        return [];
    }
    $out = [];
    foreach ($rows as $row) $out[(int)$row['p_id']] = $row['p_name'];
    return $out;
}

/* ---------- Formatting ---------- */
function inr($n): string {
    if ($n === null || $n === '') return '—';
    $n = (float)$n;
    if ($n >= 1e7) return '₹' . rtrim(rtrim(number_format($n / 1e7, 2), '0'), '.') . ' Cr';
    if ($n >= 1e5) return '₹' . rtrim(rtrim(number_format($n / 1e5, 2), '0'), '.') . ' L';
    return '₹' . number_format($n);
}
function youtube_video_id(?string $url): ?string {
    $url = trim((string)$url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) return null;
    $parts = parse_url($url);
    if (!$parts || strtolower((string)($parts['scheme'] ?? '')) !== 'https') return null;
    $host = strtolower((string)($parts['host'] ?? ''));
    if (!in_array($host, ['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtu.be','youtube-nocookie.com','www.youtube-nocookie.com'], true)) return null;
    $id = '';
    if (in_array($host, ['youtu.be','www.youtu.be'], true)) $id = trim((string)($parts['path'] ?? ''), '/');
    else {
        parse_str((string)($parts['query'] ?? ''), $query);
        $id = (string)($query['v'] ?? '');
        if ($id === '' && preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?$~', (string)($parts['path'] ?? ''), $matches)) $id = $matches[1];
    }
    return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
}
function status_badge(?string $s): string {
    $s = (string)$s;
    $map = ['available' => 'green', 'resolved' => 'green', 'pending' => 'amber', 'sold' => 'red', 'rented' => 'blue'];
    $c = $map[strtolower($s)] ?? 'grey';
    return '<span class="badge ' . $c . '">' . e($s ?: '—') . '</span>';
}
function type_icon(?string $t): string {
    $m = ['apartment' => '🏢', 'villa' => '🏡', 'bungalow' => '🏠', 'row house' => '🏘️', 'plot' => '🌳', 'commercial' => '🏬', 'penthouse' => '🌇'];
    return $m[strtolower((string)$t)] ?? '🏠';
}
const PROPERTY_TYPES = ['Apartment', 'Villa', 'Bungalow', 'Row House', 'Penthouse', 'Plot', 'Commercial'];
const UNIT_STATUSES  = ['Available', 'Sold', 'Rented'];
const FURNISHING     = ['Furnished', 'Unfurnished'];
const INQUIRY_STATUS = ['Pending', 'Resolved'];
const DOCUMENT_TYPES = ['Sale Deed', 'Agreement', 'Tax Receipt'];

require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/layout.php';
