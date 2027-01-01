<?php
require_once __DIR__ . '/auth.php';
require_once ROOT_PATH . '/includes/remote_image.php';
ensure_gallery_table();
$imageUrlValue = '';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'image' => '',
    'alt' => '',
    'status' => 'published',
    'sort_order' => 0,
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM gallery_images WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Photo not found.');
        header('Location: ' . url('admin/gallery.php'));
        exit;
    }
    $item = $found;
} else {
    $item['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM gallery_images WHERE deleted_at IS NULL')->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alt = trim($_POST['alt'] ?? '');
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $image = $item['image'] ?? '';
    $imageSource = trim((string) ($item['image_source'] ?? ''));
    $imageUrlValue = trim(admin_post('image_url'));
    $replacedImage = '';
    $error = admin_csrf_valid() ? '' : 'Your session expired. Please try again.';
    $saved = 0;

    $uploadDir = ROOT_PATH . '/uploads/gallery';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $files = [];
    if (!empty($_FILES['images']['name']) && is_array($_FILES['images']['name'])) {
        $count = count($_FILES['images']['name']);
        for ($i = 0; $i < $count; $i++) {
            if (empty($_FILES['images']['name'][$i]) || $_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            $files[] = [
                'name' => $_FILES['images']['name'][$i],
                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                'size' => $_FILES['images']['size'][$i],
            ];
        }
    } elseif (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $files[] = $_FILES['image'];
    }

    if ($error !== '') {
        // Invalid form token; the error is shown below.
    } elseif ($id) {
        if ($files && $imageUrlValue !== '') {
            $error = 'Please either upload a photo or paste a link, not both.';
        } elseif ($files) {
            $file = $files[0];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true) || $file['size'] > 4 * 1024 * 1024) {
                $error = 'Please upload a JPG, PNG or WEBP image under 4MB.';
            } else {
                $fileName = 'gallery-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    if ($image !== '') {
                        delete_local_upload($image);
                    }
                    $image = url('uploads/gallery/' . $fileName);
                    media_store_file($image);
                    $imageSource = '';
                }
            }
        } elseif ($imageUrlValue !== '' && $imageUrlValue !== $image) {
            $imported = remote_image_save($imageUrlValue, 'gallery', 'gallery');
            if ($imported['error'] !== '') {
                $error = $imported['error'];
            } else {
                $replacedImage = (string) $image;
                $image = $imported['path'];
                $imageSource = $imageUrlValue;
            }
        }

        if ($error === '' && $image === '') {
            $error = 'Please upload a photo or paste a photo link.';
        }

        if ($error === '') {
            $stmt = db()->prepare('UPDATE gallery_images SET image=?, image_source=?, alt=?, status=?, sort_order=? WHERE id=?');
            $stmt->execute([$image, $imageSource !== '' ? $imageSource : null, $alt, $status, $sort_order, $id]);
            delete_local_upload($replacedImage);
            flash('ok', 'Photo updated.');
            header('Location: ' . url('admin/gallery.php'));
            exit;
        }
    } else {
        $urlImage = '';
        if ($error === '' && !$files && $imageUrlValue === '') {
            $error = 'Please upload at least one photo or paste a photo link.';
        }

        // Fetch the linked photo first so a bad link does not leave a half-saved batch.
        if ($error === '' && $imageUrlValue !== '') {
            $imported = remote_image_save($imageUrlValue, 'gallery', 'gallery');
            $error = $imported['error'];
            $urlImage = $imported['path'];
        }

        if ($error === '' && $files) {
            $insert = db()->prepare('INSERT INTO gallery_images (image, image_source, alt, status, sort_order) VALUES (?, ?, ?, ?, ?)');
            foreach ($files as $index => $file) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true) || $file['size'] > 4 * 1024 * 1024) {
                    $error = 'Please upload JPG, PNG or WEBP images under 4MB.';
                    break;
                }
                $fileName = 'gallery-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $caption = $alt !== '' ? $alt : pathinfo($file['name'], PATHINFO_FILENAME);
                    $publicPath = url('uploads/gallery/' . $fileName);
                    media_store_file($publicPath);
                    $insert->execute([$publicPath, null, $caption, $status, $sort_order + $index]);
                    $saved++;
                }
            }
        }

        if ($urlImage !== '') {
            if ($error === '') {
                $stmt = db()->prepare('INSERT INTO gallery_images (image, image_source, alt, status, sort_order) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$urlImage, $imageUrlValue !== '' ? $imageUrlValue : null, $alt !== '' ? $alt : 'Gallery photo', $status, $sort_order + count($files)]);
                $saved++;
            } else {
                delete_local_upload($urlImage);
            }
        }

        if ($error === '' && $saved > 0) {
            flash('ok', $saved === 1 ? 'Photo saved.' : $saved . ' photos saved.');
            header('Location: ' . url('admin/gallery.php'));
            exit;
        }

        if ($error === '' && $saved === 0) {
            $error = 'Could not save the photo. Please try again.';
        }
    }

    if ($error !== '') {
        flash('err', $error);
    }
    $item = compact('alt', 'image', 'status', 'sort_order') + ['id' => $id];
}

if ($id && $imageUrlValue === '' && !empty($item['image_source'])) {
    $imageUrlValue = (string) $item['image_source'];
}

$adminTitle = $id ? 'Edit photo' : 'Add photo';
$adminPage = 'gallery';
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit photo' : 'Add photo' ?></h1>
<p class="lead"><?= $id ? 'Replace the image, caption or display order.' : 'Upload one or more photos. Lower display order appears first — the first 4 published photos show on the homepage.' ?></p>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <?= admin_csrf_field() ?>
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <?php if (!$id): ?>
        <p class="field-caption">Add at least one photo <?= required_mark() ?> — upload file(s) or paste a photo link.</p>
    <?php endif; ?>
    <label><span class="field-label"><?= $id ? 'Replace photo' : 'Upload photos' ?></span>
        <input type="file" name="<?= $id ? 'image' : 'images[]' ?>" accept="image/*" <?= $id ? '' : 'multiple' ?>>
    </label>
    <?php require __DIR__ . '/partials/image-url-field.php'; ?>
    <?php if (!empty($item['image'])): ?>
        <p class="lead">Current photo:<br><img class="gallery-preview-thumb" src="<?= e($item['image']) ?>" alt="<?= e(image_alt_for_page('gallery', $item['alt'] ?: 'Gallery photo')) ?>"></p>
    <?php endif; ?>
    <label>Caption
        <input type="text" name="alt" value="<?= e($item['alt']) ?>" placeholder="Classroom session">
    </label>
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
    <button class="btn" type="submit"><?= $id ? 'Save photo' : 'Save photos' ?></button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
