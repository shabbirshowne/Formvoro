(() => {
  const { __, sprintf } = window.wp?.i18n || { __: text => text, sprintf: (text, value) => text.replace('%s', String(value)) };
  document.querySelectorAll('.formvoro-form').forEach(form => {
    const updateConditions = () => {
      const data = new FormData(form);
      form.querySelectorAll('.formvoro-field[data-condition-field]').forEach(field => {
        const visible = data.get(field.dataset.conditionField) === field.dataset.conditionEquals;
        field.hidden = !visible;
        field.querySelectorAll('input,select,textarea,button').forEach(input => { input.disabled = !visible; });
      });
    };
    form.addEventListener('change', updateConditions);
    updateConditions();
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const button = form.querySelector('button[type="submit"]');
      const status = form.querySelector('.formvoro-status');
      if (!button || !status || button.disabled) return;
      for (const group of form.querySelectorAll('fieldset[data-formvoro-required="1"]')) {
        if (group.closest('[hidden]')) continue;
        const boxes = group.querySelectorAll('input[type="checkbox"]');
        if (boxes.length && !Array.from(boxes).some(input => input.checked)) {
          /* translators: %s: label of a required checkbox group. */
          status.textContent = sprintf(__('Please select at least one option for %s.', 'formvoro'), group.querySelector('legend')?.textContent || __('this field', 'formvoro'));
          boxes[0].focus(); return;
        }
      }
      const data = new FormData(form);
      data.set('consent', data.has('consent') ? '1' : '0');
      button.disabled = true; status.textContent = __('Sending…', 'formvoro');
      try {
        const response = await fetch(form.dataset.endpoint, {method:'POST',body:data});
        const result = await response.json();
        if (!response.ok) throw new Error(typeof result.message === 'string' ? result.message : __('Please try again later.', 'formvoro'));
        if (result.saved !== true) throw new Error(__('Your message could not be confirmed as saved. Please try again.', 'formvoro'));
        form.reset(); updateConditions();
        status.textContent = result.email_sent || result.notification === 'disabled' ? (form.dataset.successMessage || __('Your message has been received. Thank you!', 'formvoro')) : __('Your message was saved, but the email notification could not be sent.', 'formvoro');
      } catch (error) { status.textContent = error instanceof Error ? error.message : __('Please try again later.', 'formvoro'); }
      finally { button.disabled = false; }
    });
    const submit = form.querySelector('button[type="submit"]');
    if (submit) submit.disabled = false;
  });
})();
