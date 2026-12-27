<?php
// ត្រូវកំណត់ $pageTitle មុន include
require_once __DIR__ . '/../../backend/config/db.php';

function productCard(array $p) { ?>
    <div class="card">
        <a href="<?= FRONT_URL ?>/product_detail.php?id=<?= (int)$p['id'] ?>">
            <img src="<?= e(productImage($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        </a>
        <div class="card-body">
            <h3><a href="<?= FRONT_URL ?>/product_detail.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
            <div class="price"><?= money($p['price']) ?></div>
            <?php if ($p['stock'] > 0): ?>
                <form method="post" action="<?= FRONT_URL ?>/cart/cart.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="qty" value="1">
                    <button class="btn btn-primary btn-block">🛒 បន្ថែមទៅកន្ត្រក</button>
                </form>
            <?php else: ?>
                <span class="badge badge-red">អស់ស្តុក</span>
            <?php endif; ?>
        </div>
    </div>
<?php } ?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'ទំព័រដើម') ?> | E-Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= FRONT_URL ?>/css/style.css">
    <link rel="stylesheet" href="<?= FRONT_URL ?>/css/responsive.css">
</head>
<body>
<?php include __DIR__ . '/navbar.php'; ?>
<main class="container">
<?php showFlash(); ?>