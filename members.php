<?php
require_once dirname(__DIR__) . '/includes/init.php';
$admin = require_admin();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// ---------- Create ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'create') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $display  = trim($_POST['display_name'] ?? '');
    $storeName = trim($_POST['store_name'] ?? '');
    $storeSlugRaw = trim($_POST['store_slug'] ?? '');

    if ($username === '' || $password === '' || $storeName === '') {
        flash_set('flash', 'กรุณากรอกข้อมูลให้ครบ', 'danger');
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        flash_set('flash', 'ชื่อผู้ใช้ต้องเป็น a-z 0-9 _ . - ยาว 3-60', 'danger');
    } else {
        try {
            $pdo->beginTransaction();

            $exists = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
            $exists->execute([$username]);
            if ($exists->fetchColumn()) throw new Exception('ชื่อผู้ใช้นี้มีอยู่แล้ว');

            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, display_name, role, status) VALUES (?,?,?,?,?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $display ?: $username, 'member', 'active']);
            $memberId = (int)$pdo->lastInsertId();

            $slugBase = slugify($storeSlugRaw ?: $storeName);
            $slug = unique_store_slug($slugBase ?: 'shop');

            $pdo->prepare('INSERT INTO member_stores (member_id, store_name, store_slug, status) VALUES (?,?,?,?)')
                ->execute([$memberId, $storeName, $slug, 'active']);

            $pdo->prepare('INSERT INTO test_credit_accounts (member_id, balance) VALUES (?,0)')
                ->execute([$memberId]);

            $pdo->commit();
            audit_log('member.create', 'user', $memberId, ['username' => $username, 'store_slug' => $slug]);
            flash_set('flash', "สร้างสมาชิกเรียบร้อย (URL ร้าน: /store/$slug)", 'success');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash_set('flash', $e->getMessage(), 'danger');
        }
    }
    redirect(url('admin/members.php'));
}

// ---------- Update ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'update') {
    csrf_verify();
    $mid = (int)$_POST['id'];
    $display = trim($_POST['display_name'] ?? '');
    $status  = $_POST['status'] ?? 'active';
    $resetPw = $_POST['new_password'] ?? '';
    $storeName = trim($_POST['store_name'] ?? '');
    $storeSlug = trim($_POST['store_slug'] ?? '');
    $storeStatus = $_POST['store_status'] ?? 'active';

    try {
        $pdo->beginTransaction();
        $sql = 'UPDATE users SET display_name = ?, status = ?';
        $params = [$display, $status];
        if ($resetPw !== '') {
            $sql .= ', password_hash = ?';
            $params[] = password_hash($resetPw, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = ? AND role = ?';
        $params[] = $mid;
        $params[] = 'member';
        $pdo->prepare($sql)->execute($params);

        // store
        $slugBase = slugify($storeSlug ?: $storeName);
        $stmt = $pdo->prepare('SELECT id FROM member_stores WHERE member_id = ? AND store_slug != ?');
        $stmt->execute([$mid, $slugBase]);
        if ($stmt->fetchColumn()) {
            // slug ชนคนอื่น -> ทำ unique
            $slugBase = unique_store_slug($slugBase);
        }
        $pdo->prepare('UPDATE member_stores SET store_name = ?, store_slug = ?, status = ? WHERE member_id = ?')
            ->execute([$storeName, $slugBase, $storeStatus, $mid]);

        $pdo->commit();
        audit_log('member.update', 'user', $mid, ['status' => $status, 'store_slug' => $slugBase]);
        flash_set('flash', 'อัปเดตข้อมูลสมาชิกแล้ว', 'success');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('flash', $e->getMessage(), 'danger');
    }
    redirect(url('admin/members.php'));
}

// ---------- List ----------
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('
        SELECT u.*, s.id AS store_id, s.store_name, s.store_slug, s.status AS store_status
        FROM users u
        LEFT JOIN member_stores s ON s.member_id = u.id
        WHERE u.id = ? AND u.role = ?
    ');
    $stmt->execute([$id, 'member']);
    $m = $stmt->fetch();
    if (!$m) { flash_set('flash', 'ไม่พบสมาชิก', 'danger'); redirect(url('admin/members.php')); }
}

$members = $pdo->query("
    SELECT u.*, s.store_name, s.store_slug, s.status AS store_status,
           COALESCE(tc.balance,0) AS credit_balance
    FROM users u
    LEFT JOIN member_stores s ON s.member_id = u.id
    LEFT JOIN test_credit_accounts tc ON tc.member_id = u.id
    WHERE u.role = 'member'
    ORDER BY u.id DESC
")->fetchAll();

$pageTitle = 'จัดการสมาชิก';
include __DIR__ . '/_layout_top.php';
?>
<h1>จัดการสมาชิก</h1>

<div class="grid grid-2">
  <div class="card">
    <h3>เพิ่มสมาชิกใหม่</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="create">
      <label>ชื่อผู้ใช้ *<input name="username" required></label>
      <label>รหัสผ่าน *<input name="password" required></label>
      <label>ชื่อที่แสดง<input name="display_name"></label>
      <label>ชื่อร้าน *<input name="store_name" required></label>
      <label>Slug ร้าน (เว้นว่าง = auto)<input name="store_slug"></label>
      <button class="btn btn-primary">สร้างสมาชิก</button>
    </form>
  </div>

  <?php if (!empty($m)): ?>
  <div class="card">
    <h3>แก้ไขสมาชิก: <?= e($m['username']) ?></h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="update">
      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
      <label>ชื่อที่แสดง<input name="display_name" value="<?= e($m['display_name']) ?>"></label>
      <label>สถานะบัญชี
        <select name="status">
          <?php foreach (['active','suspended','disabled'] as $st): ?>
            <option value="<?= $st ?>" <?= $m['status']===$st?'selected':'' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>รหัสผ่านใหม่ (เว้นว่าง = ไม่เปลี่ยน)<input name="new_password" type="password"></label>
      <hr>
      <label>ชื่อร้าน<input name="store_name" value="<?= e($m['store_name']) ?>"></label>
      <label>Slug ร้าน<input name="store_slug" value="<?= e($m['store_slug']) ?>"></label>
      <label>สถานะร้าน
        <select name="store_status">
          <?php foreach (['active','suspended','disabled'] as $st): ?>
            <option value="<?= $st ?>" <?= $m['store_status']===$st?'selected':'' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn-primary">บันทึก</button>
      <a class="btn" href="<?= e(url('admin/members.php')) ?>">ยกเลิก</a>
    </form>
  </div>
  <?php endif; ?>
</div>

<div class="card">
  <h3>สมาชิกทั้งหมด (<?= count($members) ?>)</h3>
  <?php if (!$members): ?>
    <p class="empty">ยังไม่มีสมาชิก</p>
  <?php else: ?>
  <table class="table">
    <tr>
      <th>ID</th><th>Username</th><th>ชื่อร้าน</th><th>Slug</th>
      <th>สถานะบัญชี</th><th>สถานะร้าน</th><th>ยอดทดลอง</th><th></th>
    </tr>
    <?php foreach ($members as $mm): ?>
    <tr>
      <td><?= (int)$mm['id'] ?></td>
      <td><?= e($mm['username']) ?></td>
      <td><?= e($mm['store_name']) ?></td>
      <td><code><?= e($mm['store_slug']) ?></code></td>
      <td><span class="badge badge-<?= e($mm['status']) ?>"><?= e($mm['status']) ?></span></td>
      <td><span class="badge badge-<?= e($mm['store_status'] ?? '-') ?>"><?= e($mm['store_status'] ?? '-') ?></span></td>
      <td>฿<?= money($mm['credit_balance']) ?></td>
      <td><a class="btn btn-sm" href="<?= e(url('admin/members.php?action=edit&id=' . $mm['id'])) ?>">แก้ไข</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
