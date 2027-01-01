<?php
require_once __DIR__ . '/auth.php';
ensure_posts_blog_schema();

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editRow = null;
$form = post_form_from_row();

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM posts WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch() ?: null;
    if (!$editRow) {
        flash('err', 'Story not found.');
        header('Location: ' . url('admin/blog.php'));
        exit;
    }
    $form = post_form_from_row($editRow);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['blog_del_id'])) {
        $delId = (int) $_POST['blog_del_id'];
        if ($delId && move_to_trash('post', $delId)) {
            flash('ok', 'Story moved to trash.');
        } else {
            flash('err', 'Could not move story to trash.');
        }
        header('Location: ' . url('admin/blog.php'));
        exit;
    }

    $current = null;
    if ($editRow) {
        $current = $editRow;
    } elseif (!empty($_POST['post_id'])) {
        $pid = (int) $_POST['post_id'];
        $stmt = db()->prepare('SELECT * FROM posts WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$pid]);
        $current = $stmt->fetch() ?: null;
    }

    $data = post_collect_from_request($current);
    if (isset($data['error'])) {
        flash('err', $data['error']);
        $form = array_merge($form, [
            'title' => trim($_POST['title'] ?? ''),
            'slug' => trim($_POST['slug'] ?? ''),
            'excerpt' => sanitize_html(trim($_POST['excerpt'] ?? '')),
            'content' => sanitize_html(trim($_POST['content'] ?? '')),
            'image' => trim($_POST['image_url'] ?? '') !== '' ? trim($_POST['image_url']) : ($current['image'] ?? ''),
            'image_alt' => trim($_POST['image_alt'] ?? ''),
            'author' => trim($_POST['author'] ?? ''),
            'meta_title' => trim($_POST['meta_title'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? ''),
            'status' => ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
        ]);
        if ($current) {
            $editId = (int) $current['id'];
            $editRow = $current;
        }
    } else {
        $savedId = post_save_row($data, $current ? (int) $current['id'] : null);
        $statusMsg = $data['status'] === 'published' ? 'Story saved and published.' : 'Story saved as draft.';
        flash('ok', $statusMsg);
        header('Location: ' . url('admin/blog.php?edit=' . $savedId));
        exit;
    }
}

if ($editRow) {
    $form = post_form_from_row($editRow);
    $editId = (int) $editRow['id'];
}

$posts = db()->query(
    'SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY COALESCE(published_at, created_at) DESC, id DESC'
)->fetchAll();

$adminTitle = 'Manage blog';
$adminPage = 'posts';
$useEditor = true;
require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <div>
        <h1>Manage blog</h1>
        <p class="lead">Create, draft, publish and edit stories with the rich editor and SEO fields.</p>
    </div>
    <?php if ($editId): ?>
        <a class="btn ghost" href="<?= url('admin/blog.php') ?>">New story</a>
    <?php endif; ?>
</div>

<div class="blog-admin-layout panel">
    <div class="blog-admin-main">
        <h2 class="blog-admin-subhead"><?= $editRow ? 'Edit story' : 'Add new story' ?></h2>
        <form class="admin-form with-editor blog-admin-form" id="blog_admin_form" method="post" enctype="multipart/form-data" action="<?= url('admin/blog.php' . ($editId ? '?edit=' . $editId : '')) ?>">
            <?php if ($editRow): ?>
                <input type="hidden" name="post_id" value="<?= (int) $editRow['id'] ?>">
            <?php endif; ?>

            <div class="blog-admin-form-grid">
            <div class="blog-admin-fields">
            <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
            <label><span class="field-label">Blog title <?= required_mark() ?></span>
                <input type="text" name="title" id="blog_title" required value="<?= e($form['title']) ?>" placeholder="Enter story title">
            </label>

            <label>URL slug
                <input type="text" name="slug" id="blog_slug" value="<?= e($form['slug']) ?>" placeholder="auto-generated from title if empty">
            </label>

            <label>Author
                <input type="text" name="author" value="<?= e($form['author']) ?>" placeholder="Optional — shown on blog cards">
            </label>

            <label>Card summary <span class="label-hint">(optional)</span>
                <textarea name="excerpt" rows="3" placeholder="Short text for listing cards. Leave blank to auto-generate from content."><?= e(strip_tags($form['excerpt'])) ?></textarea>
            </label>

            <label><span class="field-label">Story content <?= required_mark() ?></span>
                <textarea class="js-editor" id="blog-content-editor" name="content" rows="14" data-height="420" data-blog-editor="1" data-required="1"><?= e($form['content']) ?></textarea>
            </label>
            <p class="field-caption">Use the image button to upload into content. Featured image is separate on the right.</p>
            </div>

            <aside class="blog-admin-side">
                <div class="blog-admin-side-card">
                    <h3>Featured image</h3>
                    <?php if ($form['image'] !== ''): ?>
                        <img class="hero-preview" src="<?= e(public_url($form['image'])) ?>" alt="<?= e($form['image_alt'] !== '' ? $form['image_alt'] : image_alt_for_page('blog', $form['title'] ?: 'Blog post')) ?>">
                    <?php endif; ?>
                    <label>Upload
                        <input type="file" name="image" accept="image/*">
                    </label>
                    <label>Or image URL
                        <input type="text" name="image_url" value="<?= e($form['image']) ?>" placeholder="https://...">
                    </label>
                    <label>Image alt text
                        <input type="text" name="image_alt" value="<?= e($form['image_alt']) ?>" placeholder="Defaults to post title">
                    </label>
                    <p class="field-caption">Recommended: 1200×628 px for clean cards and social previews.</p>
                </div>

                <div class="blog-admin-side-card">
                    <h3>SEO</h3>
                    <label>Meta title
                        <input type="text" name="meta_title" value="<?= e($form['meta_title']) ?>" placeholder="Browser tab / Google title">
                    </label>
                    <label>Meta description
                        <textarea name="meta_description" rows="3" placeholder="Search snippet"><?= e($form['meta_description']) ?></textarea>
                    </label>
                    <label>Meta keywords
                        <textarea name="meta_keywords" rows="2" placeholder="keyword one, keyword two"><?= e($form['meta_keywords']) ?></textarea>
                    </label>
                    <label>Status
                        <select name="status">
                            <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        </select>
                    </label>
                </div>
            </aside>
            </div>

            <div class="blog-admin-actions">
                <?php if ($editRow): ?>
                    <button class="btn btn-muted" type="submit" name="UpdtDraft" value="1">Save draft</button>
                    <button class="btn btn-success" type="submit" name="UpdtPublish" value="1">Publish</button>
                    <button class="btn" type="submit" name="Updt" value="1">Update</button>
                    <a class="btn ghost" href="<?= url('admin/blog.php') ?>">Cancel</a>
                <?php else: ?>
                    <button class="btn btn-muted" type="submit" name="SaveDraft" value="1">Save draft</button>
                    <button class="btn btn-success" type="submit" name="Publish" value="1">Publish</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <h2 class="blog-admin-subhead">All stories (<?= count($posts) ?>)</h2>
    <?php if (!$posts): ?>
        <p>No stories yet. Publish your first one above.</p>
    <?php else: ?>
        <table class="blog-admin-table">
            <thead>
                <tr>
                    <th></th>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($posts as $row): ?>
                <tr>
                    <td class="blog-thumb-cell">
                        <?php if (!empty($row['image'])): ?>
                            <img src="<?= e(public_url($row['image'])) ?>" alt="<?= e(post_featured_alt($row)) ?>">
                        <?php else: ?>
                            <span class="blog-thumb-fallback">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($row['title']) ?></strong>
                        <div class="blog-slug-line"><?= e($row['slug']) ?></div>
                    </td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= format_date(post_published_datetime($row) ?? $row['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= url('admin/blog.php?edit=' . (int) $row['id']) ?>">Edit</a>
                        <?php if ($row['status'] === 'published'): ?>
                            <a href="<?= blog_post_url($row['slug']) ?>" target="_blank" rel="noopener">View</a>
                        <?php endif; ?>
                        <form method="post" class="inline-delete" onsubmit="return confirm('Move this story to trash?');">
                            <input type="hidden" name="blog_del_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" class="link-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script src="<?= url('assets/js/blog-admin.js') ?>"></script>
<?php require_once __DIR__ . '/footer.php'; ?>