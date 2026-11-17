(function() {
    'use strict';

    // Helper to get cookie value
    function getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) {
            return parts.pop().split(';').shift();
        }
        return null;
    }

    // Helper to set cookie
    function setCookie(name, value, days) {
        let expires = '';
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = `; expires=${date.toUTCString()}`;
        }
        const secure = window.location.protocol === 'https:' ? '; secure' : '';
        document.cookie = `${name}=${value || ''}${expires}; path=/; SameSite=Lax${secure}`;
    }

    // Helper to delete cookie across common path/domain combinations
    function deleteCookie(name) {
        const hostname = window.location.hostname;
        const parts = hostname.split('.');
        const domains = ['', hostname, '.' + hostname];
        if (parts.length > 2) {
            domains.push('.' + parts.slice(-2).join('.'));
        }

        domains.forEach(function(domain) {
            const domainAttr = domain ? `; domain=${domain}` : '';
            document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${domainAttr}`;
        });
    }

    // Clear known third-party cookies for a revoked category
    function clearCategoryCookies(category) {
        const map = (window.tkaConsentSettings && window.tkaConsentSettings.cookiesByCategory) || {};
        const prefixes = map[category] || [];
        if (!prefixes.length) {
            return;
        }

        const existingNames = document.cookie
            .split(';')
            .map(function(c) { return c.trim().split('=')[0]; })
            .filter(Boolean);

        existingNames.forEach(function(cookieName) {
            const matches = prefixes.some(function(prefix) {
                return cookieName === prefix || cookieName.indexOf(prefix) === 0;
            });
            if (matches) {
                deleteCookie(cookieName);
            }
        });
    }

    // Define Consent API client-side fallbacks if not already present
    if (typeof window.wp_has_consent === 'undefined') {
        window.wp_has_consent = function(category) {
            if (category === 'functional') {
                return true;
            }
            return getCookie('wp_consent_' + category) === 'allow';
        };
    }

    if (typeof window.wp_set_consent === 'undefined') {
        window.wp_set_consent = function(category, status) {
            const allowedStatus = (status === 'allow') ? 'allow' : 'deny';
            setCookie('wp_consent_' + category, allowedStatus, 365);

            // Dispatch standard WP Consent API event
            const eventDetail = {};
            eventDetail[category] = allowedStatus;

            const event = new CustomEvent('wp_listen_for_consent_change', {
                detail: eventDetail
            });
            document.dispatchEvent(event);
        };
    }

    /**
     * Dispatch Google Consent Mode v2 update and dataLayer event.
     */
    function updateGoogleConsentMode(consents) {
        const hasMarketing = consents.marketing === true;
        const hasStats     = consents.statistics === true;
        const hasPrefs     = consents.preferences === true;

        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', {
                'ad_storage': hasMarketing ? 'granted' : 'denied',
                'ad_user_data': hasMarketing ? 'granted' : 'denied',
                'ad_personalization': hasMarketing ? 'granted' : 'denied',
                'analytics_storage': hasStats ? 'granted' : 'denied',
                'personalization_storage': hasPrefs ? 'granted' : 'denied',
                'functionality_storage': 'granted',
                'security_storage': 'granted'
            });
        }

        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            'event': 'tka_consent_update',
            'consent_status': {
                'functional': 'granted',
                'preferences': hasPrefs ? 'granted' : 'denied',
                'statistics': hasStats ? 'granted' : 'denied',
                'marketing': hasMarketing ? 'granted' : 'denied'
            }
        });
    }

    /**
     * Unlock blocked iframes for a category.
     */
    function unlockIframes(category) {
        const placeholders = document.querySelectorAll(
            `.tka-iframe-placeholder[data-tka-category="${category}"], .tka-iframe-placeholder[data-consent-category="${category}"]`
        );

        placeholders.forEach(function(holder) {
            const iframe = holder.querySelector('iframe');
            if (iframe) {
                const targetSrc = iframe.getAttribute('data-tka-src') || iframe.getAttribute('data-src');
                if (targetSrc && iframe.src !== targetSrc) {
                    iframe.src = targetSrc;
                }
            }
            holder.classList.add('tka-iframe-unlocked');
        });

        // Also check any standalone iframes with data-tka-src
        const standaloneIframes = document.querySelectorAll(
            `iframe[data-tka-category="${category}"][data-tka-src], iframe[data-consent-category="${category}"][data-src]`
        );
        standaloneIframes.forEach(function(iframe) {
            const targetSrc = iframe.getAttribute('data-tka-src') || iframe.getAttribute('data-src');
            if (targetSrc && iframe.src !== targetSrc) {
                iframe.src = targetSrc;
            }
        });
    }

    /**
     * Sequentially unlock blocked scripts to preserve dependency execution order.
     */
    async function unlockScripts(category) {
        // Unlock iframes first
        unlockIframes(category);

        const selector = `script[type="text/plain"][data-tka-category="${category}"], script[type="text/plain"][data-consent-category="${category}"]`;
        const scripts = Array.from(document.querySelectorAll(selector));

        if (!scripts.length) {
            return;
        }

        const externalScripts = [];
        const inlineScripts = [];

        scripts.forEach(function(s) {
            if (s.hasAttribute('data-tka-src') || s.hasAttribute('data-src')) {
                externalScripts.push(s);
            } else {
                inlineScripts.push(s);
            }
        });

        // 1. Load external scripts sequentially
        for (const oldScript of externalScripts) {
            await new Promise(function(resolve) {
                const newScript = document.createElement('script');
                const src = oldScript.getAttribute('data-tka-src') || oldScript.getAttribute('data-src');

                Array.from(oldScript.attributes).forEach(function(attr) {
                    if (attr.name !== 'data-tka-src' && attr.name !== 'data-src' && attr.name !== 'type') {
                        newScript.setAttribute(attr.name, attr.value);
                    }
                });

                newScript.setAttribute('type', 'text/javascript');
                newScript.src = src;

                newScript.onload = function() { resolve(); };
                newScript.onerror = function() { resolve(); };

                if (oldScript.parentNode) {
                    oldScript.parentNode.replaceChild(newScript, oldScript);
                } else {
                    document.head.appendChild(newScript);
                    resolve();
                }
            });
        }

        // 2. Execute inline scripts in order
        for (const oldScript of inlineScripts) {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(function(attr) {
                if (attr.name !== 'type') {
                    newScript.setAttribute(attr.name, attr.value);
                }
            });
            newScript.setAttribute('type', 'text/javascript');
            newScript.text = oldScript.innerHTML || oldScript.textContent;

            if (oldScript.parentNode) {
                oldScript.parentNode.replaceChild(newScript, oldScript);
            } else {
                document.head.appendChild(newScript);
            }
        }
    }

    /**
     * Initialize Banner UI & Interactions.
     */
    document.addEventListener('DOMContentLoaded', function() {
        const banner = document.getElementById('tka-cookie-banner');
        const settings = window.tkaConsentSettings || {};
        const categories = settings.categories || ['functional', 'statistics', 'marketing', 'preferences'];
        const currentVersion = String(settings.consentVersion || '1');

        const consentInteracted = getCookie('wp_consent_functional');
        const savedVersion = getCookie('tka_consent_version');
        const hasValidConsent = Boolean(consentInteracted && savedVersion === currentVersion);

        let lastFocusedElement = null;

        function getFocusableElements(container) {
            if (!container) return [];
            return Array.from(
                container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])')
            ).filter(function(el) {
                return el.offsetParent !== null && !el.classList.contains('tka-hidden');
            });
        }

        function openBanner() {
            if (!banner) return;
            lastFocusedElement = document.activeElement;
            banner.classList.remove('tka-hidden');
            const focusables = getFocusableElements(banner);
            if (focusables.length) {
                focusables[0].focus();
            } else {
                banner.focus();
            }
        }

        function closeBanner() {
            if (!banner) return;
            banner.classList.add('tka-hidden');
            if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                lastFocusedElement.focus();
                lastFocusedElement = null;
            }
        }

        function persistConsentVersion() {
            setCookie('tka_consent_version', currentVersion, 365);
        }

        if (!hasValidConsent) {
            openBanner();
        } else {
            // User already gave consent for current version. Unlock allowed scripts and iframes.
            categories.forEach(function(cat) {
                if (window.wp_has_consent(cat)) {
                    unlockScripts(cat);
                }
            });

            // Send initial Consent Mode update if enabled
            if (settings.enableConsentMode) {
                updateGoogleConsentMode({
                    functional: true,
                    preferences: window.wp_has_consent('preferences'),
                    statistics: window.wp_has_consent('statistics'),
                    marketing: window.wp_has_consent('marketing')
                });
            }
        }

        // DOM elements
        const btnAccept = document.getElementById('tka-cb-btn-accept');
        const btnReject = document.getElementById('tka-cb-btn-reject');
        const btnCustomize = document.getElementById('tka-cb-btn-customize');
        const btnSave = document.getElementById('tka-cb-btn-save');
        const prefsPanel = document.getElementById('tka-cb-preferences');

        const chkPref = document.getElementById('tka-consent-preferences');
        const chkStats = document.getElementById('tka-consent-statistics');
        const chkMktg = document.getElementById('tka-consent-marketing');

        function setCustomizeState(expanded) {
            if (!prefsPanel || !btnCustomize) return;

            if (!btnCustomize.getAttribute('data-default-label')) {
                btnCustomize.setAttribute(
                    'data-default-label',
                    (settings.labels && settings.labels.customize) || btnCustomize.textContent
                );
            }

            if (expanded) {
                prefsPanel.classList.remove('tka-hidden');
                if (btnAccept) btnAccept.classList.add('tka-hidden');
                if (btnReject) btnReject.classList.add('tka-hidden');
                if (btnSave) btnSave.classList.remove('tka-hidden');
                btnCustomize.textContent = (settings.labels && settings.labels.back) || 'Back';
                btnCustomize.setAttribute('aria-expanded', 'true');

                if (chkPref) chkPref.checked = window.wp_has_consent('preferences');
                if (chkStats) chkStats.checked = window.wp_has_consent('statistics');
                if (chkMktg) chkMktg.checked = window.wp_has_consent('marketing');
            } else {
                prefsPanel.classList.add('tka-hidden');
                if (btnAccept) btnAccept.classList.remove('tka-hidden');
                if (btnReject) btnReject.classList.remove('tka-hidden');
                if (btnSave) btnSave.classList.add('tka-hidden');
                btnCustomize.textContent = btnCustomize.getAttribute('data-default-label') || 'Cookie Preferences';
                btnCustomize.setAttribute('aria-expanded', 'false');
            }
        }

        // Accept All
        if (btnAccept) {
            btnAccept.addEventListener('click', function() {
                window.wp_set_consent('functional', 'allow');
                window.wp_set_consent('preferences', 'allow');
                window.wp_set_consent('statistics', 'allow');
                window.wp_set_consent('marketing', 'allow');
                persistConsentVersion();

                unlockScripts('preferences');
                unlockScripts('statistics');
                unlockScripts('marketing');

                updateGoogleConsentMode({
                    functional: true,
                    preferences: true,
                    statistics: true,
                    marketing: true
                });

                closeBanner();
            });
        }

        // Reject All
        if (btnReject) {
            btnReject.addEventListener('click', function() {
                const wasRevoked = window.wp_has_consent('preferences')
                    || window.wp_has_consent('statistics')
                    || window.wp_has_consent('marketing');

                window.wp_set_consent('functional', 'allow');
                window.wp_set_consent('preferences', 'deny');
                window.wp_set_consent('statistics', 'deny');
                window.wp_set_consent('marketing', 'deny');
                persistConsentVersion();

                clearCategoryCookies('preferences');
                clearCategoryCookies('statistics');
                clearCategoryCookies('marketing');

                updateGoogleConsentMode({
                    functional: true,
                    preferences: false,
                    statistics: false,
                    marketing: false
                });

                closeBanner();

                if (wasRevoked) {
                    window.location.reload();
                }
            });
        }

        // Customize Preferences Toggle
        if (btnCustomize && prefsPanel) {
            btnCustomize.addEventListener('click', function() {
                const willExpand = prefsPanel.classList.contains('tka-hidden');
                setCustomizeState(willExpand);
            });
        }

        // Save customized preferences
        if (btnSave) {
            btnSave.addEventListener('click', function() {
                const prevPref = window.wp_has_consent('preferences');
                const prevStats = window.wp_has_consent('statistics');
                const prevMktg = window.wp_has_consent('marketing');

                const prefStatus = (chkPref && chkPref.checked) ? 'allow' : 'deny';
                const statsStatus = (chkStats && chkStats.checked) ? 'allow' : 'deny';
                const mktgStatus = (chkMktg && chkMktg.checked) ? 'allow' : 'deny';

                window.wp_set_consent('functional', 'allow');
                window.wp_set_consent('preferences', prefStatus);
                window.wp_set_consent('statistics', statsStatus);
                window.wp_set_consent('marketing', mktgStatus);
                persistConsentVersion();

                const revokedPref = prevPref && prefStatus === 'deny';
                const revokedStats = prevStats && statsStatus === 'deny';
                const revokedMktg = prevMktg && mktgStatus === 'deny';

                if (revokedPref) clearCategoryCookies('preferences');
                if (revokedStats) clearCategoryCookies('statistics');
                if (revokedMktg) clearCategoryCookies('marketing');

                if (prefStatus === 'allow') unlockScripts('preferences');
                if (statsStatus === 'allow') unlockScripts('statistics');
                if (mktgStatus === 'allow') unlockScripts('marketing');

                updateGoogleConsentMode({
                    functional: true,
                    preferences: prefStatus === 'allow',
                    statistics: statsStatus === 'allow',
                    marketing: mktgStatus === 'allow'
                });

                closeBanner();

                if (revokedPref || revokedStats || revokedMktg) {
                    window.location.reload();
                }
            });
        }

        function showSettingsPanel() {
            if (!banner || !prefsPanel) return;
            setCustomizeState(true);
            openBanner();
        }

        window.tkaShowConsentSettings = showSettingsPanel;

        // Keyboard accessibility: focus trap & Escape key
        document.addEventListener('keydown', function(e) {
            if (!banner || banner.classList.contains('tka-hidden')) {
                return;
            }

            if (e.key === 'Escape') {
                if (prefsPanel && !prefsPanel.classList.contains('tka-hidden')) {
                    if (getCookie('wp_consent_functional') && getCookie('tka_consent_version') === currentVersion) {
                        closeBanner();
                    } else {
                        setCustomizeState(false);
                    }
                } else if (getCookie('wp_consent_functional') && getCookie('tka_consent_version') === currentVersion) {
                    closeBanner();
                }
                return;
            }

            if (e.key === 'Tab') {
                const focusables = getFocusableElements(banner);
                if (!focusables.length) return;

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        // Global click handler for settings triggers & iframe placeholder unlocks
        document.addEventListener('click', function(e) {
            // 1. Settings toggle links
            const targetToggle = e.target.closest('.tka-cookie-settings-toggle, a[href="#tka-cookie-settings"]');
            if (targetToggle) {
                e.preventDefault();
                showSettingsPanel();
                return;
            }

            // 2. Direct inline iframe unlock button
            const unlockBtn = e.target.closest('.tka-iframe-unlock-btn');
            if (unlockBtn) {
                e.preventDefault();
                const category = unlockBtn.getAttribute('data-category') || 'marketing';
                window.wp_set_consent('functional', 'allow');
                window.wp_set_consent(category, 'allow');
                persistConsentVersion();
                unlockScripts(category);

                updateGoogleConsentMode({
                    functional: true,
                    preferences: window.wp_has_consent('preferences'),
                    statistics: window.wp_has_consent('statistics'),
                    marketing: window.wp_has_consent('marketing')
                });
            }
        });
    });
})();
