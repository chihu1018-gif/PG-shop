<?php
require_once __DIR__ . '/includes/init.php';

// ถ้า login อยู่แล้ว redirect ตาม role
if (is_logged_in()) {
    redirect(is_admin() ? url('admin/index.php') : url('member/index.php'));
}

$error = '';
if (isset($_GET['err']) && $_GET['err'] === 'suspended') {
    $error = 'บัญชีของคุณถูกระงับการใช้งาน';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $u = $stmt->fetch();
        if (!$u || !password_verify($password, $u['password_hash'])) {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        } elseif ($u['status'] !== 'active') {
            $error = 'บัญชีถูกระงับหรือปิดใช้งาน';
        } else {
            login_user($u);
            audit_log('login', 'user', (int)$u['id']);
            redirect($u['role'] === 'admin' ? url('admin/index.php') : url('member/index.php'));
        }
    }
}

$flash = flash_render();
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>เข้าสู่ระบบ — <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-card">
  <h1 class="brand">PG Shop</h1>
  <p class="subtitle">Testing Version</p>

  <?= $flash ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <label>ชื่อผู้ใช้
      <input type="text" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
    </label>
    <label>รหัสผ่าน
      <input type="password" name="password" required>
    </label>
    <button type="submit" class="btn btn-primary btn-block">เข้าสู่ระบบ</button>
  </form>

  <p class="hint">
    Admin: <code>admin / admin123</code><br>
    Member: <code>shop001 / member123</code>
  </p>
</div>
</body>
</html>
