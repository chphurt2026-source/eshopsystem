<?php
require_once __DIR__ . '/../config/db.php';

function requireRole(array $roles = ['admin']) {
    if (!isLoggedIn()) {
        redirect(FRONT_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
    if (!in_array(currentUser()['role'], $roles, true)) {
        http_response_code(403);
        die('អ្នកគ្មានសិទ្ធិចូលទំព័រនេះទេ។ <a href="' . FRONT_URL . '/index.php">ត្រឡប់ក្រោយ</a>');
    }
}

// Upload រូបភាព (JPG/PNG/WEBP, ≤ 2MB) => ត្រឡប់ឈ្មោះឯកសារ ឬ null បើមិនបានជ្រើស
function uploadImage(array $file) {
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new Exception('ការ Upload រូបភាពបរាជ័យ');
    if ($file['size'] > 2 * 1024 * 1024) throw new Exception('រូបភាពត្រូវតូចជាង 2MB');
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) throw new Exception('អនុញ្ញាតតែរូបភាព JPG, PNG, WEBP ប៉ុណ្ណោះ');
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) throw new Exception('មិនអាចរក្សាទុករូបភាពបានទេ');
    return $name;
}
function deleteImage($name) {
    if ($name && is_file(UPLOAD_DIR . $name)) @unlink(UPLOAD_DIR . $name);
}

// Layout: ផ្នែកខាងលើ + Sidebar
function adminHeader($title, $active = '') {
    $u = currentUser();
    $isAdmin = $u['role'] === 'admin';
    $dir = $isAdmin ? 'admin' : 'staff';
    $menu = $isAdmin ? [
        'dashboard'  => ['📊 ផ្ទាំងគ្រប់គ្រង', 'dashboard.php'],
        'products'   => ['📦 ផលិតផល', 'products.php'],
        'categories' => ['🗂️ ប្រភេទ', 'categories.php'],
        'orders'     => ['🧾 ការបញ្ជាទិញ', 'orders.php'],
        'customers'  => ['👥 អតិថិជន', 'customers.php'],
        'payments'   => ['💳 ការទូទាត់', 'payments.php'],
        'reports'    => ['📈 របាយការណ៍', 'reports.php'],
    ] : [
        'dashboard' => ['📊 ផ្ទាំងគ្រប់គ្រង', 'dashboard.php'],
        'orders'    => ['🧾 ការបញ្ជាទិញ', 'orders.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | E-Shop Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BACK_URL ?>/css/admin.css">
</head>
<body>
<aside class="sidebar">
    <div class="side-brand">E-Shop <small><?= $isAdmin ? 'Admin' : 'Staff' ?></small></div>
    <nav>
        <?php foreach ($menu as $key => $m): ?>
            <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= BACK_URL ?>/<?= $dir ?>/<?= $m[1] ?>"><?= $m[0] ?></a>
        <?php endforeach; ?>
        <a href="<?= FRONT_URL ?>/index.php" target="_blank">🌐 មើលហាង</a>
        <a href="<?= FRONT_URL ?>/auth/logout.php">🚪 ចាកចេញ</a>
    </nav>
</aside>
<div class="content">
    <div class="topbar"><h1><?= e($title) ?></h1><span>👤 <?= e($u['name']) ?></span></div>
    <?php showFlash(); ?>
<?php
}

function adminFooter() {
    ?>
</div>
</body>
</html>
<?php
}