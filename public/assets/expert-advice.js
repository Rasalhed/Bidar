(() => {
  const starters = document.querySelector('.ea-starters');
  const question = document.getElementById('ea-question');
  if (starters && question) {
    const buttons = Array.from(starters.querySelectorAll('[data-prompt]'));
    // Don't replace a question the grower has already started writing.
    const sync = () => {
      const custom = question.value.trim() && !buttons.some(b => b.dataset.prompt === question.value);
      for (const button of buttons) button.disabled = !!custom;
    };
    for (const button of buttons) {
      button.addEventListener('click', () => {
        question.value = button.dataset.prompt;
        question.focus();
        question.setSelectionRange(question.value.length, question.value.length);
      });
    }
    // Both routes to chat should carry an existing draft without putting it in a URL.
    question.closest('.ea-ai').querySelector('header a').addEventListener('click', event => {
      if (!question.value.trim() || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      question.form.requestSubmit();
    });
    question.addEventListener('input',sync);
    window.addEventListener('pageshow',sync);
    sync();
    starters.hidden = false;
  }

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
