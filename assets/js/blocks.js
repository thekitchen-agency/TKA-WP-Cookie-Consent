(function (wp) {
  const { registerBlockType } = wp.blocks;
  const { createElement: el, Fragment } = wp.element;
  const { InspectorControls, useBlockProps } = wp.blockEditor;
  const { PanelBody, SelectControl, ToggleControl, TextControl } = wp.components;
  const ServerSideRender = wp.serverSideRender;
  const { __ } = wp.i18n;

  registerBlockType('tka-cookie-consent/cookie-table', {
    title: __('Cookie Declaration Table', 'tka-cookie-consent'),
    description: __('Displays all registered cookie categories, services, providers, cookies, and durations.', 'tka-cookie-consent'),
    icon: 'shield',
    category: 'widgets',
    attributes: {
      category: { type: 'string', default: '' },
      showDescription: { type: 'boolean', default: true },
      showManageButton: { type: 'boolean', default: true },
    },
    edit: function (props) {
      const blockProps = useBlockProps();
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Table Settings', 'tka-cookie-consent') },
            el(SelectControl, {
              label: __('Filter by Category', 'tka-cookie-consent'),
              value: attributes.category,
              options: [
                { label: __('All Categories', 'tka-cookie-consent'), value: '' },
                { label: __('Strictly Necessary', 'tka-cookie-consent'), value: 'necessary' },
                { label: __('Preferences & Functional', 'tka-cookie-consent'), value: 'preferences' },
                { label: __('Analytics & Statistics', 'tka-cookie-consent'), value: 'analytics' },
                { label: __('Marketing & Advertising', 'tka-cookie-consent'), value: 'marketing' },
              ],
              onChange: function (val) { setAttributes({ category: val }); },
            }),
            el(ToggleControl, {
              label: __('Show Category Descriptions', 'tka-cookie-consent'),
              checked: attributes.showDescription,
              onChange: function (val) { setAttributes({ showDescription: val }); },
            }),
            el(ToggleControl, {
              label: __('Show "Manage Preferences" Button', 'tka-cookie-consent'),
              checked: attributes.showManageButton,
              onChange: function (val) { setAttributes({ showManageButton: val }); },
            })
          )
        ),
        el('div', blockProps, el(ServerSideRender, { block: 'tka-cookie-consent/cookie-table', attributes: attributes }))
      );
    },
    save: function () { return null; },
  });

  registerBlockType('tka-cookie-consent/trigger-button', {
    title: __('Cookie Settings Button', 'tka-cookie-consent'),
    description: __('Renders a button to re-open the Cookie Preferences dialog.', 'tka-cookie-consent'),
    icon: 'admin-settings',
    category: 'widgets',
    attributes: {
      label: { type: 'string', default: '' },
    },
    edit: function (props) {
      const blockProps = useBlockProps();
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Button Settings', 'tka-cookie-consent') },
            el(TextControl, {
              label: __('Custom Label (optional)', 'tka-cookie-consent'),
              value: attributes.label,
              onChange: function (val) { setAttributes({ label: val }); },
            })
          )
        ),
        el('div', blockProps, el(ServerSideRender, { block: 'tka-cookie-consent/trigger-button', attributes: attributes }))
      );
    },
    save: function () { return null; },
  });

  registerBlockType('tka-cookie-consent/embed', {
    title: __('Two-Click Media Embed', 'tka-cookie-consent'),
    description: __('Consent-gated placeholder for YouTube, Vimeo, or Google Maps embeds.', 'tka-cookie-consent'),
    icon: 'video-alt3',
    category: 'embed',
    attributes: {
      embedUrl: { type: 'string', default: '' },
      category: { type: 'string', default: 'preferences' },
      provider: { type: 'string', default: '' },
      aspectRatio: { type: 'string', default: '16 / 9' },
    },
    edit: function (props) {
      const blockProps = useBlockProps();
      const { attributes, setAttributes } = props;
      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Embed Settings', 'tka-cookie-consent') },
            el(TextControl, {
              label: __('Embed URL', 'tka-cookie-consent'),
              value: attributes.embedUrl,
              placeholder: 'https://www.youtube-nocookie.com/embed/...',
              onChange: function (val) { setAttributes({ embedUrl: val }); },
            }),
            el(TextControl, {
              label: __('Provider Name (optional)', 'tka-cookie-consent'),
              value: attributes.provider,
              onChange: function (val) { setAttributes({ provider: val }); },
            }),
            el(TextControl, {
              label: __('Aspect Ratio', 'tka-cookie-consent'),
              value: attributes.aspectRatio,
              onChange: function (val) { setAttributes({ aspectRatio: val }); },
            })
          )
        ),
        el('div', blockProps, el(ServerSideRender, { block: 'tka-cookie-consent/embed', attributes: attributes }))
      );
    },
    save: function () { return null; },
  });
})(window.wp);
