<?php
/**
 * Layout khusus dashboard Penyewa (tenant) bertema Natal — disamakan dengan
 * tema halaman login (Hijau #004000, Merah #FF0000, Cream #F5F5DC, wave divider,
 * ilustrasi pohon Natal, kereta Santa, dan Santa menggantung).
 * Dipanggil otomatis oleh page_start()/page_end() di includes/layout.php
 * ketika role pengguna adalah 'tenant'. Logika halaman tidak diubah.
 */
require_once __DIR__ . '/../config/auth.php';

function tenant_page_start(string $title, string $active, array $extraCss = [], array $extraJs = []): void {
    $u = current_user();
    $menu = sidebar_menu($u['role']);
    $cur = basename($_SERVER['PHP_SELF']);
    $photo = $u['photo']
        ? (preg_match('#^https?://#', $u['photo']) ? $u['photo'] : BASE_URL . $u['photo'])
        : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
    $site = setting('site_name', 'KosEka');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($site) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/style.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/tenant.css" rel="stylesheet">
<?php foreach ($extraCss as $c) echo $c; ?>
</head>
<body class="tenant-theme">
<div class="tn-shell">
  <aside class="tn-sidebar" id="tnSidebar">
    <div class="tn-sidebar-inner">
      <div class="tn-sidebar-top">
        <a class="xmas-brand" href="<?= BASE_URL ?>index.php">
          <i class="bi bi-house-heart-fill"></i>
          <span><?= e($site) ?></span>
        </a>
        <button class="tn-close d-lg-none" type="button" onclick="document.body.classList.remove('tn-nav-open')" aria-label="Tutup menu">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <p class="tn-nav-label">Menu Penyewa</p>
      <ul class="tn-nav">
      <?php foreach ($menu as [$file, $icon, $label, $isPublic]):
          $fileOnly = basename($file);
          $url = BASE_URL . ($isPublic ? $fileOnly : $u['role'] . '/' . $fileOnly);
          $isAct = ($fileOnly === $cur) || ($file === $active);
      ?>
        <li><a class="<?= $isAct ? 'active' : '' ?>" href="<?= e($url) ?>">
          <i class="bi bi-<?= e($icon) ?>"></i>
          <span><?= e($label) ?></span>
          <?php if ($label === 'Chat'): $n = unread_chat_count((int)$u['id']); if ($n): ?>
            <span class="badge bg-danger"><?= $n ?></span><?php endif; endif; ?>
        </a></li>
      <?php endforeach; ?>
        <li><a class="tn-nav-logout" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right"></i> <span>Logout</span></a></li>
      </ul>

      <div class="tn-sidebar-foot">
        <div class="tn-xmas-art" aria-hidden="true">
          <img src="<?= BASE_URL ?>assets/natal-tree.png" alt="" class="tn-xmas-tree">
          <img src="<?= BASE_URL ?>assets/santa-sleigh.png" alt="" class="tn-xmas-sleigh">
        </div>
        <a class="tn-help" href="<?= BASE_URL ?>help.php"><i class="bi bi-life-preserver"></i> Pusat Bantuan</a>
        <div class="small xmas-copyright">&copy; <?= date('Y') ?> <?= e($site) ?> · Edisi Natal</div>
      </div>
    </div>

    <!-- Wave divider ke panel hijau kanan (sama persis dengan halaman login) -->
    <svg class="xmas-wave-divider" viewBox="0 0 100 500" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M100,0 L100,500 L0,500 C48,400 72,320 42,240 C12,160 56,80 18,0 Z" fill="#004000"/>
    </svg>
  </aside>

  <div class="tn-overlay" onclick="document.body.classList.remove('tn-nav-open')"></div>

  <div class="tn-stage">
    <header class="tn-topbar">
      <button class="tn-menu-btn d-lg-none" type="button" onclick="document.body.classList.toggle('tn-nav-open')" aria-label="Buka menu">
        <i class="bi bi-list"></i>
      </button>
      <a class="tn-brand-mobile d-lg-none" href="<?= BASE_URL ?>index.php">
        <i class="bi bi-house-heart-fill"></i>
        <span><?= e($site) ?></span>
      </a>
      <div class="d-none d-lg-inline-flex align-items-center gap-2 tn-topbar-badge">
        <i class="bi bi-stars"></i>
        <span>Portal Penyewa · Edisi Natal</span>
      </div>
      <div class="ms-auto d-flex align-items-center gap-3">
        <span class="d-none d-md-inline-flex tn-user">
          <span class="tn-user-name"><?= e($u['name']) ?></span>
          <span class="tn-user-role">Penyewa</span>
        </span>
        <a href="<?= BASE_URL ?>tenant/profile.php" class="tn-avatar">
          <img src="<?= e($photo) ?>" alt="Profil" onerror="this.src='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg'">
        </a>
        <a class="tn-logout" href="<?= BASE_URL ?>logout.php" title="Keluar"><i class="bi bi-box-arrow-right"></i></a>
      </div>
    </header>

    <main class="tn-main">
      <img src="<?= BASE_URL ?>assets/santa-hanging.png" alt="" class="xmas-santa-hang" aria-hidden="true">
      <div class="tn-main-inner">
        <?= flash_render() ?>
<?php
}

function tenant_page_end(array $extraJs = []): void {
    ?>
      </div>
    </main>
  </div>
</div>
<?php require __DIR__ . '/tenant_chatbot_widget.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php foreach ($extraJs as $j) echo $j; ?>
</body></html>
<?php
}
