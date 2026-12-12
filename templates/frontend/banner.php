<?php
/**
 * TKA Cookie Consent — Frontend Banner, Native <dialog> Preferences Modal, and Floating Widget
 * Overridable in your theme's `tka-cookie-consent/banner.php`
 *
 * @var array $settings
 * @var array $siteConfig
 * @var array $categories
 * @var string $complianceMode
 * @var bool $serverGpc
 */
if (!defined('WPINC')) {
    die;
}
?>
<div class="cm-root" data-compliance-mode="<?php echo esc_attr($complianceMode); ?>">
  <?php if (!empty($settings['backdropOverlay']) || ($settings['layoutPreset'] ?? '') === 'modal-center') : ?>
    <div id="cm-banner-backdrop"
         class="cm-banner-backdrop <?php echo !empty($settings['backdropBlur']) ? 'cm-banner-backdrop--blur' : ''; ?>"
         hidden
         aria-hidden="true"></div>
  <?php endif; ?>

  <aside id="cm-banner"
         class="cm-banner cm-banner--<?php echo esc_attr($settings['layoutPreset'] ?? 'card-bottom-right'); ?>"
         aria-labelledby="cm-banner-title"
         aria-describedby="cm-banner-desc"
         hidden>
    <div class="cm-banner__inner">
      <div class="cm-banner__body">
        <div class="cm-banner__header">
          <h2 id="cm-banner-title" class="cm-banner__title"><?php echo esc_html($siteConfig['bannerTitle'] ?? ''); ?></h2>
          <span id="cm-gpc-badge" class="cm-badge" <?php echo $serverGpc ? '' : 'hidden'; ?>>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            GPC
          </span>
        </div>
        <p id="cm-banner-desc" class="cm-banner__description"><?php echo esc_html($siteConfig['bannerDescription'] ?? ''); ?></p>
      </div>

      <div class="cm-banner__actions">
        <button type="button"
                class="cm-btn cm-btn--primary"
                data-cm-action="accept-all">
          <?php echo esc_html($siteConfig['acceptAllLabel'] ?? 'Accept All'); ?>
        </button>

        <?php if ($complianceMode === 'ccpa') : ?>
          <button type="button"
                  class="cm-btn cm-btn--secondary"
                  data-cm-action="do-not-sell">
            <?php echo esc_html($siteConfig['doNotSellLabel'] ?? 'Do Not Sell or Share'); ?>
          </button>
        <?php else : ?>
          <button type="button"
                  class="cm-btn <?php echo !empty($settings['equalButtonProminence']) ? 'cm-btn--equal' : 'cm-btn--secondary'; ?>"
                  data-cm-action="reject-all">
            <?php echo esc_html($siteConfig['rejectAllLabel'] ?? 'Reject Non-Essential'); ?>
          </button>
        <?php endif; ?>

        <button type="button"
                class="cm-btn cm-btn--secondary"
                data-cm-action="open-preferences">
          <?php echo esc_html($siteConfig['customizeLabel'] ?? 'Customize'); ?>
        </button>
      </div>
    </div>

    <div class="cm-banner__footer">
      <div class="cm-banner__links">
        <?php if (!empty($siteConfig['privacyPolicyUrl'])) : ?>
          <a href="<?php echo esc_url($siteConfig['privacyPolicyUrl']); ?>" class="cm-link"><?php echo esc_html($siteConfig['privacyPolicyLabel'] ?? 'Privacy Policy'); ?></a>
        <?php endif; ?>
        <?php if (!empty($siteConfig['imprintUrl'])) : ?>
          <a href="<?php echo esc_url($siteConfig['imprintUrl']); ?>" class="cm-link"><?php echo esc_html($siteConfig['imprintLabel'] ?? 'Imprint'); ?></a>
        <?php endif; ?>
        <?php if ($complianceMode === 'ccpa') : ?>
          <button type="button" class="cm-link" data-cm-action="do-not-sell">
            <?php echo esc_html($siteConfig['doNotSellLabel'] ?? 'Do Not Sell or Share'); ?>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </aside>

  <dialog id="cm-preferences-dialog"
          class="cm-modal"
          aria-labelledby="cm-modal-title"
          closedby="any">
    <form method="dialog" style="display: contents;">
      <header class="cm-modal__header">
        <div>
          <h2 id="cm-modal-title" class="cm-modal__title"><?php echo esc_html($siteConfig['modalTitle'] ?? 'Privacy & Cookie Preferences'); ?></h2>
          <p class="cm-modal__subtitle"><?php echo esc_html($siteConfig['modalDescription'] ?? ''); ?></p>
        </div>
        <button type="submit"
                value="close"
                class="cm-modal__close"
                aria-label="<?php esc_attr_e('Close', 'tka-cookie-consent'); ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M18 6L6 18M6 6l12 12"/>
          </svg>
        </button>
      </header>

      <div class="cm-modal__body">
        <?php foreach ($categories as $cat) : ?>
          <div class="cm-category">
            <div class="cm-category__top">
              <label for="cm-cat-switch-<?php echo esc_attr($cat['handle']); ?>" class="cm-category__label">
                <?php echo esc_html($cat['name']); ?>
              </label>
              <?php if (!empty($cat['required'])) : ?>
                <span class="cm-badge"><?php echo esc_html($siteConfig['alwaysActiveLabel'] ?? 'Always Active'); ?></span>
                <input id="cm-cat-switch-<?php echo esc_attr($cat['handle']); ?>"
                       type="checkbox"
                       switch
                       class="cm-switch cm-category-switch"
                       data-category-handle="<?php echo esc_attr($cat['handle']); ?>"
                       aria-describedby="cm-cat-desc-<?php echo esc_attr($cat['handle']); ?>"
                       checked
                       disabled>
              <?php else : ?>
                <input id="cm-cat-switch-<?php echo esc_attr($cat['handle']); ?>"
                       type="checkbox"
                       switch
                       class="cm-switch cm-category-switch"
                       data-category-handle="<?php echo esc_attr($cat['handle']); ?>"
                       aria-describedby="cm-cat-desc-<?php echo esc_attr($cat['handle']); ?>"
                       <?php echo !empty($cat['defaultEnabled']) ? 'checked' : ''; ?>>
              <?php endif; ?>
            </div>

            <p id="cm-cat-desc-<?php echo esc_attr($cat['handle']); ?>" class="cm-category__desc">
              <?php echo esc_html($cat['description'] ?? ''); ?>
            </p>

            <?php if (!empty($cat['services'])) : ?>
              <details class="cm-category__details">
                <summary class="cm-category__summary">
                  <?php echo esc_html(($siteConfig['cookieDetailsLabel'] ?? 'Show cookie details') . ' (' . count($cat['services']) . ')'); ?>
                </summary>
                <div class="cm-service-list">
                  <?php foreach ($cat['services'] as $svc) : ?>
                    <div class="cm-service-item">
                      <div class="cm-service-item__head">
                        <label for="cm-svc-check-<?php echo esc_attr($svc['handle']); ?>">
                          <?php echo esc_html($svc['name']); ?>
                          <?php if (!empty($svc['provider'])) : ?>
                            <span style="font-weight: 400; color: var(--cm-text-muted);">— <?php echo esc_html($svc['provider']); ?></span>
                          <?php endif; ?>
                        </label>
                        <input id="cm-svc-check-<?php echo esc_attr($svc['handle']); ?>"
                               type="checkbox"
                               switch
                               class="cm-switch cm-service-checkbox"
                               data-service-handle="<?php echo esc_attr($svc['handle']); ?>"
                               data-category-handle="<?php echo esc_attr($cat['handle']); ?>"
                               <?php echo !empty($cat['required']) ? 'checked disabled' : (!empty($cat['defaultEnabled']) ? 'checked' : ''); ?>>
                      </div>
                      <?php if (!empty($svc['purpose'])) : ?>
                        <p style="margin: 0.25rem 0 0; color: var(--cm-text-muted);"><?php echo esc_html($svc['purpose']); ?></p>
                      <?php endif; ?>
                      <div class="cm-service-item__meta">
                        <?php if (!empty($svc['cookieNames'])) : ?>
                          <span><strong><?php esc_html_e('Cookies:', 'tka-cookie-consent'); ?></strong> <code><?php echo esc_html(implode(', ', $svc['cookieNames'])); ?></code></span>
                        <?php endif; ?>
                        <?php if (!empty($svc['duration'])) : ?>
                          <span><strong><?php esc_html_e('Duration:', 'tka-cookie-consent'); ?></strong> <?php echo esc_html($svc['duration']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($svc['privacyPolicyUrl'])) : ?>
                          <a href="<?php echo esc_url($svc['privacyPolicyUrl']); ?>" target="_blank" rel="noopener noreferrer" class="cm-link"><?php esc_html_e('Privacy Policy', 'tka-cookie-consent'); ?></a>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </details>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <footer class="cm-modal__footer">
        <div class="cm-modal__footer-buttons">
          <button type="submit"
                  value="save-preferences"
                  class="cm-btn cm-btn--primary"
                  autofocus>
            <?php echo esc_html($siteConfig['savePreferencesLabel'] ?? 'Save Preferences'); ?>
          </button>
          <button type="submit"
                  value="accept-all"
                  class="cm-btn cm-btn--secondary">
            <?php echo esc_html($siteConfig['acceptAllLabel'] ?? 'Accept All'); ?>
          </button>
          <button type="submit"
                  value="reject-all"
                  class="cm-btn cm-btn--secondary">
            <?php echo esc_html($siteConfig['rejectAllLabel'] ?? 'Reject Non-Essential'); ?>
          </button>
        </div>

        <div class="cm-consent-id">
          <span>Consent ID: <code data-cm-consent-id>—</code></span>
          <div class="cm-banner__links">
            <?php if (!empty($siteConfig['privacyPolicyUrl'])) : ?>
              <a href="<?php echo esc_url($siteConfig['privacyPolicyUrl']); ?>" class="cm-link"><?php echo esc_html($siteConfig['privacyPolicyLabel'] ?? 'Privacy Policy'); ?></a>
            <?php endif; ?>
            <?php if (!empty($siteConfig['imprintUrl'])) : ?>
              <a href="<?php echo esc_url($siteConfig['imprintUrl']); ?>" class="cm-link"><?php echo esc_html($siteConfig['imprintLabel'] ?? 'Imprint'); ?></a>
            <?php endif; ?>
          </div>
        </div>
      </footer>
    </form>
  </dialog>

  <?php if (!empty($settings['showFloatingWidget'])) : ?>
    <button type="button"
            id="cm-floating-widget"
            class="cm-floating-widget cm-floating-widget--<?php echo esc_attr($settings['floatingWidgetPosition'] ?? 'bottom-left'); ?>"
            data-cm-action="open-preferences"
            aria-label="<?php echo esc_attr($siteConfig['floatingWidgetLabel'] ?? 'Cookie Settings'); ?>"
            hidden>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/>
        <path d="M8.5 8.5v.01M16 15.5v.01M12 12v.01M11 17v.01M7 14v.01"/>
      </svg>
      <span><?php echo esc_html($siteConfig['floatingWidgetLabel'] ?? 'Cookie Settings'); ?></span>
    </button>
  <?php endif; ?>
</div>
