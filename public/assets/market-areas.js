document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector('.market-areas');
  if (!root) return;
  const all = root.querySelector('[name="all_wilayats"]');
  const details = root.querySelector('.ma-details');
  const options = root.querySelector('.ma-options');
  const tools = root.querySelector('.ma-tools');
  const search = tools.querySelector('input');
  const clear = tools.querySelector('button');
  const selected = root.querySelector('.ma-selected');
  const count = root.querySelector('.ma-count');
  const choices = [...options.querySelectorAll('.ma-choice')];
  const groups = [...options.querySelectorAll('.ma-group')];
  const normalize = text => text.toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f\u064b-\u065f\u0670ـ]/g, '').replace(/[_-]/g, ' ').trim();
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
  const refresh = () => {
    // Retain local choices if a seller switches back from nationwide coverage.
    details.hidden = options.disabled = all.checked;
    const labels = choices.filter(choice => choice.querySelector('input').checked);
    selected.textContent = labels.map(choice => choice.textContent.trim()).join(' · ');
    root.querySelector('.ma-result').hidden = clear.hidden = !labels.length;
    count.querySelector('b').textContent = labels.length;
  };
  root.addEventListener('change', refresh);
  search.addEventListener('input', filter);
  search.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.isComposing) {
      event.preventDefault();
      options.querySelector('.ma-choice:not([hidden]) input')?.focus();
    }
  });
  clear.onclick = () => {
    for (const box of options.querySelectorAll(':checked')) box.checked = false;
    search.value = '';
    filter();
    refresh();
    root.dispatchEvent(new Event('input', { bubbles: true }));
    search.focus();
  };
  const sync = () => { refresh(); filter(); };
  all.form.addEventListener('reset', () => setTimeout(sync, 0));
  window.addEventListener('pageshow', sync);
  tools.hidden = false;
  sync();
});
