<?php
require_once __DIR__ . '/auth.php';
require_once ROOT_PATH . '/includes/remote_image.php';
ensure_programs_table();
$imageUrlValue = '';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'title' => '',
    'description' => '',
    'image' => '',
    'icon' => 'education',
    'link_url' => '',
    'status' => 'published',
    'sort_order' => 0,
];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM programs WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Program not found.');
        header('Location: ' . url('admin/programs.php'));
        exit;
    }
    $item = $found;
} else {
    $item['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM programs WHERE deleted_at IS NULL')->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = '';
    $icon = $item['icon'] ?? 'education';
    $link_url = trim($item['link_url'] ?? '');
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $image = $item['image'] ?? '';
    $imageSource = trim((string) ($item['image_source'] ?? ''));
    $imageUrlValue = trim(admin_post('image_url'));
    $replacedImage = '';
    $error = '';

    if (!admin_csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($title === '') {
        $error = 'Title is required.';
    } elseif ($imageUrlValue !== '' && !empty($_FILES['image']['name'])) {
        $error = 'Please either upload a photo or paste a link, not both.';
    } else {
        $uploadDir = ROOT_PATH . '/uploads/programs';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true) || $_FILES['image']['size'] > 4 * 1024 * 1024) {
                $error = 'Please upload a JPG, PNG or WEBP image under 4MB.';
            } else {
                $fileName = 'program-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    if ($image !== '') {
                        delete_local_upload($image);
                    }
                    $image = url('uploads/programs/' . $fileName);
                    media_store_file($image);
                    $imageSource = '';
                }
            }
        } elseif ($imageUrlValue !== '') {
            $rel = media_rel_path($image);
            $needsImport = $imageUrlValue !== $image;
            if (!$needsImport && $rel) {
                $disk = media_abs_path($rel);
                $needsImport = !is_file($disk) || filesize($disk) < 1;
            }
            if ($needsImport) {
                $imported = remote_image_save($imageUrlValue, 'programs', 'program');
                if ($imported['error'] !== '') {
                    $error = $imported['error'];
                } else {
                    $replacedImage = (string) $image;
                    $image = $imported['path'];
                    $imageSource = $imageUrlValue;
                }
            } elseif (preg_match('#^https?://#i', $imageUrlValue)) {
                $imageSource = $imageUrlValue;
            }
        }

        if ($error === '' && $image === '') {
            $error = 'Please upload a photo or paste a photo link.';
        }

        if ($error === '') {
            if ($id) {
                $stmt = db()->prepare('UPDATE programs SET title=?, description=?, image=?, image_source=?, icon=?, link_url=?, status=?, sort_order=? WHERE id=?');
                $stmt->execute([$title, $description, $image, $imageSource !== '' ? $imageSource : null, $icon, $link_url !== '' ? $link_url : null, $status, $sort_order, $id]);
                delete_local_upload($replacedImage);
                flash('ok', 'Program updated.');
            } else {
                $stmt = db()->prepare('INSERT INTO programs (title, description, image, image_source, icon, link_url, status, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $description, $image, $imageSource !== '' ? $imageSource : null, $icon, $link_url !== '' ? $link_url : null, $status, $sort_order]);
                flash('ok', 'Program saved.');
            }
            header('Location: ' . url('admin/programs.php'));
            exit;
        }
    }

    if ($error !== '') {
        flash('err', $error);
    }
    $item = compact('title', 'description', 'image', 'imageSource', 'icon', 'link_url', 'status', 'sort_order') + ['id' => $id, 'image_source' => $imageSource];
}

if ($id && $imageUrlValue === '' && !empty($item['image_source'])) {
    $imageUrlValue = (string) $item['image_source'];
}

$adminTitle = $id ? 'Edit program' : 'Add program';
$adminPage = 'programs';
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit program' : 'Add program' ?></h1>
<p class="lead"><?= $id ? 'Update the photo, title or display order.' : 'Add a programme card with photo and title. The first 3 published items appear on the homepage; all of them show on the Programs page.' ?></p>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <?= admin_csrf_field() ?>
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <label><span class="field-label">Title <?= required_mark() ?></span>
        <input type="text" name="title" required value="<?= e($item['title']) ?>" placeholder="Education for Every Child">
    </label>
    <?php if (!$id): ?>
        <p class="field-caption">Add a photo <?= required_mark() ?> — upload a file or paste a photo link.</p>
    <?php endif; ?>
    <label><span class="field-label"><?= $id ? 'Replace photo' : 'Upload photo' ?></span>
        <input type="file" name="image" accept="image/*">
    </label>
    <?php require __DIR__ . '/partials/image-url-field.php'; ?>
    <?php if (!empty($item['image'])): ?>
        <p class="lead">Current photo:<br><img class="gallery-preview-thumb" src="<?= e($item['image']) ?>" alt="<?= e(image_alt_for_page('gallery', $item['title'] ?? 'Program photo')) ?>"></p>
    <?php endif; ?>
    <div class="form-row">
        <label>Status
            <select name="status">
                <option value="published" <?= $item['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= $item['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </label>
        <label>Display order
            <input type="number" name="sort_order" min="0" value="<?= (int) $item['sort_order'] ?>">
        </label>
    </div>
    <button class="btn" type="submit"><?= $id ? 'Save program' : 'Save program' ?></button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
