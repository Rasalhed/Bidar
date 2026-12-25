<div class="stack solo">
<div class="pagehead"><h1><?= e(t('nav_guides')) ?></h1><p><?= e(t('guides_note')) ?></p></div>
<a class="link" href="<?= e(url('/expert-advice')) ?>"><?= icon('book').e(L('استشارة الخبراء','Expert Advice')) ?></a>
<a class="link" href="<?= e(url('/research')) ?>"><?= icon('book').e(L('مكتبة الأبحاث الزراعية','Agricultural research library')) ?></a>
<form class="sbox" method="get"><?= icon('search') ?><input name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في الأدلة', 'Search guides')) ?>" aria-label="<?= e(L('ابحث في الأدلة', 'Search guides')) ?>"><input type="hidden" name="topic" value="<?= e($topic) ?>"><button type="submit"><?= e(t('search')) ?></button></form>
<nav class="pills" aria-label="<?= e(L('المواضيع', 'Topics')) ?>"><a class="<?= $topic === '' ? 'on' : '' ?>" href="<?= e(url('/guides')) ?>"><?= e(t('all')) ?></a><?php foreach (guide_topics() as $k => $n): ?><a class="<?= $topic === $k ? 'on' : '' ?>" href="<?= e(url('/guides?topic=' . $k)) ?>"><?= e(L($n[0], $n[1])) ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><?= empty_state(t('guides_soon'), '/library', L('مكتبة الأمراض والآفات', 'Disease & pest library')) ?><?php else: ?><div class="lc"><?php foreach ($rows as $g): ?><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><span class="ico"><?= icon('book') ?></span><span class="grow"><b><?= guide_title_html($g) ?></b><span class="sub"><?= e(topic_name($g['topic'])) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div><?php endif; ?>
</div>
