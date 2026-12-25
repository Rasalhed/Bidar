<?php
declare(strict_types=1);

(function () {
    $old = $_POST;
    $new = static fn($name,$admin=0)=>ins('INSERT INTO users (name,email,is_admin,pass_hash,notify,created_at) VALUES (?,?,?,?,0,?)',
        [$name,$name.'@example.org',$admin,'fixture',now()]);
    $a = $new('review-expert',1);
    $me = ['id'=>$a,'is_admin'=>1];
    $id = $new('expert-candidate');
    $other = $new('expert-legacy');
    $user = static fn()=>one('SELECT * FROM users WHERE id=?',[$id]);
    $data = ['expert_title'=>'Orchard adviser','expert_bio'=>'I help orchard owners with pomegranates and citrus.',
        'expert_specialties'=>'Pruning،    soil , PRUNING, نخيل','expert_level'=>'certified','note'=>'Private referee note'];
    rejected(fn()=>expert_application_submit($a,$data),'administrators cannot apply for expert status');
    rejected(fn()=>expert_application_submit($id,['expert_bio'=>'...']+$data),'an application needs a meaningful short summary');
    rejected(fn()=>expert_application_submit($id,['expert_specialties'=>', ،']+$data),'empty tags are refused');
    rejected(fn()=>expert_application_submit($id,['expert_specialties'=>'A,B,C,D,E,F,G,H,I']+$data),'too many expertise tags refused');
    rejected(fn()=>expert_application_submit($id,['requested_level'=>'administrator']+$data),'invalid requested levels are refused');
    $form = ['title'=>'Application','u'=>$user(),'pending'=>null,'profile'=>$data,'latest'=>null,'err'=>[]];
    foreach (['member','experienced'] as $intent) {
        set_pref($id,'requested_level',$intent);
        $apply = view('expert_apply',$form);
        verify(str_contains($apply,e(membership_options()[$intent])) && !str_contains($apply,' checked'),
            $intent.' signup intent is displayed without suggesting expert status');
    }
    set_pref($id,'requested_level','field');
    $apply = view('expert_apply',$form);
    verify(str_contains($apply,'name="requested_level" value="field" checked')
        && !str_contains($apply,'name="requested_level" value="certified" checked'),'signup intent preselects the relevant evidence');
    expert_application_submit($id,['requested_level'=>'certified','founding_expert'=>'1','panel_agronomists'=>'3']+$data);
    $first = expert_application_pending($id);
    $proposed = expert_application_read($first);
    verify(!is_expert($user()) && !$user()['expert_bio'] && !$user()['expert_specialties']
        && $proposed['expert_specialties']==='Pruning, soil, نخيل' && !isset($proposed['expert_level']),
        'pending expert data stays private and cannot request automatic certification');
    rejected(fn()=>expert_application_submit($id,['requested_level'=>'field']+$data),'one open expert application per account');
    verify(($proposed['requested_level']??'')==='certified' && pref($id,'requested_level')==='certified'
        && pref($id,'expert_approved_level')==='' && pref($id,'founding_expert')==='',
        'applicants can revise the requested level without awarding themselves privileges');
    $request = (int)$first['id'];
    rejected(fn()=>expert_application_decide(['id'=>$other,'is_admin'=>0],$request,true),'ordinary members cannot approve experts');
    rejected(fn()=>expert_application_decide(['id'=>$id,'is_admin'=>1],$request,true),'candidates cannot approve themselves');
    rejected(fn()=>expert_application_decide($me,$request,true,'administrator'),'unrecognised admin decisions roll back');
    rejected(fn()=>expert_application_decide($me,$request,true,'field'),'admin approval needs a panel attestation');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified','1',true),'a one-agronomist panel cannot verify credentials');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified','4',true),'a four-agronomist panel is not accepted');
    verify(!is_expert($user()) && expert_application_pending($id) && pref($id,'founding_expert')==='',
        'invalid approvals leave the application pending and the account unchanged');
    $_POST = ['expert_level'=>'certified','panel_agronomists'=>'3'];
    rejected(fn()=>admin_member_change($me,$id,'user'),'member management cannot bypass review of a pending profile');
    $rows = [array_merge($first,array_intersect_key($user(),array_flip(['name','email','expert_level','wilayat','banned'])))];
    $queue = view('admin_expert_requests',compact('rows'));
    verify(str_contains($queue,'Private referee note') && str_contains($queue,'Orchard adviser')
        && str_contains($queue,'Pruning') && str_contains($queue,'<strong>'.e(expert_level_name('certified')).'</strong>')
        && !str_contains($queue,'value="certified" selected'),
        'the admin queue displays the proposed profile and private note without selecting a level');
    verify(str_contains($queue,'name="panel_agronomists" required') && str_contains($queue,'name="founding_expert"')
        && str_contains($queue,'formnovalidate'),'panel confirmation required on approval only');
    $count = active_founding_experts();
    expert_application_decide($me,$request,true,'field','2',true);
    $review = json_decode(pref($id,'expert_panel_review'),true);
    verify($review['admin']===$a && $review['level']==='field' && $review['basis']==='results' && $review['agronomists']===2
        && pref($id,'expert_approved_level')==='field' && pref($id,'founding_expert')==='1' && active_founding_experts()===$count+1,
        'field masters require results and can join the founding cohort');
    verify($user()['expert_level']==='field' && $user()['expert_bio']===$data['expert_bio']
        && $user()['expert_title']===$data['expert_title'] && $user()['expert_specialties']===$proposed['expert_specialties']
        && !expert_application_pending($id) && !str_contains(garden_json($user()),'Private referee note'),
        'approval publishes only the reviewed fields and keeps evidence private');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified'),'review decisions cannot be replayed');
    expert_application_submit($id,['expert_title'=>'New title']+$data);
    $request = (int)expert_application_pending($id)['id'];
    verify($user()['expert_title']==='Orchard adviser','expert changes remain unpublished until reviewed');
    expert_application_decide($me,$request,false);
    verify($user()['expert_title']==='Orchard adviser' && $user()['expert_level']==='field',
        'rejection retains the existing approved profile');
    expert_application_submit($id,['expert_title'=>'Fruit consultant']+$data);
    expert_application_decide($me,(int)expert_application_pending($id)['id'],true,'certified','3');
    $review = json_decode(pref($id,'expert_panel_review'),true);
    verify($review['basis']==='credentials' && $review['agronomists']===3 && pref($id,'founding_expert')==='1',
        'credential review records its panel and retains the founding badge');
    verify($user()['expert_title']==='Fruit consultant' && $user()['expert_level']==='certified',
        'admin can explicitly award a verified badge after reviewing the update');
    $legacy = ins("INSERT INTO verif_requests (user_id,kind,level,note,created_at) VALUES (?,'expert','certified',?,?)",
        [$other,'Legacy text with requested level',now()]);
    rejected(fn()=>expert_application_decide($me,$legacy,true),'legacy requests require an explicit panel review');
    expert_application_decide($me,$legacy,true,'field','2',true);
    verify(val('SELECT expert_level FROM users WHERE id=?',[$other])==='field','legacy requests cannot self-certify');
    expert_application_submit($other,$data);
    verify(pref($other,'requested_level')==='','older submissions without a requested level do not add a preference');
    $request = (int)expert_application_pending($other)['id'];
    $_POST = ['expert_level'=>''];
    admin_member_change($me,$other,'user');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified'),'revoking an expert invalidates older pending approvals');
    verify(val('SELECT expert_level FROM users WHERE id=?',[$other])==='' && !expert_application_pending($other)
        && pref($other,'founding_expert')==='' && pref($other,'expert_panel_review')==='' && pref($other,'expert_approved_level')==='',
        'revocation removes access and retires unreviewed changes');
    $seller = ins("INSERT INTO verif_requests (user_id,kind,note,created_at) VALUES (?,'seller',?,?)",[$other,'Seller credentials',now()]);
    rejected(fn()=>expert_application_decide($me,$seller,true,crChecked:true,registeredName:'Oasis Trading'),'old licence requests need a certificate');
    ob_start();
    imagepng(imagecreatetruecolor(40,40));
    $certificate=ob_get_clean();
    seller_request_submit($other,'seller','1234567','Synthetic licence',$certificate);
    $seller=(int)seller_application_pending($other,'seller')['id'];
    expert_application_decide($me,$seller,true,'certified',crChecked:true,registeredName:'Oasis Trading');
    verify(val('SELECT seller_verified FROM users WHERE id=?',[$other]) && val('SELECT expert_level FROM users WHERE id=?',[$other])==='',
        'seller approvals stay separate from expert permissions');
    q("UPDATE users SET expert_level='field' WHERE id=?",[$other]);
    $_POST = ['expert_level'=>'field','seller_verified'=>'1'];
    admin_member_change($me,$other,'user');
    verify(pref($other,'expert_approved_level')==='','saving an unrelated seller permission cannot publish a legacy expert profile');
    $_POST['founding_expert']='1';
    rejected(fn()=>admin_member_change($me,$other,'user'),'unreviewed legacy accounts cannot be marked as founders');
    $_POST['panel_agronomists']='2';
    admin_member_change($me,$other,'user');
    verify(pref($other,'expert_approved_level')==='field' && pref($other,'founding_expert')==='1',
        'explicit panel review publishes a legacy profile without requiring a level change');
    $_POST = $old;
})();
