<div class="stack solo">
    <div class="pagehead">
        <h1><?= e(L('سجّل فعالية','Register an Event')) ?></h1>
        <p><?= e(L('تراجع إدارة بيدار طلبك قبل نشر الفعالية في المجتمع.', 'A Bidar admin will review your event before it appears in Community.')) ?></p>
    </div>
    <form class="card form event-form" action="<?= e(url('/events/new')) ?>" method="post">
        <?= csrf_field() ?><?= errs($err) ?>
        <label><?= e(L('اسم الفعالية','Event name')) ?>
            <input name="title"<?= fattr('title',$err) ?> dir="auto" value="<?= e($v['title']) ?>" required minlength="3" maxlength="200"><?= ferr('title',$err) ?>
        </label>
        <label><?= e(L('وصف الفعالية','Event description')) ?>
            <textarea name="body"<?= fattr('body',$err) ?> dir="auto" rows="4" minlength="10" maxlength="1500" required><?= e($v['body']) ?></textarea><?= ferr('body',$err) ?>
        </label>
        <label><?= e(L('المنظّم أو الجهة المنظّمة','Organiser or organisation')) ?>
            <input name="organiser"<?= fattr('organiser',$err) ?> dir="auto" value="<?= e($v['organiser']) ?>" autocomplete="organization" required minlength="2" maxlength="120"><?= ferr('organiser',$err) ?>
        </label>
        <label><?= e(L('مكان الفعالية أو المنصة الإلكترونية','Venue or online platform')) ?>
            <input name="place"<?= fattr('place',$err) ?> dir="auto" value="<?= e($v['place']) ?>" required minlength="2" maxlength="160"><?= ferr('place',$err) ?>
        </label>
        <div class="row2">
            <label><?= e(L('تاريخ البدء','Start date')) ?>
                <input name="date"<?= fattr('date',$err) ?> type="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>" required><?= ferr('date',$err) ?>
            </label>
            <label><?= e(L('وقت البدء بتوقيت عُمان (اختياري)','Start time in Oman (optional)')) ?>
                <input name="time"<?= fattr('time',$err) ?> type="time" value="<?= e($v['time']) ?>"><?= ferr('time',$err) ?>
            </label>
            <label><?= e(L('تاريخ الانتهاء (اختياري)','End date (optional)')) ?>
                <input name="end_date"<?= fattr('end_date',$err) ?> type="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['end_date']) ?>"><?= ferr('end_date',$err) ?>
            </label>
        </div>
        <label><?= e(L('موقع المنظّم (اختياري)','Organiser website (optional)')) ?>
            <input name="website"<?= fattr('website',$err) ?> type="url" dir="ltr" placeholder="https://" value="<?= e($v['website']) ?>" maxlength="1000"><?= ferr('website',$err) ?>
        </label>
        <label><?= e(L('رابط التسجيل الخارجي (اختياري)','External registration link (optional)')) ?>
            <input name="registration_url"<?= fattr('registration_url',$err) ?> type="url" dir="ltr" placeholder="https://" value="<?= e($v['registration_url']) ?>" maxlength="1000"><?= ferr('registration_url',$err) ?>
            <span class="hint"><?= e(L('اتركه فارغاً ليتسنى للأعضاء التسجيل في بيدار. ستظهر لك أسماء المسجّلين وعناوين بريدهم الإلكتروني.', 'Leave this blank to take registrations on Bidar. You will see the names and email addresses of members who register.')) ?></span>
        </label>
        <?= post_translation_notice() ?>
        <div class="cta">
            <button class="btn" type="submit"><?= e(L('أرسل الطلب للمراجعة','Submit for review')) ?></button>
            <a class="btn ghost" href="<?= e(url('/events')) ?>"><?= e(L('إلغاء','Cancel')) ?></a>
        </div>
    </form>
</div>
