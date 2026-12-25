<section class="stack solo garden-page">
<h1><?= e($title) ?></h1>
<p><?= e($first?L('سمّ حديقتك وحدّد موقعها. ستبقى النباتات والمخططات الحالية فيها.',
    'Name your garden and choose its location. Any existing plants and plans will stay here.'):
    L('اختر موقعاً لهذه الحديقة. لها خريطتها ونباتاتها ومهامها وشبكة الري الخاصة بها.',
    'Choose a location for this garden. It will have its own map, plants, tasks and irrigation network.')) ?></p>
<?php if ($error): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif; ?>
<form class="card form" method="post" action="<?= e(url('/garden/new')) ?>">
<?= csrf_field() ?>
<?php garden_input(L('اسم الحديقة','Garden name'),'name',$profile,120,'text',true); ?>
<?= view('location_picker',['place'=>$place,'garden'=>true,'mustLocate'=>true]) ?>
<?php garden_input(L('الارتفاع إن عُرف (م)','Elevation, if known (m)'),'elevation',$profile,40); ?>
<div class="cta"><button class="btn"><?= icon('check').e($first?L('حفظ الحديقة','Save garden'):L('إنشاء الحديقة','Create garden')) ?></button>
<a class="link" href="<?= e(url('/garden')) ?>"><?= e(t('cancel')) ?></a></div>
</form>
</section>
