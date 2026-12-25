<?php
declare(strict_types=1);

// Only admins can approve a shop name or a restricted-product licence.
// Both allow ordinary listings. A shop approval never confers a licence.
function seller_can_list(array $user): bool
{
    return empty($user['banned']) && (!empty($user['seller_verified']) || trim($user['shop_name'] ?? '')!=='');
}

function seller_application_pending(int $uid): ?array
{
    return one("SELECT * FROM verif_requests WHERE user_id=? AND kind='shop' AND status='open' ORDER BY id DESC LIMIT 1",[$uid]);
}

function seller_application_fields(array $values): array
{
    $name = $values['shop_name'] ?? '';
    $note = $values['note'] ?? '';
    garden_require(is_string($name) && mb_check_encoding($name,'UTF-8') && mb_strlen(trim($name))>=2
        && mb_strlen($name)<=120 && preg_match('/[\p{L}\p{N}]/u',$name)
        && !preg_match('/[\p{Cc}\x{2028}-\x{202e}\x{2066}-\x{2069}]/u',$name),
        L('اكتب اسم المحل في سطر واحد من حرفين إلى 120 حرفاً.', 'Enter a shop name of 2 to 120 characters on one line.'));
    garden_require(is_string($note) && mb_check_encoding($note,'UTF-8') && mb_strlen(trim($note))>=10
        && mb_strlen($note)<=800 && preg_match('/\p{L}/u',$note)
        && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\x{202a}-\x{202e}\x{2066}-\x{2069}]/u',$note),
        L('صِف ما تبيعه في 10 إلى 800 حرف.', 'Describe what you sell in 10 to 800 characters.'));
    return ['shop_name'=>trim($name),'note'=>trim($note)];
}

function seller_application_read(array $request): array
{
    $fields = json_decode((string)$request['note'],true);
    garden_require($request['kind']==='shop' && $request['level']==='shop-v1' && is_array($fields),
        L('تعذّرت قراءة الطلب.', 'Could not read this application.'));
    return seller_application_fields($fields);
}

function seller_application_submit(int $uid,array $values): void
{
    $fields = seller_application_fields($values);
    garden_tx(function () use ($uid,$fields) {
        $member = expert_application_lock($uid);
        garden_require(!$member['banned'] && val("SELECT 1 FROM users WHERE id=? AND seller_verified=0 AND shop_name=''",[$uid]),t('err_403'));
        garden_require(!seller_application_pending($uid),
            L('طلبك قيد المراجعة بالفعل.', 'Your application is already under review.'));
        $key = 'verif:'.$uid;
        garden_require(throttle_count($key,86400)<3,t('err_toomany'));
        throttle_hit($key);
        q("INSERT INTO verif_requests (user_id,kind,level,note,status,created_at) VALUES (?,'shop','shop-v1',?,'open',?)",
            [$uid,garden_json($fields),now()]);
    });
}

function h_seller_apply(): void
{
    header('Cache-Control: private, no-store');
    $u = require_login();
    $uid = (int)$u['id'];
    $pending = seller_application_pending($uid);
    $approved = !$pending && seller_can_list($u);
    $err = [];
    $fields = ['shop_name'=>'','note'=>''];
    $declined = false;
    if ($pending) {
        try { $fields = seller_application_read($pending); }
        catch (DomainException $e) { $err[] = $e->getMessage(); }
    } elseif (!$approved) {
        $latest = one("SELECT * FROM verif_requests WHERE user_id=? AND kind='shop' ORDER BY id DESC LIMIT 1",[$uid]);
        $declined = ($latest['status'] ?? '')==='rejected';
        if ($declined) {
            try { $fields = seller_application_read($latest); }
            catch (DomainException $e) { $err[] = $e->getMessage(); }
        }
    }
    if (is_post()) {
        csrf_check();
        if ($pending || $approved) redirect('/seller/apply');
        $fields = ['shop_name'=>post('shop_name'),'note'=>post('note')];
        try {
            seller_application_submit($uid,$fields);
            redirect('/seller/apply');
        } catch (DomainException $e) { $err[] = $e->getMessage(); }
    }
    $title = L('طلب بائع','Seller application');
    page($title,view('seller_apply',compact('title','u','approved','pending','declined','fields','err')),
        ['noindex'=>true,'back'=>'/account']);
}
