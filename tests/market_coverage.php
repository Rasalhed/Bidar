<?php
declare(strict_types=1);

(static function () {
    $areas=array_keys(oman_wilayats());
    verify(market_area_input(['wilayats'=>$areas])===['all']
        && market_area_input(['wilayats'=>['sur','sur','ibra']])===['sur','ibra']
        && market_area_input(['wilayats'=>['sur',['ibra']]])===[]
        && market_area_input(['wilayats'=>['missing']])===[],
        'selling areas are validated, deduplicated and can include the entire country');

    $owner=ins("INSERT INTO users (name,email,pass_hash,created_at) VALUES ('Nursery','nursery@example.org','fixture',?)",[now()]);
    $add=static fn($w)=>ins("INSERT INTO listings (user_id,category,title,wilayat,description,created_at) VALUES (?,'plants','Mint',?,'Trial',?)",[$owner,$w,now()]);
    $single=$add('barka');
    $regional=$add('muscat');
    $national=$add('all');
    garden_tx(fn()=>market_store_extras($regional,['muscat','barka','salalah']));
    $find=static fn($w)=>array_map('intval',array_column(all('SELECT id FROM listings WHERE user_id=? AND '.MARKET_AREA_FILTER.' ORDER BY id',[$owner,$w,$w]),'id'));
    $matches=true;
    foreach ($areas as $slug) {
        $expected=match($slug) {
            'barka'=>[$single,$regional,$national],
            'muscat','salalah'=>[$regional,$national],
            default=>[$national],
        };
        if ($find($slug)!==$expected) $matches=false;
    }
    verify($matches,'all Oman filters match national, regional and legacy listings once each');
    erase_member_account($owner);
    verify(!val('SELECT 1 FROM listing_wilayats WHERE listing_id=?',[$regional]),'member removal clears extra selling areas');
})();
