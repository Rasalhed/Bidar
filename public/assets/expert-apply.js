(() => {
  const form = document.querySelector('[data-expert-profile]');
  if (!form) return;
  const field = form.elements.expert_specialties;
  const choices = form.querySelector('.xa-choices');
  const key = s => s.toLowerCase().replace(/\s+/g,' ').trim();
  function tags() {
    const items = new Map();
    for (const tag of field.value.split(/[,،;؛]+/)) {
      if (key(tag)) items.set(key(tag),tag.trim());
    }
    return items;
  }
  function refresh() {
    const items = tags();
    for (const button of choices.children) {
      const selected = items.has(key(button.textContent));
      button.setAttribute('aria-pressed',String(selected));
      button.disabled = !selected && (items.size>=8 ||
        [...items.values(),button.textContent].join(', ').length>field.maxLength);
    }
  }
  for (const button of choices.children) {
    button.onclick = () => {
      const items = tags();
      const tag = key(button.textContent);
      if (items.has(tag)) items.delete(tag);
      else items.set(tag,button.textContent);
      field.value = [...items.values()].join(', ');
      refresh();
    };
  }
  field.addEventListener('input',refresh);
  refresh();
  choices.hidden = false;
})();
