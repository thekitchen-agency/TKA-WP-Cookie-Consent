<?php
/**
 * TKA Cookie Consent — Semantic Cookie Declaration Table for Privacy Policy Pages
 * Overridable in your theme's `tka-cookie-consent/cookie-table.php`
 *
 * @var array $categories
 * @var array $siteConfig
 * @var bool $showDescription
 * @var bool $showManageButton
 */
if (!defined('WPINC')) {
    die;
}
?>
<div class="cm-root">
  <?php foreach ($categories as $cat) : ?>
    <section class="cm-cookie-table-section">
      <h3><?php echo esc_html($cat['name']); ?></h3>
      <?php if (!empty($showDescription) && !empty($cat['description'])) : ?>
        <p><?php echo esc_html($cat['description']); ?></p>
      <?php endif; ?>

      <?php if (!empty($cat['services'])) : ?>
        <table class="cm-cookie-table">
          <caption><?php echo esc_html($cat['name'] . ' — ' . __('Registered Cookies & Services', 'tka-cookie-consent')); ?></caption>
          <thead>
            <tr>
              <th scope="col"><?php esc_html_e('Service / Cookie', 'tka-cookie-consent'); ?></th>
              <th scope="col"><?php esc_html_e('Provider', 'tka-cookie-consent'); ?></th>
              <th scope="col"><?php esc_html_e('Purpose', 'tka-cookie-consent'); ?></th>
              <th scope="col"><?php esc_html_e('Cookies', 'tka-cookie-consent'); ?></th>
              <th scope="col"><?php esc_html_e('Duration', 'tka-cookie-consent'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cat['services'] as $svc) : ?>
              <tr>
                <th scope="row"><?php echo esc_html($svc['name']); ?></th>
                <td>
                  <?php echo esc_html(!empty($svc['provider']) ? $svc['provider'] : '—'); ?>
                  <?php if (!empty($svc['privacyPolicyUrl'])) : ?>
                    <br><a href="<?php echo esc_url($svc['privacyPolicyUrl']); ?>" target="_blank" rel="noopener noreferrer" class="cm-link"><?php esc_html_e('Privacy Policy', 'tka-cookie-consent'); ?></a>
                  <?php endif; ?>
                </td>
                <td><?php echo esc_html(!empty($svc['purpose']) ? $svc['purpose'] : '—'); ?></td>
                <td>
                  <?php if (!empty($svc['cookieNames'])) : ?>
                    <code><?php echo esc_html(implode(', ', $svc['cookieNames'])); ?></code>
                  <?php else : ?>
                    —
                  <?php endif; ?>
                </td>
                <td><?php echo esc_html(!empty($svc['duration']) ? $svc['duration'] : '—'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <?php if (!empty($showManageButton)) : ?>
    <p class="cm-cookie-table-actions">
      <button type="button" class="cm-btn cm-btn--secondary" data-cookie-monster-open="true">
        <?php echo esc_html($siteConfig['floatingWidgetLabel'] ?? __('Manage Cookie Preferences', 'tka-cookie-consent')); ?>
      </button>
    </p>
  <?php endif; ?>
</div>
