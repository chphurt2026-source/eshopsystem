<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)$_POST['id'];
    $st = $pdo->prepare('SELECT image FROM products WHERE id = ?');
    $st->execute([$id]);
    $img = $st->fetchColumn();
    try {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        deleteImage($img);
        flash('success', 'បានលុបផលិតផល');
    } catch (PDOException $ex) {
        // មានប្រវត្តិបញ្ជាទិញ => មិនអាចលុប ដូច្នេះលាក់វិញ
        $pdo->prepare('UPDATE products SET status = 0 WHERE id = ?')->execute([$id]);
        flash('info', 'ផលិតផលមានប្រវត្តិបញ្ជាទិញ មិនអាចលុបបាន ដូច្នេះបានលាក់វាវិញ');
    }
    redirect('products.php');
}

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['category'] ?? 0);
$where = '1=1'; $params = [];
if ($q !== '') { $where .= ' AND p.name LIKE ?'; $params[] = "%$q%"; }
if ($cat) { $where .= ' AND p.category_id = ?'; $params[] = $cat; }
$st = $pdo->prepare("SELECT p.*, c.name AS cname FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $where ORDER BY p.id DESC");
$st->execute($params);
$products = $st->fetchAll();
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

adminHeader('ផលិតផល', 'products');
?>
<div class="panel">
    <form class="filters" method="get">
        <input type="text" name="q" placeholder="ស្វែងរកឈ្មោះ..." value="<?= e($q) ?>">
        <select name="category"><option value="0">ប្រភេទទាំងអស់</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn">ស្វែងរក</button>
        <a class="btn btn-primary" href="product_add.php" style="margin-left:auto">+ បន្ថែមផលិតផល</a>
    </form>
    <div class="table-wrap"><table>
        <tr><th>រូប</th><th>ឈ្មោះ</th><th>ប្រភេទ</th><th>តម្លៃ</th><th>ស្តុក</th><th>ស្ថានភាព</th><th></th></tr>
        <?php foreach ($products as $p): ?>
        <tr>
            <td><img class="thumb" src="<?= e(productImage($p['image'])) ?>" alt=""></td>
            <td><?= e($p['name']) ?></td>
            <td><?= e($p['cname'] ?? '-') ?></td>
            <td><?= money($p['price']) ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <td><?= $p['status'] ? '<span class="badge badge-green">បង្ហាញ</span>' : '<span class="badge badge-gray">លាក់</span>' ?></td>
            <td>
                <a class="btn btn-sm btn-primary" href="product_edit.php?id=<?= (int)$p['id'] ?>">កែ</a>
                <form class="inline" method="post" onsubmit="return confirm('លុបផលិតផលនេះ?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button class="btn btn-sm btn-danger">លុប</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="7">មិនមានផលិតផល</td></tr><?php endif; ?>
    </table></div>
</div>
<?php adminFooter(); ?>