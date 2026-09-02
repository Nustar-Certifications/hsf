</main>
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
