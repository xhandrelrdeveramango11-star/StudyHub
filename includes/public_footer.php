</main>
<?php if (!empty($show_about)) include __DIR__ . '/about_system.php'; ?>
<footer class="public-foot">StudyHub &middot; created by Xhandrel R. De Vera &middot; <a href="<?= e(url('rules.php')) ?>">Rules and Community Guidelines</a></footer>
<script src="<?= e(url('assets/js/theme.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/password-toggle.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/toast.js') . '?v=' . ASSET_VERSION) ?>"></script>
<?php foreach (($page_scripts ?? []) as $s): ?><script src="<?= e(url('assets/js/' . $s) . '?v=' . ASSET_VERSION) ?>"></script>
<?php endforeach; ?>
</body>
</html>
