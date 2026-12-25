<?php
declare(strict_types=1);

use function Bidar\Garden\{ask, key, schema};

function heal_ai_available(): bool
{
    return cfg('ai_mock') || (function_exists('curl_init') && key() !== '');
}

function heal_format(?array $slugs=null): array
{
    $text = ['type'=>'string'];
    return schema([
        'outcome'=>$text + ['enum'=>['possible','unclear','retake','no_visible_issue']],
        'diagnosis'=>$text,
        'second'=>$text,
        'confidence'=>$text + ['enum'=>['low','medium','high']],
        // Default for older stored examples. Live requests always pass their approved short list.
        'library_hint'=>$text + ['enum'=>['', ...($slugs??array_keys(library_seed_data()))]],
        'explanation'=>$text,
        'next_step'=>$text,
    ]);
}

function heal_validate(array $reply, ?array $slugs=null): array
{
    $rules = heal_format($slugs)['properties'];
    foreach ($rules as $name => $rule) {
        garden_require(is_string($reply[$name] ?? null)
            && !preg_match('~https?://|www\.~i',$reply[$name])
            && (!isset($rule['enum']) || in_array($reply[$name], $rule['enum'], true)));
    }
    $possible = $reply['outcome'] === 'possible';
    return [
        'outcome'=>$reply['outcome'],
        'diagnosis'=>$possible ? chat_safe_text($reply['diagnosis'], 160) : '',
        'second'=>$possible && trim($reply['second']) !== '' ? chat_safe_text($reply['second'], 160) : '',
        'confidence'=>$possible ? $reply['confidence'] : 'low',
        'library_hint'=>$possible ? $reply['library_hint'] : '',
        'explanation'=>chat_safe_text($reply['explanation'], 1200),
        'next_step'=>chat_safe_text($reply['next_step'], 500),
        'treatment_types'=>[],
    ];
}

/** Only re-encoded JPEGs from this session's photo draft may leave the server. */
function heal_assess(string $crop, string $note, string $variety = ''): array
{
    require_login();
    $photos = draft_photos('heal');
    garden_require(post('consent') === '1' && count($photos) >= 1 && count($photos) <= 4);
    $parts = [];
    foreach ($photos as $photo) {
        garden_require(preg_match('~^drafts/[a-f0-9]{24}\.jpg$~D', $photo) === 1);
        $bytes = @file_get_contents(PUBLIC_DIR . '/uploads/' . $photo);
        garden_require($bytes && str_starts_with($bytes, "\xff\xd8"));
        $parts[] = ['type'=>'input_image','image_url'=>'data:image/jpeg;base64,'.base64_encode($bytes),'detail'=>'high'];
    }
    $selection=crop_varieties($crop)[$variety]??null;
    $references = knowledge_select(knowledge_records(),trim($note.' '.($selection?$variety:'')),[$crop],'heal');
    $facts = knowledge_facts($references);
    $problems = [];
    foreach ($references as $i=>$entry) {
        if ($entry['type']!=='problem') continue;
        $facts[$i]['library_slug'] = $entry['ref'];
        $problems[$entry['ref']] = knowledge_fingerprint($entry);
    }
    $slugs = cfg('ai_mock') ? ['dubas-bug'] : array_map('strval',array_keys($problems));
    $instruction = ai_system_prompt('garden').knowledge_instructions()
        . ' Assess only visible evidence in these views of one plant. Use the crop, selected variety and note as context, never as proof.'
        . ' Compare visible signs against relevant reference excerpts. Use a library_slug only if its signs match.'
        . ' Consider normal growth, watering and heat as well as pests or disease. Avoid personal details and all treatment advice.'
        . ' Use retake for unsuitable images, unclear for insufficient evidence, no_visible_issue if no problem is visible,'
        . ' or possible for a tentative cause. Only for possible give a short diagnosis, optional alternative in second,'
        . ' and a matching library_hint if known. Otherwise leave these three fields empty.'
        . ' Explain what is visible and the limits in two short sentences. Give one safe observation or photo to take next.';
    $result = ask('heal', $instruction, heal_format($slugs), ['crop'=>crop_name($crop),'note'=>$note,'references'=>$facts] + ($selection ? ['variety'=>$selection['name']] : []),
        static fn($reply)=>heal_validate($reply,$slugs), static fn()=>[
            'outcome'=>'possible','diagnosis'=>'Possible Dubas bug','second'=>'Date mite',
            'confidence'=>'medium','library_hint'=>'dubas-bug',
            'explanation'=>'Sticky honeydew and dark spots are visible.',
            'next_step'=>'Look at the undersides of the leaves.',
        ], $parts);
    if (isset($problems[$result['library_hint']])) $result['source'] = $problems[$result['library_hint']];
    return $result;
}
