<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (!isLoggedIn()) redirect(FRONT_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));

$st = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$st->execute([currentUser()['id']]);
$orders = $st->fetchAll();

$pageTitle = 'ប្រវត្តិការបញ្ជាទិញ';
require __DIR__ . '/../includes/header.php';
?>
<h2 class="section-title" style="margin-top:0">🧾 ប្រវត្តិការបញ្ជាទិញ</h2>
<?php if (!$orders): ?>
    <div class="alert alert-info">អ្នកមិនទាន់មានការបញ្ជាទិញទេ។</div>
<?php else: ?>
<div class="table-wrap"><table>
    <tr><th>លេខ</th><th>កាលបរិច្ឆេទ</th><th>សរុប</th><th>ការទូទាត់</th><th>ស្ថានភាព</th><th></th></tr>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td>#<?= (int)$o['id'] ?></td>
        <td><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
        <td><b><?= money($o['total']) ?></b></td>
        <td><?= payBadge($o['payment_status']) ?></td>
        <td><?= statusBadge($o['status']) ?></td>
        <td><a class="btn btn-sm btn-primary" href="order_detail.php?id=<?= (int)$o['id'] ?>">មើល</a></td>
    </tr>
    <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>