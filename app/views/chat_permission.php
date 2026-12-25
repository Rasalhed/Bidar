<label class="check" data-chat-permission>
<input type="checkbox" name="chat_terms" value="1"<?= !empty($enabled)?' checked':'' ?>>
<span><?= e(L('أوافق على أن تعالج OpenAI رسائلي وسياق المحادثة والملفات والتسجيلات وبيانات الحديقة التي أختار مشاركتها لتقديم خدمة المحادثة، وقد تتم المعالجة خارج عُمان.',
    'I agree that OpenAI may process my messages, recent chat and any files, recordings or garden details I choose to share for AI chat, including outside Oman.')) ?>
<small><?= e(L('اختياري. يُحفظ اختيارك ويمكنك تغييره في حسابي.', 'Optional. Your choice is saved and can be changed in My Account.')) ?>
<a href="<?= e(url('/terms#ai')) ?>" target="_blank" rel="noopener"><?= e(t('terms')) ?></a></small></span>
</label>
