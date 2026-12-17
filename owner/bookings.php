<?php
/** Pengajuan Booking (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bid = (int)$_POST['id'];
    $act = $_POST['act'] ?? '';
    $st = $pdo->prepare('SELECT b.*, k.name kname, k.owner_id, u.name tenant_name, u.id tenant_id FROM bookings b
        JOIN kos k ON k.id = b.kos_id JOIN users u ON u.id = b.tenant_id
        WHERE b.id = ? AND k.owner_id = ?');
    $st->execute([$bid, $u['id']]);
    $b = $st->fetch();
    if ($b && $b['status'] === 'pending') {
        if ($act === 'approve') {
            $pdo->prepare("UPDATE bookings SET status='approved' WHERE id = ?")->execute([$bid]);
            $inv = 'INV-' . date('Y') . sprintf('%04d', $bid);
            $bank = setting('contact_phone');
            $pdo->prepare('INSERT INTO payments (invoice_no, booking_id, amount, method, status, bank_info) VALUES (?,?,?,?,?,?)')
                ->execute([$inv, $bid, $b['total_price'], 'transfer', 'unpaid', 'BCA 1234567890 a.n. ' . $u['name']]);
            notify((int)$b['tenant_id'], 'Booking Disetujui', "Booking {$b['code']} disetujui. Tagihan $inv menunggu pembayaran.");
            log_activity((int)$u['id'], "Pemilik menyetujui booking {$b['code']}");
            flash_set('success', "Booking {$b['code']} disetujui. Tagihan $inv dibuat otomatis.");
        } elseif ($act === 'reject') {
            $note = trim($_POST['note'] ?? '') ?: 'Kamar tidak tersedia.';
            $pdo->prepare("UPDATE bookings SET status='rejected', note=? WHERE id = ?")->execute([$note, $bid]);
            notify((int)$b['tenant_id'], 'Booking Ditolak', "Booking {$b['code']} ditolak. Alasan: $note");
            log_activity((int)$u['id'], "Pemilik menolak booking {$b['code']}");
            flash_set('success', "Booking {$b['code']} ditolak.");
        } elseif ($act === 'finish') {
            $pdo->prepare("UPDATE bookings SET status='finished' WHERE id = ?")->execute([$bid]);
            $pdo->prepare("UPDATE rooms SET status='available' WHERE id = ?")->execute([(int)$b['room_id']]);
            notify((int)$b['tenant_id'], 'Masa Sewa Selesai', "Masa sewa booking {$b['code']} telah selesai.");
            flash_set('success', "Booking {$b['code']} ditandai selesai, kamar kembali tersedia.");
        }
    }
    redirect('owner/bookings.php');
}

$f = $_GET['status'] ?? 'pending';
$sql = "SELECT b.*, k.name kos_name, r.name room_name, u.name tenant_name, u.phone tenant_phone,
        (SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.id) invoice_count
        FROM bookings b JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.tenant_id
        WHERE k.owner_id = " . (int)$u['id'];
if (in_array($f, ['pending','approved','rejected','active','finished','cancelled'], true)) $sql .= ' AND b.status = ' . $pdo->quote($f);
$sql .= ' ORDER BY b.created_at DESC';
$rows = $pdo->query($sql)->fetchAll();

page_start('Pengajuan Booking', 'bookings.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<h4 class="fw-bold mb-3">Manajemen Booking</h4>
<ul class="nav nav-pills mb-3 flex-wrap">
  <?php foreach (['pending'=>'Pengajuan Baru','approved'=>'Disetujui','active'=>'Aktif','finished'=>'Selesai','rejected'=>'Ditolak'] as $k => $l): ?>
  <li class="nav-item"><a class="nav-link <?= $f === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a></li>
  <?php endforeach; ?>
</ul>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr>
    <th>Kode</th><th>Calon Penyewa</th><th>Kos / Kamar</th><th>Check-in</th><th>Durasi</th><th>Total</th><th>Status</th><th style="width:230px">Aksi</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
  <tr>
    <td><b><?= e($b['code']) ?></b><br><small class="text-muted"><?= tanggal($b['created_at']) ?></small></td>
    <td><?= e($b['tenant_name']) ?><br><small class="text-muted"><?= e($b['tenant_phone'] ?: '-') ?></small></td>
    <td class="small"><?= e($b['kos_name']) ?> — <?= e($b['room_name']) ?></td>
    <td><?= tanggal($b['checkin_date']) ?></td>
    <td><?= (int)$b['duration'] ?> <?= e($b['duration_type']) ?></td>
    <td class="fw-bold"><?= rupiah($b['total_price']) ?></td>
    <td><?= badge($b['status']) ?></td>
    <td>
      <div class="d-flex gap-1">
        <a class="btn btn-sm btn-outline-secondary" href="booking_detail.php?id=<?= $b['id'] ?>"><i class="bi bi-eye"></i></a>
        <?php if ($b['status'] === 'pending'): ?>
        <form method="post" onsubmit="return confirm('Setujui booking ini dan buat tagihan?')">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $b['id'] ?>">
          <button name="act" value="approve" class="btn btn-sm btn-success"><i class="bi bi-check"></i> Terima</button>
        </form>
        <form method="post" class="d-flex gap-1">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $b['id'] ?>">
          <input type="hidden" name="note" value="Kamar sudah terisi.">
          <button name="act" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i> Tolak</button>
        </form>
        <?php elseif ($b['status'] === 'active'): ?>
        <form method="post" onsubmit="return confirm('Tandai booking selesai?')">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $b['id'] ?>">
          <button name="act" value="finish" class="btn btn-sm btn-outline-dark"><i class="bi bi-flag"></i> Selesai</button>
        </form>
        <?php else: ?><span class="text-muted small align-self-center">—</span><?php endif; ?>
      </div>
    </td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada booking.</td></tr><?php endif; ?>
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
