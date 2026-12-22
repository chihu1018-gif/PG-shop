<?php
require_once dirname(__DIR__) . '/includes/init.php';
$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'update') {
    csrf_verify();
    $sid = (int)$_POST['id'];
    $name = trim($_POST['store_name'] ?? '');
    $slug = slugify(trim($_POST['store_slug'] ?? ''));
    $status = $_POST['status'] ?? 'active';
    $desc = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');

    if ($name === '' || $slug === '') {
        flash_set('flash', 'กรุณากรอกชื่อและ slug', 'danger');
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM member_stores WHERE store_slug = ? AND id <> ?');
        $chk->execute([$slug, $sid]);
        if ($chk->fetchColumn()) {
            flash_set('flash', 'slug นี้ถูกใช้แล้ว', 'danger');
        } else {
            $pdo->prepare('UPDATE member_stores SET store_name=?, store_slug=?, status=?, description=?, contact_info=? WHERE id=?')
                ->execute([$name, $slug, $status, $desc, $contact, $sid]);
            audit_log('store.update', 'store', $sid, ['slug' => $slug, 'status' => $status]);
            flash_set('flash', 'อัปเดตร้านค้าแล้ว', 'success');
        }
    }
    redirect(url('admin/stores.php'));
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT s.*, u.username FROM member_stores s JOIN users u ON u.id = s.member_id WHERE s.id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$stores = $pdo->query("
    SELECT s.*, u.username,
           (SELECT COUNT(*) FROM store_products sp WHERE sp.store_id=s.id AND sp.status='active') AS product_count,
           (SELECT COUNT(*) FROM orders o WHERE o.store_id=s.id) AS order_count
    FROM member_stores s
    JOIN users u ON u.id = s.member_id
    ORDER BY s.id DESC
")->fetchAll();

$pageTitle = 'จัดการร้านค้า';
include __DIR__ . '/_layout_top.php';
?>
<h1>จัดการร้านค้า</h1>

<?php if ($edit): ?>
<div class="card">
  <h3>แก้ไขร้านค้า: <?= e($edit['store_name']) ?> <small>(<?= e($edit['username']) ?>)</small></h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="update">
    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <label>ชื่อร้าน *<input name="store_name" required value="<?= e($edit['store_name']) ?>"></label>
    <label>Slug (URL) *<input name="store_slug" required value="<?= e($edit['store_slug']) ?>"></label>
    <label>สถานะ
      <select name="status">
        <?php foreach (['active','suspended','disabled'] as $st): ?>
          <option value="<?= $st ?>" <?= $edit['status']===$st?'selected':'' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>รายละเอียด<textarea name="description" rows="3"><?= e($edit['description']) ?></textarea></label>
    <label>ช่องทางติดต่อ<textarea name="contact_info" rows="2"><?= e($edit['contact_info']) ?></textarea></label>
    <button class="btn btn-primary">บันทึก</button>
    <a class="btn" href="<?= e(url('admin/stores.php')) ?>">ยกเลิก</a>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h3>ร้านค้าทั้งหมด (<?= count($stores) ?>)</h3>
  <table class="table">
    <tr><th>ID</th><th>ชื่อร้าน</th><th>Slug</th><th>สมาชิก</th><th>สินค้า</th><th>ออเดอร์</th><th>สถานะ</th><th>URL</th><th></th></tr>
    <?php foreach ($stores as $s): ?>
    <tr>
      <td><?= (int)$s['id'] ?></td>
      <td><?= e($s['store_name']) ?></td>
      <td><code><?= e($s['store_slug']) ?></code></td>
      <td><?= e($s['username']) ?></td>
      <td><?= (int)$s['product_count'] ?></td>
      <td><?= (int)$s['order_count'] ?></td>
      <td><span class="badge badge-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
      <td><a href="<?= e(url_store($s['store_slug'])) ?>" target="_blank">เปิด</a></td>
      <td><a class="btn btn-sm" href="<?= e(url('admin/stores.php?edit=' . $s['id'])) ?>">แก้ไข</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
