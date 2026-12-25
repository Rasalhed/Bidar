<label><?= e(L('رقم السجل التجاري','Commercial registration number')) ?>
<input type="text" inputmode="numeric" name="cr_number" dir="ltr" autocomplete="off" required minlength="4" maxlength="10"
    pattern="[0-9٠-٩۰-۹০-৯०-९]{4,10}" value="<?= e($number) ?>">
<span class="hint"><?= e(L('من ٤ إلى ١٠ أرقام كما تظهر في الشهادة.', 'Enter 4 to 10 digits as shown on the certificate.')) ?></span></label>
<label><?= e(L('شهادة السجل التجاري','Commercial registration certificate')) ?>
<input type="file" name="cr_certificate" accept="application/pdf,image/jpeg,image/png" required>
<span class="hint"><?= e(seller_document_error()) ?></span></label>
<p class="muted small"><?= e(L('يظهر اسم البائع المسجّل ورقم السجل التجاري في إعلاناتك بعد الموافقة. تطّلع الإدارة وحدها على المرفقات وتُحذف بعد المراجعة.',
    'Your registered name and CR number will appear on your listings after approval. Only admins can access attachments, which are deleted after review.')) ?></p>
