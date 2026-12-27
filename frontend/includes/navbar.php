<?php $u = currentUser(); ?>
<header class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="<?= FRONT_URL ?>/index.php">🛍️ E-Shop</a>
        <form class="nav-search" action="<?= FRONT_URL ?>/search.php" method="get">
            <input type="text" name="q" placeholder="ស្វែងរកផលិតផល..." value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit">🔍</button>
        </form>
        <nav class="nav-links">
            <a href="<?= FRONT_URL ?>/index.php">ទំព័រដើម</a>
            <a href="<?= FRONT_URL ?>/products.php">ផលិតផល</a>
            <a class="cart-link" href="<?= FRONT_URL ?>/cart/cart.php">🛒 កន្ត្រក<?php if (cartCount() > 0): ?> <span><?= cartCount() ?></span><?php endif; ?></a>
            <?php if ($u): ?>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="<?= BACK_URL ?>/admin/dashboard.php">⚙️ Admin</a>
                <?php elseif ($u['role'] === 'staff'): ?>
                    <a href="<?= BACK_URL ?>/staff/dashboard.php">⚙️ Staff</a>
                <?php endif; ?>
                <a href="<?= FRONT_URL ?>/cart/my_orders.php">ការបញ្ជាទិញ</a>
                <a href="<?= FRONT_URL ?>/auth/profile.php">👤 <?= e($u['name']) ?></a>
                <a href="<?= FRONT_URL ?>/auth/logout.php">ចាកចេញ</a>
            <?php else: ?>
                <a href="<?= FRONT_URL ?>/auth/login.php">ចូលគណនី</a>
                <a class="btn btn-primary btn-sm" href="<?= FRONT_URL ?>/auth/register.php">ចុះឈ្មោះ</a>
            <?php endif; ?>
        </nav>
    </div>
</header>