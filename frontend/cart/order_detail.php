<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (!isLoggedIn()) redirect(FRONT_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$st->execute([$id, currentUser()['id']]);
$o = $st->fetch();
if (!$o) { flash('error', 'រកមិនឃើញការបញ្ជាទិញ'); redirect(FRONT_URL . '/cart/my_orders.php'); }

$st = $pdo->prepare('SELECT i.*, p.image FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE i.order_id = ?');
$st->execute([$id]);
$items = $st->fetchAll();

$pageTitle = 'បញ្ជាទិញ #' . $id;
require __DIR__ . '/../includes/header.php';
?>
<h2 class="section-title" style="margin-top:0">បញ្ជាទិញ #<?= $id ?></h2>
<div class="two-col">
    <div class="table-wrap"><table>
        <tr><th>ផលិតផល</th><th>តម្លៃ</th><th>ចំនួន</th><th>សរុប</th></tr>
        <?php foreach ($items as $it): ?>
        <tr>
            <td><div style="display:flex;gap:10px;align-items:center"><img class="thumb" src="<?= e(productImage($it['image'])) ?>" alt=""><?= e($it['product_name']) ?></div></td>
            <td><?= money($it['price']) ?></td>
            <td><?= (int)$it['quantity'] ?></td>
            <td><b><?= money($it['price'] * $it['quantity']) ?></b></td>
        </tr>
        <?php endforeach; ?>
        <tr><td colspan="3" class="text-right"><b>សរុប</b></td><td><b><?= money($o['total']) ?></b></td></tr>
    </table></div>
    <div class="summary">
        <div class="row"><span>ស្ថានភាព</span><span><?= statusBadge($o['status']) ?></span></div>
        <div class="row"><span>ការទូទាត់</span><span><?= payBadge($o['payment_status']) ?></span></div>
        <div class="row"><span>វិធីបង់ប្រាក់</span><span><?= e(methodLabel($o['payment_method'])) ?></span></div>
        <div class="row"><span>កាលបរិច្ឆេទ</span><span><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></span></div>
        <hr style="margin:10px 0;border:0;border-top:1px solid #e2e8f0">
        <p><b><?= e($o['customer_name']) ?></b></p>
        <p><?= e($o['phone']) ?></p>
        <p><?= nl2br(e($o['address'])) ?></p>
        <?php if ($o['note']): ?><p class="muted">កំណត់ចំណាំ: <?= e($o['note']) ?></p><?php endif; ?>
        <?php if ($o['payment_method'] === 'khqr' && $o['payment_status'] !== 'paid' && $o['status'] !== 'cancelled'): ?>
            <div class="khqr-box"><p>ស្កេនដើម្បីបង់ប្រាក់</p><img src="<?= FRONT_URL ?>/images/khqr.png" alt="KHQR"></div>
        <?php endif; ?>
        <a class="btn btn-block" style="margin-top:12px" href="my_orders.php">← ត្រឡប់ក្រោយ</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>