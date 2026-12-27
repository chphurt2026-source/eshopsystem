</main>
<footer class="footer">
    <div class="container">
        <p>© <?= date('Y') ?> E-Shop System — រក្សាសិទ្ធិគ្រប់យ៉ាង</p>
    </div>
</footer>
<script src="<?= FRONT_URL ?>/js/main.js"></script>
<?php if (!empty($extraJs)): ?>
<script src="<?= FRONT_URL ?>/js/<?= e($extraJs) ?>"></script>
<?php endif; ?>
</body>
</html>