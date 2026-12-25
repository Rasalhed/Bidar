<?php
declare(strict_types=1);

require_once __DIR__.'/market_areas.php';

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
    if (isset(wilayats()[$w])) { $where[] = MARKET_AREA_FILTER; array_push($args,$w,$w); }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM listings WHERE $W", $args);
    $rows = all("SELECT listings.*, (SELECT seller_verified FROM users WHERE users.id=listings.user_id AND banned=0) AS trusted FROM listings WHERE $W ORDER BY $order LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
    $qsKeep = fn(array $x) => http_build_query(array_filter(array_merge(['cat' => $cat, 's' => $s, 'w' => $w, 'sort' => $sort, 'verified' => $verified], $x)));
    page(L('السوق', 'Marketplace'), view('market', ['cat' => $cat, 'w' => $w, 's' => $s, 'sort' => $sort, 'verified' => $verified, 'rows' => market_with_areas($rows), 'keep' => $qsKeep, 'pager' => pager($total, $pg, $per, url('/market') . '?' . $qsKeep([]))]));
}

function h_sell(): void
{
    $u = require_login();
    $err = []; $v = ['category' => '', 'title' => '', 'price' => '', 'unit' => 'piece', 'description' => '', 'ministry_reg' => ''];
    $areas=['all'];
    $pk = [];
    if (is_post()) {
        csrf_check();
        foreach ($v as $k => $_) $v[$k] = post($k);
        $pk = array_values(array_intersect(array_keys(pickups()), (array)($_POST['pickup'] ?? [])));
        if (!isset(categories()[$v['category']])) $err['category'] = t('err_category');
        if (mb_strlen($v['title']) < 3 || mb_strlen($v['title']) > 160) $err['title'] = t('err_title_len');
        if (mb_strlen($v['description']) < 10 || mb_strlen($v['description']) > 5000) $err['description'] = t('err_body_len');
        $areas=market_area_input($_POST);
        if (!$areas) $err['wilayat']=market_area_error();
        if (!isset(units()[$v['unit']])) $v['unit'] = '';
        $price = null;
        if ($v['price'] !== '') {
            $pp = str_replace(',', '.', $v['price']);
            if (!is_numeric($pp) || (float)$pp < 0 || (float)$pp > 9999999) $err['price'] = t('err_price'); else $price = round((float)$pp, 3);
        }
        $status = 'active';
        if ($v['category'] === 'chem') {
            if (!$u['seller_verified']) $err[] = t('err_chem_unverified');
            if (mb_strlen($v['ministry_reg']) < 3) $err['ministry_reg'] = t('err_ministry_reg');
            $status = 'pending';
        } else $v['ministry_reg'] = '';
        if (throttle_count('post:' . $u['id'], 3600) >= 15) $err[] = t('err_toomany');
        $photos = collect_photos('sell', 5, $err);
        if (!$err) {
            $photos = claim_photos('sell');
            throttle_hit('post:' . $u['id']);
            garden_tx(function () use (&$id,$u,$v,$areas,$pk,$price,$status,$photos) {
                $id = ins('INSERT INTO listings (user_id,category,title,price,unit,wilayat,description,pickup,ministry_reg,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [$u['id'], $v['category'], $v['title'], $price, $v['unit'], $areas[0], $v['description'], implode(',', $pk), $v['ministry_reg'], $status, now()]);
                market_store_extras($id,$areas);
                attach_photos('l', $id, $photos);
            });
            flash('ok', $status === 'pending' ? t('l_pending') : t('l_posted'));
            redirect($status === 'pending' ? '/account' : '/market/' . $id);
        }
    }
    page(t('add_listing'), view('sell', ['u' => $u, 'err' => $err, 'v' => $v, 'pk' => $pk, 'areas'=>$areas]), ['noindex' => true]);
}

function h_listing(int $id): void
{
    $r = one('SELECT l.*, u.name AS uname, u.phone, u.banned, u.expert_level, u.seller_verified, u.shop_name FROM listings l JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
    $me = current_user();
    $own = $me && $me['id'] == ($r['user_id'] ?? 0);
    if (!$r || (!in_array($r['status'], ['active', 'sold'], true) && !$own && !($me && $me['is_admin']))) { not_found(); return; }
    $r=market_with_areas([$r])[0];
    $ph = photos_of('l', (int)$r['id']);
    $seller = $r['shop_name'] !== '' ? $r['shop_name'] : $r['uname'];
    $tap = $me && !$own && $r['phone'] !== '' && $r['status'] === 'active' && qs('tap') === '1';
    if ($tap) q('INSERT INTO taps (listing_id,user_id,kind,created_at) VALUES (?,?,?,?)', [$r['id'], $me['id'], 'phone', now()]);
    page($r['title'], view('listing', ['r' => $r, 'me' => $me, 'own' => $own, 'ph' => $ph, 'seller' => $seller, 'tap' => $tap]), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['description']) ?? '', 150)]);
}
