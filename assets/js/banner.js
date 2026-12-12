/**
 * TKA Cookie Consent v2 — Client-Side Consent Engine (Cookie Monster Parity)
 * Supports GDPR, Swiss revDSG, CCPA/CPRA, Global Privacy Control (GPC),
 * Google Consent Mode v2, Microsoft UET, IAB TCF v2.2, WP Consent API sync,
 * Sequential Script Unblocking, Cookie Clearing on Revocation, and Two-Click Media Embeds.
 */
(function () {
  'use strict';

  const cfg = window.TKACookieMonsterConfig || {
    cookieName: 'site_cookie',
    cookieExpiryDays: 180,
    cookieRejectedExpiryDays: 180,
    cookiePath: '/',
    cookieSameSite: 'Lax',
    policyVersion: 1,
    complianceMode: 'gdpr',
    respectGpc: true,
    respectDnt: false,
    categories: [{ handle: 'necessary', required: true, defaultEnabled: true }],
    blockRules: [],
    cookieMap: [],
  };

  function generateUuid() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      const r = (Math.random() * 16) | 0;
      const v = c === 'x' ? r : (r & 0x3) | 0x8;
      return v.toString(16);
    });
  }

  function getRawCookie(name) {
    try {
      const escaped = String(name).replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1');
      const match = document.cookie.match(new RegExp('(?:^|; )' + escaped + '=([^;]*)'));
      return match ? decodeURIComponent(match[1]) : null;
    } catch (e) {
      return null;
    }
  }

  function isGpcOrDntActive() {
    const gpc = Boolean(cfg.respectGpc && (navigator.globalPrivacyControl === true || cfg.serverGpc));
    const dnt = Boolean(cfg.respectDnt && (navigator.doNotTrack === '1' || cfg.serverDnt));
    return { gpc, dnt, any: gpc || dnt };
  }

  function readConsentCookie() {
    try {
      const raw = getRawCookie(cfg.cookieName);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object' && Number(parsed.version) === Number(cfg.policyVersion)) {
          return parsed;
        }
      }

      // Legacy v1.x WP Consent API cookie hydration for zero-downtime upgrades
      const legacyVer = getRawCookie('tka_consent_version');
      const stat = getRawCookie('wp_consent_statistics');
      const mkt = getRawCookie('wp_consent_marketing');
      const pref = getRawCookie('wp_consent_preferences');
      if (stat !== null || mkt !== null || pref !== null) {
        if (!legacyVer || Number(legacyVer) === Number(cfg.policyVersion)) {
          const hydrated = {
            consentId: generateUuid(),
            version: Number(cfg.policyVersion),
            timestamp: new Date().toISOString(),
            action: 'migrated',
            categories: {
              necessary: true,
              preferences: pref === 'allow',
              analytics: stat === 'allow',
              marketing: mkt === 'allow',
            },
            services: {},
          };
          writeConsentCookie(hydrated, false);
          return hydrated;
        }
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  function writeConsentCookie(state, isRejectAll) {
    const days = isRejectAll ? (cfg.cookieRejectedExpiryDays || 180) : (cfg.cookieExpiryDays || 180);
    const maxAge = days * 86400;
    let suffix = '; Max-Age=' + maxAge + '; Path=' + (cfg.cookiePath || '/');
    if (cfg.cookieDomain) {
      suffix += '; Domain=' + cfg.cookieDomain;
    }
    const sameSite = cfg.cookieSameSite || 'Lax';
    suffix += '; SameSite=' + sameSite;
    if (window.location.protocol === 'https:' || sameSite.toLowerCase() === 'none') {
      suffix += '; Secure';
    }

    document.cookie = cfg.cookieName + '=' + encodeURIComponent(JSON.stringify(state)) + suffix;

    // Sync WP Consent API cookies (wp_consent_{category})
    const cats = state.categories || {};
    const wpMap = {
      functional: 'allow',
      preferences: cats.preferences ? 'allow' : 'deny',
      statistics: cats.analytics ? 'allow' : 'deny',
      marketing: cats.marketing ? 'allow' : 'deny',
    };
    for (const [wpCat, val] of Object.entries(wpMap)) {
      document.cookie = 'wp_consent_' + wpCat + '=' + val + suffix;
      if (typeof window.wp_set_consent === 'function') {
        try {
          window.wp_set_consent(wpCat, val);
        } catch (e) {}
      }
    }
  }

  function deleteCookieByName(name) {
    const paths = ['/', window.location.pathname];
    const host = window.location.hostname;
    const hostParts = host.split('.');
    const domains = ['', host, '.' + host];
    if (hostParts.length >= 2) {
      const rootDomain = hostParts.slice(-2).join('.');
      domains.push(rootDomain, '.' + rootDomain);
    }

    for (const p of paths) {
      for (const d of domains) {
        const domainAttr = d ? '; domain=' + d : '';
        document.cookie = name + '=; Max-Age=-99999999; path=' + p + domainAttr;
      }
    }
  }

  function matchCookiePattern(cookieName, pattern) {
    const pat = String(pattern).trim();
    if (!pat) return false;
    if (pat.endsWith('*')) {
      return cookieName.toLowerCase().startsWith(pat.slice(0, -1).toLowerCase());
    }
    return cookieName.toLowerCase() === pat.toLowerCase();
  }

  function purgeRevokedCookies(categories, services) {
    if (!cfg.clearCookiesOnRevoke || !Array.isArray(cfg.cookieMap)) return;
    const allCookies = document.cookie ? document.cookie.split(';') : [];
    for (const rawCookie of allCookies) {
      const eqIdx = rawCookie.indexOf('=');
      const name = (eqIdx > -1 ? rawCookie.slice(0, eqIdx) : rawCookie).trim();
      if (!name || name === cfg.cookieName || name.startsWith('wp_consent_')) continue;

      for (const rule of cfg.cookieMap) {
        const catAllowed = Boolean(categories[rule.category]);
        const svcAllowed = rule.service && typeof services[rule.service] === 'boolean' ? services[rule.service] : catAllowed;
        if (!svcAllowed && matchCookiePattern(name, rule.pattern)) {
          deleteCookieByName(name);
        }
      }
    }
  }

  function pushConsentSignals(categories, action) {
    if (cfg.googleConsentModeV2 && typeof window.gtag === 'function') {
      const gState = function (sig) {
        const ch =
          (cfg.gcmCategoryMap && cfg.gcmCategoryMap[sig]) ||
          (sig === 'analytics_storage'
            ? 'analytics'
            : sig === 'functionality_storage' || sig === 'personalization_storage'
              ? 'preferences'
              : 'marketing');
        return categories[ch] ? 'granted' : 'denied';
      };

      window.gtag('consent', 'update', {
        ad_storage: gState('ad_storage'),
        ad_user_data: gState('ad_user_data'),
        ad_personalization: gState('ad_personalization'),
        analytics_storage: gState('analytics_storage'),
        functionality_storage: gState('functionality_storage'),
        personalization_storage: gState('personalization_storage'),
        security_storage: 'granted',
      });
    }

    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: 'cookie_consent_update',
      cookie_consent_action: action,
      cookie_consent_categories: Object.assign({}, categories),
    });
    // Backwards-compatible event for existing v1.x GTM setups
    window.dataLayer.push({
      event: 'tka_consent_update',
      tka_consent_action: action,
      tka_consent_categories: Object.assign({}, categories),
    });

    if (cfg.microsoftUetConsentMode) {
      window.uetq = window.uetq || [];
      window.uetq.push('consent', 'update', {
        ad_storage: categories.marketing ? 'granted' : 'denied',
      });
    }

    if (cfg.iabTcfV2 && Array.isArray(window.__tkaTcfListeners)) {
      const tcData = {
        tcString: '',
        tcfPolicyVersion: 4,
        cmpId: cfg.iabCmpId || 999,
        cmpVersion: cfg.iabCmpVersion || 1,
        gdprApplies: cfg.complianceMode !== 'ccpa',
        eventStatus: 'useractioncomplete',
        cmpStatus: 'loaded',
        purpose: {
          consents: {
            1: true,
            2: Boolean(categories.marketing),
            3: Boolean(categories.marketing),
            4: Boolean(categories.marketing),
            5: Boolean(categories.preferences),
            6: Boolean(categories.preferences),
            7: Boolean(categories.analytics),
            8: Boolean(categories.analytics),
            9: Boolean(categories.analytics),
            10: Boolean(categories.marketing),
          },
        },
      };
      for (const cb of window.__tkaTcfListeners) {
        if (typeof cb === 'function') {
          try {
            cb(tcData, true);
          } catch (e) {}
        }
      }
    }
  }

  function normalizeCategory(cat) {
    if (cat === 'functional') return 'necessary';
    if (cat === 'statistics') return 'analytics';
    return cat || 'necessary';
  }

  function activateConsentedScriptsAndEmbeds(categories, services) {
    // 1. Activate blocked scripts sequentially (external SDKs first, then inline snippets)
    const scripts = Array.from(
      document.querySelectorAll('script[type="text/plain"][data-cookie-category], script[type="text/plain"][data-tka-category]')
    );

    const externalScripts = [];
    const inlineScripts = [];

    scripts.forEach(function (oldScript) {
      const rawCat = oldScript.getAttribute('data-cookie-category') || oldScript.getAttribute('data-tka-category') || 'necessary';
      const cat = normalizeCategory(rawCat);
      const svc = oldScript.getAttribute('data-cookie-service');
      const allowed = svc && typeof services[svc] === 'boolean' ? services[svc] : Boolean(categories[cat]);
      if (!allowed) return;

      const deferredSrc = oldScript.getAttribute('data-cm-src') || oldScript.getAttribute('data-tka-src') || oldScript.getAttribute('data-src');
      if (deferredSrc) {
        externalScripts.push({ oldScript, deferredSrc });
      } else {
        inlineScripts.push({ oldScript });
      }
    });

    const loadExternal = function (item) {
      return new Promise(function (resolve) {
        const newScript = document.createElement('script');
        for (let i = 0; i < item.oldScript.attributes.length; i++) {
          const attr = item.oldScript.attributes[i];
          if (attr.name === 'type' || attr.name === 'data-cm-src' || attr.name === 'data-tka-src' || attr.name === 'data-src') continue;
          newScript.setAttribute(attr.name, attr.value);
        }
        newScript.setAttribute('data-cm-unblocked', 'true');
        newScript.src = item.deferredSrc;
        newScript.onload = resolve;
        newScript.onerror = resolve;
        if (item.oldScript.parentNode) {
          item.oldScript.parentNode.replaceChild(newScript, item.oldScript);
        } else {
          resolve();
        }
      });
    };

    Promise.all(externalScripts.map(loadExternal)).then(function () {
      inlineScripts.forEach(function (item) {
        const newScript = document.createElement('script');
        for (let i = 0; i < item.oldScript.attributes.length; i++) {
          const attr = item.oldScript.attributes[i];
          if (attr.name === 'type') continue;
          newScript.setAttribute(attr.name, attr.value);
        }
        newScript.setAttribute('data-cm-unblocked', 'true');
        newScript.textContent = item.oldScript.textContent;
        if (item.oldScript.parentNode) {
          item.oldScript.parentNode.replaceChild(newScript, item.oldScript);
        }
      });
    });

    // 2. Activate two-click media embed placeholders whose category or service is now consented
    const embeds = document.querySelectorAll('.cm-embed-placeholder[data-cookie-category]');
    embeds.forEach(function (placeholder) {
      const cat = normalizeCategory(placeholder.getAttribute('data-cookie-category') || 'preferences');
      const svc = placeholder.getAttribute('data-cookie-service');
      const allowed = svc && typeof services[svc] === 'boolean' ? services[svc] : Boolean(categories[cat]);
      if (allowed) {
        mountEmbedIframe(placeholder);
      }
    });
  }

  function mountEmbedIframe(placeholder) {
    if (!placeholder || placeholder.getAttribute('data-cm-loaded') === 'true') return;
    const src = placeholder.getAttribute('data-embed-src');
    if (!src) return;

    placeholder.setAttribute('data-cm-loaded', 'true');
    const iframe = document.createElement('iframe');
    iframe.src = src;
    iframe.title = placeholder.getAttribute('data-iframe-title') || 'Embedded Content';
    iframe.loading = 'lazy';
    iframe.allowFullscreen = true;
    iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
    iframe.style.width = '100%';
    iframe.style.height = '100%';
    iframe.style.border = '0';
    iframe.style.aspectRatio = placeholder.style.aspectRatio || '16 / 9';
    iframe.style.borderRadius = 'inherit';

    placeholder.replaceWith(iframe);
  }

  function sendAuditLog(state) {
    if (!cfg.enableAuditLog || !cfg.logEndpoint) return;
    const signals = isGpcOrDntActive();
    const payload = JSON.stringify({
      consentId: state.consentId,
      version: cfg.policyVersion,
      complianceMode: cfg.complianceMode,
      action: state.action,
      categories: state.categories,
      services: state.services,
      gpc: signals.gpc,
      dnt: signals.dnt,
    });

    if (navigator.sendBeacon) {
      const blob = new Blob([payload], { type: 'application/json' });
      navigator.sendBeacon(cfg.logEndpoint, blob);
    } else if (window.fetch) {
      fetch(cfg.logEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: payload,
        keepalive: true,
      }).catch(function () {});
    }
  }

  function applyDialogClosedByFallback() {
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const outside = function (e, dialog) {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      for (const dialog of document.querySelectorAll('dialog.cm-modal[closedby="any"]')) {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', function (e) {
          pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', function (e) {
          if (pressedOutside && outside(e, dialog)) dialog.close();
        });
      }
    }
  }

  let currentState = readConsentCookie();

  function buildCategoriesState(mode) {
    const signals = isGpcOrDntActive();
    const cats = { necessary: true };
    const svcs = {};

    for (const c of cfg.categories || []) {
      if (c.required || c.handle === 'necessary') {
        cats[c.handle] = true;
      } else if (mode === 'all') {
        cats[c.handle] = true;
      } else if (mode === 'necessary' || mode === 'gpc_default') {
        cats[c.handle] = false;
      } else {
        cats[c.handle] = Boolean(c.defaultEnabled);
      }
    }

    document.querySelectorAll('input.cm-service-checkbox[data-service-handle]').forEach(function (el) {
      const svcHandle = el.getAttribute('data-service-handle');
      const catHandle = el.getAttribute('data-category-handle') || 'necessary';
      svcs[svcHandle] = Boolean(cats[catHandle]);
    });

    if (signals.any && mode === 'gpc_default') {
      cats.marketing = false;
    }

    return { categories: cats, services: svcs };
  }

  function syncModalTogglesFromState(cats, svcs) {
    document.querySelectorAll('input.cm-category-switch[data-category-handle]').forEach(function (input) {
      const h = input.getAttribute('data-category-handle');
      input.checked = input.disabled ? true : Boolean(cats && cats[h]);
    });

    document.querySelectorAll('input.cm-service-checkbox[data-service-handle]').forEach(function (input) {
      const sHandle = input.getAttribute('data-service-handle');
      const cHandle = input.getAttribute('data-category-handle');
      if (input.disabled) {
        input.checked = true;
      } else if (svcs && typeof svcs[sHandle] === 'boolean') {
        input.checked = svcs[sHandle];
      } else {
        input.checked = Boolean(cats && cats[cHandle]);
      }
    });

    const idSpan = document.querySelector('[data-cm-consent-id]');
    if (idSpan && currentState && currentState.consentId) {
      idSpan.textContent = currentState.consentId;
    }
  }

  function readModalToggles() {
    const cats = { necessary: true };
    const svcs = {};

    document.querySelectorAll('input.cm-category-switch[data-category-handle]').forEach(function (input) {
      const h = input.getAttribute('data-category-handle');
      cats[h] = input.disabled ? true : Boolean(input.checked);
    });

    document.querySelectorAll('input.cm-service-checkbox[data-service-handle]').forEach(function (input) {
      const sHandle = input.getAttribute('data-service-handle');
      const cHandle = input.getAttribute('data-category-handle');
      svcs[sHandle] = input.disabled ? true : Boolean(input.checked && cats[cHandle]);
    });

    return { categories: cats, services: svcs };
  }

  function updateUiVisibility(hasValidConsent) {
    const banner = document.getElementById('cm-banner');
    const backdrop = document.getElementById('cm-banner-backdrop');
    const widget = document.getElementById('cm-floating-widget');

    if (banner) banner.hidden = Boolean(hasValidConsent);
    if (backdrop) backdrop.hidden = Boolean(hasValidConsent);
    if (widget) widget.hidden = !hasValidConsent;
  }

  function commitDecision(categories, services, action) {
    const consentId = (currentState && currentState.consentId) || generateUuid();
    currentState = {
      consentId: consentId,
      version: cfg.policyVersion,
      timestamp: new Date().toISOString(),
      action: action,
      categories: Object.assign({ necessary: true }, categories),
      services: Object.assign({}, services),
    };

    const isReject = action === 'reject_all' || action === 'gpc_auto';
    writeConsentCookie(currentState, isReject);
    syncModalTogglesFromState(currentState.categories, currentState.services);
    updateUiVisibility(true);
    pushConsentSignals(currentState.categories, action);
    activateConsentedScriptsAndEmbeds(currentState.categories, currentState.services);
    purgeRevokedCookies(currentState.categories, currentState.services);
    sendAuditLog(currentState);

    window.dispatchEvent(new CustomEvent('cookieMonster:consentChanged', { detail: currentState }));
    window.dispatchEvent(new CustomEvent('tkaConsentChanged', { detail: currentState }));
  }

  const api = {
    acceptAll: function () {
      const built = buildCategoriesState('all');
      commitDecision(built.categories, built.services, 'accept_all');
      const dialog = document.getElementById('cm-preferences-dialog');
      if (dialog && dialog.open) dialog.close();
      window.dispatchEvent(new CustomEvent('cookieMonster:acceptAll', { detail: currentState }));
    },

    rejectAll: function () {
      const built = buildCategoriesState('necessary');
      commitDecision(built.categories, built.services, 'reject_all');
      const dialog = document.getElementById('cm-preferences-dialog');
      if (dialog && dialog.open) dialog.close();
      window.dispatchEvent(new CustomEvent('cookieMonster:rejectAll', { detail: currentState }));
    },

    saveCustomPreferences: function () {
      const selected = readModalToggles();
      commitDecision(selected.categories, selected.services, 'custom');
      const dialog = document.getElementById('cm-preferences-dialog');
      if (dialog && dialog.open) dialog.close();
    },

    acceptCategory: function (categoryHandle, serviceHandle) {
      const normCat = normalizeCategory(categoryHandle);
      const cats = Object.assign(
        { necessary: true },
        currentState ? currentState.categories : window.__tkaInitialCategories || {}
      );
      const svcs = Object.assign({}, currentState ? currentState.services : {});
      cats[normCat] = true;
      if (serviceHandle) svcs[serviceHandle] = true;
      commitDecision(cats, svcs, 'custom');
    },

    openPreferences: function () {
      const dialog = document.getElementById('cm-preferences-dialog');
      if (!dialog) return;
      const cats = currentState ? currentState.categories : window.__tkaInitialCategories || { necessary: true };
      const svcs = currentState ? currentState.services : {};
      syncModalTogglesFromState(cats, svcs);
      if (!dialog.open && typeof dialog.showModal === 'function') {
        dialog.showModal();
        window.dispatchEvent(new CustomEvent('cookieMonster:openModal'));
      }
    },

    closePreferences: function () {
      const dialog = document.getElementById('cm-preferences-dialog');
      if (dialog && dialog.open) dialog.close();
    },

    hasConsent: function (handle) {
      const norm = normalizeCategory(handle);
      if (norm === 'necessary') return true;
      if (currentState) {
        if (currentState.services && typeof currentState.services[handle] === 'boolean') {
          return currentState.services[handle];
        }
        if (currentState.categories && typeof currentState.categories[norm] === 'boolean') {
          return currentState.categories[norm];
        }
      }
      return Boolean(window.__tkaInitialCategories && window.__tkaInitialCategories[norm]);
    },

    getCategories: function () {
      return Object.assign(
        { necessary: true },
        currentState ? currentState.categories : window.__tkaInitialCategories || {}
      );
    },

    getConsent: function () {
      return currentState;
    },

    getConsentId: function () {
      return currentState ? currentState.consentId : null;
    },

    revokeConsent: function () {
      deleteCookieByName(cfg.cookieName);
      const built = buildCategoriesState('necessary');
      commitDecision(built.categories, built.services, 'reject_all');
      updateUiVisibility(false);
    },
  };

  window.TKACookieMonster = api;
  window.TKACookieConsent = api;

  function initDom() {
    applyDialogClosedByFallback();

    const signals = isGpcOrDntActive();
    const gpcBadge = document.getElementById('cm-gpc-badge');
    if (gpcBadge && signals.any) {
      gpcBadge.hidden = false;
    }

    const dialog = document.getElementById('cm-preferences-dialog');
    if (dialog) {
      dialog.addEventListener('close', function () {
        const action = dialog.returnValue;
        dialog.returnValue = '';
        if (action === 'accept-all') api.acceptAll();
        else if (action === 'reject-all') api.rejectAll();
        else if (action === 'save-preferences') api.saveCustomPreferences();
        window.dispatchEvent(new CustomEvent('cookieMonster:closeModal'));
      });
    }

    document.querySelectorAll('input.cm-category-switch[data-category-handle]').forEach(function (catSwitch) {
      catSwitch.addEventListener('change', function () {
        const catHandle = catSwitch.getAttribute('data-category-handle');
        document.querySelectorAll('input.cm-service-checkbox[data-category-handle="' + catHandle + '"]').forEach(function (svcBox) {
          if (!svcBox.disabled) svcBox.checked = catSwitch.checked;
        });
      });
    });

    document.addEventListener('click', function (e) {
      const target = e.target instanceof Element ? e.target : null;
      if (!target) return;

      const actionBtn = target.closest('[data-cm-action]');
      if (actionBtn) {
        const act = actionBtn.getAttribute('data-cm-action');
        if (act === 'accept-all') {
          e.preventDefault();
          api.acceptAll();
        } else if (act === 'reject-all') {
          e.preventDefault();
          api.rejectAll();
        } else if (act === 'open-preferences') {
          e.preventDefault();
          api.openPreferences();
        } else if (act === 'save-preferences') {
          e.preventDefault();
          api.saveCustomPreferences();
        } else if (act === 'do-not-sell') {
          e.preventDefault();
          const built = buildCategoriesState('all');
          built.categories.marketing = false;
          commitDecision(built.categories, built.services, 'do_not_sell');
        }
        return;
      }

      const openTrigger = target.closest('[data-cookie-monster-open], [data-tka-open-preferences]');
      if (openTrigger) {
        e.preventDefault();
        api.openPreferences();
        return;
      }

      const embedOnceBtn = target.closest('[data-cm-embed-once]');
      if (embedOnceBtn) {
        e.preventDefault();
        const card = embedOnceBtn.closest('.cm-embed-placeholder');
        if (card) mountEmbedIframe(card);
        return;
      }

      const embedAlwaysBtn = target.closest('[data-cm-embed-always]');
      if (embedAlwaysBtn) {
        e.preventDefault();
        const card = embedAlwaysBtn.closest('.cm-embed-placeholder');
        if (card) {
          const cat = card.getAttribute('data-cookie-category') || 'preferences';
          const svc = card.getAttribute('data-cookie-service') || null;
          api.acceptCategory(cat, svc);
          mountEmbedIframe(card);
        }
      }
    });

    if (currentState) {
      syncModalTogglesFromState(currentState.categories, currentState.services);
      updateUiVisibility(true);
      pushConsentSignals(currentState.categories, 'restored');
      activateConsentedScriptsAndEmbeds(currentState.categories, currentState.services);
    } else if (cfg.complianceMode === 'ccpa') {
      const ccpaCats = window.__tkaInitialCategories || { necessary: true, preferences: true, analytics: true, marketing: !signals.any };
      syncModalTogglesFromState(ccpaCats, {});
      updateUiVisibility(false);
      activateConsentedScriptsAndEmbeds(ccpaCats, {});
    } else {
      syncModalTogglesFromState({ necessary: true }, {});
      updateUiVisibility(false);
      activateConsentedScriptsAndEmbeds({ necessary: true }, {});
    }

    window.dispatchEvent(new CustomEvent('cookieMonster:init', { detail: { state: currentState, config: cfg } }));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDom);
  } else {
    initDom();
  }
})();
