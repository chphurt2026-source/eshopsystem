<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$errors = [];
$f = ['name' => '', 'category_id' => 0, 'price' => '', 'stock' => '0', 'description' => '', 'status' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f['name'] = trim($_POST['name'] ?? '');
    $f['category_id'] = (int)($_POST['category_id'] ?? 0);
    $f['price'] = $_POST['price'] ?? '';
    $f['stock'] = $_POST['stock'] ?? '0';
    $f['description'] = trim($_POST['description'] ?? '');
    $f['status'] = isset($_POST['status']) ? 1 : 0;

    if ($f['name'] === '') $errors[] = 'សូមបញ្ចូលឈ្មោះផលិតផល';
    if (!is_numeric($f['price']) || $f['price'] < 0) $errors[] = 'តម្លៃមិនត្រឹមត្រូវ';
    if (!ctype_digit((string)$f['stock'])) $errors[] = 'ស្តុកត្រូវជាចំនួនគត់';

    $img = null;
    if (!$errors) {
        try { $img = uploadImage($_FILES['image'] ?? []); } catch (Exception $ex) { $errors[] = $ex->getMessage(); }
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO products (category_id, name, description, price, stock, image, status) VALUES (?,?,?,?,?,?,?)')
            ->execute([$f['category_id'] ?: null, $f['name'], $f['description'], $f['price'], $f['stock'], $img, $f['status']]);
        flash('success', 'បានបន្ថែមផលិតផលរួចរាល់');
        redirect('products.php');
    }
}
$cats = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
adminHeader('បន្ថែមផលិតផល', 'products');
?>
<div class="panel" style="max-width:720px">
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group"><label>ឈ្មោះផលិតផល</label><input type="text" name="name" value="<?= e($f['name']) ?>" required></div>
        <div class="form-row">
            <div class="form-group"><label>ប្រភេទ</label>
                <select name="category_id"><option value="0">-- គ្មាន --</option>
                    <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label>តម្លៃ ($)</label><input type="number" step="0.01" min="0" name="price" value="<?= e($f['price']) ?>" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>ស្តុក</label><input type="number" min="0" name="stock" value="<?= e($f['stock']) ?>" required></div>
            <div class="form-group"><label>រូបភាព (JPG/PNG/WEBP ≤ 2MB)</label><input type="file" name="image" accept="image/*"></div>
        </div>
        <div class="form-group"><label>ការពិពណ៌នា</label><textarea name="description" rows="4"><?= e($f['description']) ?></textarea></div>
        <div class="form-group"><label style="display:inline-flex;gap:8px;align-items:center"><input type="checkbox" name="status" <?= $f['status'] ? 'checked' : '' ?>> បង្ហាញលើហាង</label></div>
        <button class="btn btn-primary">រក្សាទុក</button>
        <a class="btn" href="products.php">បោះបង់</a>
    </form>
</div>
<?php adminFooter(); ?>