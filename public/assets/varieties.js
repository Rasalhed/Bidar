(() => {
  'use strict';
  for (const field of document.querySelectorAll('[data-variety-field]')) {
    const select = field.querySelector('select');
    const form = select.form;
    const groups = new Map([...select.querySelectorAll('optgroup')].map(group => [group.dataset.crop, group]));
    const tip = field.querySelector('.variety-tip');
    const refresh = () => {
      const option = select.selectedOptions[0];
      tip.hidden = !option?.value;
      tip.querySelector('p').textContent = option?.dataset.tip || '';
      tip.querySelector('a').href = option?.dataset.source || '';
      if (form?.matches('[data-guide-variety]')) {
        const target = document.querySelector('[data-add-variety]');
        const url = new URL(location.href);
        if (select.value) url.searchParams.set('variety', select.value);
        else url.searchParams.delete('variety');
        const heal = document.querySelector('[data-heal-variety]');
        if (heal) {
          const link = new URL(heal.href);
          if (select.value) link.searchParams.set('variety', select.value);
          else link.searchParams.delete('variety');
          heal.href = link;
        }
        if (target) {
          target.value = select.value;
          target.form.elements.back.value = url.pathname + url.search;
        }
        if (location.protocol.startsWith('http')) history.replaceState(history.state, '', url);
      }
    };
    const show = (crop, value) => {
      const group = groups.get(crop);
      select.replaceChildren(select.options[0]);
      if (group) select.append(group);
      field.hidden = !group;
      select.value = value || '';
      if (select.selectedIndex < 0) select.selectedIndex = 0;
      refresh();
    };
    select.addEventListener('change', refresh);
    form?.addEventListener('change', event => {
      if (event.target.name === 'crop') show(event.target.value, '');
      if (event.target.name === 'what') show(event.target.dataset.crop ?? event.target.value, event.target.dataset.variety);
    });
    // The map inspector reuses the same form as the user changes squares.
    field.addEventListener('plant-selection', event => show(event.detail.crop, event.detail.variety));
    show(form?.elements.crop?.value || field.dataset.crop, field.dataset.initial);
  }
})();
