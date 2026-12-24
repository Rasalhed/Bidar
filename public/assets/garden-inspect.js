// Browse the saved plan independently of the drawing forms and their drafts.
window.BidarGardenInspect = options => {
  'use strict';
  const {el,tr,root,getPlan,resolve,choose} = options;
  const panel = el('info'), finder = el('locate');
  const entries = new Map();
  const key = (hit,id) => JSON.stringify({hit,id:String(id)});
  const label = (select,value) => [...select.options].find(o=>o.value===value)?.textContent || '';
  const kinds = {feature:root.querySelector('#scene-tools').elements.kind,
    node:el('node').elements.kind,pipe:el('pipe').elements.kind};
  const together = (...parts) => [...new Set(parts.filter(Boolean))].join(' · ');
  const plantName = p => together(p.ref,p.label);
  function append(parent,tag,words,cls='') {
    const element = document.createElement(tag);
    if (words) element.textContent = words;
    if (cls) element.className = cls;
    parent.append(element);
    return element;
  }

  function populate() {
    const {plants,scene,water} = getPlan();
    entries.clear();
    finder.replaceChildren(new Option(tr('Find on map','ابحث على الخريطة'),''));
    function group(title,hit,items,describe) {
      if (!items.length) return;
      const group = append(finder,'optgroup');
      group.label = title;
      for (const item of items) {
        const value = key(hit,hit==='plant'?item.cell:item.id);
        const kind = hit==='plant'?'':label(kinds[hit],item.kind);
        const name = describe(item,kind);
        entries.set(value,{item,kind,name});
        const option = new Option(name,value);
        option.dir = 'auto';
        group.append(option);
      }
    }
    group(tr('Plants','النباتات'),'plant',plants.filter(p=>p.cell),plantName);
    const vacant = Object.entries(scene.slots).filter(([cell])=>!entries.has(key('plant',cell)))
      .map(([cell,slot])=>({cell,ref:slot.ref || cell,label:tr('Vacant','شاغر')}));
    group(tr('Vacant spots','المواقع الشاغرة'),'plant',vacant,plantName);
    group(tr('Features','المعالم'),'feature',scene.features,(f,kind)=>
      together(f.name || kind,f.ref,!f.points.length && tr('Unplaced','غير محدّد الموقع')));
    group(tr('Equipment','المعدات'),'node',water.nodes,(n,kind)=>together(n.name,kind));
    group(tr('Water lines','خطوط المياه'),'pipe',water.pipes,(p,kind)=>p.name || kind+' #'+p.id);
    finder.disabled = !entries.size;
  }

  function show(target) {
    const value = target && key(target.hit,target.id);
    const entry = entries.get(value);
    panel.replaceChildren();
    panel.hidden = !entry;
    finder.value = entry ? value : '';
    if (!entry) return;
    const {item,kind,name} = entry;
    const {plants,scene,zones} = getPlan();
    const head = append(panel,'div','','gp-info-head');
    append(head,'h2',name).dir = 'auto';
    if (target.hit==='plant' && item.id) {
      append(head,'a',tr('Plant record','سجل النبتة'),'link').href = root.dataset.plantUrl+item.id;
    }
    const close = append(head,'button',tr('Close','إغلاق'),'link');
    close.type = 'button';
    close.onclick = () => { choose(null); finder.focus({preventScroll:true}); };
    const facts = append(panel,'dl','','gp-facts');
    function fact(title,detail,unit='') {
      if (detail==null || detail==='') return;
      const pair = append(facts,'div');
      append(pair,'dt',title);
      append(pair,'dd',String(detail)+unit).dir = 'auto';
    }
    const metres = tr(' m',' م');
    if (kind && item.name && item.name!==kind) fact(tr('Type','النوع'),kind);
    if (target.hit==='plant') {
      const slot = scene.slots[item.cell];
      const row = scene.rows.find(r=>r.ref===slot?.row);
      if (!scene.moves[item.cell]) {
        fact(tr('Row','الصف'),slot?.row);
        fact(tr('Level','المنسوب'),row?.level_m,metres);
      }
      fact(tr('Age','العمر'),item.age || item.band);
      if (item.qty>1) fact(tr('Quantity','العدد'),item.qty);
      fact(item.needs?.source==='suggested' ? tr('Suggested water group','مجموعة الري المقترحة')
        : tr('Water group','مجموعة الري'),item.needs?.group);
    } else if (target.hit==='feature') {
      if (item.approximate && item.points.length) fact(tr('Position','الموقع'),tr('Approximate','تقريبي'));
      fact(tr('Length','الطول'),item.length_m,metres);
      fact(tr('Width','العرض'),item.width_m,metres);
      fact(tr('Level','المنسوب'),item.level_m,metres);
    } else if (target.hit==='node') {
      fact(tr('Model','الطراز'),item.model);
      fact(tr('Flow','التدفق'),item.flow,tr(' L/h',' لتر/ساعة'));
      fact(tr('Pressure','الضغط'),item.pressure,tr(' bar',' بار'));
      fact(tr('Power','القدرة'),item.power,tr(' kW',' كيلوواط'));
      fact(tr('Control','التحكم'),label(el('node').elements.automation,item.automation));
      fact(tr('Recorded schedule','البرنامج المسجّل'),item.schedule);
    } else if (target.hit==='pipe') {
      fact(tr('Diameter','القطر'),item.diameter,tr(' mm',' مم'));
      fact(tr('Length','الطول'),item.length,metres);
      fact(tr('Route','المسار'),item.cells.map(cell=>entries.get(key('plant',cell))?.item.ref ||
        (cell.startsWith('@')?'('+cell.slice(1)+')':cell)).join(' → '));
    }
    if (item.zone_id) fact(tr('Irrigation zone','منطقة الري'),zones.find(z=>+z.id===item.zone_id)?.name);
    if (!facts.children.length) facts.remove();
    if (item.notes) append(panel,'p',item.notes,'gp-notes').dir = 'auto';

    // Compare schematic distances only. Zoom and compass orientation do not affect them.
    const point = item.cell && resolve(item.cell);
    if (!point) return;
    const nearby = [];
    for (const p of plants) {
      if (!p.cell || (target.hit==='plant' && p.cell===item.cell)) continue;
      const pos = resolve(p.cell);
      if (!pos) continue;
      const distance = Math.hypot(pos[0]-point[0],pos[1]-point[1]);
      if (distance<155) nearby.push({p,distance});
    }
    if (!nearby.length) return;
    const near = append(panel,'div','','gp-near');
    append(near,'strong',tr('Nearby plants','نباتات قريبة'));
    for (const {p} of nearby.sort((a,b)=>a.distance-b.distance).slice(0,6)) {
      const chip = append(near,'button',plantName(p),'gp-chip');
      chip.type = 'button';
      chip.dir = 'auto';
      chip.onclick = () => choose({hit:'plant',id:p.cell});
    }
  }
  return {populate,show};
};
