<?php
declare(strict_types=1);

// Recognise labelled equipment, never infer a connection from proximity or a line colour.
function farm_pdf_water_kind(string $text): string
{
    if (mb_strlen($text)>120 || preg_match('/\d+y$/iD',$text)) return '';
    $labels = [
        'tank'=>'(?:water |irrigation |storage |header |rainwater )?tank|cistern|reservoir',
        'source'=>'water source|well|borehole|water supply|water inlet',
        'pump'=>'(?:water |irrigation |booster |solar |main )?pump(?: station)?',
        'filter'=>'(?:water |disc |screen |sand )?filter',
        'valve'=>'(?:irrigation |zone |solenoid |control |main )?valve|manifold',
        'controller'=>'(?:irrigation )?(?:timer|controller)',
        'sensor'=>'(?:soil |moisture |rain |soil moisture )?sensor',
        'dripper'=>'dripper|(?:drip )?emitter|(?:water |irrigation )?outlet',
        'sprinkler'=>'(?:micro[- ]?)?sprinkler',
        'pipe'=>'(?:main |irrigation |drip |lateral |branch |supply |water )(?:pipe|line)|pipe|mainline|drip tape',
        'irrigation'=>'(?:drip |sprinkler |flood )irrigation',
    ];
    foreach ($labels as $kind=>$pattern) {
        if (preg_match('~^(?:'.$pattern.')(?:[ -]?[A-Z]?\d+| [A-Z]| [0-9.]+ ?(?:L|m3|bar|mm|kW|HP))?$~iD',$text)) return $kind;
    }
    return '';
}

// Position counts belong to physical holes. Two plants sharing a hole do not double the outlet count.
function farm_pdf_outlet_counts(string $labels): array
{
    $numbers = ['one'=>1,'two'=>2,'three'=>3,'four'=>4];
    $number = '(one|two|three|four|[1-9]\d?)';
    $kind = '(?:(?:drip|irrigation|water) )?(?:outlets?|drippers?|emitters?|sprinklers?)';
    preg_match_all('~\b(Line|Row) ([A-Z]*\d+)(?: has| with|:| -)? '.$number.' '.$kind.' (?:per|at each|for each) (?:planting )?(?:position|hole)\b~i',$labels,$matches,PREG_SET_ORDER);
    $counts = [];
    foreach ($matches as [,$type,$id,$qty]) {
        $row = (ctype_digit($id) ? strtoupper($type[0]) : '').strtoupper($id);
        $n = $numbers[strtolower($qty)] ?? (int)$qty;
        farm_pdf_check(!isset($counts[$row]) || $counts[$row]===$n);
        $counts[$row] = $n;
    }
    preg_match_all('~\b([A-Z]+\d+-[A-Z]+\d+)(?: has| with|:| -) '.$number.' '.$kind.'\b~i',$labels,$specific,PREG_SET_ORDER);
    foreach ($specific as [,$id,$qty]) {
        $n = $numbers[strtolower($qty)] ?? (int)$qty;
        $id = strtoupper($id);
        farm_pdf_check(!isset($counts[$id]) || $counts[$id]===$n);
        $counts[$id] = $n;
    }
    return $counts;
}

// Keep relative levels in metres. If the drawing specifies the change for each flight,
// use the main garden as the zero datum and verify the labelled terrace levels.
function farm_pdf_terraces(string $labels, array $rows, array &$levels): ?string
{
    if (!preg_match('~\bArea ([A-Z]+) (descends|drops|rises|ascends) ([0-9]+(?:\.[0-9]+)?)\s*(cm|m) (?:at each|per) (?:flight of steps|flight|step)\b~i',$labels,$m)) return null;
    $delta = (float)$m[3] / (strtolower($m[4])==='cm' ? 100 : 1);
    if (in_array(strtolower($m[2]),['descends','drops'],true)) $delta *= -1;
    $index = 0;
    foreach ($rows as $ref=>$y) {
        if (!preg_match('/^'.preg_quote($m[1],'/').'(\d+)$/iD',$ref,$n)) continue;
        if ((int)$n[1]!==++$index) return null;
        if (isset($levels[$ref]) && abs($levels[$ref]-$delta*$index)>0.0001) return null;
    }
    if (!$index) return null;
    foreach ($rows as $ref=>$y) {
        if (preg_match('/^'.preg_quote($m[1],'/').'(\d+)$/iD',$ref,$n)) $levels[$ref] ??= round($delta*(int)$n[1],4);
    }
    return $m[0];
}
