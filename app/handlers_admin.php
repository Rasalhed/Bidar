<?php
declare(strict_types=1);

function target_url(string $type, int $id): string
{
    if ($type === 'q') return url('/questions/' . $id);
    if ($type === 'l') return url('/market/' . $id);
    $a = one('SELECT question_id FROM answers WHERE id = ?', [$id]);
    return $a ? url('/questions/' . $a['question_id'] . '#a' . $id) : url('/');
}

/** The reported words, so an admin can decide without opening another page. */
function reported_text(string $type, int $id): string
{
    $r = match ($type) { 'q' => one('SELECT title, body FROM questions WHERE id = ?', [$id]), 'l' => one('SELECT title, description AS body FROM listings WHERE id = ?', [$id]), default => one('SELECT body FROM answers WHERE id = ?', [$id]) };
    return $r ? trim(($r['title'] ?? '') . ' — ' . $r['body'], ' —') : L('حُذف المحتوى', 'The content was deleted');
}

function h_admin(): void
{
    $me = require_admin();
    $tab = qs('tab', post('tab_') ?: 'reports'); // opens on work that is waiting
    if (isset(admin_extra_tabs()[$tab])) { admin_extra($tab, $me); return; }
    if (is_post()) {
        csrf_check();
        $act = post('act'); $id = (int)post('id');
        switch ($act) {
            case 'resolve': q('UPDATE reports SET resolved = 1 WHERE id = ?', [$id]); break;
            case 'hide': case 'show':
                $st = $act === 'hide' ? 'hidden' : (post('type') === 'l' ? 'active' : 'visible');
                $tbl = ['q' => 'questions', 'a' => 'answers', 'l' => 'listings'][post('type')] ?? null;
                if ($tbl) q("UPDATE $tbl SET status = ? WHERE id = ?", [$st, $id]);
                if (post('type') === 'a') q('UPDATE questions SET answers_count = (SELECT COUNT(*) FROM answers WHERE question_id = questions.id AND status = \'visible\') WHERE id = (SELECT question_id FROM answers WHERE id = ?)', [$id]);
                if (post('report')) q('UPDATE reports SET resolved = 1 WHERE id = ?', [(int)post('report')]);
                break;
            case 'approve': q("UPDATE listings SET status = 'active' WHERE id = ? AND status = 'pending'", [$id]); break;
            case 'reject': q("UPDATE listings SET status = 'hidden' WHERE id = ? AND status = 'pending'", [$id]); break;
            case 'user':
                $lvl = post('expert_level'); if (!isset(expert_levels()[$lvl])) $lvl = '';
                q('UPDATE users SET expert_level = ?, seller_verified = ?, shop_name = ? WHERE id = ?', [$lvl, post('seller_verified') === '1' ? 1 : 0, clip(post('shop_name'), 120), $id]);
                break;
            case 'ban': if ($id !== (int)$me['id']) q('UPDATE users SET banned = 1 WHERE id = ? AND is_admin = 0', [$id]); break;
            case 'unban': q('UPDATE users SET banned = 0 WHERE id = ?', [$id]); break;
            case 'guide':
                $slug = slugify(post('slug')); $topic = post('topic');
                if ($slug === '' || !isset(guide_topics()[$topic]) || (post('title_ar') === '' && post('title_en') === '')) { flash('err', t('err_guide')); break; }
                $author = (int)post('author_id') ?: (int)$me['id'];
                $f = [$topic, clip(post('title_ar'), 200), clip(post('title_en'), 200), (string)($_POST['body_ar'] ?? ''), (string)($_POST['body_en'] ?? ''), $author, post('published') === '1' ? 1 : 0];
                if ($id) q('UPDATE guides SET topic=?, title_ar=?, title_en=?, body_ar=?, body_en=?, author_id=?, published=? WHERE id=?', [...$f, $id]);
                else {
                    if (one('SELECT id FROM guides WHERE slug = ?', [$slug])) { flash('err', t('err_slug')); break; }
                    q('INSERT INTO guides (slug, topic, title_ar, title_en, body_ar, body_en, author_id, published, created_at) VALUES (?,?,?,?,?,?,?,?,?)', [$slug, ...$f, now()]);
                }
                flash('ok', t('saved'));
                break;
            case 'guide_delete': q('DELETE FROM guides WHERE id = ?', [$id]); break;
        }
        redirect('/admin?tab=' . urlencode($tab));
    }
    ob_start(); echo admin_nav($tab);

    if ($tab === 'reports') {
        $rows = all('SELECT r.*, u.name AS uname FROM reports r JOIN users u ON u.id = r.user_id WHERE r.resolved = 0 ORDER BY r.id DESC LIMIT 100');
        if (!$rows) echo '<div class="card center"><p>' . e(t('none_yet')) . '</p></div>';
        foreach ($rows as $r) { ?>
<div class="card"><a href="<?= e(target_url($r['target_type'], (int)$r['target_id'])) ?>"><?= e(['q' => t('adm_question'), 'a' => t('adm_answer'), 'l' => t('adm_listing')][$r['target_type']] ?? '') ?> #<?= (int)$r['target_id'] ?></a>
<blockquote class="prose" dir="auto"><?= e(clip(reported_text($r['target_type'], (int)$r['target_id']), 400)) ?></blockquote>
<p class="small"><strong><?= e($r['reason']) ?></strong> · <?= e($r['uname']) ?> · <?= e(ago((int)$r['created_at'])) ?></p>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['target_id'] ?>"><input type="hidden" name="type" value="<?= e($r['target_type']) ?>"><input type="hidden" name="report" value="<?= (int)$r['id'] ?>"><button class="btn small danger" name="act" value="hide" data-confirm="<?= e(L('إخفاء هذا المحتوى عن الجميع؟', 'Hide this from everyone?')) ?>"><?= e(t('adm_hide')) ?></button></form>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" name="act" value="resolve"><?= e(t('adm_dismiss')) ?></button></form></div>
<?php }
    } elseif ($tab === 'listings') {
        $rows = all("SELECT l.*, u.name AS uname, u.seller_verified, u.shop_name FROM listings l JOIN users u ON u.id = l.user_id WHERE l.status = 'pending' ORDER BY l.id");
        if (!$rows) echo '<div class="card center"><p>' . e(t('none_yet')) . '</p></div>';
        foreach ($rows as $r) { ?>
<div class="card"><a href="<?= e(url('/market/' . $r['id'])) ?>"><strong><?= e($r['title']) ?></strong></a> <span class="muted small"><?= e($r['uname']) ?> · <?= e($r['shop_name']) ?> <?= e($r['seller_verified'] ? L('بائع موثّق', 'verified seller') : L('غير موثّق', 'not verified')) ?></span>
<p dir="auto"><?= e(clip((string)$r['description'], 300)) ?></p><p class="small"><?= e(t('f_ministry_reg')) ?>: <span dir="ltr"><?= e($r['ministry_reg']) ?></span></p><?= gallery('l', (int)$r['id']) ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small" name="act" value="approve"><?= e(t('adm_approve')) ?></button> <button class="btn small danger" name="act" value="reject" data-confirm="<?= e(L('رفض هذا الإعلان؟', 'Reject this listing?')) ?>"><?= e(t('adm_reject')) ?></button></form></div>
<?php }
    } elseif ($tab === 'users') {
        $s = qs('s');
        $rows = $s !== '' ? all('SELECT * FROM users WHERE email LIKE ? OR name LIKE ? ORDER BY id DESC LIMIT 50', ['%' . $s . '%', '%' . $s . '%']) : all('SELECT * FROM users ORDER BY id DESC LIMIT 50');
        ?><form class="filters" method="get"><input type="hidden" name="tab" value="users"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(t('search')) ?>" aria-label="<?= e(L('ابحث بالاسم أو البريد', 'Search by name or email')) ?>"><button class="btn small"><?= e(t('filter')) ?></button></form>
<?php foreach ($rows as $r) { ?>
<div class="card"><strong><?= e($r['name']) ?></strong> <span class="muted small" dir="ltr"><?= e($r['email']) ?><?= $r['phone'] !== '' ? ' · +' . e($r['phone']) : '' ?></span> <?= $r['banned'] ? '<span class="badge sand">banned</span>' : '' ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="user"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<div class="row2"><label><?= e(t('adm_expert_level')) ?><select name="expert_level"><option value="">—</option><?= opts(expert_levels(), $r['expert_level']) ?></select></label>
<label><?= e(t('adm_shop_name')) ?><input name="shop_name" value="<?= e($r['shop_name']) ?>"></label></div>
<label class="check"><input type="checkbox" name="seller_verified" value="1" <?= $r['seller_verified'] ? 'checked' : '' ?>> <span><?= e(t('adm_seller_verified')) ?></span></label>
<button class="btn small"><?= e(t('save')) ?></button></form>
<?php if (!$r['is_admin']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small <?= $r['banned'] ? 'ghost' : 'danger' ?>" name="act" value="<?= $r['banned'] ? 'unban' : 'ban' ?>"<?= $r['banned'] ? '' : ' data-confirm="' . e(sprintf(L('حظر %s؟ لن يستطيع الدخول.', 'Ban %s? They will not be able to log in.'), $r['name'])) . '"' ?>><?= e($r['banned'] ? t('adm_unban') : t('adm_ban')) ?></button></form><?php endif; ?></div>
<?php }
    } elseif ($tab === 'guides') {
        $edit = (int)qs('edit');
        $g = $edit ? one('SELECT * FROM guides WHERE id = ?', [$edit]) : null;
        $g = $g ?: ['id' => 0, 'slug' => '', 'topic' => 'pests', 'title_ar' => '', 'title_en' => '', 'body_ar' => '', 'body_en' => '', 'author_id' => $me['id'], 'published' => 0];
        $experts = all("SELECT id, name FROM users WHERE expert_level <> '' OR is_admin = 1 ORDER BY name");
        ?><div class="card"><h2><?= e($g['id'] ? t('adm_edit_guide') : t('adm_new_guide')) ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="guide"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
<div class="row2"><label>slug (a-z, 0-9, -)<input name="slug" value="<?= e($g['slug']) ?>" <?= $g['id'] ? 'readonly' : '' ?> dir="ltr" required></label>
<label><?= e(t('adm_topic')) ?><select name="topic"><?= opts(guide_topics(), $g['topic']) ?></select></label></div>
<label><?= e(t('adm_title_ar')) ?><input name="title_ar" value="<?= e($g['title_ar']) ?>"></label>
<label><?= e(t('adm_title_en')) ?><input name="title_en" value="<?= e($g['title_en']) ?>" dir="ltr"></label>
<label><?= e(t('adm_body_ar')) ?><textarea name="body_ar" rows="8"><?= e((string)$g['body_ar']) ?></textarea></label>
<label><?= e(t('adm_body_en')) ?><textarea name="body_en" rows="8" dir="ltr"><?= e((string)$g['body_en']) ?></textarea></label>
<label><?= e(t('adm_author')) ?><select name="author_id"><?php foreach ($experts as $x): ?><option value="<?= (int)$x['id'] ?>" <?= (int)$g['author_id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></label>
<label class="check"><input type="checkbox" name="published" value="1" <?= $g['published'] ? 'checked' : '' ?>> <span><?= e(t('adm_published')) ?></span></label>
<div class="notice"><?= e(t('adm_guide_rule')) ?></div><button class="btn"><?= e(t('save')) ?></button></form></div>
<ul class="rows card"><?php foreach (all('SELECT id, slug, title_ar, title_en, published FROM guides ORDER BY id DESC') as $r): ?>
<li><a href="<?= e(url('/admin?tab=guides&edit=' . $r['id'])) ?>"><?= e($r['title_ar'] ?: $r['title_en']) ?></a> <span class="badge <?= $r['published'] ? 'ok' : 'sand' ?>"><?= e($r['published'] ? t('adm_published') : t('adm_draft')) ?></span>
<form method="post" class="inline" data-confirm="<?= e(t('confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="link danger" name="act" value="guide_delete"><?= e(t('delete')) ?></button></form></li><?php endforeach; ?></ul>
<?php
    } else { // content
        $qs = all('SELECT id, title, status FROM questions ORDER BY id DESC LIMIT 30');
        $ls = all('SELECT id, title, status FROM listings ORDER BY id DESC LIMIT 30');
        ?><div class="grid2"><div class="card"><h2><?= e(t('nav_questions')) ?></h2><ul class="rows"><?php foreach ($qs as $r): ?>
<li><a href="<?= e(url('/questions/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="type" value="q"><button class="link" name="act" value="<?= $r['status'] === 'visible' ? 'hide' : 'show' ?>"><?= e($r['status'] === 'visible' ? t('adm_hide') : t('adm_show')) ?></button></form></li><?php endforeach; ?></ul></div>
<div class="card"><h2><?= e(t('nav_market')) ?></h2><ul class="rows"><?php foreach ($ls as $r): ?>
<li><a href="<?= e(url('/market/' . $r['id'])) ?>"><?= e($r['title']) ?></a> <span class="muted small"><?= e($r['status']) ?></span> <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="type" value="l"><button class="link" name="act" value="<?= $r['status'] === 'hidden' ? 'show' : 'hide' ?>"><?= e($r['status'] === 'hidden' ? t('adm_show') : t('adm_hide')) ?></button></form></li><?php endforeach; ?></ul></div></div>
<?php }
    page(t('admin'), ob_get_clean(), ['noindex' => true]);
}
