<?php
/**
 * Widget Floating Chatbot khusus Penyewa (tenant).
 * Dimuat hanya dari tenant_page_end() di includes/tenant_layout.php.
 */
if (defined('TN_CHATBOT_WIDGET_RENDERED') || !function_exists('current_user') || (current_user()['role'] ?? '') !== 'tenant') {
    return;
}
define('TN_CHATBOT_WIDGET_RENDERED', true);
$tnCbUser = current_user();
$tnCbCsrf = csrf_token();
$tnCbApiUrl = BASE_URL . 'tenant/chatbot_api.php';
?>
<link href="<?= BASE_URL ?>assets/tenant_chatbot.css" rel="stylesheet">

<button type="button" class="tn-cb-fab" id="tnCbToggle" aria-label="Buka Asisten Chatbot">
  <i class="bi bi-robot"></i>
  <span>Asisten Kos</span>
</button>

<section class="tn-cb-panel" id="tnCbPanel" aria-label="Asisten Chatbot Penyewa">
  <div class="tn-cb-header">
    <div class="tn-cb-header-title">
      <i class="bi bi-robot"></i>
      <div>
        <div>Asisten KosEka</div>
        <span class="tn-cb-header-sub">Tanya fasilitas, pembayaran & rekomendasi</span>
      </div>
    </div>
    <div class="tn-cb-header-actions">
      <button type="button" class="tn-cb-icon-btn" id="tnCbReset" title="Mulai ulang obrolan">
        <i class="bi bi-arrow-counterclockwise"></i>
      </button>
      <button type="button" class="tn-cb-icon-btn" id="tnCbClose" title="Tutup">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
  </div>

  <div class="tn-cb-messages" id="tnCbMessages"></div>
  <div class="tn-cb-suggestions" id="tnCbSuggestions"></div>

  <form class="tn-cb-form" id="tnCbForm" autocomplete="off">
    <input type="text" class="tn-cb-input" id="tnCbInput" placeholder="Tulis pertanyaan Anda..." maxlength="300">
    <button type="submit" class="tn-cb-send" id="tnCbSend" aria-label="Kirim">
      <i class="bi bi-send-fill"></i>
    </button>
  </form>
</section>

<script>
(function () {
  var apiUrl = <?= json_encode($tnCbApiUrl, JSON_UNESCAPED_SLASHES) ?>;
  var csrfToken = <?= json_encode($tnCbCsrf) ?>;
  var userName = <?= json_encode($tnCbUser['name'] ?? 'Penyewa') ?>;
  var storageKey = 'koseka_tenant_chatbot_' + <?= (int)$tnCbUser['id'] ?>;
  var openStateKey = 'koseka_tenant_chatbot_open_' + <?= (int)$tnCbUser['id'] ?>;

  var toggleBtn = document.getElementById('tnCbToggle');
  var panel = document.getElementById('tnCbPanel');
  var closeBtn = document.getElementById('tnCbClose');
  var resetBtn = document.getElementById('tnCbReset');
  var msgWrap = document.getElementById('tnCbMessages');
  var sugWrap = document.getElementById('tnCbSuggestions');
  var form = document.getElementById('tnCbForm');
  var input = document.getElementById('tnCbInput');
  var sendBtn = document.getElementById('tnCbSend');

  var defaultSuggestions = ['Rekomendasi Kos', 'Cek Tagihan Saya', 'Tanya Fasilitas', 'Status Booking', 'Cara Pembayaran'];
  var history = [];

  function loadHistory() {
    try {
      var raw = sessionStorage.getItem(storageKey);
      if (raw) {
        var parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length) {
          history = parsed;
          return;
        }
      }
    } catch (e) {}
    history = [{
      role: 'bot',
      text: 'Halo ' + userName + '! Saya Asisten KosEka.\nSilakan tanya tentang rekomendasi kos, fasilitas, tagihan/pembayaran, atau status booking Anda.',
      links: []
    }];
  }

  function saveHistory() {
    try {
      sessionStorage.setItem(storageKey, JSON.stringify(history.slice(-30)));
    } catch (e) {}
  }

  function renderMessages() {
    msgWrap.innerHTML = '';
    history.forEach(function (item) {
      var div = document.createElement('div');
      div.className = 'tn-cb-msg ' + (item.role === 'user' ? 'tn-cb-msg-user' : 'tn-cb-msg-bot');
      div.textContent = item.text;

      if (item.links && item.links.length) {
        var linksBox = document.createElement('div');
        linksBox.className = 'tn-cb-links';
        item.links.forEach(function (lnk) {
          var a = document.createElement('a');
          a.className = 'tn-cb-link';
          a.href = lnk.url;
          a.innerHTML = '<i class="bi bi-box-arrow-up-right"></i> ';
          a.appendChild(document.createTextNode(lnk.label));
          linksBox.appendChild(a);
        });
        div.appendChild(linksBox);
      }
      msgWrap.appendChild(div);
    });
    msgWrap.scrollTop = msgWrap.scrollHeight;
  }

  function renderSuggestions(list) {
    sugWrap.innerHTML = '';
    (list && list.length ? list : defaultSuggestions).forEach(function (label) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'tn-cb-chip';
      btn.textContent = label;
      btn.addEventListener('click', function () {
        sendMessage(label);
      });
      sugWrap.appendChild(btn);
    });
  }

  function sendMessage(text) {
    var clean = (text || '').trim();
    if (!clean) return;

    history.push({ role: 'user', text: clean, links: [] });
    saveHistory();
    renderMessages();
    input.value = '';
    sendBtn.disabled = true;

    var loadingEl = document.createElement('div');
    loadingEl.className = 'tn-cb-msg tn-cb-msg-bot';
    loadingEl.textContent = 'Mengetik...';
    msgWrap.appendChild(loadingEl);
    msgWrap.scrollTop = msgWrap.scrollHeight;

    fetch(apiUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken
      },
      body: JSON.stringify({ message: clean, csrf: csrfToken })
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        history.push({
          role: 'bot',
          text: data.reply || 'Maaf, terjadi kendala saat memproses pertanyaan.',
          links: Array.isArray(data.links) ? data.links : []
        });
        saveHistory();
        renderMessages();
        if (Array.isArray(data.suggestions)) {
          renderSuggestions(data.suggestions);
        }
      })
      .catch(function () {
        history.push({
          role: 'bot',
          text: 'Gagal terhubung ke server. Pastikan koneksi lokal Anda aktif.',
          links: []
        });
        saveHistory();
        renderMessages();
      })
      .finally(function () {
        sendBtn.disabled = false;
        input.focus();
      });
  }

  function setPanelOpen(isOpen) {
    panel.classList.toggle('tn-cb-open', isOpen);
    try { sessionStorage.setItem(openStateKey, isOpen ? '1' : '0'); } catch (e) {}
    if (isOpen) {
      msgWrap.scrollTop = msgWrap.scrollHeight;
      input.focus();
    }
  }

  toggleBtn.addEventListener('click', function () {
    setPanelOpen(!panel.classList.contains('tn-cb-open'));
  });

  closeBtn.addEventListener('click', function () {
    setPanelOpen(false);
  });

  resetBtn.addEventListener('click', function () {
    try { sessionStorage.removeItem(storageKey); } catch (e) {}
    loadHistory();
    renderMessages();
    renderSuggestions(defaultSuggestions);
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    sendMessage(input.value);
  });

  loadHistory();
  renderMessages();
  renderSuggestions(defaultSuggestions);
  try {
    if (sessionStorage.getItem(openStateKey) === '1') {
      panel.classList.add('tn-cb-open');
      msgWrap.scrollTop = msgWrap.scrollHeight;
    }
  } catch (e) {}
})();
</script>
