<?php
/** Profil Pemilik */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $photo = handle_upload($_FILES['photo'] ?? null, 'profile');
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $st->execute([$email, $u['id']]);
        if ($st->fetch()) flash_set('error', 'Email sudah dipakai akun lain.');
        elseif (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash_set('error', 'Data tidak valid.');
        else {
            if ($photo) delete_upload($u['photo']);
            $pdo->prepare('UPDATE users SET name=?, email=?, phone=?, photo=COALESCE(?, photo) WHERE id=?')
                ->execute([$name, $email, $phone, $photo, $u['id']]);
            flash_set('success', 'Profil diperbarui.');
        }
    } elseif ($act === 'password') {
        $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
        if (!password_verify($cur, $u['password'])) flash_set('error', 'Password saat ini salah.');
        elseif (strlen($new) < 6) flash_set('error', 'Password baru minimal 6 karakter.');
        elseif ($new !== $conf) flash_set('error', 'Konfirmasi password tidak sama.');
        else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            flash_set('success', 'Password berhasil diubah.');
        }
    }
    redirect('owner/profile.php');
}

page_start('Profil Pemilik', 'profile.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
$defaultPhoto = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
$photoSrc = $defaultPhoto;
if (!empty($u['photo'])) {
    $photoSrc = preg_match('#^https?://#i', $u['photo']) || str_starts_with($u['photo'], '/')
        ? $u['photo']
        : '../' . ltrim($u['photo'], '/');
}
?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm mb-3 overflow-hidden">
      <div class="xmas-profile-cover"></div>
      <div class="card-body pt-0">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="profile">
        <div class="text-center mb-3">
          <img src="<?= e($photoSrc) ?>" alt="Foto Profil" style="width:94px;height:94px;border-radius:50%;object-fit:cover" class="mb-2 xmas-profile-avatar" onerror="this.src='<?= $defaultPhoto ?>'">
          <h6 class="fw-bold mb-2"><i class="bi bi-person-gear"></i> Informasi Profil</h6>
          <input type="file" name="photo" class="form-control form-control-sm" accept="image/*">
        </div>
        <div class="mb-2"><label class="form-label small">Nama</label><input type="text" name="name" value="<?= e($u['name']) ?>" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" value="<?= e($u['email']) ?>" class="form-control" required></div>
        <div class="mb-3"><label class="form-label small">No. Telepon</label><input type="text" name="phone" value="<?= e($u['phone'] ?? '') ?>" class="form-control"></div>
        <button class="btn btn-primary rounded-pill"><i class="bi bi-save"></i> Simpan Profil</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-key"></i> Ubah Password</h6>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="password">
        <div class="mb-2"><label class="form-label small">Password Saat Ini</label><input type="password" name="current" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small">Password Baru</label><input type="password" name="new" class="form-control" required minlength="6"></div>
        <div class="mb-3"><label class="form-label small">Ulangi Password Baru</label><input type="password" name="confirm" class="form-control" required></div>
        <button class="btn btn-warning rounded-pill"><i class="bi bi-shield-lock"></i> Ubah Password</button>
      </form>
    </div></div>
  </div>
</div>
<?php
page_end([
    '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode($photoSrc, JSON_UNESCAPED_SLASHES) . ';});</script>'
]);
?>
