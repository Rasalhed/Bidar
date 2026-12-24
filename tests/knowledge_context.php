<?php
declare(strict_types=1);

(function () {
    $entry = static fn($type,$slug,$crop,$en,$ar,$text,$url)=>[
        'type'=>$type,'ref'=>$slug,'crop'=>$crop,'title_en'=>$en,'title_ar'=>$ar,
        'text_en'=>$text,'text_ar'=>'تحقق من ملاحظات الحديقة','url'=>$url,'editor_email'=>'hidden@example.org',
    ];
    $palm = $entry('problem','palm-fleck','date','Fleck on palms','بقع النخيل','Surface flecks','/library/palm-fleck');
    $mango = $entry('problem','mango-fleck','mango','Mango leaf fleck','بقع المانجو','Surface flecks','/library/mango-fleck');
    $watering = $entry('protocol','check','mango','Watering <moisture>','الري','Check moisture','https://example.org/guide');
    $crop = $entry('crop','date','date','Palm guide','دليل النخيل','Calendar','/crops/date');
    $all = [$crop,$mango,$palm,$watering];
    $refs = knowledge_select($all,'متى أسقي المانجو؟',['date'],'chat');
    verify(in_array($watering,$refs,true) && !in_array($palm,$refs,true),
        'explicit Arabic crop takes priority over unrelated inventory context');
    $refs = knowledge_select($all,'What about watering?',[],'chat',['Check palms','How do I care for my mango?','What happens in summer?']);
    verify($refs[0]===$watering && !in_array($palm,$refs,true),'follow-up question retains crop and matches protocol');
    $refs = knowledge_select($all,'flecks',['date'],'heal');
    verify($refs[0]===$palm && !in_array($mango,$refs,true),'photo references honor selected crop');
    $rose = $entry('crop','rose','rose','Rose','ورد','Flowering and harvest','/crops/rose');
    $refs = knowledge_select([...$all,$rose],'When do roses flower?',['date'],'chat');
    verify($refs===[$rose],'plural crop name overrides garden context without unrelated matches');
    verify(knowledge_select($all,'Hello there',[],'chat')===[],'unmatched question adds no irrelevant excerpts');
    $large = ['text_en'=>str_repeat('Test',900),'text_ar'=>str_repeat('مثال',900)] + $mango;
    $facts = knowledge_facts(knowledge_select(array_fill(0,40,$large),'mango',[],'chat'));
    verify(count($facts)===6 && mb_strlen($facts[0]['excerpt'])<=550 && !str_contains(garden_json($facts),'hidden@example.org')
        && !str_contains(garden_json($facts),'/library/'),'bounded AI context excludes contacts and URLs');
    $id = knowledge_fingerprint($watering);
    $links = knowledge_links([$id],knowledge_reference_index($all),'Sources');
    verify(str_contains($links,'https://example.org/guide') && !str_contains($links,'<moisture>')
        && knowledge_links([$id],knowledge_reference_index([$mango]),'Sources')===''
        && knowledge_links([$id],knowledge_reference_index([['text_ar'=>'تعديل']+$watering]),'Sources')===''
        && knowledge_href('//example.org')==='' && knowledge_href('javascript:alert(1)')==='',
        'escaped sources are rechecked after withdrawal or editing');
    [, $format] = chat_protocol(false,false,[$watering]);
    $data = ['tool'=>'none','answer'=>'Check surface moisture.','sources'=>[1,1]];
    $answer = json_decode(chat_reply($data,false,[$watering])['answer'],true);
    verify($format['properties']['sources']['items']['enum']===[1] && $answer['sources']===[$id],
        'chat citations restricted to the supplied reference list');
    rejected(fn()=>chat_reply(['sources'=>[8]]+$data,false,[$watering]),'invented source number denied');
    rejected(fn()=>chat_reply(['answer'=>'Read https://example.org/']+$data,false,[$watering]),'AI-provided link denied');
    $result = ['outcome'=>'possible','diagnosis'=>'Possible fleck','second'=>'','confidence'=>'low',
        'library_hint'=>'palm-fleck','explanation'=>'Flecks visible.','next_step'=>'Inspect a leaf.'];
    verify(heal_validate($result,['palm-fleck'])['library_hint']==='palm-fleck','new reviewed problem accepted by photo assessment');
    rejected(fn()=>heal_validate($result,[]),'photo assessment cannot name an unavailable record');
})();
