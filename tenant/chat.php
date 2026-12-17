<?php
/** Chat (penyewa) */
require_once __DIR__ . '/../includes/tenant_chat_page.php';
require_role('tenant');
render_tenant_chat_page();
