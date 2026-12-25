<?php
declare(strict_types=1);

(function () {
    $lang=$GLOBALS['LANG'] ?? 'ar';
    $GLOBALS['LANG']='en';
    $member=static fn(string $name,string $level='',int $banned=0) =>
        ins('INSERT INTO users (name,email,pass_hash,wilayat,expert_level,banned,created_at) VALUES (?,?,?,?,?,?,?)',
            [$name,'booking-'.$name.'@example.com','fixture','seeb',$level,$banned,now()]);
    $expert=$member('Orchard','field');
    $verified=$member('Agronomist','certified');
    $blocked=$member('Suspended','certified',1);
    $legacy=$member('Legacy','certified');
    $future=$member('Applicant');
    set_pref($expert,'expert_approved_level','field');
    set_pref($verified,'expert_approved_level','certified');
    set_pref($blocked,'expert_approved_level','certified');
    set_pref($expert,'founding_expert','1');
    set_pref($legacy,'founding_expert','1');
    $client=$member('Visitor');
    $other=$member('Other');
    q('UPDATE users SET expert_title=?,expert_bio=?,expert_specialties=? WHERE id=?',
        ['Horticulturist','I work with <shrubs> and drip systems.','Citrus، irrigation, citrus',$expert]);
    $card=expert_directory_rows($expert)[0];
    verify(!expert_directory_rows($blocked) && !expert_directory_rows($future)
        && !array_intersect(['email','phone','pass_hash'],array_keys($card)),
        'only active approved profiles appear and private account details stay hidden');
    $fieldCard=expert_card($card);
    $certifiedCard=expert_card(expert_directory_rows($verified)[0]);
    verify(str_contains($fieldCard,'badge ok') && str_contains($fieldCard,'Field master')
        && str_contains($certifiedCard,'badge ok') && str_contains($certifiedCard,'Certified expert'),
        'both panel-approved levels display their named verification badges');
    verify(str_contains($fieldCard,'founding-badge') && str_contains($fieldCard,'Founding expert')
        && !str_contains($certifiedCard,'founding-badge') && !str_contains($certifiedCard,'Founding expert'),
        'the founding badge requires a separate founding appointment');
    verify(str_contains(expert_card($card),'No ratings yet') && str_contains(expert_card($card),'&lt;shrubs&gt;')
        && !str_contains(expert_card($card),'<shrubs>') && expert_booking_tags($card['expert_specialties'])===['Citrus','irrigation'],
        'expert cards escape summaries, group bilingual tags and avoid invented ratings');
    verify(count(expert_directory_filter([$card],'ري','citrus','seeb'))===1
        && !expert_directory_filter([$card],'','irrigation','barka') && !expert_directory_filter([$card],'','date',''),
        'expert filters combine bilingual topic search, tags and wilayats');
    $create=static fn(int $eid,int $uid)=>expert_booking_request($eid,$uid,'Review the orchard irrigation','seeb');
    $old=one('SELECT * FROM users WHERE id=?',[$legacy]);
    verify(!expert_directory_rows($legacy) && expert_booking_badge($old)==='' && user_badge($old)===''
        && !expert_booking_eligible($legacy,$client) && !$create($legacy,$client),
        'a legacy label and founding preference alone cannot grant badges, directory access or bookings');
    set_pref($legacy,'expert_approved_level','field');
    verify(!expert_directory_rows($legacy) && expert_booking_badge($old)==='' && !$create($legacy,$client),
        'a panel approval for a different level cannot publish the profile or allow bookings');
    verify(expert_booking_eligible($verified,$client) && $create($verified,$client),
        'a certified expert can receive requests without a founding appointment');
    verify(!$create($blocked,$client) && !$create($future,$client) && !$create($expert,$expert),
        'an applicant, a suspended expert and a self-booking cannot receive requests');
    $id=$create($expert,$client);
    $rate=static fn(int $uid,string $v)=>expert_booking_review($id,$uid,$v,'Private note');
    $step=static fn(int $uid,string $action)=>expert_booking_transition($id,$uid,$action,'OMR 12','Tomorrow 09:00');
    verify($id && !$step($other,'quote') && !$step($client,'quote') && !$step($client,'accept')
        && !$step($other,'decline') && !$rate($client,'4') && $step($expert,'quote') && !$step($expert,'quote'),
        'booking proposals respect the two roles, state and one-time transition');
    set_pref($expert,'expert_approved_level','');
    verify(!$step($client,'accept') && !$create($expert,$other),
        'withdrawing panel approval blocks outstanding offers and new requests even if the label remains');
    set_pref($expert,'expert_approved_level','field');
    q("UPDATE users SET expert_level='' WHERE id=?",[$expert]);
    verify(!$step($client,'accept') && !$create($expert,$other),'revoking a listing blocks outstanding offers and new requests');
    q("UPDATE users SET expert_level='field' WHERE id=?",[$expert]);
    verify(!$step($expert,'accept') && $step($client,'accept') && !$step($client,'decline') && $step($client,'done')
        && !$step($client,'done') && !$step($other,'done') && !$rate($client,'5') && $step($expert,'done'),
        'both parties confirm the booking before the rating opens');
    verify(!$rate($other,'3') && !$rate($expert,'3') && !$rate($client,'') && !$rate($client,'0') && !$rate($client,'9')
        && !$rate($client,'1.2') && $rate($client,'4') && !$rate($client,'1'),
        'only the client can leave one whole rating from one to five on their completed booking');
    $id2=$create($expert,$other);
    foreach ([[$expert,'quote'],[$other,'accept'],[$expert,'done'],[$other,'done']] as [$uid,$act])
        expert_booking_transition($id2,$uid,$act,'Free','Thursday');
    expert_booking_review($id2,$other,'3','');
    $card=expert_directory_rows($expert)[0];
    verify((int)$card['nrev']===2 && (float)$card['rating']===3.5 && str_contains(expert_card($card),'★ 3.5')
        && !str_contains(expert_card($card),'Private note'),'directory cards aggregate real reviews and omit private comments');
    $GLOBALS['LANG']='ar';
    verify(str_contains(expert_card($card),'احجز استشارة') && str_contains(expert_card($card),'عدد التقييمات'),
        'expert cards localise rating counts and the booking action in Arabic');
    $GLOBALS['LANG']=$lang;
})();
