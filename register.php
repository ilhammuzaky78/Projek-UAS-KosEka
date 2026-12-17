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
<style>
  /* Tema Natal halaman register: disamakan persis dengan login.php (Hijau #004000, Merah #FF0000, Cream #F5F5DC) */
  body {
    margin: 0;
    background-color: #004000;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  }
  .xmas-login-wrap {
    min-height: 100vh;
    display: flex;
    align-items: stretch;
    justify-content: stretch;
    padding: 0;
    margin: 0;
  }
  .xmas-login-card {
    width: 100%;
    min-height: 100vh;
    background-color: #004000;
    border-radius: 0;
    border: 0;
    box-shadow: none;
    overflow: hidden;
    display: flex;
    position: relative;
  }
  .xmas-login-left {
    flex: 1.15;
    background-color: #F5F5DC;
    color: #004000;
    position: relative;
    padding: 2rem 3.5rem 1.75rem 2.25rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .xmas-wave-divider {
    position: absolute;
    top: 0;
    right: -1px;
    height: 100%;
    width: 95px;
    pointer-events: none;
  }
  .xmas-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    font-weight: 800;
    font-size: 1.25rem;
    color: #004000;
    text-decoration: none;
    position: relative;
    z-index: 2;
  }
  .xmas-brand i {
    color: #FF0000;
    font-size: 1.65rem;
  }
  .xmas-illustration {
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 2;
    padding: 0.5rem 0;
  }
  .xmas-left-bottom {
    display: flex;
    align-items: flex-end;
    justify-content: center;
    position: relative;
    z-index: 2;
    min-height: 95px;
  }
  .xmas-copyright {
    position: absolute;
    left: 0;
    bottom: 0;
    color: #004000;
    opacity: 0.75;
  }
  .xmas-sleigh {
    max-width: 245px;
    width: 100%;
    height: auto;
    user-select: none;
  }
  .xmas-login-right {
    flex: 0.95;
    background-color: #004000;
    color: #F5F5DC;
    padding: 2.25rem 2.75rem 1.75rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
  }
  .xmas-login-right > *:not(.xmas-santa-hang) {
    position: relative;
    z-index: 2;
  }
  .xmas-santa-hang {
    position: absolute;
    top: 0;
    right: 12px;
    width: 215px;
    height: auto;
    pointer-events: none;
    user-select: none;
    z-index: 1;
    transform-origin: top center;
    animation: xmasSantaSway 4s ease-in-out infinite alternate;
  }
  @keyframes xmasSantaSway {
    0% { transform: rotate(-2.5deg); }
    100% { transform: rotate(2.5deg); }
  }
  .xmas-login-right h2 {
    color: #F5F5DC;
    font-weight: 700;
  }
  .xmas-login-right .form-label {
    color: #F5F5DC;
    font-size: 0.88rem;
    font-weight: 500;
    margin-bottom: 0.28rem;
  }
  .xmas-login-right .form-control {
    background-color: rgba(0, 0, 0, 0.28);
    border: 1.5px solid rgba(245, 245, 220, 0.45);
    color: #F5F5DC;
    border-radius: 999px;
    padding: 0.56rem 1.1rem;
  }
  .xmas-login-right .form-control::placeholder {
    color: rgba(245, 245, 220, 0.55);
  }
  .xmas-login-right .form-control:focus {
    background-color: rgba(0, 0, 0, 0.38);
    border-color: #FF0000;
    box-shadow: 0 0 0 0.2rem rgba(255, 0, 0, 0.25);
    color: #F5F5DC;
  }
  .xmas-role-option {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.2rem;
    padding: 0.65rem 0.75rem;
    border-radius: 0.9rem;
    border: 1.5px solid rgba(245, 245, 220, 0.4);
    background-color: rgba(0, 0, 0, 0.24);
    color: #F5F5DC;
    cursor: pointer;
    transition: 0.2s;
  }
  .xmas-role-option:hover {
    border-color: #F5F5DC;
    background-color: rgba(0, 0, 0, 0.34);
  }
  .xmas-role-option .form-check-input {
    margin: 0 0 0.15rem 0;
    accent-color: #FF0000;
  }
  .xmas-role-option .form-check-input:checked {
    background-color: #FF0000;
    border-color: #F5F5DC;
  }
  .xmas-role-option:has(input:checked) {
    border-color: #F5F5DC;
    background-color: rgba(255, 0, 0, 0.28);
    box-shadow: 0 0 0 0.15rem rgba(245, 245, 220, 0.2);
  }
  .btn-xmas-login {
    background-color: #FF0000;
    color: #F5F5DC;
    border: 2px solid #F5F5DC;
    border-radius: 999px;
    padding: 0.62rem 1.5rem;
    font-weight: 700;
    transition: 0.2s;
  }
  .btn-xmas-login:hover {
    background-color: #F5F5DC;
    color: #004000;
    border-color: #F5F5DC;
  }
  .xmas-login-links a {
    color: #F5F5DC;
    font-weight: 600;
    text-decoration: underline;
  }
  .xmas-login-links a:hover {
    color: #FF0000;
  }
  @media (max-width: 767.98px) {
    .xmas-login-card {
      flex-direction: column;
      min-height: auto;
    }
    .xmas-login-left {
      padding: 1.5rem 1.5rem 1rem;
    }
    .xmas-wave-divider {
      display: none;
    }
    .xmas-illustration img {
      max-width: 220px;
      height: auto;
    }
    .xmas-login-right {
      padding: 1.75rem 1.5rem;
    }
    .xmas-santa-hang {
      width: 130px;
      right: 8px;
      opacity: 0.9;
    }
  }
</style>
</head>
<body>
<div class="xmas-login-wrap">
  <div class="xmas-login-card">
    <div class="xmas-login-left">
      <a href="<?= BASE_URL ?>index.php" class="xmas-brand">
        <i class="bi bi-house-heart-fill"></i>
        <span><?= e(setting('site_name', 'KosEka')) ?></span>
      </a>

      <div class="xmas-illustration" aria-hidden="true">
        <img src="<?= BASE_URL ?>assets/natal-tree.png" alt="Pohon Natal" style="max-width:360px;width:100%;height:auto;user-select:none;">
      </div>

      <div class="xmas-left-bottom">
        <div class="small xmas-copyright">
          &copy; <?= date('Y') ?> <?= e(setting('site_name', 'KosEka')) ?> · Edisi Natal
        </div>
        <img src="<?= BASE_URL ?>assets/santa-sleigh.png" alt="Kereta Santa" class="xmas-sleigh">
      </div>

      <!-- Wave divider to right green panel -->
      <svg class="xmas-wave-divider" viewBox="0 0 100 500" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M100,0 L100,500 L0,500 C48,400 72,320 42,240 C12,160 56,80 18,0 Z" fill="#004000"/>
      </svg>
    </div>

    <div class="xmas-login-right">
      <img src="<?= BASE_URL ?>assets/santa-hanging.png" alt="" class="xmas-santa-hang" aria-hidden="true">
      <div class="mb-3">
        <h2 class="mb-1">Daftar Akun</h2>
        <p class="small mb-0" style="color:rgba(245,245,220,0.8);">Sebagai penyewa atau pemilik kos</p>
      </div>
      <?= flash_render() ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="xmas-role-option w-100 text-center">
              <input class="form-check-input" type="radio" name="role" value="tenant" checked>
              <i class="bi bi-person fs-4"></i>
              <b>Penyewa</b>
            </label>
          </div>
          <div class="col-6">
            <label class="xmas-role-option w-100 text-center">
              <input class="form-check-input" type="radio" name="role" value="owner">
              <i class="bi bi-house fs-4"></i>
              <b>Pemilik Kos</b>
            </label>
          </div>
        </div>
        <div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" name="name" class="form-control" placeholder="Masukkan nama lengkap" required></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" placeholder="Masukkan alamat email" required></div>
        <div class="mb-2"><label class="form-label">No. Telepon</label><input type="text" name="phone" class="form-control" placeholder="Masukkan nomor telepon"></div>
        <div class="row g-2 mb-3">
          <div class="col-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required minlength="6"></div>
          <div class="col-6"><label class="form-label">Ulangi</label><input type="password" name="password2" class="form-control" placeholder="Ulangi password" required></div>
        </div>
        <button class="btn btn-xmas-login w-100"><i class="bi bi-person-plus-fill me-1"></i> Daftar</button>
      </form>
      <p class="text-center mt-3 mb-0 small xmas-login-links">
        Sudah punya akun? <a href="<?= BASE_URL ?>login.php">Login</a> · <a href="<?= BASE_URL ?>index.php">Beranda</a>
      </p>
    </div>
  </div>
</div>
</body></html>
