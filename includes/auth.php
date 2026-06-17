<?php
require_once __DIR__ . '/db.php';
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}
function getCurrentUser(): ?array {
    startSession();
    if (empty($_SESSION['user_id'])) return null;
    $stmt = getDB()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}
function requireLogin(): array {
    $u = getCurrentUser();
    if (!$u) { header('Location: /login.php'); exit; }
    return $u;
}
function requireAdmin(): array {
    $u = requireLogin();
    if ($u['role'] !== 'admin') { header('Location: /index.php'); exit; }
    return $u;
}
function loginUser(string $email, string $password): ?array {
    $stmt = getDB()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        startSession(); session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        return $u;
    }
    return null;
}
function logoutUser(): void { startSession(); $_SESSION = []; session_destroy(); }
