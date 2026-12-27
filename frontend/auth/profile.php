<?php
require_once __DIR__ . '/../../backend/config/db.php';
if (!isLoggedIn()) redirect(FRONT_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));

$uid = currentUser()['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $cur  = $_POST['current_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';

    if ($name === '') $errors[] = 'សូមបញ្ចូលឈ្មោះ';
    if (!preg_match('/^[0-9+\s-]{8,15}$/', $phone)) $errors[] = 'លេខទូរស័ព្ទមិនត្រឹមត្រូវ';

    $newHash = null;
    if ($new !== '') {
        $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$uid]);
        if (!password_verify($cur, $st->fetchColumn())) $errors[] = 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ';
        elseif (strlen($new) < 6) $errors[] = 'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច 6 តួអក្សរ';
        else $newHash = password_hash($new, PASSWORD_DEFAULT);
    }
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name=?, phone=?, address=? WHERE id=?')->execute([$name, $phone, $address, $uid]);
        if ($newHash) $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$newHash, $uid]);
        $_SESSION['user']['name'] = $name;
        flash('success', 'រក្សាទុកព័ត៌មានរួចរាល់');
        redirect(FRONT_URL . '/auth/profile.php');
    }
}
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$uid]);
$me = $st->fetch();

$pageTitle = 'ព័ត៌មានគណនី';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-box form-narrow">
    <h2>ព័ត៌មានគណនី</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group"><label>អ៊ីមែល</label><input type="text" value="<?= e($me['email']) ?>" disabled></div>
        <div class="form-group"><label>ឈ្មោះ</label><input type="text" name="name" value="<?= e($me['name']) ?>" required></div>
        <div class="form-group"><label>លេខទូរស័ព្ទ</label><input type="tel" name="phone" value="<?= e($me['phone']) ?>" required></div>
        <div class="form-group"><label>អាសយដ្ឋាន</label><textarea name="address" rows="3"><?= e($me['address']) ?></textarea></div>
        <hr style="margin:16px 0;border:0;border-top:1px solid #e2e8f0">
        <p class="muted" style="margin-bottom:8px">ប្តូរពាក្យសម្ងាត់ (ទុកទទេបើមិនប្តូរ)</p>
        <div class="form-group"><label>ពាក្យសម្ងាត់បច្ចុប្បន្ន</label><input type="password" name="current_password"></div>
        <div class="form-group"><label>ពាក្យសម្ងាត់ថ្មី</label><input type="password" name="new_password"></div>
        <button class="btn btn-primary btn-block">រក្សាទុក</button>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>