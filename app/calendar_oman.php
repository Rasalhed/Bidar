<?php
declare(strict_types=1);

// Dates in the local calendar of the venue. Use the organiser's site for
// tickets and information, and a separate registration URL only when open.
$ocec=['مركز عُمان للمؤتمرات والمعارض، مسقط','Oman Convention and Exhibition Centre, Muscat'];
return [
    'mouj-walk-26'=>[
        'dates'=>['2026-11-07','2027-01-30'],'country'=>'OM','art'=>'market',
        'title'=>['سوق السبت في ممشى الموج','The Market at Al Mouj Walk · Saturdays'],
        'place'=>['ممشى الموج، السيب','Al Mouj Walk, Seeb'],
        'body'=>['كل سبت من ٩ صباحاً حتى ١٠ مساءً. تعرّف على مشاريع محلية وتذوّق ما تقدمه أكشاك الطعام على ممشى المرسى.',
            'Saturdays from 9 am to 10 pm. Browse local food stalls and small businesses on the marina promenade.'],
        'url'=>'https://myticket.om/en/products/the-market-al-mouj-walk',
    ],
    'sohar-village-26'=>[
        'dates'=>['2026-11-19','2027-01-31'],'country'=>'OM','art'=>'date',
        'title'=>['القرية الزراعية في مهرجان صحار الخامس','Sohar Festival · Agricultural Village'],
        'place'=>['مركز صحار الترفيهي، صحار','Sohar Entertainment Centre, Sohar'],
        'body'=>['تعرّف على سفّ الخوص واستخدامات سعف النخيل في القرية الزراعية، وزُر سوق الأسر المنتجة ضمن المهرجان.',
            'See how palm leaves become woven goods in the agricultural village, then explore the festival market for family businesses.'],
        'url'=>'https://shabiba.com/a/214658',
    ],
    'souq-sabt-14'=>[
        'dates'=>['2026-12-05','2027-02-06'],'country'=>'OM','art'=>'fruit',
        'title'=>['سوق السبت في شاطئ القرم · الموسم الرابع عشر','Souq es Sabt · Season 14'],
        'place'=>['ممشى فندق ماندارين أورينتال، شاطئ القرم، مسقط','Mandarin Oriental promenade, Shatti Al Qurum, Muscat'],
        'body'=>['كل سبت من ١٠ صباحاً حتى ٥ مساءً. التَقِ بمنتجي الأغذية والحرفيين المحليين على ممشى الشاطئ.',
            'Saturdays from 10 am to 5 pm. Meet local food producers and craftspeople along the beachfront.'],
        'url'=>'https://imigo.app/en/events/souq-es-sabt-season-14---sat',
    ],
    'khairat-al-reef-26'=>[
        'dates'=>['2026-12-24','2026-12-26'],'country'=>'OM','art'=>'farm',
        'title'=>['خيرات الريف · معرض وادي المعاول الزراعي والريفي','Khairat Al Reef · Wadi Al Maawil Agricultural Exhibition'],
        'place'=>['ممشى حجرة الشيخ السياحي، أفي، وادي المعاول','Hajrat Al Sheikh Walk, Afi, Wadi Al Maawil'],
        'body'=>['يعرض مزارعو جنوب الباطنة والأسر المنتجة محاصيلهم ومنتجات الريف للبيع المباشر للزوار.',
            'Meet growers and family businesses from South Al Batinah and buy local crops and rural products directly from producers.'],
        'url'=>'https://www.omandaily.om/article/1217511',
    ],
    'nizwa-green-27'=>[
        'dates'=>['2027-01-31','2027-01-31'],'time'=>'09:00','country'=>'OM','art'=>'tech',
        'title'=>['اللقاء الثاني للإنتاج الأخضر والاستدامة والطاقة المتجددة','Green Production, Sustainability and Renewables Meetup'],
        'place'=>['جامعة نزوى وعبر الإنترنت','University of Nizwa and online'],
        'body'=>['يضم اللقاء مساراً للزراعة المستدامة وإنتاج الغذاء. اطّلع على أبحاث وتطبيقات جديدة وناقشها مع الباحثين ورواد الأعمال حتى الساعة ٣:٣٠ مساءً.',
            'Join the sustainable agriculture and food production track to meet researchers and entrepreneurs. The programme ends at 3:30 pm.'],
        'url'=>'https://ianoman.org/activities/snm07',
    ],
    'comex-agritech-27'=>[
        'dates'=>['2027-02-01','2027-02-04'],'country'=>'OM','art'=>'tech',
        'title'=>['ركن التقنيات الزراعية في كومكس','COMEX · Agritech Zone'],
        'place'=>$ocec,
        'body'=>['استكشف أجهزة استشعار التربة والري الذكي والطائرات المسيّرة التي تساعد المزارعين على متابعة المحاصيل واستهلاك المياه.',
            'Explore soil sensors, smart irrigation and drones that help growers monitor crop health and water use.'],
        'url'=>'https://comex-global.com/agritech/','registration'=>'https://register.oite.com/e/comex-visitor',
    ],
    'oman-water-27'=>[
        'dates'=>['2027-05-02','2027-05-06'],'country'=>'OM','art'=>'water',
        'title'=>['أسبوع عُمان للمياه','Oman Water Week'],
        'place'=>$ocec,
        'body'=>['تستضيف نماء لخدمات المياه لقاءات حول كفاءة استهلاك المياه وإعادة استخدامها وتقنيات إدارة الموارد المائية.',
            'Nama Water Services brings water specialists together to explore water reuse, efficient supply and ways to manage demand.'],
        'url'=>'https://www.omanwaterweek.com/',
    ],
    'oman-food-expo-27'=>[
        'dates'=>['2027-05-31','2027-06-02'],'country'=>'OM','art'=>'food',
        'title'=>['معرض عُمان الدولي للأغذية والصناعات الغذائية والخدمات اللوجستية','Oman International Food Expo'],
        'place'=>['القاعة ٣، مركز عُمان للمؤتمرات والمعارض، مسقط','Hall 3, Oman Convention and Exhibition Centre, Muscat'],
        'body'=>['يلتقي منتجو التمور والأغذية الطازجة والمصنّعة بالمشترين ومورّدي حلول التعبئة والنقل المبرد.',
            'Meet buyers for dates, fresh produce and processed foods, alongside suppliers of packaging and cold chain services.'],
        'url'=>'https://sindbadexpo.com/exhibitions/oman-food-expo/',
    ],
    'horeca-27'=>[
        'dates'=>['2027-11-01','2027-11-03'],'country'=>'OM','art'=>'food',
        'title'=>['هوريكا عُمان','HORECA Oman'],
        'place'=>$ocec,
        'body'=>['فرصة لمنتجي الأغذية والمشروبات للتعرّف على احتياجات الفنادق والمطاعم وشركات التموين والتواصل مع المشترين.',
            'Food and drink producers can meet hospitality buyers and learn what hotels, restaurants and caterers look for in a supplier.'],
        'url'=>'https://www.horecaoman.com/',
    ],
    'agrofood-27'=>[
        'dates'=>['2027-12-06','2027-12-08'],'country'=>'OM','art'=>'farm',
        'title'=>['المعرض الزراعي الغذائي العُماني','Oman AgroFood'],
        'place'=>$ocec,
        'body'=>['قارن بين تقنيات الزراعة المحمية ومعدات التصنيع الغذائي وحلول الاستزراع السمكي، والتقِ بالموردين والمشترين.',
            'Compare protected growing systems, food processing equipment and aquaculture technologies with suppliers and buyers.'],
        'url'=>'https://omanagrofood.com/',
    ],
];
