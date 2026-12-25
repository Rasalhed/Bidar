<?php
declare(strict_types=1);

// Oman SYNOP stations in the OOMS SNOM66, SIOM66 and SMOM66 bulletins.
// WMO OSCAR/Surface, operational WIGOS 0-20000-0-xxxxx entries, 2026-12-25.
// https://oscar.wmo.int/surface/rest/api/search/station?territoryName=OMN
// Coordinates in decimal degrees. Use station elevation (metres above sea
// level), not the barometer field hp. Display names are localised here.
// NOAA ISD supplies elevation for 41241 and 41259 and coordinates for 41263.
// https://www.ncei.noaa.gov/pub/data/noaa/isd-history.csv
// Bahla (41263) elevation conflicts with the ASHRAE record, so leave it unknown.
// https://handbook.ashrae.org/Handbooks/F21/IP/F21_Ch14/f21_ch14_ip_stations.aspx
// Exclude 41251 and 41294 until their current WMO identities can be verified.
function oman_stations(): array
{
    return [
        41240 => ['name'=>'Khasab Port', 'ar'=>'ميناء خصب', 'lat'=>26.210501, 'lon'=>56.244000, 'alt'=>4],
        41241 => ['name'=>'Khasab Airport', 'ar'=>'مطار خصب', 'lat'=>26.161667, 'lon'=>56.236667, 'alt'=>29],
        41242 => ['name'=>'Dibba', 'ar'=>'دبا', 'lat'=>25.615628, 'lon'=>56.247323, 'alt'=>10],
        41244 => ['name'=>'Al Buraimi', 'ar'=>'البريمي', 'lat'=>24.233810, 'lon'=>55.915469, 'alt'=>372],
        41246 => ['name'=>'Sohar, Majis', 'ar'=>'صحار، مجيس', 'lat'=>24.467444, 'lon'=>56.644428, 'alt'=>2],
        41249 => ['name'=>'Qumayra', 'ar'=>'قميرا', 'lat'=>23.932028, 'lon'=>56.200722, 'alt'=>633],
        41250 => ['name'=>'As Sunaynah', 'ar'=>'السنينة', 'lat'=>23.722583, 'lon'=>55.905972, 'alt'=>257],
        41253 => ['name'=>'Rustaq', 'ar'=>'الرستاق', 'lat'=>23.409250, 'lon'=>57.428611, 'alt'=>322],
        41254 => ['name'=>'Saiq', 'ar'=>'سيق', 'lat'=>23.074858, 'lon'=>57.648679, 'alt'=>1990],
        41255 => ['name'=>'Nizwa', 'ar'=>'نزوى', 'lat'=>22.859075, 'lon'=>57.546294, 'alt'=>462],
        41256 => ['name'=>'Muscat International Airport', 'ar'=>'مطار مسقط الدولي', 'lat'=>23.608673, 'lon'=>58.261459, 'alt'=>2],
        41257 => ['name'=>'Samail', 'ar'=>'سمائل', 'lat'=>23.254441, 'lon'=>57.927532, 'alt'=>430],
        41258 => ['name'=>'Sultan Qaboos Port', 'ar'=>'ميناء السلطان قابوس', 'lat'=>23.627453, 'lon'=>58.572414, 'alt'=>2],
        41259 => ['name'=>'Jabal Shams', 'ar'=>'جبل شمس', 'lat'=>23.238056, 'lon'=>57.265000, 'alt'=>2764],
        41262 => ['name'=>'Fahud Airport', 'ar'=>'مطار فهود', 'lat'=>22.347535, 'lon'=>56.490261, 'alt'=>167],
        41263 => ['name'=>'Bahla', 'ar'=>'بهلاء', 'lat'=>22.912000, 'lon'=>57.257000, 'alt'=>null],
        41264 => ['name'=>'Adam Airport', 'ar'=>'مطار أدم', 'lat'=>22.499824, 'lon'=>57.370000, 'alt'=>328],
        41265 => ['name'=>'Ibra', 'ar'=>'إبراء', 'lat'=>22.809555, 'lon'=>58.460512, 'alt'=>516],
        41267 => ['name'=>'Qalhat', 'ar'=>'قلهات', 'lat'=>22.665400, 'lon'=>59.401917, 'alt'=>11],
        41268 => ['name'=>'Sur', 'ar'=>'صور', 'lat'=>22.515435, 'lon'=>59.433685, 'alt'=>41],
        41270 => ['name'=>'Ras Al Hadd', 'ar'=>'رأس الحد', 'lat'=>22.301228, 'lon'=>59.817480, 'alt'=>43],
        41272 => ['name'=>'As Suwaiq', 'ar'=>'السويق', 'lat'=>23.826519, 'lon'=>57.280131, 'alt'=>39],
        41274 => ['name'=>'Al Khaburah', 'ar'=>'الخابورة', 'lat'=>23.951700, 'lon'=>57.068700, 'alt'=>19],
        41275 => ['name'=>'Ghaba Qarn Alam Airport', 'ar'=>'مطار غابة قرن علم', 'lat'=>21.375450, 'lon'=>57.053634, 'alt'=>133],
        41276 => ['name'=>'Umzamaim', 'ar'=>'الزمايم', 'lat'=>20.794722, 'lon'=>57.116500, 'alt'=>128],
        41280 => ['name'=>'Al Amerat', 'ar'=>'العامرات', 'lat'=>23.500811, 'lon'=>58.480835, 'alt'=>105],
        41287 => ['name'=>'Al Jubah, Mahout', 'ar'=>'الجوبة، محوت', 'lat'=>20.867967, 'lon'=>58.247505, 'alt'=>35],
        41288 => ['name'=>'Masirah', 'ar'=>'مصيرة', 'lat'=>20.671509, 'lon'=>58.888949, 'alt'=>19],
        41290 => ['name'=>'Bukha', 'ar'=>'بخاء', 'lat'=>26.140141, 'lon'=>56.143522, 'alt'=>21],
        41291 => ['name'=>'Duqm Airport', 'ar'=>'مطار الدقم', 'lat'=>19.509372, 'lon'=>57.656082, 'alt'=>104],
        41292 => ['name'=>'Al Mudhaibi', 'ar'=>'المضيبي', 'lat'=>22.511528, 'lon'=>58.124722, 'alt'=>378],
        41293 => ['name'=>'Bidiyah', 'ar'=>'بدية', 'lat'=>22.462829, 'lon'=>58.854676, 'alt'=>316],
        41295 => ['name'=>'Yaaloni', 'ar'=>'جعلوني', 'lat'=>19.944333, 'lon'=>57.102556, 'alt'=>156],
        41301 => ['name'=>'Haima', 'ar'=>'هيماء', 'lat'=>20.057862, 'lon'=>56.383250, 'alt'=>146],
        41304 => ['name'=>'Marmul Airport', 'ar'=>'مطار مرمول', 'lat'=>18.141078, 'lon'=>55.180470, 'alt'=>273],
        41314 => ['name'=>'Thumrait', 'ar'=>'ثمريت', 'lat'=>17.680994, 'lon'=>54.024131, 'alt'=>448],
        41315 => ['name'=>'Qairoon Hairiti', 'ar'=>'قيرون حيرتي', 'lat'=>17.225985, 'lon'=>54.084483, 'alt'=>735],
        41316 => ['name'=>'Salalah Airport', 'ar'=>'مطار صلالة', 'lat'=>17.034636, 'lon'=>54.073684, 'alt'=>20],
    ];
}
