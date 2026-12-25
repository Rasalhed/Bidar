<div class="solo stack">
<div class="pagehead"><h1><?= e(L('تعديل الولايات وبيانات التواصل','Edit wilayats and contact details')) ?></h1><p dir="auto"><?= e($listing['title']) ?></p></div>
<form method="post" class="form" action="<?= e(url('/my-listings?areas='.$listing['id'])) ?>">
<?= csrf_field() ?><input type="hidden" name="act" value="areas"><input type="hidden" name="id" value="<?= (int)$listing['id'] ?>">
<?= view('listing_contact_fields',compact('contact','err')) ?>
<?= view('market_areas',compact('areas','err')) ?>
<div class="actions"><button class="btn" type="submit"><?= e(t('save')) ?></button>
<a class="btn ghost" href="<?= e(url('/my-listings')) ?>"><?= e(t('cancel')) ?></a></div>
</form></div>
