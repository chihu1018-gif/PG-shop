<?php
/** @var array $me */
/** @var array $store */
$pageTitle = $pageTitle ?? 'Member';
$current = basename($_SERVER['PHP_SELF']);
$menu = [
    'index.php'          => 'Dashboard',
    'store_settings.php' => 'ตั้งค่าร้าน',
];
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e($store['store_name'] ?? 'Member') ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<header class="topbar">
  <div class="brand">PG Shop <small>Member</small></div>
  <nav class="topnav">
    <?php foreach ($menu as $file => $label): ?>
      <a href="<?= e(url('member/' . $file)) ?>" class="<?= $current === $file ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="user-box">
    <span><?= e($store['store_name'] ?? $me['username']) ?></span>
    <a href="<?= e(url('logout.php')) ?>" class="btn btn-sm">ออก</a>
  </div>
</header>
<main class="container">
<?= flash_render() ?>
