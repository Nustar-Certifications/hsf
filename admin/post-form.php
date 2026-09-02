<?php
require_once __DIR__ . '/auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$post = [
    'title' => '',
    'excerpt' => '',
    'content' => '',
    'image' => '',
    'status' => 'published',
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Story not found.');
        header('Location: ' . url('admin/posts.php'));
        exit;
    }
    $post = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $excerpt = sanitize_html(trim($_POST['excerpt'] ?? ''));
    if (html_is_empty($excerpt)) {
        $excerpt = '';
    }
    $content = sanitize_html(trim($_POST['content'] ?? ''));
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $image = $post['image'] ?? '';
    $error = '';

    if ($title === '' || html_is_empty($content)) {
        $error = 'Title and content are required.';
    } else {
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowed, true) && $_FILES['image']['size'] <= 4 * 1024 * 1024) {
                $dir = ROOT_PATH . '/uploads/blog';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $name = 'post-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $dir . '/' . $name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image = url('uploads/blog/' . $name);
                }
            } else {
                $error = 'Please upload a JPG, PNG or WEBP image under 4MB.';
            }
        } elseif (trim($_POST['image_url'] ?? '') !== '') {
            $image = trim($_POST['image_url']);
        }

        if ($error === '') {
            $slug = unique_slug($title, $id ?: null);
            if ($id) {
                $stmt = db()->prepare('UPDATE posts SET title=?, slug=?, excerpt=?, content=?, image=?, status=? WHERE id=?');
                $stmt->execute([$title, $slug, $excerpt, $content, $image, $status, $id]);
                flash('ok', 'Story updated.');
            } else {
                $stmt = db()->prepare('INSERT INTO posts (title, slug, excerpt, content, image, status) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $slug, $excerpt, $content, $image, $status]);
                flash('ok', 'Story published.');
            }
            header('Location: ' . url('admin/posts.php'));
            exit;
        }
    }
    if ($error !== '') {
        flash('err', $error);
    }
    $post = compact('title', 'excerpt', 'content', 'image', 'status') + ['id' => $id];
}

$adminTitle = $id ? 'Edit story' : 'Add story';
$adminPage = $id ? 'posts' : 'new';
$useEditor = true;
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit story' : 'Add a new story' ?></h1>
<p class="lead">Use headings, fonts, colours, images and tables while writing.</p>

<form class="admin-form with-editor" method="post" enctype="multipart/form-data">
    <label>Title
        <input type="text" name="title" required value="<?= e($post['title']) ?>">
    </label>
    <label>Short description
        <textarea class="js-editor" id="excerpt-editor" name="excerpt" rows="4" data-height="180"><?= e($post['excerpt']) ?></textarea>
    </label>
    <label>Full story
        <textarea class="js-editor" id="content-editor" name="content" rows="12" data-height="360" data-required="1"><?= e($post['content']) ?></textarea>
    </label>
    <div class="form-row">
        <label>Upload image
            <input type="file" name="image" accept="image/*">
        </label>
        <label>Or paste image URL
            <input type="text" name="image_url" value="<?= e($post['image']) ?>" placeholder="https://...">
        </label>
    </div>
    <p class="field-caption">Tip: choose a clear image and add a descriptive alt text in the story content or excerpt.</p>
    <label>Status
        <select name="status">
            <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>
    </label>
    <button class="btn" type="submit">Save story</button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
