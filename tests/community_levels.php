<?php
declare(strict_types=1);

(static function (): void {
    $old = lang();
    $GLOBALS['LANG'] = 'en';
    $member = static fn(string $name): int => ins(
        "INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,'fixture',?)",
        [$name,'community-level-'.$name.'@example.org',now()]);
    $author = $member('Grower');
    $asker = $member('Asker');
    $voters = array_map($member,['One','Two','Three','Four','Five']);
    $profile = static fn(): array => one('SELECT * FROM users WHERE id=?',[$author]);
    $question = static fn(int $uid): int => ins(
        "INSERT INTO questions (user_id,title,body,created_at,last_activity) VALUES (?,'Question','Plant care',?,?)",
        [$uid,now(),now()]);
    $answer = static fn(int $qid): int => ins(
        "INSERT INTO answers (question_id,user_id,body,helpful_n,created_at) VALUES (?,?,'Field observation',999,?)",
        [$qid,$author,now()]);
    $vote = static fn(int $aid,int $uid) => q('INSERT INTO helpful (answer_id,user_id) VALUES (?,?)',[$aid,$uid]);

    q('UPDATE users SET grower_ok=1, champion=1 WHERE id=?',[$author]);
    set_pref($author,'requested_level','experienced');
    $a = $answer($question($asker));
    $b = $answer($question($asker));
    $third = $question($voters[4]);
    $c = $answer($third);
    foreach ($voters as $i=>$voter) $vote($i<2 ? $a : $b,$voter);
    verify(!experienced_grower($author) && !is_expert($profile())
        && str_contains(community_badge($profile(),false),'Member'),
        'five supporters across only two answers, signup intent, legacy flags and cached counts do not earn a level');

    q('DELETE FROM helpful WHERE answer_id=? AND user_id=?',[$b,$voters[4]]);
    $vote($c,$voters[0]);
    $vote($c,$author);
    $vote($answer($question($author)),$asker);
    q('UPDATE questions SET best_answer=? WHERE id=?',[$c,$question($asker)]);
    verify(!experienced_grower($author),
        'four distinct supporters cannot be supplemented by self votes, own questions or mismatched best answers');

    q('UPDATE questions SET best_answer=? WHERE id=?',[$c,$third]);
    verify(experienced_grower($author),'the fifth member choosing Best Answer qualifies the grower');
    $vote($c,$voters[4]);
    $people = grower_directory([$author,$asker,$author]);
    verify(array_keys($people)===[$author] && (int)$people[$author]['supporters']===5
        && (int)$people[$author]['appreciated']===3 && !grower_directory([])
        && !array_intersect(['email','phone','pass_hash'],array_keys($people[$author])),
        'Helpful and Best Answer count each supporter and public answer once, without contact data');
    $badge = community_badge($profile(),true);
    $directory = view('growers',['people'=>$people,'uid'=>$asker]);
    verify(str_contains($badge,'Experienced grower') && !str_contains(strtolower($badge),'expert')
        && !str_contains($badge,'badge ok') && str_contains($directory,'at your own risk')
        && str_contains($directory,'aria-describedby="risk-'.$author.'"')
        && str_contains($directory,'/growers/'.$author.'/help')
        && !str_contains(view('growers',['people'=>$people,'uid'=>$author]),'/growers/'.$author.'/help'),
        'community recognition displays the risk notice beside peer help and no self-request or expert badge');

    foreach ([
        ['answers','status',$c,'hidden','visible'],
        ['answers','is_ai',$c,1,0],
        ['questions','status',$third,'hidden','visible'],
        ['questions','group_id',$third,42,0],
        ['users','banned',$voters[1],1,0],
        ['users','banned',$asker,1,0],
        ['users','banned',$author,1,0],
    ] as [$table,$field,$id,$exclude,$restore]) {
        q("UPDATE $table SET $field=? WHERE id=?",[$exclude,$id]);
        verify(!experienced_grower($author),"recognition excludes $table.$field=$exclude for record $id");
        q("UPDATE $table SET $field=? WHERE id=?",[$restore,$id]);
    }

    foreach (['field','certified'] as $level) {
        q('UPDATE users SET expert_level=? WHERE id=?',[$level,$author]);
        verify(!is_expert($profile()) && experienced_grower($author)
            && !str_contains(community_badge($profile(),true),'badge ok'),
            "unapproved or mismatched $level evidence grants no expert status");
        set_pref($author,'expert_approved_level',$level);
        $badge = community_badge($profile(),true);
        verify(is_expert($profile()) && !experienced_grower($author)
            && str_contains($badge,'badge ok') && str_contains($badge,expert_level_name($level))
            && !str_contains($badge,'Experienced grower') && !str_contains($badge,'founding-badge'),
            "approved $level takes precedence over peer recognition without granting founding status");
    }
    set_pref($author,'founding_expert','1');
    verify(str_contains(community_badge($profile(),true),'founding-badge'),'founding status adds a separate badge to approved experts');
    q('UPDATE users SET banned=1 WHERE id=?',[$author]);
    verify(!is_expert($profile()) && !experienced_grower($author),'suspended accounts qualify for neither directory');
    q('UPDATE users SET banned=0 WHERE id=?',[$author]);
    set_pref($author,'expert_approved_level','');
    verify(!is_expert($profile()) && experienced_grower($author)
        && !str_contains(community_badge($profile(),true),'founding-badge'),
        'revocation leaves only independently earned recognition');
    $GLOBALS['LANG']=$old;
})();
