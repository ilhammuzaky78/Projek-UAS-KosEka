<?php
/** Chat (pemilik) */
require_once __DIR__ . '/../includes/chat_page.php';
require_role('owner');
ob_start();
render_chat_page();
$html = ob_get_clean();
$themeCss = '<link href="' . BASE_URL . 'owner/christmas.css" rel="stylesheet">';
$html = str_replace('</head>', $themeCss . '</head>', $html);
$navPhoto = current_user()['photo'] ?? '';
if ($navPhoto && !preg_match('#^https?://#i', $navPhoto) && !str_starts_with($navPhoto, '/')) {
    $script = '<script>document.querySelectorAll(".nav-avatar img").forEach(function(img){img.src=' . json_encode('../' . ltrim($navPhoto, '/'), JSON_UNESCAPED_SLASHES) . ';});</script>';
    $html = str_replace('</body>', $script . '</body>', $html);
}
echo $html;
