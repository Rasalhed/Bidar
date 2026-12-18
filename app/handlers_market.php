<?php
declare(strict_types=1);

function listing_card(array $r): string
{
    $thumb = one('SELECT path FROM photos WHERE owner_type = \'l\' AND owner_id = ? ORDER BY id LIMIT 1', [$r['id']]);
    ob_start(); ?>
<a class="lcard" href="<?= e(url('/market/' . $r['id'])) ?>">
<?php if (!empty($r['trusted'])): ?><span class="badge ok trust"><?= e(L('بائع موثّق','Verified seller')) ?></span><?php endif; ?>
<?php if ($thumb): ?><img src="<?= e(photo_url($thumb['path'])) ?>" alt="" loading="lazy"><?php else: ?><div class="noimg"><?= icon('store') ?></div><?php endif; ?>
<div class="lbody"><strong><?= e($r['title']) ?></strong>
<div class="price"><?= price_text($r) ?></div>
<div class="muted small"><?= e(category_name($r['category'])) ?><?= $r['wilayat'] ? ' · ' . e(wilayat_name($r['wilayat'])) : '' ?></div></div></a>
<?php return ob_get_clean();
}

function price_text(array $r): string
{
    if ($r['price'] === null || $r['price'] === '') return e(t('price_ask'));
    $p = rtrim(rtrim(number_format((float)$r['price'], 3, '.', ''), '0'), '.');
    return e($p . ' ' . t('omr')) . ($r['unit'] ? ' / ' . e(unit_name($r['unit'])) : '');
}

function h_market(): void
{
    $cat = qs('cat'); $w = qs('w'); $s = qs('s'); $pg = page_no(); $per = 12;
    $sort = qs('sort'); $verified = qs('verified') === '1';
    $order = match ($sort) {
        'low' => 'price IS NULL, price ASC, id DESC',
        'high' => 'price IS NULL, price DESC, id DESC',
        default => 'id DESC',
    };
    $where = ["status = 'active'"];
    if ($verified) $where[] = "user_id IN (SELECT id FROM users WHERE seller_verified=1 AND banned=0)"; $args = [];
    if (isset(categories()[$cat])) { $where[] = 'category = ?'; $args[] = $cat; }
    if (isset(wilayats()[$w])) { $where[] = 'wilayat = ?'; $args[] = $w; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM listings WHERE $W", $args);
    $rows = all("SELECT listings.*, (SELECT seller_verified FROM users WHERE users.id=listings.user_id AND banned=0) AS trusted FROM listings WHERE $W ORDER BY $order LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
    $qsKeep = fn(array $x) => http_build_query(array_filter(array_merge(['cat' => $cat, 's' => $s, 'w' => $w, 'sort' => $sort, 'verified' => $verified], $x)));
    ob_start(); ?>
<div class="stack">
<div class="head deskonly"><h1><?= e(t('nav_market')) ?></h1><a class="btn accent" href="<?= e(url('/sell')) ?>"><?= icon('plus') ?><?= e(L('أضف إعلان', 'Add a listing')) ?></a></div>
<form class="sbox" method="get"><?= icon('search') ?><input type="search" name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في السوق', 'Search the marketplace')) ?>" aria-label="<?= e(t('search')) ?>">
<?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
<select name="w" aria-label="<?= e(t('f_wilayat')) ?>" data-autosubmit><option value=""><?= e(L('كل الولايات', 'All wilayats')) ?></option><?= opts(wilayats(), $w) ?></select></form>
<nav class="pills" aria-label="<?= e(L('الفئات', 'Categories')) ?>"><a class="<?= $cat === '' ? 'on' : '' ?>" href="<?= e(url('/market?' . $qsKeep(['cat' => '']))) ?>"><?= e(t('all')) ?></a>
<?php foreach (categories() as $k => $n): ?><a class="<?= $cat === $k ? 'on' : '' ?>" href="<?= e(url('/market?' . $qsKeep(['cat' => $k]))) ?>"><?= e($n[lang() === 'ar' ? 0 : 1]) ?></a><?php endforeach; ?></nav>
<details class="morefilters"<?= ($sort || $verified) ? ' open' : '' ?>><summary><?= e(L('الترتيب والبائعون الموثّقون', 'Sort and verified sellers')) ?></summary>
<form method="get"><input type="hidden" name="cat" value="<?= e($cat) ?>"><input type="hidden" name="s" value="<?= e($s) ?>"><input type="hidden" name="w" value="<?= e($w) ?>">
<select aria-label="<?= e(L('الترتيب','Sort')) ?>" name="sort"><option value=""><?= e(L('الأحدث','Newest first')) ?></option>
<option value="low" <?= $sort === 'low' ? 'selected' : '' ?>><?= e(L('السعر من الأقل','Lowest price')) ?></option>
<option value="high" <?= $sort === 'high' ? 'selected' : '' ?>><?= e(L('السعر من الأعلى','Highest price')) ?></option></select>
<label class="filter-check"><input type="checkbox" name="verified" value="1" <?= $verified ? 'checked' : '' ?>><?= e(L('بائعون موثّقون','Verified sellers')) ?></label>
<button class="btn small" type="submit"><?= e(t('filter')) ?></button></form></details>
<?php if (!$rows): ?><div class="card center"><h2><?= e(t('no_listings')) ?></h2>
<?php if ($s || $cat || $w || $verified): ?><a class="btn ghost" href="<?= e(url('/market')) ?>"><?= e(L('مسح الفلاتر','Clear filters')) ?></a>
<?php else: ?><p><?= e(L('شارك محصولك أو شتلاتك مع المشترين في ولايتك.','Offer your harvest or seedlings to people in your wilayat.')) ?></p><a class="btn accent" href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a><?php endif; ?></div><?php endif; ?>
<div class="pgrid"><?php foreach ($rows as $r) echo product_card($r); ?></div>
<?= pager($total, $pg, $per, url('/market') . '?' . $qsKeep([])) ?>
<p class="muted small"><?= e(t('market_notice')) ?></p>
</div>
<?php page(t('nav_market'), ob_get_clean(), ['head' => ['tab' => true, 'title' => t('nav_market'), 'action' => '<a class="act" href="' . e(url('/sell')) . '">' . icon('plus') . e(L('أضف إعلان', 'Add a listing')) . '</a>']]);
}

function h_sell(): void
{
    $u = require_login();
    $err = []; $v = ['category' => 'plants', 'title' => '', 'price' => '', 'unit' => 'piece', 'wilayat' => $u['wilayat'], 'description' => '', 'ministry_reg' => ''];
    $pk = [];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        $pk = array_values(array_intersect(array_keys(pickups()), (array)($_POST['pickup'] ?? [])));
        if (!isset(categories()[$v['category']])) $err[] = t('err_category');
        if (mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 160) $err[] = t('err_title_len');
        if (mb_strlen($v['description']) < 10 || mb_strlen($v['description']) > 5000) $err[] = t('err_body_len');
        if (!isset(wilayats()[$v['wilayat']])) $err[] = t('err_wilayat');
        if (!isset(units()[$v['unit']])) $v['unit'] = '';
        $price = null;
        if ($v['price'] !== '') {
            $pp = str_replace(',', '.', $v['price']);
            if (!is_numeric($pp) || (float)$pp < 0 || (float)$pp > 9999999) $err[] = t('err_price'); else $price = round((float)$pp, 3);
        }
        $status = 'active';
        if ($v['category'] === 'chem') {
            if (!$u['seller_verified']) $err[] = t('err_chem_unverified');
            if (mb_strlen($v['ministry_reg']) < 3) $err[] = t('err_ministry_reg');
            $status = 'pending';
        } else $v['ministry_reg'] = '';
        if (throttle_count('post:' . $u['id'], 3600) >= 15) $err[] = t('err_toomany');
        $photos = $err ? [] : save_photos('photos', 5, $err);
        if (!$err) {
            throttle_hit('post:' . $u['id']);
            $id = ins('INSERT INTO listings (user_id,category,title,price,unit,wilayat,description,pickup,ministry_reg,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$u['id'], $v['category'], $v['title'], $price, $v['unit'], $v['wilayat'], $v['description'], implode(',', $pk), $v['ministry_reg'], $status, now()]);
            attach_photos('l', $id, $photos);
            flash('ok', $status === 'pending' ? t('l_pending') : t('l_posted'));
            redirect($status === 'pending' ? '/account' : '/market/' . $id);
        }
    }
    ob_start(); ?>
<div class="card narrow"><div class="head"><h1><?= e(t('add_listing')) ?></h1><span class="chip trial"><?= e(t('free')) ?></span></div><?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<fieldset class="chips"><legend><?= e(t('f_category')) ?></legend>
<?php foreach (categories() as $k => $n): ?><label class="chipopt"><input type="radio" name="category" value="<?= e($k) ?>" <?= $v['category'] === $k ? 'checked' : '' ?>><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?></fieldset>
<div class="notice chemnote" data-show-for="chem"><?= e(t('chem_notice')) ?>
<?php if (!$u['seller_verified']): ?><br><strong><?= e(t('chem_not_verified')) ?></strong><?php endif; ?>
<label><?= e(t('f_ministry_reg')) ?><input name="ministry_reg" value="<?= e($v['ministry_reg']) ?>" maxlength="60" dir="ltr"></label></div>
<label><?= e(t('f_l_title')) ?><input name="title" value="<?= e($v['title']) ?>" required maxlength="160"></label>
<div class="row2"><label><?= e(t('f_price')) ?><input name="price" value="<?= e($v['price']) ?>" inputmode="decimal" dir="ltr" placeholder="0.000"></label>
<label><?= e(t('f_unit')) ?><select name="unit"><?= opts(units(), $v['unit']) ?></select></label></div>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"><?= opts(wilayats(), $v['wilayat']) ?></select></label>
<label><?= e(t('f_description')) ?><textarea name="description" rows="5" required maxlength="5000"><?= e($v['description']) ?></textarea></label>
<label><?= e(t('f_photos')) ?><?= photo_input(5) ?></label>
<fieldset><legend><?= e(t('f_pickup')) ?></legend>
<?php foreach (pickups() as $k => $n): ?><label class="check"><input type="checkbox" name="pickup[]" value="<?= e($k) ?>" <?= in_array($k, $pk, true) ? 'checked' : '' ?>> <span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?></fieldset>
<div class="notice"><?= e(t('listing_free_note')) ?></div>
<button class="btn accent block" type="submit"><?= e(t('publish_listing')) ?></button></form></div>
<?php page(t('add_listing'), ob_get_clean(), ['noindex' => true]);
}

function h_listing(int $id): void
{
    $r = one('SELECT l.*, u.name AS uname, u.phone, u.expert_level, u.seller_verified, u.shop_name FROM listings l JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
    $me = current_user();
    $own = $me && $me['id'] == ($r['user_id'] ?? 0);
    if (!$r || (!in_array($r['status'], ['active', 'sold'], true) && !$own && !($me && $me['is_admin']))) { not_found(); return; }
    $ph = photos_of('l', (int)$r['id']);
    $seller = $r['shop_name'] !== '' ? $r['shop_name'] : $r['uname'];
    ob_start(); ?>
<div class="lhero"><?php if ($ph): ?><a href="<?= e(photo_url($ph[0]['path'])) ?>" target="_blank" rel="noopener" style="display:contents"><img src="<?= e(photo_url($ph[0]['path'])) ?>" alt=""></a><?php else: ?><?= listing_art($r) ?: icon('image') ?><?php endif; ?></div>
<?php if (count($ph) > 1): ?><div class="gallery"><?php foreach (array_slice($ph, 1) as $p): ?><a href="<?= e(photo_url($p['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(photo_url($p['path'])) ?>" alt="" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
<div class="stack" style="margin-top:18px">
<div style="display:flex;flex-direction:column;gap:8px">
<?php if ($r['status'] === 'sold'): ?><span class="badge sand" style="align-self:flex-start"><?= e(t('st_sold')) ?></span><?php endif; ?>
<?php if ($r['status'] === 'pending'): ?><span class="badge sand" style="align-self:flex-start"><?= e(t('st_pending')) ?></span><?php endif; ?>
<h1 style="margin:0;font-size:20px;line-height:1.6"><?= e($r['title']) ?></h1>
<span class="price" style="font-size:22px"><?= price_text($r) ?></span>
<span class="muted small"><?= e(category_name($r['category'])) ?><?= $r['wilayat'] ? ' · ' . e(wilayat_name($r['wilayat'])) : '' ?><?php if ($r['pickup']): ?> · <?= e(implode('، ', array_map(fn($k) => pickups()[$k][lang() === 'ar' ? 0 : 1] ?? '', explode(',', $r['pickup'])))) ?><?php endif; ?> · <?= e(ago((int)$r['created_at'])) ?></span>
</div>
<div class="prose" style="font-size:15px"><?= nl2p($r['description']) ?></div>
<?php if ($r['category'] === 'chem'): ?><div class="notice"><strong><?= e(t('f_ministry_reg')) ?>:</strong> <span dir="ltr"><?= e($r['ministry_reg']) ?></span><br><?= e(t('chem_label_note')) ?></div><?php endif; ?>
<div class="sellerbox"><span class="av"><?= e(initial($seller)) ?></span><span style="flex:1;display:flex;flex-direction:column;gap:4px"><b><?= e($seller) ?></b><?php if (!empty($r['seller_verified'])): ?><span class="vline"><?= icon('shield') ?><?= e(L('بائع موثّق', 'Verified seller')) ?></span><?php elseif ($r['expert_level'] !== ''): ?><span class="vline"><?= icon('shield') ?><?= e(expert_level_name($r['expert_level'])) ?></span><?php endif; ?></span></div>
<p class="muted small" style="margin:0"><?= e(t('market_notice')) ?> <?= report_link('l', (int)$r['id']) ?></p>
</div>
<div class="actionbar">
<?php if ($me && $own): ?><a class="btn" href="<?= e(url('/my-listings')) ?>"><?= e(L('إدارة إعلاني', 'Manage my listing')) ?></a>
<?php elseif ($me && $r['status'] === 'active'): ?>
  <?php if (qs('tap') === '1'): q('INSERT INTO taps (listing_id,user_id,kind,created_at) VALUES (?,?,?,?)', [$r['id'], $me['id'], 'phone', now()]); endif; ?>
  <?php if (qs('tap') !== '1'): ?><a class="btn" href="<?= e(url('/market/' . $r['id'] . '?tap=1')) ?>"><?= icon('chat') ?><?= e(L('اعرض رقم البائع', 'Show seller\'s number')) ?></a>
  <?php if ($r['category'] !== 'chem'): ?><a class="btn ghost" href="<?= e(url('/orders/new/' . $r['id'])) ?>"><?= e(L('اطلب عبر بيدار', 'Order through Bidar')) ?></a><?php endif; ?>
  <?php else: ?><a class="btn" href="<?= e('https://wa.me/' . $r['phone'] . '?text=' . rawurlencode(sprintf(t('wa_text'), $r['title'], (string)cfg('base_url', '') . url('/market/' . $r['id'])))) ?>" target="_blank" rel="noopener"><?= icon('chat') ?><?= e(L('مراسلة البائع عبر واتساب', 'Message the seller on WhatsApp')) ?></a>
  <a class="btn ghost sq" href="tel:+<?= e($r['phone']) ?>" aria-label="<?= e(L('اتصال بالبائع', 'Call the seller')) ?> +<?= e($r['phone']) ?>" title="+<?= e($r['phone']) ?>"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></a><?php endif; ?>
<?php elseif ($me): ?><span class="muted"><?= e(t('st_sold')) ?></span>
<?php else: ?><a class="btn" href="<?= e(url('/login')) ?>"><?= e(t('login_to_contact')) ?></a><?php endif; ?>
</div>
<?php page($r['title'], ob_get_clean(), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['description']) ?? '', 150), 'head' => ['title' => L('الإعلان', 'Listing'), 'back' => '/market']]);
}
