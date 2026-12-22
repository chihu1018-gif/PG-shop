<?php
// ============================================
// CSRF
// ============================================

function csrf_token(): string {
    if (empty($_SESSION['__csrf'])) {
        $_SESSION['__csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['__csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void {
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['__csrf']) || !hash_equals($_SESSION['__csrf'], (string)$token)) {
        http_response_code(419);
        die('CSRF token ไม่ถูกต้อง');
    }
}
