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
    ob_start(); ?>
<h1><?= e(L('عالج نبتتك', 'Heal your plant')) ?></h1>
<div class="heal-frame"><div><?= icon('cam') ?><p><?= e(L('صوّر الجزء المصاب بوضوح (ورقة أو ثمرة أو جذع) لنقترح التشخيص ونرشدك إلى المكتبة وخيارات العلاج.', 'Take a clear photo of the affected part (leaf, fruit or trunk) and we suggest a diagnosis and point you to the library and treatment options.')) ?></p></div><?= botanical('lemon') ?></div>
<form class="filters" action="<?= e(url('/library')) ?>" method="get">
<select name="crop" aria-label="<?= e(t('f_crop')) ?>"><option value=""><?= e(t('all_crops')) ?></option><?= opts(page_crops(),$crop) ?></select>
<input name="s" placeholder="<?= e(L('ما الأعراض التي لاحظتها؟','What symptoms do you see?')) ?>" aria-label="<?= e(t('search')) ?>">
<button class="btn"><?= e(L('ابحث في المكتبة','Search symptoms')) ?></button></form>
<?php if (!$u): ?><div class="card center"><p><?= e(L('يمكنك تصفّح المكتبة بحرية. لإرفاق صورة ومتابعة حالتها، سجّل دخولك.', 'Browse the library freely. Sign in to submit photos and follow your case.')) ?></p><a class="btn" href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a> <a class="btn ghost" href="<?= e(url('/signup')) ?>"><?= e(t('signup_btn')) ?></a></div><?php else: ?>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="card form"><?= csrf_field() ?>
<label><?= e(t('f_crop')) ?><select name="crop" required><option value=""></option><?= opts(crops(), $crop) ?></select></label>
<label><?= e(t('f_photos')) ?><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-max="4" required><div class="hint"><?= e(sprintf(t('photos_hint'), 4)) ?></div></label>
<label><?= e(L('ماذا تلاحظ؟ منذ متى؟', 'What do you see, and since when?')) ?><textarea name="note" rows="3" maxlength="1000"></textarea></label>
<div class="notice"><?= e(t('no_doses_note')) ?> <?= e(ai_enabled() ? L('التشخيص اقتراح من الذكاء الاصطناعي وقد يخطئ.', 'The diagnosis is an AI suggestion and can be wrong.') : L('المساعد الذكي غير مفعّل بعد: ستُرسل صورتك إلى خبرائنا للمراجعة.', 'The AI helper is not connected yet: your photo goes to our experts for review.')) ?></div>
<button class="btn" type="submit"><?= e(ai_enabled() ? L('حلّل الصورة','Analyse photo') : L('أرسل للمراجعة','Submit for review')) ?></button></form>
<?php endif; ?>
<p class="small"><a href="<?= e(url('/heal/mine')) ?>"><?= e(L('تشخيصاتي السابقة', 'My past diagnoses')) ?></a> · <a href="<?= e(url('/heal/treatments')) ?>"><?= e(L('خيارات العلاج', 'Treatment options')) ?></a></p>
<?php page(L('عالج نبتتك', 'Heal your plant'), ob_get_clean(), ['noindex' => true]);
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
    ob_start(); ?>
<p><a href="<?= e(url('/heal/mine')) ?>">‹ <?= e(L('تشخيصاتي', 'My diagnoses')) ?></a></p>
<article class="card"><div class="head"><h1><?= e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : L('بانتظار مراجعة الخبراء', 'Waiting for expert review')) ?></h1><?= diag_status_badge($d) ?></div>
<p class="muted small"><?= e(crop_name($d['crop'])) ?> · <?= e(wilayat_name((string)$d['wilayat'])) ?> · <?= e(ago((int)$d['created_at'])) ?><?= !$own ? ' · ' . e($d['oname']) : '' ?></p>
<?= gallery('DG', $id) ?>
<?php if (trim((string)$d['note']) !== ''): ?><p><strong><?= e(L('ملاحظتك', 'Note')) ?>:</strong> <?= e($d['note']) ?></p><?php endif; ?>
<?php if ($r): ?>
<p><span class="badge sand"><?= e(conf_label((string)$d['confidence'])) ?></span> <?php if ($d['second_guess'] !== ''): ?><span class="muted small"><?= e(L('احتمال ثانٍ', 'Second possibility')) ?>: <?= e($d['second_guess']) ?></span><?php endif; ?></p>
<?php if (($r['explanation'] ?? '') !== ''): ?><div class="prose"><?= nl2p($r['explanation']) ?></div><?php endif; ?>
<p class="small muted"><?= e(L('هذا اقتراح من الذكاء الاصطناعي وليس تشخيصاً مؤكداً.', 'This is an AI suggestion, not a confirmed diagnosis.')) ?></p>
<?php if (!empty($r['treatment_types'])): ?><h2><?= e(L('أنواع العلاج المقترحة (الطبيعي والحيوي أولاً)', 'Suggested types of treatment (natural and biological first)')) ?></h2><ul class="rows"><?php foreach ($r['treatment_types'] as $tt): ?><li><?= e(treat_label($tt)) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php endif; ?>
<?php if ($lib): ?><p><a class="btn ghost" href="<?= e(url('/library/' . $lib['slug'])) ?>"><?= e(L('صفحة المكتبة: ', 'Library page: ') . L($lib['name_ar'], $lib['name_en'])) ?></a></p><?php endif; ?>
<?php if (in_array($d['status'], ['confirmed', 'corrected'], true)): ?><div class="notice"><strong><?= e(L('رأي الخبير', 'Expert opinion')) ?>:</strong> <?= e((string)$d['confirm_note']) ?></div><?php endif; ?>
<div class="notice"><?= e(t('chem_notice')) ?></div>
<div class="cta" style="margin-top:12px"><a class="btn" href="<?= e(url('/heal/shops?d=' . $id)) ?>"><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></a>
<?php if ($own && $d['status'] === 'ai'): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="request"><button class="btn ghost" type="submit"><?= e(L('اطلب تأكيداً من خبير', 'Ask an expert to confirm')) ?></button></form><?php endif; ?>
<a class="btn ghost" href="<?= e(url('/ask?crop=' . $d['crop'])) ?>"><?= e(L('اسأل المجتمع', 'Ask the community')) ?></a></div></article>
<?php if ($own && (int)$d['helped'] === 0 && (int)$d['followup_at'] > 0): ?><div class="card"><strong><?= e(L('هل ساعدك نصح المحل؟', 'Did the shop\'s advice help?')) ?></strong>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="act" value="helped"><button class="btn small" name="v" value="1"><?= e(L('نعم', 'Yes')) ?></button> <button class="btn ghost small" name="v" value="0"><?= e(L('لا', 'No')) ?></button></form></div><?php endif; ?>
<?php if ($shops): ?><section><h2><?= e(L('أين تشتري قربك', 'Where to buy near you')) ?></h2><ul class="rows card"><?php foreach ($shops as $s): ?><li><strong><?= e($s['shop_name'] !== '' ? $s['shop_name'] : $s['name']) ?></strong> <span class="muted small"><?= e(wilayat_name((string)$s['wilayat'])) ?></span></li><?php endforeach; ?></ul><p class="small muted"><?= e(L('المحلات مرتبة حسب القرب وليس حسب الدفع.', 'Shops are listed by distance, never by payment.')) ?></p></section><?php endif; ?>
<?php if ($expert && !$own && $d['status'] === 'review'): ?><div class="card"><a class="btn" href="<?= e(url('/heal/expert')) ?>"><?= e(L('اذهب إلى قائمة المراجعة', 'Go to the review queue')) ?></a></div><?php endif; ?>
<?php page(L('تشخيص', 'Diagnosis'), ob_get_clean(), ['noindex' => true]);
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
