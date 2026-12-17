<?php
/**
 * Halaman chat versi tema Natal untuk penyewa (tenant).
 * Logika pengambilan/pengiriman pesan sama dengan chat_page.php,
 * hanya markup/tampilannya yang berbeda. File chat bersama tidak diubah.
 */
require_once __DIR__ . '/layout.php';

function render_tenant_chat_page(): void {
    $u = current_user();
    $uid = (int)$u['id'];
    $isTenant = $u['role'] === 'tenant';

    $col = $isTenant ? 'tenant_id' : 'owner_id';
    $other = $isTenant ? 'owner' : 'tenant';
    $st = $pdo = $GLOBALS['pdo'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $cid = (int)($_POST['c'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $st2 = $st->prepare("SELECT * FROM conversations WHERE id = ? AND ($col = ?)");
        $st2->execute([$cid, $uid]);
        if ($st2->fetch() && $body !== '') {
            $st->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?,?,?)')
               ->execute([$cid, $uid, $body]);
        }
        redirect(($isTenant ? 'tenant' : 'owner') . '/chat.php?c=' . $cid);
    }

    $convs = $st->query("SELECT c.*,
            uo.name owner_name, ut.name tenant_name, c.kos_id,
            (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) last_msg,
            (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC LIMIT 1) last_time,
            (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> $uid AND m.is_read = 0) unread
        FROM conversations c JOIN users uo ON uo.id = c.owner_id JOIN users ut ON ut.id = c.tenant_id
        WHERE c.$col = $uid ORDER BY last_time DESC")->fetchAll();

    $cid = (int)($_GET['c'] ?? 0);
    $cur = null;
    if ($cid) {
        foreach ($convs as $c) if ($c['id'] === $cid) { $cur = $c; break; }
    }
    if (!$cur && $convs) $cur = $convs[0];
    if ($cur) {
        $st->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id <> ?')->execute([$cur['id'], $uid]);
        $msgs = $st->prepare('SELECT m.*, u.name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.conversation_id = ? ORDER BY m.created_at');
        $msgs->execute([$cur['id']]);
        $msgs = $msgs->fetchAll();
    } else $msgs = [];

    page_start('Chat', 'chat.php');
    ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <h3 class="tn-title mb-0"><i class="bi bi-chat-dots"></i> Pesan</h3>
      <span class="badge bg-success">Penyewa</span>
    </div>
    <div class="row g-3">
      <div class="col-md-4">
        <div class="card tn-card" style="max-height:520px;overflow-y:auto">
          <div class="list-group list-group-flush">
            <?php foreach ($convs as $c): ?>
            <a href="?c=<?= $c['id'] ?>" class="list-group-item list-group-item-action <?= $cur && $cur['id'] === $c['id'] ? 'active' : '' ?>">
              <div class="d-flex justify-content-between">
                <b><i class="bi bi-person-circle me-1"></i><?= e($isTenant ? $c['owner_name'] : $c['tenant_name']) ?></b>
                <?php if ($c['unread']): ?><span class="badge bg-danger"><?= $c['unread'] ?></span><?php endif; ?>
              </div>
              <small class="<?= $cur && $cur['id'] === $c['id'] ? '' : 'text-muted' ?> d-block text-truncate"><?= e($c['last_msg'] ?? 'Belum ada pesan') ?></small>
            </a>
            <?php endforeach; if (!$convs): ?>
            <div class="p-3 text-muted small tn-empty">Belum ada percakapan. Mulai dari halaman detail kos (penyewa).</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-md-8">
        <?php if ($cur): ?>
        <div class="card tn-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <b><i class="bi bi-person-circle me-1"></i><?= e($isTenant ? $cur['owner_name'] : $cur['tenant_name']) ?></b>
            <?php if ($cur['kos_id']): ?><a class="small text-decoration-none" href="<?= BASE_URL ?>detail.php?id=<?= $cur['kos_id'] ?>">Kos terkait <i class="bi bi-arrow-up-right"></i></a><?php endif; ?>
          </div>
          <div class="card-body chat-box" id="chatBox">
            <?php foreach ($msgs as $m): ?>
            <div class="chat-bubble <?= $m['sender_id'] === $uid ? 'chat-me' : 'chat-other' ?>">
              <?= e($m['body']) ?><div class="small <?= $m['sender_id'] === $uid ? 'text-white-50' : 'text-muted' ?>" style="font-size:.65rem"><?= date('H:i', strtotime($m['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="card-footer">
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="c" value="<?= $cur['id'] ?>">
              <input type="text" name="body" class="form-control" placeholder="Tulis pesan..." required autofocus>
              <button class="btn btn-success px-3"><i class="bi bi-send"></i></button>
            </form>
          </div>
        </div>
        <?php else: ?>
        <div class="alert alert-info"><i class="bi bi-chat-square-text"></i> Belum ada percakapan dipilih.</div>
        <?php endif; ?>
      </div>
    </div>
    <script>const cb = document.getElementById('chatBox'); if (cb) cb.scrollTop = cb.scrollHeight;</script>
    <?php
    page_end();
}
