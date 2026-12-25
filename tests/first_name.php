<?php
declare(strict_types=1);

(static function (): void {
    $previous = $GLOBALS['LANG'] ?? null;
    try {
        $forms = ['en'=>'Haider', 'ar'=>'حيدر', 'bn'=>'হায়দার', 'hi'=>'हैदर', 'ur'=>'حیدر'];
        $matches = true;
        foreach ($forms as $language => $expected) {
            $GLOBALS['LANG'] = $language;
            foreach ($forms as $source) {
                $matches = $matches && first_name("  $source\u{00a0}Surname") === $expected;
            }
        }

        verify($matches, 'Greeting first name across all five language pairs and Unicode spacing');
        $GLOBALS['LANG'] = 'ar';
        verify(first_name('Haidar-Ali Surname') === 'حيدر-علي' && first_name('Muhammad') === 'محمد', 'Aliases and compound first names');
        verify(first_name('عَلِيّ') === 'عَلِيّ', 'Preserve vowel marks in matching script');
        $GLOBALS['LANG'] = 'bn';
        verify(first_name('أحمد') === 'আহমেদ' && first_name('Abdullah') === 'আব্দুল্লাহ', 'Bengali greeting spellings');
        $GLOBALS['LANG'] = 'hi';
        verify(first_name('রহিম') === 'रहीम' && first_name('Rahul') === 'राहुल', 'Hindi greeting from Bengali and Latin names');
        $GLOBALS['LANG'] = 'ur';
        verify(first_name('فاطمة') === 'فاطمہ' && first_name('علي') === 'علی', 'Urdu spelling from Arabic');
        $GLOBALS['LANG'] = 'en';
        verify(first_name('  Ahmed  Example') === 'Ahmed' && first_name('Mohamed') === 'Mohamed', 'Original Latin spelling');
        verify(first_name('حَيْدَر') === 'Haider' && first_name('राहुल') === 'Rahul', 'Reverse transliteration');
        verify(first_name('   ') === '' && first_name('🌱') === '🌱', 'Blank and non-letter names');

        foreach (['hi'=>'Devanagari','bn'=>'Bengali','ar'=>'Arabic','ur'=>'Arabic'] as $language => $script) {
            $GLOBALS['LANG'] = $language;
            verify(preg_match('/^\p{' . $script . '}+$/u', first_name('Dheeraj Example')) === 1, "Phonetic fallback in $language");
        }
    } finally {
        if ($previous === null) unset($GLOBALS['LANG']);
        else $GLOBALS['LANG'] = $previous;
    }
})();
