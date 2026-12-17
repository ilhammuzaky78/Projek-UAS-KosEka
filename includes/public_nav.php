<?php
/** Navbar untuk halaman publik + penutup halaman. */
require_once __DIR__ . '/../config/auth.php';

function public_header(string $title): void {
    $u = current_user();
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
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark" style="background:linear-gradient(90deg,#4b5fd6,#7a4fd6)">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php"><i class="bi bi-house-heart-fill me-1"></i><?= e($site) ?></a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#pn"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="pn">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php">Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>search.php">Pencarian</a></li>
        <?php if (!$u): ?>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>login.php">Login</a></li>
        <li class="nav-item ms-lg-2"><a class="btn btn-light btn-sm rounded-pill px-3" href="<?= BASE_URL ?>register.php">Daftar</a></li>
        <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL . ($u['role'] === 'tenant' ? 'tenant/chat.php' : ($u['role'] === 'owner' ? 'owner/chat.php' : '#')) ?>">Chat</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL . ($u['role'] === 'admin' ? 'admin/dashboard.php' : $u['role'] . '/dashboard.php') ?>"><?= e($u['name']) ?></a></li>
        <li class="nav-item ms-lg-2"><a class="btn btn-outline-light btn-sm rounded-pill px-3" href="<?= BASE_URL ?>logout.php">Logout</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container my-4">
<?= flash_render() ?>
<?php
}

function public_footer(): void {
    $site = setting('site_name', 'KosEka');
    ?>
</div>
<footer class="bg-dark text-light py-4 mt-5">
  <div class="container">
    <div class="row g-3">
      <div class="col-md-5"><h6 class="fw-bold"><?= e($site) ?></h6><p class="small mb-0"><?= e(setting('site_desc')) ?></p></div>
      <div class="col-md-3"><h6 class="fw-bold">Kontak</h6><p class="small mb-0"><?= e(setting('contact_email')) ?><br><?= e(setting('contact_phone')) ?></p></div>
      <div class="col-md-4"><h6 class="fw-bold">Tentang</h6><p class="small mb-0">Platform pencarian & penyewaan kos. Proyek UAS Pemrograman Berbasis Platform.</p></div>
    </div>
    <hr class="border-secondary my-3">
    <p class="text-center small mb-0">&copy; <?= date('Y') ?> <?= e($site) ?>. Semua hak dilindungi.</p>
  </div>
</footer>
<?php require __DIR__ . '/tenant_chatbot_widget.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
<?php
}
