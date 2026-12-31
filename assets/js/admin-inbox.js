(function () {
    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var existing = document.querySelector('script[src="' + src + '"]');
            if (existing) {
                resolve();
                return;
            }
            var script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    document.querySelectorAll('.inbox-export-pdf').forEach(function (button) {
        button.addEventListener('click', function () {
            var group = button.closest('.inbox-export-group');
            if (!group) {
                return;
            }
            var type = group.getAttribute('data-inbox-type') || 'export';
            var query = group.getAttribute('data-export-query') || '';
            var exportUrl = (window.HSF_ADMIN && window.HSF_ADMIN.exportBase) || '/admin/export.php';
            var fullUrl = exportUrl + (exportUrl.indexOf('?') >= 0 ? '&' : '?') + query + '&format=json';

            button.disabled = true;
            var originalText = button.textContent;
            button.textContent = 'Preparing…';

            loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.2/jspdf.umd.min.js')
                .then(function () {
                    return loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.4/jspdf.plugin.autotable.min.js');
                })
                .then(function () {
                    return fetch(fullUrl, { credentials: 'same-origin' });
                })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Export failed');
                    }
                    return response.json();
                })
                .then(function (data) {
                    var jsPDF = window.jspdf.jsPDF;
                    var doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });
                    var title = data.title || 'Export';
                    doc.setFontSize(14);
                    doc.text(title, 40, 36);
                    doc.setFontSize(10);
                    doc.setTextColor(93, 107, 124);
                    doc.text('Humara Shikshalya - ' + new Date().toLocaleString(), 40, 52);
                    doc.setTextColor(34, 33, 33);

                    doc.autoTable({
                        head: [data.headers || []],
                        body: data.rows || [],
                        startY: 64,
                        styles: { fontSize: 8, cellPadding: 4 },
                        headStyles: { fillColor: [14, 74, 122], textColor: 255 },
                        alternateRowStyles: { fillColor: [248, 251, 253] },
                        margin: { left: 40, right: 40 },
                    });

                    var slug = type.replace(/[^a-z0-9]+/gi, '-').toLowerCase();
                    doc.save(slug + '-' + new Date().toISOString().slice(0, 10) + '.pdf');
                })
                .catch(function (err) {
                    console.error(err);
                    alert('Could not create PDF. Please try Excel or CSV download.');
                })
                .finally(function () {
                    button.disabled = false;
                    button.textContent = originalText;
                });
        });
    });
})();