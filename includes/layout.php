<?php
/**
 * Layout dashboard untuk role Admin / Pemilik / Penyewa.
 * Pemakaian: page_start('Judul', 'menu-active'); ... page_end();
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/tenant_layout.php';

function sidebar_menu(string $role): array {
    // [file, icon, label, public?] — file tanpa folder role
    return match ($role) {
        'admin' => [
            ['dashboard.php', 'speedometer2', 'Dashboard', 0],
            ['users.php', 'people', 'Manajemen Pengguna', 0],
            ['kos.php?tab=pending', 'clipboard-check', 'Verifikasi Kos', 0],
            ['kos.php', 'house-door', 'Data Kos', 0],
            ['transactions.php', 'cash-stack', 'Transaksi', 0],
            ['reports.php', 'megaphone', 'Pengaduan', 0],
            ['reviews.php', 'star', 'Review', 0],
            ['categories.php', 'tags', 'Kategori & Fasilitas', 0],
            ['settings.php', 'gear', 'Pengaturan Website', 0],
            ['profile.php', 'person-circle', 'Profil Admin', 0],
        ],
        'owner' => [
            ['dashboard.php', 'speedometer2', 'Dashboard', 0],
            ['kos.php', 'house-door', 'Data Kos', 0],
            ['kos_form.php', 'plus-square', 'Tambah Kos', 0],
            ['rooms.php', 'door-open', 'Manajemen Kamar', 0],
            ['bookings.php', 'calendar-check', 'Pengajuan Booking', 0],
            ['tenants.php', 'people', 'Data Penyewa', 0],
            ['payments.php', 'wallet2', 'Tagihan & Pembayaran', 0],
            ['transactions.php', 'cash-stack', 'Riwayat Transaksi', 0],
            ['reviews.php', 'star', 'Review & Rating', 0],
            ['chat.php', 'chat-dots', 'Chat', 0],
            ['profile.php', 'person-circle', 'Profil Pemilik', 0],
        ],
        default => [ // tenant
            ['dashboard.php', 'speedometer2', 'Dashboard', 0],
            ['../search.php', 'search', 'Pencarian Kos', 1],
            ['favorites.php', 'heart', 'Favorit', 0],
            ['bookings.php', 'calendar-check', 'Booking Saya', 0],
            ['payments.php', 'wallet2', 'Tagihan', 0],
            ['payment_history.php', 'receipt', 'Riwayat Pembayaran', 0],
            ['reviews.php', 'star', 'Review & Rating', 0],
            ['chat.php', 'chat-dots', 'Chat', 0],
            ['../report.php', 'megaphone', 'Pengaduan', 1],
            ['profile.php', 'person-circle', 'Profil', 0],
        ],
    };
}

function unread_chat_count(int $userId): int {
    global $pdo;
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE (c.tenant_id = ? OR c.owner_id = ?) AND m.sender_id <> ? AND m.is_read = 0'
    );
    $st->execute([$userId, $userId, $userId]);
    return (int)$st->fetchColumn();
}

function page_start(string $title, string $active, array $extraCss = [], array $extraJs = []): void {
    $u = current_user();
    if (($u['role'] ?? '') === 'tenant') { tenant_page_start($title, $active, $extraCss, $extraJs); return; }
    $roleDir = $u['role'];
    $menu = sidebar_menu($u['role']);
    $cur = basename($_SERVER['PHP_SELF']) . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
    $photo = $u['photo'] ?: 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e(setting('site_name', 'KosEka')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/style.css" rel="stylesheet">
<?php foreach ($extraCss as $c) echo $c; ?>
</head>
<body>
<nav class="navbar navbar-expand navbar-dark topbar shadow-sm sticky-top">
  <div class="container-fluid">
    <button class="btn btn-sm btn-outline-light d-lg-none me-2" onclick="document.querySelector('.sidebar').classList.toggle('show')"><i class="bi bi-list"></i></button>
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php"><i class="bi bi-house-heart-fill me-1"></i><?= e(setting('site_name', 'KosEka')) ?></a>
    <div class="ms-auto d-flex align-items-center gap-2">
      <span class="d-none d-md-inline text-light small"><?= e($u['name']) ?> · <span class="text-capitalize"><?= e($u['role']) ?></span></span>
      <a href="<?= BASE_URL . ($u['role'] === 'admin' ? 'admin/profile.php' : $u['role'] . '/profile.php') ?>" class="nav-avatar">
        <img src="<?= e($photo) ?>" alt="Profil" onerror="this.src='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg'">
      </a>
      <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</nav>
<div class="container-fluid">
<div class="row">
  <div class="col-auto sidebar d-none d-lg-block">
    <div class="sidebar-sticky">
      <ul class="nav flex-column gap-1 pt-3">
      <?php foreach ($menu as [$file, $icon, $label, $isPublic]):
          $url = BASE_URL . ($isPublic ? $file : $roleDir . '/' . $file);
          $isAct = $cur === $file;
      ?>
        <li class="nav-item"><a class="nav-link <?= $isAct ? 'active' : '' ?>" href="<?= e($url) ?>">
          <i class="bi bi-<?= e($icon) ?> me-2"></i><?= e($label) ?>
          <?php if ($label === 'Chat'): $n = unread_chat_count((int)$u['id']); if ($n): ?>
            <span class="badge bg-danger float-end"><?= $n ?></span><?php endif; endif; ?>
        </a></li>
      <?php endforeach; ?>
        <li class="nav-item"><a class="nav-link text-warning" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
  <main class="col main-content py-4 px-4">
    <?= flash_render() ?>
<?php
}

function page_end(array $extraJs = []): void {
    $u = current_user();
    if (($u['role'] ?? '') === 'tenant') { tenant_page_end($extraJs); return; }
?>
  </main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($extraJs as $j) echo $j; ?>
</body></html>
<?php
}
