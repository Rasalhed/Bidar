<?php
declare(strict_types=1);

require_once __DIR__.'/seller_documents.php';

// Only admins can approve a shop name or a restricted-product licence.
// Both allow ordinary listings. A shop approval never confers a licence.
function seller_can_list(array $user): bool
{
    return empty($user['banned']) && (!empty($user['seller_verified']) || trim($user['shop_name'] ?? '')!=='');
}

function seller_application_pending(int $uid,string $kind='shop'): ?array
{
    return one("SELECT * FROM verif_requests WHERE user_id=? AND kind=? AND status='open' ORDER BY id DESC LIMIT 1",[$uid,$kind]);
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

function seller_application_submit(int $uid,array $values,?string $certificate=null): void
{
    $fields=seller_application_fields($values);
    seller_request_submit($uid,'shop',$values['cr_number']??null,garden_json($fields),$certificate);
}

// Both kinds can grant access to listings. Neither can skip the CR check.
// A member can replace an incomplete legacy request with a fresh review ID.
function seller_request_submit(int $uid,string $kind,mixed $number,string $note,?string $certificate,?string $licence=null): void
{
    garden_require(in_array($kind,['shop','seller'],true));
    $number=seller_cr_number($number);
    garden_tx(function () use ($uid,$kind,$number,$note,$certificate,$licence) {
        $member=expert_application_lock($uid);
        $pending=seller_application_pending($uid,$kind);
        garden_require(!$member['banned'] && ($kind==='shop'
            ? ($member['shop_name']==='' && (!$member['seller_verified'] || $pending))
            : !$member['seller_verified']),t('err_403'));
        garden_require(!$pending || !seller_request_complete($pending),
            L('طلبك قيد المراجعة بالفعل.', 'Your application is already under review.'));
        $key='verif:'.$uid;
        garden_require(throttle_count($key,86400)<3,t('err_toomany'));
        if ($pending) {
            q("UPDATE verif_requests SET status='replaced' WHERE user_id=? AND kind=? AND status='open' AND (cr_number='' OR id=?)",
                [$uid,$kind,$pending['id']]);
            q('DELETE FROM seller_documents WHERE request_id=?',[$pending['id']]);
        }
        $id=ins("INSERT INTO verif_requests (user_id,kind,level,note,cr_number,status,created_at) VALUES (?,?,?,?,?,'open',?)",
            [$uid,$kind,$kind==='shop'?'shop-v1':'',$note,$number,now()]);
        seller_request_documents($id,$certificate,$licence);
        throttle_hit($key);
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
    $number='';
    $incomplete=$pending && !seller_request_complete($pending);
    $declined = false;
    if ($pending) {
        $number=$pending['cr_number'];
        try { $fields = seller_application_read($pending); }
        catch (DomainException $e) { $err[] = $e->getMessage(); }
    } elseif (!$approved) {
        $latest = one("SELECT * FROM verif_requests WHERE user_id=? AND kind='shop' ORDER BY id DESC LIMIT 1",[$uid]);
        $declined = ($latest['status'] ?? '')==='rejected';
        if ($declined) {
            $number=$latest['cr_number'];
            try { $fields = seller_application_read($latest); }
            catch (DomainException $e) { $err[] = $e->getMessage(); }
        }
    }
    if (is_post()) {
        csrf_check();
        if (($pending && !$incomplete) || $approved) redirect('/seller/apply');
        $number=post('cr_number');
        $fields = ['shop_name'=>post('shop_name'),'note'=>post('note')];
        try {
            seller_application_submit($uid,$fields+['cr_number'=>$number],seller_upload('cr_certificate'));
            redirect('/seller/apply');
        } catch (DomainException $e) { $err[] = $e->getMessage(); }
    }
    $title = L('طلب بائع','Seller application');
    page($title,view('seller_apply',compact('title','u','approved','pending','declined','fields','err','incomplete','number')),
        ['noindex'=>true,'back'=>'/account']);
}
