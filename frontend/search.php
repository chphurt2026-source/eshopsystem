<?php
$pageTitle = 'ស្វែងរក';
require __DIR__ . '/includes/header.php';

$q = trim($_GET['q'] ?? '');
$products = [];
if ($q !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
    $st = $pdo->prepare('SELECT * FROM products WHERE status = 1 AND (name LIKE ? OR description LIKE ?) ORDER BY id DESC LIMIT 48');
    $st->execute([$like, $like]);
    $products = $st->fetchAll();
}
?>
<h2 class="section-title">លទ្ធផលស្វែងរក: "<?= e($q) ?>" (<?= count($products) ?>)</h2>
<?php if ($q === ''): ?>
    <div class="alert alert-info">សូមវាយពាក្យដើម្បីស្វែងរក។</div>
<?php elseif (!$products): ?>
    <div class="alert alert-info">រកមិនឃើញផលិតផលដែលត្រូវនឹង "<?= e($q) ?>" ទេ។</div>
<?php else: ?>
    <div class="grid"><?php foreach ($products as $p) productCard($p); ?></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>