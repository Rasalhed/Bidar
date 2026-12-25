<?php
declare(strict_types=1);

(function () {
    $language = $GLOBALS['LANG'] ?? 'ar';
    $GLOBALS['LANG'] = 'en';
    $hour = intdiv(now(),3600)*3600;
    $forecast = static function (array $values) use ($hour): array {
        $f = ['fresh'=>true,'series'=>[]];
        for ($i=0; $i<24; $i++) $f['series'][$hour+$i*3600] = $values;
        return $f;
    };
    $f = $forecast([0,26,75,2,'cloudy']);
    $f['series'][$hour-3600] = [99,63,98,65,'rain'];
    $f['series'][$hour+86400] = [30,-17,84,12,'rain'];
    $f['series'][$hour+7200] = [3.4,41,25,10,'rain'];
    $s = weather_summary($f);
    verify($s['hours']===24 && $s['temperature']===26 && $s['low']===26 && $s['high']===41
        && $s['humidity']===75 && $s['wind']===10 && $s['rain']===3.4 && $s['symbol']==='cloudy',
        'the next 24 hourly slots separate current readings, maximum wind and forecast range');
    $place=['label'=>'Saiq','area'=>'highlands','connected'=>true];
    foreach (array_keys(site_languages()) as $locale) {
        $GLOBALS['LANG']=$locale;
        foreach (['compact','brief','full'] as $size) {
            $html=view('local_weather',compact('f','place','size'));
            verify(str_contains($html,'26°C') && str_contains($html,'MET Norway')
                && ($size==='compact' || str_contains($html,'3.4 mm'))
                && substr_count($html,'https://met.caa.gov.om/en/weather-map/')===1
                && ($locale==='en' || !str_contains($html,'Oman Meteorology forecast map')),
                "MET forecast and localised external Oman map link in $locale $size card");
        }
    }
    $GLOBALS['LANG']='en';
    $tips = implode(' ',weather_advice($f,'desert'));
    verify(str_contains($tips,'41°C') && str_contains($tips,'3.4 mm') && str_contains($tips,'10 m/s')
        && str_contains($tips,'desert'), 'heat, rain, wind and terrain all inform checks');
    unset($f['series'][$hour]);
    $s = weather_summary($f);
    verify($s['temperature']===null && $s['humidity']===null && $s['symbol']==='' && $s['hours']===23
        && str_contains(weather_advice($f,'coast')[0],'23 of 24'), 'gaps are explicit and future hours cannot impersonate the current hour');
    $f['fresh'] = false;
    verify(weather_summary($f)===[] && weather_summary(null)===[] && weather_summary(['fresh'=>true,'series'=>[]])===[]
        && !str_contains(implode(' ',weather_advice($f,'desert')),'41°C'),'old or empty forecasts never supply weather claims');
    $legacy = $forecast([0,22]);
    $s = weather_summary($legacy);
    verify($s['wind']===null && $s['humidity']===null && $s['hours']===24 && $s['rain']===0.0,
        'legacy forecast rows retain rain and temperature without inventing wind or humidity');
    $legacy['series'][$hour] = [null,22,125,80,'not valid'];
    verify(!str_contains(implode(' ',weather_advice($legacy,'coast')),'no rain expected'),
        'missing precipitation cannot turn into a dry-day recommendation');
    $f = $forecast([0,25,90,4,'fog']);
    $areas = ['coast','island','desert','highlands','interior','foothills','dhofar'];
    $checks = array_map(static fn($area)=>implode(' ',weather_advice($f,$area)),$areas);
    verify(count(array_unique($checks))===count($areas) && str_contains(end($checks),'mist')
        && str_contains($checks[0],'humid'), 'regional checks differ even for identical humid conditions');
    $cold = $forecast([0,1]);
    verify(str_contains(implode(' ',weather_advice($cold,'highlands')),'cold-sensitive'),
        'cold forecasts prioritise shelter for tender plants');
    $GLOBALS['LANG'] = 'ar';
    foreach ([$cold,$f,$legacy,null] as $case) {
        $advice = implode(' ',weather_advice($case,'highlands'));
        verify(preg_match('/\p{Arabic}/u',$advice)===1 && !preg_match('/[a-z]/i',$advice),
            'Arabic weather checks use localised wording and units');
    }
    $GLOBALS['LANG'] = $language;

    $f['series'][$hour][4] = 'private_label';
    $f['grid_key'] = 'private-grid';
    $f['issued_at'] = $hour;
    $sanitised = weather_shared_context($f,'highlands');
    verify($sanitised['area_type']==='highlands' && $sanitised['forecast']['this_hour_humidity_pct']===90
        && !str_contains(garden_json($sanitised),'private') && weather_shared_context(null,'private-town')===[],
        'consented weather context only contains area categories and forecast values');
    $f['fresh'] = false;
    verify(weather_shared_context($f,'coast')===['area_type'=>'coastal'],
        'the assistant never receives a stale weather reading');

    $inputs = ['months'=>['2028-01'=>['inspect_pests'],'2028-02'=>['review_prune']],
        'latest_lab'=>null,'latest_observation'=>null,'town'=>'Private site','elevation_m'=>'Private text'];
    $shared = garden_plan_shared($inputs);
    verify(!array_key_exists('town',$shared) && $shared['elevation_m']===null && $inputs['town']==='Private site'
        && garden_plan_shared(['elevation_m'=>'1500'])['elevation_m']===1500.0,
        'the care provider receives only numeric elevation while the town stays in private evidence');
    $plan = garden_plan_rules($inputs);
    $wet = garden_plan_rules($inputs+['forecast'=>['rain_mm_covered_hours'=>2.5]]);
    $hot = garden_plan_rules($inputs+['forecast'=>['rain_mm_covered_hours'=>0,'high_c'=>39]]);
    verify($wet['schedule'][0]['checks'][0]==='check_drainage' && $hot['schedule'][0]['checks'][0]==='inspect_water'
        && $plan['schedule'][1]===$wet['schedule'][1] && $plan['schedule'][1]===$hot['schedule'][1],
        'the short-term outlook prioritises the initial check without changing later months');
})();

(function () {
    $mild = ['high'=>24,'low'=>12,'wind'=>null,'humidity'=>null,'symbol'=>'','rain'=>0];
    $rain = ['rain'=>2.4]+$mild;
    verify(weather_watering_note([],'drip')==='' && weather_watering_note($mild,'hand')===''
        && weather_watering_note($rain,'aflaj')!==weather_watering_note($rain,'drip')
        && weather_watering_note(['high'=>40]+$mild,'hand')!==''
        && weather_watering_note(['low'=>1]+$mild,'hand')!==''
        && weather_watering_note(['humidity'=>91]+$mild,'hand')!=='',
        'plant watering checks follow the forecast and irrigation method when relevant');
})();
