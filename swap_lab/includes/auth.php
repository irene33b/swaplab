<?php
// includes/auth.php – Start session and guard pages

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Call on pages that require login.
 * Redirects to login.php if not authenticated.
 */
function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/** Shortcut to get current logged-in user id */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/** Shortcut to get current logged-in anon name */
function current_anon_name() {
    return $_SESSION['anon_name'] ?? 'Unknown';
}
