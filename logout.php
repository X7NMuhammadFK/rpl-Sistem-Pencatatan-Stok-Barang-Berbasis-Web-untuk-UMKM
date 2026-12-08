<?php
require_once __DIR__ . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if ($u = current_user()) catat_log($u['id'], 'Logout');
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
exit;
