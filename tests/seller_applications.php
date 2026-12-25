<?php
declare(strict_types=1);

(static function () {
    $new = static fn($name,$admin=0)=>ins('INSERT INTO users (name,email,is_admin,pass_hash,notify,created_at) VALUES (?,?,?,?,0,?)',
        [$name,$name.'@example.org',$admin,'fixture',now()]);
    $admin = ['id'=>$new('review-shop',1),'is_admin'=>1];
    $uid = $new('nursery-applicant');
    $user = static fn()=>one('SELECT * FROM users WHERE id=?',[$uid]);
    $proposal = ['shop_name'=>'Citrus & Herbs','cr_number'=>'٠١٢٣٤٥٦','note'=>'Private description of nursery stock <tag>',
        'seller_verified'=>1,'expert_level'=>'certified','user_id'=>$admin['id']];
    ob_start();
    imagepng(imagecreatetruecolor(40,50));
    $certificate=ob_get_clean();
    rejected(fn()=>seller_application_submit($admin['id'],$proposal,$certificate),'admin cannot apply as a shop');
    rejected(fn()=>seller_application_submit($uid,['shop_name'=>"A\nB"]+$proposal,$certificate),'invalid shop names rejected');
    rejected(fn()=>seller_application_submit($uid,['note'=>'short']+$proposal,$certificate),'seller review needs a description');
    foreach (['','1','0000000','12345E1','999-20','12345678901',['1234567']] as $invalid) {
        rejected(fn()=>seller_application_submit($uid,['cr_number'=>$invalid]+$proposal,$certificate),'invalid CR number rejected');
    }
    rejected(fn()=>seller_application_submit($uid,$proposal),'a CR number alone cannot open an application');
    foreach (['%PDF-not-a-document','<svg></svg>',str_repeat('0',SELLER_MAX_DOCUMENT+1)] as $bad) {
        rejected(fn()=>seller_application_submit($uid,$proposal,$bad),'invalid certificate upload rolls back the request');
    }
    verify(!seller_application_pending($uid) && throttle_count('verif:'.$uid,86400)===0,'invalid evidence leaves no request or rate charge');
    $previous=ins("INSERT INTO verif_requests(user_id,kind,level,note,created_at) VALUES (?,'shop','shop-v1',?,?)",
        [$uid,garden_json(seller_application_fields($proposal)),now()]);
    $legacy=seller_application_pending($uid);
    rejected(fn()=>expert_application_decide($admin,$previous,true,crChecked:true,registeredName:'Oasis Trading'),'legacy shop cannot be approved without a certificate');
    verify(!str_contains(view('admin_expert_requests',['rows'=>[$legacy+$user()]]),'value="verif_ok"'),
        'incomplete legacy requests have no approval button');
    seller_application_submit($uid,$proposal,$certificate);
    $pending = seller_application_pending($uid);
    $id = (int)$pending['id'];
    verify($id!==$previous && $pending['cr_number']==='0123456' && $pending['doc_path']==='' && seller_request_complete($pending),
        'replacement normalises local digits and stores evidence outside public uploads');
    rejected(fn()=>expert_application_decide($admin,$previous,true,crChecked:true,registeredName:'Oasis Trading'),'stale review cannot approve a replacement');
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
    rejected(fn()=>seller_application_submit($uid,$proposal,$certificate),'a duplicate pending shop is refused');
    rejected(fn()=>expert_application_decide(['id'=>$uid,'is_admin'=>1],$id,true),'applicants cannot approve a shop');
    expert_application_decide($admin,$id,false);
    verify(!seller_application_pending($uid) && $user()['shop_name']==='','declining a seller request publishes nothing');
    verify(account_applications($user())['shop']['action']===L('إعادة التقديم','Apply again'),'a declined shop can be revised from My Account');
    verify(!val('SELECT 1 FROM seller_documents WHERE request_id=?',[$id]),'declining a shop discards the certificate');
    seller_application_submit($uid,['shop_name'=>'New Nursery']+$proposal,$certificate);
    $second = (int)seller_application_pending($uid)['id'];
    q('UPDATE users SET banned=1 WHERE id=?',[$uid]);
    rejected(fn()=>expert_application_decide($admin,$second,true,crChecked:true,registeredName:'Oasis Trading'),'suspended sellers cannot be approved');
    q('UPDATE users SET banned=0 WHERE id=?',[$uid]);
    rejected(fn()=>expert_application_decide($admin,$second,true),'explicit CR confirmation is mandatory');
    verify(seller_request_complete(seller_application_pending($uid)),'missing confirmation preserves evidence for review');
    foreach (['', '123','<name>',"test\nname",str_repeat('x',201)] as $bad) {
        rejected(fn()=>expert_application_decide($admin,$second,true,crChecked:true,registeredName:$bad),'review requires a valid name from the certificate');
    }
    expert_application_decide($admin,$second,true,'certified','2',true,true,'Oasis & Co');
    verify(!val('SELECT 1 FROM seller_documents WHERE request_id=?',[$second]),'grant discards private files');
    $approved = $user();
    verify($approved['shop_name']==='New Nursery' && !$approved['seller_verified'] && !$approved['expert_level']
        && !pref($uid,'founding_expert') && !seller_application_pending($uid),
        'shop approval records the revised shop name without licensing or expert access');
    verify($approved['registered_name']==='Oasis & Co' && $approved['seller_cr_number']==='0123456'
        && str_contains(seller_public_identity($approved),'Oasis &amp; Co') && str_contains(seller_public_identity($approved),'0123456')
        && seller_public_identity(['banned'=>1]+$approved)==='', 'only the approved public identity is shown, separate from the shop name');
    seller_request_submit($uid,'seller','981765','Synthetic licence',$certificate);
    $licence=(int)seller_application_pending($uid,'seller')['id'];
    rejected(fn()=>expert_application_decide($admin,$licence,true,crChecked:true,registeredName:'Other Co'),'a second licence cannot silently replace the shop registration');
    verify($user()['seller_cr_number']==='0123456' && seller_request_complete(seller_application_pending($uid,'seller')),
        'a number mismatch preserves the previous identity and private review evidence');
    expert_application_decide($admin,$licence,false);
    verify(account_applications($approved)['shop']['badge']===L('تمت الموافقة','Approved'),'My Account shows an approved shop');
    rejected(fn()=>expert_application_decide($admin,$second,true),'shop approval cannot be replayed');
    rejected(fn()=>seller_application_submit($uid,$proposal,$certificate),'a new application cannot overwrite an approved shop');
    $another = $new('existing-grower');
    q("UPDATE users SET kind='farmer' WHERE id=?",[$another]);
    set_pref($another,'requested_level','experienced');
    expert_application_submit($another,['requested_level'=>'field','expert_bio'=>'I help with irrigation and fruit trees.','expert_specialties'=>'Irrigation']);
    $grower = one('SELECT * FROM users WHERE id=?',[$another]);
    $cards = account_applications($grower);
    verify(account_membership($grower)===grower_label() && !experienced_grower($another) && $cards['field']['badge']===L('قيد المراجعة','Under review')
        && !$cards['certified']['path'] && $cards['shop']['path']==='/seller/apply','an older grower keeps their membership and can apply for a shop during expert review');
    seller_application_submit($another,$proposal,$certificate);
    $request = seller_application_pending($another);
    q("UPDATE users SET seller_verified=1 WHERE id=?",[$another]);
    expert_application_decide($admin,(int)$request['id'],true,crChecked:true,registeredName:'Oasis Trading');
    verify(val('SELECT shop_name FROM users WHERE id=?',[$another])===$proposal['shop_name']
        && val('SELECT seller_verified FROM users WHERE id=?',[$another]),'a licence decision during shop review leaves the pending shop name independent');
    expert_application_decide($admin,(int)expert_application_pending($another)['id'],false);
    $leaving=$new('pending-deletion');
    seller_application_submit($leaving,$proposal,$certificate);
    $doc=(int)seller_application_pending($leaving)['id'];
    erase_member_account($leaving);
    verify(!val('SELECT 1 FROM seller_documents WHERE request_id=?',[$doc]),'account removal deletes seller documents');
})();
