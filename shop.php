<?php
require_once dirname(__DIR__) . '/includes/init.php';
$slug = $_GET['slug'] ?? '';
if ($slug === '') { http_response_code(404); die('ไม่พบร้าน'); }

$stmt = db()->prepare("
    SELECT s.*, u.username
    FROM member_stores s JOIN users u ON u.id = s.member_id
    WHERE s.store_slug = ? AND s.status = 'active' AND u.status = 'active'
    LIMIT 1
");
$stmt->execute([$slug]);
$store = $stmt->fetch();
if (!$store) { http_response_code(404); die('ไม่พบร้าน (ร้านอาจถูกระงับ)'); }

?><!doctype html>
<html lang="th">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($store['store_name']) ?> — <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<main class="container">
  <?php if ($store['banner']): ?>
    <img src="<?= e(UPLOAD_URL . '/' . $store['banner']) ?>" class="thumb-wide" style="width:100%">
  <?php endif; ?>
  <div class="card">
    <h1><?= e($store['store_name']) ?></h1>
    <p class="muted"><?= e($store['description']) ?></p>
    <p>🚧 หน้าร้านนี้จะแสดงสินค้าใน Phase 2</p>
  </div>
</main>
</body>
</html>
