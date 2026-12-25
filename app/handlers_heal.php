<?php
declare(strict_types=1);

/* Heal your plant (عالج نبتتك): photo -> AI suggestion -> library page -> treatment types -> licensed shops -> expert confirmation. Spec #36, #39, #12, #48. */

require_once __DIR__ . '/ai_heal.php';
function conf_label(string $c): string { return ['high' => L('ثقة عالية', 'High confidence'), 'medium' => L('ثقة متوسطة', 'Medium confidence'), 'low' => L('ثقة منخفضة', 'Low confidence')][$c] ?? ''; }
function h_heal(): void
{
    $u = current_user(); $err = []; $note = post('note');
    $canAssess = $u && heal_ai_available();
    $garden = $u ? garden_current((int)$u['id']) : 0;
    $plants = $u ? plants_by_type(plants_of($garden)) : [];
    // "what" is one of the member's plants (p12) or a crop. Older links use ?crop=, forms may post crop.
    $draft = $_SESSION['heal_draft'] ?? [];
    $what = is_post() ? post('what', post('crop')) : (qs('plant') !== '' ? 'p' . (int)qs('plant') : (qs('crop') !== '' ? qs('crop') : ($draft['what'] ?? '')));
    if (!is_post() && $note === '') $note = $draft['note'] ?? '';
    $plant = $u && preg_match('/^p(\d+)$/D', $what, $m) ? plant_of($garden, (int)$m[1]) : null;
    $crop = $plant ? ($plant['crop'] ?: 'other') : $what;
    if (!$plant && !isset(crops()[$crop])) $what = $crop = '';
    $chosenVariety = $plant['variety'] ?? ($what === ($draft['what'] ?? null) ? ($draft['variety'] ?? '') : '');
    if (!is_post() && !$plant && qs('crop') !== '') $chosenVariety = qs('variety');
    if (is_post() && array_key_exists('variety', $_POST)) $chosenVariety = post('variety');
    if (!isset(crop_varieties($crop)[$chosenVariety])) $chosenVariety = '';
    if (is_post()) {
        csrf_check();
        $who = $u ? 'heal:' . $u['id'] : 'guestphoto:' . client_ip();
        if (throttle_count($who, 3600) >= 10) $err[] = t('err_toomany');
        $photos = $err ? [] : collect_photos('heal', 4, $err);
        if (!$err && !$photos) $err['photos'] = L('أضف صورة واضحة للجزء المصاب.', 'Add a clear photo of the affected part.');
        if ($crop === '') $err['what'] = L('اختر النبتة.', 'Choose the plant.');
        if (!$err) {
            throttle_hit($who);
            if (!$u) {
                $_SESSION['heal_draft'] = ['what' => $what, 'variety' => $chosenVariety, 'note' => clip($note, 1000)];
                $_SESSION['next'] = '/heal';
                flash('info', L('صورتك محفوظة. سجّل الدخول أو أنشئ حساباً مجانياً لفحصها.', 'Your photo is kept. Log in or join for free to have it checked.'));
                redirect('/login');
            }
            $note = clip($note, 1000);
            $assessment = null;
            if (post('consent') === '1') {
                try {
                    garden_require($canAssess, ai_error_text('not_connected'));
                    $assessment = heal_assess($crop, $note, $chosenVariety);
                } catch (DomainException $e) {
                    $err[] = $e->getMessage() . ' ' . L('بقيت صورك هنا ولم تُرسل إلى الخبراء.', 'Your photos are still here. They were not sent to experts.');
                }
            } elseif (post('consent') !== '0') {
                $err[] = L('اختر طريقة فحص الصورة.', 'Choose how to check your photo.');
            }
        }
        if (!$err) {
            $photos = claim_photos('heal');
            unset($_SESSION['heal_draft']);
            if ($chosenVariety !== '') {
                $label = crop_varieties($crop)[$chosenVariety]['name'];
                $note = clip($label . ($note !== '' ? " · " . $note : ''), 1000);
            }
            $id = ins('INSERT INTO diagnoses (user_id,crop,note,wilayat,result,library_slug,confidence,second_guess,status,plant_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
                $u['id'], $crop, $note, $u['wilayat'], $assessment ? garden_json($assessment) : '',
                $assessment['library_hint'] ?? '', $assessment['confidence'] ?? '', $assessment['second'] ?? '',
                $assessment ? 'ai' : 'review', $plant ? $plant['id'] : 0, now(),
            ]);
            attach_photos('DG', $id, $photos);
            redirect('/heal/' . $id);
        }
    }
    page(L('شخّص نبتتك', 'Diagnose a plant'), ($u ? garden_switcher($garden) : '') . view('diagnose', compact('u','canAssess','err','plants','what','note','crop','chosenVariety') + ['kept' => draft_photos('heal')]), ['noindex' => true, 'back' => $plant ? '/garden/plant/' . $plant['id'] : '/']);
}

function diagnosis_verified(array $d): bool
{
    return !empty($d['confirmed_by']) && val("SELECT 1 FROM users u WHERE u.id=? AND ".approved_expert_sql(),[$d['confirmed_by']]);
}

function diag_status_badge(array $d): string
{
    if (in_array($d['status'],['confirmed','corrected'],true)) {
        return trust(diagnosis_verified($d) ? 'expert' : 'editorial');
    }
    $m = ['ai' => trust('ai')];
    return $m[$d['status']] ?? '<span class="badge warn">' . e(L('بانتظار خبير', 'Waiting for an expert')) . '</span>';
}
function diag_row(array $d): string
{
    $ph = first_photo('DG', (int)$d['id']); $r = json_decode((string)$d['result'], true) ?: [];
    return '<a class="qcard" href="' . e(url('/heal/' . $d['id'])) . '">' . ($ph ? '<img src="' . e($ph) . '" alt="" loading="lazy">' : '') . '<div class="grow"><h3 dir="auto">' . e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : crop_name($d['crop'])) . '</h3>' . diag_status_badge($d) . '<p class="muted small">' . e(crop_name($d['crop'])) . ' · ' . e(ago((int)$d['created_at'])) . '</p></div></a>';
}

function h_heal_mine(): void
{
    $u = require_login();
    $rows = all('SELECT * FROM diagnoses WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$u['id']]);
    page(L('فحوصي السابقة', 'My past checks'), '<div class="stack solo"><div class="pagehead"><h1>' . e(L('فحوصي السابقة', 'My past checks')) . '</h1><a class="btn" href="' . e(url('/heal')) . '">' . icon('cam') . e(L('فحص جديد', 'New check')) . '</a></div>'
        . ($rows ? '<div class="list">' . implode('', array_map('diag_row', $rows)) . '</div>' : empty_state(L('لم تفحص أي نبتة بعد.', 'You have not checked a plant yet.'))) . '</div>', ['noindex' => true]);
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
    $expert = is_expert($u);
    if (!$d || ((int)$d['user_id'] !== (int)$u['id'] && !($expert && in_array($d['status'], ['review', 'confirmed', 'corrected'], true)))) { not_found(); return; }
    $own = (int)$d['user_id'] === (int)$u['id'];
    if (is_post() && $own) {
        csrf_check();
        if (post('act') === 'request') { q("UPDATE diagnoses SET status = 'review' WHERE id = ? AND status = 'ai'", [$id]); flash('ok', L('أُرسل الطلب إلى الخبراء. سنرسل لك تنبيهاً عند الرد.', 'Sent to the experts. We will notify you when they reply.')); }
        if (post('act') === 'helped') { q('UPDATE diagnoses SET helped = ? WHERE id = ?', [post('v') === '1' ? 1 : 2, $id]); flash('ok', L('شكراً لملاحظتك.', 'Thanks for your feedback.')); }
        redirect('/heal/' . $id);
    }
    $r = json_decode((string)$d['result'], true) ?: [];
    page(L('نتيجة الفحص', 'Photo check'), view('diagnosis', ['d' => $d, 'r' => $r, 'own' => $own, 'expert' => $expert,
        'lib' => $d['library_slug'] !== '' ? one('SELECT * FROM library WHERE slug = ? AND published = 1', [$d['library_slug']]) : null,
        'plant' => $own ? plant_of(garden_current((int)$u['id']), (int)$d['plant_id']) : null,
        'shops' => array_slice(shop_list((string)$d['wilayat']), 0, 3), 'ph' => photos_of('DG', $id),
        'chem' => in_array('chemical', $r['treatment_types'] ?? [], true) && $d['confidence'] === 'high',
        'buy' => $own ? all("SELECT * FROM listings WHERE status = 'active' AND category = 'supplies' AND (? = '' OR ".MARKET_AREA_FILTER.") ORDER BY id DESC LIMIT 2", array_fill(0,3,(string)$d['wilayat'])) : []]),
        ['noindex' => true, 'back' => $own ? '/heal/mine' : '/heal/expert']);
}

function h_heal_treatments(): void
{
    ob_start(); ?>
<div class="stack solo"><div class="pagehead"><h1><?= e(L('خيارات العلاج', 'Treatment options')) ?></h1>
<p class="muted"><?= e(L('ندرّج العلاج من الأخف إلى الأشد. ابدأ دائماً من الأعلى، ولا تنتقل إلى الكيميائي إلا بعد التأكد من التشخيص.', 'We order treatment from gentlest to strongest. Always start at the top and move to chemicals only after the diagnosis is sure.')) ?></p></div>
<div class="list">
<?php foreach ([
    [L('1. الوقاية والإجراءات الزراعية', '1. Prevention and cultural measures'), L('النظافة، إزالة الأجزاء المصابة، تحسين الصرف وتنظيم الري، التقليم للتهوية، أدوات نظيفة.', 'Hygiene, removing affected parts, better drainage and watering, pruning for airflow, clean tools.')],
    [L('2. العلاجات الطبيعية', '2. Natural measures'), L('المصائد اللاصقة، إزالة الحشرات باليد أو بالماء، المهاد، تحسين التربة بالمادة العضوية.', 'Sticky traps, removing insects by hand or with water, mulch, improving soil with organic matter.')],
    [L('3. العلاجات الحيوية', '3. Biological measures'), L('أعداء طبيعيون ومنتجات حيوية متوفرة في المحلات المرخصة.', 'Natural enemies and biological products sold in licensed shops.')],
    [L('4. العلاجات الكيميائية', '4. Chemical measures'), L('عبر محل مرخّص حكومياً فقط. يصف المحل المنتج المناسب ويتحمل مسؤولية نصيحته وفق ترخيصه. اتبع ملصق المنتج دائماً. لا تقدم بيدار جرعات ولا تأخذ عمولة على المبيدات.', 'Use a government-licensed shop. The shop advises the right product and is responsible for its advice under its licence. Always follow the product label. Bidar gives no doses and takes no commission on pesticides.')],
] as [$h, $b]): ?><div class="card"><h2><?= e($h) ?></h2><p><?= e($b) ?></p></div><?php endforeach; ?></div>
<a class="btn" href="<?= e(url('/heal/shops')) ?>"><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></a></div>
<?php page(L('خيارات العلاج', 'Treatment options'), ob_get_clean());
}

/** Ask a licensed shop (#39): own wilayat first, call, directions, and "Share my diagnosis" on the member's tap only. */
function h_heal_shops(): void
{
    $u = current_user();
    $did = (int)qs('d', post('d')); $err = [];
    $mine = $u ? all("SELECT id, crop, created_at FROM diagnoses WHERE user_id = ? ORDER BY id DESC LIMIT 10", [$u['id']]) : [];
    if (is_post()) {
        $u = require_login(); csrf_check();
        $d = one('SELECT * FROM diagnoses WHERE id = ? AND user_id = ?', [(int)post('d'), $u['id']]);
        $shop = one('SELECT id, name, shop_name, phone FROM users WHERE id = ? AND seller_verified = 1 AND banned = 0', [(int)post('shop')]);
        if (!$d || !$shop || $shop['phone'] === '') $err[] = L('اختر تشخيصاً ومحلاً.', 'Choose a diagnosis and a shop.');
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
<div class="notice"><?= e(L('محلات مرخّصة حكومياً لبيع المبيدات. يقدّم المحل النصيحة ويبيع المنتج، وتتحمل المحلات مسؤولية نصيحتها وفق ترخيصها. بيدار تربطك بها فقط ولا تأخذ عمولة على المبيدات. محلات ولايتك أولاً، ولا يؤثر الدفع في الترتيب.', 'These shops have a government licence to sell pesticides. The shop gives the advice and sells the product, and is responsible for its advice under its licence. Bidar only connects you and takes no commission on pesticides. Shops in your wilayat come first; payment never affects the order.')) ?></div>
<?= errs($err) ?>
<?php if (!$shops): ?><div class="card center"><p><?= e(L('لا محلات موثقة بعد.', 'No verified shops yet.')) ?></p></div><?php endif; ?>
<?php foreach ($shops as $s): ?><div class="card"><div class="head"><div><strong><?= e($s['shop_name'] !== '' ? $s['shop_name'] : $s['name']) ?></strong><div class="muted small"><?= e(wilayat_name((string)$s['wilayat'])) ?></div></div>
<div class="cta"><?php if ($u && $s['phone'] !== ''): ?><a class="btn small" href="tel:+<?= e($s['phone']) ?>"><?= e(L('اتصل', 'Call')) ?></a><?php endif; ?><a class="btn ghost small" href="<?= e(maps_link($s)) ?>" target="_blank" rel="noopener"><?= e(L('الاتجاهات', 'Directions')) ?></a></div></div>
<?php if ($u && $mine && $s['phone'] !== ''): ?><details class="more"<?= $did ? ' open' : '' ?>><summary><?= e(L('شارك نتيجة الفحص', 'Share my photo check')) ?></summary>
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
<article class="card"><?= in_array($d['status'], ['confirmed', 'corrected'], true) ? diag_status_badge($d) : trust('ai', L('ليس تشخيصاً مؤكداً', 'not a confirmed diagnosis')) ?>
<h1><?= e(($r['diagnosis'] ?? '') !== '' ? $r['diagnosis'] : crop_name($d['crop'])) ?></h1>
<p class="muted"><?= e(crop_name($d['crop'])) ?> · <?= e(wilayat_name((string)$d['wilayat'])) ?> · <?= e(conf_label((string)$d['confidence'])) ?></p><?= gallery('DG', (int)$d['id']) ?>
<?php if ($d['second_guess'] !== ''): ?><p><?= e(L('احتمال ثانٍ', 'Second possibility')) ?>: <?= e($d['second_guess']) ?></p><?php endif; ?>
<div class="notice"><?= e(L('مشاركة بموافقة صاحب النبتة. نصيحة المحل ومنتجاته مسؤوليته وفق ترخيصه.', 'Shared with the grower\'s consent. Advice and products are the shop\'s responsibility under its licence.')) ?></div></article>
<?php page(L('تشخيص مشترك', 'Shared diagnosis'), ob_get_clean(), ['noindex' => true]);
}

/** Expert confirmation queue (#12, #48). */
function h_heal_expert(): void
{
    $u = require_login(); $expert = is_expert($u);
    if ($expert && is_post()) {
        csrf_check();
        $d = one("SELECT * FROM diagnoses WHERE id = ? AND status = 'review'", [(int)post('id')]);
        $note = clip(post('note'), 800);
        if ($d && mb_strlen($note) >= 3) {
            $st = post('act') === 'correct' ? 'corrected' : 'confirmed';
            q('UPDATE diagnoses SET status = ?, confirmed_by = ?, confirm_note = ? WHERE id = ?', [$st, $u['id'], $note, $d['id']]);
            notify((int)$d['user_id'], 'replies', ['خبير راجع تشخيصك', 'An expert reviewed your diagnosis'], $note, '/heal/' . $d['id']);
            flash('ok', t('saved'));
        } else flash('err', L('اكتب ملاحظة قصيرة.', 'Write a short note.'));
        redirect('/heal/expert');
    }
    $crop = qs('crop');
    if ($expert) {
        $args = isset(crops()[$crop]) ? [$crop] : [];
        $html = view('expert_queue', ['crop' => $crop,
            'rows' => all("SELECT * FROM diagnoses WHERE status = 'review'" . ($args ? ' AND crop = ?' : '') . ' ORDER BY id LIMIT 30', $args),
            'questions' => all("SELECT * FROM questions WHERE status = 'visible' AND group_id = 0 AND answers_count = 0" . ($args ? ' AND crop = ?' : '') . ' ORDER BY id LIMIT 20', $args),
            'counts' => all("SELECT crop, COUNT(*) AS n FROM diagnoses WHERE status = 'review' GROUP BY crop ORDER BY n DESC")]);
    } else {
        $rows = all("SELECT * FROM diagnoses WHERE user_id = ? AND status IN ('review','confirmed','corrected') ORDER BY id DESC LIMIT 20", [$u['id']]);
        $html = '<div class="stack solo"><div class="pagehead"><h1>' . e(L('تأكيد من خبير', 'Expert confirmation')) . '</h1><p>' . e(L('اطلب التأكيد من صفحة نتيجة الفحص، وتجد الردود هنا.', 'Ask for confirmation on a photo check’s page, and find the replies here.')) . '</p></div>'
            . ($rows ? '<div class="list">' . implode('', array_map('diag_row', $rows)) . '</div>' : empty_state(L('لم تطلب رأي خبير بعد.', 'You have not asked an expert yet.'), '/heal', L('افحص نبتة', 'Check a plant'))) . '</div>';
    }
    page($expert ? L('بانتظار رأيك', 'Waiting for your opinion') : L('تأكيد من خبير', 'Expert confirmation'), $html, ['noindex' => true]);
}
