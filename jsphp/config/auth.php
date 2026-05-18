<?php
// config/auth.php
// Gestion des sessions et authentification

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    startSession();
    return isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /jsphp/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: /jsphp/index.php?error=access_denied');
        exit;
    }
}

function loginUser($user) {
    startSession();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nom'] = $user['nom'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role'] = strtolower($user['role']);
}

function logoutUser() {
    startSession();
    session_destroy();
    header('Location: /jsphp/login.php');
    exit;
}

function getCurrentUser() {
    startSession();
    if (!isLoggedIn()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'nom'   => $_SESSION['user_nom'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['role'],
    ];
}

function checkPassword($input, $stored) {
    if (md5($input) === $stored) return true;
    if (password_verify($input, $stored)) return true;
    return false;
}