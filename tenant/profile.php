<?php
/** Profil Penyewa */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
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
    redirect('tenant/profile.php');
}

page_start('Profil Penyewa', 'profile.php');
?>
<div class="mb-3">
  <h3 class="tn-title mb-1"><i class="bi bi-person-circle"></i> Profil Penyewa</h3>
  <p class="tn-subtitle mb-0">Kelola informasi akun dan keamanan Anda.</p>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card tn-card mb-3"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-person-gear text-success"></i> Informasi Profil</h6>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="profile">
        <div class="text-center mb-3">
          <img src="<?= e($u['photo'] ? (preg_match('#^https?://#', $u['photo']) ? $u['photo'] : BASE_URL . $u['photo']) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" class="tn-avatar-lg mb-2" alt="Foto Profil">
          <div>
            <label class="tn-photo-edit">
              <input type="file" name="photo" accept="image/*" class="tn-file-input" onchange="document.getElementById('photoName').textContent = this.files.length ? this.files[0].name : 'Edit Foto Profil'">
              <i class="bi bi-camera"></i> <span id="photoName">Edit Foto Profil</span>
            </label>
          </div>
          <div class="tn-photo-hint">JPG/PNG, maks 3MB</div>
        </div>
        <div class="mb-2"><label class="form-label small">Nama</label><input type="text" name="name" value="<?= e($u['name']) ?>" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" value="<?= e($u['email']) ?>" class="form-control" required></div>
        <div class="mb-3"><label class="form-label small">No. Telepon</label><input type="text" name="phone" value="<?= e($u['phone'] ?? '') ?>" class="form-control"></div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Profil</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-6">
    <div class="card tn-card"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-key text-success"></i> Ubah Password</h6>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="password">
        <div class="mb-2"><label class="form-label small">Password Saat Ini</label><input type="password" name="current" class="form-control" required></div>
        <div class="mb-2"><label class="form-label small">Password Baru</label><input type="password" name="new" class="form-control" required minlength="6"></div>
        <div class="mb-3"><label class="form-label small">Ulangi Password Baru</label><input type="password" name="confirm" class="form-control" required></div>
        <button class="btn btn-warning"><i class="bi bi-shield-lock"></i> Ubah Password</button>
      </form>
    </div></div>
  </div>
</div>
<?php page_end(); ?>
