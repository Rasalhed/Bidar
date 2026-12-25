<div class="stack solo garden-page">
<header class="pagehead"><h1><?= e(L('حذف الحديقة','Delete garden')) ?></h1>
<?php if ($name): ?><h2 dir="auto"><?= e($name) ?></h2><?php endif; ?></header>
<?php if (!$summary): ?>
<section class="card stack">
<p><?= e(L('حديقتك فارغة بالفعل.', 'Your garden is already empty.')) ?></p>
<a class="btn" href="<?= e(url('/garden/import')) ?>"><?= icon('garden') ?><?= e(L('استيراد مخطط مزرعة','Import a farm plan')) ?></a>
</section>
<?php else: ?>
<section class="card stack">
<p><?= e(L('سيُحذف كل ما سجّلته في هذه الحديقة، بما في ذلك النباتات التي أضفتها يدوياً. إذا أردت إعادة الاستيراد، تأكد أولاً من أن الملف يعرض جميع نباتاتك في المعاينة.',
    'This permanently deletes the whole garden, including plants you added by hand. If you plan to re-import, check that your file previews all your plants first.')) ?></p>
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= e(L('معاينة ملف قبل الحذف','Preview a file before deleting')) ?> <?= icon('forward') ?></a>
<div class="garden-fields">
<?php foreach (['garden_plants'=>L('سجلات النباتات','Plant records'),'garden_harvests'=>harvest_title(),'garden_tasks'=>L('المهام','Tasks'),'garden_zones'=>L('مناطق الري','Irrigation zones')] as $table=>$label): ?>
<span class="badge sand"><?= e($label) ?> · <?= (int)($summary[$table][0]??0) ?></span>
<?php endforeach; ?>
</div>
<ul class="rows">
<li><?= e(L('ملف الحديقة والنباتات والخريطة والمعالم ومسودات المخططات', 'Garden profile, inventory, map, landmarks and draft maps')) ?></li>
<li><?= e(L('سجل العناية والمهام والبرامج والملاحظات والتحاليل وربط الطقس', 'Care history, tasks, programmes, observations, lab results and weather connection')) ?></li>
<li><?= e(L('شبكة الري والمقترحات والمناطق والجداول وقراءات الحساسات وربط الأجهزة', 'Irrigation network, proposals, zones, schedules, readings and device pairings')) ?></li>
</ul>
<?php if (isset($summary['garden_zones'])): ?><p class="notice"><?= e(L('يُلغى ربط الأجهزة ببيدار. تحقّق من وحدات التحكم محلياً، فالحذف لا يوقف الري الجاري أو الجداول المحفوظة على الجهاز.',
    'Bidar will disconnect paired devices. Check your controllers locally. Deletion cannot stop irrigation already running or schedules stored on a device.')) ?></p><?php endif; ?>
<?php if (!empty($secondary)): ?>
<p class="muted"><?= e(L('سيُحذف سجل المساعد لهذه الحديقة. سيبقى حسابك وحدائقك الأخرى ومنشوراتك وإعلاناتك ونتائج فحص النباتات.',
    'This garden’s chat history will be deleted. Your account, other gardens, community posts, listings and photo diagnoses will stay.')) ?></p>
<?php else: ?>
<p class="muted"><?= e(L('سيبقى حسابك ورسائل المساعد ومنشورات المجتمع والإعلانات ونتائج فحص النباتات.', 'Your account, chat messages, community posts, listings and photo diagnoses will stay.')) ?></p>
<?php endif; ?>
</section>
<form method="post" action="<?= e(url('/garden/delete')) ?>" class="card form">
<?php garden_hidden('delete_garden',['token'=>$token]); ?>
<label class="check"><input type="checkbox" name="confirm" value="1" required>
<span><?= e(L('أفهم أن حذف الحديقة نهائي ولا يمكن التراجع عنه.', 'I understand that deleting my garden cannot be undone.')) ?></span></label>
<div class="cta">
<button type="submit" class="btn danger"><?= icon('trash') ?><?= e(L('حذف الحديقة نهائياً','Permanently delete garden')) ?></button>
<a class="btn ghost" href="<?= e(url('/garden')) ?>"><?= e(L('إلغاء','Cancel')) ?></a>
</div>
<?php if (!empty($more)): ?>
<p class="hint"><?= e(L('لن تتأثر حدائقك الأخرى. ستنتقل إلى حديقة أخرى بعد الحذف.', 'Your other gardens will stay intact. Bidar will open another garden after deletion.')) ?></p>
<?php else: ?>
<p class="hint"><?= e(L('بعد الحذف ستنتقل مباشرة إلى صفحة الاستيراد.', 'After deletion, you’ll go straight to the import page.')) ?></p>
<?php endif; ?>
</form>
<?php endif; ?>
</div>
