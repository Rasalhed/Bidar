<?php
$draft=json_decode($pending['draft'],true,16,JSON_THROW_ON_ERROR);
$unmapped=all('SELECT p.* FROM garden_plants p LEFT JOIN garden_map m ON m.plant_id=p.id AND m.user_id=p.user_id WHERE p.user_id=? AND m.plant_id IS NULL ORDER BY p.id',[$uid]);
$occupied=[];
foreach(array_merge(garden_landmarks($uid),all('SELECT x,y FROM garden_map WHERE user_id=?',[$uid])) as $r) {
    $occupied[chat_cell((int)$r['x'],(int)$r['y'])]=true;
}
$labels=[];
foreach($draft as $n=>$item) $labels[chat_cell($item['x'],$item['y'])][]=$n+1;
?>
<form class="map-review card form" id="map-review" action="<?= e($chatUrl) ?>" method="post" data-chat-post>
<?php garden_hidden('apply',['turn'=>$pending['id']]); ?>
<h2><?= e(L('راجع خريطة المزرعة','Review your farm map')) ?></h2>
<p><?= e(L('المواقع تقريبية على شبكة 12 × 8. تمثل كل علامة نبتة أو مجموعة أو معلماً. راجع الخانات والأعداد قبل الحفظ.','Positions are approximate on a 12 × 8 grid. Each marker represents a plant, group or landmark. Check cells and counts before saving.')) ?></p>
<div class="draft-grid" dir="ltr" aria-hidden="true">
<span class="axis"></span><?php foreach(range('A','L') as $column): ?><span class="axis"><?= $column ?></span><?php endforeach; ?>
<?php for($y=1;$y<=8;$y++): ?><span class="axis"><?= $y ?></span><?php for($x=1;$x<=12;$x++): $cell=chat_cell($x,$y); $taken=isset($occupied[$cell]); $hits=$labels[$cell]??[]; ?>
<span data-cell="<?= $cell ?>" data-taken="<?= (int)$taken ?>" class="<?= $taken?'taken ':'' ?><?= $hits?'marker':'' ?>"><?= e($taken?'×':($hits[0]??'')) ?></span>
<?php endfor; endfor; ?>
</div>
<p class="muted small"><?= e(L('تشير × إلى خانة مشغولة والإطار المتقطع إلى موقع غير محدد. اترك العدد فارغاً إذا لم تعرفه.','× means occupied. Dashed markers are unselected. Leave unknown counts blank.')) ?></p>
<?php foreach($draft as $n=>$item): $cell=chat_cell($item['x'],$item['y']); $name='items['.$n.']'; ?>
<fieldset class="draft-item" data-marker="<?= $n+1 ?>">
<legend class="sr"><?= e(L('الموقع','Position').' '.($n+1)) ?></legend>
<div class="draft-head"><label class="check"><input type="checkbox" name="<?= $name ?>[use]" value="1" data-use <?= $item['uncertain']?'':'checked' ?>>
<bdi><?= $n+1 ?> · <?= e($item['label']) ?></bdi></label>
<?php if($item['uncertain']): ?><span class="badge warn"><?= e(L('تأكّد أولاً','Check first')) ?></span><?php endif; ?></div>
<div class="draft-fields">
<label><?= e(L('الخانة','Cell')) ?><select dir="ltr" name="<?= $name ?>[cell]" data-position>
<?php for($y=1;$y<=8;$y++): for($x=1;$x<=12;$x++): $at=chat_cell($x,$y); ?>
<option value="<?= $at ?>" <?= $at===$cell?'selected':'' ?>><?= $at ?><?= isset($occupied[$at])?' ×':'' ?></option>
<?php endfor; endfor; ?>
</select></label>
<label><?= e(L('النوع','Type')) ?><select name="<?= $name ?>[kind]" data-kind>
<?php foreach(chat_kinds() as $k=>$v): ?><option value="<?= e($k) ?>" <?= $item['kind']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?>
</select></label>
<label class="wide" data-new><?= e(L('الاسم','Name')) ?><input name="<?= $name ?>[label]" maxlength="80" dir="auto" value="<?= e($item['label']) ?>"></label>
<?php if($unmapped): ?><label class="wide" data-existing><?= e(L('ربط بالسجل','Inventory link')) ?><select name="<?= $name ?>[plant]" data-plant>
<option value="0"><?= e(L('أضف إلى السجل كنبتة جديدة','Add new inventory record')) ?></option>
<?php foreach($unmapped as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['plant_ref'].' · '.plant_name($p)) ?></option><?php endforeach; ?>
</select></label><?php endif; ?>
<label data-crop><?= e(L('المحصول','Crop')) ?><select name="<?= $name ?>[crop]"><option value="">—</option>
<?php foreach(crops() as $k=>$v): ?><option value="<?= e($k) ?>" <?= $item['crop']===$k?'selected':'' ?>><?= e(crop_name($k)) ?></option><?php endforeach; ?>
</select></label>
<label data-crop><?= e(L('العدد','Count')) ?><input type="number" min="0" max="100000" name="<?= $name ?>[qty]" value="<?= $item['qty']?:'' ?>"></label>
</div></fieldset>
<?php endforeach; ?>
<label class="check"><input type="checkbox" name="reviewed" value="1" required><span><?= e(L('راجعت المواقع المحددة. أضف النباتات الجديدة إلى سجلي واترك صمامات الري دون ربط.','I reviewed the selected positions. Add new plants to my inventory and leave valves unassigned.')) ?></span></label>
<p class="chat-status" role="status" hidden></p>
<button class="btn" type="submit"><?= icon('check') ?><?= e(L('احفظ المواقع المختارة','Save selected positions')) ?></button>
</form>
