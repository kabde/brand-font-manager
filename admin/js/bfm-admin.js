/**
 * Brand Font Manager — Admin JS
 */
jQuery(function($) {
    'use strict';

    var googleFontsLoaded = {};

    /* ── Live Preview ─────────────────────────────────────────────────────── */

    function loadGoogleFont(fontName) {
        if (!fontName) return;
        // Skip system fonts
        var systemFonts = ['Arial','Georgia','Times New Roman','Verdana','Courier New','Trebuchet MS','Impact','Comic Sans MS'];
        if (systemFonts.indexOf(fontName) !== -1) return;
        if (googleFontsLoaded[fontName]) return;

        var linkId = 'bfm-gf-' + fontName.replace(/\s+/g, '-').toLowerCase();
        if (document.getElementById(linkId)) {
            googleFontsLoaded[fontName] = true;
            return;
        }

        var link = document.createElement('link');
        link.id = linkId;
        link.rel = 'stylesheet';
        link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(fontName) + ':wght@100;200;300;400;500;600;700;800;900&display=swap';
        document.head.appendChild(link);
        googleFontsLoaded[fontName] = true;
    }

    function updatePreview() {
        var headingFont   = $('#bfm-font-heading').val();
        var bodyFont      = $('#bfm-font-body').val();
        var buttonFont    = $('#bfm-font-button').val();
        var headingWeight = $('#bfm-heading-weight').val();
        var bodyWeight    = $('#bfm-body-weight').val();
        var buttonWeight  = $('#bfm-button-weight').val();

        loadGoogleFont(headingFont);
        loadGoogleFont(bodyFont);
        loadGoogleFont(buttonFont);

        $('#bfm-preview-heading').css({
            'font-family': '"' + headingFont + '", sans-serif',
            'font-weight': headingWeight
        });
        $('#bfm-preview-body').css({
            'font-family': '"' + bodyFont + '", sans-serif',
            'font-weight': bodyWeight
        });
        $('#bfm-preview-button').css({
            'font-family': '"' + buttonFont + '", sans-serif',
            'font-weight': buttonWeight
        });
    }

    $('.bfm-font-select, .bfm-weight-select').on('change', updatePreview);
    // Initial preview
    updatePreview();

    /* ── Font Upload ──────────────────────────────────────────────────────── */

    $('#bfm-upload-btn').on('click', function() {
        var btn = $(this);
        var name   = $('#bfm-font-name').val().trim();
        var weight = $('#bfm-font-weight').val();
        var fileInput = $('#bfm-font-file')[0];

        if (!name) {
            showUploadMessage('Veuillez entrer un nom de police.', 'error');
            return;
        }
        if (!fileInput.files.length) {
            showUploadMessage('Veuillez sélectionner un fichier.', 'error');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'bfm_upload_font');
        formData.append('nonce', bfmAdmin.nonce);
        formData.append('font_name', name);
        formData.append('font_weight', weight);
        formData.append('font_file', fileInput.files[0]);

        btn.prop('disabled', true).text('Upload en cours...');

        $.ajax({
            url: bfmAdmin.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var pct = Math.round(e.loaded / e.total * 100);
                        btn.text('Upload... ' + pct + '%');
                    }
                });
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    showUploadMessage(response.data.message, 'success');
                    setTimeout(function() { location.reload(); }, 1000);
                } else {
                    showUploadMessage(response.data, 'error');
                    btn.prop('disabled', false).text('Uploader la police');
                }
            },
            error: function() {
                showUploadMessage('Erreur de connexion.', 'error');
                btn.prop('disabled', false).text('Uploader la police');
            }
        });
    });

    function showUploadMessage(msg, type) {
        var cls = type === 'success' ? 'notice-success' : 'notice-error';
        $('#bfm-upload-message').html('<div class="notice ' + cls + ' inline"><p>' + msg + '</p></div>').show();
    }

    /* ── Font Delete ──────────────────────────────────────────────────────── */

    $(document).on('click', '.bfm-delete-font', function() {
        if (!confirm('Supprimer cette police ?')) return;

        var btn = $(this);
        var index = btn.data('index');

        btn.prop('disabled', true).text('Suppression...');

        $.post(bfmAdmin.ajaxurl, {
            action: 'bfm_delete_font',
            nonce: bfmAdmin.nonce,
            font_index: index
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data);
                btn.prop('disabled', false).text('Supprimer');
            }
        });
    });

    /* ── Scanner ──────────────────────────────────────────────────────────── */

    $('#bfm-scan-btn').on('click', function() {
        var btn = $(this);
        var results = $('#bfm-scan-results');

        btn.prop('disabled', true).text('Scan en cours...');
        results.html('<p style="color:#6b7280;">Analyse des polices...</p>').show();

        $.post(bfmAdmin.ajaxurl, {
            action: 'bfm_scan_fonts',
            nonce: bfmAdmin.nonce
        }, function(response) {
            btn.prop('disabled', false).text('Scanner le site');

            if (response.success && response.data) {
                renderScanResults(response.data);
            } else {
                results.html('<div class="notice notice-error inline"><p>' + (response.data || 'Erreur') + '</p></div>');
            }
        }).fail(function() {
            btn.prop('disabled', false).text('Scanner le site');
            results.html('<div class="notice notice-error inline"><p>Erreur de connexion.</p></div>');
        });
    });

    function renderScanResults(data) {
        var html = '';

        if (data.google_fonts && data.google_fonts.length) {
            html += '<h3 style="margin:16px 0 8px;">Google Fonts d\u00e9tect\u00e9es</h3>';
            html += '<table class="widefat striped"><thead><tr><th>Police</th><th>Source</th><th>Handle</th></tr></thead><tbody>';
            for (var i = 0; i < data.google_fonts.length; i++) {
                var gf = data.google_fonts[i];
                html += '<tr><td><strong>' + escHtml(gf.family) + '</strong></td><td>' + escHtml(gf.source) + '</td><td><code>' + escHtml(gf.handle) + '</code></td></tr>';
            }
            html += '</tbody></table>';
        }

        if (data.custom_fonts && data.custom_fonts.length) {
            html += '<h3 style="margin:16px 0 8px;">Polices personnalis\u00e9es d\u00e9tect\u00e9es</h3>';
            html += '<table class="widefat striped"><thead><tr><th>Police</th><th>Source</th><th>Handle</th></tr></thead><tbody>';
            for (var j = 0; j < data.custom_fonts.length; j++) {
                var cf = data.custom_fonts[j];
                html += '<tr><td><strong>' + escHtml(cf.family) + '</strong></td><td>' + escHtml(cf.source) + '</td><td><code>' + escHtml(cf.handle) + '</code></td></tr>';
            }
            html += '</tbody></table>';
        }

        if (!html) {
            html = '<p style="color:#6b7280;">Aucune police externe d\u00e9tect\u00e9e.</p>';
        }

        var total = (data.google_fonts ? data.google_fonts.length : 0) + (data.custom_fonts ? data.custom_fonts.length : 0);
        html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:12px 16px;margin-bottom:16px;"><strong>' + total + ' police(s)</strong> d\u00e9tect\u00e9e(s) sur votre site.</div>' + html;

        $('#bfm-scan-results').html(html);
    }

    function escHtml(str) {
        if (!str) return '';
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
});
