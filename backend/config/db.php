<?php
// ការកំណត់ការតភ្ជាប់ទិន្នន័យ + បង្កើត Database ស្វ័យប្រវត្តិ + អនុគមន៍ជំនួយ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'eshop_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('BASE_URL', '/eshopsystem');
define('FRONT_URL', BASE_URL . '/frontend');
define('BACK_URL', BASE_URL . '/backend');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/products/');
define('UPLOAD_URL', BACK_URL . '/uploads/products/');

function dbConnect($withDb = true) {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT
         . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

// បង្កើត table + ទិន្នន័យគំរូ (ដំណើរការតែពេលមិនទាន់មាន table)
function installTables(PDO $pdo) {
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            phone VARCHAR(30) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT DEFAULT NULL,
            name VARCHAR(200) NOT NULL,
            description TEXT,
            price DECIMAL(10,2) NOT NULL DEFAULT 0,
            stock INT NOT NULL DEFAULT 0,
            image VARCHAR(255) DEFAULT NULL,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
            INDEX idx_products_status (status)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            customer_name VARCHAR(100) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            address TEXT NOT NULL,
            note TEXT DEFAULT NULL,
            total DECIMAL(10,2) NOT NULL,
            payment_method ENUM('khqr','cod') NOT NULL,
            payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
            status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            product_name VARCHAR(200) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id)
        ) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            method ENUM('khqr','cod') NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
            paid_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
    ];
    foreach ($tables as $sql) $pdo->exec($sql);

    // ទិន្នន័យគំរូ (ពាក្យសម្ងាត់ admin/staff = password)
    $hash = password_hash('password', PASSWORD_DEFAULT);
    $u = $pdo->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,?)');
    $u->execute(['Administrator', 'admin@eshop.com', '012345678', $hash, 'admin']);
    $u->execute(['Staff', 'staff@eshop.com', '098765432', $hash, 'staff']);

    $c = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
    foreach (['ទូរស័ព្ទ', 'កុំព្យូទ័រ', 'គ្រឿងបន្លាស់', 'សំលៀកបំពាក់'] as $n) $c->execute([$n]);

    $p = $pdo->prepare('INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?,?,?,?,?,?)');
    $rows = [
        [1, 'Smartphone X1', 'ទូរស័ព្ទឆ្លាតវៃ អេក្រង់ធំ ថ្មប្រើបានយូរ', 299.00, 20],
        [1, 'Smartphone Lite', 'ទូរស័ព្ទតម្លៃសមរម្យ សម្រាប់ប្រើប្រាស់ប្រចាំថ្ងៃ', 149.00, 35],
        [2, 'Laptop Pro 14', 'កុំព្យូទ័រយួរដៃ 16GB RAM / 512GB SSD', 799.00, 10],
        [2, 'Laptop Student', 'កុំព្យូទ័រយួរដៃសម្រាប់និស្សិត', 450.00, 15],
        [3, 'Wireless Mouse', 'កណ្តុរឥតខ្សែ', 9.50, 100],
        [3, 'Mechanical Keyboard', 'ក្តារចុចមេកានិច', 39.90, 40],
        [3, 'USB-C Charger 65W', 'ឆាតរហ័ស 65W', 19.00, 60],
        [4, 'T-Shirt Basic', 'អាវយឺតកប្បាស 100%', 8.00, 80],
    ];
    foreach ($rows as $i => $r) {
        $img = 'p' . ($i + 1) . '.png';
        $r[] = file_exists(UPLOAD_DIR . $img) ? $img : null;
        $p->execute($r);
    }
}

try {
    try {
        $pdo = dbConnect();
    } catch (PDOException $ex) {
        // 1049 = មិនទាន់មាន Database => បង្កើតស្វ័យប្រវត្តិ
        if ((int)($ex->errorInfo[1] ?? 0) !== 1049) throw $ex;
        dbConnect(false)->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = dbConnect();
    }
    // បើ Database មាន តែគ្មាន table => បង្កើត table
    if (!$pdo->query("SHOW TABLES LIKE 'users'")->fetch()) {
        installTables($pdo);
    }
} catch (PDOException $ex) {
    die('មិនអាចភ្ជាប់ទៅ Database បានទេ: ' . htmlspecialchars($ex->getMessage()));
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '$' . number_format((float)$n, 2); }
function redirect($url) { header('Location: ' . $url); exit; }

function flash($type = null, $msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; return null; }
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function showFlash() {
    $f = flash();
    if ($f) echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
}

// CSRF
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(419);
        die('CSRF token មិនត្រឹមត្រូវ សូម Refresh ទំព័រ');
    }
}

// Auth
function isLoggedIn() { return !empty($_SESSION['user']); }
function currentUser() { return $_SESSION['user'] ?? null; }

// រូបផលិតផល (បើគ្មានរូប បង្ហាញប្រអប់ប្រផេះ "No image")
function productImage($img) {
    if ($img && file_exists(UPLOAD_DIR . $img)) return UPLOAD_URL . $img;
    return 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="100%" height="100%" fill="#e2e8f0"/><text x="50%" y="50%" font-size="22" fill="#94a3b8" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif">No image</text></svg>');
}

// កន្ត្រកទំនិញ (Session)
function cartCount() { return array_sum($_SESSION['cart'] ?? []); }

function getCartItems(PDO $pdo) {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [[], 0];
    $ids = array_map('intval', array_keys($cart));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT id, name, price, image, stock FROM products WHERE status = 1 AND id IN ($in)");
    $st->execute($ids);
    $items = []; $total = 0;
    foreach ($st->fetchAll() as $p) {
        $q = min((int)$cart[$p['id']], (int)$p['stock']);
        if ($q < 1) continue;
        $p['qty'] = $q;
        $p['subtotal'] = $q * $p['price'];
        $total += $p['subtotal'];
        $items[] = $p;
    }
    return [$items, $total];
}

// ស្ថានភាព
function statusLabel($s) {
    $m = ['pending' => 'រង់ចាំ', 'processing' => 'កំពុងរៀបចំ', 'shipped' => 'កំពុងដឹកជញ្ជូន',
          'completed' => 'បានបញ្ចប់', 'cancelled' => 'បានលុបចោល'];
    return $m[$s] ?? $s;
}
function statusBadge($s) {
    $c = ['pending' => 'yellow', 'processing' => 'blue', 'shipped' => 'blue', 'completed' => 'green', 'cancelled' => 'red'];
    return '<span class="badge badge-' . ($c[$s] ?? 'gray') . '">' . e(statusLabel($s)) . '</span>';
}
function payLabel($s) { return $s === 'paid' ? 'បានបង់ប្រាក់' : 'មិនទាន់បង់'; }
function payBadge($s) {
    return '<span class="badge badge-' . ($s === 'paid' ? 'green' : 'red') . '">' . e(payLabel($s)) . '</span>';
}
function methodLabel($m) { return $m === 'khqr' ? 'KHQR' : 'បង់ប្រាក់ពេលទទួលទំនិញ (COD)'; }

// ប្តូរស្ថានភាពការបញ្ជាទិញ (បើលុបចោល => ប្រគល់ស្តុកវិញ)
function updateOrderStatus(PDO $pdo, $id, $new) {
    $valid = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
    if (!in_array($new, $valid, true)) return false;
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $old = $st->fetchColumn();
        if ($old === false || $old === 'cancelled' || $old === $new) { $pdo->rollBack(); return false; }
        if ($new === 'cancelled') {
            $pdo->prepare('UPDATE products p JOIN order_items i ON i.product_id = p.id
                           SET p.stock = p.stock + i.quantity WHERE i.order_id = ?')->execute([$id]);
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
        $pdo->commit();
        return true;
    } catch (Exception $ex) {
        $pdo->rollBack();
        return false;
    }
}

// ប្តូរស្ថានភាពទូទាត់
function setPaymentStatus(PDO $pdo, $id, $status) {
    if (!in_array($status, ['paid', 'unpaid'], true)) return false;
    $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$status, $id]);
    $p = $status === 'paid' ? 'paid' : 'pending';
    $pdo->prepare('UPDATE payments SET status = ?, paid_at = ' . ($status === 'paid' ? 'NOW()' : 'NULL') . ' WHERE order_id = ?')
        ->execute([$p, $id]);
    return true;
}