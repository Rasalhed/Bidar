<?php
$founding = $level!=='' && pref($account,'founding_expert')==='1';
$record = json_decode(pref($account,'expert_panel_review'),true);
?>
<label><?= e(t('adm_expert_level')) ?>
<select name="expert_level" <?= $application?'required':'' ?>>
<option value=""><?= e($application ? L('اختر مستوى الخبير.', 'Choose an expert level.') : L('بدون صلاحيات خبير','No expert access')) ?></option>
<option value="field" <?= $level==='field'?'selected':'' ?>><?= e(expert_level_name('field').' · '.L('نتائج عملية موثّقة','Verified practical results')) ?></option>
<option value="certified" <?= $level==='certified'?'selected':'' ?>><?= e(expert_level_name('certified').' · '.L('مؤهلات موثّقة','Verified credentials')) ?></option>
</select></label>
<?php if (($record['level']??null)===$level): ?>
<p class="hint"><?= e(L('آخر مراجعة للجنة','Last panel review').' · '.fmt_date((int)$record['at'])) ?> · <?= e(t('admin')) ?> #<?= (int)$record['admin'] ?></p>
<?php endif; ?>
<label><?= e(L('أؤكد أن اللجنة التالية تحقّقت من أدلّة المستوى المختار','I confirm that this panel verified the evidence for the selected level')) ?>
<select name="panel_agronomists" <?= $application?'required':'' ?>>
<option value=""><?= e($application ? L('اختر اللجنة','Select the panel') : L('بدون مراجعة جديدة','No new review')) ?></option>
<option value="2"><?= e(L('عضو من الفريق المؤسس ومختصّان زراعيان متطوعان','One founding team member and two volunteer agronomists')) ?></option>
<option value="3"><?= e(L('عضو من الفريق المؤسس وثلاثة مختصين زراعيين متطوعين','One founding team member and three volunteer agronomists')) ?></option>
</select>
<?php if (!$application): ?><span class="hint"><?= e(L('تُلزم مراجعة اللجنة عند منح مستوى خبير أو تغييره.', 'A panel review is required to grant or change an expert level.')) ?></span><?php endif; ?>
</label>
<?php if (!$application || !$founding): ?>
<label class="check"><input type="checkbox" name="founding_expert" value="1" <?= $founding?'checked':'' ?>>
<span><?= e(L('خبير مؤسس','Founding expert')) ?></span></label>
<?php endif; ?>
