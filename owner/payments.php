<?php
/** Tagihan & Pembayaran (pemilik) */
require_once __DIR__ . '/../includes/layout.php';
require_role('owner');
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pid = (int)$_POST['id'];
    $act = $_POST['act'] ?? '';
    $st = $pdo->prepare("SELECT p.*, b.code, b.room_id, b.tenant_id, b.status bk_status FROM payments p
        JOIN bookings b ON b.id = p.booking_id JOIN kos k ON k.id = b.kos_id
        WHERE p.id = ? AND k.owner_id = ?");
    $st->execute([$pid, $u['id']]);
    $p = $st->fetch();
    if ($p) {
        if ($act === 'confirm' && $p['status'] === 'pending') {
            $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=?")->execute([$pid]);
            $pdo->prepare("UPDATE bookings SET status='active' WHERE id = ?")->execute([(int)$p['booking_id']]);
            $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id = ?")->execute([(int)$p['room_id']]);
            notify((int)$p['tenant_id'], 'Pembayaran Lunas', "Pembayaran {$p['invoice_no']} telah dikonfirmasi. Selamat menempati kamar!");
            log_activity((int)$u['id'], "Pemilik mengonfirmasi pembayaran {$p['invoice_no']}");
            flash_set('success', "Pembayaran {$p['invoice_no']} dikonfirmasi. Kamar menjadi terisi.");
        } elseif ($act === 'reject' && $p['status'] === 'pending') {
            $note = trim($_POST['note'] ?? '') ?: 'Bukti tidak valid.';
            $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$pid]);
            notify((int)$p['tenant_id'], 'Pembayaran Ditolak', "Bukti pembayaran {$p['invoice_no']} ditolak: $note");
            flash_set('success', 'Bukti pembayaran ditolak.');
        } elseif ($act === 'remind' && $p['status'] === 'unpaid') {
            notify((int)$p['tenant_id'], 'Pengingat Tagihan', "Tagihan {$p['invoice_no']} sebesar " . rupiah($p['amount']) . " menunggu pembayaran.");
            flash_set('success', 'Pengingat dikirim ke penyewa.');
        }
    }
    redirect('owner/payments.php');
}

$f = $_GET['status'] ?? '';
$sql = "SELECT p.*, b.code bk_code, b.checkin_date, b.duration, b.duration_type,
        u.name tenant_name, u.phone tenant_phone, k.name kos_name, r.name room_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id
        JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id JOIN users u ON u.id = b.tenant_id
        WHERE k.owner_id = " . (int)$u['id'];
if (in_array($f, ['unpaid','pending','paid','failed'], true)) $sql .= ' AND p.status = ' . $pdo->quote($f);
$sql .= ' ORDER BY p.created_at DESC';
$rows = $pdo->query($sql)->fetchAll();
$sum = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id
    JOIN kos k ON k.id = b.kos_id WHERE k.owner_id = " . (int)$u['id'] . " AND p.status='paid'")->fetchColumn();

page_start('Tagihan & Pembayaran', 'payments.php', ['<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">']);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0">Tagihan & Pembayaran</h4>
  <form class="d-flex gap-2">
    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
      <option value="">Semua</option>
      <option value="unpaid" <?= $f==='unpaid'?'selected':'' ?>>Belum Dibayar</option>
      <option value="pending" <?= $f==='pending'?'selected':'' ?>>Menunggu Konfirmasi</option>
      <option value="paid" <?= $f==='paid'?'selected':'' ?>>Lunas</option>
      <option value="failed" <?= $f==='failed'?'selected':'' ?>>Gagal</option>
    </select>
  </form>
</div>
<div class="alert alert-success d-flex justify-content-between"><span><i class="bi bi-cash-coin"></i> Total pemasukan lunas: <b><?= rupiah($sum) ?></b></span></div>

<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr>
    <th>Invoice</th><th>Penyewa</th><th>Kos / Kamar</th><th>Nominal</th><th>Bukti</th><th>Status</th><th style="width:230px">Aksi</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><b><?= e($p['invoice_no']) ?></b><br><small class="text-muted"><?= e($p['bk_code']) ?></small></td>
    <td><?= e($p['tenant_name']) ?><br><small class="text-muted"><?= e($p['tenant_phone'] ?: '-') ?></small></td>
    <td class="small"><?= e($p['kos_name']) ?> — <?= e($p['room_name']) ?><br><?= tanggal($p['checkin_date']) ?></td>
    <td class="fw-bold"><?= rupiah($p['amount']) ?></td>
    <td><?php if ($p['proof']):
      $proofSrc = preg_match('#^https?://#i', $p['proof']) || str_starts_with($p['proof'], '/')
          ? $p['proof']
          : '../' . ltrim($p['proof'], '/');
    ?><a href="<?= e($proofSrc) ?>" target="_blank"><img src="<?= e($proofSrc) ?>" style="height:44px;width:44px;object-fit:cover;border-radius:.3rem" alt="bukti"></a><?php else: ?><span class="text-muted small">—</span><?php endif; ?></td>
    <td><?= badge($p['status']) ?></td>
    <td>
      <div class="d-flex gap-1">
        <?php if ($p['status'] === 'pending'): ?>
        <form method="post" onsubmit="return confirm('Konfirmasi pembayaran ini?')">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button name="act" value="confirm" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Konfirmasi</button>
        </form>
        <form method="post" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input type="hidden" name="note" value="Bukti tidak valid / nominal tidak sesuai.">
          <button name="act" value="reject" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i> Tolak</button>
        </form>
        <?php elseif ($p['status'] === 'unpaid'): ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button name="act" value="remind" class="btn btn-sm btn-outline-warning"><i class="bi bi-bell"></i> Kirim Pengingat</button>
        </form>
        <?php else: ?><span class="text-muted small align-self-center"><?= $p['paid_at'] ? tanggal($p['paid_at']) : '-' ?></span><?php endif; ?>
      </div>
    </td>
  </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada tagihan.</td></tr><?php endif; ?>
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
