<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['status'])) {
        if (updateOrderStatus($pdo, $id, $_POST['status'])) flash('success', 'បានប្តូរស្ថានភាពការបញ្ជាទិញ');
        else flash('error', 'មិនអាចប្តូរស្ថានភាពបាន (ការបញ្ជាទិញដែលលុបចោលមិនអាចកែបានទេ)');
    }
    if (isset($_POST['payment_status'])) {
        setPaymentStatus($pdo, $id, $_POST['payment_status']);
        flash('success', 'បានប្តូរស្ថានភាពការទូទាត់');
    }
    redirect('order_detail.php?id=' . $id);
}

$st = $pdo->prepare('SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?');
$st->execute([$id]);
$o = $st->fetch();
if (!$o) { flash('error', 'រកមិនឃើញការបញ្ជាទិញ'); redirect('orders.php'); }
$st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$st->execute([$id]);
$items = $st->fetchAll();

adminHeader('បញ្ជាទិញ #' . $id, 'orders');
?>
<div class="grid-2">
    <div class="panel">
        <h2>ទំនិញ</h2>
        <div class="table-wrap"><table>
            <tr><th>ផលិតផល</th><th>តម្លៃ</th><th>ចំនួន</th><th>សរុប</th></tr>
            <?php foreach ($items as $it): ?>
            <tr><td><?= e($it['product_name']) ?></td><td><?= money($it['price']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price'] * $it['quantity']) ?></td></tr>
            <?php endforeach; ?>
            <tr><td colspan="3" class="text-right"><b>សរុប</b></td><td><b><?= money($o['total']) ?></b></td></tr>
        </table></div>
    </div>
    <div>
        <div class="panel">
            <h2>អតិថិជន</h2>
            <p><b><?= e($o['customer_name']) ?></b> (<?= e($o['email']) ?>)</p>
            <p>📞 <?= e($o['phone']) ?></p>
            <p>📍 <?= nl2br(e($o['address'])) ?></p>
            <?php if ($o['note']): ?><p>📝 <?= e($o['note']) ?></p><?php endif; ?>
            <p style="margin-top:8px">វិធីបង់ប្រាក់: <b><?= e(methodLabel($o['payment_method'])) ?></b></p>
        </div>
        <div class="panel">
            <h2>ស្ថានភាពការបញ្ជាទិញ: <?= statusBadge($o['status']) ?></h2>
            <form method="post" class="filters">
                <?= csrf_field() ?>
                <select name="status">
                    <?php foreach (['pending', 'processing', 'shipped', 'completed', 'cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary">ប្តូរ</button>
            </form>
            <p class="no-print" style="font-size:.85rem;color:#64748b">បើជ្រើស "បានលុបចោល" ស្តុកនឹងត្រូវប្រគល់មកវិញ។</p>
        </div>
        <div class="panel">
            <h2>ការទូទាត់: <?= payBadge($o['payment_status']) ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <?php if ($o['payment_status'] === 'paid'): ?>
                    <button class="btn" name="payment_status" value="unpaid">កំណត់ជា "មិនទាន់បង់"</button>
                <?php else: ?>
                    <button class="btn btn-success" name="payment_status" value="paid">✔ បញ្ជាក់ថាបានបង់ប្រាក់</button>
                <?php endif; ?>
            </form>
        </div>
        <a class="btn" href="orders.php">← ត្រឡប់ក្រោយ</a>
    </div>
</div>
<?php adminFooter(); ?>