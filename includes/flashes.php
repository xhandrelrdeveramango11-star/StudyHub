<?php
// Flash messages are shown as small popups (see assets/js/toast.js). Types: success (green), delete (red), error (red), warning (orange), info.
$flash_list = get_flashes();
if ($flash_list): ?>
<script type="application/json" id="toast-data"><?= json_encode($flash_list, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<noscript><?php foreach ($flash_list as [$flash_type, $flash_msg]): ?><div class="alert alert-<?= e($flash_type === 'delete' ? 'error' : $flash_type) ?>"><?= e($flash_msg) ?></div><?php endforeach; ?></noscript>
<?php endif; ?>
