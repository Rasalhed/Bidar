<?php
declare(strict_types=1);

(static function (int $owner): void {
    // Import language and the current reader's language can differ.
    $labels = $samples = [];
    foreach (page_crops() as $slug => [$ar, $en]) {
        foreach (array_keys(site_languages()) as $lang) {
            $label = $lang === 'ar' ? $ar : tr_text($en, $lang);
            $labels[farm_name_key($label)][$slug] = true;
            $samples[$lang][$slug] = $label;
        }
    }
    foreach ($samples as $lang => $crops) {
        $field = in_array($lang, ['ar','bn'], true) ? 'name_'.$lang : 'name_en';
        $missed = [];
        foreach ($crops as $slug => $label) {
            if (count($labels[farm_name_key($label)]) !== 1) continue;
            if (plant_art([$field=>$label]) !== botanical($slug)) $missed[] = $slug;
        }
        verify(!$missed, "Daleeluk artwork for unambiguous $lang names".($missed ? ' missing '.implode(', ', $missed) : ''));
    }
    foreach (['Pistachio'=>'pistachio', 'Hazelnut'=>'hazelnut', 'Cherry'=>'cherry', 'Kiwi'=>'kiwi',
              'Loquat'=>'loquat', 'Nashi pear'=>'pear', 'Donut peach'=>'peach', 'Omani walnut'=>'walnut',
              'American pecan'=>'pecan', 'American Pecan Tree'=>'pecan', 'Carya illinoinensis'=>'pecan',
              'جوز البيكان الأمريكي'=>'pecan', 'Dwarf plum'=>'plum', 'Green apple'=>'apple', 'شجرة الكرز'=>'cherry'] as $name => $slug) {
        verify(plant_art([preg_match('/\p{Arabic}/u', $name) ? 'name_ar' : 'name_en' => $name]) === botanical($slug), "Plant illustration for $name");
    }
    verify(plant_art(['crop'=>'other','name_en'=>'Pistachio']) === botanical('pistachio')
        && plant_art(['crop'=>'apple','name_en'=>'Pistachio']) === botanical('apple'),
        'named plants improve generic artwork and retain a specific crop selection');
    verify(plant_art(['name_en'=>'Black pepper']) !== botanical('pepper')
        && plant_art(['name_en'=>'Grapefruit']) !== botanical('grape'),
        'similar names do not silently select an unrelated crop');

    foreach (['Kiwi'=>'kiwi', 'American pecan'=>'pecan'] as $name=>$slug) {
        $id = add_plant($owner, ['name_en'=>$name, 'crop'=>'']);
        try {
            $row = plant_of($owner, $id);
            verify(str_contains(plant_cards([$row]), botanical($slug)) && plant_of($owner, $id) === $row,
                "existing $name cards display the illustration without changing the plant record");
        } finally {
            q('DELETE FROM garden_plants WHERE user_id=? AND id=?', [$owner,$id]);
        }
    }
})($uid);
