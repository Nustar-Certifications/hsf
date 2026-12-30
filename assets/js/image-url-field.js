(function () {
    var field = document.querySelector('[data-image-url-field]');
    if (!field) return;

    var form = field.closest('form');
    var input = field.querySelector('input[name="image_url"]');
    var button = field.querySelector('[data-image-url-preview]');
    var status = field.querySelector('[data-image-url-status]');
    var img = field.querySelector('[data-image-url-img]');
    var csrf = form.querySelector('input[name="csrf_token"]');
    var file = form.querySelector('input[type="file"]');
    var submit = form.querySelector('button[type="submit"]');
    var submitText = submit ? submit.textContent : '';
    var controller = null;
    var timer = null;
    var loaded = '';

    function show(message, isError) {
        status.textContent = message;
        status.hidden = !message;
        status.classList.toggle('is-error', !!isError);
    }

    function reset() {
        clearTimeout(timer);
        if (controller) controller.abort();
        controller = null;
        loaded = '';
        button.disabled = false;
        img.hidden = true;
        img.removeAttribute('src');
        show('');
    }

    function preview() {
        clearTimeout(timer);
        var value = input.value.trim();
        if (value && value === loaded) return;
        reset();
        if (!value) {
            show('Please paste a link first.', true);
            input.focus();
            return;
        }

        loaded = value;
        button.disabled = true;
        show('Loading photo…');

        var body = new FormData();
        body.append('image_url', value);
        body.append('csrf_token', csrf ? csrf.value : '');
        var current = controller = new AbortController();

        fetch(field.getAttribute('data-endpoint'), {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            signal: current.signal
        })
            .then(function (res) {
                if (res.redirected) throw new Error('session');
                return res.json();
            })
            .then(function (data) {
                if (current !== controller) return;
                if (!data.ok) {
                    loaded = '';
                    show(data.error || 'Could not load this photo.', true);
                    return;
                }
                img.src = data.src;
                img.hidden = false;
                show('Photo found (' + data.width + ' × ' + data.height + '). Save the form to add it.');
            })
            .catch(function (err) {
                if (current !== controller || err.name === 'AbortError') return;
                loaded = '';
                show(err.message === 'session'
                    ? 'Your session expired. Please log in again.'
                    : 'Could not load the preview. Please try again.', true);
            })
            .then(function () {
                if (current !== controller) return;
                controller = null;
                button.disabled = false;
            });
    }

    button.addEventListener('click', preview);

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            preview();
        }
    });

    input.addEventListener('input', function () {
        if (input.value.trim() === loaded && loaded) return;
        reset();
        if (/https?:\/\/\S+\.\S+/i.test(input.value)) {
            timer = setTimeout(preview, 800);
        }
    });

    form.addEventListener('submit', function () {
        clearTimeout(timer);
        var hasFile = file && file.files && file.files.length > 0;
        if (submit && input.value.trim() && (!hasFile || file.multiple)) {
            submit.textContent = 'Saving photo…';
        }
    });

    window.addEventListener('pageshow', function () {
        if (submit) submit.textContent = submitText;
    });
})();
