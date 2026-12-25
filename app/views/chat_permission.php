<label class="check" data-chat-permission>
<input type="checkbox" name="chat_terms" value="1"<?= !empty($enabled)?' checked':'' ?>>
<span><?= e(L('أوافق على أن يرسل بيدار إلى شركائه في معالجة البيانات بالذكاء الاصطناعي رسائلي وسياق محادثتي الأخيرة وما أختار مشاركته من بيانات الحديقة والملفات والتسجيلات الصوتية لتقديم خدمة المحادثة. قد تتم المعالجة خارج عُمان.',
    'For AI chat, I agree to share my messages and recent conversation with Bidar’s AI processing partners. This includes any garden details, files or voice recordings I choose to share. Processing may take place outside Oman.')) ?>
<small><?= e(L('المحادثة بالذكاء الاصطناعي اختيارية. تكفي موافقتك مرة واحدة، ويمكنك سحبها من «حسابي».', 'AI chat is optional. You only need to agree once. You can withdraw permission in My Account.')) ?>
<a href="<?= e(url('/terms#ai')) ?>" target="_blank" rel="noopener"><?= e(t('terms')) ?></a></small></span>
</label>
