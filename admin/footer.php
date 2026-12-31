</main>
<?php if (!empty($adminInboxScript)): ?>
<script>
window.HSF_ADMIN = {
    exportBase: <?= json_encode($adminExportBase ?? url('admin/export.php')) ?>
};
</script>
<script src="<?= url('assets/js/admin-inbox.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/admin-inbox.js') ?: time() ?>"></script>
<?php endif; ?>
<?php if (!empty($useEditor)): ?>
<script>
window.HSF_EDITOR = {
    uploadUrl: <?= json_encode(url('admin/editor-upload.php')) ?>,
    cssUrl: <?= json_encode(url('admin/editor.css')) ?>
};
</script>
<script src="https://cdn.ckeditor.com/4.22.1/full-all/ckeditor.js"></script>
<script src="<?= url('assets/js/editor.js') ?>"></script>
<?php endif; ?>
</body>
</html>
