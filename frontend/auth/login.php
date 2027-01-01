<?php
require_once __DIR__ . '/../../backend/config/db.php';

// ការពារកុំឱ្យ Browser ចាំ Cache ចាស់
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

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
        <div class="form-group"><label>អ៊ីមែល</label><input type="email" id="email" name="email" value="<?= e($email) ?>" required></div>
        <div class="form-group"><label>ពាក្យសម្ងាត់</label><input type="password" id="password" name="password" required></div>
        <button class="btn btn-primary btn-block">ចូលគណនី</button>
    </form>
    <p class="center muted" style="margin-top:12px">មិនទាន់មានគណនី? <a href="register.php" style="color:#2563eb">ចុះឈ្មោះ</a></p>

    <!-- ប៊ូតុងចុចបើក/បិទ ប្រអប់គណនីសាកល្បង -->
    <div style="text-align: center; margin-top: 16px;">
        <button type="button" onclick="toggleDemo()" style="background: none; border: none; color: #2563eb; cursor: pointer; font-size: 0.85rem; text-decoration: underline;">
            🔑 មើលគណនីសាកល្បង (Demo)
        </button>
    </div>

    <!-- ប្រអប់គណនីសាកល្បង (លាក់ទុកសិន display: none) -->
    <div id="demoBox" style="display: none; margin-top: 12px; padding: 14px 16px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; color: #1e40af; font-size: 0.85rem;">
        <div style="font-weight: 700; margin-bottom: 10px;">🔑 គណនីសាកល្បង (Demo Accounts)</div>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <span><b>Staff:</b> staff@eshop.com</span>
                <button type="button" class="btn btn-sm btn-primary" onclick="fillDemo('staff@eshop.com', 'password')" style="white-space: nowrap;">ប្រើ Staff</button>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; border-top: 1px solid #dbeafe; padding-top: 8px;">
                <span><b>Customer:</b> customer@eshop.com</span>
                <button type="button" class="btn btn-sm btn-primary" onclick="fillDemo('customer@eshop.com', 'password')" style="white-space: nowrap;">ប្រើ Customer</button>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDemo() {
    var box = document.getElementById('demoBox');
    if (box.style.display === 'none' || box.style.display === '') {
        box.style.display = 'block';
    } else {
        box.style.display = 'none';
    }
}

function fillDemo(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>