<?php
require_once __DIR__ . '/auth.php';
ensure_testimonials_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'name' => '',
    'role' => '',
    'quote' => '',
    'image' => '',
    'status' => 'published',
    'sort_order' => 0,
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM testimonials WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Testimonial not found.');
        header('Location: ' . url('admin/testimonials.php'));
        exit;
    }
    $item = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $quote = sanitize_html(trim($_POST['quote'] ?? ''));
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $image = $item['image'] ?? '';
    $error = '';

    if ($name === '' || $role === '' || html_is_empty($quote)) {
        $error = 'Name, role and feedback are required.';
    } else {
        $uploadDir = ROOT_PATH . '/uploads/testimonials';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowed, true) && $_FILES['image']['size'] <= 4 * 1024 * 1024) {
                $fileName = 'testimonial-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image = url('uploads/testimonials/' . $fileName);
                    media_store_file($image);
                }
            } else {
                $error = 'Please upload a JPG, PNG or WEBP image under 4MB.';
            }
        } elseif (trim($_POST['image_url'] ?? '') !== '') {
            $image = trim($_POST['image_url']);
        }

        if ($error === '') {
            if ($id) {
                $stmt = db()->prepare('UPDATE testimonials SET name=?, role=?, quote=?, image=?, status=?, sort_order=? WHERE id=?');
                $stmt->execute([$name, $role, $quote, $image, $status, $sort_order, $id]);
                flash('ok', 'Testimonial updated.');
            } else {
                $stmt = db()->prepare('INSERT INTO testimonials (name, role, quote, image, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $role, $quote, $image, $status, $sort_order]);
                flash('ok', 'Testimonial saved.');
            }
            header('Location: ' . url('admin/testimonials.php'));
            exit;
        }
    }

    if ($error !== '') {
        flash('err', $error);
    }
    $item = compact('name', 'role', 'quote', 'image', 'status', 'sort_order') + ['id' => $id];
}

$adminTitle = $id ? 'Edit testimonial' : 'Add testimonial';
$adminPage = 'testimonials';
$useEditor = true;
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit testimonial' : 'Add testimonial' ?></h1>
<p class="lead">Photo and name show at the top of the card. Feedback appears below — format it with the editor.</p>

<form class="admin-form with-editor" method="post" enctype="multipart/form-data">
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <div class="form-row">
        <label><span class="field-label">Name <?= required_mark() ?></span>
            <input type="text" name="name" required value="<?= e($item['name']) ?>" placeholder="Meera Devi">
        </label>
        <label><span class="field-label">Role <?= required_mark() ?></span>
            <input type="text" name="role" required value="<?= e($item['role']) ?>" placeholder="Parent, Volunteer, Student">
        </label>
    </div>
    <label><span class="field-label">Feedback <?= required_mark() ?></span>
        <textarea class="js-editor" id="quote-editor" name="quote" rows="6" data-height="280" data-required="1"><?= e($item['quote']) ?></textarea>
    </label>
    <div class="form-row">
        <label>Upload photo
            <input type="file" name="image" accept="image/*">
        </label>
        <label>Or paste photo URL
            <input type="text" name="image_url" value="<?= e($item['image']) ?>" placeholder="https://...">
        </label>
    </div>
    <?php if (!empty($item['image'])): ?>
        <p class="lead">Current photo: <img class="thumb" src="<?= e($item['image']) ?>" alt="<?= e(image_alt_for_page('team', $item['name'] ?? 'Testimonial photo')) ?>"></p>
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
    <button class="btn" type="submit">Save testimonial</button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
