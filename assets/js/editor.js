(() => {
    if (typeof CKEDITOR === 'undefined') {
        return;
    }

    CKEDITOR.addCss('h1,h2,h3,h4,h5,h6{font-weight:400;}strong,b{font-weight:700;}');

    const uploadUrl = window.HSF_EDITOR?.uploadUrl || '';
    const editorCss = window.HSF_EDITOR?.cssUrl || '';

    document.querySelectorAll('textarea.js-editor').forEach((el, index) => {
        if (!el.id) {
            el.id = 'js-editor-' + index;
        }

        CKEDITOR.replace(el.id, {
            versionCheck: false,
            height: Number(el.getAttribute('data-height') || 300),
            contentsCss: [CKEDITOR.getUrl('contents.css'), editorCss].filter(Boolean),
            extraPlugins: 'image2,colorbutton,font,justify',
            removePlugins: 'resize',
            allowedContent: true,
            format_tags: 'p;h1;h2;h3;h4;h5;h6;pre;div',
            coreStyles_bold: { element: 'strong', overrides: 'b' },
            filebrowserUploadMethod: 'form',
            filebrowserUploadUrl: uploadUrl,
            filebrowserImageUploadUrl: uploadUrl,
            toolbar: [
                { name: 'clipboard', items: ['Undo', 'Redo'] },
                { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                { name: 'colors', items: ['TextColor', 'BGColor'] },
                { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike'] },
                { name: 'paragraph', items: ['NumberedList', 'BulletedList', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'] },
                { name: 'insert', items: ['Image', 'Table'] },
                { name: 'links', items: ['Link', 'Unlink'] },
                { name: 'tools', items: ['Maximize', 'Source'] }
            ]
        });
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            Object.keys(CKEDITOR.instances).forEach((name) => {
                CKEDITOR.instances[name].updateElement();
            });

            const required = form.querySelectorAll('textarea.js-editor[data-required]');
            for (const area of required) {
                const inst = CKEDITOR.instances[area.id];
                const text = ((inst && inst.document.getBody().getText()) || area.value || '')
                    .replace(/\u00a0/g, ' ')
                    .trim();
                if (!text) {
                    event.preventDefault();
                    alert('Please add content in the editor before saving.');
                    inst?.focus();
                    return;
                }
            }
        });
    });
})();
