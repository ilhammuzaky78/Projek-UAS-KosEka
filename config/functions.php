<?php
/**
 * Fungsi bantu global aplikasi KosEka.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

const BASE_URL = '/';

/* ---------- Output & redirect ---------- */
function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

/* ---------- Flash message ---------- */
function flash_set(string $type, string $msg): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function flash_render(): string {
    $html = '';
    foreach (flash_get() as $f) {
        $cls = match ($f['type']) { 'success' => 'success', 'error' => 'danger', default => 'warning' };
        $html .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show">'
              . e($f['msg']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    return $html;
}

/* ---------- Auth ---------- */
function current_user(): ?array {
    static $cache = null;
    if (empty($_SESSION['user_id'])) return null;
    if ($cache === null) {
        global $pdo;
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['user_id']]);
        $cache = $st->fetch() ?: null;
        if ($cache && $cache['status'] !== 'active') {
            session_destroy();
            return null;
        }
    }
    return $cache;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function require_login(): void {
    if (!is_logged_in()) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function require_role(string ...$roles): void {
    require_login();
    $u = current_user();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        die('<h3 style="font-family:sans-serif">403 — Anda tidak memiliki akses ke halaman ini.</h3>');
    }
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $t = $_POST['csrf'] ?? '';
    if (!$t || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        die('Sesi tidak valid, silakan muat ulang halaman.');
    }
}

/* ---------- Format & util ---------- */
function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
    return trim($s, '-');
}

function badge(string $status): string {
    $map = [
        'pending' => 'warning text-dark', 'approved' => 'success', 'rejected' => 'danger',
        'available' => 'success', 'occupied' => 'secondary', 'maintenance' => 'warning text-dark',
        'unpaid' => 'danger', 'paid' => 'success', 'failed' => 'danger',
        'active' => 'primary', 'finished' => 'secondary', 'cancelled' => 'danger',
        'published' => 'success', 'hidden' => 'dark',
        'new' => 'warning text-dark', 'processing' => 'info text-dark', 'resolved' => 'success',
        'blocked' => 'danger', 'active_acct' => 'success',
    ];
    $cls = $map[$status] ?? 'secondary';
    $lbl = match ($status) {
        'active_acct' => 'Aktif',
        'active' => 'Aktif',
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'available' => 'Tersedia',
        'occupied' => 'Terisi',
        'maintenance' => 'Perbaikan',
        'unpaid' => 'Belum Dibayar',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'finished' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'published' => 'Tampil',
        'hidden' => 'Disembunyikan',
        'new' => 'Baru',
        'processing' => 'Diproses',
        'resolved' => 'Selesai',
        'blocked' => 'Diblokir',
        default => ucfirst($status),
    };
    return '<span class="badge bg-' . $cls . '">' . e($lbl) . '</span>';
}

function tanggal($d): string {
    if (!$d) return '-';
    $b = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/* ---------- Upload ---------- */
function handle_upload(?array $file, string $dir, array $types = ['jpg','jpeg','png','webp'], int $maxKB = 3072): ?string {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > $maxKB * 1024) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $types, true)) return null;
    $targetDir = __DIR__ . '/../uploads/' . trim($dir, '/') . '/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $targetDir . $name)) return null;
    return 'uploads/' . trim($dir, '/') . '/' . $name;
}

function delete_upload(?string $rel): void {
    if ($rel && str_starts_with($rel, 'uploads/') && is_file(__DIR__ . '/../' . $rel)) {
        @unlink(__DIR__ . '/../' . $rel);
    }
}

/* ---------- Settings & log ---------- */
function setting(string $key, string $default = ''): string {
    global $pdo;
    static $st = null;
    $st ??= $pdo->prepare('SELECT v FROM site_settings WHERE k = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : $v;
}

function setting_save(string $key, string $value): void {
    global $pdo;
    $st = $pdo->prepare('REPLACE INTO site_settings (k, v) VALUES (?, ?)');
    $st->execute([$key, $value]);
}

function log_activity(?int $userId, string $action): void {
    global $pdo;
    $st = $pdo->prepare('INSERT INTO activity_logs (user_id, action) VALUES (?, ?)');
    $st->execute([$userId, $action]);
}

/* ---------- Notifikasi sederhana ---------- */
function notify(int $userId, string $title, string $body): void {
    global $pdo;
    $st = $pdo->prepare('INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)');
    $st->execute([$userId, $title, $body]);
}
