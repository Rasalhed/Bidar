<?php
declare(strict_types=1);

/* Heal your plant (عالج نبتتك): photo -> AI suggestion -> library page -> treatment types -> licensed shops -> expert confirmation. Spec #36, #39, #12, #48. */

function lib_match(string $hint, string $name): string
{
    if ($hint !== '' && val('SELECT COUNT(*) FROM library WHERE slug = ?', [$hint])) return $hint;
    if (mb_strlen($name) >= 4) {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($name, 0, 40)) . '%';
        $s = val("SELECT slug FROM library WHERE name_en LIKE ? ESCAPE '!' OR name_ar LIKE ? ESCAPE '!' LIMIT 1", [$like, $like]);
        if ($s) return (string)$s;
    }
    return '';
}
function conf_label(string $c): string { return ['high' => L('ثقة عالية', 'High confidence'), 'medium' => L('ثقة متوسطة', 'Medium confidence'), 'low' => L('ثقة منخفضة', 'Low confidence')][$c] ?? ''; }
function treat_label(string $t): string
{
    return ['natural' => L('طبيعية', 'Natural'), 'biological' => L('حيوية', 'Biological'), 'cultural' => L('زراعية (الري والتقليم والنظافة)', 'Cultural (watering, pruning, hygiene)'), 'chemical' => L('كيميائية (عبر محل مرخص)', 'Chemical (through a licensed shop)')][$t] ?? $t;
}

function h_heal(): void
{
    $u = current_user(); $crop = qs('crop', post('crop')); $err = [];
    if (is_post()) {
        $u = require_login(); csrf_check();
        if (!isset(crops()[$crop])) $err[] = t('err_crop');
        if (throttle_count('heal:' . $u['id'], 3600) >= 10) $err[] = t('err_toomany');
        $photos = $err ? [] : save_photos('photos', 4, $err);
        if (!$err && !$photos) $err[] = L('أرفق صورة واضحة للنبتة المصابة.', 'Attach a clear photo of the affected plant.');
        if (!$err) {
            throttle_hit('heal:' . $u['id']);
            $note = clip(post('note'), 1000);
            $abs = array_map(fn($p) => PUBLIC_DIR . '/uploads/' . $p, $photos);
            $r = ai_run($u, 'heal', 'Crop: ' . crop_name($crop) . '. Wilayat: ' . wilayat_name((string)$u['wilayat']) . '. Note from the grower: ' . $note, $abs);
            $res = ''; $slug = ''; $conf = ''; $second = ''; $status = 'review';
            if ($r['ok']) { $p = ai_parse_heal($r['text']); $res = json_encode($p, JSON_UNESCAPED_UNICODE); $slug = lib_match($p['library_hint'], $p['diagnosis']); $conf = $p['confidence']; $second = $p['second']; $status = 'ai'; }
            $id = ins('INSERT INTO diagnoses (user_id,crop,note,wilayat,result,library_slug,confidence,second_guess,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [$u['id'], $crop, $note, $u['wilayat'], $res, $slug, $conf, $second, $status, now()]);
            attach_photos('DG', $id, $photos);
            if (!$r['ok']) flash('info', ai_error_text($r['error']) . ' ' . L('أُرسلت صورتك إلى الخبراء للمراجعة.', 'Your photo was sent to the experts for review.'));
            redirect('/heal/' . $id);
        }
    }
    $chips = array_merge(array_keys(page_crops()), ['veg', 'orn', 'other']);
    $sel = isset(crops()[$crop]) ? $crop : 'date';
    ob_start(); ?>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="stack"<?= $u ? '' : ' action="' . e(url('/login?next=/heal')) . '"' ?>><?= csrf_field() ?>
<div style="display:flex;flex-direction:column;gap:8px"><h1 style="margin:0;font-size:20px"><?= e(L('ما النبتة المصابة؟', 'Which plant is affected?')) ?></h1>
<?php $main = ['date', 'lemon', 'mango', 'grape', 'sidr', 'other']; $rest = array_values(array_filter($chips, fn($k) => !in_array($k, $main, true) && isset(crops()[$k]))); $chip = fn($k) => '<label class="chipopt"><input type="radio" name="crop" value="' . e($k) . '" ' . ($sel === $k ? 'checked' : '') . ' required><span>' . e(crop_name($k)) . '</span></label>'; ?>
<fieldset class="chips"><legend class="sr"><?= e(t('f_crop')) ?></legend><?php foreach ($main as $k) if (isset(crops()[$k])) echo $chip($k); ?>
<details class="morechips"<?= in_array($sel, $rest, true) ? ' open' : '' ?>><summary><?= e(L('محاصيل أخرى', 'More crops')) ?></summary><div class="chips"><?php foreach ($rest as $k) echo $chip($k); ?></div></details></fieldset></div>
<?php if ($u): ?>
<label class="viewfinder"><span class="frame"><?= e(L('ضع الورقة المصابة داخل الإطار', 'Put the affected leaf inside the frame')) ?><br><?= e(L('اضغط هنا لالتقاط صورة', 'Tap here to take a photo')) ?></span><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" capture="environment" data-max="4" id="healcam"></label>
<?php else: ?>
<a class="viewfinder" href="<?= e(url('/login?next=' . rawurlencode('/heal'))) ?>"><span class="frame"><?= e(L('ضع الورقة المصابة داخل الإطار', 'Put the affected leaf inside the frame')) ?></span></a>
<?php endif; ?>
<ul class="tips"><li><?= e(L('صوّر الجزء المصاب عن قرب وفي ضوء النهار', 'Photograph the affected part close up, in daylight')) ?></li><li><?= e(L('صورة واحدة واضحة أفضل من عدة صور مهزوزة', 'One clear photo is better than several blurred ones')) ?></li></ul>
<?php if ($u): ?>
<details class="card" style="padding:12px 16px"><summary class="small"><?= e(L('أضف ملاحظة (اختياري): ماذا تلاحظ؟ منذ متى؟', 'Add a note (optional): what do you see, and since when?')) ?></summary><textarea name="note" rows="3" maxlength="1000" style="margin-top:10px" aria-label="<?= e(L('ماذا تلاحظ؟ منذ متى؟', 'What do you see, and since when?')) ?>"></textarea></details>
<div class="caprow"><button class="btn" type="submit"><?= icon('cam') ?><?= e(ai_enabled() ? L('حلّل الصورة', 'Analyse photo') : L('أرسل للمراجعة', 'Submit for review')) ?></button>
<label class="btn ghost sq" aria-label="<?= e(L('اختر من المعرض', 'Choose from gallery')) ?>" title="<?= e(L('اختر من المعرض', 'Choose from gallery')) ?>"><?= icon('image') ?><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="4" hidden></label></div>
<p class="quota"><?= e(ai_enabled() ? L('التشخيص اقتراح من الذكاء الاصطناعي وقد يخطئ؛ اطلب تأكيد خبير.', 'The diagnosis is an AI suggestion and can be wrong: ask an expert to confirm.') : L('المساعد الذكي غير مفعّل بعد: ستُرسل صورتك إلى خبرائنا للمراجعة.', 'The AI helper is not connected yet: your photo goes to our experts for review.')) ?></p>
<?php else: ?>
<div class="caprow"><a class="btn" href="<?= e(url('/login?next=' . rawurlencode('/heal'))) ?>"><?= icon('cam') ?><?= e(L('سجّل دخولك لالتقاط صورة', 'Log in to take a photo')) ?></a></div>
<p class="quota"><a href="<?= e(url('/signup')) ?>"><?= e(t('signup_btn')) ?></a> · <?= e(L('يمكنك تصفّح المكتبة بحرية.', 'You can browse the library freely.')) ?></p>
<?php endif; ?>
<div class="notice"><?= e(t('no_doses_note')) ?></div>
</form>
<section class="stack" style="margin-top:22px"><?= sh(L('أو ابحث بالأعراض', 'Or search by symptoms'), '/library', L('المكتبة', 'Library')) ?>
<form class="sbox" action="<?= e(url('/library')) ?>" method="get"><?= icon('search') ?><input name="s" placeholder="<?= e(L('ما الأعراض التي لاحظتها؟','What symptoms do you see?')) ?>" aria-label="<?= e(t('search')) ?>"><input type="hidden" name="crop" value="<?= e(isset(page_crops()[$crop]) ? $crop : '') ?>"><button type="submit"><?= e(t('search')) ?></button></form>
<p class="small"><a href="<?= e(url('/heal/mine')) ?>"><?= e(L('تشخيصاتي السابقة', 'My past diagnoses')) ?></a> · <a href="<?= e(url('/heal/treatments')) ?>"><?= e(L('خيارات العلاج', 'Treatment options')) ?></a> · <a href="<?= e(url('/heal/shops')) ?>"><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></a></p></section>
<?php page(L('عالج نبتتك', 'Heal your plant'), ob_get_clean(), ['noindex' => true, 'head' => ['title' => L('عالج نبتتك', 'Heal your plant'), 'back' => '/', 'action' => '<span class="muted small" style="padding-inline-end:8px">' . e(L('الخطوة 1 من 3', 'Step 1 of 3')) . '</span>']]);
}

function diag_status_badge(array $d): string
{
    $m = ['ai' => [L('اقتراح آلي', 'AI suggestion'), 'sand'], 'review' => [L('بانتظار خبير', 'Waiting for an expert'), 'sand'], 'confirmed' => [L('مؤكد من خبير', 'Expert-confirmed'), 'ok'], 'corrected' => [L('صححه خبير', 'Corrected by an expert'), 'ok']];
    $x = $m[$d['status']] ?? [$d['status'], 'sand'];
    return '<span class="badge ' . $x[1] . '">' . e($x[0]) . '</span>';
}

function h_heal_mine(): void
{
    $u = require_login();
    $rows = all('SELECT * FROM diagnoses WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$u['id']]);
    ob_start();
    echo '<div class="head"><h1>' . e(L('تشخيصاتي السابقة', 'My past diagnoses')) . '</h1><a class="btn" href="' . e(url('/heal')) . '">' . e(L('تشخيص جديد', 'New diagnosis')) . '</a></div>';
    if (!$rows) echo '<div class="card center"><p>' . e(t('none_yet')) . '</p></div>';
    echo '<div class="list">';
    foreach ($rows as $d) {
        $ph = photos_of('DG', (int)$d['id']); $r = json_decode((string)$d['result'], true) ?: [];
        echo '<a class="qcard" href="' . e(url('/heal/' . $d['id'])) . '">' . ($ph ? '<img src="' . e(photo_url($ph[0]['path'])) . '" alt="">' : '') . '<div><strong>' . e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : crop_name($d['crop'])) . '</strong> ' . diag_status_badge($d) . '<div class="muted small">' . e(crop_name($d['crop'])) . ' · ' . e(ago((int)$d['created_at'])) . '</div></div></a>';
    }
    echo '</div>';
    page(L('تشخيصاتي', 'My diagnoses'), ob_get_clean(), ['noindex' => true]);
}

function shop_list(string $wilayat): array
{
    return all("SELECT id,name,shop_name,phone,wilayat FROM users WHERE seller_verified = 1 AND banned = 0 ORDER BY (wilayat = ?) DESC, id", [$wilayat]);
}
function maps_link(array $shop): string { return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(($shop['shop_name'] !== '' ? $shop['shop_name'] : $shop['name']) . ' ' . wilayat_name((string)$shop['wilayat']) . ' Oman'); }

function h_heal_view(int $id): void
{
    $u = require_login();
    $d = one('SELECT d.*, o.name AS oname FROM diagnoses d JOIN users o ON o.id = d.user_id WHERE d.id = ?', [$id]);
    $expert = is_expert($u) || $u['is_admin'];
    if (!$d || ((int)$d['user_id'] !== (int)$u['id'] && !($expert && in_array($d['status'], ['review', 'confirmed', 'corrected'], true)))) { not_found(); return; }
    $own = (int)$d['user_id'] === (int)$u['id'];
    if (is_post() && $own) {
        csrf_check();
        if (post('act') === 'request') { q("UPDATE diagnoses SET status = 'review' WHERE id = ? AND status = 'ai'", [$id]); flash('ok', L('أُرسل الطلب إلى الخبراء.', 'Sent to the experts.')); }
        if (post('act') === 'helped') { q('UPDATE diagnoses SET helped = ? WHERE id = ?', [post('v') === '1' ? 1 : 2, $id]); flash('ok', L('شكراً لملاحظتك.', 'Thanks for your feedback.')); }
        redirect('/heal/' . $id);
    }
    $r = json_decode((string)$d['result'], true) ?: [];
    $lib = $d['library_slug'] !== '' ? one('SELECT slug,name_ar,name_en FROM library WHERE slug = ?', [$d['library_slug']]) : null;
    $shops = array_slice(shop_list((string)$d['wilayat']), 0, 5);
    $ph = photos_of('DG', $id);
    $pct = ['high' => 87, 'medium' => 60, 'low' => 30][(string)$d['confidence']] ?? 0;
    $buy = all("SELECT * FROM listings WHERE status = 'active' AND category IN ('supplies','fert') AND (wilayat = ? OR ? = '') ORDER BY id DESC LIMIT 2", [(string)$d['wilayat'], (string)$d['wilayat']]);
    ob_start(); ?>
<div class="stack">
<div style="display:flex;gap:12px;align-items:center">
<span style="width:84px;height:84px;border-radius:14px;background:#DCE7D6;overflow:hidden;flex:none;display:flex;align-items:center;justify-content:center"><?php if ($ph): ?><img src="<?= e(photo_url($ph[0]['path'])) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= botanical((string)$d['crop']) ?><?php endif; ?></span>
<div style="display:flex;flex-direction:column;gap:4px;min-width:0">
<span style="font-size:12px;color:var(--blue2);font-weight:700"><?= e($r ? L('التشخيص المرجّح · اقتراح الذكاء الاصطناعي', 'Likely diagnosis · AI suggestion') : L('بانتظار مراجعة الخبراء', 'Waiting for expert review')) ?></span>
<h1 style="margin:0;font-size:20px"><?= e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : crop_name((string)$d['crop'])) ?></h1>
<span class="muted small"><?= e(crop_name($d['crop'])) ?> · <?= e(wilayat_name((string)$d['wilayat'])) ?> · <?= e(ago((int)$d['created_at'])) ?><?= !$own ? ' · ' . e($d['oname']) : '' ?></span>
<span><?= diag_status_badge($d) ?></span></div></div>
<?php if ($r && $pct): ?><div style="display:flex;flex-direction:column;gap:6px"><div style="display:flex;justify-content:space-between;font-size:12px"><b><?= e(conf_label((string)$d['confidence'])) ?></b></div><div class="confbar"><span style="width:<?= $pct ?>%"></span></div>
<?php if ($d['second_guess'] !== ''): ?><span class="muted small"><?= e(L('احتمال آخر', 'Other possibility')) ?>: <?= e($d['second_guess']) ?></span><?php endif; ?></div><?php endif; ?>
<?php if (count($ph) > 1): ?><?= gallery('DG', $id) ?><?php endif; ?>
<?php if (trim((string)$d['note']) !== ''): ?><p class="small" style="margin:0"><b><?= e(L('ملاحظتك', 'Your note')) ?>:</b> <?= e($d['note']) ?></p><?php endif; ?>
<?php if (($r['explanation'] ?? '') !== '' || $lib): ?><section class="card" style="display:flex;flex-direction:column;gap:8px;margin:0"><b><?= e(L('الأعراض', 'Symptoms')) ?></b><?php if (($r['explanation'] ?? '') !== ''): ?><div class="prose" style="font-size:14px"><?= nl2p($r['explanation']) ?></div><?php endif; ?>
<?php if ($lib): ?><a href="<?= e(url('/library/' . $lib['slug'])) ?>" style="font-size:13px;font-weight:700;text-decoration:none"><?= e(L('المزيد في مكتبة الآفات: ', 'More in the pest library: ') . L($lib['name_ar'], $lib['name_en'])) ?></a><?php endif; ?></section><?php endif; ?>
<?php if (in_array($d['status'], ['confirmed', 'corrected'], true)): ?><div class="aibox" style="background:var(--gwash)"><span class="k" style="color:var(--g)"><?= icon('shield') ?><?= e(L('رأي الخبير', 'Expert opinion')) ?></span><p><?= e((string)$d['confirm_note']) ?></p></div><?php endif; ?>
<section class="ttabs"><b style="font-size:16px"><?= e(L('طرق العلاج', 'Treatment')) ?></b>
<input type="radio" name="tt" id="tt1" checked hidden><input type="radio" name="tt" id="tt2" hidden><input type="radio" name="tt" id="tt3" hidden>
<div class="seg" role="tablist"><label for="tt1"><?= e(L('طبيعي', 'Natural')) ?></label><label for="tt2"><?= e(L('حيوي', 'Biological')) ?></label><label for="tt3"><?= e(L('كيميائي', 'Chemical')) ?></label></div>
<div class="tp tp1"><ul class="tips" style="font-size:14px;color:inherit"><li><?= e(L('أزل الأجزاء الجافة والمصابة وتخلّص منها بعيداً عن المزرعة', 'Remove dry and affected parts and dispose of them away from the farm')) ?></li><li><?= e(L('حافظ على التهوية الجيدة ونظّم الري وحسّن الصرف', 'Keep good airflow, regulate watering and improve drainage')) ?></li><li><?= e(L('علّق مصائد صفراء لاصقة لمراقبة مستوى الإصابة', 'Hang yellow sticky traps to watch the level of infestation')) ?></li></ul></div>
<div class="tp tp2"><ul class="tips" style="font-size:14px;color:inherit"><li><?= e(L('حافظ على الأعداء الحيويين للآفة (مثل أسد المن والدعسوقة) بتجنّب الرش العشوائي', 'Protect the pest\'s natural enemies (such as lacewings and ladybirds) by avoiding random spraying')) ?></li><li><?= e(L('اسأل خبيراً عن المستحضرات الحيوية المسجّلة المناسبة لمزرعتك', 'Ask an expert about registered biological products suited to your farm')) ?></li></ul></div>
<div class="tp tp3"><p style="margin:0;font-size:14px;line-height:1.8"><?= e(L('المكافحة الكيميائية تتم عبر حملات الجهات الرسمية في ولايتك، أو بنصيحة محل زراعي مرخّص.', 'Chemical control is done through official campaigns in your wilayat, or on the advice of a licensed farm shop.')) ?> <b><?= e(L('بيدار لا تعطي جرعات للمبيدات ولا تبيعها.', 'Bidar gives no pesticide doses and does not sell pesticides.')) ?></b></p>
<?php if ($shops): ?><div class="sh" style="margin:6px 0 0"><h2><?= e(L('استشر محلاً مرخّصاً بالقرب منك', 'Ask a licensed shop near you')) ?></h2><span class="muted small"><?= e(L('مرتبة حسب القرب', 'By distance')) ?></span></div>
<?php foreach (array_slice($shops, 0, 3) as $sp): ?><div class="card" style="display:flex;flex-direction:column;gap:10px;margin:0"><div><b><?= e($sp['shop_name'] !== '' ? $sp['shop_name'] : $sp['name']) ?></b><span class="vline"><?= icon('shield') ?><?= e(L('مرخّص · سجل تجاري موثّق', 'Licensed · verified CR')) ?> · <?= e(wilayat_name((string)$sp['wilayat'])) ?></span></div>
<div style="display:flex;gap:8px"><?php if ($own): ?><a class="btn small" style="flex:1" href="<?= e(url('/heal/shops?d=' . $id)) ?>"><?= icon('send') ?><?= e(L('شارك تشخيصي', 'Share my diagnosis')) ?></a><?php endif; ?><a class="btn ghost small" href="tel:+<?= e($sp['phone']) ?>" aria-label="<?= e(L('اتصال بالمحل', 'Call the shop')) ?>"><?= e(L('اتصل', 'Call')) ?></a><a class="btn ghost small" href="<?= e(maps_link($sp)) ?>" target="_blank" rel="noopener"><?= icon('pin') ?><?= e(L('الاتجاهات', 'Directions')) ?></a></div></div><?php endforeach; ?>
<p class="muted small" style="margin:0"><?= e(L('بعد أيام سنسألك: هل ساعدتك نصيحة المحل؟ · تبقى استشارة خبير موثّق متاحة كرأي ثانٍ مستقل.', 'After a few days we will ask: did the shop\'s advice help? · A verified expert stays available as an independent second opinion.')) ?></p><?php endif; ?></div>
<div class="notice"><?= e(L('استخدم أي منتج فقط حسب الإرشادات على الملصق، واستشر خبيراً موثّقاً.', 'Use any product only as directed on the label, and ask a verified expert.')) ?></div>
</section>
<?php if ($buy): ?><section><?= sh(L('أين تشتري بالقرب منك', 'Where to buy near you'), '/market?cat=supplies', L('السوق', 'Marketplace')) ?><?php foreach ($buy as $b) echo mini_listing($b); ?></section><?php endif; ?>
<?php if ($own && (int)$d['helped'] === 0 && (int)$d['followup_at'] > 0): ?><div class="card"><strong><?= e(L('هل ساعدك نصح المحل؟', 'Did the shop\'s advice help?')) ?></strong>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="act" value="helped"><button class="btn small" name="v" value="1"><?= e(L('نعم', 'Yes')) ?></button> <button class="btn ghost small" name="v" value="0"><?= e(L('لا', 'No')) ?></button></form></div><?php endif; ?>
<div style="display:flex;flex-direction:column;gap:10px">
<?php if ($own && $d['status'] === 'ai'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="request"><button class="btn block" type="submit"><?= icon('shield') ?><?= e(L('اطلب تأكيد خبير', 'Ask an expert to confirm')) ?></button></form><?php endif; ?>
<a class="btn ghost block" href="<?= e(url('/heal?crop=' . $d['crop'])) ?>"><?= e(L('فحص صورة أخرى', 'Check another photo')) ?></a>
<a class="center-link" href="<?= e(url('/ask?crop=' . $d['crop'])) ?>"><?= e(L('اسأل المجتمع والخبراء', 'Ask the community and experts')) ?></a>
<?php if ($expert && !$own && $d['status'] === 'review'): ?><a class="btn" href="<?= e(url('/heal/expert')) ?>"><?= e(L('اذهب إلى قائمة المراجعة', 'Go to the review queue')) ?></a><?php endif; ?>
</div>
</div>
<?php page(L('تشخيص', 'Diagnosis'), ob_get_clean(), ['noindex' => true, 'head' => ['title' => L('عالج نبتتك', 'Heal your plant'), 'back' => '/heal/mine', 'action' => '<span class="muted small" style="padding-inline-end:8px">' . e(L('الخطوة 3 من 3', 'Step 3 of 3')) . '</span>']]);
}

function h_heal_treatments(): void
{
    ob_start(); ?>
<h1><?= e(L('خيارات العلاج', 'Treatment options')) ?></h1>
<p class="muted"><?= e(L('ندرّج العلاج من الأخف إلى الأشد. ابدأ دائماً من الأعلى، ولا تنتقل إلى الكيميائي إلا بعد التأكد من التشخيص.', 'We order treatment from gentlest to strongest. Always start at the top and move to chemicals only after the diagnosis is sure.')) ?></p>
<?php foreach ([
    [L('1. الوقاية والإجراءات الزراعية', '1. Prevention and cultural measures'), L('النظافة، إزالة الأجزاء المصابة، تحسين الصرف وتنظيم الري، التقليم للتهوية، أدوات نظيفة.', 'Hygiene, removing affected parts, better drainage and watering, pruning for airflow, clean tools.')],
    [L('2. العلاجات الطبيعية', '2. Natural measures'), L('المصائد اللاصقة، إزالة الحشرات باليد أو بالماء، المهاد، تحسين التربة بالمادة العضوية.', 'Sticky traps, removing insects by hand or with water, mulch, improving soil with organic matter.')],
    [L('3. العلاجات الحيوية', '3. Biological measures'), L('أعداء طبيعيون ومنتجات حيوية متوفرة في المحلات المرخصة.', 'Natural enemies and biological products sold in licensed shops.')],
    [L('4. العلاجات الكيميائية', '4. Chemical measures'), L('عبر محل مرخص من الوزارة فقط: يصف المحل المنتج المناسب ويتحمل مسؤولية نصيحته وفق ترخيصه. اتبع ملصق المنتج دائماً. لا تقدم بيدار جرعات ولا تأخذ عمولة على المبيدات.', 'Only through a Ministry-licensed shop: the shop advises the right product and is responsible for its advice under its licence. Always follow the product label. Bidar gives no doses and takes no commission on pesticides.')],
] as [$h, $b]): ?><div class="card"><h2 style="margin-top:0"><?= e($h) ?></h2><p><?= e($b) ?></p></div><?php endforeach; ?>
<a class="btn" href="<?= e(url('/heal/shops')) ?>"><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></a>
<?php page(L('خيارات العلاج', 'Treatment options'), ob_get_clean());
}

/** Ask a licensed shop (#39): shops by distance, call, directions, and "Share my diagnosis" on the member's tap only. */
function h_heal_shops(): void
{
    $u = current_user();
    $did = (int)qs('d', post('d')); $err = [];
    $mine = $u ? all("SELECT id, crop, created_at FROM diagnoses WHERE user_id = ? ORDER BY id DESC LIMIT 10", [$u['id']]) : [];
    if (is_post()) {
        $u = require_login(); csrf_check();
        $d = one('SELECT * FROM diagnoses WHERE id = ? AND user_id = ?', [(int)post('d'), $u['id']]);
        $shop = one('SELECT id, name, shop_name, phone FROM users WHERE id = ? AND seller_verified = 1 AND banned = 0', [(int)post('shop')]);
        if (!$d || !$shop) $err[] = L('اختر تشخيصاً ومحلاً.', 'Choose a diagnosis and a shop.');
        if (post('agree') !== '1') $err[] = L('يجب الموافقة على مشاركة التشخيص.', 'You must agree to share the diagnosis.');
        if (!$err) {
            $tok = $d['share_token'] !== '' ? $d['share_token'] : bin2hex(random_bytes(16));
            q('UPDATE diagnoses SET share_token = ?, followup_at = ? WHERE id = ?', [$tok, now() + 4 * 86400, $d['id']]);
            $r = json_decode((string)$d['result'], true) ?: [];
            $msg = sprintf(L("السلام عليكم، أود استشارتكم عبر بيدار.\nالمحصول: %s\nالولاية: %s\nالتشخيص المحتمل: %s (%s)\nاحتمال ثانٍ: %s\nالصورة: %s\n(اقتراح آلي من بيدار وليس تشخيصاً مؤكداً)", "Hello, I would like your advice through Bidar.\nCrop: %s\nWilayat: %s\nLikely diagnosis: %s (%s)\nSecond possibility: %s\nPhoto: %s\n(AI suggestion from Bidar, not a confirmed diagnosis)"),
                crop_name($d['crop']), wilayat_name((string)$d['wilayat']), (string)($r['diagnosis'] ?? '-'), conf_label((string)$d['confidence']), $d['second_guess'] !== '' ? $d['second_guess'] : '-', rtrim((string)cfg('base_url', ''), '/') . url('/share/' . $tok));
            redirect('https://wa.me/' . $shop['phone'] . '?text=' . rawurlencode($msg));
        }
    }
    $shops = shop_list((string)($u['wilayat'] ?? ''));
    ob_start(); ?>
<h1><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></h1>
<div class="notice"><?= e(L('محلات مرخصة من الوزارة لبيع المبيدات. يقدّم المحل النصيحة ويبيع المنتج، وتتحمل المحلات مسؤولية نصيحتها وفق ترخيصها. بيدار تربطك بها فقط ولا تأخذ عمولة على المبيدات. المحلات مرتبة حسب القرب لا حسب الدفع.', 'Shops licensed by the Ministry to sell pesticides. The shop gives the advice and sells the product, and is responsible for its advice under its licence. Bidar only connects you and takes no commission on pesticides. Shops are ordered by distance, never by payment.')) ?></div>
<?= errs($err) ?>
<?php if (!$shops): ?><div class="card center"><p><?= e(L('لا محلات موثقة بعد.', 'No verified shops yet.')) ?></p></div><?php endif; ?>
<?php foreach ($shops as $s): ?><div class="card"><div class="head"><div><strong><?= e($s['shop_name'] !== '' ? $s['shop_name'] : $s['name']) ?></strong><div class="muted small"><?= e(wilayat_name((string)$s['wilayat'])) ?></div></div>
<div class="cta"><?php if ($u): ?><a class="btn small" href="tel:+<?= e($s['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a><?php endif; ?><a class="btn ghost small" href="<?= e(maps_link($s)) ?>" target="_blank" rel="noopener"><?= e(L('الاتجاهات', 'Directions')) ?></a></div></div>
<?php if ($u && $mine): ?><details><summary><?= e(L('شارك تشخيصي', 'Share my diagnosis')) ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="shop" value="<?= (int)$s['id'] ?>">
<label><?= e(L('التشخيص', 'Diagnosis')) ?><select name="d"><?php foreach ($mine as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $did === (int)$m['id'] ? 'selected' : '' ?>><?= e(crop_name($m['crop']) . ' · ' . ago((int)$m['created_at'])) ?></option><?php endforeach; ?></select></label>
<label class="check"><input type="checkbox" name="agree" value="1"> <span><?= e(L('أوافق على مشاركة الصورة والتشخيص مع هذا المحل. نصيحة المحل ومنتجاته مسؤوليته وفق ترخيصه، وبيدار تربطك به فقط.', 'I agree to share the photo and diagnosis with this shop. Treatment advice and products are the shop\'s responsibility under its licence; Bidar only connects me.')) ?></span></label>
<button class="btn small" type="submit"><?= e(L('افتح واتساب', 'Open WhatsApp')) ?></button></form></details><?php endif; ?></div><?php endforeach; ?>
<?php if (!$u): ?><p class="notice"><a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a> <?= e(L('لعرض أرقام المحلات ومشاركة تشخيصك.', 'to see shop numbers and share your diagnosis.')) ?></p><?php endif; ?>
<?php page(L('اسأل محلاً مرخصاً', 'Ask a licensed shop'), ob_get_clean(), ['noindex' => true]);
}

/** Public read-only page opened from the shop's WhatsApp message (only exists after the member taps "share"). */
function h_share_view(string $tok): void
{
    $d = strlen($tok) === 32 ? one("SELECT * FROM diagnoses WHERE share_token = ?", [$tok]) : null;
    if (!$d) { not_found(); return; }
    $r = json_decode((string)$d['result'], true) ?: [];
    ob_start(); ?>
<article class="card"><span class="badge sand"><?= e(L('اقتراح آلي من بيدار - ليس تشخيصاً مؤكداً', 'AI suggestion from Bidar - not a confirmed diagnosis')) ?></span>
<h1><?= e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : crop_name($d['crop'])) ?></h1>
<p class="muted"><?= e(crop_name($d['crop'])) ?> · <?= e(wilayat_name((string)$d['wilayat'])) ?> · <?= e(conf_label((string)$d['confidence'])) ?></p><?= gallery('DG', (int)$d['id']) ?>
<?php if ($d['second_guess'] !== ''): ?><p><?= e(L('احتمال ثانٍ', 'Second possibility')) ?>: <?= e($d['second_guess']) ?></p><?php endif; ?>
<div class="notice"><?= e(L('مشاركة بموافقة صاحب النبتة. نصيحة المحل ومنتجاته مسؤوليته وفق ترخيصه.', 'Shared with the grower\'s consent. Advice and products are the shop\'s responsibility under its licence.')) ?></div></article>
<?php page(L('تشخيص مشترك', 'Shared diagnosis'), ob_get_clean(), ['noindex' => true]);
}

/** Expert confirmation queue (#12, #48). */
function h_heal_expert(): void
{
    $u = require_login(); $expert = is_expert($u) || $u['is_admin'];
    if ($expert && is_post()) {
        csrf_check();
        $d = one("SELECT * FROM diagnoses WHERE id = ? AND status = 'review'", [(int)post('id')]);
        $note = clip(post('note'), 800);
        if ($d && mb_strlen($note) >= 3) {
            $st = post('act') === 'correct' ? 'corrected' : 'confirmed';
            q('UPDATE diagnoses SET status = ?, confirmed_by = ?, confirm_note = ? WHERE id = ?', [$st, $u['id'], $note, $d['id']]);
            notify((int)$d['user_id'], 'replies', L('خبير راجع تشخيصك', 'An expert reviewed your diagnosis'), $note, '/heal/' . $d['id']);
            flash('ok', t('saved'));
        } else flash('err', L('اكتب ملاحظة قصيرة.', 'Write a short note.'));
        redirect('/heal/expert');
    }
    ob_start();
    echo '<h1>' . e(L('تأكيد من خبير', 'Expert confirmation')) . '</h1>';
    if ($expert) {
        $rows = all("SELECT * FROM diagnoses WHERE status = 'review' ORDER BY id LIMIT 30");
        echo '<p class="muted">' . e(L('تشخيصات بانتظار رأيك. تأكيدك يظهر كشارة «مؤكد من خبير». لا تذكر جرعات مبيدات.', 'Diagnoses waiting for your opinion. Your confirmation shows as an "Expert-confirmed" badge. Do not give pesticide doses.')) . '</p>';
        if (!$rows) echo '<div class="card center"><p>' . e(L('لا شيء بانتظار المراجعة.', 'Nothing waiting.')) . '</p></div>';
        foreach ($rows as $d) {
            $r = json_decode((string)$d['result'], true) ?: [];
            echo '<div class="card"><strong>' . e(crop_name($d['crop'])) . '</strong> <span class="muted small">' . e(wilayat_name((string)$d['wilayat'])) . ' · ' . e(ago((int)$d['created_at'])) . '</span>' . gallery('DG', (int)$d['id'])
                . '<p>' . e((string)($r['diagnosis'] ?? '')) . ' <span class="muted small">' . e(clip((string)$d['note'], 200)) . '</span></p>'
                . '<form method="post" class="form">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$d['id'] . '"><textarea name="note" rows="2" required maxlength="800" placeholder="' . e(L('رأيك المختصر', 'Your short opinion')) . '"></textarea>'
                . '<div class="cta"><button class="btn small" name="act" value="confirm">' . e(L('تأكيد', 'Confirm')) . '</button><button class="btn ghost small" name="act" value="correct">' . e(L('تصحيح', 'Correct')) . '</button></div></form></div>';
        }
    } else {
        echo '<p class="muted">' . e(L('اطلب من خبير موثق تأكيد تشخيصك من صفحة التشخيص.', 'Ask a verified expert to confirm your diagnosis from the diagnosis page.')) . '</p>';
        $rows = all("SELECT * FROM diagnoses WHERE user_id = ? AND status IN ('review','confirmed','corrected') ORDER BY id DESC LIMIT 20", [$u['id']]);
        echo '<div class="list">';
        foreach ($rows as $d) echo '<a class="qcard" href="' . e(url('/heal/' . $d['id'])) . '"><div><strong>' . e(crop_name($d['crop'])) . '</strong> ' . diag_status_badge($d) . '<div class="muted small">' . e(ago((int)$d['created_at'])) . '</div></div></a>';
        echo '</div><a class="btn" href="' . e(url('/heal')) . '">' . e(L('تشخيص جديد', 'New diagnosis')) . '</a>';
    }
    page(L('تأكيد من خبير', 'Expert confirmation'), ob_get_clean(), ['noindex' => true]);
}
