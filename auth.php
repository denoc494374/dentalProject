<?php
// ─────────────────────────────────────────────
//  auth.php  —  Session & Auth Helpers
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────

if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dentist.php');
        exit;
    }
}

function requireDentist() {
    requireLogin();
    if ($_SESSION['role'] !== 'dentist') {
        header('Location: index.php');
        exit;
    }
}

function currentUser() {
    return [
        'user_id'    => $_SESSION['user_id']    ?? null,
        'full_name'  => $_SESSION['full_name']   ?? '',
        'role'       => $_SESSION['role']        ?? '',
        'dentist_id' => $_SESSION['dentist_id']  ?? null,
    ];
}
?>
