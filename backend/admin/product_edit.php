<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { flash('error', 'រកមិនឃើញផលិតផល'); redirect('products.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $cat  = (int)($_POST['category_id'] ?? 0);
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $desc = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;

    if ($name === '') $errors[] = 'សូមបញ្ចូលឈ្មោះផលិតផល';
    if (!is_numeric($price) || $price < 0) $errors[] = 'តម្លៃមិនត្រឹមត្រូវ';
    if (!ctype_digit((string)$stock)) $errors[] = 'ស្តុកត្រូវជាចំនួនគត់';

    $img = null;
    if (!$errors) {
        try { $img = uploadImage($_FILES['image'] ?? []); } catch (Exception $ex) { $errors[] = $ex->getMessage(); }
    }
    if (!$errors) {
        $pdo->prepare('UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, status=?, image=COALESCE(?, image) WHERE id=?')
            ->execute([$cat ?: null, $name, $desc, $price, $stock, $status, $img, $id]);
        if ($img) deleteImage($p['image']);
        flash('success', 'បានកែប្រែផលិតផលរួចរាល់');
        redirect('products.php');
    }
    $p = array_merge($p, ['name' => $name, 'category_id' => $cat, 'price' => $price, 'stock' => $stock, 'description' => $desc, 'status' => $status]);
}
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
adminHeader('កែប្រែផលិតផល', 'products');
?>
<div class="panel" style="max-width:720px">
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group"><label>ឈ្មោះផលិតផល</label><input type="text" name="name" value="<?= e($p['name']) ?>" required></div>
        <div class="form-row">
            <div class="form-group"><label>ប្រភេទ</label>
                <select name="category_id"><option value="0">-- គ្មាន --</option>
                    <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$p['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label>តម្លៃ ($)</label><input type="number" step="0.01" min="0" name="price" value="<?= e($p['price']) ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>ស្តុក</label><input type="number" min="0" name="stock" value="<?= e($p['stock']) ?>" required></div>
            <div class="form-group"><label>ប្តូររូបភាព (ទុកទទេបើមិនប្តូរ)</label><input type="file" name="image" accept="image/*"></div>
        </div>
        <?php if ($p['image']): ?><p style="margin-bottom:12px"><img class="thumb" style="width:90px;height:90px" src="<?= e(productImage($p['image'])) ?>" alt=""></p><?php endif; ?>
        <div class="form-group"><label>ការពិពណ៌នា</label><textarea name="description" rows="4"><?= e($p['description']) ?></textarea></div>
        <div class="form-group"><label style="display:inline-flex;gap:8px;align-items:center"><input type="checkbox" name="status" <?= $p['status'] ? 'checked' : '' ?>> បង្ហាញលើហាង</label></div>
        <button class="btn btn-primary">រក្សាទុក</button>
        <a class="btn" href="products.php">បោះបង់</a>
    </form>
</div>
<?php adminFooter(); ?>