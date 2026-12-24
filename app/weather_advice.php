<?php
declare(strict_types=1);

// Include the current hour and the next 23 hourly slots, even across midnight.
// Gaps contribute neither temperatures nor rain. Later readings are never "now".
function weather_summary(?array $f): array
{
    if (empty($f['fresh']) || !is_array($f['series'] ?? null)) return [];
    $start = intdiv(now(),3600)*3600;
    $temperature = $humidity = $wind = null;
    $symbol = '';
    $rain = 0.0;
    $temps = [];
    $number = static fn($n) => (is_float($n) || is_int($n)) && is_finite($n);
    for ($t=$start; $t<$start+86400; $t+=3600) {
        $row = $f['series'][$t] ?? null;
        if (!is_array($row) || !$number($row[0] ?? null) || !$number($row[1] ?? null)
            || $row[0]<0 || $row[0]>1000 || $row[1]<-90 || $row[1]>65) continue;
        $temps[] = $row[1];
        $rain += $row[0];
        if ($number($row[3] ?? null) && $row[3]>=0 && $row[3]<=150) $wind = max($wind ?? 0,$row[3]);
        if ($t!==$start) continue;
        $temperature = $row[1];
        if ($number($row[2] ?? null) && $row[2]>=0 && $row[2]<=100) $humidity = $row[2];
        if (is_string($row[4] ?? null) && preg_match('/^[a-z_]{1,64}$/D',$row[4])) $symbol = $row[4];
    }
    if (!$temps) return [];
    return compact('temperature','wind','humidity','symbol') +
        ['low'=>min($temps),'high'=>max($temps),'rain'=>round($rain,3),'hours'=>count($temps)];
}

// Illustrative checks for different exposures. These do not assert that the
// garden is windy, saturated or cold merely because of its region.
function weather_area_check(string $area): string
{
    return match ($area) {
        'highlands'=>L('في المرتفعات، افحص أبرد جزء من المدرّج قبل نقل الشتلات الحساسة للبرد.',
            'In the highlands, check the coolest part of the terrace before moving tender seedlings outside.'),
        'foothills'=>L('عند سفح الجبل، قارن رطوبة أعلى المنحدر بأسفله قبل ريّهما معاً.',
            'At the foot of a slope, compare moisture uphill and downhill before watering both together.'),
        'coast'=>L('على الساحل، افحص الأوراق داخل المجموع الخضري صباحاً. اترك مجالاً للتهوية إذا بقيت رطبة.',
            'On the coast, check inner leaves in the morning. Give them more airflow if they stay damp.'),
        'island'=>L('في الجزر، قارن رطوبة الأصص المعرّضة لرياح البحر بتلك المحمية منها.',
            'On islands, compare soil in pots facing the sea breeze with pots in shelter.'),
        'dhofar'=>L('في ظفار، إذا ابتلّت الأوراق بالرذاذ أو الضباب فتحقّق من وصول الرطوبة إلى الجذور.',
            'In Dhofar, if mist or drizzle wets the leaves, check whether the moisture reached the roots.'),
        'desert'=>L('في المناطق الصحراوية، افحص رطوبة التربة تحت الغطاء العضوي وحول النقّاطات.',
            'In desert gardens, check moisture under the mulch and around each dripper.'),
        'interior'=>L('في المناطق الداخلية، قارن رطوبة الأحواض المعرّضة لشمس العصر بتلك المظللة.',
            'Inland, compare beds in afternoon sun with shaded beds before watering them together.'),
        default=>L('قارن رطوبة التربة عند الجذور في المواضع المكشوفة والمظللة.',
            'Compare moisture at root depth in exposed and shaded spots.'),
    };
}

// Thresholds help prioritise field checks. They are not species tolerances,
// weather warnings or irrigation settings.
function weather_advice(?array $f,string $area): array
{
    $s = weather_summary($f);
    $local = weather_area_check($area);
    if (!$s) return [L('لا تتوفر توقعات حديثة. تحقّق من الأمطار الفعلية قبل الري.',
        'No current forecast. Check actual rainfall before watering.'),$local];
    $tips = [];
    if ($s['hours']<24) {
        $tips[] = sprintf(L('تغطي التوقعات %d ساعة فقط من أصل 24. تحقّق من الطقس محلياً قبل تغيير الري.',
            'Only %d of 24 hours are covered. Check local conditions before changing irrigation.'),$s['hours']);
    }
    if ($s['low']<=3) {
        $tips[] = sprintf(L('قد تنخفض الحرارة إلى %s°م. انقل الأصص الحساسة للبرد إلى مكان محمي قبل انخفاضها.',
            'Temperatures may fall to %s°C. Shelter cold-sensitive pots before the temperature drops.'),$s['low']);
    } elseif ($s['high']>=35) {
        $tips[] = sprintf(L('قد تصل الحرارة إلى %s°م. ظلّل الشتلات الحساسة بعد الظهر وافحص التربة إذا ذبلت الأوراق.',
            'Temperatures may reach %s°C. Give tender seedlings afternoon shade and check the soil if leaves wilt.'),$s['high']);
    }
    if ($s['rain']>0) {
        $tips[] = sprintf(L('تُتوقّع أمطار بنحو %s مم خلال الساعات المشمولة. افحص رطوبة الجذور والصرف قبل الري التالي.',
            'About %s mm of rain is forecast over the covered hours. Check root moisture and drainage before watering.'),$s['rain']);
    }
    if ($s['wind']>=8) {
        $tips[] = sprintf(L('قد تبلغ سرعة الرياح %s م/ث. ضع الأصص الخفيفة في مكان محمي وثبّت دعامات النباتات.',
            'Winds may reach %s m/s. Shelter light pots and secure plant supports.'),$s['wind']);
    }
    if ($s['humidity']>=80 || $s['symbol']==='fog') {
        $tips[] = L('مع ارتفاع الرطوبة أو الضباب، وجّه ماء الري إلى التربة وتفقّد الأوراق التي تبقى مبتلة.',
            'In humid or foggy conditions, direct water to the soil and inspect leaves that stay wet.');
    } elseif ($s['humidity']!==null && $s['humidity']<=25) {
        $tips[] = L('الهواء جاف. ابدأ بفحص رطوبة الأصص الصغيرة والشتلات المكشوفة.',
            'The air is dry. Check small pots and exposed seedlings for moisture first.');
    }
    if (!$tips) {
        $tips[] = sprintf(L('تتراوح الحرارة المتوقعة بين %s و%s°م دون أمطار متوقعة. افحص رطوبة التربة قبل الري.',
            'The forecast is %s to %s°C with no rain expected. Check soil moisture before watering.'),$s['low'],$s['high']);
    }
    return [...array_slice($tips,0,3),$local];
}

// Only the fixed area category and numerical, short-lived forecast go into a
// consented request. Never pass a town, a weather grid or raw provider text.
function weather_shared_context(?array $f,string $area): array
{
    $types = ['coast'=>'coastal','interior'=>'inland','desert'=>'desert','highlands'=>'highlands',
        'foothills'=>'foothills','dhofar'=>'southern monsoon region','island'=>'island'];
    $out = isset($types[$area]) ? ['area_type'=>$types[$area]] : [];
    $s = weather_summary($f);
    if (!$s) return $out;
    $out['forecast'] = [
        'issued_utc'=>isset($f['issued_at']) ? gmdate('c',(int)$f['issued_at']) : null,
        'first_hour_oman'=>date('Y-m-d H:00'),'hours_covered_of_24'=>$s['hours'],
        'this_hour_c'=>$s['temperature'],'low_c'=>$s['low'],'high_c'=>$s['high'],
        'rain_mm_covered_hours'=>$s['rain'],'max_wind_m_s'=>$s['wind'],'this_hour_humidity_pct'=>$s['humidity'],
    ];
    return $out;
}

function weather_context(int $uid,bool $includeForecast=true): array
{
    if ($includeForecast) garden_refresh_due($uid);
    $area = garden_place($uid)['area'] ?? '';
    return weather_shared_context($includeForecast ? garden_forecast($uid) : null,$area);
}

// Prefer an observation for the next watering over a fixed seasonal interval
// when local conditions make the interval unreliable. Never adjust the schedule.
function weather_watering_note(array $s,string $method): string
{
    if (!$s) return '';
    $where = match ($method) {
        'drip'=>L('افحص الرطوبة قرب النقّاط وعند حافة المنطقة المبتلّة.', 'Check moisture near the dripper and at the edge of the wet patch.'),
        'aflaj','flood'=>L('افحص رطوبة التربة والصرف عند طرفي الحوض قبل دور الري.', 'Check soil moisture and drainage at both ends of the basin before the next turn.'),
        default=>L('افحص رطوبة التربة عند الجذور قبل الري.', 'Check moisture at root depth before watering.'),
    };
    if ($s['rain']>0) return L('قد تصل أمطار إلى الحديقة. ', 'Rain is possible. ').$where;
    if ($s['low']<=3) return L('قد يبطئ البرد جفاف التربة. ', 'Cold weather may slow soil drying. ').$where;
    if ($s['high']>=35 || $s['wind']>=8 || ($s['humidity']!==null && $s['humidity']<=25))
        return L('قد تجف المواضع المكشوفة أسرع من المعتاد. ', 'Exposed spots may dry faster than usual. ').$where;
    if ($s['humidity']>=80 || $s['symbol']==='fog')
        return L('بلل الأوراق لا يعني أن الجذور رطبة. ', 'Wet leaves can hide dry soil. ').$where;
    return '';
}
