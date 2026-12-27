<?php
require_once __DIR__ . '/../../backend/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $_SESSION['cart'] = $_SESSION['cart'] ?? [];

    if ($action === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $st = $pdo->prepare('SELECT id, stock FROM products WHERE id = ? AND status = 1');
        $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p) {
            flash('error', 'រកមិនឃើញផលិតផល');
        } else {
            $newQty = ($_SESSION['cart'][$pid] ?? 0) + $qty;
            if ($newQty > $p['stock']) {
                $newQty = (int)$p['stock'];
                flash('info', 'ចំនួនត្រូវបានកំណត់តាមស្តុកដែលមាន (' . $p['stock'] . ')');
            } else {
                flash('success', 'បានបន្ថែមទៅកន្ត្រករួចរាល់');
            }
            $_SESSION['cart'][$pid] = $newQty;
        }
    } elseif ($action === 'update') {
        foreach ((array)($_POST['qty'] ?? []) as $pid => $q) {
            $pid = (int)$pid; $q = (int)$q;
            if ($q <= 0) { unset($_SESSION['cart'][$pid]); continue; }
            $st = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $st->execute([$pid]);
            $stock = (int)$st->fetchColumn();
            $_SESSION['cart'][$pid] = min($q, $stock);
        }
        flash('success', 'បានកែចំនួនរួចរាល់');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][(int)($_POST['product_id'] ?? 0)]);
        flash('success', 'បានលុបចេញពីកន្ត្រក');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('success', 'បានសម្អាតកន្ត្រក');
    }
    redirect(FRONT_URL . '/cart/cart.php');
}

$pageTitle = 'កន្ត្រកទំនិញ';
require __DIR__ . '/../includes/header.php';
[$items, $total] = getCartItems($pdo);
?>
<h2 class="section-title" style="margin-top:0">🛒 កន្ត្រកទំនិញ</h2>
<?php if (!$items): ?>
    <div class="form-box center">
        <p style="margin-bottom:14px">កន្ត្រករបស់អ្នកទទេ។</p>
        <a class="btn btn-primary" href="<?= FRONT_URL ?>/products.php">ទៅទិញទំនិញ</a>
    </div>
<?php else: ?>
<div class="two-col">
    <div>
        <form method="post" id="cart-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <div class="table-wrap">
                <table>
                    <tr><th>ផលិតផល</th><th>តម្លៃ</th><th>ចំនួន</th><th>សរុប</th><th></th></tr>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td><div style="display:flex;gap:10px;align-items:center">
                            <img class="thumb" src="<?= e(productImage($it['image'])) ?>" alt="">
                            <a href="<?= FRONT_URL ?>/product_detail.php?id=<?= (int)$it['id'] ?>"><?= e($it['name']) ?></a>
                        </div></td>
                        <td><?= money($it['price']) ?></td>
                        <td>
                            <div class="qty-box" data-max="<?= (int)$it['stock'] ?>">
                                <button type="button" data-qty="-1">−</button>
                                <input type="number" name="qty[<?= (int)$it['id'] ?>]" value="<?= (int)$it['qty'] ?>" min="0" max="<?= (int)$it['stock'] ?>">
                                <button type="button" data-qty="1">+</button>
                            </div>
                        </td>
                        <td><b><?= money($it['subtotal']) ?></b></td>
                        <td><button type="submit" form="rm-<?= (int)$it['id'] ?>" class="btn btn-danger btn-sm">លុប</button></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <div style="margin-top:12px;display:flex;gap:10px">
                <button class="btn btn-primary">🔄 កែចំនួន</button>
                <button type="submit" form="clear-form" class="btn">សម្អាតកន្ត្រក</button>
            </div>
        </form>
        <?php foreach ($items as $it): ?>
            <form method="post" id="rm-<?= (int)$it['id'] ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>"></form>
        <?php endforeach; ?>
        <form method="post" id="clear-form"><?= csrf_field() ?><input type="hidden" name="action" value="clear"></form>
    </div>
    <div class="summary">
        <h3 style="margin-bottom:12px">សរុបការបញ្ជាទិញ</h3>
        <div class="row"><span>ចំនួនមុខទំនិញ</span><span><?= count($items) ?></span></div>
        <div class="row total"><span>សរុប</span><span><?= money($total) ?></span></div>
        <a class="btn btn-primary btn-block" style="margin-top:14px" href="<?= FRONT_URL ?>/cart/checkout.php">បន្តទៅបញ្ជាទិញ →</a>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>