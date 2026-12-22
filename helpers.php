<?php
// ============================================
// Helpers
// ============================================

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function money($n): string {
    return number_format((float)$n, 2);
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function url_store(string $slug): string {
    return BASE_URL . '/store/' . rawurlencode($slug);
}

function flash_set(string $key, string $msg, string $type = 'success'): void {
    $_SESSION['__flash'][$key] = ['msg' => $msg, 'type' => $type];
}

function flash_get(string $key): ?array {
    if (isset($_SESSION['__flash'][$key])) {
        $v = $_SESSION['__flash'][$key];
        unset($_SESSION['__flash'][$key]);
        return $v;
    }
    return null;
}

function flash_render(string $key = 'flash'): string {
    $f = flash_get($key);
    if (!$f) return '';
    $cls = 'alert alert-' . e($f['type']);
    return '<div class="' . $cls . '">' . e($f['msg']) . '</div>';
}

function old(string $key, $default = '') {
    return $_SESSION['__old'][$key] ?? $default;
}

function save_old(array $data): void {
    $_SESSION['__old'] = $data;
}

function clear_old(): void {
    unset($_SESSION['__old']);
}

function pad_order_number(): string {
    return 'ORD-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9ก-๙-]+/u', '-', $s);
    $s = preg_replace('/-+/', '-', $s);
    return trim($s, '-');
}

function unique_store_slug(string $base): string {
    $pdo = db();
    $slug = $base ?: 'shop';
    $i = 1;
    $try = $slug;
    while (true) {
        $stmt = $pdo->prepare('SELECT 1 FROM member_stores WHERE store_slug = ? LIMIT 1');
        $stmt->execute([$try]);
        if (!$stmt->fetchColumn()) return $try;
        $try = $slug . '-' . (++$i);
    }
}

function client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

/**
 * ตรวจไฟล์ upload - คืน ['ok'=>bool,'ext'=>...,'error'=>...]
 */
function validate_upload(array $file): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'ไฟล์ไม่ถูกต้อง'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'อัปโหลดล้มเหลว (code ' . $file['error'] . ')'];
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'error' => 'ไฟล์ใหญ่เกิน 2MB'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return ['ok' => false, 'error' => 'ชนิดไฟล์ไม่รองรับ (รองรับ jpg/png/webp)'];
    }
    return ['ok' => true, 'ext' => ALLOWED_IMAGE_TYPES[$mime], 'mime' => $mime];
}

function save_upload(array $file, string $folder): array {
    $v = validate_upload($file);
    if (!$v['ok']) return $v;
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $v['ext'];
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'ย้ายไฟล์ไม่สำเร็จ'];
    }
    return ['ok' => true, 'path' => $folder . '/' . $name];
}
