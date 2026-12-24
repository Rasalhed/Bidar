// The editor and the map exchange coordinates in the unrotated drawing.
window.BidarSceneTools = options => {
  'use strict';
  const {root,tr,getScene,save,paint,setDirty,report} = options;
  const form = root.querySelector('#scene-tools');
  const el = key => form.querySelector('#st-'+key);
  const f = form.elements;
  const shape = () => f.kind.selectedOptions[0].parentElement.dataset.shape;
  const kindName = () => f.kind.selectedOptions[0].textContent;
  const lineWidth = () => ({path:32,wall:7,fence:5,pipe:6}[f.kind.value] || 12);
  const same = (p,q) => p && q && p[0]===q[0] && p[1]===q[1];
  const clamp = (x,min,max) => Math.min(max,Math.max(min,x));
  const corner = ([x,y],[a,b]) => [[x,y],[a,y],[a,b],[x,b]];
  const isBox = p => p.length===4 && (p[0][0]===p[3][0] && p[1][0]===p[2][0]
    && p[0][1]===p[1][1] && p[2][1]===p[3][1]);
  const imported = item => item?.id.startsWith('src:');
  const canDiscard = () => !changed || confirm(tr('Discard unsaved changes?', 'تجاهل التغييرات غير المحفوظة؟'));
  let active = false, changed = false, removed = false, adding = false, rectangle = false, saving = false;
  let original = null, points = [], history = [], beforeDrag = null, currentKind = '';
  const dirty = flag => { changed = flag; setDirty(flag); };
  const draft = () => !active || removed ? null : {
    id:f.id.value, ref:original?.ref || '', kind:f.kind.value, name:f.name.value, width:+f.width.value,
    points, notes:f.notes.value, length_m:f.length_m.value || null, width_m:f.width_m.value || null,
    level_m:f.level_m.value || null
  };
  const isDrawing = () => active && !removed && adding;
  function switchKind(kind) {
    const oldLabel = Array.from(f.kind.options).find(option=>option.value===currentKind)?.textContent;
    f.kind.value = currentKind = kind;
    if (!f.name.value || f.name.value===oldLabel) f.name.value = kindName();
  }
  function hint() {
    if (removed) return tr('Restore this imported feature to see it on the plan.','استعد هذا المعلم المستورد لإظهاره على المخطط.');
    if (shape()==='point') return tr('Tap the map to place this feature. Drag to move it.','اضغط على المخطط لتحديد موقع المعلم واسحبه لنقله.');
    if (!adding && points.length) return tr('Drag a handle to reshape, or drag the feature to move it.','اسحب نقطة لتعديل الشكل أو اسحب المعلم لنقله.');
    if (shape()==='line') return points.length
      ? tr('Tap the next bend or end point. Save when ready.','حدّد المنعطف التالي أو نهاية الخط، ثم احفظ.')
      : tr('Tap the start of the line, then each bend and the end.','حدّد بداية الخط ثم المنعطفات ونهايته.');
    if (rectangle) return points.length
      ? tr('Tap the opposite corner.','حدّد الزاوية المقابلة.')
      : tr('Tap two opposite corners of the rectangle.','حدّد زاويتين متقابلتين للمستطيل.');
    return tr('Tap the corners in order. The last corner joins the first.','حدّد الزوايا بالترتيب. تتصل الزاوية الأخيرة بالأولى تلقائياً.');
  }
  function coordinates() {
    const point = points[+el('point').value];
    el('x').value = point?.[0] ?? '';
    el('y').value = point?.[1] ?? '';
    el('drop').disabled = !point;
    el('apply').textContent = point ? tr('Apply','تطبيق') : tr('Add point','إضافة نقطة');
  }
  function refresh(index=points.length-1) {
    const area = shape()==='area', marker = shape()==='point';
    el('weight').hidden = shape()!=='line';
    el('shape').hidden = !area;
    el('rect').setAttribute('aria-pressed',String(rectangle));
    el('poly').setAttribute('aria-pressed',String(!rectangle));
    el('guide').textContent = hint();
    el('undo').disabled = !history.length;
    el('redraw').disabled = !points.length;
    el('extend').hidden = marker || (rectangle && area) || !points.length;
    el('extend').disabled = points.length < (area ? 3 : 2);
    el('extend').textContent = adding ? tr('Finish','تم') : tr('Extend','تمديد');
    el('count').textContent = '('+points.length+')';
    const choices = points.map(([x,y],i)=>new Option((i+1)+' · '+x+', '+y,i));
    if (!points.length || (!marker && !(area && rectangle && points.length===4) && points.length<128)) {
      choices.push(new Option(tr('Add point','إضافة نقطة'),points.length));
    }
    el('point').replaceChildren(...choices);
    el('point').selectedIndex = clamp(index,0,choices.length-1);
    coordinates();
    paint();
  }

  function populatePicker(scene,id) {
    const picker = el('pick');
    picker.replaceChildren(new Option(tr('New feature','معلم جديد'),''));
    const group = (label,list) => {
      if (!list.length) return;
      const entry = document.createElement('optgroup');
      entry.label = label;
      for (const item of list) {
        const title = [item.name,item.ref, !item.points.length && tr('Unplaced','غير محدّد الموقع')].filter(Boolean).join(' · ');
        entry.append(new Option(title,item.id));
      }
      picker.append(entry);
    };
    group(tr('On the plan','على المخطط'),scene.features.filter(i=>i.points.length));
    group(tr('Awaiting placement','بانتظار تحديد الموقع'),scene.features.filter(i=>!i.points.length));
    group(tr('Removed from the plan','محذوف من المخطط'),scene.removed || []);
    picker.value = id;
  }

  function reset() {
    active = removed = adding = rectangle = false;
    points = []; history = []; beforeDrag = original = null;
    dirty(false);
  }
  function open(item=null,kind='') {
    reset();
    form.reset();
    const scene = getScene();
    active = true;
    original = item;
    removed = !!item && (scene.removed || []).some(r=>r.id===item.id);
    f.scene_version.value = scene.version;
    f.id.value = item?.id || '';
    populatePicker(scene,f.id.value);
    el('editor').hidden = removed;
    el('restore').hidden = !removed && !(imported(item) && item.edited);
    el('remove').hidden = removed || !item;
    el('points').open = el('details').open = false;
    f.kind.value = currentKind = item?.kind || kind || 'path';
    f.name.value = item?.name || kindName();
    f.width.value = item?.width || lineWidth();
    for (const key of ['notes','length_m','width_m','level_m']) f[key].value = item?.[key] ?? '';
    points = item?.points || [];
    rectangle = shape()==='area' && (!points.length || isBox(points));
    adding = !points.length && !!(item || kind);
    refresh();
  }

  // History holds immutable point arrays. A drag creates one undo entry.
  function remember(previous,previousType=null) {
    history.push({points:previous,rectangle,adding,previousType});
    if (history.length>40) history.shift();
  }
  function change(next,extend,asRectangle=rectangle) {
    remember(points);
    points = next;
    adding = extend;
    rectangle = asRectangle;
    dirty(true);
    refresh();
  }
  function tap(point) {
    if (!active || removed || saving) return;
    if (shape()==='point') return change([point],false);
    if (!adding && points.length) return;
    if (points.length>=128) return report(tr('Use up to 128 points.','استخدم ١٢٨ نقطة كحد أقصى.'),true);
    if (same(point,points.at(-1))) return;
    if (rectangle && points.length===1) {
      if (point[0]===points[0][0] || point[1]===points[0][1]) {
        return report(tr('Choose a corner with a different X and Y.','اختر زاوية تختلف في كلا الإحداثيين.'),true);
      }
      return change(corner(points[0],point),false);
    }
    if (shape()==='area' && points.length>=3 && same(point,points[0])) {
      adding = false; refresh(); return;
    }
    change([...points,point],true);
  }
  function drag(index,point,final) {
    if (!active || removed || !points.length || index>=points.length || saving) return;
    beforeDrag ??= points;
    if (index===-1) {
      // Clamp the translation as a unit to preserve the shape at map edges.
      const limits = [1200,900];
      const [dx,dy] = point.map((value,i)=>{
        const axis = beforeDrag.map(p=>p[i]);
        return clamp(value,-Math.min(...axis),limits[i]-Math.max(...axis));
      });
      points = beforeDrag.map(([x,y])=>[x+dx,y+dy]);
    } else {
      points = beforeDrag.slice();
      points[index] = point;
      if (rectangle && points.length===4) {
        const opposite = points[(index+2)%4];
        const a = [point[0],opposite[1]], b = [opposite[0],point[1]];
        points[(index+1)%4] = index%2 ? a : b;
        points[(index+3)%4] = index%2 ? b : a;
      }
    }
    if (!final) return paint();
    if (points.some((p,i)=>!same(p,beforeDrag[i]))) {
      remember(beforeDrag);
      dirty(true);
    }
    beforeDrag = null;
    refresh(index);
  }

  el('point').onchange = coordinates;
  el('apply').onclick = () => {
    const xy = [el('x'),el('y')];
    for (const input of xy) {
      if (!input.value || !input.reportValidity()) { input.focus(); return; }
    }
    const point = xy.map(el=>el.valueAsNumber), index = +el('point').value;
    if (index<points.length) drag(index,point,true);
    else { adding = true; tap(point); }
  };
  el('drop').onclick = () => {
    change(points.filter((_,i)=>i!==+el('point').value),true,rectangle && points.length===1);
  };
  el('undo').onclick = () => {
    if (!history.length) return;
    const step = history.pop();
    ({points,rectangle,adding}=step);
    if (step.previousType) {
      switchKind(step.previousType.kind);
      f.width.value = step.previousType.width;
    }
    dirty(true);
    refresh();
  };
  el('redraw').onclick = () => change([],true);
  el('extend').onclick = () => { adding = !adding; refresh(); };
  el('rect').onclick = () => {
    if (rectangle) return;
    if (points.length>1 && !isBox(points)) return change([],true,true);
    rectangle = true;
    adding = !isBox(points);
    refresh();
  };
  el('poly').onclick = () => { rectangle = false; adding = true; refresh(); };
  el('pick').onchange = () => {
    if (!canDiscard()) { el('pick').value = f.id.value; return; }
    const scene = getScene();
    open([...scene.features,...(scene.removed || [])].find(item=>item.id===el('pick').value));
  };
  el('new').onclick = () => { if (canDiscard()) open(null,f.kind.value); };
  f.kind.oninput = () => {
    remember(points,{kind:currentKind,width:f.width.value});
    switchKind(f.kind.value);
    f.width.value = lineWidth();
    if (shape()==='point') points = points.slice(0,1);
    rectangle = shape()==='area' && (!points.length || isBox(points));
    adding = !points.length || points.length<(shape()==='area'?3:shape()==='line'?2:1);
    dirty(true); refresh();
  };
  form.oninput = event => {
    if (!event.target.name || event.target===f.kind) return;
    dirty(true);
    if (event.target===f.name || event.target===f.width) paint();
  };

  async function commit(action) {
    if (!active || saving) return;
    const id = f.id.value;
    const restoring = action==='scene_restore', deleting = action==='scene_remove';
    if ((deleting || restoring) && !confirm(deleting
      ? tr('Remove this feature from your plan?', 'حذف هذا المعلم من المخطط؟')
      : tr('Restore this feature from the import and discard your changes?', 'استعادة المعلم من الملف المستورد وإلغاء تعديلاتك؟'))) return;
    if (!deleting && !restoring) {
      if (!f.name.value.trim()) { f.name.focus(); return; }
      const min = {line:2,area:3,point:1}[shape()];
      const unplaced = !points.length && original?.points.length===0 && original.kind===f.kind.value;
      if (!unplaced && points.length<min) return report(tr('Finish placing this feature first.','أكمل تحديد موقع المعلم أولاً.'),true);
    }
    const before = new Set(getScene().features.map(item=>item.id));
    const data = new FormData(form);
    data.set('act',action);
    data.set('points',JSON.stringify(points));
    saving = true;
    try {
      if (!await save(data)) return;
      const saved = getScene().features.find(item=>id ? item.id===id : !before.has(item.id));
      open(deleting ? null : saved);
      return true;
    } finally { saving = false; }
  }
  form.onsubmit = e => { e.preventDefault(); commit('scene_save'); };
  el('remove').onclick = () => commit('scene_remove');
  el('restore').onclick = () => commit('scene_restore');
  return {open,tap,drag,draft,reset,hint,isDrawing,commit};
};
