<?php
require_once __DIR__ . '/auth.php';
ensure_founder_settings_table();

$founder = founder_settings();
$socialFields = team_social_fields();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $socials = [];
    $error = '';

    foreach ($socialFields as $field => $label) {
        $url = normalize_social_url((string) ($_POST[$field] ?? ''));
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            $error = $label . ' must be a valid URL (https://...).';
            break;
        }
        $socials[$field] = $url !== '' ? $url : null;
    }

    if ($error === '') {
        $stmt = db()->prepare('UPDATE founder_settings SET
            social_facebook = ?, social_instagram = ?, social_linkedin = ?,
            social_twitter = ?, social_youtube = ?, social_whatsapp = ?
            WHERE id = 1');
        $stmt->execute([
            $socials['social_facebook'],
            $socials['social_instagram'],
            $socials['social_linkedin'],
            $socials['social_twitter'],
            $socials['social_youtube'],
            $socials['social_whatsapp'],
        ]);
        flash('ok', 'Founder social links updated.');
        header('Location: ' . url('admin/founder-form.php'));
        exit;
    }

    flash('err', $error);
    $founder = $socials + ['id' => 1];
}

$adminTitle = 'Founder — About page';
$adminPage = 'founder';
require_once __DIR__ . '/header.php';
?>

<h1>Founder social links</h1>
<p class="lead">Personal profiles shown next to <strong>Ashish Sharma</strong> on the About page (Founder’s desk). Paste a full link such as <code>https://x.com/username</code>. Leave blank to hide an icon.</p>

<form class="admin-form" method="post">
    <div class="form-row">
        <?php foreach ($socialFields as $field => $label): ?>
            <label><?= e($label) ?>
                <input type="text" inputmode="url" name="<?= e($field) ?>" value="<?= e($founder[$field] ?? '') ?>" placeholder="<?= $field === 'social_twitter' ? 'https://x.com/username' : 'https://...' ?>">
            </label>
        <?php endforeach; ?>
    </div>
    <button class="btn" type="submit">Save links</button>
    <a class="btn ghost" href="<?= url('about.php') ?>" target="_blank">Preview About page</a>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>