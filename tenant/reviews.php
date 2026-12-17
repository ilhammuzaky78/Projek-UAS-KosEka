<?php
/** Review & Rating (penyewa) — tulis, ubah, lihat */
require_once __DIR__ . '/../includes/layout.php';
require_role('tenant');
$u = current_user();
$uid = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $bid = (int)$_POST['booking_id'];
        $rating = min(5, max(1, (int)($_POST['rating'] ?? 5)));
        $content = trim($_POST['content'] ?? '');
        // hanya booking milik sendiri yang aktif/selesai & sudah ada pembayaran lunas
        $st = $pdo->prepare("SELECT b.id, b.kos_id, b.code FROM bookings b
            WHERE b.id = ? AND b.tenant_id = ? AND b.status IN ('active','finished')
            AND EXISTS (SELECT 1 FROM payments p WHERE p.booking_id = b.id AND p.status = 'paid')");
        $st->execute([$bid, $uid]);
        $bk = $st->fetch();
        if (!$bk) flash_set('error', 'Anda hanya bisa mengulas kos yang sewa aktif/selesai dengan pembayaran lunas.');
        elseif (mb_strlen($content) < 10) flash_set('error', 'Ulasan minimal 10 karakter.');
        else {
            $st = $pdo->prepare('SELECT id FROM reviews WHERE user_id = ? AND kos_id = ?');
            $st->execute([$uid, $bk['kos_id']]);
            if ($old = $st->fetch()) {
                $pdo->prepare('UPDATE reviews SET rating=?, content=?, status="published" WHERE id=?')->execute([$rating, $content, $old['id']]);
                flash_set('success', 'Ulasan diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO reviews (kos_id, user_id, rating, content) VALUES (?,?,?,?)')->execute([$bk['kos_id'], $uid, $rating, $content]);
                flash_set('success', 'Ulasan terkirim. Terima kasih!');
            }
        }
    } elseif ($act === 'delete') {
        $rid = (int)$_POST['id'];
        $pdo->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?')->execute([$rid, $uid]);
        flash_set('success', 'Ulasan dihapus.');
    }
    redirect('tenant/reviews.php');
}

$myReviews = $pdo->prepare("SELECT rv.*, k.name kname, k.id kid FROM reviews rv JOIN kos k ON k.id = rv.kos_id WHERE rv.user_id = ? ORDER BY rv.created_at DESC");
$myReviews->execute([$uid]);
$myReviews = $myReviews->fetchAll();
$existing = [];
foreach ($myReviews as $rv) $existing[(int)$rv['kos_id']] = $rv;

// booking yang boleh diulas
$okBookings = $pdo->prepare("SELECT DISTINCT b.id, b.code, b.kos_id, k.name kname, b.status FROM bookings b
    JOIN kos k ON k.id = b.kos_id
    WHERE b.tenant_id = ? AND b.status IN ('active','finished')
    AND EXISTS (SELECT 1 FROM payments p WHERE p.booking_id = b.id AND p.status='paid')");
$okBookings->execute([$uid]);
$okBookings = $okBookings->fetchAll();

page_start('Review & Rating', 'reviews.php');
?>
<div class="mb-3">
  <h3 class="tn-title mb-1"><i class="bi bi-star"></i> Review & Rating</h3>
  <p class="tn-subtitle mb-0">Bagikan pengalaman Anda dan kelola ulasan yang sudah dikirim.</p>
</div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card tn-card mb-3"><div class="card-body">
      <h6 class="fw-bold mb-3"><i class="bi bi-pencil-square text-success"></i> Tulis Ulasan</h6>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="save">
        <div class="mb-2"><label class="form-label small">Pilih kos yang pernah disewa</label>
          <select name="booking_id" class="form-select" required onchange="loadExisting()">
            <option value="">-- pilih --</option>
            <?php foreach ($okBookings as $o): ?>
            <option value="<?= $o['id'] ?>"
                    data-kid="<?= $o['kos_id'] ?>"
                    data-rating="<?= isset($existing[(int)$o['kos_id']]) ? (int)$existing[(int)$o['kos_id']]['rating'] : '' ?>"
                    data-content="<?= isset($existing[(int)$o['kos_id']]) ? e($existing[(int)$o['kos_id']]['content']) : '' ?>"><?= e($o['kname']) ?> (<?= e($o['code']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <div class="small text-muted mt-1">Ulasan hanya untuk kos dengan sewa aktif/selesai dan pembayaran lunas.</div>
        </div>
        <div class="mb-2"><label class="form-label small">Rating</label><br>
          <div class="d-flex gap-1" id="stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <label class="rating-stars" style="cursor:pointer;font-size:1.4rem"><input type="radio" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?> class="d-none" onchange="drawStars(<?= $i ?>)"><i class="bi bi-star-fill" data-s="<?= $i ?>"></i></label>
            <?php endfor; ?>
          </div></div>
        <div class="mb-3"><label class="form-label small">Isi Ulasan</label>
          <textarea name="content" rows="4" class="form-control" required minlength="10" placeholder="Ceritakan pengalaman Anda..."></textarea></div>
        <button class="btn btn-primary"><i class="bi bi-send"></i> Kirim Ulasan</button>
      </form>
    </div></div>
  </div>
  <div class="col-lg-6">
    <h6 class="fw-bold mb-3"><i class="bi bi-chat-square-heart text-success"></i> Ulasan Saya (<?= count($myReviews) ?>)</h6>
    <?php foreach ($myReviews as $rv): ?>
    <div class="card tn-card mb-2"><div class="card-body">
      <div class="d-flex justify-content-between">
        <b><a class="text-decoration-none" href="<?= BASE_URL ?>detail.php?id=<?= $rv['kid'] ?>"><?= e($rv['kname']) ?></a></b>
        <span class="rating-stars"><?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$rv['rating']) ?></span>
      </div>
      <p class="small my-1 mb-2"><?= nl2br(e($rv['content'])) ?></p>
      <?php if ($rv['reply']): ?><div class="small tn-reply-box mb-2"><i class="bi bi-arrow-return-right"></i> <b>Pemilik:</b> <?= e($rv['reply']) ?></div><?php endif; ?>
      <form method="post" onsubmit="return confirm('Hapus ulasan ini?')">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $rv['id'] ?>">
        <button name="act" value="delete" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
      </form>
    </div></div>
    <?php endforeach; if (!$myReviews): ?><div class="alert alert-info">Belum ada ulasan Anda.</div><?php endif; ?>
  </div>
</div>
<script>
function loadExisting() {
  const sel = document.querySelector('select[name="booking_id"]');
  const opt = sel.options[sel.selectedIndex];
  const ta = document.querySelector('textarea[name="content"]');
  const asal = parseInt(opt.dataset.rating || '0');
  if (asal) {
    const radio = document.querySelector('input[name="rating"][value="' + asal + '"]');
    if (radio) radio.checked = true;
    drawStars(asal);
    ta.value = opt.dataset.content || '';
  } else {
    const lima = document.querySelector('input[name="rating"][value="5"]');
    if (lima) lima.checked = true;
    drawStars(5);
    ta.value = '';
  }
}
function drawStars(n) {
  document.querySelectorAll('#stars i').forEach(el => {
    el.style.opacity = parseInt(el.dataset.s) <= n ? 1 : .3;
  });
}
drawStars(5);
</script>
<?php page_end(); ?>
