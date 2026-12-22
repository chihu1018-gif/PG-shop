<?php
require_once dirname(__DIR__) . '/includes/init.php';
$me = require_member();
$pdo = db();
$store = member_store((int)$me['id']);
if (!$store) die('ไม่พบร้านค้า');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name    = trim($_POST['store_name'] ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact_info'] ?? '');

    if ($name === '') {
        flash_set('flash', 'กรุณากรอกชื่อร้าน', 'danger');
    } else {
        $logoPath = $store['logo'];
        $bannerPath = $store['banner'];

        if (!empty($_FILES['logo']['name'])) {
            $r = save_upload($_FILES['logo'], 'stores');
            if ($r['ok']) $logoPath = $r['path'];
            else flash_set('flash', 'โลโก้: ' . $r['error'], 'danger');
        }
        if (!empty($_FILES['banner']['name'])) {
            $r = save_upload($_FILES['banner'], 'stores');
            if ($r['ok']) $bannerPath = $r['path'];
            else flash_set('flash', 'แบนเนอร์: ' . $r['error'], 'danger');
        }

        $pdo->prepare('UPDATE member_stores SET store_name=?, description=?, contact_info=?, logo=?, banner=? WHERE id=?')
            ->execute([$name, $desc, $contact, $logoPath, $bannerPath, (int)$store['id']]);

        audit_log('store.self_update', 'store', (int)$store['id']);
        flash_set('flash', 'บันทึกข้อมูลร้านแล้ว', 'success');
    }
    redirect(url('member/store_settings.php'));
}

$store = member_store((int)$me['id']); // reload

$pageTitle = 'ตั้งค่าร้าน';
include __DIR__ . '/_layout_top.php';
?>
<h1>ตั้งค่าร้านค้า</h1>

<div class="card">
  <p class="muted">URL ร้าน: <a href="<?= e(url_store($store['store_slug'])) ?>" target="_blank">
    <?= e(url_store($store['store_slug'])) ?>
  </a> (ติดต่อ Admin เพื่อเปลี่ยน slug)</p>

  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>ชื่อร้าน *<input name="store_name" required value="<?= e($store['store_name']) ?>"></label>
    <label>รายละเอียด<textarea name="description" rows="3"><?= e($store['description']) ?></textarea></label>
    <label>ช่องทางติดต่อ<textarea name="contact_info" rows="2"><?= e($store['contact_info']) ?></textarea></label>
    <label>โลโก้ (jpg/png/webp ≤ 2MB)
      <input type="file" name="logo" accept="image/*">
      <?php if ($store['logo']): ?>
        <img src="<?= e(UPLOAD_URL . '/' . $store['logo']) ?>" class="thumb" alt="logo">
      <?php endif; ?>
    </label>
    <label>แบนเนอร์
      <input type="file" name="banner" accept="image/*">
      <?php if ($store['banner']): ?>
        <img src="<?= e(UPLOAD_URL . '/' . $store['banner']) ?>" class="thumb-wide" alt="banner">
      <?php endif; ?>
    </label>
    <button class="btn btn-primary">บันทึก</button>
  </form>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
