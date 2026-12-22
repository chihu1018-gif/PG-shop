<?php
require_once dirname(__DIR__) . '/includes/init.php';
$me = require_member();
$pdo = db();
$store = member_store((int)$me['id']);
if (!$store) die('ไม่พบร้านค้าของคุณ (กรุณาติดต่อ Admin)');

$sid = (int)$store['id'];
$mid = (int)$me['id'];

$stats = [
    'products' => (int)$pdo->query("SELECT COUNT(*) FROM store_products WHERE store_id=$sid AND status='active'")->fetchColumn(),
    'orders'   => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE store_id=$sid")->fetchColumn(),
    'orders_new' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE store_id=$sid AND order_status='new'")->fetchColumn(),
    'sales'    => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE store_id=$sid AND order_status<>'cancelled'")->fetchColumn(),
    'commission_confirmed' => (float)$pdo->query("SELECT COALESCE(SUM(commission_amount),0) FROM commission_records WHERE store_id=$sid AND status='confirmed'")->fetchColumn(),
    'commission_pending'   => (float)$pdo->query("SELECT COALESCE(SUM(commission_amount),0) FROM commission_records WHERE store_id=$sid AND status='pending'")->fetchColumn(),
    'credit' => member_credit_balance($mid),
];

$recent = $pdo->prepare("SELECT * FROM orders WHERE store_id = ? ORDER BY id DESC LIMIT 5");
$recent->execute([$sid]);
$recent = $recent->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/_layout_top.php';
?>
<h1><?= e($store['store_name']) ?></h1>
<p class="muted">
  URL ร้านของคุณ: <a href="<?= e(url_store($store['store_slug'])) ?>" target="_blank">
    <?= e(url_store($store['store_slug'])) ?>
  </a>
</p>

<div class="grid grid-4">
  <div class="card stat"><div class="label">สินค้าในร้าน</div><div class="value"><?= $stats['products'] ?></div></div>
  <div class="card stat"><div class="label">คำสั่งซื้อทั้งหมด</div><div class="value"><?= $stats['orders'] ?></div></div>
  <div class="card stat"><div class="label">ออเดอร์ใหม่</div><div class="value"><?= $stats['orders_new'] ?></div></div>
  <div class="card stat"><div class="label">ยอดขายรวม</div><div class="value">฿<?= money($stats['sales']) ?></div></div>
  <div class="card stat"><div class="label">ผลตอบแทนยืนยันแล้ว</div><div class="value">฿<?= money($stats['commission_confirmed']) ?></div></div>
  <div class="card stat"><div class="label">ผลตอบแทนรอยืนยัน</div><div class="value">฿<?= money($stats['commission_pending']) ?></div></div>
  <div class="card stat"><div class="label">ยอดเงินทดลองรวม</div><div class="value">฿<?= money($stats['credit']) ?></div></div>
</div>

<div class="card">
  <h3>คำสั่งซื้อล่าสุด</h3>
  <?php if (!$recent): ?>
    <p class="empty">ยังไม่มีคำสั่งซื้อ</p>
  <?php else: ?>
  <table class="table">
    <tr><th>Order</th><th>ผู้รับ</th><th>ยอด</th><th>สถานะ</th><th>ชำระ</th><th>วันที่</th></tr>
    <?php foreach ($recent as $o): ?>
    <tr>
      <td><code><?= e($o['order_number']) ?></code></td>
      <td><?= e($o['recipient_name']) ?></td>
      <td>฿<?= money($o['total']) ?></td>
      <td><span class="badge badge-<?= e($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
      <td><span class="badge badge-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
      <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/_layout_bottom.php'; ?>
