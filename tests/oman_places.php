<?php
declare(strict_types=1);

(function () {
    $wilayats = oman_wilayats();
    $towns = oman_towns();
    $names = wilayats();
    $expected = [];
    foreach ([6,10,4,3,9,6,6,5,7,3,4] as $i => $n) {
        for ($j = 1; $j <= $n; ++$j) $expected[] = 100 * ($i + 1) + $j;
    }
    $codes = array_column($wilayats, 'code');
    sort($codes);
    verify($codes === $expected && count(array_unique(array_column($wilayats, 'gov_en'))) === 11
        && count(array_unique(array_column($wilayats, 'gov_ar'))) === 11,
        'each of the 63 NCSI wilayats is selectable once under its governorate');

    $existing = ['muscat','muttrah','bawshar','seeb','amerat','quriyat','sohar','shinas','liwa','saham',
        'khaburah','suwayq','rustaq','awabi','nakhal','maawil','barka','musannah','other'];
    verify(!array_diff($existing, array_keys($names)) && array_key_last($names) === 'other'
        && !isset($wilayats['other']) && !array_intersect_key($wilayats, $towns),
        'legacy account and community location keys remain valid without assigning Other a forecast');

    $valid = true;
    foreach ($wilayats + $towns as $slug => $p) {
        $valid = $valid && preg_match('/^[a-z0-9_]{1,30}$/D', $slug)
            && preg_match('/\p{Arabic}/u', $p['ar']) && preg_match('/[A-Za-z]/', $p['en'])
            && is_float($p['lat']) && is_float($p['lon'])
            && $p['lat'] >= 16.5 && $p['lat'] <= 26.6 && $p['lon'] >= 52 && $p['lon'] <= 60
            && in_array($p['area'], ['coast','interior','desert','highlands','dhofar','island','foothills'], true)
            && (isset($wilayats[$slug]) ? $names[$slug] === [$p['ar'], $p['en']] : isset($wilayats[$p['wilayat']]));
    }
    verify((bool)$valid, 'bilingual centres and towns have usable forecast grids, parent locations and local terrain');
    verify($wilayats['jabal_akhdar']['code'] === 509 && $wilayats['sinaw']['code'] === 907
        && $towns['saiq']['wilayat'] === 'jabal_akhdar' && $towns['saiq']['area'] === 'highlands'
        && $towns['saiq']['lon'] !== $wilayats['jabal_akhdar']['lon']
        && $wilayats['salalah']['area'] === 'dhofar' && $wilayats['thumrait']['area'] === 'desert',
        'towns can use a distinct grid and terrain can vary within a governorate');
})();

(function () {
    $seen = [];
    $valid = true;
    foreach (oman_index() as $key=>[$slug,$en,$ar,$lat,$lon,$area,$aliases]) {
        $centre = str_starts_with($key,'w_');
        $p = oman_place($slug,$centre ? '' : $key);
        $valid = $valid && $p && $p['grid']===sprintf('%.2F,%.2F',$lat,$lon) && $p['area']===$area
            && isset(oman_areas()[$area]) && $en!=='' && is_string($ar) && is_string($aliases)
            && $lat>=16.55 && $lat<=26.55 && $lon>=51.8 && $lon<=60.05;
        if ($centre && $key==='w_'.$slug) $seen[$slug]=true;
    }
    verify($valid && count(oman_index())>5000 && !array_diff_key(oman_wilayats(),$seen),
        'every searchable place resolves on the server and all wilayat centres are in the browser directory');
})();

(function () {
    $valid=true;
    foreach (oman_index() as $id=>$row) {
        $place=oman_place($row[0],str_starts_with($id,'w_')?'':$id);
        $valid=$valid && is_int($row[7]??null) && $place['elevation_m']===$row[7];
    }
    verify($valid,'the server and picker agree on elevation in metres for every named location');
    verify(oman_place('jabal_akhdar','saiq')['elevation_m']===1964 && oman_place('jabal_akhdar')['elevation_m']===1996
        && oman_place('khasab','g390379')['elevation_m']===0 && oman_place('duqm')['elevation_m']===-3,
        'town and wilayat heights are distinct and preserve sea level and negative values');
})();
