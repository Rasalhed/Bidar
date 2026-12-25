<?php
declare(strict_types=1);

(static function () {
    $new = static fn($name,$admin=0)=>ins('INSERT INTO users (name,email,is_admin,pass_hash,notify,created_at) VALUES (?,?,?,?,0,?)',
        [$name,$name.'@example.org',$admin,'fixture',now()]);
    $admin = ['id'=>$new('review-shop',1),'is_admin'=>1];
    $uid = $new('nursery-applicant');
    $user = static fn()=>one('SELECT * FROM users WHERE id=?',[$uid]);
    $proposal = ['shop_name'=>'Citrus & Herbs','note'=>'Private description of nursery stock <tag>',
        'seller_verified'=>1,'expert_level'=>'certified','user_id'=>$admin['id']];
    rejected(fn()=>seller_application_submit($admin['id'],$proposal),'admin cannot apply as a shop');
    rejected(fn()=>seller_application_submit($uid,['shop_name'=>"A\nB"]+$proposal),'invalid shop names rejected');
    rejected(fn()=>seller_application_submit($uid,['note'=>'short']+$proposal),'seller review needs a description');
    seller_application_submit($uid,$proposal);
    $pending = seller_application_pending($uid);
    $id = (int)$pending['id'];
    verify($pending['kind']==='shop' && !expert_application_pending($uid) && $user()['shop_name']===''
        && seller_application_read($pending)===array_intersect_key($proposal,array_flip(['shop_name','note'])),
        'shop data goes to a private request for the signed-in user');
    $cards = account_applications($user());
    verify($cards['shop']['badge']===L('قيد المراجعة','Under review') && $cards['field']['path']==='/expert/apply?level=field'
        && $cards['certified']['path']==='/expert/apply?level=certified','a pending shop leaves both expert choices available');
    $html = view('admin_expert_requests',['rows'=>[$pending+$user()]]);
    verify(str_contains($html,'Citrus &amp; Herbs') && str_contains($html,'&lt;tag&gt;')
        && !str_contains($html,'name="expert_level"') && str_contains($html,'value="verif_ok"'),
        'admin can review escaped shop requests without granting expert status');
    rejected(fn()=>seller_application_submit($uid,$proposal),'a duplicate pending shop is refused');
    rejected(fn()=>expert_application_decide(['id'=>$uid,'is_admin'=>1],$id,true),'applicants cannot approve a shop');
    expert_application_decide($admin,$id,false);
    verify(!seller_application_pending($uid) && $user()['shop_name']==='','declining a seller request publishes nothing');
    verify(account_applications($user())['shop']['action']===L('إعادة التقديم','Apply again'),'a declined shop can be revised from My Account');
    seller_application_submit($uid,['shop_name'=>'New Nursery']+$proposal);
    $second = (int)seller_application_pending($uid)['id'];
    q('UPDATE users SET banned=1 WHERE id=?',[$uid]);
    rejected(fn()=>expert_application_decide($admin,$second,true),'suspended sellers cannot be approved');
    q('UPDATE users SET banned=0 WHERE id=?',[$uid]);
    expert_application_decide($admin,$second,true,'certified','2',true);
    $approved = $user();
    verify($approved['shop_name']==='New Nursery' && !$approved['seller_verified'] && !$approved['expert_level']
        && !pref($uid,'founding_expert') && !seller_application_pending($uid),
        'shop approval publishes only the revised shop name without licensing or expert access');
    verify(account_applications($approved)['shop']['badge']===L('تمت الموافقة','Approved'),'My Account shows an approved shop');
    rejected(fn()=>expert_application_decide($admin,$second,true),'shop approval cannot be replayed');
    rejected(fn()=>seller_application_submit($uid,$proposal),'a new application cannot overwrite an approved shop');
    $another = $new('existing-grower');
    q("UPDATE users SET kind='farmer' WHERE id=?",[$another]);
    set_pref($another,'requested_level','experienced');
    expert_application_submit($another,['requested_level'=>'field','expert_bio'=>'I help with irrigation and fruit trees.','expert_specialties'=>'Irrigation']);
    $grower = one('SELECT * FROM users WHERE id=?',[$another]);
    $cards = account_applications($grower);
    verify(account_membership($grower)===grower_label() && !experienced_grower($another) && $cards['field']['badge']===L('قيد المراجعة','Under review')
        && !$cards['certified']['path'] && $cards['shop']['path']==='/seller/apply','an older grower keeps their membership and can apply for a shop during expert review');
    seller_application_submit($another,$proposal);
    $request = seller_application_pending($another);
    q("UPDATE users SET seller_verified=1 WHERE id=?",[$another]);
    expert_application_decide($admin,(int)$request['id'],true);
    verify(val('SELECT shop_name FROM users WHERE id=?',[$another])===$proposal['shop_name']
        && val('SELECT seller_verified FROM users WHERE id=?',[$another]),'a licence decision during shop review leaves the pending shop name independent');
    expert_application_decide($admin,(int)expert_application_pending($another)['id'],false);
})();
