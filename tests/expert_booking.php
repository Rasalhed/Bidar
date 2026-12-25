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
    $future=$member('Applicant');
    $client=$member('Visitor');
    $other=$member('Other');
    q('UPDATE users SET expert_title=?,expert_bio=?,expert_specialties=? WHERE id=?',
        ['Horticulturist','I work with <shrubs> and drip systems.','Citrus، irrigation, citrus',$expert]);
    $card=expert_directory_rows($expert)[0];
    verify(!expert_directory_rows($blocked) && !expert_directory_rows($future)
        && !array_intersect(['email','phone','pass_hash'],array_keys($card))
        && !str_contains(expert_card($card),'badge ok') && str_contains(expert_card(expert_directory_rows($verified)[0]),'badge ok'),
        'only active approved profiles appear, with a separate badge for certified experts');
    verify(str_contains(expert_card($card),'No ratings yet') && str_contains(expert_card($card),'&lt;shrubs&gt;')
        && !str_contains(expert_card($card),'<shrubs>') && expert_booking_tags($card['expert_specialties'])===['Citrus','irrigation'],
        'expert cards escape summaries, group bilingual tags and avoid invented ratings');
    verify(count(expert_directory_filter([$card],'ري','citrus','seeb'))===1
        && !expert_directory_filter([$card],'','irrigation','barka') && !expert_directory_filter([$card],'','date',''),
        'expert filters combine bilingual topic search, tags and wilayats');
    $create=static fn(int $eid,int $uid)=>expert_booking_request($eid,$uid,'Review the orchard irrigation','seeb');
    verify(!$create($blocked,$client) && !$create($future,$client) && !$create($expert,$expert),
        'an applicant, a suspended expert and a self-booking cannot receive requests');
    $id=$create($expert,$client);
    $rate=static fn(int $uid,string $v)=>expert_booking_review($id,$uid,$v,'Private note');
    $step=static fn(int $uid,string $action)=>expert_booking_transition($id,$uid,$action,'OMR 12','Tomorrow 09:00');
    verify($id && !$step($other,'quote') && !$step($client,'quote') && !$step($client,'accept')
        && !$step($other,'decline') && !$rate($client,'4') && $step($expert,'quote') && !$step($expert,'quote'),
        'booking proposals respect the two roles, state and one-time transition');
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
