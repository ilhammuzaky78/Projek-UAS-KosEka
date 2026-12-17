<?php
/** Detail Tagihan + Upload Bukti Pembayaran (penyewa) */
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../config/midtrans.php';
require_role('tenant');
$u = current_user();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT p.*, b.code bk_code, b.checkin_date, b.duration, b.duration_type, b.status bk_status,
        k.name kos_name, k.address kos_addr, k.city, r.name room_name, r.price room_price, u2.name owner_name
        FROM payments p JOIN bookings b ON b.id = p.booking_id
        JOIN kos k ON k.id = b.kos_id JOIN rooms r ON r.id = b.room_id JOIN users u2 ON u2.id = k.owner_id
        WHERE p.id = ? AND b.tenant_id = ?");
$st->execute([$id, $u['id']]);
$p = $st->fetch();
if (!$p) { flash_set('error', 'Tagihan tidak ditemukan.'); redirect('tenant/payments.php'); }

$mtTx = midtrans_latest_tx($pdo, $id);
if (isset($_GET['midtrans_check']) && $mtTx && $p['status'] !== 'paid') {
    $mtRes = midtrans_http_request('GET', midtrans_core_api_base() . '/' . rawurlencode($mtTx['order_id']) . '/status');
    if ($mtRes['ok']) {
        $mtApplied = midtrans_apply_status($pdo, $mtTx['order_id'], $mtRes['data']);
        flash_set(($mtApplied['state'] ?? '') === 'paid' ? 'success' : 'warning', $mtApplied['message']);
    }
    redirect('tenant/payment_detail.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'pay' && in_array($p['status'], ['unpaid','failed'], true)) {
        $proof = handle_upload($_FILES['proof'] ?? null, 'payment');
        if (!$proof) flash_set('error', 'Gagal mengunggah bukti. Gunakan file JPG/PNG maks 3MB.');
        else {
            $pdo->prepare("UPDATE payments SET status='pending', proof=?, method=?, paid_at=NULL WHERE id=?")->execute([$proof, 'transfer', $id]);
            $st = $pdo->prepare('SELECT owner_id FROM kos k JOIN bookings b ON b.kos_id = k.id WHERE b.id = ?');
            $st->execute([(int)$p['booking_id']]);
            notify((int)$st->fetchColumn(), 'Bukti Pembayaran Baru', "Bukti pembayaran untuk {$p['invoice_no']} telah diunggah, mohon konfirmasi.");
            log_activity((int)$u['id'], "Penyewa mengunggah bukti pembayaran {$p['invoice_no']}");
            flash_set('success', 'Bukti pembayaran terkirim. Menunggu konfirmasi pemilik.');
        }
        redirect('tenant/payment_detail.php?id=' . $id);
    }
}

page_start('Pembayaran', 'payments.php');
?>
<a href="payments.php" class="btn btn-link btn-sm mb-2"><i class="bi bi-arrow-left"></i> Kembali</a>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card tn-card mb-3"><div class="card-body">
      <div class="d-flex justify-content-between align-items-center"><h3 class="tn-title mb-0">Invoice <?= e($p['invoice_no']) ?></h3><?= badge($p['status']) ?></div>
      <hr>
      <table class="table">
        <tr><th class="w-25">Booking</th><td><?= e($p['bk_code']) ?> · <?= e($p['kos_name']) ?> — <?= e($p['room_name']) ?></td></tr>
        <tr><th>Rincian</th><td class="small"><?= rupiah($p['room_price']) ?> × <?= (int)$p['duration'] ?> <?= e($p['duration_type']) ?><?= $p['duration_type'] === 'tahun' ? ' (12 bulan/tahun)' : '' ?></td></tr>
        <tr><th>Check-in</th><td><?= tanggal($p['checkin_date']) ?></td></tr>
        <tr><th>Metode</th><td>Transfer Bank<?= $p['bank_info'] ? ' — ' . e($p['bank_info']) : '' ?></td></tr>
        <tr><th>Total Tagihan</th><td><b class="fs-4"><?= rupiah($p['amount']) ?></b></td></tr>
      </table>
      <?php if (in_array($p['status'], ['unpaid','failed'], true)): ?>
      <div class="tn-upload-box mb-3">
        <h6 class="fw-bold"><i class="bi bi-credit-card-2-front text-success"></i> Bayar Otomatis via Midtrans</h6>
        <p class="small text-muted mb-2">Mendukung Virtual Account (BCA, BNI, BRI, Mandiri), QRIS, GoPay, ShopeePay, dan Kartu Kredit (Sandbox).</p>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-primary" id="mtPayBtn">
            <i class="bi bi-lightning-charge-fill"></i> <?= ($mtTx && in_array($mtTx['transaction_status'], ['created','pending'], true)) ? 'Lanjutkan Bayar Midtrans' : 'Bayar via Midtrans' ?>
          </button>
          <?php if ($mtTx): ?>
          <button type="button" class="btn btn-outline-secondary" id="mtCheckBtn">
            <i class="bi bi-arrow-clockwise"></i> Cek Status Midtrans
          </button>
          <?php endif; ?>
        </div>
        <div id="mtStatusMsg" class="small mt-2"></div>
      </div>

      <form method="post" enctype="multipart/form-data" class="tn-upload-box">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="act" value="pay">
        <h6 class="fw-bold"><i class="bi bi-upload text-success"></i> Unggah Bukti Transfer</h6>
        <p class="small text-muted mb-2">Transfer ke rekening di atas, lalu unggah bukti (JPG/PNG, maks 3MB).</p>
        <label class="tn-photo-edit mb-2">
          <input type="file" name="proof" accept="image/*" class="tn-file-input" required
                 onchange="document.getElementById('proofName').textContent = this.files.length ? this.files[0].name : 'Unggah Bukti Transfer'">
          <i class="bi bi-upload"></i> <span id="proofName">Unggah Bukti Transfer</span>
        </label>
        <button class="btn btn-primary"><i class="bi bi-upload"></i> Kirim Bukti Pembayaran</button>
      </form>
      <?php elseif ($p['status'] === 'pending'): ?>
      <div class="alert alert-warning mb-0"><i class="bi bi-hourglass-split"></i> Bukti telah diunggah, menunggu konfirmasi pemilik.</div>
      <?php else: ?>
      <div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> Pembayaran tercatat <?= $p['paid_at'] ? tanggal($p['paid_at']) : '-' ?>.</div>
      <?php endif; ?>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card tn-card mb-3"><div class="card-body">
      <h6 class="fw-bold mb-2"><i class="bi bi-bank text-success"></i> Rekening Tujuan</h6>
      <p class="small mb-0"><?= e($p['bank_info'] ?: 'Hubungi pemilik: ' . $p['owner_name']) ?></p>
    </div></div>
    <div class="card tn-card"><div class="card-body">
      <h6 class="fw-bold mb-2"><i class="bi bi-image text-success"></i> Bukti Terunggah</h6>
      <?php if ($p['proof']): ?>
      <a href="<?= BASE_URL . e($p['proof']) ?>" target="_blank"><img src="<?= BASE_URL . e($p['proof']) ?>" class="img-fluid rounded" alt="Bukti"></a>
      <?php else: ?><p class="text-muted small mb-0 tn-empty">Belum ada bukti.</p><?php endif; ?>
    </div></div>
  </div>
</div>
<?php
$mtExtraJs = [];
if (in_array($p['status'], ['unpaid','failed'], true)) {
    if (MIDTRANS_CLIENT_KEY !== '') {
        $mtExtraJs[] = '<script src="' . e(midtrans_snap_js_url()) . '" data-client-key="' . e(MIDTRANS_CLIENT_KEY) . '"></script>';
    }
    $mtCfgJson = json_encode([
        'paymentId' => $id,
        'csrf'      => csrf_token(),
        'createUrl' => BASE_URL . 'tenant/midtrans_create.php',
        'checkUrl'  => BASE_URL . 'tenant/midtrans_check.php',
        'hasClient' => MIDTRANS_CLIENT_KEY !== '',
    ], JSON_UNESCAPED_SLASHES);
    $mtExtraJs[] = <<<HTML
<script>
(function () {
  var cfg = {$mtCfgJson};
  var payBtn = document.getElementById('mtPayBtn');
  var checkBtn = document.getElementById('mtCheckBtn');
  var msgEl = document.getElementById('mtStatusMsg');

  function setMsg(text, isErr) {
    if (!msgEl) return;
    msgEl.className = 'small mt-2 ' + (isErr ? 'text-danger fw-semibold' : 'text-warning');
    msgEl.textContent = text;
  }

  function checkStatus() {
    setMsg('Mengecek status pembayaran ke Midtrans...', false);
    if (checkBtn) checkBtn.disabled = true;
    fetch(cfg.checkUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrf },
      body: JSON.stringify({ payment_id: cfg.paymentId, csrf: cfg.csrf })
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.state === 'paid') {
          setMsg(d.message || 'Pembayaran lunas! Memuat ulang...', false);
          window.location.reload();
        } else {
          setMsg(d.message || 'Belum ada pembayaran yang selesai.', !d.ok);
        }
      })
      .catch(function () { setMsg('Gagal menghubungi server untuk cek status.', true); })
      .finally(function () { if (checkBtn) checkBtn.disabled = false; });
  }

  if (payBtn) {
    payBtn.addEventListener('click', function () {
      payBtn.disabled = true;
      setMsg('Menghubungkan ke Midtrans...', false);
      fetch(cfg.createUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrf },
        body: JSON.stringify({ payment_id: cfg.paymentId, csrf: cfg.csrf })
      })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) {
            setMsg(d.error || 'Gagal membuat transaksi Midtrans.', true);
            payBtn.disabled = false;
            return;
          }
          if (cfg.hasClient && window.snap && d.snap_token) {
            window.snap.pay(d.snap_token, {
              onSuccess: function () { checkStatus(); },
              onPending: function () {
                setMsg('Transaksi dibuat (Pending). Selesaikan pembayaran di Simulator Midtrans lalu klik Cek Status.', false);
                payBtn.disabled = false;
              },
              onError: function () {
                setMsg('Terjadi kesalahan saat pembayaran Midtrans.', true);
                payBtn.disabled = false;
              },
              onClose: function () {
                setMsg('Popup pembayaran ditutup. Klik Cek Status jika Anda sudah membayar.', false);
                payBtn.disabled = false;
              }
            });
          } else if (d.redirect_url) {
            window.open(d.redirect_url, '_blank', 'noopener');
            setMsg('Halaman pembayaran Midtrans dibuka di tab baru. Setelah selesai bayar, klik "Cek Status Midtrans" (atau muat ulang halaman).', false);
            payBtn.disabled = false;
            if (!checkBtn) {
              var b = document.createElement('button');
              b.type = 'button';
              b.className = 'btn btn-outline-secondary';
              b.id = 'mtCheckBtn';
              b.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Cek Status Midtrans';
              b.addEventListener('click', checkStatus);
              payBtn.parentNode.appendChild(b);
              checkBtn = b;
            }
          } else {
            setMsg('URL pembayaran Midtrans tidak tersedia.', true);
            payBtn.disabled = false;
          }
        })
        .catch(function () {
          setMsg('Gagal terhubung ke server lokal.', true);
          payBtn.disabled = false;
        });
    });
  }

  if (checkBtn) {
    checkBtn.addEventListener('click', checkStatus);
  }
})();
</script>
HTML;
}
page_end($mtExtraJs);
?>
