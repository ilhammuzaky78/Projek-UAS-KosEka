<?php
/** Halaman Register (penyewa / pemilik kos) */
require_once __DIR__ . '/config/functions.php';

if (is_logged_in()) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role  = $_POST['role'] === 'owner' ? 'owner' : 'tenant';
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!$name || !$email || !$pass) flash_set('error', 'Semua kolom wajib diisi.');
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash_set('error', 'Format email tidak valid.');
    elseif (strlen($pass) < 6) flash_set('error', 'Password minimal 6 karakter.');
    elseif ($pass !== $pass2) flash_set('error', 'Konfirmasi password tidak sama.');
    else {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) flash_set('error', 'Email sudah terdaftar.');
        else {
            $pdo->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?,?,?,?,?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $role]);
            log_activity(null, 'Pengguna baru mendaftar sebagai ' . $role);
            flash_set('success', 'Pendaftaran berhasil! Silakan login.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — <?= e(setting('site_name', 'KosEka')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/style.css" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="card login-card shadow p-4" style="max-width:460px">
    <div class="text-center mb-3">
      <i class="bi bi-person-plus-fill display-5 text-primary"></i>
      <h4 class="fw-bold mt-1 mb-0">Daftar Akun</h4>
      <p class="text-muted small">Sebagai penyewa atau pemilik kos</p>
    </div>
    <?= flash_render() ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-check-label w-100 text-center"><input class="form-check-input" type="radio" name="role" value="tenant" checked>
          <div><i class="bi bi-person fs-4"></i><br><b>Penyewa</b></div></label>
        </div>
        <div class="col-6">
          <label class="form-check-label w-100 text-center"><input class="form-check-input" type="radio" name="role" value="owner">
          <div><i class="bi bi-house fs-4"></i><br><b>Pemilik Kos</b></div></label>
        </div>
      </div>
      <div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" name="name" class="form-control" required></div>
      <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="mb-2"><label class="form-label">No. Telepon</label><input type="text" name="phone" class="form-control"></div>
      <div class="row g-2 mb-3">
        <div class="col-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        <div class="col-6"><label class="form-label">Ulangi</label><input type="password" name="password2" class="form-control" required></div>
      </div>
      <button class="btn btn-primary w-100 rounded-pill py-2 fw-bold">Daftar</button>
    </form>
    <p class="text-center mt-3 mb-0 small">Sudah punya akun? <a href="<?= BASE_URL ?>login.php">Login</a> · <a href="<?= BASE_URL ?>index.php">Beranda</a></p>
  </div>
</div>
</body></html>
