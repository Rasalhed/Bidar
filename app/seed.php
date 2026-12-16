<?php
declare(strict_types=1);

/** Starting content. Safe to run many times: it only adds what is missing. */
function seed_content(): void
{
    seed_groups();
    if (function_exists('seed_crops')) seed_crops();
    if (function_exists('seed_library')) seed_library();
}

function seed_groups(): void
{
    $rows = [
        ['dates', 'مجموعة نخيل التمر', 'Date palm growers', 'date'],
        ['grapes', 'مزارعو العنب - الباطنة', 'Al Batinah grape growers', 'grape'],
        ['citrus', 'الحمضيات والليمون العماني', 'Citrus and Omani lime', 'lemon'],
        ['mango', 'مزارعو المانجو', 'Mango growers', 'mango'],
        ['sidr', 'مجموعة السدر والتطعيم', 'Sidr and grafting group', 'sidr'],
        ['bees', 'مربو النحل', 'Beekeepers', 'bee'],
        ['veg', 'الخضروات', 'Vegetables', 'veg'],
        ['home', 'حدائق المنازل - مسقط', 'Home gardens - Muscat', 'orn'],
    ];
    foreach ($rows as [$slug, $ar, $en, $crop]) {
        if (!val('SELECT COUNT(*) FROM groups_ WHERE slug = ?', [$slug]))
            ins('INSERT INTO groups_ (slug,name_ar,name_en,crop,wilayat,admin_id,status,about_ar,about_en,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [$slug, $ar, $en, $crop, '', 0, 'active', '', '', now()]);
    }
}
