<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = '1=1'; $params = [];
if (in_array($status, ['pending', 'processing', 'shipped', 'completed', 'cancelled'], true)) { $where .= ' AND status = ?'; $params[] = $status; }
if ($q !== '') {
    $where .= ' AND (id = ? OR customer_name LIKE ? OR phone LIKE ?)';
    $params[] = (int)ltrim($q, '#'); $params[] = "%$q%"; $params[] = "%$q%";
}
$st = $pdo->prepare("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 200");
$st->execute($params);
$orders = $st->fetchAll();

adminHeader('ការបញ្ជាទិញ', 'orders');
?>
<div class="panel">
    <form class="filters" method="get">
        <input type="text" name="q" placeholder="លេខ / ឈ្មោះ / ទូរស័ព្ទ" value="<?= e($q) ?>">
        <select name="status" onchange="this.form.submit()">
            <option value="">ស្ថានភាពទាំងអស់</option>
            <?php foreach (['pending', 'processing', 'shipped', 'completed', 'cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">ស្វែងរក</button>
    </form>
    <div class="table-wrap"><table>
        <tr><th>លេខ</th><th>អតិថិជន</th><th>ទូរស័ព្ទ</th><th>សរុប</th><th>បង់ប្រាក់</th><th>ស្ថានភាព</th><th>កាលបរិច្ឆេទ</th><th></th></tr>
        <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['phone']) ?></td>
            <td><b><?= money($o['total']) ?></b></td><td><?= payBadge($o['payment_status']) ?></td><td><?= statusBadge($o['status']) ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
            <td><a class="btn btn-sm btn-primary" href="order_detail.php?id=<?= (int)$o['id'] ?>">មើល</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td colspan="8">មិនមានទិន្នន័យ</td></tr><?php endif; ?>
    </table></div>
</div>
<?php adminFooter(); ?>