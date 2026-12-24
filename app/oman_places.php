<?php
declare(strict_types=1);

// NCSI, Statistical Year Book 2026, Governorate and Wilayat tables, pp. 13–14.
// https://api.ncsi.gov.om/uploads/pdfs/statistical_year_book_2026___issue_54_1778134524.pdf#page=14
// Approximate town locations adapted from the Oman extract of GeoNames.
// https://download.geonames.org/export/dump/OM.zip · https://creativecommons.org/licenses/by/4.0/
// A wilayat selects its main settlement. Coastal points use the nearest inland
// forecast grid where rounding would put them at sea. Terrain describes the
// selected locality and can differ elsewhere within the same wilayat.
function oman_wilayats(): array
{
    static $places = null;
    if ($places !== null) return $places;
    $governorates = [
        1 => ['مسقط', 'Muscat'],
        2 => ['ظفار', 'Dhofar'],
        3 => ['مسندم', 'Musandam'],
        4 => ['البريمي', 'Al Buraimi'],
        5 => ['الداخلية', 'Ad Dakhiliyah'],
        6 => ['شمال الباطنة', 'North Al Batinah'],
        7 => ['جنوب الباطنة', 'South Al Batinah'],
        8 => ['جنوب الشرقية', 'South Ash Sharqiyah'],
        9 => ['شمال الشرقية', 'North Ash Sharqiyah'],
        10 => ['الظاهرة', 'Adh Dhahirah'],
        11 => ['الوسطى', 'Al Wusta'],
    ];
    // NCSI WilayaID, Arabic and English name, latitude, longitude, terrain.
    $rows = [
        'muscat' => [101, 'مسقط', 'Muscat', 23.61, 58.59, 'coast'],
        'muttrah' => [102, 'مطرح', 'Muttrah', 23.62, 58.56, 'coast'],
        'amerat' => [103, 'العامرات', 'Al Amerat', 23.52, 58.50, 'foothills'],
        'bawshar' => [104, 'بوشر', 'Bawshar', 23.58, 58.40, 'coast'],
        'seeb' => [105, 'السيب', 'Al Seeb', 23.67, 58.19, 'coast'],
        'quriyat' => [106, 'قريات', 'Quriyat', 23.26, 58.92, 'coast'],
        'salalah' => [201, 'صلالة', 'Salalah', 17.02, 54.09, 'dhofar'],
        'taqah' => [202, 'طاقة', 'Taqah', 17.05, 54.39, 'dhofar'],
        'mirbat' => [203, 'مرباط', 'Mirbat', 17.00, 54.69, 'dhofar'],
        'rakhyut' => [204, 'رخيوت', 'Rakhyut', 16.75, 53.42, 'dhofar'],
        'thumrait' => [205, 'ثمريت', 'Thumrait', 17.67, 54.03, 'desert'],
        'dhalkut' => [206, 'ضلكوت', 'Dhalkut', 16.71, 53.24, 'dhofar'],
        'mazyunah' => [207, 'المزيونة', 'Al Mazyunah', 17.84, 52.66, 'desert'],
        'muqshin' => [208, 'مقشن', 'Muqshin', 19.50, 54.84, 'desert'],
        'shalim' => [209, 'شليم وجزر الحلانيات', 'Shalim and the Hallaniyat Islands', 18.10, 55.65, 'desert'],
        'sadah' => [210, 'سدح', 'Sadah', 17.05, 55.07, 'coast'],
        'khasab' => [301, 'خصب', 'Khasab', 26.18, 56.25, 'coast'],
        'dibba' => [302, 'دبا', 'Dibba', 25.64, 56.26, 'coast'],
        'bukha' => [303, 'بخاء', 'Bukha', 26.14, 56.15, 'coast'],
        'madha' => [304, 'مدحاء', 'Madha', 25.28, 56.33, 'foothills'],
        'buraimi' => [401, 'البريمي', 'Al Buraimi', 24.25, 55.79, 'interior'],
        'mahdah' => [402, 'محضة', 'Mahdah', 24.40, 55.97, 'foothills'],
        'sunaynah' => [403, 'السنينة', 'As Sunaynah', 23.61, 55.95, 'desert'],
        'nizwa' => [501, 'نزوى', 'Nizwa', 22.93, 57.53, 'interior'],
        'bahla' => [502, 'بهلاء', 'Bahla', 22.98, 57.30, 'interior'],
        'manah' => [503, 'منح', 'Manah', 22.79, 57.61, 'interior'],
        'hamra' => [504, 'الحمراء', 'Al Hamra', 23.12, 57.29, 'foothills'],
        'adam' => [505, 'أدم', 'Adam', 22.38, 57.53, 'desert'],
        'izki' => [506, 'إزكي', 'Izki', 22.93, 57.77, 'foothills'],
        'samail' => [507, 'سمائل', 'Samail', 23.30, 57.95, 'foothills'],
        'bidbid' => [508, 'بدبد', 'Bidbid', 23.41, 58.13, 'foothills'],
        'jabal_akhdar' => [509, 'الجبل الأخضر', 'Al Jabal Al Akhdar', 23.07, 57.68, 'highlands'],
        'sohar' => [601, 'صحار', 'Sohar', 24.35, 56.71, 'coast'],
        'shinas' => [602, 'شناص', 'Shinas', 24.74, 56.47, 'coast'],
        'liwa' => [603, 'لوى', 'Liwa', 24.53, 56.56, 'coast'],
        'saham' => [604, 'صحم', 'Saham', 24.17, 56.89, 'coast'],
        'khaburah' => [605, 'الخابورة', 'Al Khaburah', 23.97, 57.09, 'coast'],
        'suwayq' => [606, 'السويق', 'As Suwayq', 23.85, 57.44, 'coast'],
        'rustaq' => [701, 'الرستاق', 'Rustaq', 23.39, 57.42, 'foothills'],
        'awabi' => [702, 'العوابي', 'Al Awabi', 23.31, 57.53, 'foothills'],
        'nakhal' => [703, 'نخل', 'Nakhal', 23.40, 57.82, 'foothills'],
        'maawil' => [704, 'وادي المعاول', 'Wadi Al Maawil', 23.44, 57.81, 'foothills'],
        'barka' => [705, 'بركاء', 'Barka', 23.68, 57.89, 'coast'],
        'musannah' => [706, 'المصنعة', 'Al Musannah', 23.78, 57.64, 'coast'],
        'sur' => [801, 'صور', 'Sur', 22.57, 59.53, 'coast'],
        'kamil_wafi' => [802, 'الكامل والوافي', 'Al Kamil Wa Al Wafi', 22.22, 59.20, 'interior'],
        'jaalan_hasan' => [803, 'جعلان بني بو حسن', 'Jaalan Bani Bu Hasan', 22.09, 59.28, 'interior'],
        'jaalan_ali' => [804, 'جعلان بني بو علي', 'Jaalan Bani Bu Ali', 22.02, 59.33, 'interior'],
        'masirah' => [805, 'مصيرة', 'Masirah', 20.66, 58.87, 'island'],
        'ibra' => [901, 'إبراء', 'Ibra', 22.69, 58.53, 'interior'],
        'mudaybi' => [902, 'المضيبي', 'Al Mudaybi', 22.57, 58.12, 'interior'],
        'bidiyah' => [903, 'بدية', 'Bidiyah', 22.44, 58.80, 'desert'],
        'qabil' => [904, 'القابل', 'Al Qabil', 22.57, 58.69, 'interior'],
        'wadi_bani_khalid' => [905, 'وادي بني خالد', 'Wadi Bani Khalid', 22.58, 59.09, 'foothills'],
        'dima_taiyyin' => [906, 'دماء والطائيين', 'Dima Wa At Taiyyin', 23.04, 58.60, 'foothills'],
        'sinaw' => [907, 'سناو', 'Sinaw', 22.50, 58.03, 'desert'],
        'ibri' => [1001, 'عبري', 'Ibri', 23.23, 56.52, 'interior'],
        'yanqul' => [1002, 'ينقل', 'Yanqul', 23.59, 56.54, 'foothills'],
        'dank' => [1003, 'ضنك', 'Dank', 23.55, 56.26, 'interior'],
        'haima' => [1101, 'هيماء', 'Haima', 19.96, 56.28, 'desert'],
        'mahout' => [1102, 'محوت', 'Mahout', 20.77, 58.29, 'coast'],
        'duqm' => [1103, 'الدقم', 'Duqm', 19.66, 57.70, 'coast'],
        'jazir' => [1104, 'الجازر', 'Al Jazir', 18.58, 56.60, 'coast'],
    ];
    $places = [];
    foreach ($rows as $slug => [$code, $ar, $en, $lat, $lon, $area]) {
        [$gov_ar, $gov_en] = $governorates[intdiv($code, 100)];
        $places[$slug] = compact('code', 'ar', 'en', 'gov_ar', 'gov_en', 'lat', 'lon', 'area');
    }
    return $places;
}

// Named alternatives include elevated villages and coastal population centres.
// The forecast grid is shared where two named localities are very close.
function oman_towns(): array
{
    static $places = null;
    if ($places !== null) return $places;
    $rows = [
        'saiq' => ['jabal_akhdar', 'سيق', 'Saiq', 23.07, 57.64, 'highlands'],
        'sayh_qutnah' => ['jabal_akhdar', 'سيح قطنة', 'Sayh Qutnah', 23.07, 57.68, 'highlands'],
        'bani_habib' => ['jabal_akhdar', 'وادي بني حبيب', 'Wadi Bani Habib', 23.08, 57.61, 'highlands'],
        'hayl_yaman' => ['jabal_akhdar', 'حيل اليمن', 'Hayl Al Yaman', 23.07, 57.69, 'highlands'],
        'shurayjah' => ['jabal_akhdar', 'الشريجة', 'Ash Shurayjah', 23.08, 57.65, 'highlands'],
        'aqr' => ['jabal_akhdar', 'العقر', 'Al Aqr', 23.07, 57.67, 'highlands'],
        'misfat_abriyeen' => ['hamra', 'مسفاة العبريين', 'Misfat Al Abriyeen', 23.14, 57.31, 'foothills'],
        'jabal_shams' => ['hamra', 'جبل شمس، الخيتيم', 'Jabal Shams, Al Khitaym', 23.19, 57.20, 'highlands'],
        'jabrin' => ['bahla', 'جبرين', 'Jabrin', 22.92, 57.25, 'interior'],
        'birkat_mawz' => ['nizwa', 'بركة الموز', 'Birkat Al Mawz', 22.92, 57.67, 'foothills'],
        'tanuf' => ['nizwa', 'تنوف', 'Tanuf', 23.05, 57.46, 'foothills'],
        'fanja' => ['bidbid', 'فنجاء', 'Fanja', 23.46, 58.10, 'foothills'],
        'sidab' => ['muscat', 'سداب', 'Sidab', 23.60, 58.59, 'coast'],
        'sifah' => ['muscat', 'السيفة', 'As Sifah', 23.43, 58.78, 'coast'],
        'ruwi' => ['muttrah', 'روي', 'Ruwi', 23.60, 58.55, 'coast'],
        'darsait' => ['muttrah', 'دارسيت', 'Darsait', 23.61, 58.54, 'coast'],
        'qurm' => ['muttrah', 'القرم', 'Al Qurum', 23.62, 58.49, 'coast'],
        'khuwair' => ['bawshar', 'الخوير', 'Al Khuwair', 23.59, 58.43, 'coast'],
        'azaiba' => ['bawshar', 'العذيبة', 'Al Azaiba', 23.60, 58.36, 'coast'],
        'ghubra' => ['bawshar', 'الغبرة', 'Al Ghubra', 23.59, 58.40, 'coast'],
        'ghala' => ['bawshar', 'غلا', 'Ghala', 23.53, 58.38, 'foothills'],
        'khoud' => ['seeb', 'الخوض', 'Al Khoud', 23.63, 58.20, 'coast'],
        'rusayl' => ['seeb', 'الرسيل', 'Rusayl', 23.54, 58.19, 'foothills'],
        'mabela' => ['seeb', 'المعبيلة', 'Al Mabela', 23.66, 58.11, 'coast'],
        'mawaleh' => ['seeb', 'الموالح', 'Al Mawaleh', 23.60, 58.23, 'coast'],
        'hail' => ['seeb', 'الحيل', 'Al Hail', 23.65, 58.22, 'coast'],
        'dibab' => ['quriyat', 'ضباب', 'Dibab', 23.08, 59.05, 'coast'],
        'raysut' => ['salalah', 'ريسوت', 'Raysut', 16.95, 53.97, 'dhofar'],
        'mughsail' => ['salalah', 'المغسيل', 'Al Mughsail', 16.89, 53.79, 'dhofar'],
        'shisr' => ['thumrait', 'الشصر', 'Shisr', 18.26, 53.66, 'desert'],
        'sharbithat' => ['shalim', 'شربثات', 'Sharbithat', 17.94, 56.27, 'coast'],
        'kumzar' => ['khasab', 'كمزار', 'Kumzar', 26.33, 56.41, 'coast'],
        'lima' => ['khasab', 'ليما', 'Lima', 25.94, 56.42, 'coast'],
        'hamasa' => ['buraimi', 'حماسة', 'Hamasa', 24.24, 55.77, 'interior'],
        'hazm' => ['rustaq', 'الحزم', 'Al Hazm', 23.55, 57.48, 'foothills'],
        'bani_hani' => ['rustaq', 'وادي بني هني', 'Wadi Bani Hani', 23.43, 57.32, 'foothills'],
        'ras_hadd' => ['sur', 'رأس الحد', 'Ras Al Hadd', 22.52, 59.79, 'coast'],
        'tiwi' => ['sur', 'طيوي', 'Tiwi', 22.82, 59.26, 'coast'],
        'mibam' => ['sur', 'ميبام', 'Mibam', 22.77, 59.21, 'foothills'],
        'wafi' => ['kamil_wafi', 'الوافي', 'Al Wafi', 22.16, 59.23, 'interior'],
        'samad_shan' => ['mudaybi', 'سمد الشأن', 'Samad Ash Shan', 22.82, 58.16, 'interior'],
        'mudairib' => ['qabil', 'المضيرب', 'Al Mudairib', 22.61, 58.67, 'interior'],
        'wasil' => ['bidiyah', 'الواصل', 'Al Wasil', 22.50, 58.74, 'desert'],
        'muqal' => ['wadi_bani_khalid', 'مقل', 'Muqal', 22.61, 59.09, 'foothills'],
        'bat' => ['ibri', 'بات', 'Bat', 23.26, 56.75, 'foothills'],
        'film' => ['mahout', 'فلم', 'Filim', 20.62, 58.19, 'coast'],
        'lakbi' => ['jazir', 'اللكبي', 'Al Lakbi', 18.21, 56.55, 'coast'],
    ];
    $places = [];
    foreach ($rows as $slug => [$wilayat, $ar, $en, $lat, $lon, $area]) {
        $places[$slug] = compact('wilayat', 'ar', 'en', 'lat', 'lon', 'area');
    }
    return $places;
}
