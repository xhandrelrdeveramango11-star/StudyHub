        </div>
    </main>
</div>
</div>
<script src="<?= e(url('assets/js/theme.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/sidebar.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/confirm.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/password-toggle.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/toast.js') . '?v=' . ASSET_VERSION) ?>"></script>
<script src="<?= e(url('assets/js/copy.js') . '?v=' . ASSET_VERSION) ?>"></script>
<?php foreach (($page_scripts ?? []) as $s): ?><script src="<?= e(url('assets/js/' . $s) . '?v=' . ASSET_VERSION) ?>"></script>
<?php endforeach; ?>
</body>
</html>
