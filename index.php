<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// Capture referral code
if (isset($_GET['ref'])) {
    $refCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($_GET['ref']));
    if ($refCode) {
        setcookie('ref_code', $refCode, time() + (30 * 24 * 60 * 60), '/');
        redirect(url('signup.php'));
    }
}

// Route based on auth
if (Auth::check()) {
    $user = Auth::user();
    if ($user && in_array($user['role'], ['admin', 'super_admin'])) {
        redirect(url('admin/'));
    } else {
        redirect(url('dashboard.php'));
    }
} else {
    redirect(url('login.php'));
}