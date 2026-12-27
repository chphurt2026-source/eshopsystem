<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (!isLoggedIn()) redirect(FRONT_URL . '/auth/login.php');

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$st->execute([$id, currentUser()['id']]);
$o = $st->fetch();
if (!$o) redirect(FRONT_URL . '/cart/my_orders.php');

$pageTitle = 'បញ្ជាទិញជោគជ័យ';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-box form-narrow center">
    <div style="font-size:3.5rem">✅</div>
    <h2>បញ្ជាទិញជោគជ័យ!</h2>
    <p>លេខបញ្ជាទិញរបស់អ្នក: <b>#<?= (int)$o['id'] ?></b></p>
    <p>សរុប: <b><?= money($o['total']) ?></b> — <?= e(methodLabel($o['payment_method'])) ?></p>
    <?php if ($o['payment_method'] === 'khqr' && $o['payment_status'] !== 'paid'): ?>
        <div class="khqr-box">
            <p>សូមស្កេន KHQR ដើម្បីបង់ប្រាក់ <b><?= money($o['total']) ?></b></p>
            <img src="<?= FRONT_URL ?>/images/khqr.png" alt="KHQR">
            <p class="muted">សូមបញ្ជាក់លេខបញ្ជាទិញ #<?= (int)$o['id'] ?> ក្នុងកំណត់ចំណាំការទូទាត់</p>
        </div>
    <?php endif; ?>
    <div style="margin-top:18px;display:flex;gap:10px;justify-content:center">
        <a class="btn btn-primary" href="order_detail.php?id=<?= (int)$o['id'] ?>">មើលព័ត៌មានលម្អិត</a>
        <a class="btn" href="<?= FRONT_URL ?>/products.php">បន្តទិញទំនិញ</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>