<?php
$pageTitle = 'ផលិតផលទាំងអស់';
require __DIR__ . '/includes/header.php';

$cat     = (int)($_GET['category'] ?? 0);
$sort    = $_GET['sort'] ?? 'new';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset  = ($page - 1) * $perPage;

$orderBy = ['new' => 'p.id DESC', 'low' => 'p.price ASC', 'high' => 'p.price DESC', 'name' => 'p.name ASC'][$sort] ?? 'p.id DESC';
$where = 'p.status = 1';
$params = [];
if ($cat) { $where .= ' AND p.category_id = ?'; $params[] = $cat; }

$st = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$st = $pdo->prepare("SELECT p.* FROM products p WHERE $where ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$st->execute($params);
$products = $st->fetchAll();
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
?>
<div class="toolbar">
    <h2 class="section-title" style="margin:0">ផលិតផលទាំងអស់ (<?= $total ?>)</h2>
    <form method="get">
        <?php if ($cat): ?><input type="hidden" name="category" value="<?= $cat ?>"><?php endif; ?>
        <select name="sort" onchange="this.form.submit()">
            <option value="new"  <?= $sort === 'new' ? 'selected' : '' ?>>ថ្មីបំផុត</option>
            <option value="low"  <?= $sort === 'low' ? 'selected' : '' ?>>តម្លៃ ទាប → ខ្ពស់</option>
            <option value="high" <?= $sort === 'high' ? 'selected' : '' ?>>តម្លៃ ខ្ពស់ → ទាប</option>
            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>ឈ្មោះ A-Z</option>
        </select>
    </form>
</div>
<div class="chips">
    <a class="chip <?= !$cat ? 'active' : '' ?>" href="products.php">ទាំងអស់</a>
    <?php foreach ($cats as $c): ?>
        <a class="chip <?= $cat === (int)$c['id'] ? 'active' : '' ?>" href="products.php?category=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$products): ?>
    <div class="alert alert-info">រកមិនឃើញផលិតផលទេ។</div>
<?php else: ?>
    <div class="grid"><?php foreach ($products as $p) productCard($p); ?></div>
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a class="<?= $i === $page ? 'active' : '' ?>" href="?<?= e(http_build_query(['category' => $cat ?: null, 'sort' => $sort, 'page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>