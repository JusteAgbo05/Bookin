<?php
session_start();

function estConnecte(): bool {
    return isset($_SESSION['user_id']);
}

function estAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin(): void {
    if (!estConnecte()) {
        header('Location: /bibliotheque/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!estAdmin()) {
        header('Location: /bibliotheque/index.php');
        exit;
    }
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}