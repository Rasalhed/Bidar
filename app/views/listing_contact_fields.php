<fieldset class="form" aria-describedby="listing-public-hint">
    <legend><?= e(L('بيانات التواصل العامة (اختيارية)','Public contact details (optional)')) ?></legend>
    <p class="hint" id="listing-public-hint"><?= e(L('كل ما تضيفه هنا يظهر لجميع زوّار الإعلان. اترك أي حقل فارغاً إذا لم ترغب في نشره.',
        'Anyone viewing this listing can see what you enter here. Leave any field blank to keep it private.')) ?></p>
    <label><?= e(L('الموقع الإلكتروني','Website')) ?>
        <input name="website"<?= fattr('website',$err) ?> inputmode="url" data-no-draft autocomplete="off" autocapitalize="none" spellcheck="false" dir="ltr"
               placeholder="https://example.com" maxlength="500" value="<?= e($contact['website']??'') ?>">
        <?= ferr('website',$err) ?>
    </label>
    <div class="row2">
        <label><?= e(L('الهاتف','Phone')) ?>
            <input name="contact_phone"<?= fattr('contact_phone',$err) ?> type="tel" data-no-draft autocomplete="off" dir="ltr" maxlength="32"
                   placeholder="+968" value="<?= e($contact['contact_phone']??'') ?>">
            <?= ferr('contact_phone',$err) ?>
        </label>
        <label><?= e(t('f_email')) ?>
            <input name="contact_email"<?= fattr('contact_email',$err) ?> type="email" data-no-draft autocomplete="off" dir="ltr" maxlength="254"
                   placeholder="shop@example.com" value="<?= e($contact['contact_email']??'') ?>">
            <?= ferr('contact_email',$err) ?>
        </label>
    </div>
</fieldset>
