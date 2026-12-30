(() => {
    const title = document.getElementById('blog_title');
    const slug = document.getElementById('blog_slug');
    const form = document.getElementById('blog_admin_form');
    const slugTouched = slug && slug.value.trim() !== '';

    if (slug) {
        slug.addEventListener('input', () => {
            slug.dataset.touched = '1';
        });
    }

    if (title && slug) {
        title.addEventListener('input', () => {
            if (slug.dataset.touched === '1' && slug.value.trim() !== '') {
                return;
            }
            slug.value = title.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
        if (!slugTouched && title.value && !slug.value) {
            title.dispatchEvent(new Event('input'));
        }
    }

    if (form) {
        form.addEventListener('submit', () => {
            if (window.CKEDITOR) {
                Object.keys(CKEDITOR.instances).forEach((name) => {
                    CKEDITOR.instances[name].updateElement();
                });
            }
        });
    }
})();