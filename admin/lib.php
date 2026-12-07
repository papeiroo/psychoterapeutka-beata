<?php
/**
 * Panel administracyjny: sesja, logowanie, CSRF, limit prób, konto.
 */
declare(strict_types=1);
require __DIR__ . '/../inc/core.php';

const USERS_FILE    = DATA_DIR . '/users.json';
const SETUP_KEY     = DATA_DIR . '/setup.key';
const ATTEMPTS_FILE = DATA_DIR . '/login-attempts.json';
const MAX_FAILS     = 5;          // nieudane próby…
const FAIL_WINDOW   = 900;        // …w ciągu 15 minut
const LOCK_TIME     = 900;        // blokada na 15 minut
const IDLE_TIMEOUT  = 7200;       // wylogowanie po 2 h bezczynności
const ABS_TIMEOUT   = 43200;      // i najpóźniej po 12 h
const MIN_PASS_LEN  = 10;

function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function is_local(): bool {
    $h = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    return in_array($h, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($h, '.localhost') || str_ends_with($h, '.test');
}

function admin_boot(): void {
    // Panel tylko przez HTTPS (poza komputerem lokalnym przy testach)
    if (!is_https() && !is_local()) {
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/admin/'), true, 301);
        exit;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store, max-age=0');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
    header('X-Robots-Tag: noindex, nofollow');
    if (is_https()) header('Strict-Transport-Security: max-age=31536000');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('pp_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php') . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    if (!empty($_SESSION['uid'])) {
        $now = time();
        if ($now - ($_SESSION['last'] ?? 0) > IDLE_TIMEOUT || $now - ($_SESSION['started'] ?? 0) > ABS_TIMEOUT) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('Sesja wygasła. Zaloguj się ponownie.', 'info');
        } else {
            $_SESSION['last'] = $now;
        }
    }
}

/* ---------- komunikaty ---------- */
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = (string)($_POST['csrf'] ?? '');
    if ($t === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400);
        flash('Formularz wygasł. Spróbuj jeszcze raz.', 'err');
        redirect('');
    }
}

function redirect(string $query): void {
    header('Location: index.php' . ($query !== '' ? '?' . $query : ''), true, 303);
    exit;
}

/* ---------- konto ---------- */
function user_get(): ?array {
    $raw = @file_get_contents(USERS_FILE);
    $u = $raw ? json_decode($raw, true) : null;
    return is_array($u) && !empty($u['user']) && !empty($u['hash']) ? $u : null;
}
function user_save(string $login, string $password): void {
    $data = ['user' => $login, 'hash' => password_hash($password, PASSWORD_DEFAULT), 'changed' => date('c')];
    $tmp = USERS_FILE . '.tmp';
    if (file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) === false || !rename($tmp, USERS_FILE)) {
        throw new RuntimeException('Nie udało się zapisać konta (uprawnienia katalogu data/).');
    }
    @chmod(USERS_FILE, 0600);
}
function password_problem(string $p, string $p2): ?string {
    if (mb_strlen($p) < MIN_PASS_LEN) return 'Hasło musi mieć co najmniej ' . MIN_PASS_LEN . ' znaków.';
    if ($p !== $p2) return 'Hasła nie są takie same.';
    if (!preg_match('/\d/', $p) || !preg_match('/\pL/u', $p)) return 'Hasło musi zawierać litery i cyfry.';
    return null;
}
function logged_in(): bool { return !empty($_SESSION['uid']); }

/* ---------- limit prób logowania ---------- */
function client_key(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '?') . '|pp'); }

function attempts_update(callable $fn) {
    $fh = fopen(ATTEMPTS_FILE, 'c+');
    if (!$fh) return $fn([]);
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh) ?: '[]', true) ?: [];
    $now = time();
    foreach ($data as $k => $v) { if (($v['locked'] ?? 0) < $now && $now - ($v['first'] ?? 0) > FAIL_WINDOW) unset($data[$k]); }
    $result = $fn($data);
    ftruncate($fh, 0); rewind($fh);
    fwrite($fh, json_encode($data));
    flock($fh, LOCK_UN); fclose($fh);
    return $result;
}
/** Zwraca liczbę sekund blokady (0 = można próbować). */
function login_locked(): int {
    $k = client_key();
    return attempts_update(function (array &$d) use ($k) {
        return max(0, ($d[$k]['locked'] ?? 0) - time());
    });
}
function login_failed(): void {
    $k = client_key();
    attempts_update(function (array &$d) use ($k) {
        $now = time();
        $r = $d[$k] ?? ['n' => 0, 'first' => $now, 'locked' => 0];
        if ($now - $r['first'] > FAIL_WINDOW) $r = ['n' => 0, 'first' => $now, 'locked' => 0];
        $r['n']++;
        if ($r['n'] >= MAX_FAILS) $r['locked'] = $now + LOCK_TIME;
        $d[$k] = $r;
    });
}
function login_ok(): void {
    $k = client_key();
    attempts_update(function (array &$d) use ($k) { unset($d[$k]); });
}

/* ---------- pomocnicze do ścieżek w treści ---------- */
function &path_ref(array &$arr, array $path) {
    $ref = &$arr;
    foreach ($path as $p) {
        if (!isset($ref[$p]) || !is_array($ref)) $ref[$p] = null;
        $ref = &$ref[$p];
    }
    return $ref;
}
function path_get(array $arr, array $path) {
    foreach ($path as $p) {
        if (!is_array($arr) || !array_key_exists($p, $arr)) return null;
        $arr = $arr[$p];
    }
    return $arr;
}
