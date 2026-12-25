<?php
declare(strict_types=1);
require_once __DIR__.'/oman_places.php';

/** Preserve existing profile, alert and listing IDs, including the legacy fallback. */
function wilayats(): array
{
    static $names = null;
    if ($names === null) {
        $names = [];
        foreach (oman_wilayats() as $slug => $place) $names[$slug] = [$place['ar'], $place['en']];
        $names['other'] = ['ولاية أخرى', 'Other wilayat'];
    }
    return $names;
}
// The same grouping drives the single-select fields and seller checkboxes.
// Use the stable governorate key even if two translations happen to coincide.
function wilayat_groups(): array
{
    static $groups = [];
    if (!$groups) {
        foreach (oman_wilayats() as $slug => $place) $groups[$place['gov_en']][$slug] = $place;
    }
    return $groups;
}

function wilayat_name(string $slug): string { $w = wilayats()[$slug] ?? null; return $w ? L($w[0], $w[1]) : ''; }

function crops(): array
{
    static $catalogue = null;
    $catalogue ??= base_crops() + oman_crops();
    // Some priority crops are separate, editable knowledge entries. Put only
    // published species first and keep the rest in their existing order.
    static $priority = null;
    $priority ??= array_flip([
        'date', 'lemon', 'mango', 'banana', 'papaya', 'sidr', 'grape', 'pomegranate',
        'guava', 'fig', 'bee', 'olive', 'rose', 'garlic', 'watermelon', 'onion',
        'tomato', 'cauliflower', 'cucumber', 'pepper', 'eggplant', 'radish', 'coconut',
        'carrot', 'lettuce', 'muskmelon',
    ]);
    $all = array_replace($catalogue, knowledge_species());
    return array_replace(array_intersect_key($priority, $all), $all);
}
function base_crops(): array
{
    return [
        'date' => ['نخيل التمر', 'Date palm'], 'lemon' => ['ليمون', 'Lemon and lime'], 'mango' => ['مانجو', 'Mango'],
        'grape' => ['عنب', 'Grape'], 'sidr' => ['سدر', 'Sidr'], 'banana' => ['موز', 'Banana'], 'papaya' => ['باباي', 'Papaya'],
        'pomegranate' => ['رمان', 'Pomegranate'], 'guava' => ['جوافة', 'Guava'], 'fig' => ['تين', 'Fig'], 'bee' => ['نحل وعسل', 'Beekeeping'],
        'veg' => ['خضروات', 'Vegetables'], 'orn' => ['نباتات زينة', 'Ornamentals'], 'other' => ['أخرى', 'Other'],
    ];
}
/** Crops that have their own crop page and library entries (not the catch-all ones). */
function page_crops(): array { return array_diff_key(crops(), ['veg' => 1, 'orn' => 1, 'other' => 1]); }
function crop_name(string $slug): string { $c = crops()[$slug] ?? null; return $c ? L($c[0], $c[1]) : ''; }

function categories(): array
{
    return ['plants' => ['نباتات وشتلات', 'Plants & seedlings'], 'produce' => ['تمور وعسل ومنتجات', 'Dates, honey & produce'], 'supplies' => ['أدوات ومستلزمات', 'Tools & supplies'],
        'fert' => ['أسمدة وتربة', 'Fertiliser & soil'], 'services' => ['خدمات', 'Services'], 'chem' => ['مبيدات زراعية (بائعون موثقون)', 'Pesticides (verified sellers)']];
}
function category_name(string $slug): string { $c = categories()[$slug] ?? null; return $c ? L($c[0], $c[1]) : ''; }

function units(): array
{
    return ['piece' => ['حبة', 'piece'], 'kg' => ['كجم', 'kg'], 'tree' => ['شتلة', 'seedling'], 'bag' => ['كيس', 'bag'], 'litre' => ['لتر', 'litre'], 'other' => ['أخرى', 'other']];
}
function unit_name(string $slug): string { $c = units()[$slug] ?? null; return $c ? L($c[0], $c[1]) : ''; }

function pickups(): array
{
    return ['pickup' => ['استلام من الموقع', 'Pickup'], 'delivery' => ['توصيل بالاتفاق', 'Delivery by agreement']];
}

function guide_topics(): array
{
    return ['pests' => ['المبيدات والآفات', 'Pests & pesticides'], 'nutrients' => ['الأسمدة والمغذيات', 'Fertilisers & nutrients'],
        'machines' => ['الآلات والمعدات', 'Machines & equipment'], 'care' => ['الزراعة والتقليم', 'Planting & pruning']];
}
function topic_name(string $slug): string { $c = guide_topics()[$slug] ?? null; return $c ? L($c[0], $c[1]) : ''; }

function expert_levels(): array
{
    return ['field' => ['خبير ميداني', 'Field master'], 'certified' => ['خبير معتمد', 'Certified expert']];
}
function expert_level_name(string $slug): string { $c = expert_levels()[$slug] ?? null; return $c ? L($c[0], $c[1]) : ''; }

function opts(array $map, string $sel = ''): string
{
    $h = '';
    foreach ($map as $k => $v) $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . e(L($v[0], $v[1])) . '</option>';
    return $h;
}
