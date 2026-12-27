<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['staff', 'admin']);

$count = fn($s) => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = '$s'")->fetchColumn();
$recent = $pdo->query("SELECT * FROM orders WHERE status IN ('pending','processing','shipped') ORDER BY id DESC LIMIT 10")->fetchAll();

adminHeader('ផ្ទាំងបុគ្គលិក', 'dashboard');
?>
<div class="stats">
    <div class="stat"><small>រង់ចាំ</small><b><?= $count('pending') ?></b></div>
    <div class="stat"><small>កំពុងរៀបចំ</small><b><?= $count('processing') ?></b></div>
    <div class="stat"><small>កំពុងដឹកជញ្ជូន</small><b><?= $count('shipped') ?></b></div>
    <div class="stat"><small>បានបញ្ចប់</small><b><?= $count('completed') ?></b></div>
</div>
<div class="panel">
    <h2>ការបញ្ជាទិញត្រូវដំណើរការ</h2>
    <div class="table-wrap"><table>
        <tr><th>លេខ</th><th>អតិថិជន</th><th>សរុប</th><th>ស្ថានភាព</th><th></th></tr>
        <?php foreach ($recent as $o): ?>
        <tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?></td><td><?= money($o['total']) ?></td><td><?= statusBadge($o['status']) ?></td>
            <td><a class="btn btn-sm btn-primary" href="order_detail.php?id=<?= (int)$o['id'] ?>">មើល</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="5">គ្មានការបញ្ជាទិញត្រូវដំណើរការ</td></tr><?php endif; ?>
    </table></div>
</div>
<?php adminFooter(); ?>