<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$stats = [
    'products'  => $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'customers' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'orders'    => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'   => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'revenue'   => $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status = 'paid' AND status <> 'cancelled'")->fetchColumn(),
];
$recent = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 5')->fetchAll();
$low = $pdo->query('SELECT id, name, stock FROM products WHERE stock <= 5 AND status = 1 ORDER BY stock ASC LIMIT 5')->fetchAll();

adminHeader('ផ្ទាំងគ្រប់គ្រង', 'dashboard');
?>
<div class="stats">
    <div class="stat"><small>ផលិតផលសរុប</small><b><?= (int)$stats['products'] ?></b></div>
    <div class="stat"><small>អតិថិជន</small><b><?= (int)$stats['customers'] ?></b></div>
    <div class="stat"><small>ការបញ្ជាទិញ</small><b><?= (int)$stats['orders'] ?></b></div>
    <div class="stat"><small>រង់ចាំដំណើរការ</small><b><?= (int)$stats['pending'] ?></b></div>
    <div class="stat"><small>ចំណូល (បានបង់)</small><b><?= money($stats['revenue']) ?></b></div>
</div>
<div class="grid-2">
    <div class="panel">
        <h2>ការបញ្ជាទិញថ្មីៗ</h2>
        <div class="table-wrap"><table>
            <tr><th>លេខ</th><th>អតិថិជន</th><th>សរុប</th><th>ស្ថានភាព</th></tr>
            <?php foreach ($recent as $o): ?>
            <tr><td><a href="order_detail.php?id=<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?></a></td><td><?= e($o['customer_name']) ?></td><td><?= money($o['total']) ?></td><td><?= statusBadge($o['status']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="4">មិនទាន់មានការបញ្ជាទិញ</td></tr><?php endif; ?>
        </table></div>
    </div>
    <div class="panel">
        <h2>⚠️ ស្តុកជិតអស់</h2>
        <div class="table-wrap"><table>
            <tr><th>ផលិតផល</th><th>ស្តុក</th></tr>
            <?php foreach ($low as $p): ?>
            <tr><td><a href="product_edit.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></td><td><span class="badge badge-red"><?= (int)$p['stock'] ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$low): ?><tr><td colspan="2">ស្តុកគ្រប់គ្រាន់</td></tr><?php endif; ?>
        </table></div>
    </div>
</div>
<?php adminFooter(); ?>