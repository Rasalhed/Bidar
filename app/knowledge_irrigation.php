<?php
declare(strict_types=1);

// Field observations for planning. No automated runtimes or prescriptions.
function irrigation_protocols(): array
{
    $quality='https://www.fao.org/4/T0234E/T0234E01.htm';
    $balance='https://www.fao.org/4/x0490e/x0490e0e.htm';
    $drip='https://ucanr.edu/site/maintenance-microirrigation-systems/emitter-evaluations';
    $sensors='https://extension.umn.edu/natural-resources/conservation/agricultural-soil-and-water/irrigation/soil-moisture-sensors-for-irrigation-scheduling';
    return [
        'irrigation-standing'=>['ماء راكد بعد المطر','Standing water after rain',
            'حدّد المواقع التي بقي فيها الماء وسجّل مدة بقائه. قبل تشغيل الري ثانية افحص الرطوبة في عمق الجذور وفي موضع مجاور أعلى. أجّل ري الجزء المشبع وراجع الصرف وبنية سطح التربة إذا تكرّر الركود. لا تضف محسّنات قبل التحقق من السبب.',
            'Mark where water stands after rain and how long it remains. Before the next irrigation compare root-zone moisture there with a higher neighbouring spot. Defer watering the saturated area. If ponding persists, have drainage and soil structure assessed before considering amendments.', $quality],
        'irrigation-salt-test'=>['مراجعة تقرير ملوحة البئر والتربة','Reading well and soil salinity results',
            'افصل التوصيل الكهربائي لماء الري عن توصيل مستخلص عجينة التربة المشبعة. دوّن الوحدات وعمق العينة والطريقة والتاريخ. قارن القياسات المتشابهة فقط. اسأل المختبر عن طريقة الاستخلاص قبل مقارنة النتيجة بتحمّل المحصول.',
            'Keep irrigation water conductivity (ECw) separate from saturated soil extract conductivity (ECe). Log units, sampling depth, method and date. Compare like measurements. Ask the laboratory which extraction method it used before applying any crop tolerance value.', $quality],
        'irrigation-infiltration'=>['بطء تسرّب الماء والصوديوم','Slow infiltration and sodium',
            'إذا تباطأ امتصاص التربة للماء، قارن القشرة السطحية والانضغاط والصرف بين المواقع. اطلب من المختبر تفسير نسبة امتزاز الصوديوم مع ملوحة الماء والكالسيوم والمغنيسيوم. لا تكفي قراءة الملوحة وحدها لتحديد الحاجة إلى الجبس.',
            'If water enters the soil slowly, compare surface crusts, compaction and drainage between plots. Ask for interpretation of sodium adsorption ratio alongside water salinity, calcium and magnesium. A conductivity reading alone cannot justify adding gypsum.', $quality],
        'irrigation-salt-leaves'=>['احتراق حواف الأوراق مع الري','Burnt leaf margins under irrigation',
            'سجّل نمط الاحتراق بالنسبة للرشاشات وعمر الأوراق والأصناف المصابة. قارن بمناطق لا يبلل فيها الري الأوراق. قد ترتبط الأعراض بأيونات محددة أو بنقص الماء. اطلب تفسير تحليل الماء والتربة قبل تغيير المصدر أو التسميد.',
            'Map the injury against sprinkler coverage, leaf age and cultivar. Compare leaves outside the spray pattern. Specific ions or water stress can give similar signs. Review water and soil tests with an adviser before changing the source or feeding programme.', $quality],
        'irrigation-balance'=>['حساب الماء المتاح في منطقة الجذور','Root-zone water balance',
            'ابدأ برطوبة مقاسة وعمق جذور فعلي. راجع المطر النافع والماء الذي وصل للتربة وفقد البخر والنتح والجريان والصرف. إذا كانت القيم مجهولة فافحص التربة ميدانياً قبل اقتراح زمن تشغيل. لا تفترض أن كامل المطر وصل للجذور.',
            'Start with observed moisture and effective rooting depth. Account for rainfall retained in the root zone, infiltrated irrigation, crop evapotranspiration, runoff and drainage without counting losses twice. Where data are missing, check soil in the field before suggesting a runtime.', $balance],
        'irrigation-shared'=>['نباتات مختلفة على الصمام نفسه','Sharing a valve across different root depths',
            'إذا جمعت دائرة واحدة نباتات سطحية الجذور وأشجاراً كبيرة، قارن رطوبة أعماق الجذور لكل منها قبل الري وبعده. إذا جف أحدها بينما بقي الآخر مشبعاً، راجع توزيع النقاطات وإمكان فصل الدائرتين ميدانياً.',
            'When a valve serves shallow-rooted plants and mature trees, compare moisture at the active rooting depths of both before and after watering. If one dries out while the other stays saturated, review emitter allocation and whether independent zones are feasible.', $balance],
        'irrigation-terrace'=>['فروق الضغط بين المدرّجات','Pressure across terraces',
            'على المخطط حدّد بدايات الخطوط ونهاياتها وأعلى النقاط وأدناها. سجّل الضغط والتصريف في المواقع نفسها أثناء تشغيل الدائرة بوضعها المعتاد. إذا اتبعت الفروق تغير المنسوب، اطلب مراجعة التصميم قبل تعديل المضخة.',
            'Mark line starts and ends and the highest and lowest points on each terrace. Record pressure and emitter flow at the same locations under normal operation. If the pattern follows elevation, ask an irrigation professional to check the design before changing the pump.', $drip],
        'irrigation-emitter'=>['فحص تجانس تصريف النقاطات','Uneven drip emitter flow',
            'قارن نقاطات لها التصريف الاسمي نفسه على خط واحد وفي خطوط مختلفة. اجمع الماء للمدة نفسها وسجّل الموقع والحجم والضغط. انخفاض تصريف نقاطة واحدة مع ضغط عادي يستدعي فحصها. أما ضعف خط كامل فيستدعي فحص التغذية.',
            'Compare emitters of the same rating within and across laterals. Collect for equal intervals and log position, volume and pressure. One low-flow outlet at normal pressure merits a local check. A whole weak lateral suggests checking its supply before increasing runtime.', $drip],
        'irrigation-recheck'=>['إعادة الفحص بعد صيانة الشبكة','Rechecking a serviced network',
            'احتفظ بنقاط قياس ثابتة على المخطط. بعد الصيانة قارن التصريف والضغط في النقاط نفسها وبتركيبة الصمامات ذاتها. قد يخفي تحسن المتوسط استمرار ضعف وصول الماء إلى آخر الخط. راجع أبعد المخارج منفردة.',
            'Keep fixed sampling points on the plan. After servicing, compare discharge and pressure at those points with the same valves open. An improved average can hide continued poor delivery at the far end. Check the most distant outlets individually.', $drip],
        'irrigation-sensors'=>['مواضع حساسات الرطوبة','Choosing soil moisture sensor locations',
            'اختر مواقع تمثل التربة والمحصول في كل قطاع. قارن قراءات عمقين داخل الجذور وفي أكثر من موقع. دوّن مسافة الحساس من النقاطة وافحص تلامسه مع التربة. تحقّق يدوياً من القراءة الشاذة قبل ربطها بالتشغيل الآلي.',
            'Choose positions representative of the soil and crop in each zone. Compare sensors at two depths within the roots and at more than one location. Record distance from the emitter and check soil contact. Verify an outlier in the field before relying on automation.', $sensors],
        'irrigation-sensor-units'=>['تفسير قراءات حساس الرطوبة','Interpreting moisture sensor readings',
            'دوّن نوع الحساس ووحدة القياس وعمق التركيب. ارتفاع شدّ الماء يعني صعوبة أكبر في استخراجه، وارتفاع المحتوى المائي الحجمي يعني زيادة الماء. لا تنقل عتبة من جهاز إلى آخر أو بين تربتين مختلفتين دون معايرة.',
            'Record sensor type, units and depth. Increasing soil water tension indicates greater difficulty extracting water. Increasing volumetric water content indicates more water. Avoid transferring thresholds between these scales or between unlike soils without calibration.', $sensors],
    ];
}
