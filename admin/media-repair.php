<?php
$adminTitle = 'Photo backup';
$adminPage = 'media-repair';
require_once __DIR__ . '/header.php';

ensure_gallery_table();
ensure_programs_table();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_valid()) {
    $backfill = media_backfill_from_disk();
    $gallery = media_repair_rows(db()->query('SELECT * FROM gallery_images WHERE deleted_at IS NULL')->fetchAll());
    $programs = media_repair_rows(db()->query('SELECT * FROM programs WHERE deleted_at IS NULL')->fetchAll());
    $message = sprintf(
        'Backed up %d file(s) from disk. Gallery: %d OK, %d still missing. Programs: %d OK, %d still missing.',
        (int) $backfill['stored'],
        (int) $gallery['restored'],
        (int) $gallery['missing'],
        (int) $programs['restored'],
        (int) $programs['missing']
    );
    if ($gallery['missing'] > 0 || $programs['missing'] > 0) {
        $message .= ' For missing photos, open each item in admin, paste the original Instagram/Facebook link again, and save.';
    }
    flash('ok', $message);
    admin_redirect('admin/media-repair.php');
}
?>

<div class="panel-head">
    <h1>Photo backup &amp; repair</h1>
</div>
<p class="lead">Uploaded photos are copied into the database so they can load again even if the <code>uploads/</code> folder is cleared during a website update. Use this after uploading new code, or if gallery or program images look broken.</p>

<form class="admin-form" method="post">
    <?= admin_csrf_field() ?>
    <button class="btn" type="submit">Back up files on server &amp; repair missing photos</button>
</form>
<p class="field-caption">This scans gallery and programs, restores files from the database backup, and re-downloads from saved links when possible.</p>

<?php require_once __DIR__ . '/footer.php'; ?>