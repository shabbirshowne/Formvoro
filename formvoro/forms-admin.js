(() => {
  const { __ } = window.wp?.i18n || { __: text => text };
  document.addEventListener('click', async event => {
    const emailButton = event.target.closest('.formvoro-copy-email');
    if (emailButton) {
      const status = emailButton.parentElement?.querySelector('.formvoro-copy-email-status');
      if (!status) return;
      try {
        if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
        await navigator.clipboard.writeText(emailButton.dataset.formvoroCopy);
        status.textContent = __('Email copied', 'formvoro');
      } catch { status.textContent = __('Please select and copy the email address above.', 'formvoro'); }
      return;
    }
    const button = event.target.closest('.formvoro-copy-shortcode');
    if (!button) return;
    const wrapper = button.closest('.formvoro-shortcode');
    const input = wrapper?.querySelector('input');
    const status = wrapper?.querySelector('.formvoro-copy-status');
    if (!input || !status) return;
    try {
      if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
      await navigator.clipboard.writeText(input.value);
      status.textContent = __('Copied', 'formvoro');
    } catch { input.focus(); input.select(); status.textContent = __('Select and copy manually', 'formvoro'); }
  });
})();
