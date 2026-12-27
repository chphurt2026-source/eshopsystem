<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (isLoggedIn()) redirect(FRONT_URL . '/index.php');

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($old['name'] === '') $errors[] = 'សូមបញ្ចូលឈ្មោះ';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'អ៊ីមែលមិនត្រឹមត្រូវ';
    if (!preg_match('/^[0-9+\s-]{8,15}$/', $old['phone'])) $errors[] = 'លេខទូរស័ព្ទមិនត្រឹមត្រូវ';
    if (strlen($pass) < 6) $errors[] = 'ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច 6 តួអក្សរ';
    if ($pass !== $pass2) $errors[] = 'ពាក្យសម្ងាត់ផ្ទៀងផ្ទាត់មិនដូចគ្នា';

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) $errors[] = 'អ៊ីមែលនេះត្រូវបានប្រើរួចហើយ';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,"customer")')
            ->execute([$old['name'], $old['email'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT)]);
        flash('success', 'ចុះឈ្មោះជោគជ័យ! សូមចូលគណនី។');
        redirect(FRONT_URL . '/auth/login.php');
    }
}
$pageTitle = 'ចុះឈ្មោះ';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-box form-narrow">
    <h2>ចុះឈ្មោះគណនី</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label>ឈ្មោះពេញ</label><input type="text" name="name" value="<?= e($old['name']) ?>" required></div>
        <div class="form-group"><label>អ៊ីមែល</label><input type="email" name="email" value="<?= e($old['email']) ?>" required></div>
        <div class="form-group"><label>លេខទូរស័ព្ទ</label><input type="tel" name="phone" value="<?= e($old['phone']) ?>" required></div>
        <div class="form-group"><label>ពាក្យសម្ងាត់</label><input type="password" name="password" required></div>
        <div class="form-group"><label>បញ្ជាក់ពាក្យសម្ងាត់</label><input type="password" name="password2" required></div>
        <button class="btn btn-primary btn-block">ចុះឈ្មោះ</button>
    </form>
    <p class="center muted" style="margin-top:12px">មានគណនីរួចហើយ? <a href="login.php" style="color:#2563eb">ចូលគណនី</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>