<?php
declare(strict_types=1);

// Country codes identify the local evidence or institution. The checks for Omani
// growers are Bidar's own interpretation. Project descriptions are marked as such.
function gulf_date_research(): array
{
    return [
        'palm-qa-khadrawi-drip' => ['ري الخضراوي تحت سطح التربة في قطر', 'Subsurface drip for Khadrawi palms in Qatar',
            'في محطة روضة الفرس بقطر، سجّل الباحثون استهلاكاً أقل للماء مع التنقيط تحت السطح مقارنة بالري بالنافورات الصغيرة لنخيل الخضراوي. في عُمان، قارن قراءة العداد ورطوبة التربة حول الجذور والنمو في صفوف متشابهة. لا تعتمد نسبة توفير ثابتة قبل قياس المحصول محلياً.',
            'At Rawdat Al Faras in Qatar, Khadrawi palms used less applied water under subsurface drip than under bubblers. In Oman compare metered volumes, root-zone moisture and growth across similar rows. Check local yields before budgeting any water saving.',
            'https://mel.cgiar.org/reporting/download/hash/10cb7d8d993c741dd3feb8239f2aba34#page=14', 'date'],
        'palm-qa-shishi-origin' => ['مصدر فسائل الشيشي في قطر والسعودية', 'Tracing Shishi offshoots from Qatar and Saudi Arabia',
            'في عيّنة بحثية، تميّز الشيشي القطري عن الشيشي السعودي وعن الخلاص في تحليل التنوع الوراثي. عند تسجيل نخيل الشيشي في عُمان، احتفظ باسم المشتل وبلد المنشأ ورمز النخلة الأم إن عُرف. لا يُستدل من هذا الاختلاف على تفوّق أحد المصدرين في المحصول.',
            'In one study, Shishi palms sampled in Qatar grouped separately from Saudi Shishi and from Khalas. Record nursery, country of origin and mother palm ID when known for each Omani planting. The observed differences do not rank fruit yield or quality.',
            'https://repo.mel.cgiar.org/items/a63d62cb-db29-413c-a3c0-ccbc1b251428', 'date'],
        'palm-qa-grade-market' => ['اختيار أصناف التمور حسب درجات البيع في قطر', 'Choosing date cultivars for market grades in Qatar',
            'عدّت دراسة إيكاردا لسوق التمور بقطر تعدد الأصناف نقطة قوة، ولفتت إلى أهمية مواصفات الجودة. لاختيار صنف تجاري في عُمان، اطلب مواصفات المشتري وسجّل وزن كل درجة من محصول النخلة وسعرها وكلفة الفرز. قد يتغيّر ترتيب الأصناف حسب السوق.',
            'An ICARDA analysis of the Qatar date sector identified varietal diversity as a strength and highlighted quality standards. For an Omani orchard, obtain the buyer’s specification and log weight per palm by grade, price and sorting cost. Local buyers may favour a different cultivar mix.',
            'https://repo.mel.cgiar.org/items/b80b55ba-d844-48f5-9645-d33653b43f6d', 'date'],

        'palm-bh-khalas-yield' => ['محصول الخلاص وكفاءة الري في البحرين', 'Khalas yield and water productivity in Bahrain',
            'قارنت تجربة بحرينية على الخلاص لموسمين بين الري بالنافورات الصغيرة والتنقيط المطوّر تحت السطح. لم يظهر فرق معنوي في المحصول بين النظامين، بينما اختلفت إنتاجية الماء باختلاف كميات الري. في عُمان قارن وزن التمر القابل للبيع لكل متر مكعب مع المحصول الكلي قبل تغيير الشبكة.',
            'A two-season Bahrain trial on Khalas found no statistically significant yield difference between bubblers and enhanced subsurface drip. Water productivity varied with irrigation volume. Compare marketable dates per cubic metre alongside total yield in Oman before replacing an existing system.',
            'https://www.mdpi.com/2077-0472/16/5/609', 'date'],
        'palm-bh-khinaizi-thinning' => ['فصل أثر الخف عن أثر الري في خنيزي البحرين', 'Separating thinning and irrigation effects on Khinaizi in Bahrain',
            'في تجربة الخنيزي بالبحرين ترافق خف الثمار مع تغيير مصدر ماء الري وتحسّن المحصول والجودة. يصعب عزل أثر الخف من هذه المقارنة وحدها. عند تقييم الخف في عُمان ثبّت مصدر الماء وسجّل الحمل الأولي ووزن الثمرة والمحصول القابل للبيع لكل نخلة.',
            'An ICARDA report describes better yield and quality in a Bahrain Khinaizi trial combining fruit thinning with a change in irrigation water source. This comparison cannot isolate the effect of thinning. In Oman keep water source constant and record initial load, individual fruit weight and saleable yield per palm.',
            'https://mel.cgiar.org/reporting/download/hash/10cb7d8d993c741dd3feb8239f2aba34#page=6', 'date'],
        'palm-bh-fruit-stage' => ['مقارنة البسر والرطب والتمر في أصناف البحرين', 'Comparing bisr, rutab and tamr in Bahraini dates',
            'في دراسة على ستة عشر صنفاً شائعاً بالبحرين، كان متوسط النشاط المضاد للأكسدة المقاس في البسر أعلى منه في الرطب والتمر. للمقارنة بين محصولين في عُمان سجّل الصنف ومرحلة النضج عند أخذ العينة. هذا المؤشر وحده لا يحدّد أفضل موعد للقطاف.',
            'Across sixteen date cultivars common in Bahrain, measured antioxidant activity averaged higher at bisr than at rutab or tamr. Record cultivar and maturity stage for each Omani sample before comparing fruit composition across seasons. This measure alone cannot determine an optimal picking date.',
            'https://doi.org/10.1111/j.1365-2621.2007.01558.x', 'date'],

        'palm-kw-variety-water' => ['اختلاف احتياج السيوي ونبت سيف للماء في الكويت', 'Siwi and Nabusaif water demand in Kuwait',
            'في دراسات معهد الكويت للأبحاث العلمية كان البخر والنتح السنوي المحسوب لنخيل السيوي أعلى منه لنبت سيف. قبل فصل أصناف النخيل على صمامات مستقلة في عُمان قارن عمر النخلة ومساحة التاج وملوحة الماء ورطوبة الجذور. لا تكفي تسمية الصنف لضبط المؤقت.',
            'Kuwait Institute for Scientific Research reported higher annual crop evapotranspiration for Siwi than for Nabusaif palms. Before separating cultivars onto different valves in Oman, compare palm age, canopy area, water salinity and moisture around roots. A cultivar name alone cannot set a timer.',
            'https://ishs.org/ishs-article/1299_67/', 'date'],
        'palm-kw-seasonal-demand' => ['الطلب الموسمي على الماء في رمال الكويت الطميية', 'Seasonal water demand in Kuwait’s loamy sands',
            'قدّرت جامعة الكويت حاجة النخيل للماء في تربة رملية طميية باستخدام بيانات طقس لثلاثة وأربعين عاماً. بلغ البخر والنتح المحصولي المقدّر ذروته في يونيو وأدنى قيمة في يناير. استخدم طقس موقعك في عُمان وقوام التربة وقراءات الرطوبة عند مراجعة الجدول الموسمي.',
            'Kuwait University modelled date palms on loamy sand using 43 years of weather records. Estimated monthly crop evapotranspiration peaked in June and was lowest in January. Update an Omani seasonal schedule using local weather, soil texture and measured moisture. The model describes a particular soil and climate.',
            'https://ishs.org/ishs-article/736_29/', 'date'],
        'palm-kw-lulu-storage' => ['تخزين اللولو وبوشيبل في دراسة كويتية', 'Lulu and Bushibal storage in a Kuwaiti study',
            'درس معهد الكويت للأبحاث العلمية أثر ظروف التخزين في بقاء ثمار اللولو وبوشيبل بحالة جيدة في مرحلتي الخلال والرطب. في عُمان سجّل مرحلة القطاف ووقت بدء التبريد وحرارة كل دفعة وتغيّر القوام. لا تنقل مدد التخزين التجريبية إلى بطاقة الصلاحية.',
            'Kuwait Institute for Scientific Research examined how storage conditions affected shelf life of Lulu and Bushibal dates at khalal and rutab. For Omani lots, log maturity at picking, time to cooling, temperature history and texture changes. The trial does not establish a local expiry date.',
            'https://indianjournals.com/article/ijh-52-4-004', 'date'],
    ];
}

function gulf_date_protocols(): array
{
    return [
        'palm-qa-ghar-rutab' => ['متابعة تباشير رطب الغر والخلاص', 'Tracking the first rutab on Ghar and Khalas',
            'ذكر مزارع قطري لوكالة الأنباء القطرية في موسم ٢٠٢٦ أن الغر يبكّر ثم يليه الخلاص. في عُمان دوّن أول رطب ثم أول قطفة تجارية لكل صف، مع موقعه وتاريخ التلقيح. رتّب العمالة حسب تقدّم النضج في مزرعتك فقد يختلف الترتيب بين المواقع والمواسم.',
            'In a 2026 Qatar News Agency interview a grower reported Ghar among the first cultivars to ripen, followed by Khalas. In Oman mark first rutab and first commercial pick separately for each row, with location and pollination date. Schedule pickers by observed ripening. The sequence may vary by site and season.',
            'https://qna.org.qa/en/news/news-details?date=29%2F06%2F2026&id=amid-sanguine-expectations-qatar-farmers-welcome-early-signs-of-bountiful-rutab-season', 'date'],
        'palm-qa-drip-humidity' => ['مقارنة جودة الرطب عند ارتفاع الرطوبة', 'Checking rutab quality during humid periods',
            'تختبر جامعة قطر نظم تنقيط مختلفة ضمن برنامج يدرس أثر الرطوبة المرتفعة في جودة الثمار. في الأيام الرطبة بساحل عُمان، قارن دفعات من الصنف نفسه ومرحلة نضج واحدة. دوّن رطوبة الجو ونظام الري ونسبة الثمار المستبعدة وسبب الفرز قبل ربط التلف بطريقة الري.',
            'Qatar University tests drip systems as part of work on humidity and date quality. During humid spells on the Omani coast, compare lots of the same cultivar and ripeness. Record air humidity, irrigation system, rejected share and reasons for rejection before attributing fruit damage to the irrigation method.',
            'https://qu.edu.qa/en-us/Research/ars/research-units/Pages/natural-resource-management.aspx', 'date'],
        'palm-qa-drying-batches' => ['تقييم غرفة تجفيف التمور بالدفعات', 'Evaluating date drying chambers by batch',
            'وثّقت إيكاردا استخدام غرف تجفيف التمور في عُمان وتجهيز محطات بحثية بها في قطر. عند تقييم غرفة محلية، قارن دفعات متماثلة في الصنف والنضج ووزن البداية. سجّل زمن الوصول إلى رطوبة المنتج المطلوبة وتجانس الجفاف بين الصواني. يتغير الزمن مع الطقس والحمولة.',
            'ICARDA documented date drying chambers in Oman and installations at research stations in Qatar. Compare local batches of the same cultivar, maturity and starting weight. Log the time to the required product moisture and check uniformity across trays. Weather and loading can change drying time.',
            'https://repo.mel.cgiar.org/items/a6236c03-5baa-4bdb-acaf-b301ae8ba85d', 'date'],

        'palm-bh-flowmeter' => ['مطابقة قراءة عداد الري مع برنامج الخلاص', 'Checking flowmeter readings against the Khalas irrigation programme',
            'استخدمت تجربة الخلاص في البحرين التحكم بالوقت ثم التحكم بالحجم في الموسم التالي. في عُمان سجّل قراءة العداد قبل دورة الري وبعدها وقارن الفرق بالحجم المبرمج لكل قطاع. عند وجود فرق متكرر راجع الضغط والتسربات ودقة العداد قبل إطالة وقت التشغيل.',
            'A Bahrain Khalas trial switched from timed irrigation to volume control in its second season. In Oman read the meter before and after one cycle and compare the difference with the programmed volume per zone. If discrepancies recur, check pressure, leaks and meter accuracy before extending runtime.',
            'https://www.mdpi.com/2077-0472/16/5/609', 'date'],
        'palm-bh-inventory' => ['مراجعة عدّ النخيل في البساتين المختلطة', 'Checking palm counts in mixed orchards',
            'اختبر باحثون في البحرين عدّ النخيل من صور الأقمار الاصطناعية في صفوف منتظمة ومزارع مختلطة. عند مراجعة مخطط عُماني اختر صفاً منتظماً وآخر تختلط فيه الأشجار. طابق كل تاج برقم النخلة على الأرض وسجّل الأشجار المفقودة أو المكررة قبل اعتماد العدد.',
            'Researchers in Bahrain tested palm counts from satellite imagery in regular plantations and mixed plantings. Check an Omani map against one uniform row and one mixed area. Match each crown to a tagged palm on the ground and record omissions and duplicates before accepting the count.',
            'https://doi.org/10.1109/MENACOMM50742.2021.9678262', 'date'],
        'palm-bh-crown-change' => ['تسجيل تغير حالة تاج النخلة على الخريطة', 'Recording changes in palm crown condition on the map',
            'تربط خريطة وكالة البحرين للفضاء موقع كل نخلة ببيانات عن حالتها. على مخطط مزرعتك في عُمان أرفق صورة مؤرخة بكل نخلة مشتبه بها وقارنها بصورة سابقة وبالنخيل المجاور. دوّن نتيجة الفحص الميداني منفصلة عن ملاحظة الصورة. تغيّر لون التاج وحده لا يؤكد إصابة بالسوسة.',
            'Bahrain Space Agency maps palm locations with condition information. On an Omani farm plan attach a dated photo to the affected palm and compare it with earlier images and neighbouring crowns. Keep field inspection findings separate from image observations. Colour change alone cannot confirm a weevil infestation.',
            'https://www.agro.bh/agriculture-land-use-management/palm-tree-distribution', 'date'],

        'palm-kw-first-bearing' => ['مراجعة ري الفسائل عند بدء الإثمار', 'Revisiting irrigation as young palms begin bearing',
            'ميّز برنامج أبحاث الري الكويتي بين احتياج النخيل الصغير والحاجة إلى متابعة الأداء حتى الإنتاج التجاري. في عُمان حدّد النخيل الذي بدأ يحمل عذوقاً هذا الموسم، ثم راجع اتساع البلل مقارنة باتساع التاج ورطوبة الجذور قبل إبقائه على برنامج الفسائل.',
            'Kuwait’s irrigation research programme distinguished young palm trials from the need to follow trees into commercial production. In Oman flag palms bearing bunches for the first time. Compare the wetted area with canopy spread and check root-zone moisture before continuing the young palm schedule.',
            'https://research.kfas.org.kw/en/projects/ca687ca2-9f38-4959-87f4-873161a3870d/', 'date'],
        'palm-kw-pollen-source' => ['توثيق مصدر اللقاح وعقد الثمار', 'Recording male palm identity and fruit set',
            'استهدف مشروع كويتي جمع فحول نخيل معروفة للتقييم. في عُمان أعط كل فحل رمزاً وسجّل تاريخ تفتح الطلع ومصدر اللقاح لكل عذق مؤنث. قارن العقد على نخيل من الصنف نفسه وفي توقيت متقارب. وصف المشروع لا يحدّد فحلاً مفضلاً لمزرعتك.',
            'A Kuwait project set out to collect named male palms for evaluation. Assign each male an ID in your Omani orchard. Record spathe opening and pollen source for each female bunch. Compare fruit set on the same female cultivar at similar dates. The project description cannot select a preferred local polliniser.',
            'https://research.kfas.org.kw/ar/projects/b229f608-2aca-48da-ab97-78923839835b/', 'date'],
        'palm-kw-weather-check' => ['التحقق من وصول الماء بعد تغيّر الطقس', 'Checking subsurface delivery after a weather change',
            'يدرس معهد الكويت للأبحاث العلمية ربط تقدير احتياجات النخيل المتوقعة بالري تحت السطح. بعد موجة حر أو مطر في عُمان، قارن الطقس المسجّل بالتوقع السابق ثم تحقق من رطوبة منطقة الجذور عند أول الخط وآخره. فرّق بين تغير الطلب على الماء وضعف وصوله لبعض النخيل.',
            'Kuwait Institute for Scientific Research studies forecast-based scheduling for subsurface irrigation. After heat or rain in Oman compare actual weather with the earlier forecast, then check root-zone moisture at the first and last palms on the line. Distinguish changing demand from uneven water delivery.',
            'https://www.kisr.edu.kw/en/projects/75/details/', 'date'],
    ];
}

function gulf_date_citations(): array
{
    $gcc='ICARDA, Development of sustainable date palm production systems in the GCC';
    $khalas=['Effects of Irrigation Regimes on Khalas Date Palm Yield Under Surface and Enhanced Subsurface Irrigation Systems with Smart Control Application', 2026];
    return [
        'palm-qa-khadrawi-drip' => [$gcc.' · Qatar, p. 14', 2021],
        'palm-qa-shishi-origin' => ['Assessing Genetic Diversity of Shishi Date Palm Cultivars in Saudi Arabia and Qatar Using Microsatellite Markers', 2019],
        'palm-qa-grade-market' => ['Value Chain Analysis and Potential Competitive Advantage of the Date Palm Sector in Qatar: Challenges, Opportunities, and Key Indicators', 2023],
        'palm-bh-khalas-yield' => $khalas,
        'palm-bh-khinaizi-thinning' => [$gcc.' · Bahrain, p. 6', 2021],
        'palm-bh-fruit-stage' => ['Antioxidant activity of Bahraini date palm (Phoenix dactylifera L.) fruit of various cultivars', 2008],
        'palm-kw-variety-water' => ['Irrigation water management in date palm (Phoenix dactylifera L.) under arid environment', 2020],
        'palm-kw-seasonal-demand' => ['Crop water and irrigation water requirements of date palm (Phoenix dactylifera) in the loamy sands of Kuwait', 2007],
        'palm-kw-lulu-storage' => ['Extension of shelf life of date fruits at the Khalal stage of maturity', 1995],
        'palm-qa-ghar-rutab' => ['Qatar News Agency, Amid sanguine expectations, Qatar farmers welcome early signs of bountiful rutab season', 2026],
        'palm-qa-drip-humidity' => ['Qatar University Agricultural Research Station, Natural Resource Management · Date Palm Studies', 0],
        'palm-qa-drying-batches' => ['ICARDA, Dates Drying Techniques', 2018],
        'palm-bh-flowmeter' => $khalas,
        'palm-bh-inventory' => ['Developing Date Palm Tree Inventory from Satellite Remote Sensed Imagery using Deep Learning', 2021],
        'palm-bh-crown-change' => ['Bahrain Space Agency, Palm Tree Distribution', 2023],
        'palm-kw-first-bearing' => ['Kuwait Foundation for the Advancement of Sciences, Irrigation Studies in Date Palm, Phase II', 0],
        'palm-kw-pollen-source' => ['Kuwait Foundation for the Advancement of Sciences, Introduction, Propagation and Evaluation of Male Date Palm Pollinators, Phase 1', 0],
        'palm-kw-weather-check' => ['Kuwait Institute for Scientific Research, Irrigation Study of Kuwait’s Date Palm Trees', 0],
    ];
}
