<?php
require_once __DIR__ . '/auth.php';
ensure_team_members_table();

$socialFields = team_profile_social_fields();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$item = [
    'name' => '',
    'role' => '',
    'is_leadership' => 0,
    'bio' => '',
    'image' => '',
    'status' => 'published',
    'sort_order' => 0,
];
foreach (array_keys($socialFields) as $field) {
    $item[$field] = '';
}

if ($id) {
    $stmt = db()->prepare('SELECT * FROM team_members WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('err', 'Team member not found.');
        header('Location: ' . url('admin/team.php'));
        exit;
    }
    $item = $found;
} else {
    $item['sort_order'] = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM team_members WHERE deleted_at IS NULL')->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $is_leadership = !empty($_POST['is_leadership']) ? 1 : 0;
    $bio = trim($_POST['bio'] ?? '');
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $image = $item['image'] ?? '';
    $oldImage = $image;
    $socials = [];
    $error = '';

    foreach ($socialFields as $field => $label) {
        $url = normalize_social_url((string) ($_POST[$field] ?? ''));
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid ' . $label . ' URL, or leave it blank.';
            break;
        }
        $socials[$field] = $url !== '' ? $url : null;
    }

    if ($error === '' && ($name === '' || $role === '')) {
        $error = 'Name and role are required.';
    }

    if ($error === '') {
        $uploadDir = ROOT_PATH . '/uploads/team';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowed, true) && $_FILES['image']['size'] <= 4 * 1024 * 1024) {
                $fileName = 'team-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . '/' . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image = url('uploads/team/' . $fileName);
                }
            } else {
                $error = 'Please upload a JPG, PNG or WEBP image under 4MB.';
            }
        } elseif (trim($_POST['image_url'] ?? '') !== '') {
            $image = trim($_POST['image_url']);
        }
    }

    if ($error === '') {
        $socialColumns = array_keys($socialFields);
        $socialValues = [];
        foreach ($socialColumns as $column) {
            $socialValues[] = $socials[$column] ?? null;
        }

        if ($id) {
            $socialSet = implode(', ', array_map(static fn (string $column): string => "`$column`=?", $socialColumns));
            $stmt = db()->prepare("UPDATE team_members SET name=?, role=?, is_leadership=?, bio=?, image=?, $socialSet, status=?, sort_order=? WHERE id=?");
            $stmt->execute(array_merge([
                $name,
                $role,
                $is_leadership,
                $bio !== '' ? $bio : null,
                $image !== '' ? $image : null,
            ], $socialValues, [
                $status,
                $sort_order,
                $id,
            ]));
            if ($oldImage && $image !== $oldImage) {
                delete_local_upload($oldImage);
            }
            flash('ok', 'Team member updated.');
        } else {
            $socialColsSql = implode(', ', array_map(static fn (string $column): string => "`$column`", $socialColumns));
            $socialPlaceholders = implode(', ', array_fill(0, count($socialColumns), '?'));
            $stmt = db()->prepare("INSERT INTO team_members (name, role, is_leadership, bio, image, $socialColsSql, status, sort_order) VALUES (?, ?, ?, ?, ?, $socialPlaceholders, ?, ?)");
            $stmt->execute(array_merge([
                $name,
                $role,
                $is_leadership,
                $bio !== '' ? $bio : null,
                $image !== '' ? $image : null,
            ], $socialValues, [
                $status,
                $sort_order,
            ]));
            flash('ok', 'Team member saved.');
        }
        header('Location: ' . url('admin/team.php'));
        exit;
    }

    flash('err', $error);
    $item = compact('name', 'role', 'is_leadership', 'bio', 'image', 'status', 'sort_order') + $socials + ['id' => $id];
}

$adminTitle = $id ? 'Edit team member' : 'Add team member';
$adminPage = 'team';
require_once __DIR__ . '/header.php';
?>

<h1><?= $id ? 'Edit team member' : 'Add team member' ?></h1>
<p class="lead">Regular members use the photo-on-top card. Tick leadership for Founder / Co-founder so they appear in the wider cards at the top of the Team page. Social links are optional.</p>

<form class="admin-form" method="post" enctype="multipart/form-data">
    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
    <div class="form-row">
        <label><span class="field-label">Name <?= required_mark() ?></span>
            <input type="text" name="name" required value="<?= e($item['name']) ?>" placeholder="Priya Kapoor">
        </label>
        <label><span class="field-label">Role / designation <?= required_mark() ?></span>
            <input type="text" name="role" required value="<?= e($item['role']) ?>" placeholder="Programme Lead">
        </label>
    </div>
    <label class="check-row">
        <input type="checkbox" name="is_leadership" value="1" <?= !empty($item['is_leadership']) ? 'checked' : '' ?>>
        <span>Leadership card (Founder / Co-founder)</span>
    </label>
    <p class="lead" style="margin-top:-8px">Leadership cards sit above the team grid, with the photo on the left and details on the right.</p>
    <label>Short bio
        <textarea name="bio" rows="4" placeholder="One or two lines about their work with Humara Shikshalya."><?= e($item['bio'] ?? '') ?></textarea>
    </label>
    <div class="form-row">
        <label>Upload photo
            <input type="file" name="image" accept="image/*">
        </label>
        <label>Or paste photo URL
            <input type="text" name="image_url" value="<?= e($item['image'] ?? '') ?>" placeholder="https://...">
        </label>
    </div>
    <?php if (!empty($item['image'])): ?>
        <p class="lead">Current photo: <img class="thumb" src="<?= e($item['image']) ?>" alt="<?= e(image_alt_for_page('team', $item['name'] ?? 'Team member')) ?>"></p>
    <?php endif; ?>

    <h2 style="margin:28px 0 8px;font-size:18px">Social links (optional)</h2>
    <p class="lead" style="margin-top:0">Add Facebook, Instagram, X, YouTube, LinkedIn or Threads. Leave a field blank to hide that icon on the Team page.</p>
    <div class="form-row">
        <?php foreach ($socialFields as $field => $label): ?>
            <label><?= e($label) ?>
                <input type="text" inputmode="url" name="<?= e($field) ?>" value="<?= e($item[$field] ?? '') ?>" placeholder="https://...">
            </label>
        <?php endforeach; ?>
    </div>

    <div class="form-row">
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
    <button class="btn" type="submit">Save member</button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
