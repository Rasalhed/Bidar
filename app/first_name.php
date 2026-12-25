<?php
declare(strict_types=1);

/**
 * A display spelling for the greeting only. Keep the member's exact spelling
 * in its own script and never send names to a translation service.
 */
function first_name(string $name): string
{
    $first = (preg_split('/\s+/u', $name, 2, PREG_SPLIT_NO_EMPTY) ?: [''])[0];
    $language = lang();
    return preg_replace_callback('/[\p{L}\p{M}\x{200c}\x{200d}]+/u',
        static fn(array $m): string => name_spelling($m[0], $language), $first) ?? $first;
}

function name_key(string $word): string
{
    // Accept optional vowel marks and variant keyboard spellings in lookups.
    return strtr(mb_strtolower(preg_replace('/[ـً-ْٰ]/u', '', $word) ?? $word), [
        'أ'=>'ا', 'إ'=>'ا', 'آ'=>'ا', 'ی'=>'ي', 'ک'=>'ك', 'ہ'=>'ه', 'য়'=>'য়', 'ड़'=>'ड़', 'ज़'=>'ज़', 'फ़'=>'फ़',
    ]);
}

function name_spelling(string $word, string $language): string
{
    static $scripts = ['en'=>'Latin', 'ar'=>'Arabic', 'bn'=>'Bengali', 'hi'=>'Devanagari', 'ur'=>'Arabic'];
    if (!isset($scripts[$language])) return $word;
    $sameScript = preg_match('/\p{' . $scripts[$language] . '}/u', $word);
    if ($sameScript && !in_array($language, ['ar','ur'], true)) return $word;

    // Short vowels are often absent in Arabic and Urdu, and identical Latin
    // letters can have different pronunciations. Prefer established spellings.
    static $index = null;
    if ($index === null) {
        $index = [];
        foreach (greeting_name_forms() as $forms) {
            $spellings = array_combine(array_keys($scripts), array_slice($forms, 0, 5));
            foreach ($forms as $alias) $index[name_key($alias)] = $spellings;
        }
    }
    $key = name_key($word);
    $known = $index[$key][$language] ?? null;
    if ($sameScript) {
        if ($known !== null && $word === $index[$key][$language === 'ur' ? 'ar' : 'ur']) return $known;
        $adapted = strtr($word, $language === 'ur'
            ? ['ي'=>'ی', 'ك'=>'ک', 'ه'=>'ہ', 'ة'=>'ہ', 'ى'=>'ی']
            : ['ی'=>'ي', 'ک'=>'ك', 'ہ'=>'ه', 'ے'=>'ي', 'پ'=>'ب', 'گ'=>'ج', 'چ'=>'تش', 'ٹ'=>'ت', 'ڈ'=>'د', 'ھ'=>'ه']);
        return $adapted === $word ? $word : ($known ?? $adapted);
    }
    if ($known !== null) return $known;
    $latin = name_romanize($key);
    if ($latin === '' || !preg_match('/^[a-z]+$/D', $latin)) return $word;
    if ($language === 'en') return ucfirst($latin);
    return name_phonetics($latin, $language) ?: $word;
}

function greeting_name_forms(): array
{
    // English, Arabic, Bengali, Hindi, Urdu, followed by optional aliases.
    return [
        ['Haider','حيدر','হায়দার','हैदर','حیدر','Haidar','Hyder','Haydar','হাইদার'],
        ['Ali','علي','আলী','अली','علی','Aly','আলি'],
        ['Ahmed','أحمد','আহমেদ','अहमद','احمد','Ahmad','আহমদ','अहमेद'],
        ['Mohammed','محمد','মোহাম্মদ','मोहम्मद','محمد','Muhammad','Mohammad','Muhammed','Mohamed','Muhamed','Mohamad','Muhamad','Mohd','মুহাম্মদ','মহম্মদ','मुहम्मद'],
        ['Abdullah','عبدالله','আব্দুল্লাহ','अब्दुल्लाह','عبداللہ','Abdallah','Abdulla','Abdalla','আবদুল্লাহ'],
        ['Abdul','عبد','আব্দুল','अब्दुल','عبد','Abdel','আবদুল'],
        ['Abdulrahman','عبدالرحمن','আব্দুর রহমান','अब्दुर रहमान','عبدالرحمن','Abdurrahman','Abdelrahman'],
        ['Fatima','فاطمة','ফাতিমা','फ़ातिमा','فاطمہ','Fatma','Fatimah','فاطمه','ফাতেমা','फातिमा'],
        ['Omar','عمر','ওমর','उमर','عمر','Umar','ওমার'],
        ['Aisha','عائشة','আয়েশা','आयशा','عائشہ','Ayesha','Aysha','Aishah','عائشه','عایشہ','आयेशा'],
        ['Sara','سارة','সারা','सारा','سارہ','Sarah','ساره','سارا'],
        ['Maryam','مريم','মরিয়ম','मरियम','مریم','Mariam','মারিয়াম'],
        ['Hassan','حسن','হাসান','हसन','حسن','Hasan'],
        ['Hussein','حسين','হোসেন','हुसैन','حسین','Hussain','Husain','Husein','Hossain','হুসাইন'],
        ['Khalid','خالد','খালিদ','ख़ालिद','خالد','Khaled','खालिद'],
        ['Khalil','خليل','খলিল','ख़लील','خلیل','Khalel','खलील'],
        ['Salim','سالم','সালিম','सालिम','سالم','Salem'],
        ['Saleem','سليم','সেলিম','सलीम','سلیم','Selim'],
        ['Said','سعيد','সাঈদ','सईद','سعید','Saeed','Saied'],
        ['Saif','سيف','সাইফ','सैफ़','سیف','Sayf','सैफ'],
        ['Sultan','سلطان','সুলতান','सुल्तान','سلطان'],
        ['Nasser','ناصر','নাসের','नासिर','ناصر','Naser','Nasir','নাসির'],
        ['Hamood','حمود','হামুদ','हमूद','حمود','Hamoud','Hammoud'],
        ['Hamed','حامد','হামিদ','हामिद','حامد','Hamid'],
        ['Hamad','حمد','হামাদ','हमद','حمد'],
        ['Hilal','هلال','হিলাল','हिलाल','ہلال','Helal'],
        ['Haitham','هيثم','হাইসাম','हैथम','ہیثم','Haytham'],
        ['Qais','قيس','কায়েস','क़ैस','قیس','Kais','Qays','कैस'],
        ['Faisal','فيصل','ফয়সাল','फ़ैसल','فیصل','Faysal','फैसल'],
        ['Yusuf','يوسف','ইউসুফ','यूसुफ़','یوسف','Yousef','Yousuf','Youssef','यूसुफ'],
        ['Musa','موسى','মুসা','मूसा','موسیٰ','Moosa'],
        ['Ibrahim','إبراهيم','ইব্রাহিম','इब्राहिम','ابراہیم','Ebrahim'],
        ['Issa','عيسى','ঈসা','ईसा','عیسیٰ','Isa','Eisa'],
        ['Zainab','زينب','জয়নাব','ज़ैनब','زینب','Zaynab','जैनब'],
        ['Noor','نور','নূর','नूर','نور','Nour','Nur'],
        ['Maha','مها','মাহা','महा','مہا'],
        ['Huda','هدى','হুদা','हुदा','ہدیٰ','Hoda'],
        ['Amal','أمل','আমাল','अमल','امل'],
        ['Layla','ليلى','লায়লা','लैला','لیلیٰ','Laila','Leila'],
        ['Amina','أمينة','আমিনা','आमिना','امینہ','Aminah','Ameena','امینه'],
        ['Amna','آمنة','আমনা','आमना','آمنہ','Aamna','امنه'],
        ['Amira','أميرة','আমিরা','अमीरा','امیرہ','Ameera','اميره'],
        ['Aamir','عامر','আমির','आमिर','عامر','Amer'],
        ['Amir','أمير','আমীর','अमीर','امیر','Ameer'],
        ['Othman','عثمان','ওসমান','उस्मान','عثمان','Usman','Uthman','Osman'],
        ['Tariq','طارق','তারিক','तारिक़','طارق','Tarek','Tarik','तारिक'],
        ['Bilal','بلال','বিলাল','बिलाल','بلال'],
        ['Imran','عمران','ইমরান','इमरान','عمران'],
        ['Rahim','رحيم','রহিম','रहीम','رحیم','Raheem','রহীম'],
        ['Rahman','رحمن','রহমান','रहमान','رحمن','Rehman','Rahmaan'],
        ['Karim','كريم','করিম','करीम','کریم','Kareem','করীম'],
        ['Samir','سمير','সমীর','समीर','سمیر','Sameer'],
        ['Farah','فرح','ফারাহ','फ़राह','فرح','फराह'],
        ['Khadija','خديجة','খাদিজা','ख़दीजा','خدیجہ','Khadijah','خديجه','खदीजा'],
        ['Rashid','راشد','রাশিদ','राशिद','راشد','Rashed'],
        ['Adam','آدم','আদম','आदम','آدم'],
        ['Hamza','حمزة','হামজা','हमज़ा','حمزہ','Hamzah','حمزه','हमजा'],
        ['Arif','عارف','আরিফ','आरिफ़','عارف','Aarif','आरिफ'],
        ['Salman','سلمان','সালমান','सलमान','سلمان'],
        ['Abbas','عباس','আব্বাস','अब्बास','عباس'],
        ['Ismail','إسماعيل','ইসমাইল','इस्माइल','اسماعیل','Ismael'],
        ['Abu','أبو','আবু','अबू','ابو'],
        ['Fahad','فهد','ফাহাদ','फ़हद','فہد','Fahd','फहद'],
        ['Fahim','فهيم','ফাহিম','फ़हीम','فہیم','Faheem','फहीम'],
        ['Ayman','أيمن','আইমান','ऐमन','ایمن','Aiman'],
        ['Sami','سامي','সামি','सामी','سامی','Samy'],
        ['Sana','سناء','সানা','सना','ثنا','Sanaa'],
        ['Nadia','نادية','নাদিয়া','नादिया','نادیہ','Nadya','ناديه'],
        ['Ravi','رافي','রবি','रवि','روی','रवी'],
        ['Rahul','راهول','রাহুল','राहुल','راہل','راہول'],
        ['Raj','راج','রাজ','राज','راج'],
        ['Rohan','روهان','রোহান','रोहन','روہن'],
        ['Arjun','أرجون','অর্জুন','अर्जुन','ارجن'],
        ['Priya','بريا','প্রিয়া','प्रिया','پریا'],
        ['Neha','نيها','নেহা','नेहा','نیہا'],
        ['Anjali','أنجالي','অঞ্জলি','अंजलि','انجلی','अञ्जलि'],
        ['Akash','آكاش','আকাশ','आकाश','آکاش','Aakash'],
        ['Amit','أميت','অমিত','अमित','امیت'],
        ['Rajesh','راجيش','রাজেশ','राजेश','راجیش'],
        ['Anil','أنيل','অনিল','अनिल','انیل'],
        ['Sunil','سونيل','সুনীল','सुनील','سنیل'],
        ['Suresh','سوريش','সুরেশ','सुरेश','سریش'],
        ['Kumar','كومار','কুমার','कुमार','کمار'],
        ['Deepak','ديباك','দীপক','दीपक','دیپک','Dipak'],
        ['Sanjay','سانجاي','সঞ্জয়','संजय','سنجے'],
        ['Asha','آشا','আশা','आशा','آشا'],
        ['Anamika','أناميكا','অনামিকা','अनामिका','انامیکا'],
        ['Sabina','سابينا','সাবিনা','सबीना','سبینہ'],
        ['Sabrina','سابرينا','সাবরিনা','सबरीना','سبرینا'],
        ['Sandeep','سانديب','সন্দীপ','संदीप','سندیپ','Sandip'],
        ['John','جون','জন','जॉन','جان'],
        ['James','جيمس','জেমস','जेम्स','جیمز'],
        ['David','ديفيد','ডেভিড','डेविड','ڈیوڈ'],
        ['Michael','مايكل','মাইকেল','माइकल','مائیکل'],
        ['Anne','آن','অ্যান','ऐन','این','Ann'],
        ['Mary','ماري','মেরি','मेरी','میری'],
        ['Emma','إيما','এমা','एमा','ایما'],
        ['Anna','آنا','আনা','आना','آنا'],
        ['Daniel','دانيال','ড্যানিয়েল','डैनियल','ڈینیئل'],
        ['Peter','بيتر','পিটার','पीटर','پیٹر'],
        ['Alex','أليكس','অ্যালেক্স','एलेक्स','ایلیکس'],
    ];
}

/**
 * Shared pronunciation table for less common names. Use consonants and
 * dependent/independent vowels for the two Indic scripts. Keep the fallback
 * usable on hosts without PHP intl.
 */
function name_sounds(): array
{
    return [
        // Roman => Arabic, Urdu, Bengali, Devanagari
        'kh'=>['خ','خ','খ','ख'], 'gh'=>['غ','غ','ঘ','घ'], 'ch'=>['تش','چ','চ','च'],
        'th'=>['ث','تھ','থ','थ'], 'dh'=>['ذ','دھ','ধ','ध'], 'sh'=>['ش','ش','শ','श'],
        'bh'=>['ب','بھ','ভ','भ'], 'ph'=>['ف','پھ','ফ','फ'], 'zh'=>['ج','ژ','ঝ','झ'],
        'b'=>['ب','ب','ব','ब'], 'c'=>['ك','ک','ক','क'], 'd'=>['د','د','দ','द'],
        'f'=>['ف','ف','ফ','फ़'], 'g'=>['ج','گ','গ','ग'], 'h'=>['ه','ہ','হ','ह'],
        'j'=>['ج','ج','জ','ज'], 'k'=>['ك','ک','ক','क'], 'l'=>['ل','ل','ল','ल'],
        'm'=>['م','م','ম','म'], 'n'=>['ن','ن','ন','न'], 'p'=>['ب','پ','প','प'],
        'q'=>['ق','ق','ক','क़'], 'r'=>['ر','ر','র','र'], 's'=>['س','س','স','स'],
        't'=>['ت','ت','ত','त'], 'v'=>['ف','و','ভ','व'], 'w'=>['و','و','ওয়','व'],
        'x'=>['كس','کس','ক্স','क्स'], 'y'=>['ي','ی','য','य'], 'z'=>['ز','ز','জ','ज़'],
        // Dependent vowel followed by its independent form for each script.
        'aa'=>['ا','ا','া','ा','آ','آ','আ','आ'], 'ee'=>['ي','ی','ী','ी','إي','ای','ঈ','ई'],
        'oo'=>['و','و','ূ','ू','أو','او','ঊ','ऊ'], 'ai'=>['ي','ی','ৈ','ै','أي','ای','ঐ','ऐ'],
        'au'=>['و','و','ৌ','ौ','أو','او','ঔ','औ'], 'a'=>['','','','','أ','ا','অ','अ'],
        'e'=>['ي','ے','ে','े','إ','ای','এ','ए'], 'i'=>['ي','ی','ি','ि','إ','ا','ই','इ'],
        'o'=>['و','و','ো','ो','أو','او','ও','ओ'], 'u'=>['و','و','ু','ु','أ','ا','উ','उ'],
    ];
}

function name_phonetics(string $latin, string $language): string
{
    $column = ['ar'=>0,'ur'=>1,'bn'=>2,'hi'=>3][$language];
    $sounds = name_sounds();
    $result = '';
    $consonant = false;
    $length = strlen($latin);
    for ($i = 0; $i < $length; $i++) {
        $token = $latin[$i];
        $pair = substr($latin, $i, 2);
        if (strlen($pair) === 2 && isset($sounds[$pair])) {
            $token = $pair;
            $i++;
        }
        $vowel = isset($sounds[$token][4]);
        if ($vowel && $consonant && $i === $length - 1 && $token === 'a') $token = 'aa';
        if ($column >= 2 && $consonant && !$vowel) $result .= $column === 2 ? '্' : '्';
        $result .= $sounds[$token][$column + ($vowel && !$consonant ? 4 : 0)];
        $consonant = !$vowel;
    }
    return $result;
}

function name_romanize(string $word): string
{
    if (preg_match('/^[a-z]+$/D', $word)) return $word;
    if (preg_match('/\p{Arabic}/u', $word)) {
        $word = strtr($word, [
            'ا'=>'a','ب'=>'b','ت'=>'t','ث'=>'th','ج'=>'j','ح'=>'h','خ'=>'kh','د'=>'d','ذ'=>'dh','ر'=>'r',
            'ز'=>'z','س'=>'s','ش'=>'sh','ص'=>'s','ض'=>'d','ط'=>'t','ظ'=>'z','ع'=>'a','غ'=>'gh','ف'=>'f',
            'ق'=>'q','ك'=>'k','ل'=>'l','م'=>'m','ن'=>'n','ه'=>'h','و'=>'u','ي'=>'i','ة'=>'a','ى'=>'a',
            'ئ'=>'i','ؤ'=>'u','ء'=>'','پ'=>'p','چ'=>'ch','گ'=>'g','ٹ'=>'t','ڈ'=>'d','ڑ'=>'r','ھ'=>'h',
            'ں'=>'n','ے'=>'e','ژ'=>'zh',
        ]);
        // Unmarked short vowels cannot always be recovered.
        return preg_replace('/([bcdfghjklmnpqrstvwxyz])(?=[bcdfgjklmnpqrstvwxyz])/', '$1a', $word) ?? '';
    }
    if (preg_match('/[\p{Bengali}\p{Devanagari}]/u', $word)) {
        $column = preg_match('/\p{Bengali}/u', $word) ? 2 : 3;
        $map = [];
        foreach (name_sounds() as $roman => $forms) {
            if (isset($forms[4])) {
                $map[$forms[$column + 4]] = $roman;
                if ($forms[$column] !== '') $map[$forms[$column]] = $roman;
            } else {
                $map[$forms[$column]] = $roman . '*';
            }
        }
        $map = [
            '্'=>'-', '्'=>'-', 'ং'=>'ng', 'ं'=>'n', 'ঁ'=>'n', 'ँ'=>'n', 'য'=>'y*', 'য়'=>'y*',
            'ব'=>'b*', 'ভ'=>'bh*', 'জ'=>'j*', 'ক'=>'k*', 'व'=>'v*', 'ণ'=>'n*', 'ण'=>'n*',
            'ট'=>'t*', 'ट'=>'t*', 'ড'=>'d*', 'ड'=>'d*', 'ষ'=>'sh*', 'ष'=>'sh*', 'স'=>'s*',
            'ज़'=>'z*', 'फ़'=>'f*', 'ড়'=>'r*', 'ड़'=>'r*', 'ৃ'=>'ri', 'ृ'=>'ri',
        ] + $map;
        // An Indic consonant carries a vowel unless suppressed or replaced.
        $raw = strtr($word, $map);
        return str_replace(['*','-'], '', preg_replace('/\*(?=[^aeiou-])/', 'a', $raw) ?? '');
    }
    if (function_exists('transliterator_transliterate')) {
        return transliterator_transliterate('Any-Latin; Latin-ASCII; Lower', $word) ?: '';
    }
    return '';
}
