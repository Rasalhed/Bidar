// The same buttons and cell codes serve both views. Only their visual positions change.
window.BidarGridPlot = (root, cells, redraw, enterPlan) => {
  'use strict';
  const plot = root.querySelector('#gp-plot');
  if (!plot) return;
  const field = root.querySelector('#gp-field'), lattice = root.querySelector('#gp-lattice');
  const views = root.querySelector('#gp-views'), lines = root.querySelector('#gp-lines');
  const order = [...field.querySelectorAll('[data-cell]')], box = lines.getAttribute('viewBox');
  const slots = new Map([...plot.querySelectorAll('[data-slot]')].map(s => [s.dataset.slot,s]));
  if (!slots.size || [...slots.keys()].some(cell=>!cells.has(cell))) return;

  let active = false;
  const points = new Map();
  function switchView(usePlan) {
    active = usePlan;
    for (const b of views.querySelectorAll('button')) b.setAttribute('aria-pressed',String((b.dataset.view==='plan') === active));
    plot.hidden = !active;
    lattice.classList.toggle('in-plan',active);
    if (active) {
      for (const [cell,slot] of slots) slot.append(cells.get(cell));
    } else {
      field.append(...order);
      lines.setAttribute('viewBox',box);
    }
  }

  // Measure once after layout, including on fit, font load and viewport changes.
  // The SVG shares the field's origin, so horizontal scrolling needs no adjustment.
  function measure() {
    root.querySelector('#gp-fit').hidden = active && root.querySelector('#gp-scroll').clientWidth>=704;
    if (!active) return;
    const frame = field.getBoundingClientRect();
    if (!frame.width || !frame.height) return;
    lines.setAttribute('viewBox','0 0 ' + frame.width + ' ' + frame.height);
    for (const cell of slots.keys()) {
      const r = cells.get(cell).getBoundingClientRect();
      points.set(cell,{x:r.left-frame.left+r.width/2,y:r.top-frame.top+r.height/2,
        width:r.width,height:r.height});
    }
  }

  // Horizontal arrows follow one planting line. Vertical arrows choose the
  // closest slot on the next line, even where two lines have different widths.
  function next(cell,dx,dy) {
    const p = points.get(cell);
    let best, score = Infinity;
    for (const [key,q] of points) {
      const x = q.x-p.x, y = q.y-p.y;
      if (dx && (dx*x<=0 || Math.abs(y)>=Math.max(p.height,q.height)/2)) continue;
      if (dy && dy*y<Math.max(p.height,q.height)/2) continue;
      const distance = dx ? Math.abs(x)*10000+Math.abs(y) : Math.abs(y)*10000+Math.abs(x);
      if (distance<score) { score = distance; best = key; }
    }
    return best;
  }

  function nearby(cell,other) {
    const p = points.get(cell), q = points.get(other);
    if (!p || !q || cell===other) return false;
    return Math.abs(p.x-q.x)<=(p.width+q.width)/2+10 && Math.abs(p.y-q.y)<=(p.height+q.height)/2+10;
  }
  views.hidden = false;
  for (const b of views.querySelectorAll('button')) b.onclick = () => {
    const usePlan = b.dataset.view==='plan';
    if (usePlan===active || (usePlan && !enterPlan())) return;
    switchView(usePlan);
    redraw();
  };
  root.querySelector('#gp-outside').onclick = () => { switchView(false); redraw(); };
  switchView(plot.dataset.initial==='plan');
  if (window.ResizeObserver) {
    const observer = new ResizeObserver(()=>{ if (active && !root.hidden) redraw(); });
    observer.observe(field);
    observer.observe(root.querySelector('#gp-scroll'));
  } else window.addEventListener('resize',()=>{ if (active) redraw(); });
  return {
    get active() { return active; },
    first:plot.querySelector('[data-position]')?.dataset.slot,
    ref:cell=>slots.get(cell)?.dataset.position,
    center:cell=>[points.get(cell).x,points.get(cell).y],
    showGrid:()=>switchView(false), measure, next, nearby
  };
};
