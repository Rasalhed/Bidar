<?php
declare(strict_types=1);

/* Extra admin tabs: dashboard (KPIs + CSV), verification queue, groups, alerts, events, content review, switches. Spec #50, #51, #44. */

function admin_extra_tabs(): array
{
    return ['knowledge'=>L('المكتبة والبروتوكولات','Knowledge & protocols'),
        'security'=>L('كلمة المرور','Password')] + admin_other_tabs();
}

function admin_other_tabs(): array
{
    return ['dashboard' => L('اللوحة', 'Dashboard'), 'verify' => L('طلبات الخبراء والباعة', 'Expert & seller requests'), 'groups' => L('المجموعات', 'Groups'), 'alerts' => L('التنبيهات', 'Alerts'), 'events' => L('الفعاليات', 'Events'), 'review' => L('مراجعة المحتوى', 'Content review'), 'switches' => L('الإعدادات', 'Settings')];
}

/** What is waiting for an admin: [tab => [label, count, href]]. */
function admin_work(): array
{
    $n = fn(string $sql) => (int)val($sql);
    return [
        'reports' => [t('adm_reports'), $n('SELECT COUNT(*) FROM reports WHERE resolved = 0'), '/admin?tab=reports'],
        'listings' => [t('adm_listings'), $n("SELECT COUNT(*) FROM listings WHERE status = 'pending'"), '/admin?tab=listings'],
        'verify' => [L('طلبات الخبراء والباعة', 'Expert & seller requests'), $n("SELECT COUNT(*) FROM verif_requests v JOIN users u ON v.user_id=u.id WHERE v.status='open' AND u.is_admin=0"), '/admin?tab=verify'],
        'groups' => [L('مجموعات مقترحة', 'Suggested groups'), $n("SELECT COUNT(*) FROM groups_ WHERE status = 'pending'"), '/admin?tab=groups'],
        'heal' => [L('صور بانتظار خبير', 'Photos waiting for an expert'), $n("SELECT COUNT(*) FROM diagnoses WHERE status = 'review'"), '/heal/expert'],
    ];
}

function admin_nav(string $tab): string
{
    $tabs = admin_extra_tabs();
    $all = ['dashboard'=>$tabs['dashboard'],'users'=>L('حسابات الأعضاء','Members'),'knowledge'=>$tabs['knowledge'],
        'guides'=>t('adm_guides'),'review'=>$tabs['review'],'reports'=>t('adm_reports'),
        'listings'=>t('adm_listings'),'content'=>t('adm_content')] + $tabs;
    $work = admin_work();
    $h = '<h1>' . e(t('admin')) . '</h1><div class="queue">';
    foreach ($work as $k => [$label, $n, $href]) $h .= '<a class="' . ($n ? 'due' : '') . '" href="' . e(url($href)) . '"><b>' . $n . '</b><span>' . e($label) . '</span></a>';
    $h .= '</div><nav class="admin-sections" aria-label="' . e(t('admin')) . '">';
    foreach ($all as $k => $n) $h .= '<a class="' . ($tab === $k ? 'on' : '') . '"' . ($tab === $k ? ' aria-current="page"' : '') . ' href="' . e(url('/admin?tab=' . $k)) . '">' . e($n) . '</a>';
    return '<div class="stack">' . $h . '</nav></div>';
}

function csv_out(string $name, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    if ($rows) fputcsv($o, array_keys($rows[0]));
    foreach ($rows as $r) fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
    fclose($o);
}

function admin_extra(string $tab, array $me): void
{
    if ($tab==='knowledge') { admin_knowledge($me); return; }
    if ($tab==='security') { admin_security($me); return; }
    if ($tab === 'dashboard' && ($x = qs('csv')) !== '') {
        $map = ['users' => 'SELECT id,name,email,wilayat,kind,expert_level,seller_verified,banned,created_at FROM users', 'questions' => 'SELECT id,user_id,crop,tag,wilayat,answers_count,status,created_at FROM questions', 'listings' => 'SELECT id,user_id,category,title,price,wilayat,(SELECT GROUP_CONCAT(wilayat) FROM listing_wilayats WHERE listing_id=listings.id) AS additional_wilayats,status,created_at FROM listings', 'orders' => 'SELECT id,listing_id,buyer_id,seller_id,status,created_at FROM orders'];
        if (isset($map[$x])) { csv_out('bidar-' . $x, all($map[$x] . ' ORDER BY id DESC LIMIT 20000')); return; }
    }
    if (is_post()) {
        csrf_check(); $act = post('act'); $id = (int)post('id');
        switch ($act) {
            case 'verif_ok': case 'verif_no':
                $approve = $act==='verif_ok';
                try {
                    $v = expert_application_decide($me,$id,$approve,post('expert_level'),post('panel_agronomists'),post('founding_expert')==='1');
                } catch (DomainException $e) {
                    flash('err',$e->getMessage());
                    redirect('/admin?tab=verify');
                }
                if ($v['kind']==='shop') {
                    $message = $approve ? ['تم قبول طلب البائع.', 'Your seller application was approved.']
                        : ['لم يُقبل طلب البائع. يمكنك تعديله وإعادة التقديم.', 'Your seller application was declined. You can revise and resubmit.'];
                    notify((int)$v['user_id'],'market',$message,'','/seller/apply');
                    break;
                }
                $expert = $v['kind']==='expert';
                $message = $expert
                    ? ($approve ? ['تمت الموافقة على ملفك المهني','Your expert profile was approved']
                        : ['لم يُقبل طلب الخبير، يمكنك تعديله وإعادة التقديم','Your expert application was declined. You can revise and resubmit.'])
                    : ($approve ? ['تم قبول طلب التوثيق','Your verification was approved']
                        : ['لم يُقبل طلب التوثيق','Your verification request was not approved']);
                notify((int)$v['user_id'],'replies',$message,'',$expert?'/expert/apply':'/account');
                break;
            case 'group_ok': q("UPDATE groups_ SET status = 'active' WHERE id = ?", [$id]); $g = one('SELECT admin_id FROM groups_ WHERE id = ?', [$id]); if ($g) q('INSERT INTO group_members (group_id,user_id,role,created_at) VALUES (?,?,?,?)', [$id, $g['admin_id'], 'admin', now()]); break;
            case 'group_no': q("UPDATE groups_ SET status = 'hidden' WHERE id = ?", [$id]); break;
            case 'group_new':
                $n = clip(post('name_ar'), 100); $e = clip(post('name_en'), 100);
                if ($n !== '' || $e !== '') ins("INSERT INTO groups_ (slug,name_ar,name_en,crop,wilayat,admin_id,status,about_ar,about_en,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)", [slugify(post('slug')) ?: 'g' . substr(bin2hex(random_bytes(3)), 0, 6), $n ?: $e, $e ?: $n, isset(crops()[post('crop')]) ? post('crop') : '', isset(wilayats()[post('wilayat')]) ? post('wilayat') : '', $me['id'], 'active', clip(post('about_ar'), 500), clip(post('about_en'), 500), now()]);
                break;
            case 'alert_new':
                $ta = clip(post('title_ar'), 200); $te = clip(post('title_en'), 200);
                if ($ta !== '' || $te !== '') ins('INSERT INTO alerts (kind,wilayat,title_ar,title_en,body_ar,body_en,starts_at,ends_at,author_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [post('kind') === 'weather' ? 'weather' : 'ministry', isset(wilayats()[post('wilayat')]) ? post('wilayat') : '', $ta ?: $te, $te ?: $ta, clip(post('body_ar'), 1500), clip(post('body_en'), 1500), now(), ctype_digit(post('days')) && (int)post('days') > 0 ? now() + (int)post('days') * 86400 : 0, $me['id'], now()]);
                break;
            case 'alert_del':
                q('DELETE FROM alerts WHERE id = ?', [$id]);
                q("DELETE FROM post_translations WHERE kind='alert' AND record_id=?",[$id]);
                break;
            case 'event_new':
                $ts = strtotime(post('date') . ' 00:00:00');
                if ($ts && (post('title_ar') !== '' || post('title_en') !== '')) ins('INSERT INTO events (title_ar,title_en,body_ar,body_en,starts_at,place,link,created_at) VALUES (?,?,?,?,?,?,?,?)', [clip(post('title_ar'), 200) ?: clip(post('title_en'), 200), clip(post('title_en'), 200) ?: clip(post('title_ar'), 200), clip(post('body_ar'), 1500), clip(post('body_en'), 1500), $ts, clip(post('place'), 160), clip(post('link'), 255), now()]);
                break;
            case 'event_del':
                q('DELETE FROM events WHERE id = ?', [$id]);
                q("DELETE FROM post_translations WHERE kind='event' AND record_id=?",[$id]);
                break;
            case 'rev_sec': case 'rev_lib': case 'rev_all':
                if ($act!=='rev_lib') foreach (knowledge_entries('crop') as $r) {
                    if (!$r['reviewed_by'] && knowledge_visible($r) && ($act==='rev_all' || (int)$r['id']===$id)) {
                        q('UPDATE crop_sections SET reviewed_by=? WHERE id=? AND updated_at=?',[$me['id'],$r['id'],$r['updated_at']]);
                    }
                }
                if ($act!=='rev_sec') q("UPDATE library SET reviewed_by=? WHERE published=1 AND reviewed_by=0 AND (id=? OR ?='rev_all')",[$me['id'],$id,$act]);
                break;
            case 'switches':
                foreach (['ministry_on', 'voice_on', 'messaging_on'] as $f) set_setting('f_' . $f, post($f) === '1' ? '1' : '0');
                foreach (['ai_limit_visitor','ai_limit_tools_daily','ai_limit_chat_daily'] as $key) {
                    if (isset($_POST[$key])) set_setting($key, (string)max(0,(int)post($key)));
                }
                set_setting('tip_ar', clip(post('tip_ar'), 400)); set_setting('tip_en', clip(post('tip_en'), 400));
                set_setting('tagline_ar', clip(post('tagline_ar'), 160)); set_setting('tagline_en', clip(post('tagline_en'), 160));
                break;
        }
        flash('ok', t('saved')); redirect('/admin?tab=' . urlencode($tab));
    }
    ob_start();
    echo admin_nav($tab);
    $del = fn(string $a, int $id) => '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="link danger" name="act" value="' . $a . '" data-confirm="' . e(t('confirm_delete')) . '">' . e(t('delete')) . '</button></form>';
    if ($tab === 'dashboard') {
        $wk = now() - 7 * 86400; $n = fn(string $sql, array $a = []) => (int)val($sql, $a);
        $k = [
            [L('الأعضاء', 'Members'), $n('SELECT COUNT(*) FROM users'), $n('SELECT COUNT(*) FROM users WHERE created_at > ?', [$wk])],
            [L('الأسئلة', 'Questions'), $n('SELECT COUNT(*) FROM questions'), $n('SELECT COUNT(*) FROM questions WHERE created_at > ?', [$wk])],
            [L('الإجابات', 'Answers'), $n('SELECT COUNT(*) FROM answers'), $n('SELECT COUNT(*) FROM answers WHERE created_at > ?', [$wk])],
            [L('إعلانات نشطة', 'Active listings'), $n("SELECT COUNT(*) FROM listings WHERE status = 'active'"), $n('SELECT COUNT(*) FROM listings WHERE created_at > ?', [$wk])],
            [L('طلبات (Bidar Order)', 'Bidar Orders'), $n('SELECT COUNT(*) FROM orders'), $n('SELECT COUNT(*) FROM orders WHERE created_at > ?', [$wk])],
            [L('تشخيصات', 'Diagnoses'), $n('SELECT COUNT(*) FROM diagnoses'), $n('SELECT COUNT(*) FROM diagnoses WHERE created_at > ?', [$wk])],
            [L('أعمال خبراء منجزة', 'Expert jobs done'), $n("SELECT COUNT(*) FROM quotes WHERE status = 'done'"), 0],
            [L('استخدام المساعد الذكي (هذا الشهر)', 'AI uses (this month)'), $n('SELECT COUNT(*) FROM ai_log WHERE ts > ?', [now() - 30 * 86400]), 0],
        ];
        echo '<section class="card"><h2>'.e(L('المكتبة والبروتوكولات','Knowledge & protocols')).'</h2><nav class="pills">';
        foreach (knowledge_types()+['papers'=>L('الأوراق البحثية','Research papers')] as $key=>$label) {
            $count=$key==='papers'?count(paper_index()):count(knowledge_entries($key));
            echo '<a href="'.e(url('/admin?tab=knowledge&type='.$key)).'">'.e($label).' · '.$count.'</a>';
        }
        echo '</nav></section>';
        echo '<div class="grid2">'; foreach ($k as [$l, $a, $b]) echo '<div class="card"><div class="muted small">' . e($l) . '</div><div class="price big">' . $a . '</div>' . ($b ? '<div class="small">+' . $b . ' ' . e(L('آخر 7 أيام', 'last 7 days')) . '</div>' : '') . '</div>'; echo '</div>';
        echo '<div class="card"><h2>' . e(L('تصدير CSV', 'Export CSV')) . '</h2><p>';
        foreach (['users' => L('الأعضاء', 'Members'), 'questions' => L('الأسئلة', 'Questions'), 'listings' => L('الإعلانات', 'Listings'), 'orders' => L('الطلبات', 'Orders')] as $x => $l) echo '<a class="btn ghost small" href="' . e(url('/admin?tab=dashboard&csv=' . $x)) . '">' . e($l) . '</a> ';
        echo '</p><p class="small muted">' . e(L('أرقام التقدم حتى 10% من الإعلانات مباعة وغيرها تُقرأ من هنا.', 'Use these numbers to track progress against the launch targets.')) . '</p></div>';
        $top = all("SELECT crop, COUNT(*) c FROM questions WHERE crop <> '' GROUP BY crop ORDER BY c DESC LIMIT 5");
        if ($top) { echo '<div class="card"><h2>' . e(L('أكثر المحاصيل سؤالاً', 'Most asked crops')) . '</h2><ul class="rows">'; foreach ($top as $t) echo '<li>' . e(crop_name($t['crop'])) . ' · ' . (int)$t['c'] . '</li>'; echo '</ul></div>'; }
    } elseif ($tab === 'verify') {
        $rows = all("SELECT v.*,u.name,u.email,u.wilayat,u.expert_level,u.banned
            FROM verif_requests v JOIN users u ON u.id=v.user_id
            WHERE v.status='open' AND u.is_admin=0 ORDER BY v.id");
        echo view('admin_expert_requests',compact('rows'));
    } elseif ($tab === 'groups') {
        foreach (all("SELECT g.*, u.name AS uname FROM groups_ g LEFT JOIN users u ON u.id = g.admin_id WHERE g.status = 'pending' ORDER BY g.id") as $g) echo '<div class="card"><strong>' . e(gname($g)) . '</strong> <span class="muted small">' . e(implode(' · ', array_filter([(string)$g['uname'], crop_name((string)$g['crop']), wilayat_name((string)$g['wilayat'])]))) . '</span><p>' . e(pick($g, 'about')) . '</p> <span class="badge sand">' . e(L('بانتظار الموافقة', 'Pending')) . '</span><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$g['id'] . '"><button class="btn small" name="act" value="group_ok">' . e(t('adm_approve')) . '</button> <button class="btn small danger" name="act" value="group_no" data-confirm="' . e(L('رفض هذه المجموعة؟', 'Reject this group?')) . '">' . e(L('رفض', 'Reject')) . '</button></form></div>';
        ?><div class="card"><h2><?= e(L('مجموعة جديدة', 'New group')) ?></h2><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="group_new">
<div class="row2"><label>slug<input name="slug" dir="ltr"></label><label><?= e(t('f_crop')) ?><select name="crop"><option value=""></option><?= opts(crops(), '') ?></select></label></div>
<div class="row2"><label>العنوان<input name="name_ar"></label><label>Name<input name="name_en" dir="ltr"></label></div>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><option value=""></option><?= opts(wilayats(), '') ?></select></label>
<label>عن المجموعة<textarea name="about_ar" rows="2"></textarea></label><label>About<textarea name="about_en" rows="2" dir="ltr"></textarea></label><button class="btn"><?= e(t('save')) ?></button></form></div>
<?php } elseif ($tab === 'alerts') { ?>
<div class="card"><h2><?= e(L('تنبيه جديد (رسمي أو طقس)', 'New alert (official or weather)')) ?></h2><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="alert_new">
<div class="row2"><label><?= e(L('النوع', 'Type')) ?><select name="kind"><option value="ministry"><?= e(L('رسمي', 'Official')) ?></option><option value="weather"><?= e(L('طقس', 'Weather')) ?></option></select></label><label><?= e(t('f_wilayat')) ?> (<?= e(L('فارغ = كل عُمان', 'blank = all Oman')) ?>)<select name="wilayat"><option value=""></option><?= opts(wilayats(), '') ?></select></label></div>
<label>العنوان<input name="title_ar"></label><label>Title<input name="title_en" dir="ltr"></label><label>التفاصيل<textarea name="body_ar" rows="3"></textarea></label><label>Details<textarea name="body_en" rows="3" dir="ltr"></textarea></label>
<label><?= e(L('عدد أيام العرض (فارغ = حتى الحذف)', 'Days to show (blank = until deleted)')) ?><input name="days" inputmode="numeric" dir="ltr"></label><button class="btn"><?= e(t('save')) ?></button></form></div>
<ul class="rows card"><?php foreach (all('SELECT * FROM alerts ORDER BY id DESC LIMIT 30') as $a): ?><li><span class="badge sand"><?= e($a['kind']) ?></span> <?= e(pick($a, 'title')) ?> <?= $del('alert_del', (int)$a['id']) ?></li><?php endforeach; ?></ul>
<?php } elseif ($tab === 'events') { ?>
<div class="card"><h2><?= e(L('فعالية جديدة', 'New event')) ?></h2><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="event_new">
<label>العنوان<input name="title_ar"></label><label>Title<input name="title_en" dir="ltr"></label><div class="row2"><label><?= e(L('التاريخ', 'Date')) ?><input type="date" name="date" required></label><label><?= e(L('المكان', 'Place')) ?><input name="place"></label></div>
<label>التفاصيل<textarea name="body_ar" rows="2"></textarea></label><label>Details<textarea name="body_en" rows="2" dir="ltr"></textarea></label><label>Link<input name="link" dir="ltr" placeholder="https://"></label><button class="btn"><?= e(t('save')) ?></button></form></div>
<ul class="rows card"><?php foreach (all('SELECT * FROM events ORDER BY starts_at DESC LIMIT 30') as $x): ?><li><?= e(fmt_date((int)$x['starts_at'])) ?> · <?= e(pick($x, 'title')) ?> <?= $del('event_del', (int)$x['id']) ?></li><?php endforeach; ?></ul>
<?php } elseif ($tab === 'review') {
        $secs = array_filter(knowledge_entries('crop'),fn($r)=>!$r['reviewed_by'] && knowledge_visible($r));
        $libs = all('SELECT id, name_ar, name_en FROM library WHERE reviewed_by = 0 AND published = 1 ORDER BY id');
        echo '<div class="notice">' . e(L('المحتوى الأولي مسوّدة. اضغط «تمت المراجعة» بعد أن يراجعه خبير، فتختفي ملاحظة «مسودة بانتظار مراجعة خبير» عنه.', 'Starter content is a draft. Press "Reviewed" once an expert has checked it; the "draft awaiting expert review" note then disappears.')) . '</div>';
        if ($secs || $libs) echo '<form method="post">' . csrf_field() . '<button class="btn small" name="act" value="rev_all" data-confirm="' . e(L('هل راجع خبير كل المسودات فعلاً؟ ستختفي علامة «مسودة» عنها جميعاً.', 'Has an expert really checked every draft? The “draft” label disappears from all of them.')) . '">' . e(L('تعليم كل المسودات كمراجَعة', 'Mark all drafts reviewed')) . '</button></form>';
        echo '<ul class="rows card">';
        foreach ($secs as $s) echo '<li>' . e(crop_name($s['crop']) . ' / ' . $s['section']) . ' <form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$s['id'] . '"><button class="link" name="act" value="rev_sec">' . e(L('تمت المراجعة', 'Reviewed')) . '</button></form></li>';
        foreach ($libs as $s) echo '<li>' . e(L($s['name_ar'], $s['name_en'])) . ' <form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$s['id'] . '"><button class="link" name="act" value="rev_lib">' . e(L('تمت المراجعة', 'Reviewed')) . '</button></form></li>';
        if (!$secs && !$libs) echo '<li>' . e(L('كل المحتوى مراجَع.', 'All content is reviewed.')) . '</li>';
        echo '</ul>';
    } else { ?>
<form method="post" class="card form"><?= csrf_field() ?><input type="hidden" name="act" value="switches">
<h2><?= e(L('مفاتيح الميزات (تُفعَّل عند الجاهزية)', 'Feature switches (turn on when ready)')) ?></h2>
<?php foreach (['ministry_on' => L('مسار سؤال الوزارة', 'Ask-the-Ministry route'), 'voice_on' => L('الملاحظات الصوتية', 'Voice notes'), 'messaging_on' => L('الرسائل داخل التطبيق', 'In-app messaging')] as $k => $n): ?><label class="check"><input type="checkbox" name="<?= e($k) ?>" value="1" <?= feature($k) ? 'checked' : '' ?>> <span><?= e($n) ?></span></label><?php endforeach; ?>
<h2><?= e(L('حدود الذكاء الاصطناعي','AI allowances')) ?></h2>
<div class="row2">
<label><?= e(L('ردود المحادثة لكل عضو يومياً','Daily chat replies per member')) ?><input type="number" min="0" required name="ai_limit_chat_daily" value="<?= e(setting('ai_limit_chat_daily',(string)AI_CHAT_DAILY_DEFAULT)) ?>" inputmode="numeric"></label>
<label><?= e(L('استخدامات أدوات الذكاء الاصطناعي الأخرى لكل عضو يومياً','Daily uses of other AI tools per member')) ?><input type="number" min="0" required name="ai_limit_tools_daily" value="<?= e((string)ai_daily_tool_limit()) ?>" inputmode="numeric"></label>
</div>
<p class="hint"><?= e(L('تتجدد الحصتان عند منتصف الليل بتوقيت عُمان. تُحتسب مسودات الخرائط ضمن الأدوات الأخرى. أدخل صفراً لردود المحادثة لإيقافها أو لاستخدامات الأدوات الأخرى لإيقاف كل أدوات الذكاء الاصطناعي للأعضاء العاديين.',
    'Both allowances reset at midnight in Oman. Map drafts count towards other tools. Set chat replies to zero to disable chat, or other tool uses to zero to disable all AI for regular members.')) ?></p>
<label><?= e(L('حد الزائر','Guest AI limit')) ?><input type="number" min="0" required name="ai_limit_visitor" value="<?= e(setting('ai_limit_visitor', '1')) ?>" inputmode="numeric"></label>
<h2><?= e(L('نصيحة الموسم على الصفحة الرئيسية', 'Seasonal tip on the home page')) ?></h2>
<label>بالعربية<textarea name="tip_ar" rows="2"><?= e(setting('tip_ar', '')) ?></textarea></label><label>English<textarea name="tip_en" rows="2" dir="ltr"><?= e(setting('tip_en', '')) ?></textarea></label>
<h2><?= e(L('الشعار النصي (للتوسع لدول أخرى)', 'Tagline (for other countries)')) ?></h2>
<label>بالعربية<input name="tagline_ar" value="<?= e(setting('tagline_ar', '')) ?>"></label><label>English<input name="tagline_en" value="<?= e(setting('tagline_en', '')) ?>" dir="ltr"></label>
<button class="btn"><?= e(t('save')) ?></button></form>
<?php }
    page(t('admin'), ob_get_clean(), ['noindex' => true]);
}
