<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
$p = [$from . ' 00:00:00', $to . ' 23:59:59'];

// សង្ខេប (មិនរាប់ការបញ្ជាទិញដែលលុបចោល)
$st = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(total),0) s,
        COALESCE(SUM(CASE WHEN payment_status='paid' THEN total END),0) paid
        FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ?");
$st->execute($p);
$sum = $st->fetch();

$st = $pdo->prepare("SELECT DATE(created_at) d, COUNT(*) c, SUM(total) s FROM orders
        WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d DESC");
$st->execute($p);
$daily = $st->fetchAll();

$st = $pdo->prepare("SELECT i.product_name, SUM(i.quantity) qty, SUM(i.quantity * i.price) amount
        FROM order_items i JOIN orders o ON o.id = i.order_id
        WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?
        GROUP BY i.product_id, i.product_name ORDER BY qty DESC LIMIT 10");
$st->execute($p);
$top = $st->fetchAll();

$st = $pdo->prepare("SELECT payment_method m, COUNT(*) c, SUM(total) s FROM orders
        WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ? GROUP BY payment_method");
$st->execute($p);
$methods = $st->fetchAll();

adminHeader('របាយការណ៍', 'reports');
?>
<form class="filters" method="get">
    <label style="margin:0">ពី</label><input type="date" name="from" value="<?= e($from) ?>">
    <label style="margin:0">ដល់</label><input type="date" name="to" value="<?= e($to) ?>">
    <button class="btn btn-primary">មើលរបាយការណ៍</button>
    <button type="button" class="btn" onclick="window.print()">🖨️ បោះពុម្ព</button>
</form>
<div class="stats">
    <div class="stat"><small>ចំនួនបញ្ជាទិញ</small><b><?= (int)$sum['c'] ?></b></div>
    <div class="stat"><small>ការលក់សរុប</small><b><?= money($sum['s']) ?></b></div>
    <div class="stat"><small>បានទទួលប្រាក់</small><b><?= money($sum['paid']) ?></b></div>
</div>
<div class="grid-2">
    <div class="panel"><h2>ការលក់តាមថ្ងៃ</h2>
        <div class="table-wrap"><table>
            <tr><th>ថ្ងៃ</th><th>បញ្ជាទិញ</th><th>ចំនួនទឹកប្រាក់</th></tr>
            <?php foreach ($daily as $d): ?><tr><td><?= e(date('d/m/Y', strtotime($d['d']))) ?></td><td><?= (int)$d['c'] ?></td><td><?= money($d['s']) ?></td></tr><?php endforeach; ?>
            <?php if (!$daily): ?><tr><td colspan="3">មិនមានទិន្នន័យ</td></tr><?php endif; ?>
        </table></div>
    </div>
    <div>
        <div class="panel"><h2>ផលិតផលលក់ដាច់ (Top 10)</h2>
            <div class="table-wrap"><table>
                <tr><th>ផលិតផល</th><th>ចំនួន</th><th>ទឹកប្រាក់</th></tr>
                <?php foreach ($top as $t): ?><tr><td><?= e($t['product_name']) ?></td><td><?= (int)$t['qty'] ?></td><td><?= money($t['amount']) ?></td></tr><?php endforeach; ?>
                <?php if (!$top): ?><tr><td colspan="3">មិនមានទិន្នន័យ</td></tr><?php endif; ?>
            </table></div>
        </div>
        <div class="panel"><h2>តាមវិធីបង់ប្រាក់</h2>
            <div class="table-wrap"><table>
                <tr><th>វិធី</th><th>បញ្ជាទិញ</th><th>ទឹកប្រាក់</th></tr>
                <?php foreach ($methods as $m): ?><tr><td><?= $m['m'] === 'khqr' ? 'KHQR' : 'COD' ?></td><td><?= (int)$m['c'] ?></td><td><?= money($m['s']) ?></td></tr><?php endforeach; ?>
            </table></div>
        </div>
    </div>
</div>
<?php adminFooter(); ?>