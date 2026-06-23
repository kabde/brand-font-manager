/**
 * Brand Font Manager — Admin JS
 */
jQuery(function($) {
    'use strict';

    var __ = wp.i18n.__;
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

    /* ── Font Pairings ───────────────────────────────────────────────────── */

    var pairings = [
        { heading: 'Poppins', body: 'Inter', label: __('Modern & Clean', 'brand-font-manager'), desc: __('The most popular duo for modern websites.', 'brand-font-manager') },
        { heading: 'Playfair Display', body: 'Lato', label: __('Elegant & Readable', 'brand-font-manager'), desc: __('Perfect for lifestyle and luxury blogs.', 'brand-font-manager') },
        { heading: 'Montserrat', body: 'Open Sans', label: __('Classic & Universal', 'brand-font-manager'), desc: __('Safe combination for any type of site.', 'brand-font-manager') },
        { heading: 'Oswald', body: 'Roboto', label: __('Bold & Technical', 'brand-font-manager'), desc: __('Ideal for tech sites and startups.', 'brand-font-manager') },
        { heading: 'Raleway', body: 'Nunito', label: __('Soft & Rounded', 'brand-font-manager'), desc: __('Friendly and accessible vibe.', 'brand-font-manager') },
        { heading: 'Space Grotesk', body: 'DM Sans', label: __('Futuristic & Minimal', 'brand-font-manager'), desc: __('Modern and clean design system.', 'brand-font-manager') },
        { heading: 'Outfit', body: 'Inter', label: __('Geometric & Pro', 'brand-font-manager'), desc: __('For agencies and SaaS.', 'brand-font-manager') },
        { heading: 'Bricolage Grotesque', body: 'Plus Jakarta Sans', label: __('Creative & Original', 'brand-font-manager'), desc: __('Stand out with character.', 'brand-font-manager') },
        { heading: 'Merriweather', body: 'Inter', label: __('Serif & Sans', 'brand-font-manager'), desc: __('Contrast for long reads + navigation.', 'brand-font-manager') },
        { heading: 'Sora', body: 'Manrope', label: __('Startup & Product', 'brand-font-manager'), desc: __('The choice for apps and dashboards.', 'brand-font-manager') },
    ];

    function renderPairings() {
        var container = document.getElementById('bfm-pairings');
        if (!container) return;

        container.innerHTML = pairings.map(function(p, i) {
            return '<div class="bfm-pairing-card" data-index="' + i + '" style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;cursor:pointer;transition:all 150ms;" onmouseover="this.style.borderColor=\'#ffc45e\';this.style.boxShadow=\'0 4px 12px rgba(0,0,0,0.08)\'" onmouseout="this.style.borderColor=\'#e5e7eb\';this.style.boxShadow=\'none\'">' +
                '<div style="margin-bottom:8px;">' +
                    '<span style="font-family:\'' + p.heading + '\',sans-serif;font-size:18px;font-weight:700;display:block;margin-bottom:2px;">' + p.heading + '</span>' +
                    '<span style="font-family:\'' + p.body + '\',sans-serif;font-size:13px;color:#6b7280;">' + p.body + '</span>' +
                '</div>' +
                '<div style="font-size:12px;font-weight:600;color:#1d2327;margin-bottom:2px;">' + p.label + '</div>' +
                '<div style="font-size:11px;color:#9ca3af;">' + p.desc + '</div>' +
            '</div>';
        }).join('');

        // Click handler
        container.querySelectorAll('.bfm-pairing-card').forEach(function(card) {
            card.addEventListener('click', function() {
                var idx = parseInt(this.dataset.index);
                var p = pairings[idx];
                // Set the selects
                var headingSelect = document.querySelector('select[name="bfm_settings[font_heading]"]');
                var bodySelect = document.querySelector('select[name="bfm_settings[font_body]"]');
                var buttonSelect = document.querySelector('select[name="bfm_settings[font_button]"]');
                if (headingSelect) headingSelect.value = p.heading;
                if (bodySelect) bodySelect.value = p.body;
                if (buttonSelect) buttonSelect.value = p.body;

                // Visual feedback
                container.querySelectorAll('.bfm-pairing-card').forEach(function(c) {
                    c.style.borderColor = '#e5e7eb';
                    c.style.background = '#fff';
                });
                this.style.borderColor = '#ffc45e';
                this.style.background = '#fffbeb';

                // Trigger preview update
                if (typeof updatePreview === 'function') updatePreview();
                // Recalculate performance score
                if (typeof calculatePerfScore === 'function') calculatePerfScore();
                // Load Google Fonts for preview
                loadGoogleFont(p.heading);
                loadGoogleFont(p.body);
            });
        });

        // Preload fonts for pairing cards
        pairings.forEach(function(p) {
            loadGoogleFont(p.heading);
            loadGoogleFont(p.body);
        });
    }

    /* ── Performance Score ────────────────────────────────────────────────── */

    function calculatePerfScore() {
        var scoreEl = document.getElementById('bfm-score-circle');
        var detailsEl = document.getElementById('bfm-score-items');
        if (!scoreEl || !detailsEl) return;

        var headingFont = document.querySelector('select[name="bfm_settings[font_heading]"]');
        var bodyFont = document.querySelector('select[name="bfm_settings[font_body]"]');
        var buttonFont = document.querySelector('select[name="bfm_settings[font_button]"]');

        if (!headingFont) return;

        var h = headingFont.value || 'Poppins';
        var b = bodyFont ? bodyFont.value : 'Inter';
        var btn = buttonFont ? buttonFont.value : 'Inter';

        var systemFonts = ['Arial', 'Georgia', 'Times New Roman', 'Verdana', 'Courier New', 'Trebuchet MS', 'Impact', 'Comic Sans MS'];

        // Count unique font families
        var families = {};
        [h, b, btn].forEach(function(f) { families[f] = true; });
        var familyCount = Object.keys(families).length;

        // Count Google Fonts (non-system)
        var googleCount = 0;
        Object.keys(families).forEach(function(f) {
            if (systemFonts.indexOf(f) === -1) googleCount++;
        });

        // Estimate weight count (each Google Font loads ~5 weights by default)
        var weightCount = googleCount * 5;

        // Estimate file size (avg ~25KB per weight for woff2)
        var estimatedSize = weightCount * 25;

        // Calculate score (0-100)
        var score = 100;
        var items = [];

        // Family penalty
        if (familyCount === 1) { items.push('\u2705 ' + __('1 family — excellent', 'brand-font-manager')); }
        else if (familyCount === 2) { items.push('\u2705 ' + __('2 families — optimal', 'brand-font-manager')); }
        else if (familyCount === 3) { score -= 15; items.push('\u26a0\ufe0f ' + __('3 families — acceptable', 'brand-font-manager')); }
        else { score -= 30; items.push('\u274c ' + familyCount + ' ' + __('families — too many', 'brand-font-manager')); }

        // Google Fonts penalty
        if (googleCount === 0) { items.push('\u2705 ' + __('System fonts only — ultra fast', 'brand-font-manager')); }
        else if (googleCount <= 2) { items.push('\u2705 ' + googleCount + ' ' + __('Google Font(s) — good', 'brand-font-manager')); }
        else { score -= 20; items.push('\u26a0\ufe0f ' + googleCount + ' ' + __('Google Fonts — reduce if possible', 'brand-font-manager')); }

        // Weight penalty
        if (weightCount <= 6) { items.push('\u2705 ~' + weightCount + ' ' + __('weights — light', 'brand-font-manager')); }
        else if (weightCount <= 10) { score -= 10; items.push('\u26a0\ufe0f ~' + weightCount + ' ' + __('weights — moderate', 'brand-font-manager')); }
        else { score -= 25; items.push('\u274c ~' + weightCount + ' ' + __('weights — heavy', 'brand-font-manager')); }

        // Size estimate
        if (estimatedSize < 100) { items.push('\u2705 ~' + estimatedSize + ' KB — ' + __('fast', 'brand-font-manager')); }
        else if (estimatedSize < 200) { score -= 5; items.push('\u26a0\ufe0f ~' + estimatedSize + ' KB — ' + __('acceptable', 'brand-font-manager')); }
        else { score -= 15; items.push('\u274c ~' + estimatedSize + ' KB — ' + __('slow', 'brand-font-manager')); }

        // Same font for body & button bonus
        if (b === btn) { score += 5; items.push('\u2705 ' + __('Body = Buttons — saves requests', 'brand-font-manager')); }

        score = Math.max(0, Math.min(100, score));

        // Grade
        var grade, color;
        if (score >= 90) { grade = 'A'; color = '#22c55e'; }
        else if (score >= 75) { grade = 'B'; color = '#84cc16'; }
        else if (score >= 60) { grade = 'C'; color = '#f59e0b'; }
        else if (score >= 40) { grade = 'D'; color = '#f97316'; }
        else { grade = 'F'; color = '#ef4444'; }

        scoreEl.textContent = grade;
        scoreEl.style.background = color;
        detailsEl.innerHTML = items.join('<br>');
    }

    // Hook performance score into font select changes
    ['font_heading', 'font_body', 'font_button'].forEach(function(name) {
        var sel = document.querySelector('select[name="bfm_settings[' + name + ']"]');
        if (sel) sel.addEventListener('change', function() { calculatePerfScore(); });
    });

    // Init pairings and performance score
    renderPairings();
    calculatePerfScore();

    /* ── Font Upload ──────────────────────────────────────────────────────── */

    $('#bfm-upload-btn').on('click', function() {
        var btn = $(this);
        var name   = $('#bfm-font-name').val().trim();
        var weight = $('#bfm-font-weight').val();
        var fileInput = $('#bfm-font-file')[0];

        if (!name) {
            showUploadMessage(__('Please enter a font name.', 'brand-font-manager'), 'error');
            return;
        }
        if (!fileInput.files.length) {
            showUploadMessage(__('Please select a file.', 'brand-font-manager'), 'error');
            return;
        }

        var formData = new FormData();
        formData.append('action', 'bfm_upload_font');
        formData.append('nonce', bfmAdmin.nonce);
        formData.append('font_name', name);
        formData.append('font_weight', weight);
        formData.append('font_file', fileInput.files[0]);

        btn.prop('disabled', true).text(__('Uploading...', 'brand-font-manager'));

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
                        btn.text(__('Upload...', 'brand-font-manager') + ' ' + pct + '%');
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
                    btn.prop('disabled', false).text(__('Upload font', 'brand-font-manager'));
                }
            },
            error: function() {
                showUploadMessage(__('Connection error.', 'brand-font-manager'), 'error');
                btn.prop('disabled', false).text(__('Upload font', 'brand-font-manager'));
            }
        });
    });

    function showUploadMessage(msg, type) {
        var cls = type === 'success' ? 'notice-success' : 'notice-error';
        $('#bfm-upload-message').html('<div class="notice ' + cls + ' inline"><p>' + msg + '</p></div>').show();
    }

    /* ── Font Delete ──────────────────────────────────────────────────────── */

    $(document).on('click', '.bfm-delete-font', function() {
        if (!confirm(__('Delete this font?', 'brand-font-manager'))) return;

        var btn = $(this);
        var index = btn.data('index');

        btn.prop('disabled', true).text(__('Deleting...', 'brand-font-manager'));

        $.post(bfmAdmin.ajaxurl, {
            action: 'bfm_delete_font',
            nonce: bfmAdmin.nonce,
            font_index: index
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data);
                btn.prop('disabled', false).text(__('Delete', 'brand-font-manager'));
            }
        });
    });

    /* ── Scanner ──────────────────────────────────────────────────────────── */

    $('#bfm-scan-btn').on('click', function() {
        var btn = $(this);
        var results = $('#bfm-scan-results');

        btn.prop('disabled', true).text(__('Scanning...', 'brand-font-manager'));
        results.html('<p style="color:#6b7280;">' + __('Analyzing fonts...', 'brand-font-manager') + '</p>').show();

        $.post(bfmAdmin.ajaxurl, {
            action: 'bfm_scan_fonts',
            nonce: bfmAdmin.nonce
        }, function(response) {
            btn.prop('disabled', false).text(__('Scan site', 'brand-font-manager'));

            if (response.success && response.data) {
                renderScanResults(response.data);
            } else {
                results.html('<div class="notice notice-error inline"><p>' + (response.data || __('Error', 'brand-font-manager')) + '</p></div>');
            }
        }).fail(function() {
            btn.prop('disabled', false).text(__('Scan site', 'brand-font-manager'));
            results.html('<div class="notice notice-error inline"><p>' + __('Connection error.', 'brand-font-manager') + '</p></div>');
        });
    });

    function renderScanResults(data) {
        var html = '';

        if (data.google_fonts && data.google_fonts.length) {
            html += '<h3 style="margin:16px 0 8px;">' + __('Google Fonts detected', 'brand-font-manager') + '</h3>';
            html += '<table class="widefat striped"><thead><tr><th>' + __('Font', 'brand-font-manager') + '</th><th>' + __('Source', 'brand-font-manager') + '</th><th>Handle</th></tr></thead><tbody>';
            for (var i = 0; i < data.google_fonts.length; i++) {
                var gf = data.google_fonts[i];
                html += '<tr><td><strong>' + escHtml(gf.family) + '</strong></td><td>' + escHtml(gf.source) + '</td><td><code>' + escHtml(gf.handle) + '</code></td></tr>';
            }
            html += '</tbody></table>';
        }

        if (data.custom_fonts && data.custom_fonts.length) {
            html += '<h3 style="margin:16px 0 8px;">' + __('Custom fonts detected', 'brand-font-manager') + '</h3>';
            html += '<table class="widefat striped"><thead><tr><th>' + __('Font', 'brand-font-manager') + '</th><th>' + __('Source', 'brand-font-manager') + '</th><th>Handle</th></tr></thead><tbody>';
            for (var j = 0; j < data.custom_fonts.length; j++) {
                var cf = data.custom_fonts[j];
                html += '<tr><td><strong>' + escHtml(cf.family) + '</strong></td><td>' + escHtml(cf.source) + '</td><td><code>' + escHtml(cf.handle) + '</code></td></tr>';
            }
            html += '</tbody></table>';
        }

        if (!html) {
            html = '<p style="color:#6b7280;">' + __('No external fonts detected.', 'brand-font-manager') + '</p>';
        }

        var total = (data.google_fonts ? data.google_fonts.length : 0) + (data.custom_fonts ? data.custom_fonts.length : 0);
        html = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:12px 16px;margin-bottom:16px;"><strong>' + total + ' ' + __('font(s)', 'brand-font-manager') + '</strong> ' + __('detected on your site.', 'brand-font-manager') + '</div>' + html;

        $('#bfm-scan-results').html(html);
    }

    function escHtml(str) {
        if (!str) return '';
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    /* ── Load full Google Fonts catalog via AJAX ────────────────────────── */

    function loadFullGoogleFontsList() {
        if (typeof bfmAdmin === 'undefined' || !bfmAdmin.ajaxurl) return;

        var fd = new FormData();
        fd.append('action', 'bfm_get_google_fonts');
        fd.append('nonce', bfmAdmin.nonce);

        fetch(bfmAdmin.ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(resp) {
                if (!resp.success || !resp.data) return;
                var fonts = resp.data;
                var fontNames = Object.keys(fonts).sort();
                if (fontNames.length <= 30) return; // Already have enough

                // Update all font selects
                $('.bfm-font-select').each(function() {
                    var $select = $(this);
                    var currentVal = $select.val();

                    // Find or create Google Fonts optgroup
                    var $optgroup = $select.find('optgroup[label="Google Fonts"]');
                    if (!$optgroup.length) return;

                    // Rebuild Google Fonts options
                    var html = '';
                    for (var i = 0; i < fontNames.length; i++) {
                        var f = fontNames[i];
                        var sel = (f === currentVal) ? ' selected' : '';
                        html += '<option value="' + escHtml(f) + '"' + sel + '>' + escHtml(f) + '</option>';
                    }
                    $optgroup.html(html);

                    // Restore value
                    $select.val(currentVal);
                });

                // Also update advanced tab selects if they exist
                $('.bfm-adv-font-select').each(function() {
                    var $select = $(this);
                    var currentVal = $select.val();
                    var $optgroup = $select.find('optgroup[label="Google Fonts"]');
                    if (!$optgroup.length) return;
                    var html = '';
                    for (var i = 0; i < fontNames.length; i++) {
                        var f = fontNames[i];
                        var sel = (f === currentVal) ? ' selected' : '';
                        html += '<option value="' + escHtml(f) + '"' + sel + '>' + escHtml(f) + '</option>';
                    }
                    $optgroup.html(html);
                    $select.val(currentVal);
                });

                console.log('[BFM] Loaded ' + fontNames.length + ' Google Fonts');
            })
            .catch(function() {
                // Silently fail — keep the initial 30 fonts
            });
    }

    // Load the full list after page is ready
    setTimeout(loadFullGoogleFontsList, 500);
});
