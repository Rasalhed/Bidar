<?php
declare(strict_types=1);

function delete_question(int $id): void
{
    foreach (all('SELECT id FROM answers WHERE question_id = ?', [$id]) as $a) delete_photos('a', (int)$a['id']);
    q('DELETE FROM answers WHERE question_id = ?', [$id]);
    delete_photos('q', $id);
    q('DELETE FROM questions WHERE id = ?', [$id]);
}

function question_card(array $r): string
{
    $thumb = one('SELECT path FROM photos WHERE owner_type = \'q\' AND owner_id = ? ORDER BY id LIMIT 1', [$r['id']]);
    ob_start(); ?>
<a class="qcard" href="<?= e(url('/questions/' . $r['id'])) ?>">
<?php if ($thumb): ?><img src="<?= e(photo_url($thumb['path'])) ?>" alt="" loading="lazy"><?php endif; ?>
<div><strong><?= e($r['title']) ?></strong>
<div class="muted small"><?= $r['crop'] ? e(crop_name($r['crop'])) . ' · ' : '' ?><?= $r['wilayat'] ? e(wilayat_name($r['wilayat'])) . ' · ' : '' ?><?= e(ago((int)$r['created_at'])) ?></div>
<div class="small"><?= e(sprintf(t('n_answers'), (int)$r['answers_count'])) ?></div></div></a>
<?php return ob_get_clean();
}

function h_questions(): void
{
    $crop = qs('crop'); $w = qs('w'); $s = qs('s'); $pg = page_no(); $per = 15;
    $where = ["status = 'visible'"]; $args = [];
    if (isset(crops()[$crop])) { $where[] = 'crop = ?'; $args[] = $crop; }
    if (isset(wilayats()[$w])) { $where[] = 'wilayat = ?'; $args[] = $w; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM questions WHERE $W", $args);
    $rows = all("SELECT * FROM questions WHERE $W ORDER BY last_activity DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
    ob_start(); ?>
<div class="head"><h1><?= e(t('nav_questions')) ?></h1><a class="btn" href="<?= e(url('/ask')) ?>"><?= e(t('ask_new')) ?></a></div>
<form class="filters" method="get"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(t('search')) ?>">
<select name="crop"><option value=""><?= e(t('all_crops')) ?></option><?= opts(crops(), $crop) ?></select>
<select name="w"><option value=""><?= e(t('all_wilayats')) ?></option><?= opts(wilayats(), $w) ?></select>
<button class="btn small" type="submit"><?= e(t('filter')) ?></button></form>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('no_questions')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($rows as $r) echo question_card($r); ?></div>
<?= pager($total, $pg, $per, url('/questions') . '?' . http_build_query(array_filter(['s' => $s, 'crop' => $crop, 'w' => $w]))) ?>
<?php page(t('nav_questions'), ob_get_clean());
}

function h_ask(): void
{
    $u = require_login();
    $err = []; $v = ['crop' => '', 'title' => '', 'body' => '', 'wilayat' => $u['wilayat']];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        if (!isset(crops()[$v['crop']])) $err[] = t('err_crop');
        if (mb_strlen($v['title']) < 5 || mb_strlen($v['title']) > 160) $err[] = t('err_title_len');
        if (mb_strlen($v['body']) < 10 || mb_strlen($v['body']) > 5000) $err[] = t('err_body_len');
        if (!isset(wilayats()[$v['wilayat']])) $v['wilayat'] = '';
        if (throttle_count('post:' . $u['id'], 3600) >= 15) $err[] = t('err_toomany');
        $photos = $err ? [] : save_photos('photos', 4, $err);
        if (!$err) {
            throttle_hit('post:' . $u['id']);
            $id = ins('INSERT INTO questions (user_id,crop,title,body,wilayat,created_at,last_activity) VALUES (?,?,?,?,?,?,?)',
                [$u['id'], $v['crop'], $v['title'], $v['body'], $v['wilayat'], now(), now()]);
            attach_photos('q', $id, $photos);
            flash('ok', t('q_posted'));
            redirect('/questions/' . $id);
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('ask_new')) ?></h1><?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<fieldset class="chips"><legend><?= e(t('f_crop')) ?></legend>
<?php foreach (crops() as $k => $n): ?><label class="chipopt"><input type="radio" name="crop" value="<?= e($k) ?>" <?= $v['crop'] === $k ? 'checked' : '' ?> required><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?></fieldset>
<label><?= e(t('f_q_title')) ?><input name="title" value="<?= e($v['title']) ?>" required maxlength="160"></label>
<label><?= e(t('f_q_body')) ?><textarea name="body" rows="6" required maxlength="5000"><?= e($v['body']) ?></textarea></label>
<label><?= e(t('f_photos')) ?><?= photo_input(4) ?></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><option value=""></option><?= opts(wilayats(), $v['wilayat']) ?></select></label>
<div class="notice"><?= e(t('no_doses_note')) ?></div>
<button class="btn" type="submit"><?= e(t('post_question')) ?></button></form></div>
<?php page(t('ask_new'), ob_get_clean(), ['noindex' => true]);
}

function h_question(int $id): void
{
    $r = one("SELECT q.*, u.name AS uname, u.expert_level, u.seller_verified FROM questions q JOIN users u ON u.id = q.user_id WHERE q.id = ?", [$id]);
    $me = current_user();
    if (!$r || ($r['status'] !== 'visible' && !($me && $me['is_admin']))) { not_found(); return; }
    $err = [];
    if (is_post()) {
        $me = require_login(); csrf_check();
        if (post('act') === 'answer') {
            $body = post('body');
            if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) $err[] = t('err_body_len');
            if (throttle_count('post:' . $me['id'], 3600) >= 30) $err[] = t('err_toomany');
            $photos = $err ? [] : save_photos('photos', 2, $err);
            if (!$err) {
                throttle_hit('post:' . $me['id']);
                $aid = ins('INSERT INTO answers (question_id,user_id,body,created_at) VALUES (?,?,?,?)', [$id, $me['id'], $body, now()]);
                attach_photos('a', $aid, $photos);
                q('UPDATE questions SET answers_count = answers_count + 1, last_activity = ? WHERE id = ?', [now(), $id]);
                flash('ok', t('a_posted'));
                redirect('/questions/' . $id . '#a' . $aid);
            }
        }
    }
    $ans = all("SELECT a.*, u.name AS uname, u.id AS uid, u.expert_level, u.seller_verified, u.expert_title FROM answers a JOIN users u ON u.id = a.user_id WHERE a.question_id = ? AND a.status = 'visible' ORDER BY (u.expert_level <> '') DESC, a.id", [$id]);
    ob_start(); ?>
<article class="card">
<h1><?= e($r['title']) ?></h1>
<div class="muted small"><?= e($r['uname']) ?><?= user_badge($r) ?> · <?= $r['crop'] ? e(crop_name($r['crop'])) . ' · ' : '' ?><?= $r['wilayat'] ? e(wilayat_name($r['wilayat'])) . ' · ' : '' ?><?= e(ago((int)$r['created_at'])) ?></div>
<?= nl2p($r['body']) ?><?= gallery('q', (int)$r['id']) ?>
<div class="actions"><?= report_link('q', (int)$r['id']) ?></div></article>
<h2><?= e(sprintf(t('n_answers'), count($ans))) ?></h2>
<?php foreach ($ans as $a): ?>
<div class="card answer <?= $a['expert_level'] !== '' ? 'expert' : '' ?>" id="a<?= (int)$a['id'] ?>">
<div class="small"><strong><?= $a['expert_level'] !== '' ? '<a href="' . e(url('/expert/' . $a['uid'])) . '">' . e($a['uname']) . '</a>' : e($a['uname']) ?></strong><?= user_badge($a) ?> <span class="muted"><?= e(ago((int)$a['created_at'])) ?></span></div>
<?= nl2p($a['body']) ?><?= gallery('a', (int)$a['id']) ?>
<div class="actions"><?= report_link('a', (int)$a['id']) ?></div></div>
<?php endforeach; ?>
<div class="card"><h2><?= e(t('your_answer')) ?></h2><?= errs($err) ?>
<?php if ($me): ?><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="answer">
<textarea name="body" rows="4" required maxlength="5000"></textarea>
<label><?= e(t('f_photos')) ?><?= photo_input(2) ?></label>
<div class="notice"><?= e(t('no_doses_note')) ?></div>
<button class="btn" type="submit"><?= e(t('post_answer')) ?></button></form>
<?php else: ?><p><a class="btn" href="<?= e(url('/login')) ?>"><?= e(t('login_to_answer')) ?></a></p><?php endif; ?></div>
<?php page($r['title'], ob_get_clean(), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['body']) ?? '', 150)]);
}

function report_link(string $type, int $id): string
{
    return '<a class="small muted" href="' . e(url('/report?t=' . $type . '&id=' . $id)) . '">' . e(t('report')) . '</a>';
}

function h_report(): void
{
    $u = require_login();
    $type = qs('t', post('t')); $id = (int)qs('id', post('id'));
    if (!in_array($type, ['q', 'a', 'l'], true) || $id < 1) { not_found(); return; }
    if (is_post()) {
        csrf_check();
        if (throttle_count('report:' . $u['id'], 3600) < 10) {
            throttle_hit('report:' . $u['id']);
            q('INSERT INTO reports (user_id,target_type,target_id,reason,created_at) VALUES (?,?,?,?,?)', [$u['id'], $type, $id, clip(post('reason'), 255), now()]);
        }
        flash('ok', t('report_thanks'));
        redirect('/');
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('report')) ?></h1>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<label><?= e(t('report_reason')) ?><select name="reason">
<?php foreach (['rep_dose', 'rep_politics', 'rep_scam', 'rep_abuse', 'rep_other'] as $k): ?><option value="<?= e(t($k)) ?>"><?= e(t($k)) ?></option><?php endforeach; ?></select></label>
<button class="btn" type="submit"><?= e(t('send')) ?></button></form></div>
<?php page(t('report'), ob_get_clean(), ['noindex' => true]);
}
