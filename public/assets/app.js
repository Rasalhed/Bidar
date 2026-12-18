(function () {
  'use strict';
  // Show the pesticide/fertiliser box only for that category.
  var radios = document.querySelectorAll('input[name="category"]');
  var box = document.querySelector('[data-show-for]');
  function sync() {
    if (!box) return;
    var sel = document.querySelector('input[name="category"]:checked');
    box.classList.toggle('show', !!sel && sel.value === box.getAttribute('data-show-for'));
  }
  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();
  // Limit number of selected photos in the browser (server enforces too).
  document.querySelectorAll('input[type=file][data-max]').forEach(function (f) {
    f.addEventListener('change', function () {
      var max = parseInt(f.getAttribute('data-max'), 10);
      if (f.files.length > max) { alert(max + ' max'); f.value = ''; }
    });
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  // Crop page: tick off this month's tasks on this device (prototype checklist).
  document.querySelectorAll('[data-tasks]').forEach(function (box) {
    var key = 'bidar-tasks-' + box.getAttribute('data-tasks'), done = {};
    try { done = JSON.parse(localStorage.getItem(key) || '{}'); } catch (e) {}
    box.querySelectorAll('input[type=checkbox]').forEach(function (c) {
      c.checked = !!done[c.getAttribute('data-i')];
      c.addEventListener('change', function () { done[c.getAttribute('data-i')] = c.checked; try { localStorage.setItem(key, JSON.stringify(done)); } catch (e) {} });
    });
  });
  // Heal your plant: show the chosen photo inside the viewfinder.
  document.querySelectorAll('.viewfinder input[type=file]').forEach(function (f) {
    f.addEventListener('change', function () {
      var vf = f.closest('.viewfinder'), old = vf.querySelector('img');
      if (old) old.remove();
      if (f.files && f.files[0]) { var im = document.createElement('img'); im.alt = ''; im.src = URL.createObjectURL(f.files[0]); vf.insertBefore(im, vf.firstChild); vf.classList.add('has'); }
    });
  });
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });
  // Menus: one open drop-down at a time; close on outside click or Escape; phone menu button toggles the drawer.
  var dds = document.querySelectorAll('nav.main > details.dd');
  dds.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (d.open) dds.forEach(function (o) { if (o !== d) o.open = false; });
    });
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('nav.main') && window.innerWidth >= 1060) dds.forEach(function (d) { d.open = false; });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { dds.forEach(function (d) { d.open = false; }); document.body.classList.remove('menu-open'); if (mb) mb.setAttribute('aria-expanded','false'); }
  });
  var mb = document.getElementById('menubtn');
  if (mb) mb.addEventListener('click', function (e) {
    e.preventDefault();
    var on = document.body.classList.toggle('menu-open');
    mb.setAttribute('aria-expanded', on ? 'true' : 'false');
  });
  document.querySelectorAll('.lcard img,.qcard img').forEach(img => {
    const fallback = () => {
      if (img.parentNode?.classList.contains('lcard')) {
        const placeholder = document.createElement('div');
        placeholder.className = 'noimg';
        placeholder.textContent = document.documentElement.lang === 'ar' ? 'الصورة غير متاحة' : 'Photo unavailable';
        img.replaceWith(placeholder);
      } else img.remove();
    };
    img.addEventListener('error', fallback, {once:true});
    if (img.complete && img.naturalWidth === 0) fallback();
  });
  const ar = document.documentElement.lang === 'ar';
  const say = (a, b) => ar ? a : b;
  const drawer = document.getElementById('mainnav');
  const screen = matchMedia('(min-width:1060px)');
  screen.addEventListener('change', () => {
    document.body.classList.remove('menu-open');
    mb.setAttribute('aria-expanded','false');
  });
  drawer.addEventListener('focusout', event => {
    if (screen.matches && event.relatedTarget && !drawer.contains(event.relatedTarget)) {
      dds.forEach(d => d.open = false);
    }
  });
  document.querySelectorAll('.filters [name]').forEach(field => {
    if (!field.closest('label') && !field.hasAttribute('aria-label')) field.setAttribute('aria-label',
      field.placeholder || field.options?.[0]?.text || field.name);
  });

  // Retain original uploads for small files. Compress large photo inputs locally.
  document.querySelectorAll('input[type=file][name="photos[]"]').forEach(input => {
    const tray = document.createElement('div');
    tray.className = 'photos';
    input.after(tray);
    let revision = 0;
    let urls = [];
    input.addEventListener('change', async () => {
      const token = ++revision;
      const files = Array.from(input.files);
      urls.forEach(url => URL.revokeObjectURL(url));
      tray.replaceChildren();
      urls = files.filter(file=>/image\/(jpeg|png|webp)$/.test(file.type)).map(file => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.src = url;
        img.alt = file.name;
        tray.append(img);
        return url;
      });
      if (!files.length || !window.createImageBitmap || !window.DataTransfer) return;
      const hold = event => { event.preventDefault(); };
      input.form.addEventListener('submit', hold);
      const wait = document.createElement('span');
      wait.role = 'status';
      wait.textContent = say('جارٍ تجهيز الصور…','Preparing photos…');
      tray.append(wait);
      try {
        const result = new DataTransfer();
        for (let file of files) {
          if (token !== revision) return;
          if (file.size > 900000 && file.size < 24000000 && /image\/(jpeg|webp)$/.test(file.type)) {
            const img = await createImageBitmap(file);
            const scale = Math.min(1,1800/Math.max(img.width,img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1,Math.round(img.width*scale));
            canvas.height = Math.max(1,Math.round(img.height*scale));
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0,0,canvas.width,canvas.height);
            ctx.drawImage(img,0,0,canvas.width,canvas.height);
            img.close();
            const blob = await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.85));
            if (blob && blob.size < file.size) file = new File([blob], 'bidar.jpg', {type:'image/jpeg'});
          }
          result.items.add(file);
        }
        if (revision === token) input.files = result.files;
      } catch { /* Server-side validation still handles original files. */ }
      finally {
        input.form.removeEventListener('submit',hold);
        wait.remove();
      }
    });
  });

  // Bookmarks stay on this device. Only supported internal paths may be reopened.
  const open = document.getElementById('saved-open');
  const panel = document.getElementById('saved-panel');
  const save = document.getElementById('save-current');
  const storeKey = 'bidar-saved-v1';
  const valid = item => item && typeof item.title === 'string' &&
    typeof item.path === 'string' && /^\/(?:[a-z0-9_-]+\/)*(?:crops|library|guides|market|questions)\/[a-z0-9-]+$/i.test(item.path);
  let saved = [];
  function load() {
    try {
      const data = JSON.parse(localStorage.getItem(storeKey) || '[]');
      if (Array.isArray(data)) saved = data.filter(valid).slice(0,100);
    } catch { /* Bookmarks can still be viewed in this tab. */ }
  }
  function draw() {
    open.classList.toggle('filled', !!saved.length);
    if (save) {
      const on = saved.some(i=>i.path===location.pathname);
      save.setAttribute('aria-pressed',String(on));
      save.querySelector('span').textContent = on ? say('محفوظ','Saved') : say('حفظ','Save');
    }
    const list = panel.querySelector('ul');
    list.replaceChildren();
    panel.querySelector('p').hidden = !!saved.length;
    for (const item of saved) {
      const row = document.createElement('li');
      const link = document.createElement('a');
      link.href = item.path;
      link.textContent = item.title;
      const remove = document.createElement('button');
      remove.textContent = say('إزالة','Remove');
      remove.setAttribute('aria-label',remove.textContent+' '+item.title);
      remove.onclick = () => toggle(item);
      row.append(link,remove);
      list.append(row);
    }
  }
  function toggle(item) {
    if (!valid(item)) return;
    load();
    const rest = saved.filter(i=>i.path!==item.path);
    saved = rest.length === saved.length ? [item,...rest].slice(0,100) : rest;
    try { localStorage.setItem(storeKey,JSON.stringify(saved)); }
    catch { alert(say('تعذّر الحفظ على هذا الجهاز.','Could not save on this device.')); }
    draw();
  }
  if (panel && panel.showModal) {
    load(); draw();
    open.hidden = false;
    open.onclick = () => { load(); draw(); panel.showModal(); };
    if (save) {
      save.hidden = false;
      save.onclick = () => toggle({title:save.dataset.title,path:location.pathname});
    }
    window.addEventListener('pageshow',()=>{load();draw();});
  }
  if ('serviceWorker' in navigator) {
    var base = document.querySelector('link[rel=manifest]').getAttribute('href').replace(/\/manifest\.webmanifest$/, '');
    navigator.serviceWorker.register(base + '/sw.js').catch(function () {});
  }
})();
