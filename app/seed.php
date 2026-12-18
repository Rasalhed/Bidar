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
        ['dates', 'مزارعو النخيل', 'Date palm growers', 'date'],
        ['grapes', 'مزارعو العنب · الباطنة', 'Grape growers · Al Batinah', 'grape'],
        ['citrus', 'الحمضيات والليمون العماني', 'Citrus and Omani lime', 'lemon'],
        ['mango', 'مزارعو المانجو', 'Mango growers', 'mango'],
        ['sidr', 'السدر والتطعيم', 'Sidr & grafting', 'sidr'],
        ['bees', 'النحّالون', 'Beekeepers', 'bee'],
        ['veg', 'الخضروات', 'Vegetables', 'veg'],
        ['home', 'حدائق مسقط المنزلية', 'Muscat home gardens', 'orn'],
    ];
    // Names before the menus PDF (Dec 2026): renamed to the PDF names only if an admin has not changed them.
    $old = ['dates' => 'Date palm growers', 'grapes' => 'Al Batinah grape growers', 'sidr' => 'Sidr and grafting group', 'bees' => 'Beekeepers', 'home' => 'Home gardens - Muscat'];
    foreach ($rows as [$slug, $ar, $en, $crop]) {
        if (isset($old[$slug])) q('UPDATE groups_ SET name_ar = ?, name_en = ? WHERE slug = ? AND name_en = ?', [$ar, $en, $slug, $old[$slug]]);
        if (!val('SELECT COUNT(*) FROM groups_ WHERE slug = ?', [$slug]))
            ins('INSERT INTO groups_ (slug,name_ar,name_en,crop,wilayat,admin_id,status,about_ar,about_en,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [$slug, $ar, $en, $crop, '', 0, 'active', '', '', now()]);
    }
}
