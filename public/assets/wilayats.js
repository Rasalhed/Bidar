// Search the options on the page so the native menu, search and submitted
// value always refer to exactly the same places, even offline.
(() => {
  const dialog = document.getElementById('wilayat-search');
  if (!dialog?.showModal) return;
  const search = dialog.querySelector('input');
  const results = dialog.querySelector('.wilayat-results');
  const empty = dialog.querySelector('[role=status]');
  const normalize = s => s.toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f\u064b-\u065f\u0670ـ]/g,'')
    .replace(/ٱ/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').replace(/[^\p{L}\p{M}\p{N}]/gu,'');
  let source;
  const filter = () => {
    const term = normalize(search.value);
    for (const item of results.querySelectorAll('button')) item.hidden = !item.dataset.search.includes(term);
    for (const group of results.querySelectorAll('section')) group.hidden = !group.querySelector('button:not([hidden])');
    empty.hidden = !!results.querySelector('button:not([hidden])');
    results.scrollTop = 0;
  };
  for (const control of document.querySelectorAll('.wilayat-control')) {
    const trigger = control.querySelector('button');
    trigger.hidden = false;
    trigger.onclick = () => {
      source = control.querySelector('select');
      if (source.disabled) return;
      results.replaceChildren();
      search.value = '';
      let lastGroup;
      let container;
      for (const option of source.options) {
        const group = option.closest('optgroup');
        if (group !== lastGroup) {
          lastGroup = group;
          container = document.createElement('section');
          if (group) {
            const heading = document.createElement('h3');
            heading.textContent = group.label;
            container.append(heading);
          }
          results.append(container);
        }
        const item = document.createElement('button');
        item.type = 'button';
        item.textContent = option.label;
        item.value = option.value;
        if (option.selected) item.setAttribute('aria-current','true');
        item.dataset.search = normalize([option.label, option.value, option.dataset.search,
          group?.label, group?.dataset.search].join(' '));
        container.append(item);
      }
      filter();
      dialog.showModal();
      search.focus();
    };
  }
  results.onclick = e => {
    const button = e.target.closest('button');
    if (!button) return;
    dialog.close();
    if (source.value === button.value) return;
    source.value = button.value;
    source.dispatchEvent(new Event('input',{bubbles:true}));
    source.dispatchEvent(new Event('change',{bubbles:true}));
  };
  dialog.querySelector('.iconbtn').onclick = () => dialog.close();
  dialog.onclick = e => {
    if (e.target !== dialog) return;
    const r = dialog.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dialog.close();
  };
  search.oninput = filter;
  dialog.onkeydown = e => {
    if (e.isComposing) return;
    const items = [...results.querySelectorAll('button:not([hidden])')];
    if (e.target === search && e.key === 'Enter') {
      e.preventDefault();
      if (items.length === 1) items[0].click();
      else items[0]?.focus();
    } else if (['ArrowDown','ArrowUp'].includes(e.key)) {
      e.preventDefault();
      const index = items.indexOf(e.target);
      const next = e.key === 'ArrowDown' ? index + 1 : (e.target === search ? items.length - 1 : index - 1);
      (items[next] || search).focus();
    }
  };
})();
