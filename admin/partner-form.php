<?php
require_once __DIR__ . '/auth.php';
ensure_partners_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'name' => '',
    'image' => '',
    'website' => '',
    'status' => 'published',
    'sort_order' => 0,
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM partners WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Partner not found.');
        header('Location: ' . url('admin/partners.php'));
        exit;
    }
    $item = $found;
} else {
    $item['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM partners WHERE deleted_at IS NULL')->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $image = $item['image'] ?? '';
    $error = '';

    $uploadDir = ROOT_PATH . '/uploads/partners';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true) || $_FILES['image']['size'] > 4 * 1024 * 1024) {
            $error = 'Please upload a JPG, PNG, WEBP or SVG logo under 4MB.';
        } else {
            $fileName = 'partner-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
            $dest = $uploadDir . '/' . $fileName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                if ($image !== '') {
                    delete_local_upload($image);
                }
                $image = url('uploads/partners/' . $fileName);
            }
        }
    }

    if ($error === '' && $image === '') {
        $error = 'Please upload a logo.';
    }

    if ($error === '') {
        if ($id) {
            $stmt = db()->prepare('UPDATE partners SET image=?, status=?, sort_order=? WHERE id=?');
            $stmt->execute([$image, $status, $sort_order, $id]);
            flash('ok', 'Partner updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO partners (image, status, sort_order) VALUES (?, ?, ?)');
            $stmt->execute([$image, $status, $sort_order]);
            flash('ok', 'Partner saved.');
        }
        header('Location: ' . url('admin/partners.php'));
        exit;
    }

    if ($error !== '') {
        flash('err', $error);
    }
    $item = compact('image', 'status', 'sort_order') + ['id' => $id];
}

$adminTitle = $id ? 'Edit partner' : 'Add partner';
$adminPage = 'partners';
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit partner' : 'Add partner' ?></h1>
<p class="lead"><?= $id ? 'Replace the logo, name or display order.' : 'Upload a partner logo. Published logos scroll on the homepage.' ?></p>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <label><span class="field-label"><?= $id ? 'Replace logo' : 'Upload logo' ?><?= $id ? '' : ' ' . required_mark() ?></span>
        <input type="file" name="image" accept="image/*,.svg"<?= $id ? '' : ' required' ?>>
    </label>
    <?php if (!empty($item['image'])): ?>
        <p class="lead">Current logo:<br><img class="partner-preview-thumb" src="<?= e($item['image']) ?>" alt="<?= e(image_alt_for_page('gallery', $item['name'] ?? 'Partner logo')) ?>"></p>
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
    <button class="btn" type="submit"><?= $id ? 'Save partner' : 'Save partner' ?></button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
