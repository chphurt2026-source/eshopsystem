<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (!isLoggedIn()) redirect(FRONT_URL . '/auth/login.php?redirect=' . urlencode(FRONT_URL . '/cart/checkout.php'));

[$items, $total] = getCartItems($pdo);
if (!$items) { flash('error', 'កន្ត្រកទំនិញទទេ'); redirect(FRONT_URL . '/cart/cart.php'); }

$uid = currentUser()['id'];
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$uid]);
$me = $st->fetch();

$errors = [];
$f = ['name' => $me['name'], 'phone' => $me['phone'], 'address' => $me['address'], 'note' => '', 'method' => 'khqr'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['name']    = trim($_POST['name'] ?? '');
    $f['phone']   = trim($_POST['phone'] ?? '');
    $f['address'] = trim($_POST['address'] ?? '');
    $f['note']    = trim($_POST['note'] ?? '');
    $f['method']  = $_POST['payment_method'] ?? '';

    if ($f['name'] === '') $errors[] = 'សូមបញ្ចូលឈ្មោះអ្នកទទួល';
    if (!preg_match('/^[0-9+\s-]{8,15}$/', $f['phone'])) $errors[] = 'លេខទូរស័ព្ទមិនត្រឹមត្រូវ';
    if ($f['address'] === '') $errors[] = 'សូមបញ្ចូលអាសយដ្ឋានដឹកជញ្ជូន';
    if (!in_array($f['method'], ['khqr', 'cod'], true)) $errors[] = 'សូមជ្រើសរើសវិធីបង់ប្រាក់';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $lines = []; $orderTotal = 0;
            foreach ($items as $it) {
                // Lock ជួរ ដើម្បីការពារការទិញលើសស្តុក
                $s = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND status = 1 FOR UPDATE');
                $s->execute([$it['id']]);
                $p = $s->fetch();
                if (!$p || $p['stock'] < $it['qty']) {
                    throw new Exception('ផលិតផល "' . $it['name'] . '" មិនមានស្តុកគ្រប់គ្រាន់');
                }
                $lines[] = [$p, (int)$it['qty']];
                $orderTotal += $p['price'] * $it['qty'];
            }
            $pdo->prepare('INSERT INTO orders (user_id, customer_name, phone, address, note, total, payment_method)
                           VALUES (?,?,?,?,?,?,?)')
                ->execute([$uid, $f['name'], $f['phone'], $f['address'], $f['note'], $orderTotal, $f['method']]);
            $oid = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($lines as [$p, $q]) {
                $ins->execute([$oid, $p['id'], $p['name'], $p['price'], $q]);
                $upd->execute([$q, $p['id']]);
            }
            $pdo->prepare('INSERT INTO payments (order_id, method, amount, status) VALUES (?,?,?,"pending")')
                ->execute([$oid, $f['method'], $orderTotal]);
            $pdo->commit();

            unset($_SESSION['cart']);
            redirect(FRONT_URL . '/cart/order_success.php?id=' . $oid);
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}
$pageTitle = 'បញ្ជាទិញ';
$extraJs = 'checkout.js';
require __DIR__ . '/../includes/header.php';
?>
<h2 class="section-title" style="margin-top:0">📦 បញ្ជាទិញ</h2>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" id="checkout-form" class="two-col">
    <?= csrf_field() ?>
    <div class="form-box">
        <h2>ព័ត៌មានដឹកជញ្ជូន</h2>
        <div class="form-group"><label>ឈ្មោះអ្នកទទួល</label><input type="text" name="name" value="<?= e($f['name']) ?>" required></div>
        <div class="form-group"><label>លេខទូរស័ព្ទ</label><input type="tel" name="phone" value="<?= e($f['phone']) ?>" required></div>
        <div class="form-group"><label>អាសយដ្ឋាន</label><textarea name="address" rows="3" required><?= e($f['address']) ?></textarea></div>
        <div class="form-group"><label>កំណត់ចំណាំ (មិនបង្ខំ)</label><textarea name="note" rows="2"><?= e($f['note']) ?></textarea></div>

        <h2 style="margin-top:20px">វិធីបង់ប្រាក់</h2>
        <label class="pay-option"><input type="radio" name="payment_method" value="khqr" <?= $f['method'] === 'khqr' ? 'checked' : '' ?>> 📱 បង់ប្រាក់តាម KHQR</label>
        <label class="pay-option"><input type="radio" name="payment_method" value="cod" <?= $f['method'] === 'cod' ? 'checked' : '' ?>> 💵 បង់ប្រាក់ពេលទទួលទំនិញ (COD)</label>
        <div class="khqr-box" id="khqr-box">
            <p>ស្កេន KHQR ដើម្បីបង់ប្រាក់ចំនួន <b><?= money($total) ?></b></p>
            <img src="<?= FRONT_URL ?>/images/khqr.png" alt="KHQR">
            <p class="muted">បន្ទាប់ពីបញ្ជាទិញ ក្រុមការងារនឹងផ្ទៀងផ្ទាត់ការទូទាត់របស់អ្នក</p>
        </div>
    </div>
    <div class="summary">
        <h3 style="margin-bottom:12px">ទំនិញរបស់អ្នក</h3>
        <?php foreach ($items as $it): ?>
            <div class="row"><span><?= e($it['name']) ?> × <?= (int)$it['qty'] ?></span><span><?= money($it['subtotal']) ?></span></div>
        <?php endforeach; ?>
        <div class="row total"><span>សរុប</span><span><?= money($total) ?></span></div>
        <button type="submit" class="btn btn-primary btn-block" style="margin-top:14px">✅ បញ្ជាក់ការបញ្ជាទិញ</button>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>