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
    expert_application_submit($id,$data);
    $first = expert_application_pending($id);
    $proposed = expert_application_read($first);
    verify(!is_expert($user()) && !$user()['expert_bio'] && !$user()['expert_specialties']
        && $proposed['expert_specialties']==='Pruning, soil, نخيل' && !isset($proposed['expert_level']),
        'pending expert data stays private and cannot request automatic certification');
    rejected(fn()=>expert_application_submit($id,$data),'one open expert application per account');
    $request = (int)$first['id'];
    rejected(fn()=>expert_application_decide(['id'=>$other,'is_admin'=>0],$request,true),'ordinary members cannot approve experts');
    rejected(fn()=>expert_application_decide(['id'=>$id,'is_admin'=>1],$request,true),'candidates cannot approve themselves');
    rejected(fn()=>expert_application_decide($me,$request,true,'administrator'),'unrecognised admin decisions roll back');
    $_POST = ['expert_level'=>'certified'];
    rejected(fn()=>admin_member_change($me,$id,'user'),'member management cannot bypass review of a pending profile');
    $rows = [array_merge($first,array_intersect_key($user(),array_flip(['name','email','expert_level','wilayat','banned'])))];
    $queue = view('admin_expert_requests',compact('rows'));
    verify(str_contains($queue,'Private referee note') && str_contains($queue,'Orchard adviser')
        && str_contains($queue,'Pruning') && !str_contains($queue,'value="certified" selected'),
        'admin sees the submitted profile and private note with standard approval as the default');
    expert_application_decide($me,$request,true);
    verify($user()['expert_level']==='field' && $user()['expert_bio']===$data['expert_bio']
        && $user()['expert_title']===$data['expert_title'] && $user()['expert_specialties']===$proposed['expert_specialties']
        && !expert_application_pending($id) && !str_contains(garden_json($user()),'Private referee note'),
        'approval publishes only reviewed details and no automatic verification badge');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified'),'review decisions cannot be replayed');
    expert_application_submit($id,['expert_title'=>'New title']+$data);
    $request = (int)expert_application_pending($id)['id'];
    verify($user()['expert_title']==='Orchard adviser','expert changes remain unpublished until reviewed');
    expert_application_decide($me,$request,false);
    verify($user()['expert_title']==='Orchard adviser' && $user()['expert_level']==='field',
        'rejection retains the existing approved profile');
    expert_application_submit($id,['expert_title'=>'Fruit consultant']+$data);
    expert_application_decide($me,(int)expert_application_pending($id)['id'],true,'certified');
    verify($user()['expert_title']==='Fruit consultant' && $user()['expert_level']==='certified',
        'admin can explicitly award a verified badge after reviewing the update');
    $legacy = ins("INSERT INTO verif_requests (user_id,kind,level,note,created_at) VALUES (?,'expert','certified',?,?)",
        [$other,'Legacy text with requested level',now()]);
    expert_application_decide($me,$legacy,true);
    verify(val('SELECT expert_level FROM users WHERE id=?',[$other])==='field','legacy requests cannot self-certify');
    expert_application_submit($other,$data);
    $request = (int)expert_application_pending($other)['id'];
    $_POST = ['expert_level'=>''];
    admin_member_change($me,$other,'user');
    rejected(fn()=>expert_application_decide($me,$request,true,'certified'),'revoking an expert invalidates older pending approvals');
    verify(val('SELECT expert_level FROM users WHERE id=?',[$other])==='' && !expert_application_pending($other),
        'revocation removes access and retires unreviewed changes');
    $seller = ins("INSERT INTO verif_requests (user_id,kind,note,created_at) VALUES (?,'seller',?,?)",[$other,'Seller credentials',now()]);
    expert_application_decide($me,$seller,true,'certified');
    verify(val('SELECT seller_verified FROM users WHERE id=?',[$other]) && val('SELECT expert_level FROM users WHERE id=?',[$other])==='',
        'seller approvals stay separate from expert permissions');
    $_POST = $old;
})();
