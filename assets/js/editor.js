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

        const isBlogEditor = el.getAttribute('data-blog-editor') === '1';
        const editorConfig = {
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
        };

        if (isBlogEditor) {
            editorConfig.removeDialogTabs = 'image:advanced';
            editorConfig.extraAllowedContent = 'u; a[!href,target,rel](hsf-link-plain){text-decoration}; strong; em; b; i; span{text-decoration}';
        }

        const instance = CKEDITOR.replace(el.id, editorConfig);

        if (isBlogEditor) {
            CKEDITOR.on('dialogDefinition', (ev) => {
                if (ev.data.name === 'link' && ev.data.definition.getContents('info')) {
                    const info = ev.data.definition.getContents('info');
                    info.add({
                        type: 'checkbox',
                        id: 'hsfLinkUnderline',
                        label: 'Underline this link',
                        default: 'checked',
                        setup(data) {
                            if (!data.advanced) {
                                data.advanced = {};
                            }
                            const cls = String(data.advanced.advCSSClasses || '');
                            this.setValue(cls.indexOf('hsf-link-plain') === -1);
                        },
                        commit(data) {
                            if (!data.advanced) {
                                data.advanced = {};
                            }
                            const parts = String(data.advanced.advCSSClasses || '')
                                .split(/\s+/)
                                .filter((c) => c && c !== 'hsf-link-plain');
                            if (!this.getValue()) {
                                parts.push('hsf-link-plain');
                            }
                            data.advanced.advCSSClasses = parts.join(' ');
                        }
                    }, 'linkType');
                }
                if (ev.data.name !== 'image' && ev.data.name !== 'image2') {
                    return;
                }
                const info = ev.data.definition.getContents('info');
                if (!info) {
                    return;
                }
                const altField = info.get('txtAlt') || info.get('alt');
                if (!altField) {
                    return;
                }
                const originalSetup = altField.setup;
                altField.setup = function setupAlt() {
                    if (originalSetup) {
                        originalSetup.apply(this, arguments);
                    }
                    const val = (this.getValue && this.getValue()) ? String(this.getValue()).trim() : '';
                    const titleEl = document.getElementById('blog_title');
                    const title = titleEl ? String(titleEl.value || '').trim() : '';
                    const looksFile = /\.(jpe?g|png|gif|webp|svg)$/i.test(val) || /[\\/]/.test(val);
                    if ((!val || looksFile) && title && this.setValue) {
                        this.setValue(title);
                    }
                };
            });
            instance.on('instanceReady', () => {
                const ed = instance;
                if (ed.filter && ed.filter.allow) {
                    ed.filter.allow('a[!href,target,rel](hsf-link-plain){text-decoration}', 'hsfLink');
                }
            });
        }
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
