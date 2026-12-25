/* Bidar: small progressive enhancements. Every page works without this file. */
(() => {
  'use strict';
  const ar = document.documentElement.lang === 'ar';
  const say = (a, b) => ar ? a : (window.bidarText?.(b) ?? b);
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const chatChoice = $('details#ai-chat');
  if (chatChoice && location.hash === '#ai-chat') chatChoice.open = true;
  const picker = $('details.language-picker');
  if (picker) {
    document.addEventListener('click', event => {
      if (!picker.contains(event.target)) picker.open = false;
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && picker.open) {
        picker.open = false;
        $('summary', picker).focus();
      }
    });
  }
  const store = {
    get(k) { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } },
    set(k, v) { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); return true; } catch { return false; } },
  };

  /* ---------- forms: confirm, auto-submit, errors ---------- */
  document.addEventListener('submit', e => {
    const text = e.submitter?.dataset.confirm || e.target.dataset.confirm;
    if (text && !confirm(text)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);
  document.addEventListener('change', e => { if (e.target.matches('[data-autosubmit]')) e.target.form.requestSubmit(); });
  $('[data-errors]')?.focus();
  if (matchMedia('(min-width:1040px)').matches) $$('details[data-wide]').forEach(d => { d.open = true; });
  const chem = $('[data-show-for]');
  if (chem) {
    const sync = () => { chem.hidden = $('input[name=category]:checked')?.value !== chem.dataset.showFor; };
    $$('input[name=category]').forEach(r => r.addEventListener('change', sync));
    sync();
  }
  $$('[data-minlength]').forEach(hint => {
    const input = $('#' + hint.dataset.for);
    input?.addEventListener('input', () => {
      const count = Array.from(input.value).length;
      hint.classList.toggle('met', count >= +hint.dataset.minlength);
      input.setCustomValidity(count && count < +hint.dataset.minlength ? hint.textContent : '');
    });
  });

  /* ---------- photos ---------- */
  async function shrink(file) {
    if (!window.createImageBitmap || file.size < 900000 || file.size > 30000000 || !/image\/(jpeg|webp)$/.test(file.type)) return file;
    try {
      const img = await createImageBitmap(file);
      const k = Math.min(1, 1800 / Math.max(img.width, img.height));
      const c = document.createElement('canvas');
      c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      img.close();
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
      return blob && blob.size < file.size ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;
    } catch { return file; }
  }
  $$('[data-photos]').forEach(box => {
    if (!window.DataTransfer) return;
    const max = +box.dataset.max, shots = $('.shots', box), status = $('[data-photo-status]', box);
    const inputs = $$('input[type=file]', box), bank = inputs[inputs.length - 1];
    const hint = status.textContent;
    let files = [];
    const count = () => $$('.shot', shots).length;
    const refresh = () => {
      const dt = new DataTransfer();
      files.forEach(f => dt.items.add(f));
      bank.files = dt.files;
      const n = count();
      shots.classList.toggle('one', n === 1);
      $('.pickrow', box).hidden = n >= max;
      box.dispatchEvent(new CustomEvent('photos', { bubbles: true, detail: n }));
    };
    const remover = (fig, drop) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = say('إزالة', 'Remove');
      b.onclick = () => { drop(); fig.remove(); status.textContent = hint; refresh(); };
      fig.append(b);
    };
    $$('[data-kept]', shots).forEach(fig => { const l = $('label', fig); l.hidden = true; remover(fig, () => l.remove()); });
    inputs.forEach(input => input.addEventListener('change', async () => {
      const chosen = [...input.files], room = max - count();
      if (input !== bank) input.value = '';
      if (!chosen.length) { refresh(); return; }
      const ok = chosen.filter(f => /image\/(jpeg|png|webp)$/.test(f.type));
      status.textContent = say('جارٍ تجهيز الصورة…', 'Preparing the photo…');
      box.closest('form').dataset.preparing = '1';
      for (const raw of ok.slice(0, room)) {
        const f = await shrink(raw);
        files.push(f);
        const fig = document.createElement('figure'), img = new Image();
        fig.className = 'shot';
        img.src = URL.createObjectURL(f);
        img.alt = say('الصورة المختارة', 'Chosen photo');
        fig.append(img);
        remover(fig, () => { URL.revokeObjectURL(img.src); files = files.filter(x => x !== f); });
        shots.append(fig);
      }
      delete box.closest('form').dataset.preparing;
      status.textContent = ok.length < chosen.length ? say('تُقبل صور JPG وPNG وWebP فقط.', 'Only JPG, PNG or WebP photos are accepted.')
        : ok.length > room ? say('يمكنك إضافة %d صور كحد أقصى.', 'You can add up to %d photos.').replace('%d', max) : hint;
      refresh();
    }));
    refresh();
  });

  /* ---------- unfinished text is kept on this device ---------- */
  $$('form[data-draft]').forEach(form => {
    const key = 'bidar-draft-' + form.dataset.draft;
    const fields = () => [...form.elements].filter(f => f.name && !f.hasAttribute('data-no-draft') && !['hidden', 'file', 'submit', 'password'].includes(f.type) && f.name !== 'keep[]');
    const saved = store.get(key);
    if (saved && Date.now() - saved.at < 7 * 864e5 && !$('[data-errors]')) {
      let used = false;
      // Drafts created before multi-wilayat selling had one local select.
      if (form.dataset.draft === 'sell' && saved.v.wilayat && !saved.v.all_wilayats) {
        saved.v.all_wilayats = '0';
        saved.v['wilayats[]'] = [saved.v.wilayat];
      }
      for (const f of fields()) {
        const v = saved.v[f.name];
        if (v === undefined) continue;
        if (f.name === 'all_wilayats' || f.name === 'wilayats[]') {
          f.checked = [].concat(v).includes(f.value);
          used = true;
        } else if (f.type === 'radio' || f.type === 'checkbox') { if (!form.querySelector(`[name="${f.name}"]:checked`) && [].concat(v).includes(f.value)) { f.checked = true; } }
        else if (!f.value && v) { f.value = v; used = true; }
      }
      if (used) {
        const p = document.createElement('p');
        p.className = 'notice info';
        p.setAttribute('role', 'status');
        p.textContent = say('استعدنا ما كتبته سابقاً. ', 'We restored what you wrote earlier. ');
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'link'; b.textContent = say('ابدأ من جديد', 'Start again');
        b.onclick = () => { store.set(key, null); form.reset(); p.remove(); };
        p.append(b);
        form.prepend(p);
      }
    }
    form.addEventListener('input', () => {
      const v = {};
      for (const f of fields()) {
        if (f.type === 'radio') { if (f.checked) v[f.name] = f.value; }
        else if (f.type === 'checkbox') { if (f.checked) (v[f.name] ||= []).push(f.value); }
        else if (f.value) v[f.name] = f.value;
      }
      store.set(key, { at: Date.now(), v });
    });
  });

  /* ---------- sending with progress: a lost connection never clears the form ---------- */
  $$('form[data-send]').forEach(form => form.addEventListener('submit', async e => {
    if (e.defaultPrevented || !window.FormData || !window.XMLHttpRequest) return;
    e.preventDefault();
    while (form.dataset.preparing) await new Promise(r => setTimeout(r, 120));
    const data = new FormData(form);
    if (e.submitter?.name) data.append(e.submitter.name, e.submitter.value);
    const pic = $('.shot img', form)?.src;
    const panel = document.createElement('section');
    panel.className = 'busy';
    panel.setAttribute('role', 'status');
    panel.innerHTML = (pic ? '<img alt="">' : '') + '<h2></h2><div class="meter"><i></i></div><p class="muted"></p>';
    if (pic) $('img', panel).src = pic;
    const head = $('h2', panel), meter = $('.meter', panel), note = $('p', panel);
    head.textContent = say('جارٍ الإرسال…', 'Sending…');
    form.hidden = true;
    form.after(panel);
    panel.scrollIntoView({ block: 'center' });
    const x = new XMLHttpRequest();
    x.open('POST', form.action);
    x.setRequestHeader('X-Bidar', 'form');
    x.timeout = 120000;
    x.upload.onprogress = p => { if (p.lengthComputable) $('i', meter).style.width = Math.round(100 * p.loaded / p.total) + '%'; };
    x.upload.onload = () => {
      meter.classList.add('wait');
      head.textContent = form.dataset.wait || say('لحظة من فضلك…', 'One moment…');
      note.textContent = form.dataset.waitNote || '';
    };
    const failed = () => {
      panel.remove();
      form.hidden = false;
      let box = $('.sendfail', form);
      if (!box) { box = document.createElement('div'); box.className = 'flash err sendfail'; box.setAttribute('role', 'alert'); form.prepend(box); }
      box.textContent = say('انقطع الاتصال ولم يصل طلبك. صورك وما كتبته ما زالت هنا؛ حاول مرة أخرى.', 'The connection dropped and nothing was sent. Your photos and text are still here; please try again.');
      box.scrollIntoView({ block: 'center' });
    };
    x.onerror = x.ontimeout = failed;
    x.onload = () => {
      if (x.status >= 500) { failed(); return; }
      if ((x.getResponseHeader('Content-Type') || '').includes('json')) {
        const to = JSON.parse(x.responseText).location;
        if (form.dataset.draft && !/\/login$/.test(to)) store.set('bidar-draft-' + form.dataset.draft, null);
        if (new URL(to, location.href).pathname === location.pathname && to.includes('#')) { location.href = to; location.reload(); } else location.href = to;
        return;
      }
      document.open(); document.write(x.responseText); document.close();
      scrollTo(0, 0);
    };
    x.send(data);
  }));

  // Measure real rows so the same control works for tiles and variable-width
  // crop names, including right-to-left layouts and the hidden photo step.
  $$('.crop-next').forEach(control => {
    const grid = control.parentElement;
    const choices = () => $$(':scope > a, :scope > label', grid);
    const button = $('button', control);
    let limit = 3, width = 0, shown = 0;
    // Keep saved choices in view when editing. Moving the existing labels
    // retains checked inputs and leaves all other crops in catalogue order.
    const first = choices()[0];
    if (!first) return;
    const selected = choices().filter(item => $('input:checked', item));
    if (selected.length) first.before(...selected);
    const filter = $('a.on', grid);
    if (filter && filter !== first) first.after(filter);
    const items = choices();
    const render = () => {
      width = grid.clientWidth;
      if (!width) return;
      items.forEach(item => { item.hidden = false; });
      let top, row = 0;
      shown = items.length;
      for (let i = 0; i < items.length; i++) {
        const y = items[i].offsetTop;
        if (y !== top) { top = y; row++; }
        if (row > limit) { shown = i; break; }
      }
      items.slice(shown).forEach(item => { item.hidden = true; });
      control.hidden = shown === items.length;
    };
    button.addEventListener('click', event => {
      const next = items[shown];
      limit += 3;
      render();
      if (next && !event.detail) ($('input', next) || next).focus();
    });
    render();
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => { if (grid.clientWidth !== width) render(); }).observe(grid);
    } else window.addEventListener('resize', render);
    document.fonts?.ready.then(render);
  });

  /* ---------- Diagnose: one step at a time ---------- */
  const steps = $('form[data-steps]');
  if (steps) {
    const parts = $$('[data-step]', steps), line = $$('.stepline li');
    let n = 0, photos = $$('.shot', steps).length;
    const next = $$('[data-next]', steps);
    const show = (i, move = true) => {
      n = i;
      parts.forEach((p, k) => { p.hidden = k !== i; });
      line.forEach((l, k) => { l.className = k === i ? 'on' : k < i ? 'was' : ''; k === i ? l.setAttribute('aria-current', 'step') : l.removeAttribute('aria-current'); });
      if (move) { const h = $('h1,h2', parts[i]); h.tabIndex = -1; h.focus({ preventScroll: true }); scrollTo(0, 0); }
    };
    const sync = () => next.forEach(b => { b.hidden = !photos; });
    steps.addEventListener('photos', e => { const first = !photos; photos = e.detail; sync(); if (first && photos) next[0].scrollIntoView({ block: 'center' }); });
    next.forEach(b => { b.addEventListener('click', () => show(1)); });
    $$('[data-prev]', steps).forEach(b => { b.hidden = false; b.addEventListener('click', () => show(0)); });
    steps.addEventListener('submit', e => { if (!photos) { e.preventDefault(); e.stopImmediatePropagation(); show(0); } }, true);
    sync();
    show(photos && steps.dataset.steps === '1' ? 1 : 0, false);
  }

  /* ---------- Joining: details followed by an emailed code ---------- */
  const wiz = $('form[data-wizard]');
  if (wiz && wiz.elements.contact) {
    const parts = $$('[data-step]', wiz);
    const progress = $('[data-signup-progress]');
    const contact = wiz.elements.contact, feedback = $('#e-contact');
    const validateContact = complete => {
      const value = contact.value.trim();
      const phone = /^[+()\s.\-0-9٠-٩۰-۹০-৯०-९]+$/.test(value) && /[0-9٠-٩۰-۹০-৯०-९]/.test(value);
      const message = phone && (complete || value.replace(/[^0-9٠-٩۰-۹০-৯०-९]/g, '').length >= 6)
        ? contact.dataset.sms
        : complete && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) ? contact.dataset.invalidEmail : '';
      feedback.textContent = message;
      contact.setCustomValidity(message);
      if (message) {
        contact.setAttribute('aria-invalid', 'true');
        contact.setAttribute('aria-describedby', feedback.id);
      } else {
        contact.removeAttribute('aria-invalid');
        contact.removeAttribute('aria-describedby');
      }
    };
    contact.addEventListener('input', () => validateContact(false));
    contact.addEventListener('blur', () => validateContact(true));
    progress.hidden = false;
    const show = (i, focus = true) => {
      parts.forEach((p, k) => { p.hidden = k !== i; });
      $$('li', progress).forEach((step, k) => {
        step.className = k === i ? 'on' : k < i ? 'was' : '';
        if (k === i) step.setAttribute('aria-current', 'step');
        else step.removeAttribute('aria-current');
      });
      if (focus) {
        $('input,select', parts[i])?.focus({ preventScroll: true });
        window.scrollTo(0, 0);
      }
    };
    const next = $('[data-next]', wiz), prev = $('[data-prev]', wiz);
    next.hidden = prev.hidden = false;
    next.onclick = () => {
      validateContact(true);
      const bad = $$('input,select', parts[0]).find(f => !f.checkValidity());
      if (bad === contact && feedback.textContent) contact.focus();
      else if (bad) bad.reportValidity();
      else show(1);
    };
    prev.onclick = () => show(0);
    parts[0].addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); next.click(); } });
    wiz.addEventListener('invalid', e => {
      if (parts[0].hidden && parts[0].contains(e.target)) show(0, false);
    }, true);
    show(0, false);
  }

  /* ---------- Ask: similar questions while typing ---------- */
  const title = $('[data-similar]');
  if (title) {
    const box = $('#similar');
    let timer, pending;
    const update = () => {
      clearTimeout(timer);
      pending?.abort();
      box.hidden = true;
      const s = title.value.trim();
      if (s.length < 5) return;
      timer = setTimeout(async () => {
        const request = pending = new AbortController();
        // A draft never belongs in a URL. Send only the title and selected crop.
        const body = new URLSearchParams({s, crop:title.form.elements.crop?.value || '', csrf:title.form.elements.csrf.value});
        try {
          const response = await fetch(title.dataset.similar, {method:'POST', body, signal:request.signal});
          const html = response.ok ? (await response.text()).trim() : '';
          if (request.signal.aborted) return;
          box.innerHTML = html;
          box.hidden = !html;
        } catch { /* Suggestions are optional. Keep the form usable offline. */ }
      }, 450);
    };
    title.addEventListener('input', update);
    title.form.addEventListener('change', e => { if (e.target.name === 'crop') update(); });
    title.form.addEventListener('reset', () => setTimeout(update, 0));
    if (title.value) update();
  }

  /* ---------- saved pages, on this device ---------- */
  const KEY = 'bidar-saved-v1';
  const valid = i => i && typeof i.title === 'string' && typeof i.path === 'string' && /^\/(?:[a-z0-9_-]+\/)*(?:crops|library|guides|market|questions)\/[a-z0-9-]+$/i.test(i.path);
  const load = () => { const d = store.get(KEY); return Array.isArray(d) ? d.filter(valid).slice(0, 100) : []; };
  const save = $('#save-current');
  if (save) {
    const draw = () => {
      const on = load().some(i => i.path === location.pathname);
      save.setAttribute('aria-pressed', on);
      $('span', save).textContent = on ? say('محفوظة', 'Saved') : say('احفظ الصفحة', 'Save page');
    };
    save.hidden = false;
    save.onclick = () => {
      const all = load(), rest = all.filter(i => i.path !== location.pathname);
      if (!store.set(KEY, rest.length === all.length ? [{ title: save.dataset.title, path: location.pathname }, ...rest] : rest)) alert(say('تعذّر الحفظ على هذا الجهاز.', 'Could not save on this device.'));
      draw();
    };
    draw();
    addEventListener('pageshow', draw);
  }
  const list = $('#saved-list');
  if (list) {
    const draw = () => {
      const all = load();
      list.hidden = !all.length;
      $('#saved-empty').hidden = !!all.length;
      list.replaceChildren(...all.map(i => {
        const li = document.createElement('li'), a = document.createElement('a'), b = document.createElement('button');
        a.href = i.path; a.textContent = i.title; a.className = 'grow link';
        b.className = 'link danger'; b.textContent = say('إزالة', 'Remove'); b.setAttribute('aria-label', b.textContent + ' ' + i.title);
        b.onclick = () => { store.set(KEY, load().filter(x => x.path !== i.path)); draw(); };
        li.append(a, b);
        return li;
      }));
    };
    draw();
  }
  const share = $('[data-share]');
  if (share && navigator.share) share.addEventListener('click', e => { e.preventDefault(); navigator.share({ title: document.title, url: location.href }).catch(() => {}); });

  if ('serviceWorker' in navigator) {
    const base = $('link[rel=manifest]').getAttribute('href').replace(/\/manifest\.webmanifest$/, '');
    navigator.serviceWorker.register(base + '/sw.js').catch(() => {});
  }
})();
