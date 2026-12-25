(() => {
  'use strict';
  const root = document.getElementById('planner');
  if (!root || !window.fetch) return;
  const el = key => document.getElementById('gp-' + key);
  const tr = (en, ar) => document.documentElement.lang === 'ar' ? ar : (window.bidarText?.(en) ?? en);
  const forms = {plant:el('plant'), node:el('node'), pipe:el('pipe')};
  const plant = forms.plant.elements, node = forms.node.elements, pipe = forms.pipe.elements;
  const ageHint = plant.age.placeholder, nameHint = plant.name.placeholder;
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
  const featureForm = document.getElementById('scene-tools');
  const quick = [...el('quick').querySelectorAll('[data-kind]')];
  const basic = el('basic'), profile = el('profile');
  let profileChanged = false;
  let editing = false, inspected = null;
  let mode = 'view', route = [], selected = '', pending = null;
  let moving = false, busy = false, dirty = false;
  const inCell = cell => plan.plants.find(p => p.cell === cell);
  const devices = cell => plan.water.nodes.filter(n => n.cell === cell);
  const canLeave = () => !busy && (!dirty || confirm(tr('Discard unsaved changes?', 'تجاهل التغييرات غير المحفوظة؟')));
  const displayAddress = cell => cell.startsWith('@') ? '('+cell.slice(1)+')' : inCell(cell)?.ref || cell;
  const routeLabel = points => points.map(displayAddress).join(' → ');
  let statusTimer;
  const clearStatus = () => { clearTimeout(statusTimer); el('status').hidden = true; };
  const report = (message, error = false) => {
    clearTimeout(statusTimer);
    const s = el('status');
    s.textContent = message;
    s.classList.toggle('bad',error);
    s.hidden = false;
    if (error) s.scrollIntoView({block:'nearest'});
    else statusTimer = setTimeout(clearStatus,3200);
  };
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

  const board = document.getElementById('scene-board'), viewLabel = board.getAttribute('aria-label');
  const scene = window.BidarGardenScene({el,tr,plan,icons:nodeIcons,editing:()=>editing,
    inspect:hit=>inspect(hit,false),tap:pointAt,drag:(...args)=>{ if (editing && !busy) tools.drag(...args); }});
  const details = window.BidarGardenInspect({el,tr,root,getPlan:()=>plan,resolve,choose:inspect});
  const tools = window.BidarSceneTools({root,tr,getScene:()=>plan.scene,save:persist,paint:draw,
    setDirty:markDirty,report});
  function markDirty(flag) {
    dirty = flag;
    el('discard').hidden = !(dirty || profileChanged);
    if (dirty) clearStatus();
  }
  function inspect(hit,reveal=true) {
    if (editing || busy) return;
    clearStatus();
    inspected = hit ? {hit:hit.hit,id:String(hit.id)} : null;
    if ((hit?.hit==='node' || hit?.hit==='pipe') && !el('overlay').checked) {
      el('overlay').checked = true;
      draw();
    }
    details.show(inspected);
    scene.focus(hit?.hit,hit?.id,reveal);
    // Place the desktop details opposite the selection, without moving the map.
    const frame = el('scroll').getBoundingClientRect();
    const item = board.querySelector('[aria-current]')?.getBoundingClientRect();
    el('info').classList.toggle('gp-west',!!item && item.left+item.right>frame.left+frame.right);
  }
  el('locate').onchange = e => inspect(e.target.value ? JSON.parse(e.target.value) : null);
  function setEditing(on) {
    const previous = inspected;
    inspected = null;
    scene.focus();
    editing = on;
    if (basic) {
      basic.hidden = !on;
      if (!on) basic.open = false;
    }
    el('edit').setAttribute('aria-pressed',String(on));
    el('edit').querySelector('span').textContent = on ? tr('Save editing','حفظ التعديلات') : tr('Edit','تعديل');
    board.setAttribute('aria-label',on ? board.dataset.editLabel : viewLabel);
    el('inspector').hidden = !on;
    el('discard').hidden = true;
    details.show(null);
    listNetwork();
    if (!on) {
      el('snap').checked = false;
      details.populate();
      select('view');
    } else if (previous) {
      const {hit,id} = previous;
      if (hit==='plant') select('plant',id);
      else if (hit==='feature') select('feature','',plan.scene.features.find(f=>f.id===id));
      else {
        const item = plan.water[hit+'s'].find(v=>v.id===+id);
        select(hit,item?.cell || item?.cells[0] || '',item);
      }
    } else select('feature');
  }

  // Keep a location edit independent of the current drawing tool. Either
  // save button commits the map first, then submits the profile once.
  if (profile) {
    profile.oninput = profile.onchange = () => {
      profileChanged = true;
      el('discard').hidden = false;
    };
    profile.onsubmit = event => {
      if (busy || dirty) {
        event.preventDefault();
        profileChanged = true;
        if (!busy) el('edit').click();
      } else profileChanged = false;
    };
  }
  // Use the same validation and server acknowledgement as the individual
  // forms. An unfinished drawing or a failed save stays open for correction.
  el('edit').onclick = async () => {
    if (busy) return;
    if (!editing) return setEditing(true);
    if (profileChanged) {
      basic.open = true;
      if (!profile.reportValidity()) return;
    }
    const changed = dirty;
    if (changed) {
      const form = mode==='feature' ? featureForm : forms[mode];
      if (!form.reportValidity()) return;
      const saved = mode==='feature' ? await tools.commit('scene_save') : await save(form,form.elements.act.value);
      if (!saved) return;
    }
    if (profileChanged) {
      profile.requestSubmit();
      return;
    }
    setEditing(false);
    if (changed) report(tr('Changes saved.','حُفظت التعديلات.'));
    el('edit').focus({preventScroll:true});
    root.scrollIntoView({block:'start'});
  };
  el('discard').onclick = () => {
    if (editing && !busy && (!(dirty || profileChanged) || confirm(tr('Discard unsaved changes?', 'تجاهل التغييرات غير المحفوظة؟')))) {
      if (profileChanged) {
        profile.reset();
        profile.elements.place_mode.dispatchEvent(new Event('change'));
        profileChanged = false;
      }
      setEditing(false);
      el('edit').focus({preventScroll:true});
      root.scrollIntoView({block:'start'});
    }
  };
  const wide = el('wide'), expand = el('expand');
  function expanded(on) {
    expand.title = on ? tr('Exit expanded view','تصغير العرض') : tr('Expand map','تكبير الخريطة');
    expand.setAttribute('aria-label',expand.title);
    expand.querySelector('span').textContent = on ? tr('Exit','تصغير') : tr('Expand','تكبير العرض');
    expand.setAttribute('aria-expanded',String(on));
    scene.size();
  }
  // Move the same planner into a modal so drafts, focusable controls and zoom
  // survive expansion. Native Escape and the Exit button share the close path.
  expand.onclick = () => {
    if (wide.open) return wide.close();
    if (wide.contains(root)) return;
    wide.append(root);
    wide.showModal();
    expanded(true);
    expand.focus({preventScroll:true});
  };
  wide.onclose = () => {
    wide.before(root);
    expanded(false);
    expand.focus({preventScroll:true});
    root.scrollIntoView({block:'start'});
  };

  function resolve(cell) {
    if (!cell) return null;
    if (cell.startsWith('@')) return cell.slice(1).split(',').map(Number);
    if (mode==='plant' && pending && cell===selected) return pending;
    const point = plan.scene.moves[cell], slot = plan.scene.slots[cell];
    if (point) return point;
    if (slot) return [slot.x,slot.y];
    if (/^[A-L][1-8]$/.test(cell)) return [(cell.charCodeAt(0)-64.5)*100,(+cell[1]-.5)*112.5];
    return null;
  }
  // Keep the old addresses for linked valves and pipes. New positions carry
  // their own coordinates, so the address never determines where to draw them.
  function nextAddress() {
    const used = new Set([...plan.plants.map(p=>p.cell),...Object.keys(plan.scene.slots),
      ...plan.water.nodes.map(n=>n.cell),...plan.water.pipes.flatMap(p=>p.cells)]);
    for (let letter=90;letter>=77;letter--) for (let n=99;n>=1;n--) {
      const key = String.fromCharCode(letter)+n;
      if (!used.has(key)) return key;
    }
    return '';
  }
  function draw() {
    const show = el('overlay').checked, onPipe = mode==='pipe', drawing = mode==='feature';
    const draft = tools.draft();
    scene.paint({...plan,show,mode,selected,resolve,draft,route,pipeId:+pipe.id.value,
      pipeKind:pipe.kind.value,nodeId:+node.id.value,pending});
    const point = resolve(selected);
    el('address').hidden = drawing || !point;
    el('address').textContent = point ? point.map(Math.round).join(', ') : '';
    if (drawing) el('title').textContent = draft?.id ? tr('Edit feature','تعديل المعلم') :
      draft ? tr('Draw a feature','رسم معلم') : tr('Removed feature','معلم محذوف');
    el('selected').querySelector('bdi').textContent = [el('title').textContent,draft?.name].filter(Boolean).join(' · ');
    el('discard').hidden = !(dirty || profileChanged);
    el('save').hidden = !dirty || (drawing && !draft);
    for (const b of quick) b.setAttribute('aria-pressed',String(!draft?.id && draft?.kind===b.dataset.kind && (tools.isDrawing() || dirty)));
    const mapped = plan.plants.filter(p=>p.cell);
    const unplaced = plan.scene.features.filter(i=>!i.points.length).length;
    const empty = !mapped.length && !plan.scene.features.length && !plan.water.nodes.length && !plan.water.pipes.length;
    root.toggleAttribute('data-empty',empty);
    el('total').textContent = mapped.length + tr(' plants',' نباتات') + ' · ' + plan.scene.features.length + tr(' features',' معالم')
      + (unplaced ? ' · '+unplaced+tr(' to place',' بانتظار التحديد') : '');
    el('overlay').disabled = mode==='node' || onPipe;
    root.querySelector('.gp-route').hidden = !onPipe && (!show || !plan.water.pipes.length);
    root.querySelector('.gp-drawing').hidden = !onPipe;
    el('points').textContent = route.length ? routeLabel(route) : tr('Choose a starting point','اختر نقطة البداية');
    el('undo').disabled = el('clear').disabled = !route.length;
    el('hint').textContent = !editing ? (empty
      ? tr('Choose Edit to start drawing, or import a plan.','اختر تعديل لبدء الرسم أو استورد مخططاً.')
      : tr('Select a plant, feature or water line to see its details.','اختر نبتة أو معلماً أو خط مياه لعرض التفاصيل.'))
      : moving ? tr('Tap the destination, then save.','اختر الموقع الجديد ثم احفظ.')
      : drawing ? (!draft?.id && draft && !dirty && !tools.isDrawing()
        ? tr('Select an item to edit, or choose a tool to draw.','اختر عنصراً لتعديله أو أداة للرسم.') : tools.hint())
      : onPipe ? tr('Tap the start, bends and end. Tap a plant to link the pipe to it.','اختر البداية والمنعطفات والنهاية. اضغط على نبتة لربط الأنبوب بها.')
      : mode==='node' ? tr('Tap anywhere to place equipment, or select an existing device.','اضغط لوضع معدّة أو اختر معدّة موجودة.')
      : tr('Tap a plant to edit it, or tap anywhere else to plant there.','اختر نبتة لتعديلها، أو اضغط على أي موقع آخر للزراعة.');
    el('near').replaceChildren();
    if (mode==='plant' && point) {
      const near = mapped.filter(p=>p.cell!==selected && resolve(p.cell)).map(p=>{
        const [x,y] = resolve(p.cell);
        return {p,d:Math.hypot(x-point[0],y-point[1])};
      }).filter(o=>o.d<155).sort((a,b)=>a.d-b.d).slice(0,6);
      if (near.length) el('near').append(text('strong',tr('Nearby','بالقرب منها')));
      for (const {p} of near) button(el('near'),[p.ref,p.label].join(' · '),()=>jump('plant',p.cell),'gp-chip');
    }
  }
  function listNetwork() {
    const finder = el('find');
    finder.replaceChildren(new Option(tr('Add a plant','أضف نبتة'),''));
    for (const p of plan.plants) if (p.cell) finder.add(new Option(p.ref+' · '+p.label,p.cell));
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
      if (!records.length && !editing) {
        box.append(text('p',type==='node'?tr('No equipment mapped.','لا توجد معدّات على الخريطة.'):tr('No lines mapped.','لا توجد خطوط على الخريطة.'),'muted small'));
      } else if (!records.length) {
        button(box,type==='node'?tr('+ Place equipment','+ أضف معدّة'):tr('+ Draw a pipe','+ ارسم أنبوباً'),()=>jump(type,selected,null),'link');
      }
      for (const record of records) {
        const isNode = type==='node';
        const pos = isNode ? displayAddress(record.cell) : routeLabel(record.cells);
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
    forms.plant.querySelector('[data-variety-field]')?.dispatchEvent(new CustomEvent('plant-selection', {
      detail: {crop: plant.crop.value, variety: p?.variety || ''}
    }));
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

  function select(type,cell='',item,kind='',point=null) {
    if (!editing && type!=='view') return;
    mode = type;
    selected = cell;
    moving = dirty = false;
    pending = point;
    route = [];
    clearStatus();
    tools.reset();
    el('here').replaceChildren();
    el('move').textContent = tr('Move plant','نقل النبتة');
    el('move-node').textContent = tr('Move equipment','نقل المعدّة');
    for (const b of buttons) b.setAttribute('aria-pressed',String(b.dataset.mode===mode));
    for (const [key,f] of Object.entries(forms)) f.hidden = key!==mode;
    featureForm.hidden = mode!=='feature';
    el('finder').hidden = mode!=='plant' || el('find').options.length<2;
    el('find').value = inCell(cell) ? cell : '';
    root.dataset.mode = mode;
    if (mode==='view') return draw();
    if (mode==='feature') return tools.open(item,kind);
    if (mode==='plant') {
      const p = inCell(cell);
      plant.plant_id.replaceChildren(new Option(tr('New plant','نبتة جديدة'),'0'));
      for (const v of plan.plants) if (!v.cell || v.id===p?.id) plant.plant_id.add(new Option(v.ref+' · '+v.label,v.id));
      plantForm(p);
      if (plan.scene.moves[cell] && plan.scene.slots[cell]) {
        button(el('here'),tr('Restore original position','استعادة الموقع الأصلي'),async()=>{
          if (!canLeave()) return;
          const data = new FormData(forms.plant);
          data.set('act','scene_move');
          data.set('scene_version',plan.scene.version);
          data.set('x',''); data.set('y','');
          if (await persist(data)) select('plant',cell);
        },'gp-chip');
      }
    } else {
      el('overlay').checked = true;
      if (mode==='node' && item===undefined) item = devices(cell)[0];
      waterForm(item);
    }
    draw();
  }
  function jump(type,cell,item) {
    if (!editing) {
      if (item) {
        inspect({hit:type,id:item.id});
        el('info').scrollIntoView({block:'nearest'});
      }
      return;
    }
    if (!canLeave()) return;
    select(type,cell,item);
    el('hint').scrollIntoView({block:'nearest'});
  }
  function moveToggle() {
    moving = !moving;
    const b = mode==='plant'?el('move'):el('move-node');
    b.textContent = moving ? tr('Cancel move','إلغاء النقل') :
      mode==='plant'?tr('Move plant','نقل النبتة'):tr('Move equipment','نقل المعدّة');
    draw();
    if (moving) el('hint').scrollIntoView({block:'nearest'});
  }

  function pointAt(point,hit) {
    if (!editing || busy) return;
    clearStatus();
    const id = hit?.id, type = hit?.hit;
    const cell = type==='plant' ? id : '';
    const device = type==='node' && plan.water.nodes.find(n=>n.id===+id);
    const anchor = cell || device?.cell || '@'+point.map(Math.round).join(',');
    // A member may fill the form before choosing a place. Preserve that work.
    if (!moving && dirty && ((mode==='node' && !+node.id.value && !device) ||
        (mode==='plant' && !plant.from_cell.value && !inCell(cell)))) {
      selected = mode==='node' ? anchor : cell || nextAddress();
      pending = mode==='plant' && !cell ? point : null;
      forms[mode].elements.cell.value = selected;
      draw();
      return;
    }
    if (moving) {
      if (mode==='plant') {
        if (cell && inCell(cell) && cell!==plant.from_cell.value) {
          return report(tr('That spot already has a plant.','في هذا الموقع نبتة أخرى.'),true);
        }
        selected = cell || plant.from_cell.value;
        pending = cell ? null : point;
      } else selected = anchor;
      forms[mode].elements.cell.value = selected;
      moving = false;
      dirty = true;
      el('move').textContent = tr('Move plant','نقل النبتة');
      el('move-node').textContent = tr('Move equipment','نقل المعدّة');
      draw();
      report(tr('Save to confirm the move.','احفظ لتأكيد النقل.'));
    } else if (mode==='pipe') {
      if (route.at(-1)===anchor) return;
      if (route.length>=96) return report(tr('A pipe can have up to 96 points.','الحد الأقصى 96 نقطة للأنبوب.'),true);
      route.push(anchor);
      selected = anchor;
      dirty = true;
      draw();
    } else if (mode==='node') {
      if (canLeave()) select('node',anchor,device || undefined);
    } else if (mode==='feature' && tools.isDrawing()) {
      tools.tap(point);
    } else if (mode==='plant' || cell) {
      if (cell && selected===cell) return;
      if (!canLeave()) return;
      const key = cell || nextAddress();
      if (!key) return report(tr('No available plant positions.','لا توجد مواقع متاحة.'),true);
      select('plant',key,undefined,'',cell?null:point);
    } else if (type==='feature') {
      if (canLeave()) select('feature','',plan.scene.features.find(i=>i.id===id));
    } else if (device) {
      if (canLeave()) select('node',device.cell,device);
    } else if (type==='pipe') {
      const p = plan.water.pipes.find(v=>v.id===+id);
      if (p && canLeave()) select('pipe',p.cells[0],p);
    } else if (mode==='feature') tools.tap(point);
  }
  for (const b of buttons) b.onclick = () => {
    if (canLeave()) select(b.dataset.mode);
  };
  for (const b of quick) b.onclick = () => {
    if (canLeave()) select('feature','',null,b.dataset.kind);
  };
  el('find').onchange = () => {
    if (canLeave()) select('plant',el('find').value);
    else el('find').value = plant.from_cell.value;
  };
  el('more').onclick = () => {
    if (!canLeave()) return;
    select('feature');
    featureForm.elements.kind.focus();
  };
  el('selected').onclick = () => el('inspector').scrollIntoView({block:'start'});
  el('save').onclick = () => (mode==='feature'?featureForm:forms[mode]).requestSubmit();
  el('snap').onchange = draw;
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
  el('overlay').onchange = () => {
    if (!el('overlay').checked && ['node','pipe'].includes(inspected?.hit)) inspect(null);
    draw();
  };
  pipe.kind.onchange = draw;
  async function save(form, action) {
    if (!editing || busy) return false;
    const remove = action==='grid_unmap' || action.startsWith('plan_remove');
    if (remove && !confirm(action==='grid_unmap'
      ? tr('Remove from the map and keep the plant in inventory?', 'إزالة النبتة من الخريطة مع الاحتفاظ بها في السجل؟')
      : tr('Delete this item from the irrigation drawing?', 'حذف هذا العنصر من مخطط الري؟'))) return;
    if (mode==='pipe' && !remove && route.length < 2) return report(tr('Select at least two points on the plan.','اختر نقطتين على الأقل على الشبكة.'),true);
    const data = new FormData(form);
    data.set('act',action);
    if (mode==='pipe') data.set('cells',JSON.stringify(route));
    if (!remove && mode!=='pipe' && !selected) {
      return report(tr('Select a position on the map first.','اختر موقعاً على المخطط أولاً.'),true);
    }
    if (mode==='plant') {
      data.set('scene_version',plan.scene.version);
      if (pending || (selected && !inCell(selected) && !/^[A-L][1-8]$/.test(selected))) {
        const [x,y] = resolve(selected);
        data.set('x',x); data.set('y',y);
      }
    }
    if (await persist(data)) {
      const id = +data.get('id') || plan.water.version;
      const item = mode==='plant' || remove ? undefined : plan.water[mode+'s'].find(p=>p.id===id);
      select(mode,remove?'':selected,item);
      report(remove ? tr('Removed from the map.','أُزيل من الخريطة.') : tr('Saved to your garden.','حُفظ في حديقتك.'));
      return true;
    }
  }
  async function persist(data) {
    if (!editing || busy) return false;
    busy = true;
    root.setAttribute('aria-busy','true');
    root.inert = true;
    report(tr('Saving…','جارٍ الحفظ…'));
    try {
      const response = await fetch(forms.plant.action,{method:'POST',body:data,headers:{'X-Bidar':'planner'},redirect:'error'});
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
      markDirty(false);
      report(tr('Saved to your garden.','حُفظ في حديقتك.'));
      return true;
    } catch {
      report(tr('Could not confirm the save. Refresh to check your map.','تعذّر تأكيد الحفظ. حدّث الصفحة للتحقق من الخريطة.'), true);
    } finally {
      busy = false;
      root.inert = false;
      root.removeAttribute('aria-busy');
    }
  }
  for (const form of Object.values(forms)) {
    form.oninput = () => { if (editing) { markDirty(true); el('save').hidden = false; } };
    form.onsubmit = event => { event.preventDefault(); save(form,form.elements.act.value); };
  }
  el('unmap').onclick = () => save(forms.plant,'grid_unmap');
  const proposalForm = document.getElementById('advice-form');
  if (proposalForm) proposalForm.addEventListener('submit', event => {
    if (busy || dirty || profileChanged) {
      event.preventDefault();
      report(tr('Save your edits before generating a proposal.', 'احفظ تغييراتك قبل إنشاء المقترح.'),true);
      return;
    }
    const submit = proposalForm.querySelector('button[type=submit]');
    submit.disabled = true;
    submit.textContent = tr('Preparing your proposal…','جارٍ إعداد المقترح…');
  });
  for (const type of ['pipe','node']) el('remove-'+type).onclick = () => save(forms[type],'plan_remove_'+type);
  window.addEventListener('beforeunload',e=>{ if (dirty || profileChanged) { e.preventDefault(); e.returnValue=''; } });
  root.hidden = false;
  root.toggleAttribute('data-portrait',board.viewBox.baseVal.height>board.viewBox.baseVal.width);
  setEditing(false);
  expanded(false);
})();
