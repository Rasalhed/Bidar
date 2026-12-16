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
    ob_start(); ?>
<div class="head"><h1><?= e(t('nav_market')) ?></h1><a class="btn" href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a></div>
<p class="notice"><?= e(t('market_notice')) ?></p>
<div class="chips tabs"><a class="chipopt <?= $cat === '' ? 'on' : '' ?>" href="<?= e(url('/market')) ?>"><span><?= e(t('all')) ?></span></a>
<?php foreach (categories() as $k => $n): ?><a class="chipopt <?= $cat === $k ? 'on' : '' ?>" href="<?= e(url('/market?' . http_build_query(array_filter(['cat'=>$k,'s'=>$s,'w'=>$w,'sort'=>$sort,'verified'=>$verified])))) ?>"><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></a><?php endforeach; ?></div>
<form class="filters" method="get"><input type="hidden" name="cat" value="<?= e($cat) ?>"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(t('search')) ?>">
<select name="w"><option value=""><?= e(t('all_wilayats')) ?></option><?= opts(wilayats(), $w) ?></select><select aria-label="<?= e(L('الترتيب','Sort')) ?>" name="sort"><option value=""><?= e(L('الأحدث','Newest first')) ?></option>
<option value="low" <?= $sort === 'low' ? 'selected' : '' ?>><?= e(L('السعر من الأقل','Lowest price')) ?></option>
<option value="high" <?= $sort === 'high' ? 'selected' : '' ?>><?= e(L('السعر من الأعلى','Highest price')) ?></option></select>
<label class="filter-check"><input type="checkbox" name="verified" value="1" <?= $verified ? 'checked' : '' ?>><?= e(L('بائعون موثّقون','Verified sellers')) ?></label>
<button class="btn small" type="submit"><?= e(t('filter')) ?></button></form>
<?php if (!$rows): ?><div class="empty"><div><h2><?= e(t('no_listings')) ?></h2>
<?php if ($s || $cat || $w || $verified): ?><a class="btn ghost" href="<?= e(url('/market')) ?>"><?= e(L('مسح الفلاتر','Clear filters')) ?></a>
<?php else: ?><p><?= e(L('شارك محصولك أو شتلاتك مع المشترين في ولايتك.','Offer your harvest or seedlings to people in your wilayat.')) ?></p><a href="<?= e(url('/sell')) ?>"><?= e(t('add_listing')) ?></a><?php endif; ?></div><?= botanical('produce') ?></div><?php endif; ?>
<div class="lgrid"><?php foreach ($rows as $r) echo listing_card($r); ?></div>
<?= pager($total, $pg, $per, url('/market') . '?' . http_build_query(array_filter(['cat'=>$cat,'s'=>$s,'w'=>$w,'sort'=>$sort,'verified'=>$verified]))) ?>
<?php page(t('nav_market'), ob_get_clean());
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
<button class="btn" type="submit"><?= e(t('publish_listing')) ?></button></form></div>
<?php page(t('add_listing'), ob_get_clean(), ['noindex' => true]);
}

function h_listing(int $id): void
{
    $r = one('SELECT l.*, u.name AS uname, u.phone, u.expert_level, u.seller_verified, u.shop_name FROM listings l JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
    $me = current_user();
    $own = $me && $me['id'] == ($r['user_id'] ?? 0);
    if (!$r || (!in_array($r['status'], ['active', 'sold'], true) && !$own && !($me && $me['is_admin']))) { not_found(); return; }
    ob_start(); ?>
<article class="card">
<?php if ($r['status'] === 'sold'): ?><span class="badge sand"><?= e(t('st_sold')) ?></span><?php endif; ?>
<?php if ($r['status'] === 'pending'): ?><span class="badge sand"><?= e(t('st_pending')) ?></span><?php endif; ?>
<h1><?= e($r['title']) ?></h1>
<div class="price big"><?= price_text($r) ?></div>
<div class="muted small"><?= e(category_name($r['category'])) ?><?= $r['wilayat'] ? ' · ' . e(wilayat_name($r['wilayat'])) : '' ?> · <?= e(ago((int)$r['created_at'])) ?></div>
<?= gallery('l', (int)$r['id']) ?>
<?= nl2p($r['description']) ?>
<?php if ($r['category'] === 'chem'): ?><div class="notice"><strong><?= e(t('f_ministry_reg')) ?>:</strong> <span dir="ltr"><?= e($r['ministry_reg']) ?></span><br><?= e(t('chem_label_note')) ?></div><?php endif; ?>
<?php if ($r['pickup']): ?><p class="small"><?= e(t('f_pickup')) ?>: <?= e(implode('، ', array_map(fn($k) => pickups()[$k][lang() === 'ar' ? 0 : 1] ?? '', explode(',', $r['pickup'])))) ?></p><?php endif; ?>
<div class="seller"><strong><?= e($r['shop_name'] !== '' ? $r['shop_name'] : $r['uname']) ?></strong><?= user_badge($r) ?>
<?php if ($me && $own): ?><p class="muted"><a href="<?= e(url('/my-listings')) ?>"><?= e(L('إدارة إعلاني', 'Manage my listing')) ?></a></p>
<?php elseif ($me && $r['status'] === 'active'): ?>
  <?php if (qs('tap') === '1'): q('INSERT INTO taps (listing_id,user_id,kind,created_at) VALUES (?,?,?,?)', [$r['id'], $me['id'], 'phone', now()]); endif; ?>
  <?php if (qs('tap') !== '1'): ?><p><a class="btn" href="<?= e(url('/market/' . $r['id'] . '?tap=1')) ?>"><?= e(L('اعرض رقم البائع', 'Show seller\'s number')) ?></a>
  <?php if ($r['category'] !== 'chem'): ?><a class="btn ghost" href="<?= e(url('/orders/new/' . $r['id'])) ?>"><?= e(L('اطلب عبر بيدار', 'Order through Bidar')) ?></a><?php endif; ?></p><?php else: ?>
  <p><a class="btn" href="<?= e('https://wa.me/' . $r['phone'] . '?text=' . rawurlencode(sprintf(t('wa_text'), $r['title'], (string)cfg('base_url', '') . url('/market/' . $r['id'])))) ?>" target="_blank" rel="noopener">WhatsApp</a>
  <a class="btn ghost" href="tel:+<?= e($r['phone']) ?>" dir="ltr">+<?= e($r['phone']) ?></a></p><?php endif; ?>
<?php elseif ($me): ?><p class="muted"><?= e(t('st_sold')) ?></p>
<?php else: ?><p><a class="btn" href="<?= e(url('/login')) ?>"><?= e(t('login_to_contact')) ?></a></p><?php endif; ?></div>
<div class="notice"><?= e(t('market_notice')) ?></div>
<div class="actions"><?= report_link('l', (int)$r['id']) ?></div>
</article>
<?php page($r['title'], ob_get_clean(), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['description']) ?? '', 150)]);
}
