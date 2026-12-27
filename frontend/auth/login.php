<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (isLoggedIn()) redirect(FRONT_URL . '/index.php');

$errors = [];
$email = '';
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
        // អនុញ្ញាតតែ path ក្នុងគេហទំព័រខ្លួនឯង
        if ($redirect !== '' && $redirect[0] === '/' && ($redirect[1] ?? '') !== '/') redirect($redirect);
        if ($user['role'] === 'admin') redirect(BACK_URL . '/admin/dashboard.php');
        if ($user['role'] === 'staff') redirect(BACK_URL . '/staff/dashboard.php');
        redirect(FRONT_URL . '/index.php');
    }
    $errors[] = 'អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ';
}
$pageTitle = 'ចូលគណនី';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-box form-narrow">
    <h2>ចូលគណនី</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <div class="form-group"><label>អ៊ីមែល</label><input type="email" name="email" value="<?= e($email) ?>" required></div>
        <div class="form-group"><label>ពាក្យសម្ងាត់</label><input type="password" name="password" required></div>
        <button class="btn btn-primary btn-block">ចូលគណនី</button>
    </form>
    <p class="center muted" style="margin-top:12px">មិនទាន់មានគណនី? <a href="register.php" style="color:#2563eb">ចុះឈ្មោះ</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>