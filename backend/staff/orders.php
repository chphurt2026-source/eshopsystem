<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['staff', 'admin']);

$status = $_GET['status'] ?? '';
$where = '1=1'; $params = [];
if (in_array($status, ['pending', 'processing', 'shipped', 'completed', 'cancelled'], true)) { $where = 'status = ?'; $params[] = $status; }
$st = $pdo->prepare("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 200");
$st->execute($params);
$orders = $st->fetchAll();

adminHeader('ការបញ្ជាទិញ', 'orders');
?>
<div class="panel">
    <form class="filters" method="get">
        <select name="status" onchange="this.form.submit()">
            <option value="">ស្ថានភាពទាំងអស់</option>
            <?php foreach (['pending', 'processing', 'shipped', 'completed', 'cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <div class="table-wrap"><table>
        <tr><th>លេខ</th><th>អតិថិជន</th><th>ទូរស័ព្ទ</th><th>សរុប</th><th>បង់ប្រាក់</th><th>ស្ថានភាព</th><th></th></tr>
        <?php foreach ($orders as $o): ?>
        <tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['phone']) ?></td><td><?= money($o['total']) ?></td>
            <td><?= payBadge($o['payment_status']) ?></td><td><?= statusBadge($o['status']) ?></td>
            <td><a class="btn btn-sm btn-primary" href="order_detail.php?id=<?= (int)$o['id'] ?>">មើល</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="7">មិនមានទិន្នន័យ</td></tr><?php endif; ?>
    </table></div>
</div>
<?php adminFooter(); ?>