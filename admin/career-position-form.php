<?php
require_once __DIR__ . '/auth.php';
ensure_career_positions_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'title' => '',
    'slug' => '',
    'description' => '',
    'tag' => 'Internship',
    'status' => 'published',
    'sort_order' => 0,
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM career_positions WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Position not found.');
        header('Location: ' . url('admin/careers.php'));
        exit;
    }
    $item = $found;
} else {
    $item['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM career_positions WHERE deleted_at IS NULL')->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $description = sanitize_html(trim($_POST['description'] ?? ''));
    $tag = trim($_POST['tag'] ?? '');
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $error = '';

    if ($title === '') {
        $error = 'Title is required.';
    } else {
        if ($slug === '') {
            $slug = career_slugify($title);
        } else {
            $slug = career_slugify($slug);
        }

        $check = db()->prepare('SELECT id FROM career_positions WHERE slug = ? AND deleted_at IS NULL AND id != ? LIMIT 1');
        $check->execute([$slug, $id]);
        if ($check->fetch()) {
            $error = 'Another position already uses this slug.';
        }
    }

    if ($error === '') {
        $descriptionValue = html_is_empty($description) ? null : $description;
        if ($id) {
            $stmt = db()->prepare('UPDATE career_positions SET title=?, slug=?, description=?, tag=?, status=?, sort_order=? WHERE id=?');
            $stmt->execute([$title, $slug, $descriptionValue, $tag !== '' ? $tag : null, $status, $sort_order, $id]);
            flash('ok', 'Position updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO career_positions (title, slug, description, tag, status, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$title, $slug, $descriptionValue, $tag !== '' ? $tag : null, $status, $sort_order]);
            flash('ok', 'Position saved.');
        }
        header('Location: ' . url('admin/careers.php'));
        exit;
    }

    flash('err', $error);
    $item = compact('title', 'slug', 'description', 'tag', 'status', 'sort_order') + ['id' => $id];
}

$adminTitle = $id ? 'Edit career position' : 'Add career position';
$adminPage = 'careers';
$useEditor = true;
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit position' : 'Add position' ?></h1>
<p class="lead">Published positions appear in the career page dropdown. Draft positions stay hidden from applicants.</p>

<form class="admin-form with-editor" method="post">
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <label><span class="field-label">Position title <?= required_mark() ?></span>
        <input type="text" name="title" required value="<?= e($item['title']) ?>" placeholder="Social Media Intern">
    </label>
    <label>Slug
        <input type="text" name="slug" value="<?= e($item['slug']) ?>" placeholder="social-media-intern">
    </label>
    <label>Role description
        <textarea class="js-editor" id="career-position-description" name="description" rows="6" data-height="280" placeholder="Brief role summary shown on the career page."><?= e($item['description'] ?? '') ?></textarea>
    </label>
    <div class="form-row">
        <label>Tag
            <input type="text" name="tag" value="<?= e($item['tag'] ?? '') ?>" placeholder="Internship">
        </label>
        <label>Status
            <select name="status">
                <option value="published" <?= ($item['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= ($item['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </label>
        <label>Display order
            <input type="number" name="sort_order" min="0" value="<?= (int) ($item['sort_order'] ?? 0) ?>">
        </label>
    </div>
    <button class="btn" type="submit"><?= $id ? 'Save position' : 'Add position' ?></button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
