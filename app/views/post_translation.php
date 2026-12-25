<div class="post-reader" data-post-reader hidden
     data-url="<?= e(url('/post-translation')) ?>" data-csrf="<?= e(csrf_token()) ?>"
     data-working="<?= e(L('جارٍ ترجمة المشاركات…', 'Translating posts…')) ?>"
     data-ready="<?= e(L('ترجمة تلقائية', 'Automatic translation').' · '.site_languages()[lang()]) ?>"
     data-original="<?= e(L('النصوص الأصلية', 'Original text')) ?>"
     data-incomplete="<?= e(L('تعذّرت ترجمة بعض النصوص.', 'Some text could not be translated.')) ?>"
     data-show-original="<?= e(L('عرض الأصل', 'Show originals')) ?>"
     data-show-translation="<?= e(L('عرض الترجمة', 'Show translations')) ?>">
    <div><?= icon('world') ?><span role="status" aria-atomic="true"></span></div>
    <button type="button" class="link" data-post-retry hidden><?= e(L('حاول مجدداً','Try again')) ?></button>
    <button type="button" class="link" data-post-toggle hidden></button>
</div>
