<?php
/** Halaman Bantuan (public) */
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/includes/public_nav.php';
public_header('Bantuan');
?>
<style>
  /* Tema Natal halaman bantuan — disamakan persis dengan login, tenant, search & detail:
     Hijau #004000, Merah #FF0000, Putih/Cream #F5F5DC */
  body.bg-light {
    background-color: #004000 !important;
    color: #F5F5DC;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    position: relative;
    overflow-x: hidden;
  }
  .navbar {
    background: rgba(0, 64, 0, 0.96) !important;
    border-bottom: 1.5px solid rgba(245, 245, 220, 0.25);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    position: relative;
    z-index: 1030;
  }
  .navbar .navbar-brand { color: #F5F5DC !important; font-weight: 800; }
  .navbar .navbar-brand i { color: #FF0000 !important; }
  .navbar .nav-link { color: #F5F5DC !important; font-weight: 600; transition: 0.2s; }
  .navbar .nav-link:hover { color: #FF0000 !important; }
  .navbar .btn-light,
  .navbar .btn-outline-light {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border: 2px solid #F5F5DC !important;
    font-weight: 700;
    transition: 0.2s;
  }
  .navbar .btn-light:hover,
  .navbar .btn-outline-light:hover {
    background-color: #F5F5DC !important;
    color: #004000 !important;
    border-color: #F5F5DC !important;
  }
  .xmas-santa-hang {
    position: fixed;
    top: 56px;
    right: 12px;
    width: 180px;
    height: auto;
    pointer-events: none;
    user-select: none;
    z-index: 1;
    opacity: 0.9;
    transform-origin: top center;
    animation: xmasSantaSway 4s ease-in-out infinite alternate;
  }
  @keyframes xmasSantaSway {
    0% { transform: rotate(-2.5deg); }
    100% { transform: rotate(2.5deg); }
  }
  @media (max-width: 767.98px) {
    .xmas-santa-hang { width: 110px; right: 6px; opacity: 0.72; }
  }
  .container.my-4 { position: relative; z-index: 2; }
  .xmas-help-card {
    background-color: rgba(0, 0, 0, 0.28) !important;
    color: #F5F5DC;
    border: 1.5px solid rgba(245, 245, 220, 0.45) !important;
    border-radius: 1.25rem !important;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28) !important;
  }
  .xmas-help-card h3 { color: #F5F5DC; font-weight: 700; }
  .xmas-help-card h3 i { color: #FF0000 !important; }
  .xmas-help-contact {
    background-color: #FF0000 !important;
    color: #F5F5DC !important;
    border: 2px solid #F5F5DC;
    border-radius: 999px !important;
    font-weight: 600;
  }
  .xmas-help-foot {
    margin-top: 1.75rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(245, 245, 220, 0.22);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
  }
  .xmas-help-foot img {
    max-width: 150px;
    height: auto;
    filter: brightness(0) invert(0.95) sepia(0.18) saturate(0.6);
    opacity: 0.8;
    user-select: none;
    pointer-events: none;
  }
  footer.bg-dark {
    background-color: #003100 !important;
    color: #F5F5DC !important;
    border-top: 3px solid #FF0000;
    position: relative;
    z-index: 2;
  }
  footer.bg-dark hr { border-color: rgba(245, 245, 220, 0.25) !important; }
</style>
<img src="<?= BASE_URL ?>assets/santa-hanging.png" alt="" class="xmas-santa-hang" aria-hidden="true">
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm xmas-help-card"><div class="card-body p-4">
      <h3 class="fw-bold mb-3"><i class="bi bi-question-circle"></i> Bantuan &amp; Cara Kerja Website</h3>
      <p class="xmas-help-contact py-2 px-4 small mb-4"><i class="bi bi-envelope-fill me-1"></i> Hubungi kami: <?= e(setting('contact_email')) ?> · <?= e(setting('contact_phone')) ?></p>
      <div style="white-space:pre-line;line-height:1.9"><?= e(setting('help_content')) ?></div>
      <div class="xmas-help-foot">
        <span class="small" style="color:rgba(245,245,220,0.75)">&copy; <?= date('Y') ?> <?= e(setting('site_name', 'KosEka')) ?> · Edisi Natal</span>
        <img src="<?= BASE_URL ?>assets/santa-sleigh.png" alt="" aria-hidden="true">
      </div>
    </div></div>
  </div>
</div>
<?php public_footer(); ?>
