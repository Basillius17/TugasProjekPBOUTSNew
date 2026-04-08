<?php
/**
 * SIAKAD MINI - AUTH HELPER
 * Cek session login admin. Redirect ke login.php jika belum login.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_logged_in'])) {
    $loginUrl = '/siakad/login.php';
    header('Location: ' . $loginUrl);
    exit;
}
