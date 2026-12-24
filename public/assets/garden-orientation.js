// Rotate the display and keyboard axes together. Stored cell IDs never change.
window.BidarGridOrientation = (root, plan, cells) => {
  'use strict';
  const sides = ['top','right','bottom','left'];
  const from = sides.indexOf(plan.north), to = sides.indexOf(plan.viewNorth);
  if (from < 0 || to < 0 || from === to) return;

  const turns = (to - from + 4) % 4;
  const portrait = turns % 2 === 1;
  const [width,height] = portrait ? [8,12] : [12,8];
  const xy = cell => {
    const x = cell.charCodeAt(0)-65, y = +cell[1]-1;
    if (turns === 1) return [7-y,x];
    if (turns === 2) return [11-x,7-y];
    return [y,11-x];
  };
  const rows = Array.from({length:height}, () => []);
  for (const [cell,button] of cells) {
    const [x,y] = xy(cell);
    rows[y][x] = button;
    button.dataset.band = y % 2;
  }
  const cellAt = (x,y) => rows[y]?.[x]?.dataset.cell;
  const axis = (selector, count, label) => {
    root.querySelector(selector).replaceChildren(...Array.from({length:count}, (_,i) => {
      const item = document.createElement('span');
      item.textContent = label(i);
      return item;
    }));
  };
  axis('.gp-columns',width,x => cellAt(x,0)[portrait ? 1 : 0]);
  axis('.gp-rows',height,y => cellAt(0,y)[portrait ? 0 : 1]);
  if (portrait) root.querySelector('#gp-lattice').classList.add('gp-portrait');
  root.querySelector('#gp-lines').setAttribute('viewBox',`0 0 ${width*100} ${height*100}`);
  root.querySelector('#gp-field').append(...rows.flat());
  return {xy,cellAt};
};
