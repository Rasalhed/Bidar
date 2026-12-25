(() => {
  const library = document.querySelector('[data-reading]');
  if (!library) return;
  const input = library.querySelector('input[type="search"]');
  const empty = library.querySelector('.ea-none');
  const search = empty.querySelector('a');
  const clean = text => text.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f\u0640\u064b-\u065f]/g, '').replace(/ى/g, 'ي').trim();
  const shelves = Array.from(library.querySelectorAll('[data-shelf]'), group => {
    const title = group.querySelector('summary span').textContent;
    const items = Array.from(group.querySelectorAll('li'), li =>
      ({li, text:clean([title,li.textContent,li.dataset.keywords].join(' '))}));
    return {group,items,count:group.querySelector('small')};
  });
  let filtering = false;
  function filter() {
    const query = clean(input.value);
    const words = query.split(/\s+/);
    let total = 0;
    for (const shelf of shelves) {
      if (!filtering) shelf.wasOpen = shelf.group.open;
      let hits = 0;
      for (const {li,text} of shelf.items) {
        li.hidden = !words.every(word => text.includes(word));
        if (!li.hidden) hits++;
      }
      total += hits;
      shelf.count.textContent = hits;
      shelf.group.hidden = !hits;
      shelf.group.open = query ? !!hits : shelf.wasOpen;
    }
    filtering = !!query;
    empty.hidden = !!total;
    search.search = new URLSearchParams({s:input.value.trim()});
  }
  input.addEventListener('input',filter);
  input.form.addEventListener('submit',event=>{
    if (empty.hidden) {
      event.preventDefault();
      library.querySelector('details[open] li:not([hidden]) a')?.focus();
    }
  });
  window.addEventListener('pageshow',filter);
  filter();
})();
