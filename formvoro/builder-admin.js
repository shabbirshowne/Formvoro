(() => {
  const { __, sprintf } = window.wp?.i18n || { __: text => text, sprintf: (text, ...values) => text.replace(/%\d*\$?[ds]/g, () => String(values.shift())) };
  const form = document.getElementById('showne-builder-form') || document.getElementById('post');
  const container = document.getElementById('showne-builder-fields');
  const add = document.getElementById('showne-builder-add');
  const output = document.getElementById('showne-builder-schema');
  const error = document.getElementById('showne-builder-error');
  if (!form || !container || !add || !output || !window.showneBuilder) return;
  const fields = JSON.parse(JSON.stringify(window.showneBuilder.fields));
  const core = new Set(['name', 'email', 'subject', 'message', 'consent']);
  const types = {text:__('Short text', 'formvoro'), textarea:__('Paragraph', 'formvoro'), email:__('Email', 'formvoro'), phone:__('Phone', 'formvoro'), url:__('Website URL', 'formvoro'), select:__('Dropdown', 'formvoro'), radio:__('Radio choices', 'formvoro'), checkbox:__('Checkbox choices', 'formvoro'), hidden:__('Hidden field', 'formvoro')};
  const node = (tag, text) => { const el = document.createElement(tag); if (text) el.textContent = text; return el; };
  const button = (text, action, disabled = false) => { const el = node('button', text); el.type = 'button'; el.className = 'button'; el.disabled = disabled; el.addEventListener('click', action); return el; };
  const preview = node('section'); preview.className = 'formvoro-builder-preview'; preview.setAttribute('aria-label', __('Form preview', 'formvoro'));
  preview.append(node('h2', __('Form preview', 'formvoro')), node('p', __('Visual preview only. Conditional fields are shown with their rules; save your changes to use them.', 'formvoro')));
  const sizes = node('div'); sizes.className = 'formvoro-preview-sizes'; sizes.setAttribute('aria-label', __('Preview width', 'formvoro'));
  const viewport = node('div'); viewport.className = 'formvoro-preview-viewport';
  const previewBody = node('div'); previewBody.className = 'formvoro-preview-body'; viewport.append(previewBody);
  const sizeButtons = [];
  [['desktop', __('Desktop', 'formvoro'), '100%'], ['tablet', __('Tablet', 'formvoro'), '768px'], ['mobile', __('Mobile', 'formvoro'), '390px']].forEach(([key, label, width], index) => {
    const control = button(label, () => { viewport.style.maxWidth = width; viewport.classList.toggle('formvoro-preview-mobile', key === 'mobile'); sizeButtons.forEach(item => item.setAttribute('aria-pressed', String(item === control))); });
    control.setAttribute('aria-pressed', String(index === 0)); sizeButtons.push(control); sizes.append(control);
  });
  preview.id = 'formvoro-preview';
  preview.append(sizes, viewport); (add.closest('p') || container).insertAdjacentElement('afterend', preview);
  if (location.hash === '#formvoro-preview') {
    preview.tabIndex = -1;
    requestAnimationFrame(() => { preview.focus(); preview.scrollIntoView({ block: 'center' }); });
  }
  function renderPreview() {
    previewBody.replaceChildren();
    if (!fields.length) { previewBody.append(node('p', __('Add a field to see the preview.', 'formvoro'))); return; }
    fields.forEach(field => {
      const group = node('div'); group.className = 'formvoro-preview-field' + (field.width === 'half' ? ' formvoro-preview-field-half' : '');
      const label = node('span', `${field.label || __('Untitled field', 'formvoro')}${field.required ? ' *' : ''}`); label.className = 'formvoro-preview-label'; group.append(label);
      if (field.type === 'hidden') { group.append(node('small', __('Hidden on the form; its fixed value is public. Do not use it for secrets.', 'formvoro'))); previewBody.append(group); return; }
      if (field.condition) {
        const parent = fields.find(item => item.id === field.condition.field);
        /* translators: 1: field label, 2: selected answer. */
        group.append(node('small', sprintf(__('Shown when %1$s is %2$s.', 'formvoro'), parent?.label || field.condition.field, field.condition.equals || __('selected', 'formvoro'))));
      }
      if (['radio', 'checkbox'].includes(field.type)) {
        (field.options || []).forEach(value => { const choice = node('label'); const input = node('input'); input.type = field.type; input.disabled = true; input.checked = field.type === 'radio' ? field.default_value === value : (field.default_values || []).includes(value); choice.append(input, document.createTextNode(` ${value}`)); group.append(choice); });
      } else if (field.type === 'consent') {
        const input = node('input'); input.type = 'checkbox'; input.disabled = true; input.setAttribute('aria-label', field.label || __('Consent', 'formvoro')); group.append(input);
      } else if (field.type === 'select') {
        const input = node('select'); input.disabled = true; input.setAttribute('aria-label', field.label || __('Untitled field', 'formvoro')); const placeholder = node('option', field.placeholder || __('Select an option', 'formvoro')); placeholder.value = ''; input.append(placeholder); (field.options || []).forEach(value => input.append(node('option', value))); input.value = field.default_value || ''; group.append(input);
      } else {
        const input = node(field.type === 'textarea' ? 'textarea' : 'input');
        if (field.type !== 'textarea') input.type = field.type === 'phone' ? 'tel' : field.type;
        input.disabled = true; input.setAttribute('aria-label', field.label || __('Untitled field', 'formvoro')); input.placeholder = field.placeholder || ''; if (field.type !== 'file') input.value = field.default_value || ''; group.append(input);
      }
      if (field.description) group.append(node('small', field.description));
      previewBody.append(group);
    });
    const submit = button(typeof window.showneBuilder.submitLabel === 'string' && window.showneBuilder.submitLabel ? window.showneBuilder.submitLabel : __('Send message', 'formvoro'), () => {}, true); previewBody.append(submit);
  }
  function makeInput(labelText, value, update, disabled = false, maxLength = null) {
    const label = node('label'); label.append(node('span', labelText));
    const input = node('input'); input.type = 'text'; input.value = value || ''; input.disabled = disabled; if (maxLength) input.maxLength = maxLength; input.addEventListener('input', () => { update(input.value); renderPreview(); }); label.append(input); return label;
  }
  function render() {
    container.replaceChildren();
    fields.forEach((field, index) => {
      const card = node('fieldset'); card.className = 'showne-builder-field';
      /* translators: 1: field number, 2: field label. */
      card.append(node('legend', sprintf(__('Field %1$d: %2$s', 'formvoro'), index + 1, field.label || field.id)));
      const grid = node('div'); grid.className = 'showne-builder-grid';
      grid.append(makeInput(__('Field ID', 'formvoro'), field.id, value => { field.id = value; }, core.has(field.id) || field.id === 'attachment'));
      grid.append(makeInput(__('Label', 'formvoro'), field.label, value => { field.label = value; }));
      const typeLabel = node('label'); typeLabel.append(node('span', __('Type', 'formvoro'))); const select = node('select');
      const choices = {...types}; if (field.type === 'file') choices.file = __('File upload', 'formvoro'); if (field.type === 'consent') choices.consent = __('Privacy consent', 'formvoro');
      Object.entries(choices).forEach(([value, label]) => { const option = node('option', label); option.value = value; option.selected = value === field.type; select.append(option); });
      select.disabled = core.has(field.id) || field.id === 'attachment'; select.addEventListener('change', () => { field.type = select.value; delete field.default_value; delete field.default_values; if (field.type === 'hidden') { field.required = false; delete field.condition; delete field.width; delete field.description; delete field.custom_error; delete field.max_length; delete field.options; field.placeholder = ''; } if (['select','radio','checkbox'].includes(field.type)) { if (!field.options) field.options = ['Option 1']; delete field.max_length; } render(); }); typeLabel.append(select); grid.append(typeLabel);
      if (field.type !== 'hidden') grid.append(makeInput(__('Placeholder', 'formvoro'), field.placeholder, value => { field.placeholder = value; })); card.append(grid);
      if (field.type !== 'hidden') {
        const widthLabel = node('label'); widthLabel.append(node('span', __('Field width', 'formvoro'))); const width = node('select');
        [['full', __('Full width', 'formvoro')], ['half', __('Half width', 'formvoro')]].forEach(([value, label]) => { const option = node('option', label); option.value = value; width.append(option); });
        width.value = field.width === 'half' ? 'half' : 'full'; width.addEventListener('change', () => { if (width.value === 'half') field.width = 'half'; else delete field.width; renderPreview(); }); widthLabel.append(width); grid.append(widthLabel);
      } else {
        grid.append(makeInput(__('Fixed value (public)', 'formvoro'), field.default_value, value => { field.default_value = value; }, false, 200));
        card.append(node('p', __('This value is public and cannot be used for secrets. The server uses the saved value.', 'formvoro')));
      }
      if (['name','email','subject','message'].includes(field.id)) {
        const settings = node('div'); settings.className = 'showne-builder-grid';
        settings.append(makeInput(__('Description', 'formvoro'), field.description, value => { if (value) field.description = value; else delete field.description; }, false, 300));
        card.append(settings);
      }
      if (!core.has(field.id) && field.id !== 'attachment' && field.type !== 'hidden') {
        if (['text','textarea','email','phone','url','select','radio','checkbox'].includes(field.type)) {
          const validation = node('div'); validation.className = 'showne-builder-grid';
          validation.append(makeInput(__('Server validation message (optional)', 'formvoro'), field.custom_error, value => { if (value) field.custom_error = value; else delete field.custom_error; }, false, 200));
          card.append(validation);
        }
        if (['select','radio','checkbox'].includes(field.type)) {
          const settings = node('div'); settings.className = 'showne-builder-grid';
          settings.append(makeInput(__('Description', 'formvoro'), field.description, value => { if (value) field.description = value; else delete field.description; }));
          card.append(settings);
        }
        if (['text','textarea','email','phone','url'].includes(field.type)) {
          const settings = node('div'); settings.className = 'showne-builder-grid';
          settings.append(makeInput(__('Description', 'formvoro'), field.description, value => { if (value) field.description = value; else delete field.description; }));
          settings.append(makeInput(__('Default value', 'formvoro'), field.default_value, value => { if (value) field.default_value = value; else delete field.default_value; }));
          const limitLabel = node('label'); limitLabel.append(node('span', __('Character limit (optional)', 'formvoro')));
          const limit = node('input'); limit.type = 'number'; limit.min = '1'; limit.max = '2000'; limit.value = field.max_length || '';
          limit.addEventListener('input', () => { if (limit.value) field.max_length = Number(limit.value); else delete field.max_length; });
          limitLabel.append(limit); settings.append(limitLabel); card.append(settings);
        }
        const eligible = fields.slice(0, index).filter(item => ['select','radio'].includes(item.type) && !item.condition);
        const conditionLabel = node('label'); conditionLabel.className = 'showne-builder-options'; conditionLabel.append(node('span', __('Show this field when (optional)', 'formvoro')));
        const conditionSelect = node('select'); const always = node('option', __('Always show', 'formvoro')); always.value = ''; conditionSelect.append(always);
        if (field.condition && !eligible.some(item => item.id === field.condition.field)) { const invalid = node('option', __('Previous condition is no longer valid', 'formvoro')); invalid.value = field.condition.field; conditionSelect.append(invalid); }
        eligible.forEach(item => { const option = node('option', item.label || item.id); option.value = item.id; conditionSelect.append(option); });
        conditionSelect.value = field.condition?.field || '';
        conditionSelect.addEventListener('change', () => { const parent = eligible.find(item => item.id === conditionSelect.value); if (parent) field.condition = {field:parent.id, equals:(parent.options || [])[0] || ''}; else delete field.condition; render(); });
        conditionLabel.append(conditionSelect); card.append(conditionLabel);
        if (field.condition) {
          const parent = eligible.find(item => item.id === field.condition.field);
          if (parent) {
            const expectedLabel = node('label'); expectedLabel.className = 'showne-builder-options'; expectedLabel.append(node('span', __('Selected answer', 'formvoro')));
            const expected = node('select');
            if (!(parent.options || []).includes(field.condition.equals)) { const invalid = node('option', __('Previous answer is no longer available', 'formvoro')); invalid.value = field.condition.equals; expected.append(invalid); }
            (parent.options || []).forEach(value => { const option = node('option', value); option.value = value; expected.append(option); });
            expected.value = field.condition.equals; expected.addEventListener('change', () => { field.condition.equals = expected.value; renderPreview(); }); expectedLabel.append(expected); card.append(expectedLabel);
          }
        }
      }
      if (['select','radio','checkbox'].includes(field.type)) {
        const label = node('label'); label.className = 'showne-builder-options'; label.append(node('span', __('Choices, one per line', 'formvoro'))); const input = node('textarea'); input.rows = 3; input.value = (field.options || []).join('\n'); label.append(input); card.append(label);
        let defaultSelect, checkboxDefaults;
        const updateDefaultOptions = () => {
          if (!defaultSelect) return;
          defaultSelect.replaceChildren(); const none = node('option', __('No default choice', 'formvoro')); none.value = ''; defaultSelect.append(none);
          if (field.default_value && !(field.options || []).includes(field.default_value)) { const invalid = node('option', __('Previous default is no longer available', 'formvoro')); invalid.value = field.default_value; defaultSelect.append(invalid); }
          (field.options || []).forEach(value => { const option = node('option', value); option.value = value; defaultSelect.append(option); }); defaultSelect.value = field.default_value || '';
        };
        if (['select','radio'].includes(field.type)) {
          const defaultLabel = node('label'); defaultLabel.className = 'showne-builder-options'; defaultLabel.append(node('span', __('Default choice (optional)', 'formvoro'))); defaultSelect = node('select'); updateDefaultOptions(); defaultSelect.addEventListener('change', () => { if (defaultSelect.value) field.default_value = defaultSelect.value; else delete field.default_value; renderPreview(); }); defaultLabel.append(defaultSelect); card.append(defaultLabel);
        }
        const updateCheckboxDefaults = () => {
          if (!checkboxDefaults) return;
          checkboxDefaults.replaceChildren(node('legend', __('Default choices (optional)', 'formvoro')));
          const choices = [...new Set([...(field.options || []), ...(field.default_values || [])])];
          choices.forEach(value => {
            const choice = node('label'); const check = node('input'); check.type = 'checkbox'; check.checked = (field.default_values || []).includes(value);
            check.addEventListener('change', () => { const values = new Set(field.default_values || []); if (check.checked) values.add(value); else values.delete(value); if (values.size) field.default_values = [...values]; else delete field.default_values; renderPreview(); });
            choice.append(check, document.createTextNode(' ' + value));
            if (!(field.options || []).includes(value)) choice.append(node('small', ' — ' + __('Choice no longer available', 'formvoro')));
            checkboxDefaults.append(choice);
          });
        };
        if (field.type === 'checkbox') { checkboxDefaults = node('fieldset'); checkboxDefaults.className = 'showne-builder-options'; updateCheckboxDefaults(); card.append(checkboxDefaults); }
        input.addEventListener('input', () => { field.options = input.value.split('\n').map(x => x.trim()).filter(Boolean); updateDefaultOptions(); updateCheckboxDefaults(); renderPreview(); });
      }
      if (field.type !== 'hidden') { const required = node('label'); required.className = 'showne-builder-required'; const box = node('input'); box.type = 'checkbox'; box.checked = !!field.required; box.disabled = core.has(field.id) && field.id !== 'subject'; box.addEventListener('change', () => { field.required = box.checked; renderPreview(); }); required.append(box, document.createTextNode(' ' + __('Required', 'formvoro'))); card.append(required); }
      const controls = node('div'); controls.className = 'showne-builder-controls';
      controls.append(button(__('Move up', 'formvoro'), () => { [fields[index-1], fields[index]] = [fields[index], fields[index-1]]; render(); }, index === 0));
      controls.append(button(__('Move down', 'formvoro'), () => { [fields[index+1], fields[index]] = [fields[index], fields[index+1]]; render(); }, index === fields.length - 1));
      controls.append(button(__('Remove', 'formvoro'), () => { if (window.confirm(__('Remove this field? Existing messages will remain unchanged.', 'formvoro'))) { fields.splice(index, 1); render(); } }, core.has(field.id)));
      card.append(controls); container.append(card);
    });
    renderPreview();
  }
  add.addEventListener('click', () => { if (fields.length >= 30) { error.textContent = __('A form can have at most 30 fields.', 'formvoro'); return; } let i = 1; while (fields.some(f => f.id === `field_${i}`)) i++; fields.push({id:`field_${i}`,type:'text',label:__('New field', 'formvoro'),placeholder:'',required:false}); error.textContent = ''; render(); });
  form.addEventListener('submit', event => { if (new Set(fields.map(f => f.id)).size !== fields.length) { event.preventDefault(); error.textContent = __('Each field ID must be unique.', 'formvoro'); return; } output.value = JSON.stringify(fields); });
  render();
})();
