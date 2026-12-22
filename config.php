<?php
// ============================================
// PG Shop - Configuration
// ============================================

// --- Database ---
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pgshop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Site ---
define('BASE_URL', '/pgshop');           // ปรับ URL ตามที่รันจริง ('' ถ้าอยู่ root)
define('SITE_NAME', 'PG Shop (Testing)');

// --- Paths (absolute) ---
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// --- Upload limits ---
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

// --- Session ---
define('SESSION_NAME', 'PGSHOP_SESS');
define('SESSION_LIFETIME', 3600 * 4); // 4 ชม.

// --- Timezone ---
date_default_timezone_set('Asia/Bangkok');

// --- Error display (ปิดใน production) ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
