<?php

/** Manajemen Pengguna (admin) */
require_once __DIR__ . '/../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)$_POST['id'];
  $act = $_POST['act'] ?? '';
  $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
  $st->execute([$id]);
  $u2 = $st->fetch();
  if ($u2 && $u2['role'] !== 'admin') {
    if ($act === 'block') {
      $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$id]);
      log_activity(null, "Admin memblokir akun {$u2['name']}");
      flash_set('success', "Akun {$u2['name']} diblokir.");
    } elseif ($act === 'activate') {
      $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
      log_activity(null, "Admin mengaktifkan akun {$u2['name']}");
      flash_set('success', "Akun {$u2['name']} diaktifkan.");
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
      log_activity(null, "Admin menghapus akun {$u2['name']}");
      flash_set('success', "Akun {$u2['name']} dihapus.");
    }
  }
  redirect('admin/users.php');
}

$role = $_GET['role'] ?? '';
$sq = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, (SELECT COUNT(*) FROM kos k WHERE k.owner_id = u.id) kos_count
        FROM users u WHERE 1";
$params = [];
if (in_array($role, ['owner', 'tenant'], true)) {
  $sql .= ' AND u.role = ?';
  $params[] = $role;
}
if ($sq !== '') {
  $sql .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
  $like = "%$sq%";
  array_push($params, $like, $like);
}
$sql .= ' AND u.role <> "admin" ORDER BY u.created_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();

page_start('Manajemen Pengguna', 'users.php', ['<link href="' . BASE_URL . 'admin/christmas.css" rel="stylesheet">', !empty(current_user()['photo']) ? '<script defer src="' . BASE_URL . 'admin/avatar-fix.js" data-admin-avatar="' . e(str_starts_with(current_user()['photo'], 'http') ? current_user()['photo'] : BASE_URL . ltrim(current_user()['photo'], '/')) . '"></script>' : '']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0">Manajemen Pengguna</h4>
  <form class="d-flex gap-2">
    <select name="role" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
      <option value="">Semua Role</option>
      <option value="tenant" <?= $role === 'tenant' ? 'selected' : '' ?>>Penyewa</option>
      <option value="owner" <?= $role === 'owner' ? 'selected' : '' ?>>Pemilik Kos</option>
    </select>
    <input type="text" name="q" value="<?= e($sq) ?>" class="form-control form-control-sm w-auto" placeholder="Cari nama/email">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
  </form>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama</th>
          <th>Email</th>
          <th>Telepon</th>
          <th>Role</th>
          <th>Status</th>
          <th>Data Kos</th>
          <th>Terdaftar</th>
          <th style="width:210px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $us): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e($us['photo'] ? (str_starts_with($us['photo'], 'http') ? $us['photo'] : BASE_URL . ltrim($us['photo'], '/')) : 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg') ?>" style="width:34px;height:34px;border-radius:50%;object-fit:cover">
                <b><?= e($us['name']) ?></b>
              </div>
            </td>
            <td class="small"><?= e($us['email']) ?></td>
            <td class="small"><?= e($us['phone'] ?: '-') ?></td>
            <td><span class="badge bg-<?= $us['role'] === 'owner' ? 'primary' : 'success' ?> text-capitalize"><?= e($us['role']) ?></span></td>
            <td><?= $us['status'] === 'active' ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Diblokir</span>' ?></td>
            <td><?= $us['role'] === 'owner' ? (int)$us['kos_count'] . ' kos' : '-' ?></td>
            <td class="small"><?= tanggal($us['created_at']) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-secondary" href="user_detail.php?id=<?= $us['id'] ?>" title="Detail"><i class="bi bi-eye"></i></a>
              <form method="post" class="d-inline" onsubmit="return confirm('Yakin?')">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $us['id'] ?>">
                <?php if ($us['status'] === 'active'): ?>
                  <button name="act" value="block" class="btn btn-sm btn-outline-warning" title="Blokir"><i class="bi bi-slash-circle"></i></button>
                <?php else: ?>
                  <button name="act" value="activate" class="btn btn-sm btn-outline-success" title="Aktifkan"><i class="bi bi-check-circle"></i></button>
                <?php endif; ?>
                <button name="act" value="delete" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach;
        if (!$users): ?><tr>
            <td colspan="8" class="text-center text-muted py-4">Tidak ada pengguna.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php page_end(); ?>