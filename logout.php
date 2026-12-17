<?php
/** Logout */
require_once __DIR__ . '/config/functions.php';

if (is_logged_in()) {
    log_activity($_SESSION['user_id'], 'Logout');
}
session_destroy();
session_start();
flash_set('success', 'Anda telah keluar.');
redirect('login.php');
