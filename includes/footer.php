<?php
/**
 * LIBRIX — Shared Footer Component
 */
declare(strict_types=1);
?>
<?php if (Auth::check()): ?>
        </main>
        <footer class="app-footer">
            <div>&copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong> &mdash; <?= APP_TAGLINE ?></div>
            <div>Academic Library Platform &bull; v<?= APP_VERSION ?></div>
        </footer>
    </div>
</div>
<?php endif; ?>

<script src="/assets/js/app.js"></script>
<script>
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>
</body>
</html>
