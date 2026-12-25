<?php
declare(strict_types=1);

require_once __DIR__.'/market_areas.php';

/** Public seller links are never fetched by Bidar. Allow a bare domain and keep its path. */
function listing_website(string $url): string
{
    $url=trim($url);
    if ($url==='' || strlen($url)>500 || preg_match('~[\x00-\x20\x7f<>"\\\\]~',$url)) return '';
    if (!preg_match('~^https?://~i',$url)) $url='https://'.$url;
    // Preserve links pasted with an Arabic product name in the path.
    $url=preg_replace_callback('/[^\x00-\x7F]+/',static fn($m)=>rawurlencode($m[0]),$url);
    if (strlen($url)>500 || !filter_var($url,FILTER_VALIDATE_URL)) return '';
    $parts=parse_url($url);
    if (!$parts || isset($parts['user']) || isset($parts['pass'])
        || !preg_match('/\.[a-z][a-z0-9-]+$/i',$parts['host']??'')) return '';
    return $url;
}

function listing_contact_phone(string $input): string
{
    if ($input==='' || mb_strlen($input)>32) return '';
    $number=str_replace([' ','-','(',')'],'',ascii_digits($input));
    if (!preg_match('/^\+?[0-9]+$/D',$number)) return '';
    if (str_starts_with($number,'+')) $digits=substr($number,1);
    elseif (str_starts_with($number,'00')) $digits=substr($number,2);
    else $digits=normalize_phone($number);
    if (!valid_phone($digits) || str_starts_with($digits,'0')
        || (str_starts_with($digits,'968') && strlen($digits)!==11)) return '';
    return '+'.$digits;
}

function listing_contact_email(string $input): string
{
    if (strlen($input)>254 || !filter_var($input,FILTER_VALIDATE_EMAIL)) return '';
    return $input;
}

/** Only fields entered on this listing may be public. Never fall back to the account. */
function listing_contact_input(array &$err): array
{
    $changes=[];
    foreach (['website'=>'listing_website','contact_phone'=>'listing_contact_phone','contact_email'=>'listing_contact_email'] as $name=>$parse) {
        if (!array_key_exists($name,$_POST)) continue;
        $raw=post($name);
        $changes[$name]=$parse($raw);
        if (!is_string($_POST[$name]) || ($raw!=='' && $changes[$name]==='')) {
            $changes[$name]=$raw;
            $err[$name]=match ($name) {
                'website'=>L('أدخل عنوان موقع صالحاً مثل example.com أو اترك الحقل فارغاً.',
                    'Enter a valid website such as example.com or leave this field blank.'),
                'contact_phone'=>L('أدخل رقم هاتف صحيحاً أو اترك الحقل فارغاً.','Enter a valid phone number or leave this field blank.'),
                'contact_email'=>t('err_email'),
            };
        }
    }
    return $changes;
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
    $sort = qs('sort');
    $order = match ($sort) {
        'low' => 'price IS NULL, price ASC, id DESC',
        'high' => 'price IS NULL, price DESC, id DESC',
        default => 'id DESC',
    };
    $where = ["status = 'active'"];
    $args = [];
    if (isset(categories()[$cat])) { $where[] = 'category = ?'; $args[] = $cat; }
    if (isset(wilayats()[$w])) { $where[] = MARKET_AREA_FILTER; array_push($args,$w,$w); }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM listings WHERE $W", $args);
    $rows = all("SELECT listings.*, (SELECT seller_verified FROM users WHERE users.id=listings.user_id AND banned=0) AS trusted FROM listings WHERE $W ORDER BY $order LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
    $qsKeep = fn(array $x) => http_build_query(array_filter(array_merge(['cat' => $cat, 's' => $s, 'w' => $w, 'sort' => $sort], $x)));
    page(L('السوق', 'Marketplace'), view('market', ['cat' => $cat, 'w' => $w, 's' => $s, 'sort' => $sort, 'rows' => market_with_areas($rows), 'keep' => $qsKeep, 'pager' => pager($total, $pg, $per, url('/market') . '?' . $qsKeep([]))]));
}

function h_sell(): void
{
    $u = require_login();
    if (is_post()) csrf_check();
    if (!seller_can_list($u)) redirect('/seller/apply');
    $err = []; $v = ['category' => '', 'title' => '', 'price' => '', 'unit' => 'piece', 'description' => '', 'ministry_reg' => ''];
    $areas=['all'];
    $pk = [];
    if (is_post()) {
        foreach ($v as $k => $_) $v[$k] = post($k);
        $v+=listing_contact_input($err);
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
                $id = ins('INSERT INTO listings (user_id,category,title,price,unit,wilayat,description,pickup,ministry_reg,website,contact_phone,contact_email,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$u['id'], $v['category'], $v['title'], $price, $v['unit'], $areas[0], $v['description'], implode(',', $pk), $v['ministry_reg'],
                    $v['website']??'', $v['contact_phone']??'', $v['contact_email']??'', $status, now()]);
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
    $r = one('SELECT l.*, u.name AS uname, u.phone, u.banned, u.expert_level, u.seller_verified, u.shop_name, u.registered_name, u.seller_cr_number FROM listings l JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
    $me = current_user();
    $own = $me && $me['id'] == ($r['user_id'] ?? 0);
    if (!$r || (!in_array($r['status'], ['active', 'sold'], true) && !$own && !($me && $me['is_admin']))) { not_found(); return; }
    $r=market_with_areas([$r])[0];
    $ph = photos_of('l', (int)$r['id']);
    $seller = $r['shop_name'] !== '' ? $r['shop_name'] : $r['uname'];
    // Keep direct calls and the signed-in WhatsApp action on the same number.
    $r['contact_phone']=empty($r['banned']) ? listing_contact_phone($r['contact_phone']) : '';
    if ($r['contact_phone']!=='') $r['phone']=substr($r['contact_phone'],1);
    if (!empty($r['banned'])) $r['phone']='';
    $tap = $me && !$own && $r['phone'] !== '' && $r['status'] === 'active' && qs('tap') === '1';
    if ($tap) q('INSERT INTO taps (listing_id,user_id,kind,created_at) VALUES (?,?,?,?)', [$r['id'], $me['id'], 'phone', now()]);
    page($r['title'], view('listing', ['r' => $r, 'me' => $me, 'own' => $own, 'ph' => $ph, 'seller' => $seller, 'tap' => $tap]), ['desc' => clip(preg_replace('/\s+/u', ' ', $r['description']) ?? '', 150)]);
}
