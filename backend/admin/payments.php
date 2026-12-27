<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    setPaymentStatus($pdo, (int)($_POST['order_id'] ?? 0), $_POST['to'] ?? '');
    flash('success', 'បានធ្វើបច្ចុប្បន្នភាពការទូទាត់');
    redirect('payments.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}
$status = $_GET['status'] ?? '';
$where = '1=1'; $params = [];
if (in_array($status, ['pending', 'paid'], true)) { $where = 'p.status = ?'; $params[] = $status; }
$st = $pdo->prepare("SELECT p.*, o.customer_name, o.status AS order_status FROM payments p JOIN orders o ON o.id = p.order_id WHERE $where ORDER BY p.id DESC LIMIT 200");
$st->execute($params);
$rows = $st->fetchAll();

adminHeader('ការទូទាត់', 'payments');
?>
<div class="panel">
    <form class="filters" method="get">
        <select name="status" onchange="this.form.submit()">
            <option value="">ទាំងអស់</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>មិនទាន់បង់</option>
            <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>បានបង់</option>
        </select>
    </form>
    <div class="table-wrap"><table>
        <tr><th>បញ្ជាទិញ</th><th>អតិថិជន</th><th>វិធី</th><th>ចំនួន</th><th>ស្ថានភាព</th><th>ថ្ងៃបង់</th><th></th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><a href="order_detail.php?id=<?= (int)$r['order_id'] ?>">#<?= (int)$r['order_id'] ?></a></td>
            <td><?= e($r['customer_name']) ?></td>
            <td><?= $r['method'] === 'khqr' ? 'KHQR' : 'COD' ?></td>
            <td><b><?= money($r['amount']) ?></b></td>
            <td><?= payBadge($r['status'] === 'paid' ? 'paid' : 'unpaid') ?></td>
            <td><?= $r['paid_at'] ? e(date('d/m/Y H:i', strtotime($r['paid_at']))) : '-' ?></td>
            <td>
                <?php if ($r['order_status'] !== 'cancelled'): ?>
                <form method="post" class="inline">
                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$r['order_id'] ?>">
                    <?php if ($r['status'] === 'paid'): ?>
                        <button class="btn btn-sm" name="to" value="unpaid">មិនទាន់បង់</button>
                    <?php else: ?>
                        <button class="btn btn-sm btn-success" name="to" value="paid">✔ បានបង់</button>
                    <?php endif; ?>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7">មិនមានទិន្នន័យ</td></tr><?php endif; ?>
    </table></div>
</div>
<?php adminFooter(); ?>