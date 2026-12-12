<?php
/**
 * TKA Cookie Consent — Two-Click External Media Embed Placeholder
 * Overridable in your theme's `tka-cookie-consent/embed.php`
 *
 * @var string $embedUrl
 * @var string $category
 * @var string $service
 * @var string $provider
 * @var string $title
 * @var string $description
 * @var string $aspectRatio
 * @var string $iframeTitle
 * @var array $siteConfig
 */
if (!defined('WPINC')) {
    die;
}
?>
<div class="cm-root">
  <div class="cm-embed-placeholder"
       style="aspect-ratio: <?php echo esc_attr($aspectRatio); ?>;"
       data-cookie-category="<?php echo esc_attr($category); ?>"
       data-cookie-service="<?php echo esc_attr($service); ?>"
       data-embed-src="<?php echo esc_url($embedUrl); ?>"
       data-iframe-title="<?php echo esc_attr($iframeTitle); ?>">
    <div class="cm-embed-placeholder__card">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
        <rect x="2" y="4" width="20" height="16" rx="3"/>
        <polygon points="10 9 15 12 10 15 10 9"/>
      </svg>
      <h3 class="cm-embed-placeholder__title"><?php echo esc_html($title); ?></h3>
      <p class="cm-embed-placeholder__desc"><?php echo esc_html($description); ?></p>
      <div class="cm-embed-placeholder__actions">
        <button type="button" class="cm-btn cm-btn--secondary" data-cm-embed-once="true">
          <?php echo esc_html($siteConfig['embedLoadOnceLabel'] ?? 'Load once'); ?>
        </button>
        <button type="button" class="cm-btn cm-btn--primary" data-cm-embed-always="true">
          <?php echo esc_html(($siteConfig['embedAlwaysAllowLabel'] ?? 'Always allow') . ' (' . $provider . ')'); ?>
        </button>
      </div>
    </div>
  </div>
</div>
