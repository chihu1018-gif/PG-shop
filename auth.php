<?php
// ============================================
// Auth
// ============================================

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $u = null, $uid = null;
    if ($uid === $_SESSION['user_id'] && $u !== null) return $u;
    $uid = $_SESSION['user_id'];
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $u = $stmt->fetch() ?: null;
    return $u;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function is_admin(): bool {
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function is_member(): bool {
    $u = current_user();
    return $u && $u['role'] === 'member';
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        redirect(url('login.php'));
    }
    if ($u['status'] !== 'active') {
        session_destroy();
        redirect(url('login.php?err=suspended'));
    }
    return $u;
}

function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        die('403 Forbidden — Admin only');
    }
    return $u;
}

function require_member(): array {
    $u = require_login();
    if ($u['role'] !== 'member') {
        http_response_code(403);
        die('403 Forbidden — Member only');
    }
    return $u;
}

function member_store(int $memberId): ?array {
    $stmt = db()->prepare('SELECT * FROM member_stores WHERE member_id = ? LIMIT 1');
    $stmt->execute([$memberId]);
    return $stmt->fetch() ?: null;
}

function member_credit_balance(int $memberId): float {
    $stmt = db()->prepare('SELECT balance FROM test_credit_accounts WHERE member_id = ? LIMIT 1');
    $stmt->execute([$memberId]);
    $b = $stmt->fetchColumn();
    return $b === false ? 0.0 : (float)$b;
}

function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['role']    = $u['role'];
    $_SESSION['login_at'] = time();
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
