document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector('.market-areas');
  if (!root) return;
  const all = root.querySelector('[name="all_wilayats"][value="1"]');
  const local = root.querySelector('[name="all_wilayats"][value="0"]');
  const options = root.querySelector('.ma-options');
  const tools = root.querySelector('.ma-tools');
  const search = tools.querySelector('input');
  const clear = tools.querySelector('button');
  const selected = root.querySelector('.ma-selected');
  const count = root.querySelector('.ma-count');
  const choices = [...options.querySelectorAll('.ma-choice')];
  const groups = [...options.querySelectorAll('.ma-group')];
  const normalize = text => text.toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f\u064b-\u065f\u0670ـ]/g, '')
    .replace(/ٱ/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[^\p{L}\p{M}\p{N}]/gu, '');
  const names = choices.map(choice => {
    const group = choice.closest('.ma-group');
    return normalize([choice.dataset.search, choice.textContent, group.dataset.search,
      group.querySelector('legend')?.textContent].join(' '));
  });
  const filter = () => {
    const term = normalize(search.value);
    choices.forEach((choice, i) => { choice.hidden = !names[i].includes(term); });
    for (const group of groups) group.hidden = !group.querySelector('.ma-choice:not([hidden])');
    options.querySelector('[role="status"]').hidden = groups.some(group => !group.hidden);
    options.scrollTop = 0;
  };
  // Keep the list usable in both modes. Only submit the areas currently shown as selected.
  let previous = [];
  const refresh = () => {
    if (all.checked) {
      const checked = [...options.querySelectorAll('input:checked')];
      if (checked.length) previous = checked;
      for (const box of checked) box.checked = false;
    }
    const labels = choices.filter(choice => choice.querySelector('input').checked);
    selected.textContent = labels.map(choice => choice.textContent.trim()).join(' · ');
    root.querySelector('.ma-result').hidden = clear.hidden = !labels.length;
    count.querySelector('b').textContent = labels.length;
  };
  // Update the scope before the form's bubbling input listener saves a draft.
  const choose = ({ target }) => {
    if (target === local) {
      for (const box of previous) box.checked = true;
      previous = [];
    } else if (target.name === 'wilayats[]') {
      // Tapping a single area from nationwide starts a fresh selection.
      local.checked = true;
      previous = [];
    } else if (target !== all) return;
    refresh();
  };
  root.addEventListener('input', choose);
  root.addEventListener('change', choose);
  search.addEventListener('input', filter);
  search.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.isComposing) {
      event.preventDefault();
      options.querySelector('.ma-choice:not([hidden]) input')?.focus();
    }
  });
  clear.onclick = () => {
    previous = [];
    for (const box of options.querySelectorAll(':checked')) box.checked = false;
    search.value = '';
    filter();
    refresh();
    root.dispatchEvent(new Event('input', { bubbles: true }));
    search.focus();
  };
  const sync = () => { refresh(); filter(); };
  all.form.addEventListener('reset', () => {
    previous = [];
    setTimeout(sync, 0);
  });
  window.addEventListener('pageshow', sync);
  tools.hidden = false;
  sync();
});
