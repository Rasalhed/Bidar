(() => {
  'use strict';
  const ar = document.documentElement.lang==='ar';
  const tr = (en,arabic) => ar ? arabic : (window.bidarText?.(en) ?? en);
  const norm = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0670ـ]/g,'')
    .replace(/ٱ/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').replace(/[^\p{L}\p{M}\p{N}]/gu,'');
  for (const root of document.querySelectorAll('[data-places]')) {
    const get = s=>root.querySelector(s);
    const wilayat = get('[name=wilayat]'), mode=get('[name=place_mode]');
    const consent=get('[name=consent]'), needsWeather=consent?.required;
    const town=get('[name=town]'), search=get('#place-search'), matches=get('#place-matches');
    const status=get('[data-place-status]'), hint=status.textContent;
    const labels = Object.fromEntries([...wilayat.options].map(o=>[o.value,o.textContent]));
    const error = tr('Choose a town from the matches, or clear the search to use the wilayat centre.',
      'اختر بلدة من النتائج أو امسح البحث لاستخدام مركز الولاية.');
    let rows=[], results=[], active=-1, blurTimer;
    const panel=get('[data-height]'), field=get('[name=elevation]'), auto=get('[name=elevation_auto]');
    const note=get('#elevation-hint'), useEstimate=get('[data-estimate]');
    const initialTown=town.value, initialStatus=status.textContent;
    const heights=new Map();
    const selectedKey=()=>town.value || 'w_'+wilayat.value;
    if (panel.dataset.height!=='') heights.set(selectedKey(),Number(panel.dataset.height));
    // A measured or imported height follows the garden until explicitly reset.
    // The automatic value is just a preview. The server resolves the place ID.
    let manualHeight=!!field?.value.trim();
    const metres=n=>n+tr(' m',' م');
    function showHeight(typing=false) {
      const custom=mode?.value==='manual';
      const pending=!town.value && !!search.value.trim();
      const h=custom || pending ? null : heights.get(selectedKey());
      const known=Number.isInteger(h);
      if (!field) {
        panel.hidden=!known;
        note.textContent=known ? tr('Estimated elevation above sea level','الارتفاع التقديري عن سطح البحر')+' · '+metres(h) : '';
        return;
      }
      auto.disabled=manualHeight;
      panel.toggleAttribute('data-auto',!manualHeight && known);
      field.placeholder=known ? String(h) : '';
      if (!manualHeight && !typing) field.value=field.placeholder;
      useEstimate.hidden=!manualHeight || !known;
      if (known) {
        const source=town.value ? search.value : tr('Wilayat centre','مركز الولاية');
        note.textContent=manualHeight
          ? tr('Using your value. Estimate for ','نستخدم القيمة التي أدخلتها. تقدير ')+source+' ≈ '+metres(h)
          : tr('Estimated for ','تقدير ')+source+' · '+tr('Enter a measurement to override.','يمكنك إدخال قياس أدق.');
      } else {
        note.textContent=custom ? tr('Enter a measured elevation if known.','أدخل الارتفاع المقاس إن عُرف.')
          : tr('Select a location for an estimate.','اختر موقعاً لتقدير الارتفاع.');
      }
    }
    if (field) {
      field.addEventListener('input',()=>{
        manualHeight=field.value.trim()!=='';
        showHeight(true);
      });
      field.addEventListener('blur',()=>showHeight());
      useEstimate.onclick=()=>{
        manualHeight=false;
        showHeight();
        field.dispatchEvent(new Event('change',{bubbles:true}));
        field.focus();
      };
    }
    root.closest('form').addEventListener('reset',()=>{
      clearTimeout(blurTimer);
      // Hidden inputs retain their last assigned value through form.reset().
      town.value=initialTown;
      manualHeight=!!field?.defaultValue.trim();
      status.textContent=initialStatus;
      queueMicrotask(update);
    });
    function close() {
      active=-1;
      matches.hidden=true;
      search.setAttribute('aria-expanded','false');
      search.removeAttribute('aria-activedescendant');
    }
    function update() {
      close();
      const manual=mode?.value==='manual';
      if (mode && consent) consent.required=manual || needsWeather;
      get('.place-towns').hidden=manual;
      if (mode) get('.place-coords').hidden=!manual;
      for (const field of root.querySelectorAll('.place-coords input')) {
        field.disabled=!manual;
        field.required=manual && field.name!=='custom';
      }
      wilayat.required=!manual && (!wilayat.hasAttribute('data-optional') || !!get('[name=consent]')?.checked);
      wilayat.disabled=manual;
      search.disabled=manual || !rows.length;
      town.disabled=manual;
      showHeight();
      search.setCustomValidity(!manual && search.value.trim() && !town.value ? error : '');
    }
    function choose(row) {
      wilayat.value=row.w;
      town.value=row.center?'':row.id;
      search.value=row.center?'':row.label;
      showHeight();
      town.dispatchEvent(new Event('change',{bubbles:true}));
      search.setCustomValidity('');
      status.textContent=row.center?hint:row.label+' · '+labels[row.w]+' · '+row.grid;
      close();
    }
    function highlight(i) {
      active=i;
      for (const [j,o] of [...matches.children].entries()) o.setAttribute('aria-selected',String(i===j));
      const current=matches.children[i];
      search.setAttribute('aria-activedescendant',current.id);
      current.scrollIntoView({block:'nearest'});
    }
    function list() {
      close();
      if (!rows.length) return;
      const query=norm(search.value);
      const ranked=[];
      for (const row of rows) {
        const local=row.w===wilayat.value;
        if (!query && !local) continue;
        const score=!query ? 0 : row.terms.includes(query) ? 0 :
          row.terms.some(t=>t.startsWith(query))?1:row.terms.some(t=>t.includes(query))?2:-1;
        if (score>=0) ranked.push([score*8+(local?0:4)+(row.primary?0:1),row]);
      }
      ranked.sort((a,b)=>a[0]-b[0]);
      results=ranked.slice(0,40).map(r=>r[1]);
      matches.replaceChildren();
      if (!results.length) {
        status.textContent=query ? tr('No match. Try another spelling or use coordinates on the Weather page.',
          'لا توجد نتائج. جرّب تهجئة أخرى أو أدخل الإحداثيات في صفحة الطقس.') : hint;
        return;
      }
      for (const [i,row] of results.entries()) {
        const o=document.createElement('div');
        o.setAttribute('role','option');
        o.id='town-'+i;
        const name=document.createElement('bdi');
        name.textContent=row.label;
        const meta=document.createElement('small');
        meta.textContent=(row.center?tr('Wilayat centre','مركز الولاية'):labels[row.w])+' · '+row.grid;
        if (heights.has(row.id)) meta.textContent+=' · ≈ '+metres(heights.get(row.id));
        o.append(name,meta);
        o.onmousedown=e=>e.preventDefault();
        o.onclick=()=>choose(row);
        matches.append(o);
      }
      matches.hidden=false;
      search.setAttribute('aria-expanded','true');
      matches.scrollTop=0;
      status.textContent=tr('Select a result to set the wilayat and town.','اختر نتيجة لتحديد الولاية والبلدة.');
    }
    function clear() {
      town.value=search.value='';
      showHeight();
      search.setCustomValidity('');
      status.textContent=hint;
      close();
    }
    wilayat.onchange=clear;
    if (mode) mode.onchange=update;
    get('[name=consent]')?.addEventListener('change',update);
    search.oninput=()=>{
      town.value='';
      showHeight();
      search.setCustomValidity(search.value.trim()?error:'');
      list();
    };
    search.onfocus=()=>{ if (!town.value) list(); };
    search.onclick=()=>{ if (matches.hidden) list(); };
    search.onkeydown=e=>{
      if (e.key==='Escape') { e.preventDefault(); close(); return; }
      if (!['ArrowDown','ArrowUp','Enter'].includes(e.key)) return;
      if (matches.hidden && e.key!=='Enter') list();
      if (matches.hidden) return;
      e.preventDefault();
      if (e.key==='Enter') { choose(results[Math.max(0,active)]); return; }
      const n=results.length;
      highlight(active<0 ? (e.key==='ArrowDown'?0:n-1) : (active+(e.key==='ArrowDown'?1:-1)+n)%n);
    };
    search.onblur=()=>blurTimer=setTimeout(()=>{
      if (document.activeElement===search) return;
      if (!town.value && search.value.trim()) {
        const exact=results.filter(row=>row.terms.includes(norm(search.value)));
        if (exact.length===1) choose(exact[0]);
        else status.textContent=error;
      } else if (!town.value) status.textContent=hint;
      close();
    },160);
    update();
    // Load one static directory. Typed searches stay in this browser.
    fetch(root.dataset.places,{credentials:'omit'}).then(r=>r.json()).then(data=>{
      for (const [id,[w,en,arabic,lat,lon,,alt,elevation]] of Object.entries(data)) {
        if (!labels[w]) continue;
        if (Number.isInteger(elevation)) heights.set(id,elevation);
        const label=tr(en,arabic || en);
        const terms=[en,arabic,label,en.replace(/^(al|as|ad|ar|ash|at|az) /i,''),arabic.replace(/^ال/,''),...alt.split(' ')]
          .map(norm).filter(Boolean);
        rows.push({id,w,terms,label,center:id.startsWith('w_'),primary:!/^g\d/.test(id),
          grid:lat.toFixed(2)+', '+lon.toFixed(2)});
      }
      update();
    }).catch(()=>{status.textContent=tr('City search is unavailable. Select a wilayat or try again.','تعذّر تحميل البلدات. اختر الولاية أو أعد المحاولة.');});
  }
})();
