<?php
/** Data Penyewa (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

$sq = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, b.code, b.checkin_date, b.duration, b.duration_type, b.status bk_status, b.total_price,
        k.name kos_name, r.name room_name
        FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id
        JOIN users u ON u.id = b.tenant_id
        WHERE k.owner_id = " . (int)$u['id'] . " AND b.status IN ('active','finished')";
if ($sq !== '') $sql .= ' AND (u.name LIKE ' . $pdo->quote("%$sq%") . ' OR u.phone LIKE ' . $pdo->quote("%$sq%") . ')';
$sql .= ' ORDER BY b.checkin_date DESC';
$rows = $pdo->query($sql)->fetchAll();

$stat = $pdo->query("SELECT COUNT(DISTINCT b.tenant_id) total
    FROM bookings b JOIN kos k ON k.id = b.kos_id
    WHERE k.owner_id = " . (int)$u['id'] . " AND b.status IN ('active','finished')")->fetchColumn();

page_start('Data Penyewa', 'tenants.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0">Data Penyewa (<?= (int)$stat ?>)</h4>
  <form class="d-flex gap-2">
    <input type="text" name="q" value="<?= e($sq) ?>" class="form-control form-control-sm" placeholder="Cari nama / telepon">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
  </form>
</div>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr>
    <th>Penyewa</th><th>Kos</th><th>Kamar</th><th>Periode</th><th>Total Sewa</th><th>Status</th><th></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
    $defAvatar = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/icons/person-circle.svg';
    $tPhoto = $defAvatar;
    if (!empty($r['photo'])) {
        $tPhoto = preg_match('#^https?://#i', $r['photo']) || str_starts_with($r['photo'], '/')
            ? $r['photo']
            : '../' . ltrim($r['photo'], '/');
    }
  ?>
  <tr>
    <td><div class="d-flex align-items-center gap-2">
      <img src="<?= e($tPhoto) ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover" onerror="this.src='<?= $defAvatar ?>'">
      <div><b><?= e($r['name']) ?></b><br><small class="text-muted"><?= e($r['phone'] ?: '-') ?></small></div></div></td>
    <td><?= e($r['kos_name']) ?></td>
    <td><?= e($r['room_name']) ?></td>
    <td class="small"><?= tanggal($r['checkin_date']) ?> — <?= (int)$r['duration'] ?> <?= e($r['duration_type']) ?></td>
    <td><?= rupiah($r['total_price']) ?></td>
    <td><?= badge($r['bk_status']) ?></td>
    <td><a class="btn btn-sm btn-outline-secondary" href="tenant_detail.php?id=<?= $r['id'] ?>&bid=<?= $r['id'] ?>"><i class="bi bi-eye"></i> Detail</a></td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada penyewa aktif.</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php
$navPhoto = current_user()['photo'] ?? '';
$navPhotoJs = [];
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $navPhotoJs[] = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
}
page_end($navPhotoJs);
?>
