<?php
declare(strict_types=1);

(function () {
    $original = $GLOBALS['CFG'];
    $GLOBALS['CFG']['ai_mock'] = true;
    try {
        $question = 'When should I water my mango tree?';
        $arabic = 'متى أسقي شجرة المانجو؟';
        $bengali = 'আমার আমগাছে কখন পানি দেব?';
        $hindi = 'मुझे अपने आम के पेड़ को पानी कब देना चाहिए?';
        $urdu = 'مجھے اپنے آم کے درخت کو کب پانی دینا چاہیے؟';
        foreach (['en'=>$question,'ar'=>$arabic,'bn'=>$bengali,'hi'=>$hindi,'ur'=>$urdu] as $lang=>$expected) {
            $fields = ['private-key-17'=>$question, 21=>$urdu, 'ar'=>$arabic, 'bn'=>$bengali, 'hi'=>$hindi];
            verify(post_translate_batch($fields,$lang)===array_fill_keys(array_keys($fields),$expected),
                "batch preserves each key and translates all example scripts to $lang");
        }
        $value = "Date palms at https://example.test/tree?x=44\nContact grower@example.test or +968 9999 1111. Price ٣٫٥ OMR.";
        [$masked,$tokens] = post_translation_mask($value,0);
        $request = post_translation_request(['f0'=>$masked], 'ur');
        $sent = $request['input'][0]['content'][0]['text'];
        verify($request['store']===false && $request['text']['format']['strict']
            && $request['text']['format']['schema']['required']===['f0']
            && str_contains($request['instructions'],'Urdu') && count($tokens)===4
            && !preg_match('~https:|example|9999|٣٫٥~',$sent),
            'translation request contains only masked fields, targets the reader and disables provider storage');
        verify(post_translate_batch([71=>$value],'en')===[71=>$value]
            && post_translate_batch([71=>$value],'hi')[71]==='[hi] अनुवाद · '.$value,
            'translated posts and unchanged originals preserve links, contacts, line breaks and local digits');
        [$copy,$other] = post_translation_mask($value,1);
        verify(post_translation_valid($masked,$masked,$tokens,'en')
            && !post_translation_valid($masked,$copy,$tokens,'en')
            && !post_translation_valid($copy,$masked,$other,'en'),
            'markers cannot move across fields');
        foreach ([null,42,[],'',str_replace('[[P0K1]]','[[P0K2]]',$masked),$masked.' 500',
            $masked.' <script>', $masked.' [bad](javascript:alert)', $masked.' https://other.example',
            $masked.' seller@example.com', $masked.' [[P0K9]]', explode("\n",$masked)[0]] as $invalid) {
            verify(!post_translation_valid($masked,$invalid,$tokens,'en'),
                'omit a malformed translation, altered number, link or missing field fragment');
        }
        verify(!post_translation_valid('Tree','Tree',[],'bn')
            && post_translate_batch([1=>'🍀',2=>'١٠٠',3=>null,4=>'[[P0K1]]',5=>$hindi],'bn')===[1=>'🍀',2=>'١٠٠',5=>$bengali],
            'invalid rows cannot poison good rows and non-language content stays unchanged');
        verify(post_translate_batch(['Tree'],'zz')===[] && post_translate_batch(array_fill(0,9,'T'),'en')===[]
            && post_translate_batch([str_repeat('م',5000),'A'],'en')===[],
            'unsupported targets and over-budget batches are rejected before a model call');
    } finally {
        $GLOBALS['CFG'] = $original;
    }
})();
