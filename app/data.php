<?php
declare(strict_types=1);

/** [slug => [ar, en, governorate]] — pilot governorates first (Muscat, North and South Al Batinah). */
function wilayats(): array
{
    return [
        'muscat' => ['مسقط', 'Muscat'], 'muttrah' => ['مطرح', 'Muttrah'], 'bawshar' => ['بوشر', 'Bawshar'],
        'seeb' => ['السيب', 'Al Seeb'], 'amerat' => ['العامرات', 'Al Amerat'], 'quriyat' => ['قريات', 'Quriyat'],
        'sohar' => ['صحار', 'Sohar'], 'shinas' => ['شناص', 'Shinas'], 'liwa' => ['لوى', 'Liwa'],
        'saham' => ['صحم', 'Saham'], 'khaburah' => ['الخابورة', 'Al Khaburah'], 'suwayq' => ['السويق', 'As Suwayq'],
        'rustaq' => ['الرستاق', 'Rustaq'], 'awabi' => ['العوابي', 'Al Awabi'], 'nakhal' => ['نخل', 'Nakhal'],
        'maawil' => ['وادي المعاول', 'Wadi Al Maawil'], 'barka' => ['بركاء', 'Barka'], 'musannah' => ['المصنعة', 'Al Musannah'],
        'other' => ['ولاية أخرى', 'Other wilayat'],
    ];
}
function wilayat_name(string $slug): string { $w = wilayats()[$slug] ?? null; return $w ? $w[lang() === 'ar' ? 0 : 1] : ''; }

function crops(): array
{
    return [
        'date' => ['نخيل التمر', 'Date palm'], 'lemon' => ['ليمون', 'Lemon'], 'mango' => ['مانجو', 'Mango'],
        'grape' => ['عنب', 'Grape'], 'sidr' => ['سدر', 'Sidr'], 'banana' => ['موز', 'Banana'],
        'veg' => ['خضروات', 'Vegetables'], 'orn' => ['نباتات زينة', 'Ornamentals'], 'other' => ['أخرى', 'Other'],
    ];
}
function crop_name(string $slug): string { $c = crops()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function categories(): array
{
    return ['plants' => ['نباتات', 'Plants'], 'produce' => ['منتجات', 'Products'], 'supplies' => ['مستلزمات', 'Supplies'], 'chem' => ['مبيدات وأسمدة', 'Pesticides & fertilisers']];
}
function category_name(string $slug): string { $c = categories()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function units(): array
{
    return ['piece' => ['حبة', 'piece'], 'kg' => ['كجم', 'kg'], 'tree' => ['شتلة', 'seedling'], 'bag' => ['كيس', 'bag'], 'litre' => ['لتر', 'litre'], 'other' => ['أخرى', 'other']];
}
function unit_name(string $slug): string { $c = units()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function pickups(): array
{
    return ['pickup' => ['استلام من الموقع', 'Pickup'], 'delivery' => ['توصيل بالاتفاق', 'Delivery by agreement']];
}

function guide_topics(): array
{
    return ['pests' => ['المبيدات والآفات', 'Pests & pesticides'], 'nutrients' => ['الأسمدة والمغذيات', 'Fertilisers & nutrients'],
        'machines' => ['الآلات والمعدات', 'Machines & equipment'], 'care' => ['الزراعة والتقليم', 'Planting & pruning']];
}
function topic_name(string $slug): string { $c = guide_topics()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function expert_levels(): array
{
    return ['field' => ['معلّم ميداني', 'Field master'], 'certified' => ['خبير معتمد', 'Certified expert']];
}
function expert_level_name(string $slug): string { $c = expert_levels()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function kinds(): array { return ['hobbyist' => ['هاوٍ', 'Hobbyist'], 'farmer' => ['مزارع', 'Farmer'], 'seller' => ['بائع أو مشتل', 'Seller or nursery']]; }
function kind_name(string $slug): string { $c = kinds()[$slug] ?? null; return $c ? $c[lang() === 'ar' ? 0 : 1] : ''; }

function opts(array $map, string $sel = ''): string
{
    $i = lang() === 'ar' ? 0 : 1; $h = '';
    foreach ($map as $k => $v) $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . e($v[$i]) . '</option>';
    return $h;
}
