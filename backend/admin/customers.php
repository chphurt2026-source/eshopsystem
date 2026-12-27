<?php
require __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uid = (int)($_POST['id'] ?? 0);
    $role = $_POST['role'] ?? '';
    if ($uid === currentUser()['id']) {
        flash('error', 'មិនអាចប្តូរ role របស់ខ្លួនឯងបានទេ');
    } elseif (in_array($role, ['customer', 'staff', 'admin'], true)) {
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $uid]);
        flash('success', 'បានប្តូរ role');
    }
    redirect('customers.php');
}
$q = trim($_GET['q'] ?? '');
$params = []; $where = '1=1';
if ($q !== '') { $where = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; $params = ["%$q%", "%$q%", "%$q%"]; }
$st = $pdo->prepare("SELECT u.*, COUNT(o.id) AS orders_count, COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total END),0) AS spent
                     FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE $where GROUP BY u.id ORDER BY u.id DESC");
$st->execute($params);
$users = $st->fetchAll();

adminHeader('អតិថិជន', 'customers');
?>
<div class="panel">
    <form class="filters" method="get">
        <input type="text" name="q" placeholder="ឈ្មោះ / អ៊ីមែល / ទូរស័ព្ទ" value="<?= e($q) ?>"><button class="btn">ស្វែងរក</button>
    </form>
    <div class="table-wrap"><table>
        <tr><th>ID</th><th>ឈ្មោះ</th><th>អ៊ីមែល</th><th>ទូរស័ព្ទ</th><th>បញ្ជាទិញ</th><th>បានចំណាយ</th><th>Role</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= (int)$u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td>
            <td><?= (int)$u['orders_count'] ?></td><td><?= money($u['spent']) ?></td>
            <td>
                <form method="post" class="inline">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <select name="role" onchange="this.form.submit()" style="width:auto" <?= (int)$u['id'] === currentUser()['id'] ? 'disabled' : '' ?>>
                        <?php foreach (['customer', 'staff', 'admin'] as $r): ?><option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
                    </select>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php adminFooter(); ?>