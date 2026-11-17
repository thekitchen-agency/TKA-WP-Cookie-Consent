jQuery(document).ready(function($) {
    'use strict';

    // Tab navigation with sessionStorage persistence across options.php reloads
    var $tabs = $('#tka-settings-tabs .nav-tab');
    var $panels = $('.tka-tab-panel');
    var STORAGE_KEY = 'tka_cookie_consent_active_tab';

    function activateTab(tabId) {
        var $targetTab = $tabs.filter('[data-tab="' + tabId + '"]');
        var $targetPanel = $('#' + tabId);
        if (!$targetTab.length || !$targetPanel.length) {
            return;
        }
        $tabs.removeClass('nav-tab-active');
        $targetTab.addClass('nav-tab-active');
        $panels.hide();
        $targetPanel.show();
        try {
            sessionStorage.setItem(STORAGE_KEY, tabId);
        } catch (e) {}
    }

    if ($tabs.length) {
        $tabs.on('click', function(e) {
            e.preventDefault();
            var tabId = $(this).attr('data-tab');
            activateTab(tabId);
        });

        var initialTab = '';
        if (window.location.hash && window.location.hash.indexOf('#tab-') === 0) {
            initialTab = window.location.hash.substring(1);
        } else {
            try {
                initialTab = sessionStorage.getItem(STORAGE_KEY) || '';
            } catch (e) {}
        }
        if (initialTab) {
            activateTab(initialTab);
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) {
            return '';
        }
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    var $btn = $('#tka-scan-btn');
    var $loader = $('#tka-scan-loader');
    var $results = $('#tka-scan-results');
    var $urlsInput = $('#tka-scan-urls');

    if ($btn.length) {
        $btn.on('click', function() {
            $btn.prop('disabled', true);
            $loader.show();
            $results.html('<p>' + escapeHtml(tkaConsentAdmin.labels.scanning) + '</p>');

            $.post(tkaConsentAdmin.ajaxUrl, {
                action: 'tka_scan_scripts',
                nonce: tkaConsentAdmin.nonce,
                urls: $urlsInput.length ? $urlsInput.val() : ''
            })
            .done(function(response) {
                $loader.hide();
                $btn.prop('disabled', false);

                if (!response.success) {
                    var msg = (response.data && response.data.message) ? response.data.message : tkaConsentAdmin.labels.unknownError;
                    var errorMsg = tkaConsentAdmin.labels.scanFailed.replace('%s', escapeHtml(msg));
                    $results.html('<div class="notice notice-error inline"><p>' + errorMsg + '</p></div>');
                    return;
                }

                var scripts = response.data.scripts || [];
                var detectedCount = response.data.detected_services_count || 0;

                if (!scripts.length) {
                    $results.html('<p>' + escapeHtml(tkaConsentAdmin.labels.noScripts) + '</p>');
                    return;
                }

                renderResults(scripts, detectedCount);
            })
            .fail(function(xhr, status, error) {
                $loader.hide();
                $btn.prop('disabled', false);
                var errorMsg = tkaConsentAdmin.labels.scanFailed.replace('%s', escapeHtml(error));
                $results.html('<div class="notice notice-error inline"><p>' + errorMsg + '</p></div>');
            });
        });
    }

    function getSignature(script) {
        if (script.type === 'external' || script.type === 'iframe') {
            try {
                var url = new URL(script.src);
                return url.hostname.replace('www.', '');
            } catch (e) {
                return script.name || '';
            }
        } else {
            var content = script.full_content || '';
            if (content.indexOf('gtag') !== -1 || content.indexOf('dataLayer') !== -1) {
                return 'gtag';
            }
            if (content.indexOf('fbq') !== -1) {
                return 'fbq';
            }
            return '';
        }
    }

    function renderResults(scripts, detectedCount) {
        var labels = tkaConsentAdmin.labels;
        var html = '';

        if (labels.policyUpdated) {
            html += '<div class="notice notice-success inline" style="margin: 0 0 12px 0;"><p>'
                + escapeHtml(labels.policyUpdated.replace('%d', detectedCount))
                + '</p></div>';
        }

        html += '<table class="wp-list-table widefat fixed striped posts" style="margin-top: 15px;">';
        html += '<thead><tr>';
        html += '<th style="width: 100px;">' + escapeHtml(labels.type) + '</th>';
        html += '<th>' + escapeHtml(labels.script) + '</th>';
        html += '<th style="width: 150px;">' + escapeHtml(labels.suggestedCategory) + '</th>';
        html += '<th style="width: 120px;">' + escapeHtml(labels.status) + '</th>';
        html += '<th style="width: 180px;">' + escapeHtml(labels.actions) + '</th>';
        html += '</tr></thead>';
        html += '<tbody>';

        scripts.forEach(function(script, index) {
            var typeBadge = script.type === 'external'
                ? labels.external
                : (script.type === 'iframe' ? 'Iframe' : (script.type === 'gtm' ? 'GTM Tag' : labels.inline));
            var displayContent = '';
            if (script.type === 'external' || script.type === 'iframe' || script.type === 'gtm') {
                displayContent = '<strong>' + escapeHtml(script.name || '') + '</strong><br><code>' + escapeHtml(script.src || '') + '</code>';
            } else {
                displayContent = '<strong>' + escapeHtml(labels.inlineScript) + '</strong><pre style="margin:5px 0; font-size:11px; background:#f6f7f7; padding:5px; border:1px solid #dcdcde; overflow:auto;">' + escapeHtml(script.preview || '') + '</pre>';
            }

            var rawCategory = String(script.suggested_category || 'uncategorized');
            var categoryLabel = rawCategory.charAt(0).toUpperCase() + rawCategory.slice(1);
            var statusLabel = script.is_blocked
                ? '<span style="color: #2271b1; font-weight: bold;">' + escapeHtml(labels.blocked) + '</span>'
                : '<span style="color: #646970;">' + escapeHtml(labels.allowed) + '</span>';

            var signature = getSignature(script);

            var actionsHtml = '';
            if (script.type === 'gtm') {
                actionsHtml = '<span class="description">' + escapeHtml(script.is_blocked ? labels.alreadyBlocked : 'Consent Mode v2') + '</span>';
            } else if (script.is_blocked) {
                actionsHtml = '<span class="description">' + escapeHtml(labels.alreadyBlocked) + '</span>';
            } else if (!signature) {
                actionsHtml = '<span class="description">' + escapeHtml(labels.noSignature) + '</span>';
            } else {
                var categories = ['statistics', 'marketing', 'preferences'];
                categories.forEach(function(cat) {
                    var btnLabel = labels.blockAs.replace('%s', cat.charAt(0).toUpperCase() + cat.slice(1));
                    actionsHtml += '<button type="button" class="button button-small tka-block-action" data-category="' + escapeHtml(cat) + '" data-signature="' + escapeHtml(signature) + '" data-index="' + index + '" style="margin-bottom: 3px; display: block; width: 100%; text-align: left;">' + escapeHtml(btnLabel) + '</button>';
                });
            }

            html += '<tr id="tka-script-row-' + index + '">';
            html += '<td><span class="badge" style="background:#ddd; padding:2px 6px; border-radius:3px; font-size:11px;">' + escapeHtml(typeBadge) + '</span></td>';
            html += '<td>' + displayContent + '</td>';
            html += '<td>' + escapeHtml(categoryLabel) + '</td>';
            html += '<td class="tka-script-status">' + statusLabel + '</td>';
            html += '<td class="tka-script-actions">' + actionsHtml + '</td>';
            html += '</tr>';
        });

        html += '</tbody></table>';
        $results.html(html);

        $('.tka-block-action').on('click', function() {
            var $btnAction = $(this);
            var category = $btnAction.attr('data-category');
            var signature = $btnAction.attr('data-signature');
            var rowIndex = $btnAction.attr('data-index');

            var $textarea = $('textarea[name="tka_cookie_consent_options[blocked_' + category + ']"]');
            if ($textarea.length) {
                var currentVal = $textarea.val().trim();
                var signaturesArray = currentVal ? currentVal.split(',').map(function(s) { return s.trim(); }) : [];

                if (signaturesArray.indexOf(signature) === -1) {
                    signaturesArray.push(signature);
                    $textarea.val(signaturesArray.join(', '));

                    $textarea.css('background-color', '#fff8e5');
                    setTimeout(function() {
                        $textarea.css('background-color', '');
                    }, 1000);
                }

                var $row = $('#tka-script-row-' + rowIndex);
                $row.find('.tka-script-status').html('<span style="color: #2271b1; font-weight: bold;">' + escapeHtml(labels.blocked) + '</span>');
                $row.find('.tka-script-actions').html('<span class="description">' + escapeHtml(labels.alreadyBlocked) + '</span>');

                if (labels.saveReminder && !$('#tka-save-reminder').length) {
                    $results.prepend('<div id="tka-save-reminder" class="notice notice-warning inline" style="margin: 0 0 12px 0;"><p>' + escapeHtml(labels.saveReminder) + '</p></div>');
                }
            }
        });
    }

    // Create Draft Cookie Policy Page
    var $createPolicyBtn = $('#tka-create-policy-page-btn');
    var $policyStatus = $('#tka-policy-page-status');

    if ($createPolicyBtn.length) {
        $createPolicyBtn.on('click', function() {
            $createPolicyBtn.prop('disabled', true);
            $policyStatus.text(tkaConsentAdmin.labels.creatingPage);

            $.post(tkaConsentAdmin.ajaxUrl, {
                action: 'tka_create_policy_page',
                nonce: tkaConsentAdmin.createPolicyNonce
            })
            .done(function(response) {
                $createPolicyBtn.prop('disabled', false);
                if (!response.success) {
                    var msg = (response.data && response.data.message) ? response.data.message : tkaConsentAdmin.labels.unknownError;
                    $policyStatus.html('<span style="color:#d63638;">' + escapeHtml(msg) + '</span>');
                    return;
                }
                var editUrl = response.data && response.data.edit_url ? response.data.edit_url : '';
                var html = '<span style="color:#00a32a; font-weight:600;">' + escapeHtml(tkaConsentAdmin.labels.pageCreated) + '</span> ';
                if (editUrl) {
                    html += '<a href="' + escapeHtml(editUrl) + '" class="button button-small" style="margin-left:6px;">' + escapeHtml(tkaConsentAdmin.labels.editPage) + '</a>';
                }
                $policyStatus.html(html);
            })
            .fail(function(xhr, status, error) {
                $createPolicyBtn.prop('disabled', false);
                $policyStatus.html('<span style="color:#d63638;">' + escapeHtml(error) + '</span>');
            });
        });
    }
});
