<?php
declare(strict_types=1);

require_once __DIR__.'/forum_delete.php';
require_once __DIR__.'/expert_lessons.php';
require_once __DIR__.'/quick_answers.php';

function quick_answer_hint(): string
{
    return L('يبحث بيدار أولاً عن إجابة مجانية من المزارعين والخبراء المعتمدين. لا تُخصم الإجابات المطابقة من حصتك اليومية للذكاء الاصطناعي.',
        'Bidar checks for a free answer from growers and certified experts first. A match uses none of your daily AI replies.');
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
    $me = current_user(); $mine = $me ? user_crops(garden_current((int)$me['id'])) : [];
    page(t('nav_questions'), view('questions', ['crop' => $crop, 'w' => $w, 's' => $s, 'tag' => $tag, 'waiting' => $waiting, 'filtered' => $filtered, 'rows' => $rows,
        'quick' => array_slice(array_values(array_unique(array_merge($mine, ['date', 'lemon', 'mango', 'grape', 'sidr', 'bee']))), 0, 8),
        'wait' => $waiting ? [] : all("SELECT * FROM questions WHERE status = 'visible' AND group_id = 0 AND answers_count = 0 ORDER BY id DESC LIMIT 3"),
        'experts' => all("SELECT id,name,expert_level,expert_title FROM users u WHERE ".approved_expert_sql()." ORDER BY (expert_level = 'certified') DESC, id LIMIT 3"),
        'pager' => pager($total, $pg, $per, url('/questions') . '?' . http_build_query(array_filter(['s' => $s, 'crop' => $crop, 'w' => $w, 'tag' => $tag, 'waiting' => $waiting])))]));
}

/** Answered questions like the one being typed (HTML fragment for the Ask form). */
function h_ask_similar(): void
{
    header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex');
    header('Cache-Control: private, no-store');
    if (is_post()) csrf_check();
    $title=mb_substr(is_post()?post('s'):qs('s'),0,160);
    $crop=is_post()?post('crop'):qs('crop');
    if (!isset(crops()[$crop])) $crop='';
    if (!mb_check_encoding($title,'UTF-8') || mb_strlen($title)<5) return;
    $quick=quick_answer_find($title,$crop);
    if ($quick) {
        echo view('quick_answer',compact('quick'));
        return;
    }
    $rows = similar_questions($title);
    if (!$rows) return;
    echo '<strong>' . e(L('ربما أُجيب عن سؤالك:', 'This may already be answered:')) . '</strong>';
    foreach ($rows as $r) echo '<a href="' . e(url('/questions/' . $r['id'])) . '" target="_blank" rel="noopener" dir="auto">' . post_text('q.title',(int)$r['id'],$r['title']) . '</a>';
}
function similar_questions(string $s, int $not = 0, int $limit = 3): array
{
    $stop = ['متى', 'كيف', 'لماذا', 'هذا', 'هذه', 'على', 'عند', 'التي', 'الذي', 'أفضل', 'what', 'when', 'why', 'how', 'does', 'have', 'with', 'from', 'this', 'that', 'best', 'my', 'are', 'the', 'for', 'and'];
    $words = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(mb_substr($s, 0, 160))) ?: [], fn($w) => mb_strlen($w) >= 3 && !in_array($w, $stop, true)));
    if (!$words) return [];
    $words = array_slice($words, 0, 6); $args = [];
    $like = like_any(['title', 'body'], $words, $args);
    $score = [];
    $rows = all("SELECT * FROM questions WHERE status='visible' AND group_id=0 AND answers_count>0 AND id<>?
        AND EXISTS (SELECT 1 FROM users u WHERE u.id=questions.user_id AND u.banned=0)
        AND NOT EXISTS (SELECT 1 FROM reports r WHERE r.target_type='q' AND r.target_id=questions.id AND r.resolved=0)
        AND $like ORDER BY last_activity DESC LIMIT 60", array_merge([$not], $args));
    foreach ($rows as $k => $r) { $score[$k] = 0; foreach ($words as $w) $score[$k] += has_word($r['title'], [$w]) ? 2 : (has_word($r['body'], [$w]) ? 1 : 0); }
    arsort($score);
    return array_map(fn($k) => $rows[$k], array_slice(array_keys(array_filter($score, fn($n) => $n >= min(2, count($words)))), 0, $limit));
}

function h_ask(): void
{
    $u = require_login();
    $garden = garden_current((int)$u['id']);
    $plant = plant_of($garden, (int)(is_post() ? post('plant') : qs('plant')));
    $err = []; $v = ['crop' => qs('crop'), 'title' => '', 'body' => '', 'wilayat' => $u['wilayat'], 'tag' => qs('tag'), 'group' => qs('group')];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        if (!isset(crops()[$v['crop']])) $err['crop'] = t('err_crop');
        $grp = $v['group'] !== '' ? one("SELECT id FROM groups_ WHERE slug = ? AND status = 'active'", [$v['group']]) : null;
        if ($v['group'] !== '' && (!$grp || !is_member((int)$grp['id'], (int)$u['id']))) $err[] = L('انضم إلى المجموعة أولاً.', 'Join the group first.');
        if (!isset(q_tags()[$v['tag']])) $v['tag'] = '';
        if (mb_strlen($v['title']) < 5 || mb_strlen($v['title']) > 160) $err['title'] = t('err_title_len');
        if (mb_strlen($v['body']) < 10 || mb_strlen($v['body']) > 5000) $err['body'] = t('err_body_len');
        if (!isset(wilayats()[$v['wilayat']])) $v['wilayat'] = '';
        if (throttle_count('post:' . $u['id'], 3600) >= 15) $err[] = t('err_toomany');
        $photos = collect_photos('ask', 4, $err);
        if (!$err) {
            $photos = claim_photos('ask');
            throttle_hit('post:' . $u['id']);
            $id = ins('INSERT INTO questions (user_id,crop,title,body,wilayat,tag,group_id,plant_id,plant_note,created_at,last_activity) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$u['id'], $v['crop'], $v['title'], $v['body'], $v['wilayat'], $v['tag'], $grp ? (int)$grp['id'] : 0, $plant ? (int)$plant['id'] : 0, $plant && post('share_plant') === '1' ? implode(' · ', array_map(fn($k, $x) => $k . ': ' . $x, array_keys(plant_facts($plant)), plant_facts($plant))) : '', now(), now()]);
            q('INSERT INTO follows (user_id,target_type,target_id) VALUES (?,?,?)', [$u['id'], 'q', $id]);
            attach_photos('q', $id, $photos);
            if (!empty($_FILES['lab']['name'])) {
                $lerr = [];
                $doc = save_document('lab', $lerr);
                if ($doc && !$lerr) {
                    // Keep ownership of the uploaded report separate from images and user-entered links.
                    if (str_ends_with($doc,'.pdf')) {
                        attach_photos('QF',$id,[$doc]);
                        q('UPDATE questions SET body=? WHERE id=?',[$v['body']."\n\n[PDF: ".url('/uploads/'.$doc).']',$id]);
                    } else attach_photos('q',$id,[$doc]);
                }
            }
            flash('ok', t('q_posted'));
            redirect('/questions/' . $id);
        }
    }
    page(t('ask_new'), view('ask', ['garden' => $garden, 'err' => $err, 'v' => $v, 'plant' => $plant, 'facts' => $plant ? plant_facts($plant) : []]), ['noindex' => true, 'back' => $plant ? '/garden/plant/' . $plant['id'] : ($v['group'] !== '' ? '/groups/' . rawurlencode($v['group']) : '/questions')]);
}

function h_question(int $id): void
{
    $r = one("SELECT q.*, u.name AS uname, u.banned, u.expert_level, u.seller_verified FROM questions q JOIN users u ON u.id = q.user_id WHERE q.id = ?", [$id]);
    $me = current_user();
    if (!$r || ($r['status'] !== 'visible' && !($me && $me['is_admin']))) { not_found(); return; }
    $err = [];
    // Never suggest an answer from the very thread the reader is looking at.
    $quick = $r['status']==='visible' && $r['ai_status']==='' && !(int)$r['answers_count']
        && (!is_post() || post('act')==='ai')
        ? quick_answer_find($r['title'],$r['crop'],$id,$r['body']) : null;
    if ($quick) header('Cache-Control: private, no-store');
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
            if (val("SELECT 1 FROM answers WHERE id=? AND question_id=? AND user_id<>? AND status='visible' AND is_ai=0", [$aid,$id,$me['id']]) && !val('SELECT COUNT(*) FROM helpful WHERE answer_id = ? AND user_id = ?', [$aid, $me['id']])) {
                q('INSERT INTO helpful (answer_id,user_id) VALUES (?,?)', [$aid, $me['id']]); q('UPDATE answers SET helpful_n = helpful_n + 1 WHERE id = ?', [$aid]);
            }
            redirect('/questions/' . $id . '#a' . $aid);
        }
        if ($act === 'best' && (int)$r['user_id'] === (int)$me['id']) {
            $aid = (int)post('aid');
            if (val("SELECT 1 FROM answers WHERE id=? AND question_id=? AND user_id<>? AND status='visible' AND is_ai=0", [$aid,$id,$me['id']])) q('UPDATE questions SET best_answer = ? WHERE id = ?', [$aid, $id]);
            redirect('/questions/' . $id . '#a' . $aid);
        }
        if ($act === 'ai' && $r['ai_status'] === '') {
            if ($quick && post('fresh')!=='1') redirect('/questions/'.$id.'#quick-answer');
            $res = ai_run($me, 'qa', 'Crop: ' . crop_name((string)$r['crop']) . '. Question: ' . $r['title'] . '. ' . $r['body']);
            if ($res['ok']) q("UPDATE questions SET ai_text = ?, ai_status = 'ai' WHERE id = ?", [$res['text'], $id]);
            else flash('info', ai_error_text($res['error']));
            redirect('/questions/' . $id);
        }
        if ($act === 'aiconfirm' && is_expert($me) && $r['ai_status'] === 'ai') {
            q("UPDATE questions SET ai_status = 'verified' WHERE id = ?", [$id]);
            notify((int)$r['user_id'], 'replies', ['خبير أكد الإجابة الآلية', 'An expert confirmed the AI answer'], $r['title'], '/questions/' . $id);
            redirect('/questions/' . $id);
        }
        if ($act === 'answer') {
            $body = post('body');
            if (mb_strlen($body) < 2 || mb_strlen($body) > 5000) $err[] = t('err_body_len');
            if (throttle_count('post:' . $me['id'], 3600) >= 30) $err[] = t('err_toomany');
            $photos = collect_photos('answer', 2, $err);
            if (!$err) {
                // A thread may have disappeared while the photos were uploading.
                // Lock it before claiming the files or inserting the reply.
                $aid = null;
                garden_tx(function () use ($id,$me,$body,&$aid) {
                    if (!q("UPDATE questions SET answers_count=answers_count+1,last_activity=? WHERE id=? AND status='visible'",[now(),$id])->rowCount()) return;
                    $aid = ins('INSERT INTO answers (question_id,user_id,body,created_at) VALUES (?,?,?,?)', [$id, $me['id'], $body, now()]);
                    attach_photos('a', $aid, claim_photos('answer'));
                });
                if (!$aid) { not_found(); return; }
                throttle_hit('post:' . $me['id']);
                foreach (all('SELECT user_id FROM follows WHERE target_type = ? AND target_id = ? AND user_id <> ?', ['q', $id, $me['id']]) as $f) notify((int)$f['user_id'], 'replies', ['إجابة جديدة على: ', 'New answer on: ', $r['title']], clip($body, 120), '/questions/' . $id . '#a' . $aid);
                flash('ok', t('a_posted'));
                redirect('/questions/' . $id . '#a' . $aid);
            }
        }
    }
    $ans = all("SELECT a.*, u.name AS uname, u.id AS uid, u.seller_verified,
        CASE WHEN ".approved_expert_sql()." THEN u.expert_level ELSE '' END AS expert_level,
        u.expert_level AS approved_level, COALESCE((SELECT v FROM user_prefs WHERE user_id=u.id AND k='founding_expert'),'') AS founding_expert
        FROM answers a JOIN users u ON u.id = a.user_id WHERE a.question_id = ? AND a.status = 'visible' ORDER BY (a.id = ?) DESC, expert_level DESC, a.id", [$id, (int)$r['best_answer']]);
    $growers = grower_directory(array_merge([(int)$r['user_id']],array_column($ans,'uid')));
    $following = $me && val('SELECT COUNT(*) FROM follows WHERE user_id = ? AND target_type = ? AND target_id = ?', [$me['id'], 'q', $id]);
    page($r['title'], view('question', ['quick'=>$quick,'growers'=>$growers, 'r' => $r, 'me' => $me, 'ans' => $ans, 'err' => $err, 'body' => $err ? post('body') : '', 'following' => $following, 'more' => similar_questions($r['title'], $id)]), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['body']) ?? '', 150), 'back' => (int)$r['group_id'] ? '/groups' : '/questions']);
}

function report_link(string $type, int $id): string
{
    return '<a class="link" rel="nofollow" href="' . e(url('/report?t=' . $type . '&id=' . $id)) . '">' . e(t('report')) . '</a>';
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
