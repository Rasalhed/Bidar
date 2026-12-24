'use strict';
const gardenPlacement = document.querySelector('#garden-placement');
if (gardenPlacement) {
  const cells = document.querySelectorAll('.garden-grid button');
  for (const cell of cells) {
    cell.addEventListener('click', () => {
      for (const other of cells) other.setAttribute('aria-pressed', String(other === cell));
      const { x, y, plant, zone } = cell.dataset;
      const fields = gardenPlacement.elements;
      fields.x.value = x;
      fields.y.value = y;
      if (plant !== '0') {
        fields.plant_id.value = plant;
        fields.zone_id.value = zone;
      }
    });
  }
}
