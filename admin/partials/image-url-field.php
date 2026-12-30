<?php
/** Expects $imageUrlValue (string) and $id. */
?>
<div class="image-url-field" data-image-url-field data-endpoint="<?= e(url('admin/image-url-preview.php')) ?>">
    <label for="image-url-input"><?= $id ? 'Or replace with a photo link' : 'Or paste a photo link' ?></label>
    <div class="image-url-row">
        <input type="text" inputmode="url" id="image-url-input" name="image_url" value="<?= e($imageUrlValue) ?>"
               placeholder="https://www.instagram.com/p/... or https://www.facebook.com/..." autocomplete="off" spellcheck="false">
        <button type="button" class="btn ghost" data-image-url-preview>Preview</button>
    </div>
    <span class="field-caption">Paste a public Instagram or Facebook post link, or a direct image link. A copy of the photo is saved on the website. For posts with several photos, the first one is used.</span>
    <p class="image-url-status" data-image-url-status role="status" aria-live="polite" hidden></p>
    <img class="image-url-preview" data-image-url-img alt="Preview of the linked photo" hidden>
</div>
<script src="<?= url('assets/js/image-url-field.js') ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/image-url-field.js') ?: time() ?>" defer></script>
