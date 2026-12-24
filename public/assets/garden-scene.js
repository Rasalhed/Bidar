// Coordinates and lengths in this viewport are schematic. Rotating or zooming
// the page never changes the saved geometry or the direction of a label.
window.BidarGardenScene = options => {
  'use strict';
  const {el,tr,plan,icons,tap,drag,editing,inspect} = options;
  const board = document.getElementById('scene-board'), scroll = el('scroll');
  const edges = ['top','right','bottom','left'];
  const turns = plan.viewNorth ? (4 + edges.indexOf(plan.viewNorth) - edges.indexOf(plan.scene.north || plan.north))%4 : 0;
  const W = turns%2 ? 900 : 1200, H = turns%2 ? 1200 : 900;
  const screen = ([x,y]) => [[x,y],[900-y,x],[1200-x,900-y],[y,1200-x]][turns];
  const raw = ([x,y]) => [[x,y],[y,900-x],[1200-x,900-y],[1200-y,x]][turns];
  const clamp = (n,min,max) => Math.max(min,Math.min(n,max));
  const zooms = [1,1.4,2,3,4,6,8];
  let scale = 0, gesture, cursor, cross, editLayer, selection;
  board.setAttribute('viewBox',[0,0,W,H].join(' '));
  // Record the visible centre before a resize can clamp the scroll offsets.
  // When one dimension is letterboxed, its centre is always halfway across.
  let frame, centre = [.5,.5];
  function remember() {
    if (!frame || scroll.clientWidth!==frame.w || scroll.clientHeight!==frame.h) return;
    centre = [
      frame.w<frame.width ? (scroll.scrollLeft+frame.w/2)/frame.width : .5,
      frame.h<frame.height ? (scroll.scrollTop+frame.h/2)/frame.height : .5
    ];
  }
  scroll.addEventListener('scroll',remember,{passive:true});
  function pan(x,y) {
    if (!frame) return;
    scroll.scrollTo(x*frame.width-frame.w/2,y*frame.height-frame.h/2);
    remember();
  }
  function size() {
    // Measure the fixed frame independently of the SVG and its scrollbars.
    // Using clientWidth as the fit width can repeatedly create and remove
    // a vertical scrollbar at the fit threshold.
    const style = getComputedStyle(scroll);
    const availableW = scroll.offsetWidth-parseFloat(style.borderLeftWidth)-parseFloat(style.borderRightWidth);
    const availableH = scroll.offsetHeight-parseFloat(style.borderTopWidth)-parseFloat(style.borderBottomWidth);
    if (availableW<4 || availableH<4) return; // hidden planner
    remember();
    const fit = Math.min(availableW/W,availableH/H);
    const width = Math.floor(W*fit*zooms[scale]), height = Math.floor(H*fit*zooms[scale]);
    if (width!==frame?.width) board.setAttribute('width',width);
    if (height!==frame?.height) board.setAttribute('height',height);
    frame = {width,height,w:scroll.clientWidth,h:scroll.clientHeight};
    scroll.toggleAttribute('data-pannable',width>frame.w || height>frame.h);
    if (scale) pan(...centre);
    else pan(.5,.5);
    el('less').disabled = !scale;
    el('plus').disabled = scale===zooms.length-1;
  }
  const resize = new ResizeObserver(size);
  resize.observe(scroll,{box:'border-box'});
  function zoom(index) {
    scale = clamp(index,0,zooms.length-1);
    // A narrow phone has spare height. Grow the panning surface only on
    // an explicit zoom, without feeding the SVG size back into the observer.
    scroll.style.setProperty('--map-zoom',String(zooms[scale]));
    size();
  }
  el('plus').onclick = () => zoom(scale+1);
  el('less').onclick = () => zoom(scale-1);
  el('fit').onclick = () => zoom(0);

  function svg(parent,tag,attrs={},content='') {
    const item = document.createElementNS(board.namespaceURI,tag);
    for (const [k,v] of Object.entries(attrs)) item.setAttribute(k,v);
    if (content) item.textContent = content;
    parent.append(item);
    return item;
  }
  const rect = (p,x,y,width,height,attrs) => svg(p,'rect',{x,y,width,height,...attrs});
  const dot = (p,cx,cy,r,attrs) => svg(p,'circle',{cx,cy,r,...attrs});
  const line = (p,points,color,width,attrs) => svg(p,'polyline',{
    points:points.map(pair=>pair.join(',')).join(' '),fill:'none',stroke:color,'stroke-width':width,
    'stroke-linecap':'round','stroke-linejoin':'round',...attrs
  });
  function target(parent,type,id,title) {
    const g = svg(parent,'g',{'data-hit':type,'data-id':id,role:'button',tabindex:'0','aria-label':title});
    svg(g,'title',{},title);
    return g;
  }
  // Highlight the actual geometry, including paths, without changing the
  // underlying item. Direct taps keep the map still. Finder jumps can pan.
  function focus(type,id,reveal=true) {
    board.querySelector('[data-outline]')?.remove();
    board.querySelector('[aria-current]')?.removeAttribute('aria-current');
    selection = type && !editing() ? [type,String(id)] : null;
    if (!selection) return false;
    const group = [...board.querySelectorAll('g[data-hit]')].find(g=>
      g.dataset.hit===type && g.dataset.id===selection[1]);
    const shape = group?.querySelector('rect,circle,polygon,polyline');
    if (!shape) return false;
    group.setAttribute('aria-current','true');
    const outline = shape.cloneNode(false);
    outline.setAttribute('data-outline','');
    outline.setAttribute('pointer-events','none');
    outline.setAttribute('fill','none');
    outline.setAttribute('stroke','#b4520b');
    outline.setAttribute('stroke-width','3');
    outline.setAttribute('vector-effect','non-scaling-stroke');
    outline.removeAttribute('stroke-dasharray');
    group.insertBefore(outline,group.querySelector('text'));
    if (reveal) {
      const box = shape.getBBox();
      pan((box.x+box.width/2)/W,(box.y+box.height/2)/H);
    }
    return true;
  }
  // Measure the name in the same font as the SVG. Always keep the full name
  // in the accessible label, tooltip and inspector.
  const pen = document.createElement('canvas').getContext('2d');
  pen.font = '600 16px system-ui,sans-serif';
  function label(p,x,y,name,cls='',max=240,angle=0) {
    let t = String(name);
    const attrs = {x,y,class:cls,dir:'auto'};
    if (angle) attrs.transform = 'rotate('+angle+' '+x+' '+y+')';
    if (pen.measureText(t).width>max*1.15) {
      let n = t.length;
      while (n>1 && pen.measureText(t.slice(0,n)+'…').width>max*1.15) n--;
      t = t.slice(0,n)+'…';
    }
    if (pen.measureText(t).width>max) Object.assign(attrs,{textLength:max,lengthAdjust:'spacingAndGlyphs'});
    return svg(p,'text',attrs,t);
  }
  const symbols = {...icons, steps:'M2 4h20v16H2zM2 9h20M2 14h20',gate:'M2 3v18M22 3v18M2 6h20v12H2zM2 6l20 12',
    marker:'M12 22C7 16 4 12 4 9a8 8 0 1 1 16 0c0 3-3 7-8 13M9 9a3 3 0 1 0 6 0a3 3 0 1 0-6 0'};
  function pin(p,[x,y],kind,name,selected=false) {
    const small = ['steps','gate','dripper','junction'].includes(kind);
    const wet = !!icons[kind], r = small ? 13 : 18;
    const color = wet ? '#175b83' : '#805b39';
    dot(p,x,y,r+1,{fill:selected?'#b4520b':color,stroke:'white','stroke-width':2});
    const icon = svg(p,'svg',{x:x-r+3,y:y-r+3,width:r*2-6,height:r*2-6,viewBox:'0 0 24 24'});
    svg(icon,'path',{d:symbols[kind] || symbols.marker,fill:'none',stroke:'#fff','stroke-width':2,'stroke-linejoin':'round','stroke-linecap':'round'});
    if (!small || selected) label(p,clamp(x,44,W-44),y+36<H ? y+r+12 : y-r-12,name,'gs-label'+(wet?' gs-blue':''),84);
  }
  const areas = {terrace:['#dbe1b9','#8b9460'],bed:['url(#gs-hatch)','#b8863b'],seasonal:['#f8dda0','#bf8932'],
    pond:['#bee1e9','#418597'],building:['#e6dcd1','#907864']};
  const lines = {wall:'#826f60',path:'#ecd6ae',fence:'#967249',pipe:'#247cad'};
  const layer = k => areas[k] ? (k==='terrace'?0:1) : lines[k] ? (k==='path'?2:3) : 4;
  function feature(parent,item,editing=false) {
    const {kind,name,width} = item, p = item.points.map(screen);
    if (!p.length) return;
    const group = editing ? svg(parent,'g',{'data-vertex':-1}) : target(parent,'feature',item.id,[name,item.ref].filter(Boolean).join(' · '));
    const color = '#b4520b';
    if (areas[kind] && p.length>=3) {
      const [fill,stroke] = areas[kind], terrace = kind==='terrace';
      svg(group,'polygon',{points:p.map(q=>q.join(',')).join(' '),fill,stroke:editing?color:stroke,
        'stroke-width':editing?4:2,'fill-opacity':editing ? .48 : terrace ? .32 : .85,'stroke-dasharray':kind==='bed'?'8 5':'none',
        'pointer-events':terrace && !editing?'stroke':'painted'});
      const xs = p.map(q=>q[0]), ys = p.map(q=>q[1]);
      const w = Math.max(...xs)-Math.min(...xs), h = Math.max(...ys)-Math.min(...ys);
      const x = (Math.min(...xs)+Math.max(...xs))/2, y = (Math.min(...ys)+Math.max(...ys))/2;
      if (!terrace || editing) {
        const vertical = h>2*w;
        if (kind==='seasonal' && h>42 && w>52 && name.includes(' ')) {
          const split = name.lastIndexOf(' ');
          label(group,x,y-10,name.slice(0,split),'gs-label',w-8);
          label(group,x,y+10,name.slice(split+1),'gs-label',w-8);
        } else label(group,x,y,name,'gs-label',Math.max(24,(vertical?h:w)-8),vertical?-90:0);
      }
    } else if (lines[kind] || areas[kind]) {
      const weight = areas[kind] ? 4 : +width;
      if (kind==='path' || editing) line(group,p,editing?color:'#cbb184',weight+4);
      line(group,p,lines[kind] || color,weight,kind==='fence'?{'stroke-dasharray':'12 9'}:{});
      if (weight<16) line(group,p,'transparent',16);
      if (p.length>1 && (kind==='path' || editing || kind==='fence' || kind==='wall')) {
        let a = p[0], b = p[1];
        const distance = (s,t) => Math.hypot(s[0]-t[0],s[1]-t[1]);
        p.slice(1).forEach((q,i)=>{ if (distance(p[i],q)>distance(a,b)) { a=p[i]; b=q; } });
        const angle = Math.atan2(b[1]-a[1],b[0]-a[0])*180/Math.PI;
        if (distance(a,b)>70) label(group,(a[0]+b[0])/2,(a[1]+b[1])/2,name,'gs-label',
          Math.min(250,distance(a,b)-24),angle>90?angle-180:angle< -90?angle+180:angle);
      }
    } else pin(group,p[0],kind,name,editing);
    if (editing) p.forEach(([x,y],i)=>{
      const handle = svg(parent,'g',{'data-vertex':i});
      dot(handle,x,y,16,{fill:'transparent'});
      dot(handle,x,y,lines[kind] || areas[kind]?8:4,{fill:'#fff',stroke:color,'stroke-width':3});
    });
  }
  function paint({scene,plants,water,show,mode,selected,resolve,draft,route,pipeId,pipeKind,nodeId,pending}) {
    if (!editing()) {
      mode = 'view';
      draft = cursor = null;
    } else selection = null;
    // During a drag, leave the garden beneath the handles in place.
    if (gesture?.moved && gesture.vertex!==null && draft && editLayer) {
      editLayer.replaceChildren();
      feature(editLayer,draft,true);
      return;
    }
    const page = document.createDocumentFragment();
    const defs = svg(page,'defs');
    const pattern = (id,n) => svg(defs,'pattern',{id,width:n,height:n,patternUnits:'userSpaceOnUse'});
    const snapping = editing() && el('snap').checked, pitch = snapping?20:40;
    const grid = pattern('gs-grid',pitch);
    if (snapping) line(grid,[[0,pitch],[0,0],[pitch,0]],'#c6d5bf',2);
    dot(grid,0,0,snapping?3:2.5,{fill:snapping?'#73946c':'#c3d3be'});
    const hatch = pattern('gs-hatch',16);
    rect(hatch,0,0,16,16,{fill:'#fff0c8'});
    line(hatch,[[0,16],[16,0]],'#efcf89',2);
    rect(page,0,0,W,H,{fill:'url(#gs-grid)'});
    const items = scene.features.filter(i=>i.id!==draft?.id).sort((a,b)=>layer(a.kind)-layer(b.kind));
    for (const f of items) if (layer(f.kind)<4) feature(page,f);
    for (const row of scene.rows) {
      const [x,y] = screen([row.x,row.y]);
      label(page,x,y-(row.level_m?8:0),row.ref,'gs-row',50);
      if (row.level_m) label(page,x,y+11,row.level_m+' m','gs-level',54);
    }
    const mapped = new Map(plants.filter(p=>p.cell).map(p=>[p.cell,p]));
    const places = new Set([...Object.keys(scene.slots),...mapped.keys()]);
    if (mode==='plant' && selected) places.add(selected);
    for (const cell of places) {
      const plant = mapped.get(cell), slot = scene.slots[cell];
      const ref = plant?.ref || slot?.ref || '';
      const current = mode==='plant' && selected===cell;
      const name = plant?.label || (current && pending ? tr('New spot','موقع جديد') : tr('Vacant','شاغر'));
      const point = resolve(cell);
      if (!point) continue;
      const [x,y] = screen(point);
      let w = slot?.w || 96, h = slot?.h || 56;
      if (turns%2) [w,h] = [h,w];
      const group = target(page,'plant',cell,[ref,name,plant?.age].filter(Boolean).join(' · '));
      const small = h<38 || w<35;
      rect(group,x-w/2,y-h/2,w,h,{rx:Math.min(w/5,h/5,9),fill:current?'#ffedbd':plant?'#dcebd2':'#fffef8',
        stroke:current?'#b4520b':plant?'#b7d1ae':'#809171','stroke-width':current?4:1.6,'stroke-dasharray':plant?'none':'6 4'});
      if (small) dot(group,x,y,Math.min(5,w/4,h/4),{fill:'#38653c'});
      else {
        const split = h>=54 && name.includes(' ') && pen.measureText(name).width>(w-9)*1.15 ? name.lastIndexOf(' ') : -1;
        if (split>0) {
          label(group,x,y-17,name.slice(0,split),'',w-7);
          label(group,x,y,name.slice(split+1),'',w-7);
        } else label(group,x,y-(ref?10:0),name,'',w-7);
        if (ref) label(group,x,y+(split>0?17:10),ref,'gs-ref',w-8);
      }
    }
    if (show) {
      for (const p of water.pipes) {
        if (mode==='pipe' && pipeId===p.id) continue;
        const group = target(page,'pipe',p.id,p.name || p.kind);
        const path = p.cells.map(resolve).filter(Boolean).map(screen);
        line(group,path,'#ffffffbf',p.kind==='main'?11:8);
        line(group,path,p.kind==='main'?'#175b83':'#247cad',p.kind==='main'?7:5,p.kind==='drip'?{'stroke-dasharray':'5 10'}:{});
      }
    }
    for (const f of items) if (layer(f.kind)===4) feature(page,f);
    if (show) for (const n of water.nodes) {
      const point = resolve(mode==='node' && nodeId===n.id ? selected : n.cell);
      if (!point) continue;
      const group = target(page,'node',n.id,n.name);
      const here = screen(point);
      const active = mode==='node' && nodeId===n.id;
      if (mapped.has(n.cell) && !active) {
        // A linked device is a badge on the plant, leaving its name legible.
        const slot = scene.slots[n.cell];
        const w = turns%2 ? (slot?.h || 56) : (slot?.w || 96);
        const h = turns%2 ? (slot?.w || 96) : (slot?.h || 56);
        const x = here[0]+w*.35, y = here[1]-h*.4;
        dot(group,x,y,12,{fill:'#175b83',stroke:'white','stroke-width':2});
        svg(group,'path',{d:icons[n.kind],transform:'translate('+(x-8)+' '+(y-8)+') scale(.67)',stroke:'white','stroke-width':2,fill:'none'});
      } else pin(group,here,n.kind,n.name,active);
    }
    if (mode==='pipe') {
      const pts = route.map(resolve).filter(Boolean).map(screen);
      line(page,pts,'#b4520b',7,{'pointer-events':'none','stroke-dasharray':pipeKind==='drip'?'6 6':'none'});
      for (const [x,y] of pts) dot(page,x,y,8,{stroke:'#b4520b','stroke-width':3,fill:'#fff','pointer-events':'none'});
    }
    if (mode==='node' && !nodeId && selected) {
      const [x,y] = screen(resolve(selected));
      dot(page,x,y,19,{fill:'none',stroke:'#175b83','stroke-width':4,'stroke-dasharray':'5 4'});
    }
    editLayer = svg(page,'g');
    if (draft) feature(editLayer,draft,true);
    cross = dot(page,0,0,11,{visibility:'hidden',fill:'none',stroke:'#b4520b','stroke-width':4,'pointer-events':'none'});
    board.replaceChildren(page);
    if (selection) focus(...selection,false);
    showCursor();
  }
  function showCursor() {
    if (!cross) return;
    cross.setAttribute('visibility',cursor?'visible':'hidden');
    if (!cursor) return;
    cross.setAttribute('cx',cursor[0]);
    cross.setAttribute('cy',cursor[1]);
  }
  function position(e) {
    const p = new DOMPoint(e.clientX,e.clientY).matrixTransform(board.getScreenCTM().inverse());
    const n = editing() && el('snap').checked?20:1;
    return raw([clamp(Math.round(p.x/n)*n,0,W),clamp(Math.round(p.y/n)*n,0,H)]);
  }
  board.onpointerdown = e => {
    if (!e.isPrimary || e.button) return;
    cursor = null;
    showCursor();
    const edit = editing();
    const handle = edit && e.target.closest('[data-vertex]'), hit = e.target.closest('[data-hit]');
    gesture = {pointer:e.pointerId,edit,vertex:handle?+handle.dataset.vertex:null,hit:hit?.dataset,
      start:handle?position(e):null,x:e.clientX,y:e.clientY,moved:false,
      left:scroll.scrollLeft,top:scroll.scrollTop};
    if (handle && gesture.vertex!==-1) {
      const circle = handle.querySelector('circle');
      gesture.original = raw([circle.cx.baseVal.value,circle.cy.baseVal.value]);
    }
    board.setPointerCapture(e.pointerId);
  };
  function pointer(e,final) {
    const g = gesture;
    if (!g || g.pointer!==e.pointerId) return;
    if (final) {
      gesture = null;
      scroll.removeAttribute('data-panning');
    }
    if (g.edit!==editing()) return;
    if (Math.hypot(g.x-e.clientX,g.y-e.clientY)>4) g.moved = true;
    if (!g.edit) {
      // Touch uses native momentum scrolling and pointercancel. Mouse drags
      // pan the frame, even when they begin over an interactive item.
      if (g.moved && e.pointerType==='mouse' && scroll.hasAttribute('data-pannable')) {
        if (!final) scroll.toggleAttribute('data-panning',true);
        scroll.scrollTo(g.left+g.x-e.clientX,g.top+g.y-e.clientY);
      } else if (final && !g.moved) inspect(g.hit,position(e));
    } else if (g.moved && g.vertex!==null) {
      const point = position(e);
      drag(g.vertex,g.vertex===-1?point.map((v,i)=>v-g.start[i]):point,final);
    } else if (final && !g.moved) tap(position(e),g.hit);
  }
  board.onpointermove = e => pointer(e,false);
  board.onpointerup = e => pointer(e,true);
  board.onpointercancel = board.onlostpointercapture = e => {
    if (gesture?.pointer!==e.pointerId) return;
    if (editing() && gesture.moved && gesture.vertex!==null) drag(gesture.vertex,gesture.vertex===-1?[0,0]:gesture.original,true);
    gesture = null;
    scroll.removeAttribute('data-panning');
  };
  board.onkeydown = e => {
    const hit = e.target.closest('[data-hit]');
    if (e.key==='Enter' || e.key===' ') {
      e.preventDefault();
      const box = hit?.getBBox();
      const point = raw(cursor || (box?[box.x+box.width/2,box.y+box.height/2]:[W/2,H/2]));
      if (editing()) tap(point,cursor?null:hit?.dataset);
      else inspect(hit?.dataset,point);
      return;
    }
    const dir = {ArrowUp:[0,-1],ArrowDown:[0,1],ArrowLeft:[-1,0],ArrowRight:[1,0]}[e.key];
    if (!dir) return;
    if (!editing()) {
      if (scroll.hasAttribute('data-pannable')) {
        e.preventDefault();
        const step = e.shiftKey?160:48;
        scroll.scrollBy(dir[0]*step,dir[1]*step);
      }
      return;
    }
    e.preventDefault();
    const pitch = e.shiftKey?1:20;
    cursor = (cursor || [W/2,H/2]).map((v,i)=>clamp(v+dir[i]*pitch,0,i?H:W));
    showCursor();
    cross.scrollIntoView({block:'nearest',inline:'nearest'});
  };
  board.onfocusout = () => { cursor=null; showCursor(); };
  return {paint,size,focus};
};
