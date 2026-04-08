<?php
/**
 * SIAKAD MINI - LOGOUT
 * Hapus session dan redirect ke halaman login
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_unset();
session_destroy();
header('Location: /siakad/login.php');
exit;
