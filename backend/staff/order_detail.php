<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['staff', 'admin']);

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (updateOrderStatus($pdo, $id, $_POST['status'] ?? '')) flash('success', 'បានប្តូរស្ថានភាព');
    else flash('error', 'មិនអាចប្តូរស្ថានភាពបាន');
    redirect('order_detail.php?id=' . $id);
}
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$st->execute([$id]);
$o = $st->fetch();
if (!$o) { flash('error', 'រកមិនឃើញការបញ្ជាទិញ'); redirect('orders.php'); }
$st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$st->execute([$id]);
$items = $st->fetchAll();

adminHeader('បញ្ជាទិញ #' . $id, 'orders');
?>
<div class="grid-2">
    <div class="panel"><h2>ទំនិញ</h2>
        <div class="table-wrap"><table>
            <tr><th>ផលិតផល</th><th>ចំនួន</th><th>សរុប</th></tr>
            <?php foreach ($items as $it): ?><tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price'] * $it['quantity']) ?></td></tr><?php endforeach; ?>
            <tr><td colspan="2" class="text-right"><b>សរុប</b></td><td><b><?= money($o['total']) ?></b></td></tr>
        </table></div>
    </div>
    <div>
        <div class="panel"><h2>ព័ត៌មានដឹកជញ្ជូន</h2>
            <p><b><?= e($o['customer_name']) ?></b></p><p>📞 <?= e($o['phone']) ?></p><p>📍 <?= nl2br(e($o['address'])) ?></p>
            <?php if ($o['note']): ?><p>📝 <?= e($o['note']) ?></p><?php endif; ?>
            <p style="margin-top:8px">ការទូទាត់: <?= payBadge($o['payment_status']) ?> (<?= e(methodLabel($o['payment_method'])) ?>)</p>
        </div>
        <div class="panel"><h2>ស្ថានភាព: <?= statusBadge($o['status']) ?></h2>
            <form method="post" class="filters">
                <?= csrf_field() ?>
                <select name="status">
                    <?php foreach (['pending', 'processing', 'shipped', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary">ប្តូរ</button>
            </form>
        </div>
        <a class="btn" href="orders.php">← ត្រឡប់ក្រោយ</a>
    </div>
</div>
<?php adminFooter(); ?>