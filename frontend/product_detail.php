<?php
$pageTitle = 'ព័ត៌មានផលិតផល';
require __DIR__ . '/includes/header.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.status = 1');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    echo '<div class="alert alert-error">រកមិនឃើញផលិតផលនេះទេ។</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $p['name'];

$related = [];
if ($p['category_id']) {
    $st = $pdo->prepare('SELECT * FROM products WHERE category_id = ? AND id <> ? AND status = 1 ORDER BY RAND() LIMIT 4');
    $st->execute([$p['category_id'], $id]);
    $related = $st->fetchAll();
}
?>
<div class="detail">
    <img src="<?= e(productImage($p['image'])) ?>" alt="<?= e($p['name']) ?>">
    <div>
        <h1><?= e($p['name']) ?></h1>
        <p class="muted">ប្រភេទ: <?= e($p['category_name'] ?? 'មិនមាន') ?></p>
        <div class="price" style="font-size:1.8rem;margin:10px 0"><?= money($p['price']) ?></div>
        <p style="margin-bottom:14px"><?= nl2br(e($p['description'])) ?></p>
        <p style="margin-bottom:14px">ស្តុក:
            <?php if ($p['stock'] > 0): ?><span class="badge badge-green">នៅសល់ <?= (int)$p['stock'] ?></span>
            <?php else: ?><span class="badge badge-red">អស់ស្តុក</span><?php endif; ?>
        </p>
        <?php if ($p['stock'] > 0): ?>
        <form method="post" action="<?= FRONT_URL ?>/cart/cart.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <div class="qty-box" data-max="<?= (int)$p['stock'] ?>">
                <button type="button" data-qty="-1">−</button>
                <input type="number" name="qty" value="1" min="1" max="<?= (int)$p['stock'] ?>">
                <button type="button" data-qty="1">+</button>
            </div>
            <button class="btn btn-primary" style="margin-left:10px">🛒 បន្ថែមទៅកន្ត្រក</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php if ($related): ?>
    <h2 class="section-title">ផលិតផលស្រដៀងគ្នា</h2>
    <div class="grid"><?php foreach ($related as $r) productCard($r); ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>