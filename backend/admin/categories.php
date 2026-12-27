<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'add' && $name !== '') {
        $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        flash('success', 'បានបន្ថែមប្រភេទ');
    } elseif ($action === 'edit' && $name !== '') {
        $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
        flash('success', 'បានកែប្រែប្រភេទ');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        flash('success', 'បានលុបប្រភេទ (ផលិតផលក្នុងប្រភេទនេះនឹងគ្មានប្រភេទ)');
    } else {
        flash('error', 'សូមបញ្ចូលឈ្មោះប្រភេទ');
    }
    redirect('categories.php');
}
$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total FROM categories c ORDER BY c.name')->fetchAll();

adminHeader('ប្រភេទផលិតផល', 'categories');
?>
<div class="grid-2">
    <div class="panel">
        <h2>បន្ថែមប្រភេទថ្មី</h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <div class="form-group"><input type="text" name="name" placeholder="ឈ្មោះប្រភេទ" required></div>
            <button class="btn btn-primary">+ បន្ថែម</button>
        </form>
    </div>
    <div class="panel">
        <h2>បញ្ជីប្រភេទ</h2>
        <div class="table-wrap"><table>
            <tr><th>ឈ្មោះ</th><th>ផលិតផល</th><th></th></tr>
            <?php foreach ($cats as $c): ?>
            <tr>
                <td>
                    <form method="post" class="inline" style="display:flex;gap:6px">
                        <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <input type="text" name="name" value="<?= e($c['name']) ?>" required>
                        <button class="btn btn-sm btn-primary">រក្សា</button>
                    </form>
                </td>
                <td><?= (int)$c['total'] ?></td>
                <td>
                    <form method="post" class="inline" onsubmit="return confirm('លុបប្រភេទនេះ?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn btn-sm btn-danger">លុប</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table></div>
    </div>
</div>
<?php adminFooter(); ?>