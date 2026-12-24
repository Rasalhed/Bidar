(() => {
  'use strict';
  const root = document.getElementById('planner');
  if (!root || !window.fetch) return;
  const el = key => document.getElementById('gp-' + key);
  const tr = (en, ar) => document.documentElement.lang === 'ar' ? ar : en;
  const forms = {plant:el('plant'), node:el('node'), pipe:el('pipe')};
  const plant = forms.plant.elements, node = forms.node.elements, pipe = forms.pipe.elements;
  const ageHint = plant.age.placeholder, nameHint = plant.name.placeholder;
  const cells = new Map([...root.querySelectorAll('[data-cell]')].map(b => [b.dataset.cell,b]));
  const buttons = root.querySelectorAll('[data-mode]');
  const label = (select, value) => [...select.options].find(o => o.value === value)?.textContent || '';
  const text = (tag, words, cls = '') => {
    const item = document.createElement(tag);
    item.textContent = words;
    item.className = cls;
    return item;
  };
  const button = (container, words, fn, cls) => {
    const b = text('button', words, cls);
    b.type = 'button';
    b.onclick = fn;
    container.append(b);
    return b;
  };
  let plan = JSON.parse(root.dataset.plan);
  root.removeAttribute('data-plan');
  const view = window.BidarGridOrientation?.(root,plan,cells);
  const xy = view?.xy ?? (cell => [cell.charCodeAt(0)-65, +cell[1]-1]);
  const cellAt = view?.cellAt ?? ((x,y) => String.fromCharCode(65+x) + (y+1));
  const plot = window.BidarGridPlot?.(root,cells,draw,enterPlan);
  let mode = 'plant', selected = plot?.active ? plot.first : cellAt(0,0), route = [], moving = false, busy = false, dirty = false;
  const inCell = cell => plan.plants.find(p => p.cell === cell);
  const devices = cell => plan.water.nodes.filter(n => n.cell === cell);
  const canLeave = () => !busy && (!dirty || confirm(tr('Discard unsaved changes?', 'تجاهل التغييرات غير المحفوظة؟')));
  const routeLabel = points => points.join(' → ');
  const clearStatus = () => { el('status').hidden = true; };
  const report = (message, error = false) => {
    const s = el('status');
    s.textContent = message;
    s.classList.toggle('bad',error);
    s.hidden = false;
    if (error) s.scrollIntoView({block:'nearest'});
  };
  // Use the center of each visible button when the rows are not evenly spaced.
  function line(points, kind, drafting = false) {
    if (points.length < 2 || (plot?.active && points.some(c=>!plot.ref(c)))) return;
    const path = document.createElementNS('http://www.w3.org/2000/svg','polyline');
    const center = c => plot?.active ? plot.center(c) : xy(c).map(n => n*100+50);
    path.setAttribute('points',points.map(c => center(c).join(',')).join(' '));
    path.setAttribute('class',kind + (drafting ? ' drawing' : ''));
    el('lines').append(path);
  }
  const nodeIcons = {
    source:'M12 2C10 6 5 10 5 15a7 7 0 1 0 14 0c0-5-5-9-7-13Z',
    tank:'M4 6a8 3 0 1 0 16 0A8 3 0 1 0 4 6v12a8 3 0 0 0 16 0V6M4 13q8 5 16 0',
    pump:'M5 12a7 7 0 1 1 14 0a7 7 0 1 1-14 0M10 8l5 4-5 4ZM2 12h3M19 12h3M5 21h14',
    filter:'M3 4h18l-7 9v6l-4 2v-8Z',
    valve:'M3 7l18 11V7L3 18ZM12 12V3M8 3h8',
    junction:'M3 9h18v6h-6v6H9v-6H3Z',
    dripper:'M2 5h20M8 5v4h8V5M12 12q-7 9 0 9t0-9Z',
    sprinkler:'M12 21V11M7 21h10M4 15h16M12 10Q6 2 2 9M12 10q6-8 10-1M12 6V2',
    sensor:'M12 12v9M8 21h8M8 13a6 6 0 1 1 8 0M5 16a10 10 0 1 1 14 0',
    controller:'M3 4h18v16H3zM7 8h10v5H7zM7 17h1m4 0h1m4 0h1'
  };
  function marker(kind) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
    svg.setAttribute('viewBox','0 0 24 24');
    svg.setAttribute('aria-hidden','true');
    const path = document.createElementNS(svg.namespaceURI,'path');
    path.setAttribute('d',nodeIcons[kind]);
    svg.append(path);
    return svg;
  }
  function draw() {
    const show = el('overlay').checked;
    const onPipe = mode === 'pipe';
    const layer = el('lines');
    layer.replaceChildren();
    const at = new Map(plan.plants.filter(p=>p.cell).map(p => [p.cell,p]));
    for (const [cell,b] of cells) {
      const p = at.get(cell), mark = plan.marks[cell], equip = show ? devices(cell) : [];
      const slot = plot?.active && plot.ref(cell);
      const vacant = slot && !p && !mark ? tr('Vacant','شاغر') : '';
      const hint = [cell, slot && slot!==p?.ref ? slot : '', vacant, mark?.label, p?.ref, p?.label,p?.age || p?.band,...equip.map(n => n.name)].filter(Boolean).join(' · ');
      b.setAttribute('aria-label',hint);
      b.title = hint;
      b.setAttribute('aria-pressed',String(selected === cell));
      b.tabIndex = cell === selected ? 0 : -1;
      b.className = 'gp-cell' + (p?' planted':'') + (mark?' landmark':'') + (onPipe && route.includes(cell)?' gp-point':'');
      b.replaceChildren();
      if (p || mark) {
        b.append(el(mark ? 'pin':'sprout').content.cloneNode(true));
        if (p) b.append(text('bdi',p.label,'gp-variety'));
        b.append(text('bdi',mark ? mark.label : p.ref,'gp-ref'));
      } else if (vacant) {
        b.append(text('bdi',vacant,'gp-vacancy'),text('bdi',slot,'gp-ref'));
      } else b.append(text('span',cell,'gp-coord'));
      if (equip.length) {
        const badge = text('span','','gp-device');
        badge.append(marker(equip[0].kind));
        if (equip.length>1) badge.append(text('b',String(equip.length)));
        b.append(badge);
      }
    }
    if (plot) {
      const outside = c => !plot.ref(c);
      el('outside').hidden = !plot.active || !([...at.keys()].some(outside) || Object.keys(plan.marks).some(outside)
        || (show && (plan.water.nodes.some(n=>outside(n.cell)) || plan.water.pipes.some(p=>p.cells.some(outside)))));
      const current = at.get(selected);
      el('selected').querySelector('bdi').textContent = [current?.ref || (plot.active && plot.ref(selected)) || selected,
        current?.label || plan.marks[selected]?.label || tr('Vacant','شاغر'),current?.age].filter(Boolean).join(' · ');
      el('selected').hidden = !!plan.marks[selected] || moving;
      plot.measure();
    }
    if (show) for (const p of plan.water.pipes) {
      if (!(onPipe && p.id === +pipe.id.value)) line(p.cells,p.kind);
    }
    if (onPipe) line(route,pipe.kind.value,true);
    el('address').textContent = onPipe && !route.length ? '—' : selected;
    const unmapped = plan.plants.length - at.size;
    el('total').textContent = at.size + tr(' mapped',' على الخريطة')
      + (unmapped ? ' · ' + unmapped + tr(' unmapped',' خارج الخريطة') : '')
      + (plot?.active ? '' : ' · ' + cells.size + tr(' grid cells',' خانة'));
    el('overlay').disabled = mode !== 'plant';
    root.querySelector('.gp-route').hidden = !show && !onPipe;
    root.querySelector('.gp-drawing').hidden = !onPipe;
    el('points').textContent = route.length ? routeLabel(route) : tr('Choose a starting square','اختر خانة البداية');
    el('undo').disabled = el('clear').disabled = !route.length;
    el('hint').textContent = moving ? tr('Select the destination, then save.','اختر الموقع الجديد ثم احفظ.')
      : onPipe ? tr('Tap the start, bends and end of the line in order.','اختر بداية الخط وانحناءاته ونهايته بالترتيب.')
      : mode === 'node' ? tr('Select a square to add or edit equipment.','اختر خانة لإضافة معدّة أو تعديلها.')
      : plot?.active ? tr('Select a plant or vacant slot to edit.','اختر نبتة أو مكاناً شاغراً للتعديل.')
      : tr('Select a square to place or edit a plant.','اختر خانة لإضافة نبتة أو تعديلها.');
    el('near').replaceChildren();
    if (mode === 'plant') {
      const [x,y] = xy(selected);
      const neighbours = [...at.values()].filter(p => {
        if (plot?.active) return plot.nearby(selected,p.cell);
        const [a,b] = xy(p.cell);
        return Math.max(Math.abs(a-x),Math.abs(b-y)) === 1;
      });
      if (neighbours.length) el('near').append(text('strong',tr('Nearby','بالقرب منها')));
      for (const p of neighbours) button(el('near'),[p.cell,p.label,p.age || p.band].filter(Boolean).join(' · '),()=>jump('plant',p.cell),'gp-chip');
    }
  }

  function listNetwork() {
    const paired = plan.zones.filter(z => +z.paired);
    el('paired').textContent = paired.length
      ? tr('Paired zones','مناطق مرتبطة')+' · '+paired.map(z=>z.name).join('، ')+tr('. Schedules require local confirmation.','، تتطلب المواعيد تأكيداً محلياً.')
      : tr('No paired zones. Record installed controls here and pair compatible hardware in Zones.','لا توجد مناطق مرتبطة. سجّل التجهيزات هنا واربط الأجهزة المتوافقة في صفحة المناطق.');
    for (const f of Object.values(forms)) {
      const select = f.elements.zone_id;
      select.options.length = 1;
      for (const z of plan.zones) select.add(new Option(z.name+(+z.paired?tr(' · paired',' · مرتبط'):''),z.id));
    }
    for (const type of ['node','pipe']) {
      const box = el(type+'s'), records = plan.water[type+'s'];
      box.replaceChildren();
      if (!records.length) {
        button(box,type==='node'?tr('+ Place equipment','+ أضف معدّة'):tr('+ Draw a pipe','+ ارسم أنبوباً'),()=>jump(type,selected,null),'link');
      }
      for (const record of records) {
        const isNode = type==='node';
        const pos = isNode ? record.cell : routeLabel(record.cells);
        const name = label(forms[type].elements.kind,record.kind);
        const info = [record.name || name, record.name ? name : '', plan.zones.find(z=>+z.id === record.zone_id)?.name];
        if (isNode) info.push(label(node.automation, record.automation));
        else if (record.diameter !== null) info.push('Ø '+record.diameter+' mm');
        const b = button(box,'',()=>jump(type,isNode?record.cell:record.cells[0],record),'gp-record');
        b.append(text('bdi',pos),text('span',info.filter(Boolean).join(' · ')));
      }
    }
  }
  function plantForm(p) {
    const mapped = !!p?.cell;
    plant.from_cell.value = p?.cell || '';
    plant.cell.value = selected;
    plant.plant_id.value = p?.id || 0;
    plant.name.value = p?.name || '';
    plant.name.placeholder = p?.label || nameHint;
    plant.crop.value = p?.type || '';
    plant.irrigation_group.value = p?.needs?.group || '';
    el('needs-hint').textContent = p?.needs?.source === 'suggested'
      ? tr('Suggested from plant type. Edit if needed.', 'اقتراح حسب النوع. يمكنك تعديله.')
      : p?.needs?.source === 'recorded'
      ? tr('Recorded in your inventory.', 'مسجلة في سجل نباتاتك.')
      : tr('Leave blank for a suggestion on save if the type is recognised.', 'اتركها فارغة لاقتراح مجموعة عند الحفظ إذا كان النوع معروفاً.');
    plant.age.value = p?.age || '';
    plant.age.placeholder = p?.band || ageHint;
    plant.plant_ref.value = p?.ref || '';
    plant.plant_ref.readOnly = !!p;
    plant.zone_id.value = p?.zone_id || 0;
    el('choice').hidden = mapped || plant.plant_id.options.length < 2;
    el('plant-links').hidden = el('unmap').hidden = !mapped;
    el('detail').href = root.dataset.plantUrl+(p?.id || '');
    el('title').textContent = mapped ? p.label : tr('Place a plant','إضافة نبتة');
    el('plant-save').textContent = mapped ? tr('Save plant','حفظ النبتة') : tr('Add to map','أضف إلى الخريطة');
  }
  function waterForm(item) {
    const f = forms[mode], fields = f.elements;
    f.reset();
    fields.version.value = plan.water.version;
    fields.id.value = item?.id || 0;
    if (item) for (const [key,value] of Object.entries(item)) {
      if (key !== 'cells' && fields.namedItem(key)) fields.namedItem(key).value = value ?? '';
    }
    el('remove-'+mode).hidden = !item;
    if (mode==='node') {
      node.cell.value = selected;
      el('move-node').hidden = !item;
      el('title').textContent = item ? item.name : tr('Add equipment','إضافة معدّة');
      for (const n of devices(selected)) {
        const b = button(el('here'),n.name,()=>jump('node',selected,n),'gp-chip');
        b.setAttribute('aria-pressed',String(n.id===item?.id));
      }
      if (item) button(el('here'),tr('+ Add here','+ أضف هنا'),()=>jump('node',selected,null),'gp-chip');
      const p = inCell(selected);
      if (p) el('here').append(text('p',p.ref+' · '+p.label,'muted small'));
    } else {
      route = item ? item.cells.slice() : [];
      el('title').textContent = item ? tr('Edit pipe','تعديل الأنبوب') : tr('Draw a pipe','رسم أنبوب');
      el('new-pipe').hidden = !item;
    }
  }
  function select(type,cell,item) {
    mode = type;
    selected = cell;
    moving = dirty = false;
    clearStatus();
    el('here').replaceChildren();
    el('move').textContent = tr('Move plant','نقل النبتة');
    el('move-node').textContent = tr('Move equipment','نقل المعدّة');
    for (const b of buttons) b.setAttribute('aria-pressed',String(b.dataset.mode===mode));
    for (const [key,f] of Object.entries(forms)) f.hidden = key!==mode;
    root.dataset.mode = mode;
    if (mode==='plant') {
      const mark = plan.marks[cell];
      if (mark) {
        forms.plant.hidden = true;
        el('title').textContent = mark.label;
        el('here').append(text('p',tr('This landmark occupies the square. Select another square for planting.','تشغل هذه الخانة معالم الحديقة. اختر خانة أخرى للزراعة.')));
      } else {
        const p = inCell(cell);
        plant.plant_id.replaceChildren(new Option(tr('New plant','نبتة جديدة'),'0'));
        for (const v of plan.plants) if (!v.cell || v.id===p?.id) plant.plant_id.add(new Option(v.ref+' · '+v.label,v.id));
        plantForm(p);
      }
    } else {
      el('overlay').checked = true;
      if (mode==='node' && item===undefined) item = devices(cell)[0];
      waterForm(item);
    }
    draw();
  }
  function enterPlan() {
    if (plot.ref(selected) && (mode!=='pipe' || route.every(c=>plot.ref(c)))) return true;
    if (moving) {
      report(tr('Finish or cancel the move before changing views.', 'أكمل النقل أو ألغِه قبل تغيير العرض.'),true);
      return false;
    }
    if (!canLeave()) return false;
    select(mode,plot.first);
    return true;
  }
  function jump(type,cell,item) {
    if (!canLeave()) return;
    if (plot?.active && (!plot.ref(cell) || item?.cells?.some(c=>!plot.ref(c)))) plot.showGrid();
    select(type,cell,item);
    cells.get(cell).scrollIntoView({block:'nearest',inline:'center'});
  }
  function moveToggle() {
    moving = !moving;
    const b = mode==='plant'?el('move'):el('move-node');
    b.textContent = moving ? tr('Cancel move','إلغاء النقل') :
      mode==='plant'?tr('Move plant','نقل النبتة'):tr('Move equipment','نقل المعدّة');
    draw();
    if (moving) el('hint').scrollIntoView({block:'nearest'});
  }
  function pointAt(cell) {
    if (busy) return;
    clearStatus();
    if (moving) {
      if (mode==='plant' && (plan.marks[cell] || (inCell(cell) && cell!==plant.from_cell.value))) {
        return report(tr('Choose an empty square.','اختر خانة فارغة.'),true);
      }
      selected = cell;
      forms[mode].elements.cell.value = cell;
      moveToggle();
      dirty = true;
      report(tr('Save to confirm the move.','احفظ لتأكيد النقل.'));
    } else if (mode==='pipe') {
      if (route[route.length-1]===cell) return;
      if (route.length>=96) return report(tr('A pipe can have up to 96 points.','الحد الأقصى 96 نقطة للأنبوب.'),true);
      route.push(cell);
      selected = cell;
      dirty = true;
      draw();
    } else if (selected!==cell && canLeave()) select(mode,cell);
  }
  for (const b of buttons) b.onclick = () => {
    if (mode!==b.dataset.mode && canLeave()) select(b.dataset.mode,selected);
  };
  for (const [cell,b] of cells) {
    b.onclick = () => pointAt(cell);
    b.onkeydown = event => {
      const move = {ArrowUp:[0,-1],ArrowDown:[0,1],ArrowLeft:[-1,0],ArrowRight:[1,0]}[event.key];
      if (!move) return;
      event.preventDefault();
      const [x,y] = xy(cell);
      const target = plot?.active ? plot.next(cell,...move) : cellAt(x+move[0],y+move[1]);
      cells.get(target)?.focus();
    };
  }
  plant.plant_id.onchange = () => plantForm(plan.plants.find(p=>p.id===+plant.plant_id.value));
  el('move').onclick = el('move-node').onclick = moveToggle;
  el('new-pipe').onclick = () => jump('pipe',selected,null);
  el('undo').onclick = () => {
    route.pop();
    selected = route[route.length-1] || selected;
    dirty = true;
    draw();
  };
  el('clear').onclick = () => { route=[]; dirty=true; draw(); };
  el('overlay').onchange = draw;
  function setFit(fit) {
    el('lattice').classList.toggle('fit',fit);
    el('fit').setAttribute('aria-pressed',String(fit));
    el('fit').textContent = fit ? tr('Zoom in','تكبير') : tr('Fit map','عرض الكل');
  }
  if (plot) {
    if (plot.active && matchMedia('(max-width: 790px)').matches) setFit(true);
    el('selected').onclick = () => {
      el('inspector').scrollIntoView({block:'start'});
      (el('choice').hidden ? plant.name : plant.plant_id).focus({preventScroll:true});
    };
  }
  el('fit').onclick = () => {
    setFit(!el('lattice').classList.contains('fit'));
    cells.get(selected).scrollIntoView({inline:'center',block:'nearest'});
  };
  pipe.kind.onchange = draw;

  async function save(form, action) {
    if (busy) return;
    const remove = action==='grid_unmap' || action.startsWith('plan_remove');
    if (remove && !confirm(action==='grid_unmap'
      ? tr('Remove from the map and keep the plant in inventory?', 'إزالة النبتة من الخريطة مع الاحتفاظ بها في السجل؟')
      : tr('Delete this item from the irrigation drawing?', 'حذف هذا العنصر من مخطط الري؟'))) return;
    if (mode==='pipe' && !remove && route.length < 2) return report(tr('Select at least two points on the grid.','اختر نقطتين على الأقل على الشبكة.'),true);
    const data = new FormData(form);
    data.set('act',action);
    if (mode==='pipe') data.set('cells',JSON.stringify(route));
    busy = true;
    root.setAttribute('aria-busy','true');
    root.inert = true;
    report(tr('Saving…','جارٍ الحفظ…'));
    try {
      const response = await fetch(form.action,{method:'POST',body:data,headers:{'X-Bidar':'planner'},redirect:'error'});
      const result = await response.json();
      if (result.error) return report(result.error,true);
      if (!response.ok || !result.plan) throw new Error();
      plan = result.plan;
      const overview = document.getElementById('advice-inputs');
      if (overview) overview.hidden = true;
      const advice = document.getElementById('advice-result'), refresh = document.getElementById('advice-refresh');
      if (advice) advice.hidden = true;
      if (refresh) refresh.hidden = false;
      if (result.physical && document.getElementById('source-plants')) document.getElementById('source-plants').innerHTML = result.physical;
      listNetwork();
      const id = +data.get('id') || plan.water.version;
      const item = mode==='plant' || remove ? undefined : plan.water[mode+'s'].find(p=>p.id===id);
      select(mode,selected,item);
      report(remove ? tr('Removed from the map.','أُزيل من الخريطة.') : tr('Saved to your garden.','حُفظ في حديقتك.'));
    } catch {
      report(tr('Could not confirm the save. Refresh to check your map.','تعذّر تأكيد الحفظ. حدّث الصفحة للتحقق من الخريطة.'), true);
    } finally {
      busy = false;
      root.inert = false;
      root.removeAttribute('aria-busy');
    }
  }
  for (const form of Object.values(forms)) {
    form.oninput = () => { dirty = true; clearStatus(); };
    form.onsubmit = event => { event.preventDefault(); save(form,form.elements.act.value); };
  }
  el('unmap').onclick = () => save(forms.plant,'grid_unmap');
  const proposalForm = document.getElementById('advice-form');
  if (proposalForm) proposalForm.addEventListener('submit', event => {
    if (busy || dirty) {
      event.preventDefault();
      report(tr('Save your edits before generating a proposal.', 'احفظ تغييراتك قبل إنشاء المقترح.'),true);
      return;
    }
    const submit = proposalForm.querySelector('button[type=submit]');
    submit.disabled = true;
    submit.textContent = tr('Preparing your proposal…','جارٍ إعداد المقترح…');
  });
  for (const type of ['pipe','node']) el('remove-'+type).onclick = () => save(forms[type],'plan_remove_'+type);
  window.addEventListener('beforeunload',e=>{ if (dirty) { e.preventDefault(); e.returnValue=''; } });
  listNetwork();
  root.hidden = false;
  select('plant',selected);
})();
