<?php
// frontend/index.php — ទំព័រដើម
$pageTitle = 'ទំព័រដើម';
require __DIR__ . '/includes/header.php';

$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS total
                     FROM categories c ORDER BY c.id')->fetchAll();
$icons = [1 => '📱', 2 => '💻', 3 => '🎧', 4 => '👕'];   // រូបតំណាងតាមលេខប្រភេទ
$latest = $pdo->query('SELECT * FROM products WHERE status = 1 ORDER BY id DESC LIMIT 8')->fetchAll();
?>
<section class="hero" style="background-image:linear-gradient(135deg,rgba(37,99,235,.85),rgba(124,58,237,.85)),url('<?= FRONT_URL ?>/images/hero.jpg')">
    <h1>សូមស្វាគមន៍មកកាន់ E-Shop 🛍️</h1>
    <p>ទិញទំនិញអនឡាញ ងាយស្រួល លឿន និងមានសុវត្ថិភាព — បង់ប្រាក់តាម KHQR</p>
    <a class="btn btn-light" href="<?= FRONT_URL ?>/products.php">ចាប់ផ្តើមទិញ</a>
</section>

<h2 class="section-title">ប្រភេទផលិតផល</h2>
<div class="cat-grid">
    <?php foreach ($cats as $c): ?>
        <a class="cat-card" href="<?= FRONT_URL ?>/products.php?category=<?= (int)$c['id'] ?>">
            <span class="cat-icon"><?= $icons[$c['id']] ?? '🛒' ?></span>
            <b><?= e($c['name']) ?></b>
            <small><?= (int)$c['total'] ?> ផលិតផល</small>
        </a>
    <?php endforeach; ?>
</div>

<h2 class="section-title">ផលិតផលថ្មីៗ</h2>
<?php if (!$latest): ?>
    <p class="muted">មិនទាន់មានផលិតផលទេ។</p>
<?php else: ?>
    <div class="grid"><?php foreach ($latest as $p) productCard($p); ?></div>
<?php endif; ?>

<?php foreach ($cats as $c): ?>
    <?php
    if (!$c['total']) continue;
    $st = $pdo->prepare('SELECT * FROM products WHERE category_id = ? AND status = 1 ORDER BY id DESC LIMIT 4');
    $st->execute([$c['id']]);
    $items = $st->fetchAll();
    ?>
    <div class="toolbar" style="margin-top:30px">
        <h2 class="section-title" style="margin:0"><?= $icons[$c['id']] ?? '🛒' ?> <?= e($c['name']) ?></h2>
        <a class="btn btn-sm" href="<?= FRONT_URL ?>/products.php?category=<?= (int)$c['id'] ?>">មើលទាំងអស់ →</a>
    </div>
    <div class="grid"><?php foreach ($items as $p) productCard($p); ?></div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>