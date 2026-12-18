<?php
declare(strict_types=1);

function delete_question(int $id): void
{
    foreach (all('SELECT id FROM answers WHERE question_id = ?', [$id]) as $a) delete_photos('a', (int)$a['id']);
    q('DELETE FROM answers WHERE question_id = ?', [$id]);
    delete_photos('q', $id);
    q('DELETE FROM questions WHERE id = ?', [$id]);
}

function q_tags(): array
{
    return ['watering' => L('الري', 'Watering'), 'soil' => L('التربة', 'Soil'), 'pruning' => L('التقليم', 'Pruning'), 'pests' => L('الآفات والأمراض', 'Pests and diseases'), 'fert' => L('التسميد', 'Fertilisers'), 'treat' => L('العلاج', 'Treatments')];
}

/** True when text mentions pesticides or a dose; used for the automatic safety note. */
function mentions_chem(string $s): bool
{
    return (bool)preg_match('/(مبيد|رش\s|جرعة|مللي|جرام|غرام|لتر|pesticide|insecticide|fungicide|spray|\bdose\b|\d+\s*(ml|mg|g|gram|grams|litre|liter|l)\b)/iu', $s);
}

function question_card(array $r): string
{
    $thumb = one('SELECT path FROM photos WHERE owner_type = \'q\' AND owner_id = ? ORDER BY id LIMIT 1', [$r['id']]);
    ob_start(); ?>
<a class="qcard" href="<?= e(url('/questions/' . $r['id'])) ?>">
<?php if ($thumb): ?><img src="<?= e(photo_url($thumb['path'])) ?>" alt="" loading="lazy"><?php else: echo botanical($r['crop'] ?? ''); endif; ?>
<div><strong><?= e($r['title']) ?></strong>
<div class="muted small"><?= $r['crop'] ? e(crop_name($r['crop'])) . ' · ' : '' ?><?= $r['wilayat'] ? e(wilayat_name($r['wilayat'])) . ' · ' : '' ?><?= e(ago((int)$r['created_at'])) ?></div>
<div class="small"><?= e(sprintf(t('n_answers'), (int)$r['answers_count'])) ?> <?php if (!empty($r['best_answer'])): ?><span class="badge ok"><?= e(L('تم اختيار أفضل إجابة','Best answer selected')) ?></span><?php endif; ?></div></div></a>
<?php return ob_get_clean();
}

function h_questions(): void
{
    $crop = qs('crop'); $w = qs('w'); $s = qs('s'); $pg = page_no(); $per = 15;
    $where = ["status = 'visible'", 'group_id = 0']; $args = []; $tag = qs('tag');
    $waiting = qs('waiting') === '1';
    if ($waiting) $where[] = 'answers_count=0';
    if (isset(q_tags()[$tag])) { $where[] = 'tag = ?'; $args[] = $tag; }
    if (isset(crops()[$crop])) { $where[] = 'crop = ?'; $args[] = $crop; }
    if (isset(wilayats()[$w])) { $where[] = 'wilayat = ?'; $args[] = $w; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM questions WHERE $W", $args);
    $rows = all("SELECT * FROM questions WHERE $W ORDER BY last_activity DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
    $filtered = $s || $crop || $w || $tag || $waiting;
    ob_start(); ?>
<div class="stack">
<?= community_top('questions') ?>
<form class="sbox" method="get"><?= icon('search') ?><input type="search" name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في الأسئلة', 'Search questions')) ?>" aria-label="<?= e(t('search')) ?>"><?php foreach (['crop' => $crop, 'tag' => $tag, 'w' => $w] as $k => $vv) if ($vv !== '') echo '<input type="hidden" name="' . $k . '" value="' . e($vv) . '">'; ?><button type="submit"><?= e(t('search')) ?></button></form>
<nav class="pills green" aria-label="<?= e(t('f_crop')) ?>"><a href="<?= e(url('/questions')) ?>" class="<?= !$filtered ? 'on' : '' ?>"><?= e(t('all')) ?></a><a href="<?= e(url('/questions?waiting=1')) ?>" class="<?= $waiting ? 'on' : '' ?>"><?= e(L('بانتظار إجابة', 'Unanswered')) ?></a>
<?php foreach (['date', 'lemon', 'mango', 'grape', 'sidr', 'bee'] as $c): ?><a href="<?= e(url('/questions?crop=' . $c)) ?>" class="<?= $crop === $c ? 'on' : '' ?>"><?= e(crop_name($c)) ?></a><?php endforeach; ?></nav>
<details class="morefilters"<?= ($tag || $w) ? ' open' : '' ?>><summary><?= e(L('تصفية أدق', 'More filters')) ?></summary>
<form method="get"><input type="hidden" name="s" value="<?= e($s) ?>">
<select name="crop" aria-label="<?= e(t('f_crop')) ?>"><option value=""><?= e(t('all_crops')) ?></option><?= opts(crops(), $crop) ?></select>
<select name="tag" aria-label="<?= e(L('الموضوع', 'Topic')) ?>"><option value=""><?= e(L('كل المواضيع', 'All topics')) ?></option><?= opts(q_tags(), $tag) ?></select>
<select name="w" aria-label="<?= e(t('f_wilayat')) ?>"><option value=""><?= e(t('all_wilayats')) ?></option><?= opts(wilayats(), $w) ?></select>
<label class="filter-check"><input type="checkbox" name="waiting" value="1" <?= $waiting ? 'checked' : '' ?>><?= e(L('بانتظار إجابة','Unanswered')) ?></label><button class="btn small" type="submit"><?= e(t('filter')) ?></button></form></details>
<?php if (!$rows): ?><div class="card center"><h2><?= e(t('no_questions')) ?></h2>
<?php if ($filtered): ?><a class="btn ghost" href="<?= e(url('/questions')) ?>"><?= e(L('مسح الفلاتر','Clear filters')) ?></a>
<?php else: ?><p><?= e(L('اذكر نوع النبتة وولايتك وما تغيّر في الأوراق أو الثمار.','Tell growers your crop, wilayat and what changed in the leaves or fruit.')) ?></p><?php endif; ?></div><?php endif; ?>
<section><?php foreach ($rows as $r) echo q_row($r); ?></section>
<?= pager($total, $pg, $per, url('/questions') . '?' . http_build_query(array_filter(['s' => $s, 'crop' => $crop, 'w' => $w, 'tag' => $tag,'waiting'=>$waiting]))) ?>
</div>
<?= fab_ask($crop !== '' ? '?crop=' . $crop : '') ?>
<?php page(t('nav_questions'), ob_get_clean(), ['head' => community_head()]);
}

function h_ask(): void
{
    $u = require_login();
    $err = []; $v = ['crop' => qs('crop'), 'title' => '', 'body' => '', 'wilayat' => $u['wilayat'], 'tag' => '', 'group' => qs('group')];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        if (!isset(crops()[$v['crop']])) $err[] = t('err_crop');
        $grp = $v['group'] !== '' ? one("SELECT id FROM groups_ WHERE slug = ? AND status = 'active'", [$v['group']]) : null;
        if ($v['group'] !== '' && (!$grp || !is_member((int)$grp['id'], (int)$u['id']))) $err[] = L('انضم إلى المجموعة أولاً.', 'Join the group first.');
        if (!isset(q_tags()[$v['tag']])) $v['tag'] = '';
        if (mb_strlen($v['title']) < 5 || mb_strlen($v['title']) > 160) $err[] = t('err_title_len');
        if (mb_strlen($v['body']) < 10 || mb_strlen($v['body']) > 5000) $err[] = t('err_body_len');
        if (!isset(wilayats()[$v['wilayat']])) $v['wilayat'] = '';
        if (throttle_count('post:' . $u['id'], 3600) >= 15) $err[] = t('err_toomany');
        $photos = $err ? [] : save_photos('photos', 4, $err);
        if (!$err) {
            throttle_hit('post:' . $u['id']);
            $id = ins('INSERT INTO questions (user_id,crop,title,body,wilayat,tag,group_id,created_at,last_activity) VALUES (?,?,?,?,?,?,?,?,?)',
                [$u['id'], $v['crop'], $v['title'], $v['body'], $v['wilayat'], $v['tag'], $grp ? (int)$grp['id'] : 0, now(), now()]);
            q('INSERT INTO follows (user_id,target_type,target_id) VALUES (?,?,?)', [$u['id'], 'q', $id]);
            attach_photos('q', $id, $photos);
            if (!empty($_FILES['lab']['name'])) { $lerr = []; $doc = save_document('lab', $lerr); if ($doc && !$lerr) { if (str_ends_with($doc, '.pdf')) q('UPDATE questions SET body = ? WHERE id = ?', [$v['body'] . "\n\n[PDF: " . url('/uploads/' . $doc) . ']', $id]); else attach_photos('q', $id, [$doc]); } }
            flash('ok', t('q_posted'));
            redirect('/questions/' . $id);
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1><?= e(t('ask_new')) ?></h1><?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<fieldset class="chips"><legend><?= e(t('f_crop')) ?></legend>
<?php foreach (crops() as $k => $n): ?><label class="chipopt"><input type="radio" name="crop" value="<?= e($k) ?>" <?= $v['crop'] === $k ? 'checked' : '' ?> required><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?></fieldset>
<?php if ($v['group'] !== ''): ?><input type="hidden" name="group" value="<?= e($v['group']) ?>"><?php endif; ?>
<label><?= e(L('الموضوع', 'Topic')) ?><select name="tag"><option value=""></option><?= opts(q_tags(), $v['tag']) ?></select></label>
<label><?= e(t('f_q_title')) ?><input name="title" value="<?= e($v['title']) ?>" required maxlength="160"></label>
<label><?= e(t('f_q_body')) ?><textarea name="body" rows="6" required maxlength="5000"><?= e($v['body']) ?></textarea></label>
<label><?= e(t('f_photos')) ?><?= photo_input(4) ?></label>
<label><?= e(L('تقرير مختبر (صورة أو PDF، اختياري)', 'Lab report (photo or PDF, optional)')) ?><input type="file" name="lab" accept="image/jpeg,image/png,application/pdf"></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><option value=""></option><?= opts(wilayats(), $v['wilayat']) ?></select></label>
<div class="notice"><?= e(t('no_doses_note')) ?></div>
<button class="btn block" type="submit"><?= e(t('post_question')) ?></button></form></div>
<?php page(t('ask_new'), ob_get_clean(), ['noindex' => true]);
}

function h_question(int $id): void
{
    $r = one("SELECT q.*, u.name AS uname, u.expert_level, u.seller_verified FROM questions q JOIN users u ON u.id = q.user_id WHERE q.id = ?", [$id]);
    $me = current_user();
    if (!$r || ($r['status'] !== 'visible' && !($me && $me['is_admin']))) { not_found(); return; }
    $err = []; $translated = '';
    if (is_post()) {
        $me = require_login(); csrf_check();
        $act = post('act');
        if ($act === 'follow') {
            if (val('SELECT COUNT(*) FROM follows WHERE user_id = ? AND target_type = ? AND target_id = ?', [$me['id'], 'q', $id])) q('DELETE FROM follows WHERE user_id = ? AND target_type = ? AND target_id = ?', [$me['id'], 'q', $id]);
            else q('INSERT INTO follows (user_id,target_type,target_id) VALUES (?,?,?)', [$me['id'], 'q', $id]);
            redirect('/questions/' . $id);
        }
        if ($act === 'helpful') {
            $aid = (int)post('aid');
            if (val('SELECT COUNT(*) FROM answers WHERE id = ? AND question_id = ?', [$aid, $id]) && !val('SELECT COUNT(*) FROM helpful WHERE answer_id = ? AND user_id = ?', [$aid, $me['id']])) {
                q('INSERT INTO helpful (answer_id,user_id) VALUES (?,?)', [$aid, $me['id']]); q('UPDATE answers SET helpful_n = helpful_n + 1 WHERE id = ?', [$aid]);
            }
            redirect('/questions/' . $id . '#a' . $aid);
        }
        if ($act === 'best' && (int)$r['user_id'] === (int)$me['id']) {
            $aid = (int)post('aid');
            if (val('SELECT COUNT(*) FROM answers WHERE id = ? AND question_id = ?', [$aid, $id])) q('UPDATE questions SET best_answer = ? WHERE id = ?', [$aid, $id]);
            redirect('/questions/' . $id . '#a' . $aid);
        }
        if ($act === 'ai' && $r['ai_status'] === '') {
            $res = ai_run($me, 'qa', 'Crop: ' . crop_name((string)$r['crop']) . '. Question: ' . $r['title'] . '. ' . $r['body']);
            if ($res['ok']) q("UPDATE questions SET ai_text = ?, ai_status = 'ai' WHERE id = ?", [$res['text'], $id]);
            else flash('info', ai_error_text($res['error']));
            redirect('/questions/' . $id);
        }
        if ($act === 'aiconfirm' && (is_expert($me) || $me['is_admin']) && $r['ai_status'] === 'ai') {
            q("UPDATE questions SET ai_status = 'confirmed' WHERE id = ?", [$id]);
            notify((int)$r['user_id'], 'replies', L('خبير أكد الإجابة الآلية', 'An expert confirmed the AI answer'), $r['title'], '/questions/' . $id);
            redirect('/questions/' . $id);
        }
        if ($act === 'translate') {
            $txt = $r['title'] . "\n\n" . $r['body'];
            $res = ai_run($me, 'qa', 'Translate to ' . (lang() === 'ar' ? 'Arabic' : 'English') . ' only, no comments: ' . $txt);
            $translated = $res['ok'] ? $res['text'] : ai_error_text($res['error']);
        }
        if ($act === 'answer') {
            $body = post('body');
            if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) $err[] = t('err_body_len');
            if (throttle_count('post:' . $me['id'], 3600) >= 30) $err[] = t('err_toomany');
            $photos = $err ? [] : save_photos('photos', 2, $err);
            if (!$err) {
                throttle_hit('post:' . $me['id']);
                $aid = ins('INSERT INTO answers (question_id,user_id,body,created_at) VALUES (?,?,?,?)', [$id, $me['id'], $body, now()]);
                attach_photos('a', $aid, $photos);
                q('UPDATE questions SET answers_count = answers_count + 1, last_activity = ? WHERE id = ?', [now(), $id]);
                foreach (all('SELECT user_id FROM follows WHERE target_type = ? AND target_id = ? AND user_id <> ?', ['q', $id, $me['id']]) as $f) notify((int)$f['user_id'], 'replies', L('إجابة جديدة على: ', 'New answer on: ') . $r['title'], clip($body, 120), '/questions/' . $id . '#a' . $aid);
                flash('ok', t('a_posted'));
                redirect('/questions/' . $id . '#a' . $aid);
            }
        }
    }
    $ans = all("SELECT a.*, u.name AS uname, u.id AS uid, u.expert_level, u.seller_verified, u.expert_title FROM answers a JOIN users u ON u.id = a.user_id WHERE a.question_id = ? AND a.status = 'visible' ORDER BY (a.id = ?) DESC, (u.expert_level <> '') DESC, a.id", [$id, (int)$r['best_answer']]);
    $following = $me && val('SELECT COUNT(*) FROM follows WHERE user_id = ? AND target_type = ? AND target_id = ?', [$me['id'], 'q', $id]);
    ob_start(); ?>
<div class="stack">
<article>
<div class="qhead"><span class="av sm"><?= e(initial((string)$r['uname'])) ?></span><div><b><?= e($r['uname']) ?><?= user_badge($r) ?></b><small><?= $r['wilayat'] ? e(wilayat_name($r['wilayat'])) . ' · ' : '' ?><?= e(ago((int)$r['created_at'])) ?></small></div></div>
<h1 class="qtitle"><?= e($r['title']) ?></h1>
<div class="prose" style="font-size:15px"><?= nl2p($r['body']) ?></div><?= gallery('q', (int)$r['id']) ?>
<?php if ($translated !== ''): ?><div class="notice blue"><strong><?= e(L('الترجمة', 'Translation')) ?>:</strong> <?= nl2p($translated) ?></div><?php endif; ?>
<?php if ($me): ?><form method="post" class="ans-acts" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px"><?= csrf_field() ?>
<button class="pillb" name="act" value="follow"><?= e($following ? L('إلغاء المتابعة', 'Unfollow') : L('تابع السؤال', 'Follow')) ?></button>
<?php if ($r['ai_status'] === '' && ai_enabled()): ?><button class="pillb" name="act" value="ai"><?= icon('spark') ?><?= e(L('اسأل المساعد الذكي', 'Ask the AI helper')) ?></button><?php endif; ?>
<?php if (ai_enabled()): ?><button class="pillb" name="act" value="translate"><?= e(L('ترجم', 'Translate')) ?></button><?php endif; ?>
<?= report_link('q', (int)$r['id']) ?></form><?php else: ?><div style="margin-top:8px"><?= report_link('q', (int)$r['id']) ?></div><?php endif; ?>
</article>
<?php if ($r['ai_status'] !== ''): ?><section class="aibox"><span class="k"><?= icon('spark') ?><?= e($r['ai_status'] === 'confirmed' ? L('اقتراح الذكاء الاصطناعي · أكّده خبير', 'AI suggestion · confirmed by an expert') : L('اقتراح الذكاء الاصطناعي · لم يراجعه خبير بعد', 'AI suggestion · not yet reviewed by an expert')) ?></span>
<div class="prose" style="font-size:14px"><?= nl2p((string)$r['ai_text']) ?></div><?php if ($me && (is_expert($me) || $me['is_admin']) && $r['ai_status'] === 'ai'): ?><form method="post"><?= csrf_field() ?><button class="btn small" name="act" value="aiconfirm"><?= e(L('أؤكد هذه الإجابة', 'I confirm this answer')) ?></button></form><?php endif; ?></section><?php endif; ?>
<section>
<h2 style="margin:0;font-size:16px"><?= e(sprintf(t('n_answers'), count($ans))) ?></h2>
<?php foreach ($ans as $a): $best = (int)$r['best_answer'] === (int)$a['id']; $isx = $a['expert_level'] !== ''; ?>
<article class="ans<?= $isx ? ' expert' : '' ?><?= $best ? ' best' : '' ?>" id="a<?= (int)$a['id'] ?>">
<div class="who"><span class="av sm<?= $isx ? ' g' : '' ?>"><?= e(initial((string)$a['uname'])) ?></span><div class="grow"><b><?= $isx ? '<a href="' . e(url('/expert/' . $a['uid'])) . '">' . e($a['uname']) . '</a>' : e($a['uname']) ?></b><small><?= $isx ? e(expert_level_name($a['expert_level'])) . ' · ' : (!empty($a['seller_verified']) ? e(t('verified_seller')) . ' · ' : '') ?><?= e(ago((int)$a['created_at'])) ?></small></div><?php if ($best): ?><span class="bestbadge"><?= e(L('أفضل إجابة', 'Best answer')) ?></span><?php endif; ?></div>
<div class="prose"><?= nl2p($a['body']) ?></div><?= gallery('a', (int)$a['id']) ?>
<?php if (!$isx && mentions_chem($a['body'])): ?><div class="notice"><?= e(L('تنبيه أمان: هذا رأي عضو غير موثق. لا تستخدم أي مبيد أو جرعة قبل قراءة ملصق المنتج واستشارة محل مرخص أو خبير موثق.', 'Safety note: this is an unverified member\'s opinion. Do not use any pesticide or dose before reading the product label and asking a licensed shop or verified expert.')) ?></div><?php endif; ?>
<div class="acts"><form method="post"><?= csrf_field() ?><input type="hidden" name="aid" value="<?= (int)$a['id'] ?>">
<?php if ($me): ?><button class="pillb" name="act" value="helpful">👍 <?= e(L('مفيد', 'Helpful')) ?> (<?= (int)$a['helpful_n'] ?>)</button><?php if ($me['id'] == $r['user_id'] && !$best): ?><button class="pillb" name="act" value="best"><?= e(L('اختر كأفضل إجابة', 'Mark as best answer')) ?></button><?php endif; ?><?php else: ?><span class="muted small">👍 <?= (int)$a['helpful_n'] ?></span><?php endif; ?></form>
<?= report_link('a', (int)$a['id']) ?></div>
</article>
<?php endforeach; ?>
<?php if (!$ans): ?><p class="muted"><?= e(L('لا إجابات بعد. سيتم إشعارك عند وصول رد.', 'No answers yet. You will be notified when someone replies.')) ?></p><?php endif; ?>
</section>
</div>
<div class="replybar" id="reply"><?= errs($err) ?>
<?php if ($me): ?><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="act" value="answer">
<div class="row"><label class="sr" for="replybody"><?= e(t('your_answer')) ?></label><textarea id="replybody" name="body" rows="1" required maxlength="5000" placeholder="<?= e(L('اكتب ردك', 'Write your reply')) ?>"></textarea><button class="send" type="submit" aria-label="<?= e(t('post_answer')) ?>"><?= icon('send') ?></button></div>
<details><summary><?= e(L('أرفق صوراً · لا تكتب جرعات المبيدات', 'Attach photos · never post pesticide doses')) ?></summary><div style="margin-top:8px"><?= photo_input(2) ?></div><p class="hint"><?= e(t('no_doses_note')) ?></p></details></form>
<?php else: ?><a class="btn block" href="<?= e(url('/login?next=' . rawurlencode('/questions/' . $id))) ?>"><?= e(t('login_to_answer')) ?></a><?php endif; ?></div>
<?php page($r['title'], ob_get_clean(), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['body']) ?? '', 150), 'head' => ['title' => $r['crop'] ? crop_name((string)$r['crop']) : L('السؤال', 'Question'), 'back' => '/questions']]);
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
