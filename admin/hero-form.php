<?php
require_once __DIR__ . '/auth.php';
ensure_hero_table();

$hero = hero_content();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $heading = trim($_POST['heading'] ?? '');
    $lead_text = trim($_POST['lead_text'] ?? '');
    $banner_alt = trim($_POST['banner_alt'] ?? '');
    $btn_primary_text = trim($_POST['btn_primary_text'] ?? '');
    $btn_primary_url = trim($_POST['btn_primary_url'] ?? '');
    $btn_secondary_text = trim($_POST['btn_secondary_text'] ?? '');
    $btn_secondary_url = trim($_POST['btn_secondary_url'] ?? '');
    $banner_image = $hero['banner_image'] ?? '';
    $error = '';

    if ($heading === '' || $lead_text === '' || $btn_primary_text === '' || $btn_primary_url === '') {
        $error = 'Heading, lead text, and primary button are required.';
    } else {
        $uploadDir = ROOT_PATH . '/uploads/hero';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if (!empty($_FILES['banner_image']['name']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed, true) && $_FILES['banner_image']['size'] <= 6 * 1024 * 1024) {
                $fileName = 'hero-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $dest)) {
                    delete_local_upload($banner_image);
                    $banner_image = url('uploads/hero/' . $fileName);
                }
            } else {
                $error = 'Please upload a JPG, PNG or WEBP banner under 6MB.';
            }
        } elseif (trim($_POST['banner_url'] ?? '') !== '') {
            $banner_image = trim($_POST['banner_url']);
        }

        if ($error === '' && $banner_image === '') {
            $error = 'A banner image is required. Upload a file or paste an image URL.';
        }

        if ($error === '') {
            $stmt = db()->prepare('UPDATE hero_settings SET
                heading = ?, lead_text = ?, banner_image = ?, banner_alt = ?,
                btn_primary_text = ?, btn_primary_url = ?, btn_secondary_text = ?, btn_secondary_url = ?
                WHERE id = 1');
            $stmt->execute([
                $heading,
                $lead_text,
                $banner_image,
                $banner_alt !== '' ? $banner_alt : null,
                $btn_primary_text,
                $btn_primary_url,
                $btn_secondary_text !== '' ? $btn_secondary_text : null,
                $btn_secondary_url !== '' ? $btn_secondary_url : null,
            ]);
            flash('ok', 'Hero section updated.');
            header('Location: ' . url('admin/hero-form.php'));
            exit;
        }
    }

    if ($error !== '') {
        flash('err', $error);
    }
    $hero = compact(
        'heading', 'lead_text', 'banner_image', 'banner_alt',
        'btn_primary_text', 'btn_primary_url', 'btn_secondary_text', 'btn_secondary_url'
    );
}

$adminTitle = 'Hero section';
$adminPage = 'hero';
require_once __DIR__ . '/header.php';
?>

<h1>Hero section</h1>
<p class="lead">Edit the homepage banner — heading, lead text, banner image and call-to-action buttons.</p>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <label><span class="field-label">Heading <?= required_mark() ?></span>
        <textarea name="heading" rows="3" required placeholder="Education that lifts every child forward."><?= e($hero['heading']) ?></textarea>
        <span class="field-caption">Press Enter for a new line on the homepage.</span>
    </label>
    <label><span class="field-label">Lead text <?= required_mark() ?></span>
        <textarea name="lead_text" rows="4" required placeholder="Short description under the heading."><?= e($hero['lead_text']) ?></textarea>
    </label>

    <div class="form-row">
        <label>Upload banner image
            <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp">
            <span class="field-caption">JPG, PNG or WEBP · max 6MB · wide image recommended (1920×1080 or larger)</span>
        </label>
        <label>Or paste banner URL
            <input type="text" name="banner_url" value="<?= e($hero['banner_image']) ?>" placeholder="https://...">
        </label>
    </div>
    <?php if (!empty($hero['banner_image'])): ?>
        <p class="lead">Current banner:</p>
        <img class="hero-preview" src="<?= e($hero['banner_image']) ?>" alt="<?= e($hero['banner_alt'] ?? '') ?>">
    <?php else: ?>
        <p class="field-caption">Banner image <?= required_mark() ?> — upload a file or paste a URL below.</p>
    <?php endif; ?>
    <label>Banner image alt text
        <input type="text" name="banner_alt" value="<?= e($hero['banner_alt'] ?? '') ?>" placeholder="Children studying">
        <span class="field-caption">Describe the image clearly for accessibility and image SEO.</span>
    </label>

    <div class="form-row">
        <label><span class="field-label">Primary button text <?= required_mark() ?></span>
            <input type="text" name="btn_primary_text" required value="<?= e($hero['btn_primary_text']) ?>" placeholder="Support a child">
        </label>
        <label><span class="field-label">Primary button link <?= required_mark() ?></span>
            <input type="text" name="btn_primary_url" required value="<?= e($hero['btn_primary_url']) ?>" placeholder="contact.php or https://...">
        </label>
    </div>
    <div class="form-row">
        <label>Secondary button text
            <input type="text" name="btn_secondary_text" value="<?= e($hero['btn_secondary_text'] ?? '') ?>" placeholder="Our story">
            <span class="field-caption">Leave blank to hide the second button.</span>
        </label>
        <label>Secondary button link
            <input type="text" name="btn_secondary_url" value="<?= e($hero['btn_secondary_url'] ?? '') ?>" placeholder="about.php">
        </label>
    </div>

    <button class="btn" type="submit">Save hero section</button>
    <a class="btn ghost" href="<?= url('index.php') ?>" target="_blank">Preview homepage</a>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
