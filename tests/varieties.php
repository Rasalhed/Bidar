<?php
declare(strict_types=1);

(static function (): void {
    $previous = lang();
    try {
        $GLOBALS['LANG'] = 'en';
        $catalogue = variety_catalogue();
        verify(!array_diff_key($catalogue, page_crops()) && crop_varieties('') === [] && crop_varieties('unknown') === [],
            'only supported crops offer varieties');
        $palms = crop_varieties('date');
        verify(count($palms) >= 12 && isset($palms['khalas'], $palms['khunaizi'], $palms['naghal'], $palms['mabsali'], $palms['fardh']),
            'date varieties include the Omani cultivars in the crop introduction');
        $valid = $localised = true;
        foreach (array_keys($catalogue) as $crop) {
            $GLOBALS['LANG'] = 'en';
            $english = crop_varieties($crop);
            foreach ($english as $id => $entry) {
                $valid = $valid && preg_match('/^[a-z][a-z0-9-]{0,49}$/D', $id)
                    && knowledge_source_url($entry['source']) && str_starts_with($entry['source'], 'https://');
            }
            foreach (array_keys(site_languages()) as $lang) {
                $GLOBALS['LANG'] = $lang;
                $choices = crop_varieties($crop);
                $valid = $valid && array_keys($choices) === array_keys($english)
                    && count(array_unique(array_column($choices, 'advice'))) === count($choices);
                foreach ($choices as $id => $entry) {
                    $localised = $localised && $entry['name'] !== '' && $entry['advice'] !== ''
                        && ($lang === 'en' || ($entry['name'] !== $english[$id]['name'] && $entry['advice'] !== $english[$id]['advice']));
                }
            }
        }
        verify($valid, 'variety keys are stable with distinct advice and HTTPS references');
        verify($localised, 'every variety and its guidance are available in all five languages');
    } finally {
        $GLOBALS['LANG'] = $previous;
    }
})();

(static function (int $uid): void {
    db()->beginTransaction();
    try {
        $id=add_plant($uid,['plant_ref'=>'SYN-VAR','crop'=>'date','qty'=>1]);
        save_plant_variety($uid,$id,'date','naghal');
        save_plant_variety($uid,$id,'date',null);
        $plant=plant_of($uid,$id);
        verify($plant['variety']==='naghal' && in_array('naghal',array_column(plants_of($uid),'variety'),true)
            && plant_of($uid+1000,$id)===null,'a saved variety stays with its garden and survives older clients');
        $tip=crop_varieties('date')['naghal']['advice'];
        $plan=garden_plan_inputs($uid,$plant,date('Y-m-d'),3);
        $byCrop=array_column(chat_context($uid)['crops'],null,'crop');
        verify($plan['variety']['guidance']===$tip && $byCrop['date']['varieties']['naghal']['guidance']===$tip
            && !str_contains(garden_json(chat_inputs($uid,[],'How do I prune?',false,false)),'naghal'),
            'plan and opted-in chat receive variety guidance while private chat omits it');
        rejected(fn()=>save_plant_variety($uid,$id,'mango','naghal'),'date varieties cannot be assigned to mango');
        q("UPDATE garden_plants SET crop='mango' WHERE user_id=? AND id=?",[$uid,$id]);
        save_plant_variety($uid,$id,'mango',null);
        verify(empty(plant_of($uid,$id)['variety']),'changing crops clears an incompatible selection');
    } finally {
        db()->rollBack();
    }
})($uid);
