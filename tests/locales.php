<?php
declare(strict_types=1);

(static function (): void {
    $previous = $GLOBALS['LANG'] ?? 'ar';
    try {
        verify(array_keys(site_languages()) === ['ar','en','bn','hi','ur']
            && !is_site_language('../en') && load_lang('../en') === load_lang('en'), 'Only supported language codes load files');
        verify(ascii_digits('০১2३४۵') === '012345' && normalize_phone('۹۹۰۰۰۰۰۰') === '96899000000',
            'Verification codes and phones accept localized digits');
        foreach (['bn'=>'Bengali','hi'=>'Devanagari','ur'=>'Arabic'] as $code=>$script) {
            $GLOBALS['LANG'] = $code;
            $local = static fn(string $s): bool => (bool)preg_match('/\p{'.$script.'}/u', $s);
            $keys = load_lang($code);
            verify(!array_intersect_assoc(load_lang('en'),$keys) && $local(t('nav_account'))
                && dir_attr() === ($code === 'ur' ? 'rtl' : 'ltr'), "$code interface and direction");
            verify($local(crop_name('tomato')) && in_array('tomato', expand_terms(crop_name('tomato')), true)
                && $local(wilayat_name('muscat')) && $local(month_name(1)), "$code crop search, places and dates");
            verify($local(garden_checks('watering')) && $local(garden_text(garden_categories()['pruning']))
                && $local(garden_label(['template_key'=>'check_outlets','title'=>garden_templates()['check_outlets'][1]['en']], 'title'))
                && garden_label(['title'=>'Owner’s text'], 'title') === 'Owner’s text', "$code gardener sheet preserves custom text");
            verify(str_contains(ai_system_prompt('garden'), 'Reply in '.language_name())
                && $local(L('أهلاً بك في بيدار', 'Welcome to Bidar')), "$code assistant instructions and welcome");
            $js = file_get_contents(ROOT_DIR.'/public/assets/locale-'.$code.'.js');
            verify(str_contains($js, tr_text('Save plant')) && $local(tr_text('Save plant')), "$code interactive map labels");
            $valid = true;
            foreach (glob(APP_DIR.'/translations/*.php') as $file) {
                foreach ((require $file) as $key=>$forms) {
                    preg_match_all('/%[ds]/',$key,$source);
                    preg_match_all('/%[ds]/',tr_text($key),$translation);
                    if ($translation !== $source || tr_text($key) === '') $valid = false;
                }
            }
            verify($valid, "$code formatting fields preserved");
        }
    } finally {
        $GLOBALS['LANG'] = $previous;
    }
})();
