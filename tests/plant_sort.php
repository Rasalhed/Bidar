<?php
declare(strict_types=1);

(static function (int $uid): void {
    $language = lang();
    db()->beginTransaction();
    try {
        $GLOBALS['LANG'] = 'en';
        $items = [
            ['L10-T1','apple','Apple by gate'],
            ['P10','mango','Alphonso'],
            ['L2-T10','','Green apple'],
            ['P٢','mango','Zard'],
            ['L2-T03','apple','Red apple'],
            ['P০৭','','Mango'],
            ['D10','','American pecan'],
            ['D2','','Pecan'],
        ];
        $ids = [];
        foreach ($items as [$ref, $crop, $name]) {
            $ids[] = add_plant($uid, ['plant_ref'=>$ref, 'crop'=>$crop, 'name_en'=>$name]);
        }
        $before = plants_of($uid);
        $rows = array_values(array_filter($before, fn($p)=>in_array((int)$p['id'], $ids, true)));
        $ordered = plants_by_type($rows);
        verify(array_column($ordered, 'plant_ref')===['L2-T03','L2-T10','L10-T1','P٢','P০৭','P10','D2','D10'],
            'My plants groups varieties and botanical aliases by type, then sorts the full reference numerically');
        $html = plant_cards($ordered);
        verify(str_contains($html, '<bdi>L2-T03</bdi>') && strpos($html, 'P٢') < strpos($html, 'P10'),
            'plant cards show original references including local digits and leading zeros');
        $GLOBALS['LANG'] = 'ar';
        $mangoes = array_values(array_filter(plants_by_type($rows), fn($p)=>plant_display_crop($p)==='mango'));
        verify(array_column($mangoes, 'plant_ref')===['P٢','P০৭','P10'] && plants_of($uid)===$before,
            'changing language preserves the numeric sequence without rewriting imported plants');
    } finally {
        $GLOBALS['LANG'] = $language;
        db()->rollBack();
    }
})($uid);
